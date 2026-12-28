<?php

namespace Modules\MasterInbox\Bulk;

use Illuminate\Http\Request;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\Features;

/** Handle only guarded Master Inbox bulk requests. */
class Controller
{
    /** Send back the submitted IDs by outcome, without exposing inaccessible data. */
    public function apply(Request $request, Access $access, Actions $actions)
    {
        abort_unless(Features::enabled('bulk'), 404);
        $action = $request->input('operation');
        $target = $request->input($action === 'move' ? 'destination' : 'assignee');
        return response()->json($actions->run($access->resolveViewContext($request), $request->input('ids'), $action, $target));
    }
}
