<?php

namespace Modules\MasterInbox\Refresh;

use Illuminate\Http\Request;
use Modules\MasterInbox\Http\Controllers\InboxController;
use Modules\MasterInbox\Screen\Assets;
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
        // Summary: lets a page take parts only from the release that made it.
        // Issue: a tab left open over an update would put the new release's cards into the old page, without their styles and scripts.
        // Solution: the page's own address for this names its version. One that names none is too old to know what to do and stops asking; one of another release loads itself again.
        // A read without a list of known parts comes from no open page, so it has nothing to mix up.
        // Test: Refresh/RefreshTest, "another release".
        $page = $request->query('release');
        abort_if($page === null && $request->headers->has('X-MI-Since'), 422);
        abort_if($page !== null && $page !== Assets::version(), 409);
        // Summary: leaves FreeScout's own message, such as "Email sent" with Undo, for the page that shows it.
        // Issue: FreeScout keeps it for one request only, and a poll of the list between an answer and the next page would use it up.
        // Solution: a poll hands it on. Test: Refresh/RefreshTest, "a poll keeps the message".
        $request->session()->reflash();
        $known = $snapshot->since($request->header('X-MI-Since', '{}'));
        $data = $inbox->index($request, $access, $listing)->getData();
        $changes = $snapshot->changes($data['snapshot'], $known);
        return $changes['versions'] ? response()->json($changes) : response('', 204);
    }
}
