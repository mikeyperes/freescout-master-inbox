<?php

namespace Modules\MasterInbox\Preview;

use App\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Screen\Card;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\Features;
use Modules\MasterInbox\Services\Listing;
use Modules\MasterInbox\Services\TicketActions;

/** Serve the reading pane through the same access policy as a ticket write. */
class Controller
{
    /** Restrict View As to reading the effective person's permitted published messages. */
    public function show(Request $request, Access $access, Message $message, History $history, Listing $listing, $id)
    {
        abort_unless(Features::enabled('preview'), 404);
        $context = $access->resolveViewContext($request);
        $ticket = $access->ticket($context, $id);
        $before = $request->input('before');
        $data = $history->page($ticket, $before) + compact('ticket', 'context');
        if ($before !== null) {
            return view('masterinbox::screen.messages', $data + ['earlier' => true]);
        }
        $data['readonly'] = $context['view_as_id'] || !auth()->user()->can('update', $ticket);
        if (!$data['readonly']) {
            $data['staff'] = $ticket->mailbox->usersAssignable(false);
            $data['statuses'] = Conversation::getStatusesWithNames();
            $data['cc'] = $message->recipients($ticket);
            $data['revision'] = $message->revision($ticket, $data['cc']);
        }
        // What other modules say about and offer on a ticket is the same here as on its card in the list.
        $data['details'] = Card::details($listing->extensions($context, false)['columns'], $ticket, $context);
        $data['added'] = $data['readonly'] ? [] : \Eventy::filter('masterinbox.row_actions', [], $ticket, $context);
        $data['asleep'] = app(\Modules\MasterInbox\Snooze\Service::class)->until($context, $ticket);
        return view('masterinbox::screen.ticket', $data);
    }

    /** Validate the explicit action after locking and rechecking the selected ticket. */
    public function change(Request $request, Access $access, TicketActions $actions, Message $message, $id)
    {
        abort_unless(Features::enabled('preview'), 404);
        $context = $access->resolveViewContext($request);
        DB::transaction(function () use ($access, $context, $request, $id, $actions, $message) {
            $ticket = $access->ticket($context, $id, true, true);
            $operation = $request->input('operation');
            if ($operation === 'assign') {
                $actions->assign($ticket, $request->input('assignee'));
            } elseif ($operation === 'status') {
                $actions->status($ticket, $request->input('status'));
            } else {
                abort_unless(in_array($operation, ['note', 'reply'], true), 422);
                $message->submit($request, $ticket, $operation === 'note');
            }
        });
        return response()->json(['success' => true]);
    }
}
