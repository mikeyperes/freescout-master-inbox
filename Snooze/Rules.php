<?php

namespace Modules\MasterInbox\Snooze;

use App\Thread;
use Modules\MasterInbox\Services\Features;

/** Partition the active person's tickets without a scheduled wakeup job. */
class Rules
{
    /** Provide the only folder exempt from this exclusion. */
    public function folders($items)
    {
        if (Features::enabled('snooze')) {
            $items['snoozed'] = ['label' => __('Snoozed'), 'apply' => [$this, 'sleeping']];
        }
        return $items;
    }

    /** Apply the complementary condition to every other list, count and selection. */
    public function exclusions($items)
    {
        if (Features::enabled('snooze')) {
            $items['personal_snooze'] = ['apply' => [$this, 'awake'], 'except_folder' => 'snoozed'];
        }
        return $items;
    }

    /** A later published customer thread wakes a ticket even within the same second. */
    public function reply($query)
    {
        $query->selectRaw('1')->from('threads')
            ->whereColumn('threads.conversation_id', 'conversations.id')
            ->whereColumn('threads.id', '>', 'mi_state.snoozed_after_thread')
            ->where('threads.type', Thread::TYPE_CUSTOMER)->where('threads.state', Thread::STATE_PUBLISHED);
    }

    /** Only unexpired and unanswered snoozes belong here. */
    public function sleeping($group)
    {
        $group->where('mi_state.snoozed_until', '>', now())
            ->whereNotExists(function ($query) { $this->reply($query); });
    }

    /** Null deadlines include tickets with no personal state row. */
    public function awake($group)
    {
        $group->whereNull('mi_state.snoozed_until')->orWhere('mi_state.snoozed_until', '<=', now())
            ->orWhereExists(function ($query) { $this->reply($query); });
    }
}
