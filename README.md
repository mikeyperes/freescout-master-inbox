# freescout-master-inbox

One inbox for all mailboxes a person may see: a list of tickets, and beside it FreeScout's own ticket page with its editor, files, drafts and everything other modules add. People see it as "Inbox". Other FreeScout modules can extend the list and own their actions. Writing, delivery, notifications and mailbox management stay FreeScout's work.

## Identity

- FreeScout module `MasterInbox`, alias `masterinbox`. The folder, the alias, the address `/master-inbox`, the route names, the option keys and the hooks keep that older name, so nothing saved or linked breaks. Only what a person reads says "Inbox".
- Installed at `Modules/MasterInbox`. Public assets resolve through `public/modules/masterinbox`.
- Requires FreeScout 1.8.241 and its Laravel, Eventy and Bootstrap components. No new runtime libraries.
- Optional AssignedOnly supplies the watched-ticket predicate. The test suite uses AssignedOnly, PHP 8.2 and PDO SQLite. Secondary Frontend is optional.

## Install

1. Install the plain files of the released tag in `Modules/MasterInbox` without Git metadata. Keep the existing FreeScout database and all user state when upgrading.
2. Link `public/modules/masterinbox` to the module's `Public` directory.
3. On installation or upgrade, run only this module's migrations with `php artisan migrate --path=Modules/MasterInbox/Database/Migrations --force`. Enable the module through Manage → Modules (FreeScout API `App\Module::setActive('masterinbox', true)`) and run `php artisan freescout:clear-cache`. Enable saved views only after the migration completes. Confirm the inbox and settings before enabling the landing switch.

## Features

