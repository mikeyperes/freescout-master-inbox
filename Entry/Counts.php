<?php

namespace Modules\MasterInbox\Entry;

use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\FolderQuery;
use Modules\MasterInbox\Services\Listing;

/** Compute all mailbox Inbox counts in one request-local aggregate. */
class Counts
{
    /** Hidden mailboxes have no key, while visible empty ones have a zero. */
    public function visible()
    {
        $request = request();
        $key = 'masterinbox_counts_'.auth()->id().'_'.$request->session()->get('masterinbox_view_as', 0);
        if (!$request->attributes->has($key)) {
            $access = app(Access::class);
            $context = $access->resolveViewContext($request);
            $extensions = app(Listing::class)->extensions($context, false);
            $query = $access->newScopedConversationQuery($context);
            $scope = app(FolderQuery::class)->selection($context, ['status' => 'inbox'], $extensions);
            $scope($query);
            $counts = $query->select('conversations.mailbox_id')->selectRaw('COUNT(*) as inbox_count')
                ->groupBy('conversations.mailbox_id')->toBase()->pluck('inbox_count', 'mailbox_id')->all();
            $visible = array_fill_keys($context['mailboxes']->pluck('id')->all(), 0);
            $request->attributes->set($key, array_intersect_key($counts, $visible) + $visible);
        }
        return $request->attributes->get($key);
    }
}
