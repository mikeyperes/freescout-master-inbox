# freescout-master-inbox

Master Inbox brings published conversations from accessible mailboxes into one list. Other FreeScout modules can extend the list and own their actions. Master Inbox leaves ticket delivery, notifications and mailbox management to FreeScout.

## Identity

- FreeScout module `MasterInbox`, alias `masterinbox`, version `1.1.0`.
- Installed at `Modules/MasterInbox`. Public assets resolve through `public/modules/masterinbox`.
- Requires FreeScout 1.8.241 and its Laravel, Eventy and Bootstrap components. No new runtime libraries.
- Optional AssignedOnly supplies the watched-ticket predicate. The test suite uses AssignedOnly, PHP 8.2 and PDO SQLite. Secondary Frontend is optional.

## Install

1. Install the plain files from tag `v1.1.0` in `Modules/MasterInbox` without Git metadata. Keep the existing FreeScout database and all user state when upgrading.
2. Link `public/modules/masterinbox` to the module's `Public` directory.
3. Run the module migration on a new installation with `php artisan migrate --path=Modules/MasterInbox/Database/Migrations --force`. Enable the module through Manage → Modules (FreeScout API `App\Module::setActive('masterinbox', true)`) and run `php artisan freescout:clear-cache`. An existing 1.0.2 installation needs no schema change. Confirm the inbox and settings before enabling the landing switch.

## Features

- **All Mail and folders.** The navigation link opens All Mail. Inbox is active and pending, Responded is last reply by staff, Closed and Spam use Core statuses, Drafts requires a draft thread, and All Mail includes every published ticket in scope. Folders can overlap. The six counters share one query. See `Http/Controllers/InboxController.php`.
- **Mailbox and search.** Choose a visible mailbox or search a subject, preview, ticket number, customer address, sender or recipient header, alternate address, customer name or company. Search and mailbox limits apply to every folder count.
- **Ordering.** Click any built-in heading to switch direction. Mailbox uses name, Customer uses name with email fallback, Conversation uses subject, Assigned uses staff name, Status uses FreeScout's numeric status order and Last Activity uses last reply or creation. The ticket ID breaks ties in the same direction. See `Services/Listing.php`.
- **Access and View As.** Staff see their visible, nonarchived mailboxes. Restricted staff see tickets assigned to them, created by them or included by Core's assignment filter, such as watched tickets with AssignedOnly. Administrators can inspect an active staff member's scope in read-only mode. The notice and Stop viewing as link return them to their own view. See `Services/Access.php` and `Http/Middleware/InboxGuard.php`.
- **Needs Attention.** Active and pending tickets older than five days show the flag. Hide Flag dismisses it for five days for the current user. The ticket stays listed.
- **Landing.** Manage → Master Inbox → Open All Mail after sign-in. Direct ticket links retain their intended destination. The dashboard remains available at `/?legacy=1`. Turn off the switch to restore the previous landing page immediately.

## How it is used

All routes use FreeScout's `web`, `auth` and the module's `InboxGuard` middleware. Send a session CSRF token on POST. A guest is redirected to login on normal HTML requests. Access violations fail with 403, unavailable targets with 404 and invalid fields with 422. Use the named routes to generate URLs, including on subdirectory installations.

| Method and route | Inputs | Result |
| --- | --- | --- |
| GET `/master-inbox` · `master_inbox.index` | Optional query parameters below | HTML list with counts and up to 50 rows. No JSON feed |
| GET `/master-inbox/settings` · `master_inbox.settings` | Administrator in their own view | HTML settings form and extension sections |
| POST `/master-inbox/settings` · `master_inbox.settings` | Administrator, `landing=1` or `landing=0` | 302 back to settings after saving |
| POST `/master-inbox/hide-needs-attention/{conversation_id}` · `master_inbox.hide_needs_attention` | Positive decimal ticket ID. Current actor must have update access and an active flag | 200 JSON with boolean `success` and local display string `hidden_until`. A stale or ineligible flag returns 422 with `error` |

List parameters are scalar strings except for the keyed filters.

- `status` defaults to `all`. Also accepts `inbox`, `responded`, `closed`, `drafts`, `spam`, extension folder keys and the compatibility values `open`, `active`, `pending` and `sent` (Responded).
- `mailbox` is an accessible mailbox ID or blank. `q` is at most 200 characters. Blank fields clear the corresponding constraints.
- `sort` is `mailbox`, `customer`, `conversation`, `assigned`, `status`, `activity` (default) or a registered sortable column. `direction` is `asc` or `desc` (default). `page` starts at 1.
- `view_as` accepts an active user ID for administrators. Successful selection persists across Master Inbox tabs in the current session. Omission keeps the selection. Explicit GET `/master-inbox?view_as=0` ends it. Opening a different tab does not authorize writes.
- `filters[key]` accepts text up to 200 characters or an allowed option key from a registered extension. Empty values are ignored. Unregistered keys are rejected.

## Settings