- The Inbox link at the top of each visible mailbox sidebar and dashboard card opens this inbox for that mailbox. Counts include active and pending tickets subject to all current exclusions.
- **Keys.** J and K move, Enter reads the ticket in the pane, U or Esc goes back, O opens the full ticket, R replies, N writes a note, F forwards, M assigns to me, A to someone, E or C closes, B snoozes, V moves, ! marks as spam, X selects, Shift with J or K selects a range, / searches and ? lists every key. A key is there only when its action is. The keys work with the cursor in the list and in the open ticket, and never while something is written. Each person can turn them off. No key sends a message.
- **Reading pane.** A click on a card opens the ticket beside the list. The pane shows FreeScout's own ticket page in a frame, dressed by `Public/css/pane.css`: formatted mail, the editor with files and pictures, From, To, Cc and Bcc, status and assignee with the send, the send menu, drafts, the signature, forward, undo, edit, print, the customer and earlier tickets, and what every module adds to that page. The inbox adds Close, Snooze, Spam and "Open the full ticket". An answer opens under the newest message. "Send and next" goes to the next active ticket of the list on the screen, "Send and back to folder" to that list. A ticket is left only after FreeScout has saved what was written in it; one that cannot save stays open and says so. The list stays in place and the address remembers the open ticket. In one column the pane takes the place of the list, with the answers, Prev and Next at the foot. The editor loads with the first ticket, not with the list. See `Preview/Page.php` and `Public/js/ticket.js`.
- Automatic refresh updates changed cards, order, totals, pagination and other viewers without opening tickets. When the open ticket changes elsewhere, the pane offers the latest and never moves by itself. A poll never uses up a message FreeScout has for the next page. A page left open over an update loads itself again.
- Personal snooze puts a ticket away until tomorrow morning, next Monday, a week from now or any other time. It returns at the deadline, on Unsnooze or with the next published customer message. Hiding the attention flag stays independent.
- **Filters.** The filter icon in the search box opens every filter field and shows how many are on. Each search, mailbox or filter in use is named under the box with its own way out. Choose an assignee or Unassigned, enter a minimum age in whole days, or set either or both creation dates. Both dates are inclusive in the effective person's timezone. Filters narrow every count. See `Filters/Fields.php`.
- **Personal views.** From a built-in folder choose "Save this list as a view", enter a unique name and save. Select the new folder to reopen the query, or choose "Remove this view" to delete just that folder. The folder intersects its saved conditions with any current toolbar filters. Stale mailbox permissions or unavailable filters make the saved view return no results. View As omits all personal folders and write controls. See `Views/Catalog.php`.
- **Waiting.** Waiting on us and Waiting on customer are presets of the same filter mechanism. Active or pending tickets where the customer wrote last await staff, and those where staff wrote last await the customer. The "Waiting for" chip measures elapsed time from Core's last reply clock, falling back to creation. See `Views/Waiting.php`.
- **Bulk actions.** Tick tickets on one page, a range with Shift, or all of them, and press the icon for Assign, Close, Reopen, Move or Spam in the bar that takes the place of the search. When every ticket is done one line says so. Anything refused is listed by ticket number until it has been read. See `Bulk/Actions.php`. FreeScout maintains history, counters and staff events through `changeUser`, `changeStatus` and `moveToMailbox`. These actions never compose a customer reply.
- **All Mail and folders.** The navigation link opens All Mail. Inbox is active and pending, Responded is last reply by staff, Closed and Spam use Core statuses, Drafts requires a draft thread, and All Mail includes every published ticket in scope. Folders can overlap. The six counters share one query. See `Services/FolderQuery.php`.
- **Mailbox and search.** Choose a visible mailbox or search a subject, preview, ticket number, customer address, sender or recipient header, alternate address, customer name or company. Search and mailbox limits apply to every folder count.
- **Ordering.** Choose an order in the list's menu, and the same one again to turn it round. Mailbox uses name, Customer uses name with email fallback, Conversation uses subject, Assigned uses staff name, Status uses FreeScout's numeric status order and Last Activity uses last reply or creation. The ticket ID breaks ties in the same direction. See `Services/Listing.php`.
- **Access and View As.** Staff see their visible, nonarchived mailboxes. Restricted staff see tickets assigned to them, created by them or included by Core's assignment filter, such as watched tickets with AssignedOnly. Administrators can inspect an active staff member's scope in read-only mode. The notice and Stop viewing as link return them to their own view. See `Services/Access.php` and `Http/Middleware/InboxGuard.php`.
- **Needs Attention.** Active and pending tickets older than five days show the flag. The flag takes the place of the card's state, which shows when it is pointed at and in the pane. The flag icon of the card and the ticket's menu hide it for five days for the current user. The ticket stays listed.
- **Screen.** Three columns in the order of the company's mail portal: folders, a list of cards, and a reading pane. A card names the customer and their address, the time, the ticket number, subject, one line of text, mailbox, one state, other modules' chips and the assigned person's initials. A blue dot, bold words and a tint mean the customer waits for us. "Responded" means we wrote last on an open ticket. The icons for a card show under the pointer or with the keyboard. With less room the folders become a drawer, and then the list and the ticket take turns in one column. In the standard look the help desk's own menu becomes the strip at the far left on this page. See `Resources/views/screen/`, `Screen/` and `Public/css/screen.css`.
- **Density.** Each person sets the cards compact, regular or roomy in the list's menu.
- **Landing.** Manage → Inbox settings → Open All Mail after sign-in. Direct ticket links retain their intended destination. The dashboard remains available at `/?legacy=1`. Turn off the switch to restore the previous landing page immediately.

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
| POST `/master-inbox/density` · `master_inbox.density` | Own account, `density` of `compact`, `regular` or `roomy` | JSON `success`. Another value returns 422 |
| POST `/master-inbox/hide-needs-attention/{conversation_id}` · `master_inbox.hide_needs_attention` | Positive decimal ticket ID. Current actor must have update access and an active flag | 200 JSON with boolean `success` and local display string `hidden_until`. A stale or ineligible flag returns 422 with `error` |

List parameters are scalar strings except for the keyed filters.

- `status` defaults to `all`. Also accepts `inbox`, `responded`, `closed`, `drafts`, `spam`, extension folder keys and the compatibility values `open`, `active`, `pending` and `sent` (Responded).
- `mailbox` is an accessible mailbox ID or blank. `q` is at most 200 characters. Blank fields clear the corresponding constraints.
- `sort` is `mailbox`, `customer`, `conversation`, `assigned`, `status`, `activity` (default) or a registered sortable column. `direction` is `asc` or `desc` (default). `page` starts at 1.
- `view_as` accepts an active user ID for administrators. Successful selection persists across the inbox's tabs in the current session. Omission keeps the selection. Explicit GET `/master-inbox?view_as=0` ends it. Opening a different tab does not authorize writes.
- `filters[key]` accepts text up to 200 characters or an allowed option key from a registered extension. Empty values are ignored. Unregistered keys are rejected.

