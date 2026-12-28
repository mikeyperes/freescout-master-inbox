<?php

namespace Modules\MasterInbox\Bulk;

use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\Features;

/** Add a native action picker to the existing bulk extension bar. */
class Controls
{
    /** Only fetch choices when the current page can display this feature. */
    public function append(array $items, array $context, $rows = null)
    {
        if (Features::enabled('bulk') && !$context['view_as_id'] && $rows && $rows->count()) {
            $items[] = [
                'picker' => true,
                'staff' => app(Access::class)->staff($rows->pluck('mailbox_id')->unique()),
                'destinations' => $context['mailboxes']->filter(function ($mailbox) {
                    return $mailbox->isActive();
                }),
            ];
        }
        return $items;
    }
}
