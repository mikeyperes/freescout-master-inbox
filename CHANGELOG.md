## 1.11.0 - 2026-12-28

- Added: `masterinbox.page_loaded` supplies the current authorized page and viewer context before any row renders, including refresh and View As.

## 1.10.0 - 2026-12-28

- Fixed: Save view and Shortcuts can be used. Both dialogs opened under their own dimming layer, so no button in them could be clicked.
- Fixed: Waiting for stands right after Last Activity and stays inside a 1440 pixel window with the Due and Tags columns on.
- Changed: on a phone the filters no longer push the tickets down. One Filters button opens them, and each filter in use is named with its own way out.
- Changed: the preview stays in view beside the list, with the reply box always visible and each message naming its writer. It slides over the list on a tablet and covers the screen on a phone.
- Changed: the bulk bar shows the result of an action itself, in place of a browser message.
- Changed: Save view lists what will be kept, the shortcut help shows its keys in two groups, and Snoozed tickets show their date.
- Changed: ticked, keyboard-selected and previewed tickets are marked. Waiting, Snoozed and saved folders have their own icons.
- Changed: the settings page groups the switches and says what each one does.
- Added: the style properties `--mi-sheet`, `--mi-note` and `--mi-preview-width`.

## 1.9.0 - 2026-12-28

- Added: The Inbox link at the top of each visible mailbox sidebar and dashboard card opens the same mailbox-filtered Master Inbox. Counts include active and pending tickets subject to all current exclusions.

## 1.8.0 - 2026-12-28

- Added: Keyboard shortcuts navigate with J and K, open with O, assign to me with M, close with C, compose with R, search with / and show help with ?. Each person can opt out.

## 1.7.0 - 2026-12-28

- Added: Preview opens a side panel for reading messages, adding a note, replying, assigning or changing status. The full ticket retains its editor and integrations.

## 1.6.0 - 2026-12-28

- Added: Automatic refresh updates changed rows, order, totals, pagination and other viewers without opening tickets.

## 1.5.0 - 2026-12-28

- Added: Personal snooze moves a ticket to Snoozed until the deadline, manual wake or the next published customer message. Hide Flag stays independent.

## 1.4.0 - 2026-12-28

- Added: independent assignee, age and date filters, personal saved folders, and two waiting views with elapsed time.
- Added: grouped list exclusions with a single optional folder exception and escaped badges in extension columns.
- Changed: lists, counts and bulk selections reuse the same folder conditions. Reopening a saved view checks its criteria against current access.

## 1.3.0 - 2026-12-28

- Added: optional bulk assignment, closing, reopening, moving and marking as spam. The result identifies completed, refused and failed selections individually.
- Changed: the settings page saves feature switches independently of the landing preference.

## 1.2.0 - 2026-12-28

- Added: a finished screen for the inbox and its settings, on desktop and phone: folder menu with counts, mailbox color dots, marked waiting and flagged tickets, a Sort menu on phones and clear empty states.
- Added: a designed place for every extension point, including select-all, a bulk action bar and labels for extra columns on phones.
- Added: named `--mi-` style properties in one small style sheet, listed in the README, so themes and night mode can restyle the page.
- Changed: choosing a person under View As applies at once and keeps the folder and search. A mailbox opens from its menu at once.

## 1.1.0 - 2026-12-28

- Added: reversible All Mail landing page, administrator settings, sorting on all six columns, and seven extension hooks.
- Changed: shared access scope for lists, folder counts and actions. Built-in totals use one aggregate query. Templates inherit FreeScout styling.
- Fixed: View As cannot change another person's attention state. Empty search fields are accepted after FreeScout normalizes them.
- Removed: hard-coded screen colors and duplicated mailbox palettes.

## 1.0.2 - 2026-12-28

- Added: mailbox and staff views, expanded search, folder counts and personal attention dismissal.
- Changed: preserved the existing deployed work and reconciled both initial Git histories on 2026-12-28.
