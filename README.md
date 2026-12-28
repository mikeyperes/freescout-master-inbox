# freescout-master-inbox

Master Inbox brings published conversations from accessible mailboxes into one list. Other FreeScout modules can extend the list and own their actions. Master Inbox leaves ticket delivery, notifications and mailbox management to FreeScout.

## Identity

- FreeScout module `MasterInbox`, alias `masterinbox`, version `1.11.0`.
- Installed at `Modules/MasterInbox`. Public assets resolve through `public/modules/masterinbox`.
- Requires FreeScout 1.8.241 and its Laravel, Eventy and Bootstrap components. No new runtime libraries.
- Optional AssignedOnly supplies the watched-ticket predicate. The test suite uses AssignedOnly, PHP 8.2 and PDO SQLite. Secondary Frontend is optional.

## Install

1. Install the plain files from tag `v1.11.0` in `Modules/MasterInbox` without Git metadata. Keep the existing FreeScout database and all user state when upgrading.
2. Link `public/modules/masterinbox` to the module's `Public` directory.
3. On installation or upgrade, run only this module's migrations with `php artisan migrate --path=Modules/MasterInbox/Database/Migrations --force`. Enable the module through Manage → Modules (FreeScout API `App\Module::setActive('masterinbox', true)`) and run `php artisan freescout:clear-cache`. Enable saved views only after the migration completes. Confirm the inbox and settings before enabling the landing switch.

## Features

- The Inbox link at the top of each visible mailbox sidebar and dashboard card opens the same mailbox-filtered Master Inbox. Counts include active and pending tickets subject to all current exclusions.
- Keyboard shortcuts navigate with J and K, open with O, assign to me with M, close with C, compose with R, search with / and show help with ?. Each person can opt out.
- Preview opens beside the list for reading messages, adding a note, replying, assigning or changing status. It stays in view while the list scrolls, slides over the list below 1200 pixels and covers a phone screen. The full ticket retains its editor and integrations.
- Automatic refresh updates changed rows, order, totals, pagination and other viewers without opening tickets.
- Personal snooze moves a ticket to Snoozed until the deadline, manual wake or the next published customer message. Hide Flag stays independent.
- **Filters.** The Filters button opens every filter field and shows how many are on. Each search, mailbox or filter in use is named under it with its own way out. Choose an assignee or Unassigned, enter a minimum age in whole days, or set either or both creation dates. Both dates are inclusive in the effective person's timezone. Filters narrow every count. See `Filters/Fields.php`.
- **Personal views.** From a built-in folder choose Save view, enter a unique name and save. Select the new folder to reopen the query, or choose Remove view to delete just that folder. The folder intersects its saved conditions with any current toolbar filters. Stale mailbox permissions or unavailable filters make the saved view return no results. View As omits all personal folders and write controls. See `Views/Catalog.php`.
- **Waiting.** Waiting on us and Waiting on customer are presets of the same filter mechanism. Active or pending tickets where the customer wrote last await staff, and those where staff wrote last await the customer. The Waiting for column, right after Last Activity, measures elapsed time from Core's last reply clock, falling back to creation. See `Views/Waiting.php`.
- **Bulk actions.** Select tickets on one page, choose Assign, Close, Reopen, Move to mailbox or Mark as spam, select a target when needed and press Apply. The bar then lists the ticket numbers for each outcome until you choose Back to the list. See `Bulk/Actions.php`. FreeScout maintains history, counters and staff events through `changeUser`, `changeStatus` and `moveToMailbox`. These actions never compose a customer reply.
- **All Mail and folders.** The navigation link opens All Mail. Inbox is active and pending, Responded is last reply by staff, Closed and Spam use Core statuses, Drafts requires a draft thread, and All Mail includes every published ticket in scope. Folders can overlap. The six counters share one query. See `Services/FolderQuery.php`.
- **Mailbox and search.** Choose a visible mailbox or search a subject, preview, ticket number, customer address, sender or recipient header, alternate address, customer name or company. Search and mailbox limits apply to every folder count.
- **Ordering.** Click any built-in heading to switch direction. Mailbox uses name, Customer uses name with email fallback, Conversation uses subject, Assigned uses staff name, Status uses FreeScout's numeric status order and Last Activity uses last reply or creation. The ticket ID breaks ties in the same direction. See `Services/Listing.php`.
- **Access and View As.** Staff see their visible, nonarchived mailboxes. Restricted staff see tickets assigned to them, created by them or included by Core's assignment filter, such as watched tickets with AssignedOnly. Administrators can inspect an active staff member's scope in read-only mode. The notice and Stop viewing as link return them to their own view. See `Services/Access.php` and `Http/Middleware/InboxGuard.php`.
- **Needs Attention.** Active and pending tickets older than five days show the flag. Hide Flag dismisses it for five days for the current user. The ticket stays listed.
- **Screen.** Folders with counts sit in FreeScout's own side menu, which slides in on a phone. Search, the mailbox menu with a color dot for each mailbox, and View As stand above the list. A ticket that is open and waiting on staff is bold and tinted. A flagged one has a marked edge. A narrow list becomes cards with a Sort menu. See `Resources/views/` and `Public/css/inbox.css`.
- **Landing.** Manage → Master Inbox → Open All Mail after sign-in. Direct ticket links retain their intended destination. The dashboard remains available at `/?legacy=1`. Turn off the switch to restore the previous landing page immediately.