- `filters[assignee]` accepts a visible staff ID or `unassigned`. `filters[age]` accepts 1–99999 days. `filters[from]` and `filters[through]` take ISO calendar dates. The upper boundary is the following local midnight.
- `filters[waiting]` accepts `us` or `customer` while views are enabled. Preset folder keys are `waiting_us` and `waiting_customer`. Personal keys use `saved_` followed by the owner-scoped view ID.

## Settings

`masterinbox_entry` defaults off. `Entry/Controller.php` uses `mailbox.folders` and `mailbox.main_folders` with Core's existing templates, navigation and GET `/master-inbox?status=inbox&mailbox={id}`. The switch controls both entries without creating another route, script, template or stored folder. `Entry/Counts.php` groups all counts in one query per request. During migration, verify both links before disabling Inbox Folder through Manage → Modules. To roll back, reactivate Inbox Folder in Manage → Modules, then turn this switch off in Manage → Inbox settings.

`masterinbox_shortcuts` defaults off. When on, POST `/master-inbox/shortcuts` sets the actor's `masterinbox_keys_<user>` option to `enabled=0` or `1`. POST `/master-inbox/shortcuts/{id}` accepts only `mine` and `close` through the selected row's guarded controls. Reply focuses the pane or opens Core's composer: a ticket's address ending in `#mi-reply` or `#mi-forward` presses that button on Core's own page. It never sends.

`masterinbox_preview` defaults off. It opens tickets in the pane. A card's `data-mi-preview` holds the address: `/conversation/{id}?x_embed=1&x_inbox=1&x_list={folder}`, FreeScout's own page. GET `/master-inbox/preview/{id}` leads there, and for View As answers with FreeScout's list of messages and nothing to write with. POST accepts `operation` of `assign` with `assignee`, or `status` with `status`, for the icons of a card. Any other operation gets 422: replies, notes and forwards go through FreeScout's own form only. GET `/master-inbox/notices` returns the message FreeScout has for the next page, such as "Email sent" with Undo.

`masterinbox_refresh` defaults off. `masterinbox_interval` is 30 seconds by default, configurable from 15 to 3600. GET `/master-inbox/refresh` accepts the current page filters and a bounded `X-MI-Since` manifest of fragment versions, with the version the page was made with in `release`. A page of another release gets 409 and loads itself again. One that sends a manifest without a version gets 422 and stops asking. Unchanged results return 204. Changed fragments and version keys return as JSON. The viewer indicator reads the Core `conv_view` cache. Polling pauses in a hidden tab, during edits and during selection.

`masterinbox_snooze` defaults off. Run the module migrations before enabling it. POST `/master-inbox/snooze/{id}` accepts `until` as a future local `YYYY-MM-DDTHH:mm` or `wake`. The existing personal state table gains `snoozed_until` and `snoozed_after_thread`. `Snooze/Rules.php` applies the same exclusion to rows, counts and bulk selection.

Manage → Inbox settings has independent switches `filters` (`masterinbox_filters`) and `views` (`masterinbox_views`). Both default to off and accept `1` or `0`. The waiting filter belongs to views. Disabled features omit their controls and reject direct requests.

Manage → Inbox settings also accepts `bulk=1` or `bulk=0` for `masterinbox_bulk`, off by default. Omitted feature switches keep their values. The page, controls and guarded route use the same option.

`masterinbox_density_<user>` holds the density each person chose, `regular` when none.

