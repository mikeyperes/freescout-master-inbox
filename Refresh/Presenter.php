<?php

namespace Modules\MasterInbox\Refresh;

use App\Conversation;
use Modules\MasterInbox\Screen\Actions;
use Modules\MasterInbox\Screen\Density;
use Modules\MasterInbox\Screen\Folders;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\Features;

/** Share the same list presentation between the original page and background reads. */
class Presenter
{
    /** The style sheet's name for each Core status, as in mi-state-active. */
    const STATES = [
        Conversation::STATUS_ACTIVE => 'active', Conversation::STATUS_PENDING => 'pending',
        Conversation::STATUS_CLOSED => 'closed', Conversation::STATUS_SPAM => 'spam',
    ];

    /** Name a ticket's status for its mark, in the list and in the preview. */
    public static function state($ticket)
    {
        return self::STATES[$ticket->status] ?? 'pending';
    }

    /** A mailbox keeps its dot from its ID, for every person and on every page. The style sheet holds twelve. */
    public static function tone($mailboxId)
    {
        return 'mi-tone-'.($mailboxId % 12 + 1);
    }

    /** Compute link and sorting helpers once per page. */
    public function prepare(array $data)
    {
        ['context' => $context, 'params' => $params, 'columns' => $columns, 'folders' => $folders, 'extensions' => $extensions] = $data;
        $keys = app(\Modules\MasterInbox\Shortcuts\Preference::class)->enabled();
        $readonly = (bool)$context['view_as_id'];
        $status = $params['status'];
        $manageViews = !$readonly && Features::enabled('views');
        $folder = $folders[$status] ?? ucfirst($status);
        // An address of this list with some of its parameters changed. Null leaves one out.
        $link = function ($changes) use ($params) {
            return route('master_inbox.index', array_merge($params, $changes));
        };
        $tone = function ($id) {
            return self::tone($id);
        };
        $narrowed = isset($params['q']) || isset($params['mailbox']) || isset($params['filters']);
        $clear = $link(['q' => null, 'mailbox' => null, 'filters' => null]);
        // A column gives an order, except one that another module added for display only.
        $sortable = array_filter($columns, function ($key) use ($extensions) {
            return !isset($extensions['columns'][$key]) || isset($extensions['columns'][$key]['sort']);
        }, ARRAY_FILTER_USE_KEY);
        // The other direction for the column in use, and ascending for any other.
        $turn = function ($key) use ($params) {
            return $params['sort'] === $key && $params['direction'] === 'asc' ? 'desc' : 'asc';
        };
        return $data + $this->parts($data, $keys, $readonly, $link, $manageViews)
            + compact('keys', 'readonly', 'status', 'manageViews', 'folder', 'link', 'tone', 'narrowed', 'clear', 'sortable', 'turn');
    }

    /** What the folder column, the cards and their menus are drawn from. */
    private function parts(array $data, $keys, $readonly, callable $link, $manageViews)
    {
        ['context' => $context, 'params' => $params, 'extensions' => $extensions] = $data;
        $actions = app(Actions::class)->available($params, $readonly, $keys);
        // The bulk picker has read the same people for the same page already.
        $picker = collect($data['bulk'])->first(function ($item) { return !empty($item['picker']); });
        $people = isset($actions['assign']) ? ($picker['staff'] ?? app(Access::class)->staff(collect($data['conversations']->items())->pluck('mailbox_id')->unique())) : [];
        return compact('actions', 'people') + [
            'density' => app(Density::class)->current(),
            'groups' => app(Folders::class)->groups($data['folders'], $data['counts'], $extensions, $params, $link, $manageViews),
            'mailboxes' => app(Folders::class)->mailboxes($context, $params, $link),
        ];
    }
}