## How it is used

All routes use FreeScout's `web`, `auth` and the module's `InboxGuard` middleware. Send a session CSRF token on POST. A guest is redirected to login on normal HTML requests. Access violations fail with 403, unavailable targets with 404 and invalid fields with 422. Use the named routes to generate URLs, including on subdirectory installations.

| Method and route | Inputs | Result |
| --- | --- | --- |
| GET `/master-inbox` · `master_inbox.index` | Optional query parameters below | HTML list with counts and up to 50 rows. No JSON feed |
| GET `/master-inbox/settings` · `master_inbox.settings` | Administrator in their own view | HTML settings form and extension sections |
| POST `/master-inbox/settings` · `master_inbox.settings` | Administrator, `landing=1` or `landing=0` | 302 back to settings after saving |
| POST `/master-inbox/views` · `master_inbox.views.create` | Own account, `name` (1–80 characters), built-in status, mailbox, query and registered filters | JSON `url` for the personal folder. Invalid, duplicate or excess views return 422. |
| POST `/master-inbox/views/{id}/remove` · `master_inbox.views.remove` | Own account, positive personal view ID | JSON `url` for All Mail. Missing or foreign views return 404. Both view handlers return 404 while switched off. |
| POST `/master-inbox/bulk` · `master_inbox.bulk` | `ids[]` (1–50 distinct positive IDs), `operation` (assign, close, reopen, move, spam), `assignee` for assign or `destination` for move | The query string carries the current list filters and folder. Each locked ticket must still match that selection. JSON lists submitted IDs in `done`, `refused` and `failed`. An already satisfied status or assignment is done without a duplicate event. Invalid input returns 422, disabled returns 404. |
| POST `/master-inbox/hide-needs-attention/{conversation_id}` · `master_inbox.hide_needs_attention` | Positive decimal ticket ID. Current actor must have update access and an active flag | 200 JSON with boolean `success` and local display string `hidden_until`. A stale or ineligible flag returns 422 with `error` |

List parameters are scalar strings except for the keyed filters.

- `status` defaults to `all`. Also accepts `inbox`, `responded`, `closed`, `drafts`, `spam`, extension folder keys and the compatibility values `open`, `active`, `pending` and `sent` (Responded).
- `mailbox` is an accessible mailbox ID or blank. `q` is at most 200 characters. Blank fields clear the corresponding constraints.
- `sort` is `mailbox`, `customer`, `conversation`, `assigned`, `status`, `activity` (default) or a registered sortable column. `direction` is `asc` or `desc` (default). `page` starts at 1.
- `view_as` accepts an active user ID for administrators. Successful selection persists across Master Inbox tabs in the current session. Omission keeps the selection. Explicit GET `/master-inbox?view_as=0` ends it. Opening a different tab does not authorize writes.
- `filters[key]` accepts text up to 200 characters or an allowed option key from a registered extension. Empty values are ignored. Unregistered keys are rejected.

- `filters[assignee]` accepts a visible staff ID or `unassigned`. `filters[age]` accepts 1–99999 days. `filters[from]` and `filters[through]` take ISO calendar dates. The upper boundary is the following local midnight.
- `filters[waiting]` accepts `us` or `customer` while views are enabled. Preset folder keys are `waiting_us` and `waiting_customer`. Personal keys use `saved_` followed by the owner-scoped view ID.

## Settings

