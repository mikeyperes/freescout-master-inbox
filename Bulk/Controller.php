<?php

namespace Modules\MasterInbox\Bulk;

use Illuminate\Http\Request;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\Features;
use Modules\MasterInbox\Services\FolderQuery;
use Modules\MasterInbox\Services\Listing;

/** Handle only guarded Master Inbox bulk requests. */
class Controller
{
    /** Send back the submitted IDs by outcome, without exposing inaccessible data. */
    public function apply(Request $request, Access $access, Actions $actions)
    {
        abort_unless(Features::enabled('bulk'), 404);
        $action = $request->input('operation');
        $target = $request->input($action === 'move' ? 'destination' : 'assignee');
        $context = $access->resolveViewContext($request);
        $listing = app(Listing::class);
        $extensions = $listing->extensions($context);
        $params = $listing->parameters($request, $context, $extensions);
        $selection = app(FolderQuery::class)->selection($context, $params, $extensions);
        return response()->json($actions->run($context, $request->input('ids'), $action, $target, $selection));
    }
}
