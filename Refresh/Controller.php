<?php

namespace Modules\MasterInbox\Refresh;

use Illuminate\Http\Request;
use Modules\MasterInbox\Http\Controllers\InboxController;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\Features;
use Modules\MasterInbox\Services\Listing;

/** Serve one current, read-only page without invoking the ticket controller. */
class Controller
{
    /** Recheck authentication, mailbox visibility, filters and exclusions on every poll. */
    public function changes(Request $request, Snapshot $snapshot, InboxController $inbox, Access $access, Listing $listing)
    {
        abort_unless(Features::enabled('refresh'), 404);
        $known = $snapshot->since($request->header('X-MI-Since', '{}'));
        $data = $inbox->index($request, $access, $listing)->getData();
        $changes = $snapshot->changes($data['snapshot'], $known);
        return $changes['versions'] ? response()->json($changes) : response('', 204);
    }
}