`masterinbox_entry` defaults off. `Entry/Controller.php` uses `mailbox.folders` and `mailbox.main_folders` with Core's existing templates, navigation and GET `/master-inbox?status=inbox&mailbox={id}`. The switch controls both entries without creating another route, script, template or stored folder. `Entry/Counts.php` groups all counts in one query per request. During migration, verify both links before disabling Inbox Folder through Manage → Modules. To roll back, reactivate Inbox Folder in Manage → Modules, then turn this switch off in Manage → Master Inbox.

`masterinbox_shortcuts` defaults off. When on, POST `/master-inbox/shortcuts` sets the actor's `masterinbox_keys_<user>` option to `enabled=0` or `1`. POST `/master-inbox/shortcuts/{id}` accepts only `mine` and `close` through the selected row's guarded controls. Reply focuses the preview or opens Core's composer. It never sends.

`masterinbox_preview` defaults off. GET `/master-inbox/preview/{id}` returns 20 published messages with an optional `before` cursor. POST accepts `operation` of `assign`, `status`, `note` or `reply`. Messages require a current `revision` and nonempty `body`. Only `reply` with `send=yes` triggers the native customer reply action. `Preview/Message.php` derives recipients and mailbox from the ticket. The composer uses plain text and Core delivery signatures. Open the full ticket for attachments, custom signatures and AI tools.

`masterinbox_refresh` defaults off. `masterinbox_interval` is 30 seconds by default, configurable from 15 to 3600. GET `/master-inbox/refresh` accepts the current page filters and a bounded `X-MI-Since` manifest of fragment versions. Unchanged results return 204. Changed fragments and version keys return as JSON. The viewer indicator reads the Core `conv_view` cache. Polling pauses in a hidden tab, during edits and during selection.

`masterinbox_snooze` defaults off. Run the module migrations before enabling it. POST `/master-inbox/snooze/{id}` accepts `until` as a future local `YYYY-MM-DDTHH:mm` or `wake`. The existing personal state table gains `snoozed_until` and `snoozed_after_thread`. `Snooze/Rules.php` applies the same exclusion to rows, counts and bulk selection.

Manage → Master Inbox has independent switches `filters` (`masterinbox_filters`) and `views` (`masterinbox_views`). Both default to off and accept `1` or `0`. The waiting filter belongs to views. Disabled features omit their controls and reject direct requests.

Manage → Master Inbox also accepts `bulk=1` or `bulk=0` for `masterinbox_bulk`, off by default. Omitted feature switches keep their values. The page, controls and guarded route use the same option.

`masterinbox_landing` is a FreeScout option, off by default. When enabled the successful signed-in dashboard response redirects to `/master-inbox?status=all`. Explicit legacy and alternate UI requests, AJAX, JSON, guest requests and direct ticket links are left alone. Disabling Master Inbox removes its hooks. Extensions save their own settings on their own routes.

## Stored data

The existing `master_inbox_user_states` table has one row per user and conversation. Its `needs_attention_hidden_until` timestamp controls personal flag dismissal. The session field `masterinbox_view_as` records the administrator's selected scope. The `master_inbox_views` table holds owner ID, unique per-owner name and JSON criteria. The stored keys are limited to `status`, `mailbox`, `q` and validated `filters`. Every read revalidates the criteria and starts from current permissions. No ticket copies, browser-supplied owner, sorting, pagination or View As identity are stored. Each person can keep up to 20 folders to bound count queries.

## Extension points

Register hooks in the other module's service provider when enabled. Use Eventy priority 20 and the argument count listed below. For every filter, accept the incoming array, append your definition and return the array. Use a unique lowercase key beginning with a letter, up to 64 letters, digits or underscores. Reserve the built-in column, folder and compatibility keys. Only trusted server code supplies definitions. Do not send definitions over the wire.

The context array holds `all_mode`, `effective_user`, `state_user`, `view_as_user`, `view_as_id`, `assigned_only` and the visible `mailboxes` collection. The actor is always `auth()->user()`. Never authorize an action as the person being viewed.

