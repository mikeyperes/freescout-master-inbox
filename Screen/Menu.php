<?php

namespace Modules\MasterInbox\Screen;

/** The inbox's entries in the help desk's menu: declared for Hexa Core's menu where that is on, printed in FreeScout's own where it is not. */
class Menu
{
    /** Attach both. Hexa Core says through "hexacore.menu.ready" that it shows what is declared, and nothing is printed twice. */
    public function register()
    {
        \Eventy::addFilter('hexacore.menu', [$this, 'entries']);
        \Eventy::addAction('menu.append', [$this, 'bar'], 20);
        \Eventy::addAction('menu.manage.append', [$this, 'manage']);
    }

    /** What Hexa Core's menu shows. It decides where each group stands. */
    public function entries($entries)
    {
        $entries['masterinbox'] = ['group' => 'work', 'label' => __('Inbox'), 'icon' => 'inbox',
            'route' => 'master_inbox.index', 'class' => 'mi-strip-inbox'];
        $entries['masterinbox_mailboxes'] = ['group' => 'mailboxes', 'label' => __('All mailboxes'),
            'route' => 'dashboard', 'params' => ['legacy' => 1]];
        $entries['masterinbox_settings'] = ['group' => 'manage.desk', 'label' => __('Inbox settings'),
            'route' => 'master_inbox.settings', 'can' => [$this, 'managesInbox']];
        return $entries;
    }

    /** Administrators set up the inbox, and not while they look at it as someone else. */
    public function managesInbox()
    {
        return auth()->check() && auth()->user()->isAdmin() && !$this->viewsAs();
    }

    /** "New ticket" on the inbox's own page, then the inbox. */
    public function bar()
    {
        if (!auth()->user()) {
            return;
        }
        $here = \Route::currentRouteName() === 'master_inbox.index';
        if ($here && !$this->viewsAs()) {
            // Opens the list of mailboxes on the page (screen/compose), as the mail portal's first button does.
            echo '<li class="mi-strip-new"><a href="#mi-new"><i class="glyphicon glyphicon-pencil"></i> '.e(__('New ticket')).'</a></li>';
        }
        if (!$this->ready()) {
            echo '<li'.($here ? ' class="active mi-strip-inbox"' : '').'><a href="'.e(route('master_inbox.index')).'"><i class="glyphicon glyphicon-th-list"></i> '.e(__('Inbox')).'</a></li>';
        }
    }

    /** The settings page under Manage. */
    public function manage()
    {
        if (!$this->ready() && $this->managesInbox()) {
            echo '<li><a href="'.e(route('master_inbox.settings')).'">'.e(__('Inbox settings')).'</a></li>';
        }
    }

    /** Whether Hexa Core shows the declared entries itself. */
    private function ready()
    {
        return (bool)\Eventy::filter('hexacore.menu.ready', false);
    }

    /** Whether an administrator looks at the inbox as someone else. */
    private function viewsAs()
    {
        return session('masterinbox_view_as') || request()->input('view_as');
    }
}
