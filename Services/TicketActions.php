<?php

namespace Modules\MasterInbox\Services;

use App\Conversation;

/** Share Core assignment and status changes between guarded inbox controls. */
class TicketActions
{
    /** Verify the target against the current ticket's mailbox before reassigning. */
    public function assign(Conversation $ticket, $id)
    {
        abort_unless((is_int($id) || is_string($id)) && preg_match('/^[1-9][0-9]{0,9}$/D', (string)$id), 422);
        $person = app(Access::class)->assignee($ticket, $id);
        if ($ticket->user_id != $person->id) {
            $ticket->changeUser($person->id, auth()->user());
        }
    }

    /** Accept only statuses offered by the running help desk. */
    public function status(Conversation $ticket, $status)
    {
        abort_unless((is_int($status) || is_string($status)) && isset(Conversation::$statuses[$status]), 422);
        if ($ticket->status != $status) {
            $ticket->changeStatus((int)$status, auth()->user());
        }
    }
}