| Eventy name | Kind and arguments | Output and behavior |
| --- | --- | --- |
| `masterinbox.page_loaded` | Action 2, current page of tickets (Eloquent collection) and context | Runs once after decoration and before bulk actions or row rendering on every list or refresh request, including View As and empty pages. Batch read-only data for these IDs only. Leave the rows unchanged and emit no output. |
| `masterinbox.columns` | Filter 2, definitions and context | Add a keyed array with `label`, `value(ticket, context)` returning plain text or a badge list as described below, and optional `sort` set to a trusted qualified conversation column such as `conversations.number`. Omitting `sort` gives a display-only column |
| `masterinbox.filters` | Filter 2, definitions and context | Add `label`, optional `options` mapping allowed values to labels, and `apply(group, value, context)`. Without options the control accepts text. Apply validated conditions to the supplied Eloquent group. Return value ignored |
| `masterinbox.folders` | Filter 2, definitions and context | Add a view with `label` and `apply(group, key, context)`. The grouped conditions apply to its rows and count. Each additional folder adds one count query |
| `masterinbox.exclusions` | Filter 2, definitions and context | Add a unique key with `apply(group, context)` and optionally `except_folder`. Return the definitions array. Each callback adds conditions to keep rows, and its return value is ignored. |
| `masterinbox.row_actions` | Filter 3, actions, ticket and context | Append `label` and `url` for a named same-site POST route containing the ticket ID. Receives CSRF token. Suppressed in View As |
| `masterinbox.bulk_actions` | Filter 3, actions, context and current page rows | Append `label` and `url` for a same-site POST handler. Checkboxes appear only when an action exists. Form sends CSRF token and `ids[]` from this page. Suppressed in View As |
| `masterinbox.panel` | Action 3, LengthAwarePaginator, context and validated parameters | Echo a rendered Blade fragment beside the list. Escape ticket content and honor read-only mode. Empty output leaves the full width for the list |
| `masterinbox.settings` | Action 1, signed-in administrator | Echo an independent settings section after the landing form. Use a separate authenticated admin POST route, CSRF protection and the shared guard |

An extension route must use the middleware list `['web', 'auth', \Modules\MasterInbox\Http\Middleware\InboxGuard::class]`. Resolve the context on every request with `app(\Modules\MasterInbox\Services\Access::class)->resolveViewContext($request)`. Use `newScopedConversationQuery($context)` before filtering, grouping, counting or paginating. Group OR clauses. Query callbacks receive a nested condition builder, never a replacement for the scoped query.

Use `ticket($context, $id)` for a single read or `ticket($context, $id, true)` before a write. This enforces publication, mailbox, assignment and Core policy checks. Validate batch shape before changing anything. Recheck access to each ticket inside its own transaction. A refusal only skips that ticket. Check action-specific permissions and destination mailboxes separately. Keep every mutating endpoint off GET. Never trust hidden controls or accept the context from the browser. Keep extensions inactive when the base module is unavailable.

### Narrowing lists and counts

Register `masterinbox.exclusions` only when the providing module is enabled. Append a named definition to the incoming array and return it. Supply a predicate for the rows to **keep**. Use qualified columns. Each predicate runs in a nested AND group below mailbox and assignment checks. An OR inside a callback cannot widen the access scope. All active exclusions intersect.

```php
// Keep the extension's separate queue out of ordinary lists.
\Eventy::addFilter('masterinbox.exclusions', function ($definitions, $context) {
    $definitions['separate_queue'] = [
        'apply' => [app(QueueRules::class), 'keepOrdinaryTickets'],
        'except_folder' => 'separate_queue',
    ];
    return $definitions;
}, 20, 2);
```

Here `QueueRules` belongs to the registering extension. Its `keepOrdinaryTickets($group, $context)` adds the appropriate conditions. Register the optional exception with `masterinbox.folders` in the same extension. Only that folder skips this rule, and its own predicate, every other exclusion and access checks still apply. Built-ins, waiting presets and personal views cannot be exceptions. Omit `except_folder` to affect every folder. Disabled providers return the incoming definitions unchanged.

The list, counters, saved views and native bulk operations share these rules. Extension bulk handlers can reuse `FolderQuery::selection($context, $params, $extensions)` with validated listing parameters as the fifth argument of `Access::ticket($context, $id, true, true, $selection)` inside their transaction. Direct ticket access and Core links retain their normal policy checks.

### Badges and tag filters

A column's `value($ticket, $context)` can return plain text or an array such as `[['label' => __('Priority'), 'tone' => 'mi-tone-1'], ['label' => __('Review'), 'tone' => 'mi-tone-2']]`. Tones are the existing `mi-tone-1` through `mi-tone-12` classes or their corresponding `--mi-tone-*` property names. Missing or unknown tones use the neutral muted property. The inbox supplies all markup, escapes labels, clips long text with an ellipsis and preserves the full label in the title. Never pass HTML, CSS or a color value.

