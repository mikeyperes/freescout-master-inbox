<?php

namespace Modules\MasterInbox\Views;

use Illuminate\Http\Request;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\Features;
use Modules\MasterInbox\Services\Listing;

/** Handle authenticated POST requests for personal views only. */
class Controller
{
    /** Accept only values that could have been applied to the live list. */
    public function create(Request $request, Access $access, Catalog $catalog, Repository $repository)
    {
        abort_unless(Features::enabled('views'), 404);
        $context = $access->resolveViewContext($request);
        $criteria = $catalog->criteria($request, $context, app(Listing::class)->extensions($context, false));
        $id = $repository->create($request->input('name'), $criteria);
        return response()->json(['url' => route('master_inbox.index', ['status' => 'saved_'.$id])]);
    }

    /** Delete a personal folder without touching its conversations. */
    public function remove(Repository $repository, $id)
    {
        abort_unless(Features::enabled('views'), 404);
        $repository->remove($id);
        return response()->json(['url' => route('master_inbox.index')]);
    }
}
