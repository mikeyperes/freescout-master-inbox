<?php

namespace Modules\MasterInbox\Preview;

use App\Conversation;
use App\Http\Controllers\ConversationsController;
use App\MailboxUser;
use App\Thread;
use Illuminate\Http\Request;

/** Build a narrow, explicit existing-ticket request for the native reply action. */
class Message
{
    /** Use the ticket page's exclusions and retain a different customer's latest response in CC. */
    public function recipients(Conversation $ticket)
    {
        $cc = $ticket->getCcArray($ticket->getExcludeArray());
        $latest = $ticket->threads()->where('state', Thread::STATE_PUBLISHED)
            ->whereIn('type', [Thread::TYPE_MESSAGE, Thread::TYPE_CUSTOMER])->orderBy('id', 'desc')->first();
        if ($latest && $latest->type == Thread::TYPE_CUSTOMER && $latest->customer_id != $ticket->customer_id && $latest->from) {
            $cc[] = $latest->from;
        }
        return array_values(array_unique($cc));
    }

    /** Refuse a stale composer if recipients, assignment, ticket or history changed. */
    public function revision(Conversation $ticket, array $cc)
    {
        return hash('sha256', serialize([$ticket->id, $ticket->mailbox_id, $ticket->customer_email, $cc,
            $ticket->user_id, $ticket->status, (string)$ticket->updated_at, $ticket->threads_count]));
    }

    /** Ignore all client-controlled delivery, forwarding, attachment and routing fields. */
    public function payload(Request $request, Conversation $ticket, $note)
    {
        $body = $request->input('body');
        abort_unless(is_string($body) && trim($body) !== '', 422);
        abort_unless($note || ($request->input('send') === 'yes' && $ticket->customer_email), 422);
        $cc = $this->recipients($ticket);
        abort_unless($request->input('revision') === $this->revision($ticket, $cc), 409);
        return [
            'action' => 'send_reply', 'conversation_id' => $ticket->id, 'mailbox_id' => $ticket->mailbox_id,
            'body' => nl2br(e($body)), 'is_note' => (int)$note, 'to' => $ticket->customer_email,
            'cc' => $note ? [] : $cc, 'bcc' => [], 'user_id' => $ticket->user_id ?: Conversation::USER_UNASSIGNED,
            'status' => $ticket->status, 'after_send' => MailboxUser::AFTER_SEND_STAY,
        ];
    }

    /** Let Core own the thread, delivery, signatures, undo window, counters and events. */
    public function submit(Request $request, Conversation $ticket, $note)
    {
        $payload = $this->payload($request, $ticket, $note);
        $request->query->replace([]);
        $request->files->replace([]);
        $request->replace($payload);
        $result = app(ConversationsController::class)->ajax($request)->getData(true);
        abort_unless(($result['status'] ?? null) === 'success', 422);
    }
}
