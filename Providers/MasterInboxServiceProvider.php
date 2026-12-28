<?php

namespace Modules\MasterInbox\Providers;

use Illuminate\Support\ServiceProvider;

class MasterInboxServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'masterinbox');
        $this->loadRoutesFrom(__DIR__ . '/../Http/routes.php');
        $this->registerNavigation();
    }

    public function register()
    {
        //
    }

    /**
     * Add "Master Inbox" link to the main navbar.
     */
    private function registerNavigation()
    {
        \Eventy::addAction('menu.append', function () {
            $user = auth()->user();
            if (!$user) {
                return;
            }

            $isActive = \Route::currentRouteName() === 'master_inbox.index';
            $activeClass = $isActive ? ' class="active"' : '';

            echo '<li' . $activeClass . '>';
            echo '<a href="' . route('master_inbox.index') . '">';
            echo '<i class="glyphicon glyphicon-th-list"></i> ';
            echo 'Master Inbox';
            echo '</a>';
            echo '</li>';
        }, 20);
    }
}
