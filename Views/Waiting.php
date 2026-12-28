<?php

namespace Modules\MasterInbox\Views;

use App\Conversation;
use Modules\MasterInbox\Services\Features;

/** Supply one waiting filter for both default and personal views. */
class Waiting
{
    /** Register the same values the built-in view definitions use. */
    public function append(array $fields)
    {
        if (Features::enabled('views')) {
            $fields['waiting'] = [
                'label' => __('Waiting'), 'options' => ['us' => __('Waiting on us'), 'customer' => __('Waiting on customer')],
                'apply' => [$this, 'apply'],
            ];
        }
        return $fields;
    }

    /** Only open conversations can be waiting, with the other side writing last. */
    public function apply($group, $side)
    {
        $group->whereIn('conversations.status', [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING])
            ->where('conversations.last_reply_from', $side === 'us' ? Conversation::PERSON_CUSTOMER : Conversation::PERSON_USER);
    }

    /** Show elapsed time from Core's reply clock without changing its timestamps. */
    public function elapsed($ticket)
    {
        $since = $ticket->last_reply_at ?: $ticket->created_at;
        if (!$since) {
            return '';
        }
        $minutes = (int) floor(max(0, time() - $since->getTimestamp()) / 60);
        if ($minutes < 60) {
            return __(':minutes min', ['minutes' => $minutes]);
        }
        $hours = intdiv($minutes, 60);
        return $hours < 24 ? __(':hours h :minutes min', ['hours' => $hours, 'minutes' => $minutes % 60])
            : __(':days d :hours h', ['days' => intdiv($hours, 24), 'hours' => $hours % 24]);
    }
}
