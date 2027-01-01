## 2.1.4 - 2026-12-31

- Fixed: a date with its year, such as "Dec 30, 2026", no longer runs off the card beside a long name.

## 2.1.3 - 2026-12-31

- Fixed: "Previous Conversations" under a ticket's subject opens the customer's earlier tickets. The click did nothing.
- Fixed: on a phone "Delete" is in the ticket's menu again.
- Added: the browser test presses merge, move, change customer, outgoing emails, follow, star, subject, watchers, tags, edit, print, earlier tickets and delete.

## 2.1.2 - 2026-12-31

- Fixed: in a narrow pane the editor's buttons could slide under the bar just after a note or reply was opened, when a module added one more button to them.
- Changed: in a pane of medium width an opened answer leaves the end of the message above it in view, as in a wide one.

## 2.1.1 - 2026-12-31

- Fixed: the pictures `Tests/browser.mjs` saves of a ticket show what a person sees at that moment, such as the open answer. The checks had moved the page before the picture was taken. Nothing changes for the people who use the inbox.

## 2.1.0 - 2026-12-31

- Changed: a ticket in the reading pane is FreeScout's own ticket page, dressed as the pane. Back with it are the editor with files and pasted or dropped pictures, From, To, Cc and Bcc, status and assignee with the send, the send menu, drafts, the signature, forward inside the screen, Undo, formatted mail with quoted history and inline pictures, the menu of each message, voice notes, delivery notes with Retry, the lines for status and assignment, the customer with earlier tickets, tags, watchers, follow, merge, delete, print, a new subject, and who else is there. AI Assist, the signature toolbar, voice notes and later modules appear without a line written for them.
- Changed: the screen is called Inbox in the menu, its title, its settings and the README. The address, route names, option keys and hooks are the same.
- Changed: "Send and next" goes to the next active ticket of the list on the screen.
- Changed: a card shows the customer's address beside the name, "Responded" when we wrote last, and the flag's own icon to hide it.
- Changed: `pane_actions` and `compose_actions` stand in the ticket's own page. Scripts for them listen there.
- Added: a ticket is left only after FreeScout has saved what was written in it, the last word included. One that cannot save stays open and says so.
- Added: a ticket in the pane may be shown inside a page of this help desk only, also where FreeScout's own setting allows every site. A link in a message opens a new tab, and a sign-in page takes the whole window.
- Added: the keys of the inbox work with the cursor in the open ticket, and never while something is written.
- Added: the entries "Inbox", "All mailboxes" and "Inbox settings" for the menu of Hexa Core, through `hexacore.menu`. Until that shows them the module prints its links as before.
- Added: `Tests/freescout.php` names every part of FreeScout the pane leans on that an update has taken away.
- Added: line icons for Mailboxes, Reports and Manage in the strip.
- Fixed: a poll of the list no longer uses up a message FreeScout has for the next page.
- Fixed: the preview for tests compiles its pages apart from the live ones, and tells nobody about a test change.
- Removed: the pane's own plain text box and message list, the POST operations `note` and `reply` of `/master-inbox/preview/{id}`, and the classes `.mi-message-*` and `.mi-write`.

## 2.0.0 - 2026-12-29

- Changed: the whole screen, in the structure and flow of the company's mail portal. Folders, a list of cards and a reading pane stand side by side, each scrolling on its own. With less room the folders become a drawer, and on a phone the list and the ticket take turns.
- Changed: a card replaces the table's seven columns. Mailbox, one state and tags are chips, the assigned person is initials with the full name on hover, and "waiting on us" is one mark in place of a second label.
- Changed: actions are icons on the card under the pointer and on top of the pane, each named for the keyboard and a screen reader. Nothing asks twice: an icon in the selection bar acts at once.
- Changed: folders stand in groups, with the mailboxes and their open tickets among them. View As is the switcher on top of them. Search and filters share one box.
- Added: a density for each person, a range with Shift, attachments in the pane, a "New ticket" entry on this page, and the keys Enter, N, F, A, E, B, V, !, X, Shift with J or K, U and Esc.
- Added: unsent text stays with its ticket while another one is read, and the browser asks before it would be lost.
- Added: the hook `masterinbox.place` with seven named places for controls of later modules.
- Added: `Tests/browser.mjs` uses the inbox in a real browser through `Tests/preview.php`, unseen by anyone else.
- Added: the style properties `--mi-side`, `--mi-selected`, `--mi-accent-fill`, `--mi-on-accent`, `--mi-face-shade`, `--mi-face-text`, `--mi-pane-pad`, `--mi-bar-height`, `--mi-side-width` and `--mi-list-width`.
- Fixed: Reply without the preview opened a ticket without its reply box when FreeScout sent the person on to another folder of it.
- Fixed: a page left open over an update takes no parts of the new release. It loads itself again.
- Removed: the table and its cell classes, the text links under rows, the "Choose action, Apply" bar, the style sheet `inbox.css`, the address parameter `mi_compose`, and the style properties `--mi-panel-width` and `--mi-preview-width`. A script that looked for `tr[data-ticket]` finds `.mi-card[data-ticket]`.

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