`masterinbox_landing` is a FreeScout option, off by default. When enabled the successful signed-in dashboard response redirects to `/master-inbox?status=all`. Explicit legacy and alternate UI requests, AJAX, JSON, guest requests and direct ticket links are left alone. Disabling the module removes its hooks. Extensions save their own settings on their own routes.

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
| `masterinbox.place` | Action 3, name of the place, context and ticket (null for the places of the page) | Echo one small control for the places listed under [Named places](#named-places). An empty place leaves no trace |
| `hexacore.menu` | Filter 1, entries (this module is a caller) | Declares "Inbox", "All mailboxes" and "Inbox settings" for the menu of Hexa Core, each with `group`, `label`, `route` and, where it has them, `icon`, `params`, `class` and `can`. While the filter `hexacore.menu.ready` answers true, the module prints neither of its own two links |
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

The optional tags module owns its tag filter. Register a unique key such as `ticket_tag` on `masterinbox.filters` with `label`, `options` scoped to the effective user, and `apply($group, $value, $context)` narrowing conversations by the selected tag. The same options validate live and saved filters. This module owns no tags or sender rules.

### Where each one shows

An extension point with nothing registered leaves no trace on the page. Several modules can fill the same one; items stand in the order they were added.

| Extension point | Place |
| --- | --- |
| Columns | On the card and beside the status in the ticket: each badge a chip, a short text a chip with its label, a longer one a line of its own, class `mi-cell-<key>`. Empty values are left out, and chips that do not fit are counted as "+1" |
| Filters | Labeled fields in the menu of the filter icon. A filter in use is named above the list |
| Folders | Their own group, More folders, under the inbox's own, with counts |
| Row actions | The menu at the end of a card's icons, and FreeScout's own menu in the ticket |
| Bulk actions | The menu at the end of the selection bar |
| Panel | The reading pane while no ticket is open. Each element printed is set apart by a line. Start one with an `h3` |
| Settings section | Under the landing form. Each element printed is set apart by a line. Start one with an `h3` and use Core's `form-horizontal` |

### Named places

A later module adds a control by echoing it on `masterinbox.place` for one of these names. The inbox ships all of them empty.

| Name | Place | Meant for |
| --- | --- | --- |
| `page_command` | Above the three columns, over their full width | A command box |
| `page_notice` | At the end of the page, outside the columns. Position it yourself | A notice with Undo |
| `list_top` | Between the search and the first card | A banner or quick filters |
| `card_mark` | After the customer's name on a card | A star |
| `card_actions` | After the last icon of a card | One more icon |
| `pane_actions` | After the icons on top of the ticket | One more icon |
| `compose_actions` | In the row of FreeScout's form that holds Status, Assign to and Send | Send later |

Give an icon the class `mi-ib` with a `title` and an `aria-label`. On `card_*` and the pane's places the third argument is the ticket. Cards are redrawn, so listen on `#master-inbox` and never on the control itself. The places `pane_actions` and `compose_actions` stand in the ticket's own page, whose scripts start fresh for each ticket: load yours there through FreeScout's hooks and listen on `document`. A module that adds something to FreeScout's ticket page needs no line for the pane.

```php
\Eventy::addAction('masterinbox.place', function ($name, $context, $ticket) {
    if ($name === 'card_mark' && !$context['view_as_id']) {
        echo view('stars::star', compact('ticket'))->render();
    }
}, 20, 3);
```

## Styling the page

`Public/css/parts.css` holds every color and size as a named property with a default, for the inbox, its settings page and the ticket in the pane. `screen.css` lays out the first two, `pane.css` the third. Set a property on `:root`, `html` or `body` to change it. The defaults have no weight of their own, so any rule wins. Surfaces, text and accent follow the Themes module's `--ht-` colors when a theme is on, and the mail portal's look when none is. Names stay the same within a major version. A name that begins with `--_` is private.

| Property | What it colors or sizes |
| --- | --- |
| `--mi-surface`, `--mi-surface-alt` | The ground of the list and the pane, then the headings of the settings page and the customer, the editor's buttons and the row with Send |
| `--mi-side` | The ground of the folder column and of the strip |
| `--mi-sheet` | The solid ground of what lies over the page: menus, the drawer and dialogs, and of fields. Never set it see-through |
| `--mi-hover`, `--mi-selected` | What is pointed at, then the open folder, the open ticket and the selection bar |
| `--mi-row-waiting` | A card that waits for us |
| `--mi-line` | Every dividing line |
| `--mi-text`, `--mi-muted` | Text, and second text such as previews, times and labels |
| `--mi-link`, `--mi-accent` | Links, then the waiting dot, the mark of the open ticket and the focus |
| `--mi-accent-fill`, `--mi-on-accent` | A main button, and the words on it |
| `--mi-active`, `--mi-pending`, `--mi-closed`, `--mi-spam` | The four states. Spam also marks its icon and an error |
| `--mi-attention`, `--mi-waiting`, `--mi-responded` | Needs attention, the icons of waiting on us and snoozed, and those of waiting on the customer and other viewers |
| `--mi-note` | An internal note, and notices above the list |
| `--mi-tint` | How strongly a mark tints its chip or a ticked card, default `13%` |
| `--mi-tone-1`, `--mi-tone-2`, `--mi-tone-3`, `--mi-tone-4`, `--mi-tone-5`, `--mi-tone-6`, `--mi-tone-7`, `--mi-tone-8`, `--mi-tone-9`, `--mi-tone-10`, `--mi-tone-11`, `--mi-tone-12` | Mailbox dots, badges and the ground of initials. Each takes the tone of its ID divided by twelve, remainder plus one |
| `--mi-face-shade`, `--mi-face-text` | What the ground of initials is mixed with, and the letters on it |
| `--mi-radius`, `--mi-pill-radius` | Corners of controls and menus, and of chips |
| `--mi-row-pad`, `--mi-pane-pad`, `--mi-gap` | Room above and below a card, at the sides of the pane, and at the edges of the settings page |
| `--mi-size`, `--mi-title-size`, `--mi-strong` | Text size, the subject in the pane, and the weight of what stands out |
| `--mi-bar-height`, `--mi-side-width`, `--mi-list-width` | The three bars on top, the folder column, and the list beside the pane |
| `--mi-shadow` | The shadow of menus and of the drawer |

The page fills the window and lays itself out by the room the frame leaves it: three columns from 1120 pixels, two from 760, one below.

Stable hooks for scripts and themes: `body.mi-screen` on this page only, `#master-inbox[data-readonly]`, `.mi-card[data-ticket]`, `.mi-ticket`, `#mi-bulk`, `#mi-panel`, `#mi-preview`, `[data-mi-open]` (the pane, with the ID of the open ticket), `#mi-filters`, `#mi-keys`, `#mi-view-dialog` and `#mi-settings`. A card carries `.mi-waiting`, `.mi-ticked`, `.mi-current` or `.mi-open-card`, and its chips `.mi-box`, `.mi-state-<state>` and `.mi-cell-<key>`. The ticket in the pane is FreeScout's page with its own names, and `.mi-inner` on its body. `#master-inbox` triggers the jQuery event `mi:refreshed` after its cards were redrawn.

## What it calls

The provider registers `menu.append`, `menu.manage.append` and `middleware.web.custom_handle.response`. Access resolution uses FreeScout mailbox settings, `folder.only_assigned_condition` and the conversation policy. Ticket links use Core's `conversations.view` route. There are no external API calls.

### What the pane leans on in FreeScout

No file of FreeScout is changed or copied. The pane uses:

- **The embedded mode.** FreeScout leaves out its menu and footer for `x_embed=1`, and repeats every parameter that begins with `x_` in its own links and redirects. `x_inbox=1` marks a page of the pane, `x_list` names the folder it was opened from. A page with these marks may only be framed by this help desk, and opened on its own it becomes the full ticket page.
- **Views:** `conversations/view`, `editor_bottom_toolbar`, and for View As `partials/threads` and `partials/thread`, by their element names.
- **Hooks:** `layout.head`, `body.class`, `layout.body_bottom`, `conversation.get_action_buttons`, `conversation.action_buttons`, `conversation.append_action_buttons`, `conversation.convinfo.prepend`, `conversation.after_subject_block`, `conv_editor.editor_toolbar_prepend`.
- **Script** (`public/js/main.js`): `saveDraft`, `rememberNote`, `isNote`, `addQueryParam`, `showFloatingAlert`, `fsFloatingAlertsInit` and the variables that say whether a draft is saved.

After every update of FreeScout run this one command as the site's own user. It opens a real ticket, changes nothing, names every part that is missing and what a person loses, and ends with an error when one is. With `--prove` it takes each part away in turn and checks that this is noticed.

```sh
/opt/alt/php82/usr/bin/php Modules/MasterInbox/Tests/freescout.php
```

A part that is only renamed shows in FreeScout's own look and keeps working. In `pane.css` the block marked STOPGAP gives Hexa Core's shared panels their colors in the standard look, until Hexa Core does.

## Code layout

- `Providers/` registers routes, views, migrations and hooks.
- `Http/` handles authenticated requests and guards View As. `Services/` owns queries, access rules and feature switches.
- `Resources/views/screen/` renders the inbox, one file for each part. `Screen/` decides what those parts show: `Card` the words of a card, `Folders` the groups, `Actions` which icon uses which guarded route, `Density`, `Places`, `Icons`, `Assets`, and `Menu` the entries in the help desk's menu. `Resources/views/pane/` holds what is added to FreeScout's ticket page. `Public/js/` holds one script for each job, `screen.js` what they share, and `ticket.js` runs inside the ticket. `Public/css/` holds `parts.css`, `screen.css` and `pane.css`. `Database/Migrations/` contains the flag and saved-view migrations. `Tests/` holds a standalone isolated suite.

- `Bulk/`, `Filters/`, `Views/` and `Extensions/` hold the action, query input, view and extension behavior. `Preview/` connects FreeScout's ticket page with the pane (`Page` through hooks, `Address` its address, `Controller` its routes) and `Refresh/` serves the changed parts of the page.

## Tests

The snooze and refresh suites simulate users, time and viewer data. Preview checks what is added to FreeScout's ticket page, View As with FreeScout's own cleaning of mail, and real status and assignment changes. Shortcuts simulate requests and exercise real Core assignment and close. Entry checks the native FreeScout folder collections on synthetic mailboxes. 

**In a browser.** `Tests/browser.mjs` uses the inbox as a person does, in the standard look and each look of the Themes module, light and dark, at four sizes. In the pane it presses each button of the editor, attaches, pastes and drops files, fills Cc and Bcc, saves a draft and finds it again, adds a note with a status and assignee, rehearses a reply, a forward's box and Undo, and tries the keys, links, unsaved text and a sign-in page. It also presses FreeScout's other controls: merge, move, customer, emails, follow, star, subject, watchers, tags, edit, print, earlier tickets and delete. It saves a picture of each step and reports text that is hard to read, a control without a name, one under something else and a word cut off.

`Tests/preview.php` answers its pages from the command line on the real help desk, for one staff member, with settings held in memory: no address is opened and nobody else sees it. It has no network, sends no mail, tells no module about a change and empties FreeScout's own list of people to notify. A reply is made up to the job that would hand it to the mail server, then taken back. Every change that is not a note, draft, file, status or assignment on the test tickets named, or a setting of that staff member's own screen, is taken back too. Put the test tickets back afterwards.

**A change before anyone sees it.** Write a new version beside a file as `<name>.next`. The preview uses it in the place of `<name>`, in a view of the files that only its own process has. When all checks pass, rename the files in one move and run `php artisan view:clear`: a view FreeScout compiled after the new file was written would stay in use otherwise.

```sh
MI_RUN="<words that run a command as the site's user>" MI_STORE=<folder for the session> MI_SEARCH="<words that list the test tickets first>" node Modules/MasterInbox/Tests/browser.mjs <help desk folder> <address> <playwright package> <pictures folder> <staff ID> <four ticket IDs, with commas>
```

Run from the FreeScout application root with the local PHP 8.2 binary. Omit the extension flag if PDO SQLite is loaded already.

```sh
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run();'
```

Run each feature suite in a fresh process from the same root.

```sh
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run(new Modules\MasterInbox\Tests\Screen\ScreenTest());'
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

The suites create a fresh application container with a single SQLite in-memory connection, synthetic identities and tickets, array sessions and cache, no mailer or queue, and a local sink for viewer events. It uses FreeScout's login, dashboard and conversation controllers, the real inbox routes and views, and minimal test layouts. It does not load the live application's environment or open a live conversation. See [the per-check report](Tests/RESULTS.md).
