<?php

namespace Modules\MasterInbox\Tests;

use App\Conversation;
use App\Mailbox;
use App\Thread;
use App\User;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;
use Modules\MasterInbox\Http\Controllers\InboxController;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\Features;
use Modules\MasterInbox\Services\Listing;

/** Exercise the installed FreeScout classes with an isolated, synthetic help desk. */
final class BaseTest
{
    private $app;
    private $session;
    private $checks = 0;
    private $password;
    private $compiled;

    /** Construct a fresh container without loading the site's bootstrap, environment or cache. */
    private function boot()
    {
        $root = dirname(__DIR__, 3);
        $app = $this->app = new Application($root);
        $this->compiled = __DIR__.'/.views-'.bin2hex(random_bytes(5));
        mkdir($this->compiled, 0700);
        $app->instance('env', 'testing');
        $app->instance('config', new \Illuminate\Config\Repository([
            'app' => ['locale' => 'en', 'custom_number' => true, 'fallback_locale' => 'en', 'timezone' => 'UTC', 'url' => 'https://inbox.invalid'],
            'database' => ['default' => 'fixture', 'connections' => [
                'fixture' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            ]],
            'session' => ['driver' => 'array', 'cookie' => 'fixture', 'path' => '/', 'domain' => null, 'secure' => true, 'lifetime' => 30, 'lottery' => [0, 1]],
            'cache' => ['default' => 'array', 'stores' => ['array' => ['driver' => 'array']]],
            'auth' => [
                'defaults' => ['guard' => 'web'],
                'guards' => ['web' => ['driver' => 'session', 'provider' => 'users']],
                'providers' => ['users' => ['driver' => 'eloquent', 'model' => User::class]],
            ],
            'filesystems' => ['default' => 'local', 'disks' => ['local' => ['driver' => 'local', 'root' => $this->compiled, 'url' => 'https://inbox.invalid/storage']]],
            'view' => ['paths' => [__DIR__, $root.'/resources/views'], 'compiled' => $this->compiled],
        ]));
        Facade::setFacadeApplication($app);
        // No private file of the help desk can be reached: the only disk is the empty folder of this run.
        foreach ([
            'Eventy' => \TorMorten\Eventy\Facades\Events::class, 'Route' => Route::class,
            'DB' => DB::class, 'Helper' => \App\Misc\Helper::class,
            'Schema' => \Illuminate\Support\Facades\Schema::class,
            'Auth' => \Illuminate\Support\Facades\Auth::class,
            'MailHelper' => \App\Misc\Mail::class, 'Session' => \Illuminate\Support\Facades\Session::class,
            'Cache' => \Illuminate\Support\Facades\Cache::class,
        ] as $name => $class) {
            class_alias($class, $name);
        }
        foreach ([
            \Illuminate\Filesystem\FilesystemServiceProvider::class,
            \Illuminate\Translation\TranslationServiceProvider::class,
            \Illuminate\Validation\ValidationServiceProvider::class,
            \Illuminate\Database\DatabaseServiceProvider::class,
            \Illuminate\Cache\CacheServiceProvider::class,
            \Illuminate\Session\SessionServiceProvider::class,
            \Illuminate\Cookie\CookieServiceProvider::class,
            \Illuminate\Auth\AuthServiceProvider::class,
            \Illuminate\Hashing\HashServiceProvider::class,
            \Illuminate\View\ViewServiceProvider::class,
            \TorMorten\Eventy\EventServiceProvider::class,
            \TorMorten\Eventy\EventBladeServiceProvider::class,
        ] as $provider) {
            $app->register($provider);
        }
        $app->boot();
        $this->session = $app['session.store'];
        $this->session->start();
        $this->request('/');
        $this->check('in-memory database only, no mail, queue or notification bindings',
            DB::connection()->getDatabaseName() === ':memory:' && DB::getDriverName() === 'sqlite'
            && !$app->bound('mailer') && !$app->bound('queue') && !$app->bound('notifications'));
        $this->seed();
        $app->make(\Illuminate\Contracts\Auth\Access\Gate::class)
            ->policy(Conversation::class, \App\Policies\ConversationPolicy::class)
            ->policy(Mailbox::class, \App\Policies\MailboxPolicy::class);
        $app['router']->middlewareGroup('web', [
            \App\Http\Middleware\TrimStrings::class,
            \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
            \App\Http\Middleware\CustomHandle::class,
        ]);
        $app['router']->aliasMiddleware('auth', \Illuminate\Auth\Middleware\Authenticate::class);
        $app['router']->aliasMiddleware('guest', \App\Http\Middleware\RedirectIfAuthenticated::class);
        // Consume viewer events locally. No broadcast transport is registered.
        $app->instance(\Illuminate\Contracts\Broadcasting\Factory::class, $this);
        Route::middleware('web')->group(function () {
            Route::get('/', \App\Http\Controllers\SecureController::class.'@dashboard')->name('dashboard');
            Route::get('/hexa/dashboard', function () { return response('alternate'); })->name('secondaryfrontend.dashboard');
            Route::get('/conversation/{id}', \App\Http\Controllers\ConversationsController::class.'@view')->name('conversations.view');
            Route::post('/login', \App\Http\Controllers\Auth\LoginController::class.'@login');
            Route::redirect('/home', '/', 302);
        });
        $app->register(\Modules\AssignedOnly\Providers\AssignedOnlyServiceProvider::class);
        $app->register(\Modules\MasterInbox\Providers\MasterInboxServiceProvider::class);
        Route::getRoutes()->refreshNameLookups();
    }