`masterinbox_landing` is a FreeScout option, off by default. When enabled the successful signed-in dashboard response redirects to `/master-inbox?status=all`. Explicit legacy and alternate UI requests, AJAX, JSON, guest requests and direct ticket links are left alone. Disabling Master Inbox removes its hooks. Extensions save their own settings on their own routes.

## Stored data

The existing `master_inbox_user_states` table has one row per user and conversation. Its `needs_attention_hidden_until` timestamp controls personal flag dismissal. The session field `masterinbox_view_as` records the administrator's selected scope. No extra ticket copies, mailbox columns or new tables are needed for 1.1.0.

## Extension points

Register hooks in the other module's service provider when enabled. Use Eventy priority 20 and the argument count listed below. For every filter, accept the incoming array, append your definition and return the array. Use a unique lowercase key beginning with a letter, up to 64 letters, digits or underscores. Reserve the built-in column, folder and compatibility keys. Only trusted server code supplies definitions. Do not send definitions over the wire.

The context array holds `all_mode`, `effective_user`, `state_user`, `view_as_user`, `view_as_id`, `assigned_only` and the visible `mailboxes` collection. The actor is always `auth()->user()`. Never authorize an action as the person being viewed.

| Eventy name | Kind and arguments | Output and behavior |
| --- | --- | --- |
| `masterinbox.columns` | Filter 2, definitions and context | Add a keyed array with `label`, `value(ticket, context)` returning escaped-on-render text, and optional `sort` set to a trusted qualified conversation column such as `conversations.number`. Omitting `sort` gives a display-only column |
| `masterinbox.filters` | Filter 2, definitions and context | Add `label`, optional `options` mapping allowed values to labels, and `apply(group, value, context)`. Without options the control accepts text. Apply validated conditions to the supplied Eloquent group. Return value ignored |
| `masterinbox.folders` | Filter 2, definitions and context | Add a view with `label` and `apply(group, key, context)`. The grouped conditions apply to its rows and count. Each additional folder adds one count query |
| `masterinbox.row_actions` | Filter 3, actions, ticket and context | Append `label` and `url` for a named same-site POST route containing the ticket ID. Receives CSRF token. Suppressed in View As |
| `masterinbox.bulk_actions` | Filter 2, actions and context | Append `label` and `url` for a same-site POST handler. Checkboxes appear only when an action exists. Form sends CSRF token and `ids[]` from this page. Suppressed in View As |
| `masterinbox.panel` | Action 3, LengthAwarePaginator, context and validated parameters | Echo a rendered Blade fragment beside the list. Escape ticket content and honor read-only mode. Empty output leaves the full width for the list |
| `masterinbox.settings` | Action 1, signed-in administrator | Echo an independent settings section after the landing form. Use a separate authenticated admin POST route, CSRF protection and the shared guard |

An extension route must use the middleware list `['web', 'auth', \Modules\MasterInbox\Http\Middleware\InboxGuard::class]`. Resolve the context on every request with `app(\Modules\MasterInbox\Services\Access::class)->resolveViewContext($request)`. Use `newScopedConversationQuery($context)` before filtering, grouping, counting or paginating. Group OR clauses. Query callbacks receive a nested condition builder, never a replacement for the scoped query.

Use `ticket($context, $id)` for a single read or `ticket($context, $id, true)` before a write. This enforces publication, mailbox, assignment and Core policy checks. Validate every ID in a batch before changing anything. Check action-specific permissions and destination mailboxes separately. Keep every mutating endpoint off GET. Never trust hidden controls or accept the context from the browser. Keep extensions inactive when the base module is unavailable.

The design surface in `Resources/views/inbox.blade.php` uses the Core layout, Bootstrap classes, `#master-inbox[data-readonly]`, `.mi-table`, `tr[data-ticket]`, `.mi-ticket`, `.mi-attention-badge`, optional `#mi-bulk` and optional `#mi-panel`. No palette or theme files are bundled.

## What it calls

The provider registers `menu.append`, `menu.manage.append` and `middleware.web.custom_handle.response`. Access resolution uses FreeScout mailbox settings, `folder.only_assigned_condition` and the conversation policy. Ticket links use Core's `conversations.view` route. There are no external API calls.

## Code layout

- `Providers/` registers routes, views, migrations and hooks.
- `Http/` handles authenticated requests and guards View As. `Services/` owns queries, access rules and the landing option.
- `Resources/views/` renders the inbox and settings. `Database/Migrations/` contains the personal flag table. `Tests/` holds a standalone isolated suite.

## Tests

Run from the FreeScout application root with the local PHP 8.2 binary. Omit the extension flag if PDO SQLite is loaded already.

```sh
/opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\MasterInbox\Tests\BaseTest())->run();'
```

The suite creates a fresh application container with a single SQLite in-memory connection, synthetic identities and tickets, array sessions and cache, no mailer or queue, and a local sink for viewer events. It uses FreeScout's login, dashboard and conversation controllers, the real inbox routes and views, and minimal test layouts. It does not load the live application's environment or open a live conversation. See [the per-check report](Tests/RESULTS.md).
