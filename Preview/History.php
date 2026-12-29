<?php

namespace Modules\MasterInbox\Preview;

use App\Thread;

/** Read only published conversation messages, without opening the Core ticket page. */
class History
{
    const PAGE = 20;

    /** Seek by thread ID to keep older pages stable while new messages arrive. */
    public function page($ticket, $before)
    {
        // The writers and attachments come in one query each, not one per message.
        $query = $ticket->threads()->with(['customer', 'created_by_user', 'attachments'])->where('state', Thread::STATE_PUBLISHED)
            ->whereIn('type', [Thread::TYPE_CUSTOMER, Thread::TYPE_MESSAGE, Thread::TYPE_NOTE, Thread::TYPE_CHAT]);
        if ($before !== null) {
            abort_unless(is_string($before) && preg_match('/^[1-9][0-9]{0,9}$/D', $before), 422);
            $query->where('id', '<', $before);
        }
        $rows = $query->orderBy('id', 'desc')->limit(self::PAGE + 1)->get();
        $messages = $rows->take(self::PAGE);
        return ['messages' => $messages, 'older' => $rows->count() > self::PAGE ? $messages->last()->id : null];
    }
}
