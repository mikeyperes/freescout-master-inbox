<?php

namespace Modules\MasterInbox\Preview;

use App\Thread;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\Features;
use Modules\MasterInbox\Services\TicketActions;

/** Lead to the ticket page of the pane, and change a ticket's status or assignee from the list. */
class Controller
{
    /** What View As may read: messages and what happened to the ticket, no one's drafts. */
    const READABLE = [Thread::TYPE_CUSTOMER, Thread::TYPE_MESSAGE, Thread::TYPE_NOTE, Thread::TYPE_CHAT, Thread::TYPE_LINEITEM];

    /** FreeScout's own page for whoever works on the ticket. View As gets FreeScout's list of messages and nothing to write with. */
    public function show(Request $request, Access $access, $id)
    {
        abort_unless(Features::enabled('preview'), 404);
        $context = $access->resolveViewContext($request);
        $ticket = $access->ticket($context, $id);
        // An inbox left open over the update asks for a part of a page here. It loads itself again with its next poll.
        abort_if($request->ajax(), 409);
        if (!$context['view_as_id']) {
            return redirect()->away(Address::of($ticket->id, $ticket->folder_id, Address::folder(), $context));
        }
        return view('masterinbox::pane.read', [
            'conversation' => $ticket, 'mailbox' => $ticket->mailbox, 'customer' => $ticket->customer,
            'threads' => $ticket->threads()->where('state', Thread::STATE_PUBLISHED)->whereIn('type', self::READABLE)->orderBy('created_at', 'desc')->get(),
        ]);
    }

    /** Validate the explicit action after locking and rechecking the selected ticket. */
    public function change(Request $request, Access $access, TicketActions $actions, $id)
    {
        abort_unless(Features::enabled('preview'), 404);
        $context = $access->resolveViewContext($request);
        DB::transaction(function () use ($access, $context, $request, $id, $actions) {
            $ticket = $access->ticket($context, $id, true, true);
            $operation = $request->input('operation');
            abort_unless(in_array($operation, ['assign', 'status'], true), 422);
            if ($operation === 'assign') {
                $actions->assign($ticket, $request->input('assignee'));
            } else {
                $actions->status($ticket, $request->input('status'));
            }
        });
        return response()->json(['success' => true]);
    }

    /** What FreeScout has to say after an answer that led out of the ticket, such as "Email sent" with Undo, for the inbox to show. */
    public function notices()
    {
        abort_unless(Features::enabled('preview'), 404);
        return view('masterinbox::pane.notices');
    }
}