The optional tags module owns its tag filter. Register a unique key such as `ticket_tag` on `masterinbox.filters` with `label`, `options` scoped to the effective user, and `apply($group, $value, $context)` narrowing conversations by the selected tag. The same options validate live and saved filters. Master Inbox owns no tags or sender rules.

### Where each one shows

An extension point with nothing registered leaves no trace on the page. Several modules can fill the same one; items stand in the order they were added.

| Extension point | Place |
| --- | --- |
| Columns | After Last Activity, and after Waiting for where it shows, class `mi-cell-<key>`. The built-in columns give up room first, then the table scrolls sideways. On a phone each value follows its label, and an empty value is left out |
| Filters | Labeled fields in the panel the Filters button opens. A filter in use is named above the list |
| Folders | Their own group under All Mail, after the saved views, with counts |
| Row actions | Small outlined buttons under the ticket's preview text, after the page's own Preview and Snooze |
| Bulk actions | A bar at the foot of the window while tickets are ticked, with how many, the buttons and Clear |
| Panel | 300 pixels to the right of the list from a 1200 pixel window, below it on a smaller one. An open ticket preview stands above it and widens the column. Each element printed is set apart by a line. Start one with an `h3` |
| Settings section | Under the landing form. Each element printed is set apart by a line. Start one with an `h3` and use Core's `form-horizontal` |

## Styling the page

`Public/css/inbox.css` is loaded only on the inbox and its settings page. It holds every color and size as a named property with a default. Set a property on `:root`, `html` or `body` to change it. The defaults have no weight of their own, so any rule wins. Surfaces, text and accent follow the Themes module's `--ht-` colors when a theme is on, and the standard look when none is. Names stay the same between versions. A name that begins with `--_` is private.

| Property | What it colors or sizes |
| --- | --- |
| `--mi-surface`, `--mi-surface-alt` | The ground of a pill, then headings, staff messages and small counts |
| `--mi-sheet` | The solid ground of what lies over the page: the preview on a small window, the bulk bar and the dialogs. Never set it see-through |
| `--mi-hover`, `--mi-row-waiting` | A row under the pointer, and an open ticket waiting on staff |
| `--mi-line` | Every dividing line |
| `--mi-text`, `--mi-muted` | Text, and second text such as previews and labels |
| `--mi-link`, `--mi-accent` | The heading in use and a pointed-at subject, then the top edge of the bulk bar, the mark of a chosen ticket and the tint of a ticked one |
| `--mi-waiting`, `--mi-responded`, `--mi-attention` | Marks for Awaiting Reply, Responded and Needs Attention |
| `--mi-active`, `--mi-pending`, `--mi-closed`, `--mi-spam` | Marks for the four statuses |
| `--mi-note` | The mark and tint of an internal note in the preview |
| `--mi-tint` | How strongly a mark tints its pill, a ticked row or a note, default `16%` |
| `--mi-tone-1`, `--mi-tone-2`, `--mi-tone-3`, `--mi-tone-4`, `--mi-tone-5`, `--mi-tone-6`, `--mi-tone-7`, `--mi-tone-8`, `--mi-tone-9`, `--mi-tone-10`, `--mi-tone-11`, `--mi-tone-12` | Mailbox dots. A mailbox takes the tone of its ID divided by twelve, remainder plus one |
| `--mi-radius`, `--mi-pill-radius` | Corners of boxes, and of pills |
| `--mi-row-pad`, `--mi-gap` | Room above and below a row, and the page's edges |
| `--mi-size`, `--mi-title-size`, `--mi-strong` | Text size, folder title size, and the weight of what stands out |
| `--mi-shadow`, `--mi-panel-width` | The shadow of the bulk bar and of the preview over the list, and the panel's width |
| `--mi-preview-width` | The least width of the preview beside the list, default `500px`. The list keeps up to 640 pixels, shown as cards |

Marks appear as a dot and a tint; the word beside them always uses `--mi-text`. Buttons, fields, menus, notices and the folder menu are Core's own and take a theme's Core styling.

