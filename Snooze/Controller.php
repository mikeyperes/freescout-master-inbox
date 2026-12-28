<?php

namespace Modules\MasterInbox\Snooze;

use Illuminate\Http\Request;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\Features;

/** Handle guarded personal snooze and wake requests. */
class Controller
{
    /** Keep disabled features unreachable even from a stale tab. */
    public function change(Request $request, Access $access, Service $service, $id)
    {
        abort_unless(Features::enabled('snooze'), 404);
        $service->change($access->resolveViewContext($request), $id, $request->input('until'));
        return response()->json(['success' => true]);
    }
}
