<?php

namespace Modules\MasterInbox\Screen;

use App\Conversation;
use Modules\MasterInbox\Services\Features;

/** Tell the screen which existing guarded route carries out each action, by the switches that are on. It adds no route of its own. */
class Actions
{
    /** Stands in an address where the script puts the ticket's ID. */
    const ID = 'TICKET';

    /**
     * Every action this person may use on one ticket: its address, its fixed fields, and the field a chosen person or mailbox goes in.
     * An action no switch allows is absent, and so is its icon.
     */
    public function available(array $params, $readonly, $keys)
    {
        if ($readonly) {
            return [];
        }
        $actions = [];
        if ($keys) {
            $quick = route('master_inbox.quick', ['id' => self::ID] + $params);
            $actions['mine'] = ['url' => $quick, 'data' => ['operation' => 'mine']];
            $actions['close'] = ['url' => $quick, 'data' => ['operation' => 'close']];
        }
        if (Features::enabled('bulk')) {
            // The bulk route takes one ticket as well as fifty, and answers for each one.
            $bulk = route('master_inbox.bulk', $params);
            foreach (['close', 'reopen', 'spam'] as $operation) {
                $actions[$operation] = ['url' => $bulk, 'data' => compact('operation'), 'ids' => true];
            }
            $actions['assign'] = ['url' => $bulk, 'data' => ['operation' => 'assign'], 'field' => 'assignee', 'ids' => true];
            $actions['move'] = ['url' => $bulk, 'data' => ['operation' => 'move'], 'field' => 'destination', 'ids' => true];
        }
        if (Features::enabled('preview')) {
            // Preferred for one ticket: it still works on an open ticket that has just left the folder shown in the list.
            $change = route('master_inbox.preview.change', ['id' => self::ID]);
            foreach (['close' => Conversation::STATUS_CLOSED, 'reopen' => Conversation::STATUS_ACTIVE, 'spam' => Conversation::STATUS_SPAM] as $name => $status) {
                $actions[$name] = ['url' => $change, 'data' => ['operation' => 'status', 'status' => $status]];
            }
            $actions['status'] = ['url' => $change, 'data' => ['operation' => 'status'], 'field' => 'status'];
            $actions['assign'] = ['url' => $change, 'data' => ['operation' => 'assign'], 'field' => 'assignee'];
        }
        if (isset($actions['assign'])) {
            $actions['mine'] = ['data' => $actions['assign']['data'] + ['assignee' => auth()->id()]] + $actions['assign'];
            unset($actions['mine']['field']);
        }
        if (Features::enabled('snooze')) {
            $actions['snooze'] = ['url' => route('master_inbox.snooze', ['id' => self::ID]), 'data' => [], 'field' => 'until'];
        }
        return $actions;
    }
}
