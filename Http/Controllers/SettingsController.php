<?php

namespace Modules\MasterInbox\Http\Controllers;

use Illuminate\Http\Request;
use Modules\MasterInbox\Services\Features;

/** Let administrators configure Master Inbox without a deployment. */
class SettingsController
{
    /** Show or replace the enabled feature list. */
    public function settings(Request $request)
    {
        abort_unless(auth()->user()->isAdmin() && !$request->input('view_as'), 403);
        if ($request->isMethod('post')) {
            Features::save($request->all());
            return redirect()->route('master_inbox.settings')->with('flash_success_floating', __('Saved'));
        }
        return view('masterinbox::settings', [
            'landing' => Features::landing(), 'parts' => Features::PARTS,
        ]);
    }
}
