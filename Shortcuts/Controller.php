<?php

namespace Modules\MasterInbox\Shortcuts;

use App\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\FolderQuery;
use Modules\MasterInbox\Services\Listing;
use Modules\MasterInbox\Services\TicketActions;

/** Receive personal preferences and the buttons shared by pointer and keyboard. */
class Controller
{
    /** The actor cannot change another person's preference. */
    public function preference(Request $request, Preference $preference)
    {
        $preference->save($request->input('enabled'));
        return redirect()->route('master_inbox.index');
    }

    /** Authorize the selected row again, including current folder exclusions. */
    public function change(Request $request, Preference $preference, Access $access, Listing $listing, TicketActions $actions, $id)
    {
        abort_unless($preference->enabled(), 404);
        $operation = $request->input('operation');
        abort_unless(in_array($operation, ['mine', 'close'], true), 422);
        $context = $access->resolveViewContext($request);
        $extensions = $listing->extensions($context);
        $params = $listing->parameters($request, $context, $extensions);
        $selection = app(FolderQuery::class)->selection($context, $params, $extensions);
        DB::transaction(function () use ($context, $selection, $operation, $id, $actions, $access) {
            $ticket = $access->ticket($context, $id, true, true, $selection);
            if ($operation === 'mine') {
                $actions->assign($ticket, auth()->id());
            } else {
                $actions->status($ticket, Conversation::STATUS_CLOSED);
            }
        });
        return response()->json(['success' => true]);
    }
}
