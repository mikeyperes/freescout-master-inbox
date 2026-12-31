<?php

namespace Modules\MasterInbox\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\MasterInbox\Services\Features;

/** Attach the inbox without replacing a Core route. */
class MasterInboxServiceProvider extends ServiceProvider
{
    /** Load views and hooks only while the module is active. */
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'masterinbox');
        $this->loadRoutesFrom(__DIR__ . '/../Http/routes.php');
        (new \Modules\MasterInbox\Screen\Menu())->register();
        (new \Modules\MasterInbox\Preview\Page())->register();
        $entry = new \Modules\MasterInbox\Entry\Controller();
        \Eventy::addFilter('mailbox.folders', [$entry, 'sidebar'], 50, 2);
        \Eventy::addFilter('mailbox.main_folders', [$entry, 'dashboard'], 50, 2);
        \Eventy::addAction('javascript', [new \Modules\MasterInbox\Shortcuts\Preference(), 'compose']);
        $snooze = new \Modules\MasterInbox\Snooze\Rules();
        \Eventy::addFilter('masterinbox.folders', [$snooze, 'folders']);
        \Eventy::addFilter('masterinbox.exclusions', [$snooze, 'exclusions']);
        \Eventy::addFilter('masterinbox.bulk_actions', [new \Modules\MasterInbox\Bulk\Controls(), 'append'], 10, 3);
        \Eventy::addFilter('middleware.web.custom_handle.response', [$this, 'landing'], 20, 2);
    }

    /** Override only a successful dashboard response, leaving intended URLs alone. */
    public function landing($response, $request)
    {
        if ($request->isMethod('GET') && !$request->ajax() && !$request->wantsJson()
            && !$request->has('legacy') && !$request->has('hexa')
            && in_array($request->route()->getName(), ['dashboard', 'secondaryfrontend.dashboard'], true)
            && $response->isSuccessful() && auth()->check() && Features::landing()) {
            return redirect()->route('master_inbox.index', ['status' => 'all']);
        }
        return $response;
    }

    /** No global bindings are required. */
    public function register()
    {
        //
    }
}