Stable hooks for scripts and themes: `#master-inbox[data-readonly]`, `.mi-table`, `tr[data-ticket]`, `.mi-ticket`, `.mi-attention-badge`, `#mi-bulk`, `#mi-panel`, `#mi-preview`, `#mi-filters`, `#mi-keys`, `#mi-view-dialog` and `#mi-settings`. Every cell and heading has its own class: `.mi-cell-select`, `.mi-cell-mailbox`, `.mi-cell-customer`, `.mi-cell-conversation`, `.mi-cell-assigned`, `.mi-cell-status` and `.mi-cell-activity`. Rows carry `.mi-row-waiting`, `.mi-row-attention` and, while previewed, `.mi-row-open`. Messages carry `.mi-message-customer`, `.mi-message-staff` or `.mi-message-note`. Never address a cell by its position.

## What it calls

The provider registers `menu.append`, `menu.manage.append` and `middleware.web.custom_handle.response`. Access resolution uses FreeScout mailbox settings, `folder.only_assigned_condition` and the conversation policy. Ticket links use Core's `conversations.view` route. There are no external API calls.

## Code layout

- `Providers/` registers routes, views, migrations and hooks.
- `Http/` handles authenticated requests and guards View As. `Services/` owns queries, access rules and feature switches.
- `Resources/views/` renders the inbox and settings; `partials/` holds the folder menu, toolbar, ticket row, script and style link. `Public/css/inbox.css` is the one style sheet. `Database/Migrations/` contains the flag and saved-view migrations. `Tests/` holds a standalone isolated suite.

- `Bulk/`, `Filters/`, `Views/` and `Extensions/` hold the action, query input, view and extension behavior. Their Blade partials and scripts live under `Resources/views/`.

## Tests

The snooze and refresh suites simulate users, time and viewer data. Preview runs real FreeScout note, status and assignment actions on synthetic tickets and checks only the reply payload. Shortcuts simulate requests and exercise real Core assignment and close. Entry checks the native FreeScout folder collections on synthetic mailboxes. Browser interaction is a separate manual check.

**Entry manual check on a disposable test desk.** Open a mailbox sidebar, follow Inbox and compare its count with the filtered list. Open `/?legacy=1`, use the same mailbox's Inbox link, and check the same count and destination.

**Shortcuts manual check on a disposable test desk.** Choose Shortcuts, check J/K, O, M, C, R and / on disposable tickets, then type the keys in a field and confirm nothing fires. Use ? and turn shortcuts off for yourself.

**Preview manual check on a disposable test desk.** Choose Preview, read Older messages, assign, change status, and add a private note. Type a reply and verify that typing never sends. Leave it unsent. Check View As has no write controls.

**Refresh manual check on a disposable test desk.** Open the list and use another test account to open a synthetic ticket. Observe the viewer indicator, change its status, then hide the list tab and confirm polling pauses.

**Snooze manual check on a disposable test desk.** Choose Snooze on a test row, set a future time and Apply. Open Snoozed, check another account still sees the ticket, then choose Unsnooze.

Run from the FreeScout application root with the local PHP 8.2 binary. Omit the extension flag if PDO SQLite is loaded already.

```sh
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run();'
```

Run each feature suite in a fresh process from the same root.

```sh
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run(new Modules\MasterInbox\Tests\Bulk\ActionsTest());'
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run(new Modules\MasterInbox\Tests\Entry\EntryTest());'
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run(new Modules\MasterInbox\Tests\Shortcuts\KeysTest());'
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run(new Modules\MasterInbox\Tests\Preview\PreviewTest());'
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run(new Modules\MasterInbox\Tests\Refresh\RefreshTest());'
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run(new Modules\MasterInbox\Tests\Snooze\SnoozeTest());'
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run(new Modules\MasterInbox\Tests\Filters\FieldsTest());'
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run(new Modules\MasterInbox\Tests\Views\CatalogTest());'
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run(new Modules\MasterInbox\Tests\Extensions\ExclusionsTest());'
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run(new Modules\MasterInbox\Tests\Extensions\BadgesTest());'
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run(new Modules\MasterInbox\Tests\Extensions\PageLoadedTest());'
```

The bulk suite exercises all five real Core actions and the counter listener on synthetic tickets. Authentication, route denials, selection limits and settings are simulated in that container. Delivery listeners are absent. Filters, views, exclusions and badges use simulated data with real module handlers, SQL and Blade markup. The extension suites register synthetic hooks.

The suite creates a fresh application container with a single SQLite in-memory connection, synthetic identities and tickets, array sessions and cache, no mailer or queue, and a local sink for viewer events. It uses FreeScout's login, dashboard and conversation controllers, the real inbox routes and views, and minimal test layouts. It does not load the live application's environment or open a live conversation. See [the per-check report](Tests/RESULTS.md).