    /** Seed mailbox exclusions and deliberately overlapping visibility conditions. */
    private function seed()
    {
        DB::unprepared('
            CREATE TABLE users (id INTEGER PRIMARY KEY, first_name TEXT, last_name TEXT, email TEXT, password TEXT, remember_token TEXT, updated_at TEXT,
                role INTEGER, type INTEGER, status INTEGER, permissions TEXT, timezone TEXT);
            CREATE TABLE options (id INTEGER PRIMARY KEY, name TEXT UNIQUE, value TEXT);
            CREATE TABLE mailboxes (id INTEGER PRIMARY KEY, name TEXT, meta TEXT, email TEXT);
            CREATE TABLE notifications (id TEXT, notifiable_type TEXT, notifiable_id INTEGER, conversation_id INTEGER,
                read_at TEXT, updated_at TEXT);
            CREATE TABLE folders (id INTEGER PRIMARY KEY, mailbox_id INTEGER, user_id INTEGER, type INTEGER,
                active_count INTEGER, total_count INTEGER, created_at TEXT, updated_at TEXT);
            CREATE TABLE mailbox_user (user_id INTEGER, mailbox_id INTEGER, after_send INTEGER, hide INTEGER, mute INTEGER, access TEXT);
            CREATE TABLE customers (id INTEGER PRIMARY KEY, first_name TEXT, last_name TEXT, company TEXT);
            CREATE TABLE emails (id INTEGER PRIMARY KEY, customer_id INTEGER, email TEXT);
            CREATE TABLE threads (id INTEGER PRIMARY KEY, conversation_id INTEGER, customer_id INTEGER, type INTEGER, created_at TEXT, state INTEGER, "from" TEXT, "to" TEXT, cc TEXT, bcc TEXT);
            CREATE INDEX thread_scope ON threads(conversation_id, state);
            CREATE TABLE followers (user_id INTEGER, conversation_id INTEGER);
            CREATE TABLE conversations (id INTEGER PRIMARY KEY, number INTEGER, folder_id INTEGER, mailbox_id INTEGER, customer_id INTEGER,
                subject TEXT, preview TEXT, customer_email TEXT, user_id INTEGER, created_by_user_id INTEGER,
                state INTEGER, status INTEGER, last_reply_from INTEGER, created_at TEXT, last_reply_at TEXT);
        ');
        require_once dirname(__DIR__).'/Database/Migrations/2026_04_26_190000_create_master_inbox_user_states_table.php';
        (new \CreateMasterInboxUserStatesTable())->up();
        require_once dirname(__DIR__).'/Database/Migrations/2026_12_28_000000_create_master_inbox_views_table.php';
        (new \CreateMasterInboxViewsTable())->up();
        require_once dirname(__DIR__).'/Database/Migrations/2026_12_28_000100_add_master_inbox_snooze.php';
        (new \AddMasterInboxSnooze())->up();
        $this->password = bin2hex(random_bytes(12));
        $hash = password_hash($this->password, PASSWORD_BCRYPT, ['cost' => 4]);
        foreach ([1 => 'Admin', 2 => 'Zoe', 3 => 'Ada', 4 => 'Empty', 5 => 'Disabled', 6 => 'Sam'] as $id => $name) {
            DB::table('users')->insert([
                'id' => $id, 'first_name' => $name, 'last_name' => 'Staff', 'email' => $id.'@example.invalid',
                'password' => $hash, 'timezone' => 'UTC', 'type' => User::TYPE_USER,
                'role' => $id === 1 ? User::ROLE_ADMIN : User::ROLE_USER,
                'status' => $id === 5 ? User::STATUS_DISABLED : User::STATUS_ACTIVE,
                'permissions' => json_encode($id === 2 ? [User::PERM_ONLY_ASSIGNED_TICKETS => true] :
                    ($id === 6 ? [\Modules\AssignedOnly\Providers\AssignedOnlyServiceProvider::PERM_ASSIGNED_ONLY => true] : [])),
            ]);
        }
        foreach ([1 => 'Zulu', 2 => 'Alpha', 3 => 'Archived', 4 => 'Hidden'] as $id => $name) {
            DB::table('mailboxes')->insert(['id' => $id, 'name' => $name,
                'meta' => json_encode($id === 3 ? ['st' => Mailbox::STATE_ARCHIVED] : [])]);
        }
        foreach ([2, 3, 6] as $user) {
            foreach ([1, 3, 4] as $mailbox) {
                DB::table('mailbox_user')->insert(['user_id' => $user, 'mailbox_id' => $mailbox, 'hide' => (int)($mailbox === 4)]);
            }
        }
        DB::table('folders')->insert(['id' => 1, 'mailbox_id' => 1, 'type' => \App\Folder::TYPE_ASSIGNED]);
        DB::table('customers')->insert([
            ['id' => 1, 'first_name' => 'Ava', 'last_name' => 'Stone', 'company' => 'Discovery'],
            ['id' => 2, 'first_name' => 'Will', 'last_name' => 'Lake', 'company' => 'Sample'],
        ]);
        DB::table('emails')->insert(['customer_id' => 1, 'email' => 'alternate@example.invalid']);
        DB::table('emails')->insert(['customer_id' => 1, 'email' => 'sender@example.invalid']);
        DB::table('threads')->insert(['conversation_id' => 1, 'state' => Thread::STATE_DRAFT, 'cc' => 'copy@example.invalid']);
        DB::table('followers')->insert(['conversation_id' => 3, 'user_id' => 2]);
        DB::table('followers')->insert(['conversation_id' => 3, 'user_id' => 6]);
        foreach ([1, 1, 1, 1, 2, 3, 4, 1] as $offset => $mailbox) {
            $id = $offset + 1;
            DB::table('conversations')->insert([
                'id' => $id, 'number' => $id + 90, 'folder_id' => 1, 'mailbox_id' => $mailbox, 'customer_id' => $id === 1 ? 1 : 2,
                'subject' => $id === 1 ? 'Zebra' : 'Alpha '.$id, 'preview' => '<script>danger()</script>',
                'customer_email' => 'sender@example.invalid', 'user_id' => $id === 1 || $id >= 5 ? 2 : 3,
                'created_by_user_id' => $id === 2 ? 2 : null,
                'state' => $id === 8 ? Conversation::STATE_DELETED : Conversation::STATE_PUBLISHED,
                'status' => [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING,
                    Conversation::STATUS_CLOSED, Conversation::STATUS_SPAM][$offset % 4],
                'last_reply_from' => $id === 2 ? Conversation::PERSON_USER : Conversation::PERSON_CUSTOMER,
                'created_at' => '2020-01-0'.$id.' 00:00:00',
            ]);
        }
    }

    /** Accept only the expected local presence event and never deliver it. */
    public function queue($event)
    {
        if (!$event instanceof \App\Events\RealtimeConvView) {
            throw new \RuntimeException('Unexpected broadcast attempted');
        }
    }

    /** Bind an isolated request and session to framework helpers. */
    private function request($path, $method = 'GET', $data = [])
    {
        $request = Request::create('https://inbox.invalid'.$path, $method, $data);
        $request->setLaravelSession($this->session);
        $this->app->instance('request', $request);
        return $request;
    }

    /** Dispatch a module route through authentication and middleware. */
    public function visit($path, $method = 'GET', $data = [], $headers = [])
    {
        $request = $this->request($path, $method, $data);
        $request->headers->add($headers);
        return $this->app['router']->dispatch($request);
    }

    /** Retrieve the controller's scoped data for exact row assertions. */
    public function listing($data = [])
    {
        $request = $this->request('/master-inbox', 'GET', $data);
        return (new InboxController())->index($request, new Access(), new Listing())->getData();
    }

    /** Print each check and stop on its first failing assertion. */
    public function check($name, $ok)
    {
        if (!$ok) {
            throw new \RuntimeException('FAIL '.$name);
        }
        echo 'PASS '.++$this->checks.' '.$name.PHP_EOL;
    }

    /** Match a denial from middleware, the policy or scoped model resolution. */
    public function denied($name, $expected, callable $run)
    {
        $status = 200;
        try {
            $run();
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $status = $e->getStatusCode();
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            $status = 404;
        } catch (\Illuminate\Auth\AuthenticationException $e) {
            $status = 401;
        }
        $this->check($name, $status === $expected);
    }

    /** Exercise the real sign-in controller, switch and route exclusions without production credentials. */
    private function landing()
    {
        $this->denied('guest cannot read inbox', 401, fn() => $this->visit('/master-inbox'));
        $this->check('default landing switch off', !Features::landing());
        $login = $this->visit('/login', 'POST', ['email' => '1@example.invalid', 'password' => $this->password]);
        $this->check('FreeScout sign-in sends staff to /home', auth()->id() == 1 && $login->getTargetUrl() === url('/home'));
        $this->check('home redirects to the dashboard', $this->visit('/home')->getTargetUrl() === '/');
        $this->check('default dashboard preserved', trim($this->visit('/')->getContent()) === 'dashboard');
        $this->check('settings rendered for admin', str_contains($this->visit('/master-inbox/settings')->getContent(), 'Open All Mail'));
        $this->denied('invalid setting rejected', 422, fn() => $this->visit('/master-inbox/settings', 'POST', ['landing' => 'yes']));
        $this->visit('/master-inbox/settings', 'POST', ['landing' => '1']);
        $this->check('All Mail after dashboard', $this->visit('/')->getTargetUrl() === route('master_inbox.index', ['status' => 'all']));
        $this->check('alternate dashboard supported', $this->visit('/hexa/dashboard')->isRedirect(route('master_inbox.index', ['status' => 'all'])));
        $this->check('legacy dashboard bypass', trim($this->visit('/?legacy=1')->getContent()) === 'dashboard');
        $this->check('explicit alternate UI bypass', $this->visit('/hexa/dashboard?hexa=1')->getContent() === 'alternate');
        $direct = $this->visit('/conversation/1');
        $this->check('direct ticket resolves to Core folder', $direct->getTargetUrl() === url('/conversation/1').'?folder_id=1');
        $ticket = $this->visit('/conversation/1?folder_id=1');
        $this->check('FreeScout opens direct ticket with landing on', trim($ticket->getContent()) === 'ticket 1');
        $this->session->put('url.intended', url('/conversation/1'));
        auth()->logout();
        $login = $this->visit('/login', 'POST', ['email' => '1@example.invalid', 'password' => $this->password]);
        $this->check('intended ticket wins at sign-in', $login->getTargetUrl() === url('/conversation/1'));
        $this->visit('/master-inbox/settings', 'POST', ['landing' => '0']);
        $this->check('dashboard restored without deploy', trim($this->visit('/')->getContent()) === 'dashboard');
    }

    /** Assert exact rows and counts plus date, scope, search and sort behavior. */
    private function lists()
    {
        $data = $this->listing();
        $this->check('default All Mail, unpublished excluded', $data['params']['status'] === 'all' && $data['conversations']->total() === 7);
        $html = $this->visit('/master-inbox')->getContent();
        $this->check('escaped preview and working ticket URL', !str_contains($html, '<script>danger()') && str_contains($html, '/conversation/1'));
        $this->check('theme-neutral inbox and settings', !preg_match('/#[0-9a-f]{3,8}\b|rgba?\(|style\s*=/i', $html.$this->visit('/master-inbox/settings')->getContent()));
        $this->check('empty search form after FreeScout normalization',
            $this->visit('/master-inbox?mailbox=&q=')->isSuccessful());
        $this->check('mailbox filter scopes counts', $this->listing(['mailbox' => 2])['counts']['all'] === 1);
        foreach (['inbox' => 2, 'responded' => 1, 'closed' => 1, 'drafts' => 1, 'spam' => 1, 'all' => 4] as $key => $count) {
            $data = $this->listing(['status' => $key, 'mailbox' => 1]);
            $this->check('folder '.$key.' count and rows', $data['counts'][$key] === $count && $data['conversations']->count() === $count);
        }
        foreach (['Zebra', '91', 'copy@', 'alternate@', 'Discovery', 'Ava'] as $search) {
            $data = $this->listing(['q' => $search]);
            $this->check('search '.$search, $data['conversations']->pluck('id')->all() === [1] && $data['counts']['all'] === 1);
        }
        foreach (['mailbox' => [5, 4], 'customer' => [1, 7], 'conversation' => [2, 1],
            'assigned' => [2, 7], 'status' => [1, 4], 'activity' => [1, 7]] as $sort => $expected) {
            foreach (['asc', 'desc'] as $offset => $direction) {
                $data = $this->listing(compact('sort', 'direction'));
                $this->check('sort '.$sort.' '.$direction, $data['conversations']->first()->id === $expected[$offset]);
            }
        }
        foreach (['sort' => 'arbitrary', 'direction' => 'sideways', 'status' => 'missing', 'q' => ['x'],
            'mailbox' => '1x', 'page' => '-1', 'filters' => ['missing' => 'x'], 'view_as' => 'abc'] as $key => $value) {
            $this->denied('bad '.$key, 422, fn() => $this->listing([$key => $value]));
        }
        $this->denied('oversized search', 422, fn() => $this->listing(['q' => str_repeat('a', 201)]));
    }

    /** Confirm mailbox, ownership, role, watcher and read-only boundaries. */
    private function access()
    {
        $hide = '/master-inbox/hide-needs-attention/';
        $this->denied('disabled View As target', 404, fn() => $this->listing(['view_as' => 5]));
        $this->denied('unknown View As target', 404, fn() => $this->listing(['view_as' => 999]));
        $data = $this->listing(['view_as' => 2]);
        $this->check('View As assigned, creator and watched only', $data['conversations']->pluck('id')->all() === [3, 2, 1]);
        $this->check('View As counts restricted', $data['counts']['all'] === 3 && $data['counts']['spam'] === 0);
        $this->check('AssignedOnly module permission', $this->listing(['view_as' => 6])['conversations']->pluck('id')->all() === [3]);
        $this->check('empty mailbox scope', $this->listing(['view_as' => 4])['counts']['all'] === 0);
        $this->denied('out of scope mailbox', 404, fn() => $this->listing(['view_as' => 2, 'mailbox' => 2]));
        $this->denied('explicit impersonated write', 403, fn() => $this->visit($hide.'1', 'POST', ['view_as' => 2]));
        $html = $this->visit('/master-inbox?view_as=2')->getContent();
        $this->check('read-only notice and no action controls', str_contains($html, 'read-only') && !str_contains($html, 'data-url=') && !str_contains($html, 'href="https://inbox.invalid/conversation/'));
        $this->denied('omitted View As on write', 403, fn() => $this->visit($hide.'1', 'POST'));
        $this->denied('zero View As on write', 403, fn() => $this->visit($hide.'1', 'POST', ['view_as' => 0]));
        $this->denied('settings cannot save in View As', 403, fn() => $this->visit('/master-inbox/settings', 'POST', ['landing' => '1']));
        $this->check('no state after denied actions', DB::table('master_inbox_user_states')->count() === 0 && !Features::landing());
        $this->visit('/master-inbox?view_as=0');
        auth()->setUser(User::findOrFail(2));
        $this->denied('non-admin cannot impersonate', 403, fn() => $this->visit('/master-inbox?view_as=1'));
        $this->denied('staff cannot change settings', 403, fn() => $this->visit('/master-inbox/settings', 'POST', ['landing' => '1']));
        $this->denied('staff cannot read settings', 403, fn() => $this->visit('/master-inbox/settings'));
        $this->check('restricted search excludes other users', $this->listing(['q' => 'Alpha 4'])['conversations']->total() === 0);
        foreach ([4 => 'not assigned', 5 => 'unrelated mailbox', 6 => 'archived', 7 => 'hidden', 8 => 'deleted'] as $id => $name) {
            $this->denied('deny '.$name.' hide', 404, fn() => $this->visit($hide.$id, 'POST'));
        }
        $this->denied('malformed ticket id', 404, fn() => $this->visit($hide.'1x', 'POST'));
        $this->check('hide own flag', $this->visit($hide.'1', 'POST')->getStatusCode() === 200);
        $this->check('already hidden rejected', $this->visit($hide.'1', 'POST')->getStatusCode() === 422);
        $this->check('closed ticket cannot be hidden', $this->visit($hide.'3', 'POST')->getStatusCode() === 422);
        $this->check('personal dismissal persisted', !$this->listing(['q' => 'Zebra'])['conversations']->first()->mi_needs_attention);
        auth()->setUser(User::findOrFail(3));
        $this->check('another person still sees flag', $this->listing(['q' => 'Zebra'])['conversations']->first()->mi_needs_attention);
        $this->check('normal staff see only their visible mailbox', $this->listing()['conversations']->pluck('id')->all() === [4, 3, 2, 1]);
    }

    /** Check the designed page with nothing added: folders, cells, menus, empty states and the style sheet's contract. */
    private function design()
    {
        auth()->setUser(User::findOrFail(1));
        $html = $this->visit('/master-inbox?q=Alpha')->getContent();
        $this->check('six folders with counts and one current', substr_count($html, 'mi-folder-count') === 6 && substr_count($html, 'aria-current="page"') === 1);
        $menu = strstr(strstr($html, 'id="mi-list-menu"'), '</div>', true);
        $this->check('six orders, the one in use with its direction', substr_count($menu, '<a href=') === 6 && substr_count($menu, 'aria-current="true"') === 1
            && str_contains($menu, 'Descending') && str_contains($menu, 'sort=activity&amp;direction=asc'));
        $cards = preg_split('/(?=<li data-ticket=)/', $html);
        array_shift($cards);
        $this->check('every card says who, when, what, where, in which state and whose', count($cards) === 6 && !array_filter($cards, function ($card) {
            foreach (['class="mi-name"', '<time', 'mi-subject', 'class="mi-text"', 'mi-chip mi-box', 'mi-chip mi-state-', 'class="mi-owner'] as $part) {
                if (substr_count($card, $part) !== 1) {
                    return true;
                }
            }
            return false;
        }));
        $this->check('one state chip, with the flag in its place where one shows', substr_count($html, 'mi-chip mi-state-attention" title="Active, quiet') + substr_count($html, 'mi-chip mi-state-attention" title="Pending, quiet') === 3
            && str_contains($html, 'mi-state-closed" title="Status: Closed"') && !str_contains($html, 'Awaiting Reply'));
        $this->check('Responded on open tickets we answered last, and the address beside the name', substr_count($html, 'mi-says"') === 1 && substr_count($html, 'class="mi-address" title="sender@example.invalid"') === 6);
        $this->check('the flag is hidden from an icon on the card', substr_count($html, 'class="mi-ib mi-hide-flag-btn"') === 3);
        $this->check('the page and its menu entry are called Inbox', str_contains($html, 'glyphicon-th-list"></i> Inbox</a>') && !str_contains($html, 'Master Inbox') && !str_contains($this->visit('/master-inbox/settings')->getContent(), 'Master Inbox'));
        $this->check('waiting on us is one mark, on open tickets the customer wrote on', substr_count($html, '<span class="sr-only">Waiting on us</span>') === substr_count($html, 'mi-card mi-waiting"')
            && substr_count($html, 'mi-card mi-waiting"') === 2);
        $this->check('the assigned person is initials with the full name', str_contains($html, 'title="Assigned to Ada Staff" aria-label="Assigned to Ada Staff">AS</span>'));
        $this->check('mailbox entry keeps folder and search', (bool)preg_match('/status=all&amp;[^"]*q=Alpha&amp;mailbox=2"/', $html));
        $as = strstr(strstr($html, 'id="mi-as"'), '</div>', true);
        $this->check('View As keeps folder and search', (bool)preg_match('/status=all&amp;[^"]*q=Alpha&amp;view_as=2"/', $as));
        $empty = ['mi-bulk"', 'ids[]"', 'data-mi-all', 'id="mi-panel"', 'mi-place', 'mi-pill', 'mi-pane"'];
        $this->check('empty extension points and places leave nothing', str_replace($empty, '', $html) === $html);
        $this->unnamed($html);
        $this->check('every icon used is drawn', !array_diff($this->icons($html), array_keys(\Modules\MasterInbox\Screen\Icons::SHAPES)));
        $settings = $this->visit('/master-inbox/settings')->getContent();
        $names = array_merge(['landing'], array_keys(Features::PARTS));
        $this->check('every switch once, with its line of help', $names === array_values(array_filter($names, function ($key) use ($settings) {
            return substr_count($settings, 'type="checkbox" name="'.$key.'"') === 1 && substr_count($settings, 'type="hidden" name="'.$key.'" value="0"') === 1
                && str_contains($settings, 'id="mi-'.$key.'-help"');
        })) && str_contains($settings, 'name="interval"'));
        $this->check('search and mailbox are named with a way out', substr_count($html, 'title="Remove: ') === 1
            && substr_count($this->visit('/master-inbox?q=Alpha&mailbox=2')->getContent(), 'title="Remove: ') === 2);
        $this->check('no filter button without filters', !str_contains($html, 'id="mi-filters"'));
        $this->check('no empty settings section', !str_contains($settings, 'mi-more') && str_contains($settings, 'onoffswitch'));
        $this->check('search without a match says so', str_contains($this->visit('/master-inbox?q=nothing-like-this')->getContent(), 'No tickets in All Mail match your search.'));
        $this->check('page past the end leads back', str_contains($this->visit('/master-inbox?page=9')->getContent(), 'Go to the first page'));
        auth()->setUser(User::findOrFail(4));
        $this->check('folder without tickets is named', str_contains($this->visit('/master-inbox?status=spam')->getContent(), 'There are no tickets in Spam.'));

        // The names of colors and sizes stand in the sheet that the list and the ticket in its pane share.
        list($parts, $screen, $pane) = array_map(function ($name) { return file_get_contents(dirname(__DIR__).'/Public/css/'.$name.'.css'); }, ['parts', 'screen', 'pane']);
        $css = $parts.$screen.$pane;
        $version = json_decode(file_get_contents(dirname(__DIR__).'/module.json'), true)['version'];
        $this->check('both style sheets on both pages, with the version', !array_filter(['parts', 'screen'], function ($name) use ($html, $settings, $version) {
            return !str_contains($html, 'modules/masterinbox/css/'.$name.'.css?v='.$version.'-') || !str_contains($settings, 'modules/masterinbox/css/'.$name.'.css?v='.$version.'-');
        }));
        preg_match_all('/<script src="[^"]*js\/(\w+)\.js\?v=([^"-]+)-\d+"/', $html, $scripts);
        $this->check('only the scripts this page needs, each with the version', $scripts[1] === ['screen', 'list', 'actions'] && array_unique($scripts[2]) === [$version]);
        list($defaults, $rules) = explode("\n}\n", substr($css, strpos($css, ':where(:root)')), 2);
        preg_match_all('/^\s*(--mi-[a-z0-9-]+):/m', $defaults, $defined);
        preg_match_all('/var\((--mi-[a-z0-9-]+)/', $css, $used);
        $this->check('every style property defined and used', !array_diff($used[1], $defined[1]) && !array_diff($defined[1], $used[1]));
        $this->check('fixed colors only as defaults', !preg_match('/:[^;{}]*(?:#[0-9a-f]{3,8}\b|rgba?\(|hsla?\(|\b(?:white|black)\b(?!-))/i', $rules));
        $readme = file_get_contents(dirname(__DIR__).'/README.md');
        $this->check('every style property in the README', !array_filter($defined[1], function ($name) use ($readme) {
            return !str_contains($readme, '`'.$name.'`');
        }));
        // The extension checks that follow expect the person the access checks ended with.
        auth()->setUser(User::findOrFail(3));
    }

    /** Every button and link that shows only an icon has a name for a screen reader and a hover text. */
    public function unnamed($html)
    {
        preg_match_all('/<(?:button|a) [^>]*class="mi-ib[^>]*>(?:<svg.*?<\/svg>)?(?:<span>[^<]*<\/span>)?/s', $html, $icons);
        $bad = array_filter($icons[0], function ($icon) {
            return !str_contains($icon, 'title="') || (!str_contains($icon, 'aria-label="') && !str_contains($icon, '<span>'));
        });
        $this->check('every icon button is named ('.count($icons[0]).')', $icons[0] && !$bad);
    }

    /** The names of all icons a page points to. */
    public function icons($html)
    {
        preg_match_all('/href="#mi-i-([a-z-]+)"/', $html, $used);
        return array_unique($used[1]);
    }

    /** Fill every extension point with three more items, as when several feature modules are on together. */
    private function filled()
    {
        $kinds = ['columns' => ['value' => function () { return 'Cell'; }], 'filters' => ['apply' => function () {}],
            'folders' => ['apply' => function ($group) { $group->where('conversations.id', 1); }]];
        foreach ($kinds as $kind => $definition) {
            \Eventy::addFilter('masterinbox.'.$kind, function ($items) use ($kind, $definition) {
                foreach (['one', 'two', 'three'] as $name) {
                    $items['more_'.$name] = $definition + ['label' => ucfirst($kind).' '.$name];
                }
                return $items;
            });
        }
        foreach (['row', 'bulk'] as $kind) {
            \Eventy::addFilter('masterinbox.'.$kind.'_actions', function ($items) use ($kind) {
                foreach (['one', 'two', 'three'] as $name) {
                    $items[] = ['label' => ucfirst($kind).' '.$name, 'url' => '/fixture'];
                }
                return $items;
            }, 21, 1);
        }
        foreach (['panel', 'settings'] as $place) {
            foreach (['one', 'two', 'three'] as $name) {
                \Eventy::addAction('masterinbox.'.$place, function () use ($place, $name) {
                    echo '<section>'.ucfirst($place).' '.$name.'</section>';
                }, 21, 1);
            }
        }
        $html = $this->visit('/master-inbox?q=Alpha')->getContent();
        foreach (['columns' => 1, 'filters' => 1, 'folders' => 1, 'row' => 6, 'bulk' => 1, 'panel' => 1] as $kind => $least) {
            $at = array_map(function ($name) use ($html, $kind) { return strpos($html, ucfirst($kind).' '.$name); }, ['one', 'two', 'three']);
            $sorted = $at;
            sort($sorted);
            $this->check('three more '.$kind.' in order', !in_array(false, $at, true) && $at === $sorted && substr_count($html, ucfirst($kind).' three') >= $least);
        }
        $this->check('added filters stand in the filter menu', strpos($html, 'id="mi-filters"') < strpos($html, 'name="filters[more_one]"')
            && str_contains($html, 'popovertarget="mi-filters"'));
        $this->check('one checkbox a ticket and one for all in each bar', substr_count($html, 'form="mi-bulk" name="ids[]"') === 6
            && substr_count($html, 'data-mi-all title=') === 2);
        $this->check('an added column carries its label on the card', substr_count($html, 'mi-cell-more_three mi-chip" title="Columns three: Cell"') === 6);
        $this->places();
        $this->check('display-only column is not a sort link', !str_contains($html, 'sort=more_one') && str_contains($html, 'sort=fixture_number'));
        $settings = $this->visit('/master-inbox/settings')->getContent();
        $this->check('three more settings sections', substr_count($settings, '<section>') === 3 && str_contains($settings, 'mi-more'));
        $this->check('no fixed color with everything filled', !preg_match('/(?<!&)#[0-9a-f]{3,8}\b|rgba?\(|style\s*=/i', preg_replace('/#\d+ /', '', $html.$settings)));
        $html = $this->visit('/master-inbox?view_as=2')->getContent();
        $this->check('View As shows no checkbox or action', !str_contains($html, 'type="checkbox"') && !str_contains($html, 'Row one') && !str_contains($html, 'Bulk one'));
        $this->visit('/master-inbox?view_as=0');
    }

    /** Fill every named place and find it once where the README says it stands. */
    private function places()
    {
        $say = function ($name, $context, $ticket) {
            echo '<i data-in="'.$name.'-'.($ticket ? $ticket->id : 'page').'"></i>';
        };
        \Eventy::addAction('masterinbox.place', $say, 20, 3);
        $html = $this->visit('/master-inbox?q=Alpha')->getContent();
        $readme = file_get_contents(dirname(__DIR__).'/README.md');
        $names = \Modules\MasterInbox\Screen\Places::NAMES;
        foreach (['page_command' => 'page', 'page_notice' => 'page', 'list_top' => 'page', 'card_mark' => 2, 'card_actions' => 2] as $name => $of) {
            $this->check('place '.$name, substr_count($html, 'mi-place-'.$name.'"><i data-in="'.$name.'-'.$of.'"') === 1);
        }
        $this->check('every place in the README', !array_filter($names, function ($name) use ($readme) { return !str_contains($readme, '`'.$name.'`'); }));
        \Eventy::removeAction('masterinbox.place', $say, 20);
    }

    /** The entries declared for Hexa Core's menu, and nothing printed twice once that shows them. */
    private function menu()
    {
        auth()->setUser(User::findOrFail(1));
        $print = function ($hook) { ob_start(); \Eventy::action($hook); return ob_get_clean(); };
        $this->visit('/master-inbox');
        $entries = \Eventy::filter('hexacore.menu', ['other' => []]);
        $this->check('three entries declared beside others', array_keys($entries) === ['other', 'masterinbox', 'masterinbox_mailboxes', 'masterinbox_settings']
            && array_column($entries, 'label') === ['Inbox', 'All mailboxes', 'Inbox settings'] && array_column($entries, 'group') === ['work', 'mailboxes', 'manage.desk']
            && $entries['masterinbox']['class'] === 'mi-strip-inbox' && route($entries['masterinbox_mailboxes']['route'], $entries['masterinbox_mailboxes']['params']) === 'https://inbox.invalid?legacy=1');
        $this->check('printed as before while no menu shows them', str_contains($print('menu.append'), 'mi-strip-inbox') && str_contains($print('menu.manage.append'), 'Inbox settings'));
        \Eventy::addFilter('hexacore.menu.ready', $ready = function () { return true; });
        $this->check('only New ticket is printed once a menu does', str_contains($print('menu.append'), 'mi-strip-new') && !str_contains($print('menu.append'), 'mi-strip-inbox') && $print('menu.manage.append') === '');
        \Eventy::removeFilter('hexacore.menu.ready', $ready);
        $manages = $entries['masterinbox_settings']['can'];
        $this->check('settings for administrators', $manages());
        $this->visit('/master-inbox?view_as=2');
        $this->check('and not in View As', !$manages());
        $this->visit('/master-inbox?view_as=0');
        auth()->setUser(User::findOrFail(3));
        $this->check('nor for staff', !$manages());
    }

    /** Register disposable hooks and try predicates that also match forbidden tickets. */
    private function extensions()
    {
        \Eventy::addFilter('masterinbox.columns', function ($items) {
            $items['fixture_number'] = ['label' => 'Ticket number', 'sort' => 'conversations.number',
                'value' => fn($ticket, $context) => 'Number '.$ticket->number];
            return $items;
        });
        \Eventy::addFilter('masterinbox.filters', function ($items) {
            $items['fixture_filter'] = ['label' => 'Test filter', 'options' => ['one' => 'First'],
                'apply' => fn($group, $value, $context) => $group->where('conversations.id', 1)->orWhere('conversations.id', 5)];
            return $items;
        });
        \Eventy::addFilter('masterinbox.folders', function ($items) {
            $items['fixture_folder'] = ['label' => 'Demo folder',
                'apply' => fn($group, $value, $context) => $group->where('conversations.id', 2)->orWhere('conversations.id', 5)];
            return $items;
        });
        \Eventy::addFilter('masterinbox.row_actions', fn($items, $ticket) => [
            ['label' => 'Fixture row', 'url' => '/fixture/'.$ticket->id],
        ], 20, 2);
        \Eventy::addFilter('masterinbox.bulk_actions', fn($items) => [['label' => 'Fixture bulk', 'url' => '/fixture']]);
        \Eventy::addAction('masterinbox.panel', function ($list, $context, $params) {
            echo 'Fixture panel '.(int)$list->total();
        }, 20, 3);
        \Eventy::addAction('masterinbox.settings', function ($admin) {
            echo 'Fixture settings '.(int)$admin->id;
        });
        $data = $this->listing(['filters' => ['fixture_filter' => 'one']]);
        $this->check('extension filter cannot widen scope', $data['counts']['all'] === 1 && $data['conversations']->pluck('id')->all() === [1]);
        $this->check('blank extension filter ignored', $this->visit('/master-inbox?filters[fixture_filter]=')->isSuccessful());
        $this->denied('invalid filter option', 422, fn() => $this->listing(['filters' => ['fixture_filter' => 'bad']]));
        $data = $this->listing(['status' => 'fixture_folder']);
        $this->check('extension folder cannot widen scope', $data['counts']['fixture_folder'] === 1 && $data['conversations']->pluck('id')->all() === [2]);
        $html = $this->visit('/master-inbox?sort=fixture_number')->getContent();
        foreach (['Ticket number', 'Number 94', 'Test filter', 'Demo folder', 'Fixture row', 'Fixture bulk', 'Fixture panel 4'] as $token) {
            $this->check('hook renders '.$token, str_contains($html, $token));
        }
        auth()->setUser(User::findOrFail(1));
        $this->check('settings hook', str_contains($this->visit('/master-inbox/settings')->getContent(), 'Fixture settings 1'));
        $html = $this->visit('/master-inbox?view_as=2')->getContent();
        $this->check('View As excludes extension actions', !str_contains($html, 'Fixture row') && !str_contains($html, 'Fixture bulk'));
        $this->visit('/master-inbox?view_as=0');
    }

    /** Exercise the 50-row boundary, stable ties and query count with 10,000 extra tickets. */
    private function large()
    {
        DB::statement("WITH RECURSIVE ids(n) AS (SELECT 9 UNION ALL SELECT n+1 FROM ids WHERE n<10008)
            INSERT INTO conversations (id, number, mailbox_id, customer_id, subject, user_id, state, status, created_at)
            SELECT n, n, 1, 2, 'Tied subjects', 3, ?, ?, '2020-02-01 00:00:00' FROM ids",
            [Conversation::STATE_PUBLISHED, Conversation::STATUS_ACTIVE]);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $page = $this->listing();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->check('10,007 published tickets, page size 50', $page['counts']['all'] === 10007 && $page['conversations']->count() === 50);
        $this->check('bounded list queries ('.$queries.' with one extra folder)', $queries <= 10);
        $second = $this->listing(['page' => 2]);
        $this->check('stable tie order across pages', $page['conversations']->last()->id === 9959 && $second['conversations']->first()->id === 9958);
        $this->check('last partial page', $this->listing(['page' => 201])['conversations']->count() === 7);
        foreach (array_keys(Listing::COLUMNS) as $key) {
            $listing = $this->listing(['sort' => $key, 'view_as' => 2]);
            $this->check('large restricted sort '.$key, $listing['conversations']->total() === 3 && $listing['conversations']->count() === 3);
        }
        $this->check('large search counts', $this->listing(['q' => 'Tied subjects'])['counts']['all'] === 10000);
    }

    /** Remove only compiled test templates, then let the in-memory database disappear. */
    public function run($part = null)
    {
        try {
            $this->boot();
            if ($part) {
                $part->run($this);
                echo 'TOTAL '.$this->checks.' passed'.PHP_EOL;
                return;
            }
            $this->landing();
            $this->lists();
            $this->access();
            $this->design();
            $this->menu();
            $this->extensions();
            $this->large();
            $this->filled();
            echo 'TOTAL '.$this->checks.' passed'.PHP_EOL;
        } finally {
            if ($this->compiled && is_dir($this->compiled)) {
                foreach (glob($this->compiled.'/*.php') as $file) {
                    unlink($file);
                }
                rmdir($this->compiled);
            }
        }
    }
}
