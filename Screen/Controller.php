<?php

namespace Modules\MasterInbox\Screen;

use Illuminate\Http\Request;

/** Receive what a person sets about their own screen. */
class Controller
{
    /** Keep the density for the signed-in person. The shared guard has already refused View As. */
    public function density(Request $request, Density $density)
    {
        $density->save($request->input('density'));
        return response()->json(['success' => true]);
    }
}
