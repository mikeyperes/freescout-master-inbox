# Master Inbox 1.11.0 checks

All 12 suites passed 350 checks on 2026-12-28. The 337 checks from 1.10.0 passed before and after the change. The additional suite dispatches real inbox and refresh routes using simulated identities and tickets.

### Page loaded (13 passed)

```text
Extensions/PageLoaded
PASS 1 in-memory database only, no mail, queue or notification bindings
PASS 2 /master-inbox?page=2 once with decorated rows and scope before bulk
PASS 3 only one complete second page
PASS 4 /master-inbox?page=999 once with decorated rows and scope before bulk
PASS 5 empty page still announced
PASS 6 /master-inbox once with decorated rows and scope before bulk
PASS 7 separate pages do not overlap
PASS 8 /master-inbox/refresh once with decorated rows and scope before bulk
PASS 9 poll matches initial snapshot
PASS 10 /master-inbox?view_as=2 once with decorated rows and scope before bulk
PASS 11 restricted page contains only visible tickets
PASS 12 /master-inbox/refresh once with decorated rows and scope before bulk
PASS 13 poll preserves read-only scope
TOTAL 13 passed
```

# Master Inbox 1.10.0 checks

All 11 suites passed 337 checks in total on 2026-12-28: the 323 of 1.9.0, listed below as they were numbered then, and the 14 that came with the design of 1.10.0.

### New in 1.10.0 (14 passed, simulated)

| Suite | Check | Result |
| --- | --- | --- |
| Base | every switch once, with its line of help | PASS |
| Base | search and mailbox are named with a way out | PASS |
| Base | no filter button without filters | PASS |
| Base | added filters stand in the filter panel | PASS |
| Filters | each filter in use is named and leaves alone | PASS |
| Saved views | dialog outside the list | PASS |
| Saved views | waiting time before added columns | PASS |
| Shortcuts | dialog outside the list | PASS |
| Snooze | deadline shown without pausing the refresh | PASS |
| Bulk | answer waits hidden in the bar | PASS |
| Preview | messages name their writer and kind | PASS |
| Preview | messages stand inside the one form | PASS |
| Preview | no fixed color in the preview | PASS |
| Preview | a note is marked as one | PASS |

### The 323 checks of 1.9.0

Each process includes a database isolation check. The new suites run the actual module routes, policies, queries and templates on synthetic data. Optional extensions are simulated. JavaScript syntax was checked separately with Node.

The bulk suite passed 26 checks. Checks 17–19, 22 and 24–26 executed or verified real Core changes and history on SQLite, including a full selected page among over 10,000 tickets. Checks 1–16, 20–21 and 23 cover the simulation, route, input, switch and policy boundaries. No delivery listeners were registered.

All 134 base checks passed on 2026-12-28 with FreeScout 1.8.241 and PHP 8.2.

All data was synthetic. **FreeScout controller** means the installed Core controller executed against the isolated database. **Isolated module** means module or framework behavior ran in the same simulation, including the actual Master Inbox handlers, policies and Blade views. **Simulated alternate UI** uses a test route because Secondary Frontend is disabled. The test dashboard and ticket templates contain only markers. A local handler absorbs viewer events. No live tickets, outgoing messages or persistent staff sessions are involved.

| # | Check | Execution | Result |
| --- | --- | --- | --- |
| 1 | in-memory database only, no mail, queue or notification bindings | Isolated module | PASS |
| 2 | guest cannot read inbox | Isolated module | PASS |
| 3 | default landing switch off | Isolated module | PASS |
| 4 | FreeScout sign-in sends staff to /home | FreeScout controller | PASS |
| 5 | home redirects to the dashboard | Isolated module | PASS |
| 6 | default dashboard preserved | FreeScout controller | PASS |
| 7 | settings rendered for admin | Isolated module | PASS |
| 8 | invalid setting rejected | Isolated module | PASS |
| 9 | All Mail after dashboard | FreeScout controller | PASS |
| 10 | alternate dashboard supported | Simulated alternate UI | PASS |
| 11 | legacy dashboard bypass | FreeScout controller | PASS |
| 12 | explicit alternate UI bypass | Simulated alternate UI | PASS |
| 13 | direct ticket resolves to Core folder | FreeScout controller | PASS |
| 14 | FreeScout opens direct ticket with landing on | FreeScout controller | PASS |
| 15 | intended ticket wins at sign-in | FreeScout controller | PASS |
| 16 | dashboard restored without deploy | FreeScout controller | PASS |
| 17 | default All Mail, unpublished excluded | Isolated module | PASS |
| 18 | escaped preview and working ticket URL | Isolated module | PASS |
| 19 | theme-neutral inbox and settings | Isolated module | PASS |
| 20 | empty search form after FreeScout normalization | Isolated module | PASS |
| 21 | mailbox filter scopes counts | Isolated module | PASS |
| 22 | folder inbox count and rows | Isolated module | PASS |
| 23 | folder responded count and rows | Isolated module | PASS |
| 24 | folder closed count and rows | Isolated module | PASS |
| 25 | folder drafts count and rows | Isolated module | PASS |
| 26 | folder spam count and rows | Isolated module | PASS |
| 27 | folder all count and rows | Isolated module | PASS |
| 28 | search Zebra | Isolated module | PASS |
| 29 | search 91 | Isolated module | PASS |
| 30 | search copy@ | Isolated module | PASS |
| 31 | search alternate@ | Isolated module | PASS |
| 32 | search Discovery | Isolated module | PASS |
| 33 | search Ava | Isolated module | PASS |
| 34 | sort mailbox asc | Isolated module | PASS |
| 35 | sort mailbox desc | Isolated module | PASS |
| 36 | sort customer asc | Isolated module | PASS |
| 37 | sort customer desc | Isolated module | PASS |
| 38 | sort conversation asc | Isolated module | PASS |
| 39 | sort conversation desc | Isolated module | PASS |
| 40 | sort assigned asc | Isolated module | PASS |
| 41 | sort assigned desc | Isolated module | PASS |
| 42 | sort status asc | Isolated module | PASS |
| 43 | sort status desc | Isolated module | PASS |
| 44 | sort activity asc | Isolated module | PASS |
| 45 | sort activity desc | Isolated module | PASS |
| 46 | bad sort | Isolated module | PASS |
| 47 | bad direction | Isolated module | PASS |
| 48 | bad status | Isolated module | PASS |
| 49 | bad q | Isolated module | PASS |
| 50 | bad mailbox | Isolated module | PASS |
| 51 | bad page | Isolated module | PASS |
| 52 | bad filters | Isolated module | PASS |
| 53 | bad view_as | Isolated module | PASS |
| 54 | oversized search | Isolated module | PASS |
| 55 | disabled View As target | Isolated module | PASS |
| 56 | unknown View As target | Isolated module | PASS |
| 57 | View As assigned, creator and watched only | Isolated module | PASS |
| 58 | View As counts restricted | Isolated module | PASS |
| 59 | AssignedOnly module permission | Isolated module | PASS |
| 60 | empty mailbox scope | Isolated module | PASS |
| 61 | out of scope mailbox | Isolated module | PASS |
| 62 | explicit impersonated write | Isolated module | PASS |
| 63 | read-only notice and no action controls | Isolated module | PASS |
| 64 | omitted View As on write | Isolated module | PASS |
| 65 | zero View As on write | Isolated module | PASS |
| 66 | settings cannot save in View As | Isolated module | PASS |
| 67 | no state after denied actions | Isolated module | PASS |
| 68 | non-admin cannot impersonate | Isolated module | PASS |
| 69 | staff cannot change settings | Isolated module | PASS |
| 70 | staff cannot read settings | Isolated module | PASS |
| 71 | restricted search excludes other users | Isolated module | PASS |
| 72 | deny not assigned hide | Isolated module | PASS |
| 73 | deny unrelated mailbox hide | Isolated module | PASS |
| 74 | deny archived hide | Isolated module | PASS |
| 75 | deny hidden hide | Isolated module | PASS |
| 76 | deny deleted hide | Isolated module | PASS |
| 77 | malformed ticket id | Isolated module | PASS |
| 78 | hide own flag | Isolated module | PASS |
| 79 | already hidden rejected | Isolated module | PASS |
| 80 | closed ticket cannot be hidden | Isolated module | PASS |
| 81 | personal dismissal persisted | Isolated module | PASS |
| 82 | another person still sees flag | Isolated module | PASS |
| 83 | normal staff see only their visible mailbox | Isolated module | PASS |
| 84 | six folders with counts and one current | Isolated module | PASS |
| 85 | six sortable headings | Isolated module | PASS |
| 86 | every ticket has six named cells | Isolated module | PASS |
| 87 | mailbox dot, state and attention marks | Isolated module | PASS |
| 88 | mailbox menu keeps folder and search | Isolated module | PASS |
| 89 | View As keeps folder and search | Isolated module | PASS |
| 90 | empty extension points leave nothing | Isolated module | PASS |
| 91 | no empty settings section | Isolated module | PASS |
| 92 | search without a match says so | Isolated module | PASS |
| 93 | page past the end leads back | Isolated module | PASS |
| 94 | folder without tickets is named | Isolated module | PASS |
| 95 | style sheet on both pages | Isolated module | PASS |
| 96 | every style property defined and used | Isolated module | PASS |
| 97 | fixed colors only as defaults | Isolated module | PASS |
| 98 | every style property in the README | Isolated module | PASS |
| 99 | extension filter cannot widen scope | Isolated module | PASS |
| 100 | blank extension filter ignored | Isolated module | PASS |
| 101 | invalid filter option | Isolated module | PASS |
| 102 | extension folder cannot widen scope | Isolated module | PASS |
| 103 | hook renders Ticket number | Isolated module | PASS |
| 104 | hook renders Number 94 | Isolated module | PASS |
| 105 | hook renders Test filter | Isolated module | PASS |
| 106 | hook renders Demo folder | Isolated module | PASS |
| 107 | hook renders Fixture row | Isolated module | PASS |
| 108 | hook renders Fixture bulk | Isolated module | PASS |
| 109 | hook renders Fixture panel 4 | Isolated module | PASS |
| 110 | settings hook | Isolated module | PASS |
| 111 | View As excludes extension actions | Isolated module | PASS |
| 112 | 10,007 published tickets, page size 50 | Isolated module | PASS |
| 113 | bounded list queries (8 with one extra folder) | Isolated module | PASS |
| 114 | stable tie order across pages | Isolated module | PASS |
| 115 | last partial page | Isolated module | PASS |
| 116 | large restricted sort mailbox | Isolated module | PASS |
| 117 | large restricted sort customer | Isolated module | PASS |
| 118 | large restricted sort conversation | Isolated module | PASS |
| 119 | large restricted sort assigned | Isolated module | PASS |
| 120 | large restricted sort status | Isolated module | PASS |
| 121 | large restricted sort activity | Isolated module | PASS |
| 122 | large search counts | Isolated module | PASS |
| 123 | three more columns in order | Isolated module | PASS |
| 124 | three more filters in order | Isolated module | PASS |
| 125 | three more folders in order | Isolated module | PASS |
| 126 | three more row in order | Isolated module | PASS |
| 127 | three more bulk in order | Isolated module | PASS |
| 128 | three more panel in order | Isolated module | PASS |
| 129 | one checkbox a ticket and one for all | Isolated module | PASS |
| 130 | extra column carries its label for phones | Isolated module | PASS |
| 131 | display-only column is not a sort link | Isolated module | PASS |
| 132 | three more settings sections | Isolated module | PASS |
| 133 | no fixed color with everything filled | Isolated module | PASS |
| 134 | View As shows no checkbox or action | Isolated module | PASS |

### Filters (19 passed, simulated)

- PASS 1 · in-memory database only, no mail, queue or notification bindings
- PASS 2 · filters hidden by default
- PASS 3 · disabled query rejected
- PASS 4 · number and calendar controls visible
- PASS 5 · views independently off
- PASS 6 · first midnight included, next excluded
- PASS 7 · unassigned filter
- PASS 8 · assignee with dates
- PASS 9 · age relative to creation
- PASS 10 · invalid age
- PASS 11 · invalid age
- PASS 12 · invalid age
- PASS 13 · invalid from
- PASS 14 · invalid through
- PASS 15 · invalid from
- PASS 16 · invalid assignee
- PASS 17 · filter respects assigned-only and mailbox
- PASS 18 · hidden mailbox still denied
- PASS 19 · large filtered list with bounded reads

### Saved views (32 passed, simulated)

- PASS 1 · in-memory database only, no mail, queue or notification bindings
- PASS 2 · disabled create
- PASS 3 · disabled waiting folder
- PASS 4 · waiting folders and elapsed time column
- PASS 5 · open only for us
- PASS 6 · same as live waiting filter us
- PASS 7 · open only for customer
- PASS 8 · same as live waiting filter customer
- PASS 9 · only validated criteria stored
- PASS 10 · personal waiting folder uses same query and column
- PASS 11 · elapsed from Core reply
- PASS 12 · duplicate rejected
- PASS 13 · no recursive folders
- PASS 14 · unknown filter denied
- PASS 15 · inactive filter denied
- PASS 16 · empty label denied
- PASS 17 · no personal views or dialog in View As
- PASS 18 · View As blocks create
- PASS 19 · View As blocks remove
- PASS 20 · private folder not listed
- PASS 21 · private folder not readable
- PASS 22 · private folder not removable
- PASS 23 · inaccessible mailbox cannot be saved
- PASS 24 · owner fixed, escaped label and scoped search
- PASS 25 · revoked mailbox yields no results
- PASS 26 · only owner removes saved folder
- PASS 27 · same invalid date as live filter
- PASS 28 · large view count, page and bounded queries
- PASS 29 · large view keeps its count when paginated
- PASS 30 · invalidated filters never broaden results
- PASS 31 · disabled remove
- PASS 32 · disabled leaves no folder or dialog

### Exclusions (23 passed, simulated)

- PASS 1 · in-memory database only, no mail, queue or notification bindings
- PASS 2 · off unchanged
- PASS 3 · narrowed all mail
- PASS 4 · narrowed saved view and waiting preset
- PASS 5 · count agrees with scoped rows for inbox
- PASS 6 · count agrees with scoped rows for responded
- PASS 7 · count agrees with scoped rows for closed
- PASS 8 · count agrees with scoped rows for drafts
- PASS 9 · count agrees with scoped rows for spam
- PASS 10 · count agrees with scoped rows for all
- PASS 11 · count agrees with scoped rows for waiting_us
- PASS 12 · count agrees with scoped rows for waiting_customer
- PASS 13 · count agrees with scoped rows for personal view
- PASS 14 · count agrees with scoped rows for private_queue
- PASS 15 · built-in bulk refuses excluded and inaccessible IDs
- PASS 16 · saved bulk refuses excluded IDs
- PASS 17 · excepted bulk still enforces access
- PASS 18 · direct ticket still accessible
- PASS 19 · unknown exception folder rejected
- PASS 20 · ordinary scope does not reveal exception
- PASS 21 · exception still respects second exclusion
- PASS 22 · disabled restores ordinary visibility
- PASS 23 · large exclusions and counts with bounded reads

### Badges (9 passed, simulated)

- PASS 1 · in-memory database only, no mail, queue or notification bindings
- PASS 2 · disabled column absent
- PASS 3 · plain text still escaped
- PASS 4 · several named badges
- PASS 5 · badge labels escaped
- PASS 6 · unknown tone is neutral
- PASS 7 · long label clipped with full title
- PASS 8 · badge access remains scoped
- PASS 9 · large list renders only one page of badges

### Snooze (16 passed, simulated clock, tickets and users)

- PASS 1 · in-memory database only, no mail, queue or notification bindings
- PASS 2 · disabled route
- PASS 3 · no disabled controls
- PASS 4 · read only
- PASS 5 · outside scope
- PASS 6 · bad date
- PASS 7 · bad date
- PASS 8 · bad date
- PASS 9 · rows and counts agree
- PASS 10 · wake control
- PASS 11 · other user unaffected
- PASS 12 · manual wake retains dismissal
- PASS 13 · deadline restores list
- PASS 14 · only customer reply wakes
- PASS 15 · only customer reply wakes
- PASS 16 · large list excludes existing replies from wake

### Refresh (12 passed, simulated cache and browser requests)

- PASS 1 · in-memory database only, no mail, queue or notification bindings
- PASS 2 · off
- PASS 3 · too fast
- PASS 4 · bad manifest
- PASS 5 · timer and hidden tab guard
- PASS 6 · empty delta
- PASS 7 · only changed viewer row
- PASS 8 · no viewing or read writes
- PASS 9 · only changed ticket
- PASS 10 · View As scoped
- PASS 11 · cannot switch identity by polling
- PASS 12 · large list bounded with updated order and counts

### Preview (20 passed, real Core note, status and assignment on synthetic tickets, reply payload only)

- PASS 1 · in-memory database only, no mail, queue or notification bindings
- PASS 2 · off read
- PASS 3 · off write
- PASS 4 · preview targets designed slot
- PASS 5 · read only preview
- PASS 6 · no writes
- PASS 7 · outside visibility
- PASS 8 · bad cursor
- PASS 9 · bounded escaped history
- PASS 10 · older messages
- PASS 11 · explicit send required
- PASS 12 · unknown action
- PASS 13 · stale composer
- PASS 14 · blank note
- PASS 15 · reply payload only, no delivery
- PASS 16 · Core note only
- PASS 17 · Core status
- PASS 18 · Core assignment
- PASS 19 · assignment revoked preview access
- PASS 20 · large list only offers current page previews

### Shortcuts (17 passed, simulated keys, real Core assignment and close on synthetic tickets)

- PASS 1 · in-memory database only, no mail, queue or notification bindings
- PASS 2 · disabled preference
- PASS 3 · disabled action
- PASS 4 · disabled UI
- PASS 5 · invalid preference
- PASS 6 · invalid operation
- PASS 7 · help list complete
- PASS 8 · personal opt out blocks shortcuts
- PASS 9 · opt in remains available
- PASS 10 · different account still enabled
- PASS 11 · outside scope
- PASS 12 · read only buttons absent
- PASS 13 · read only preference
- PASS 14 · read only action
- PASS 15 · Core assign to acting user
- PASS 16 · Core close
- PASS 17 · one set of keys per visible row

### Entry (15 passed, real FreeScout folder collections on synthetic mailboxes)

- PASS 1 · in-memory database only, no mail, queue or notification bindings
- PASS 2 · off leaves sidebar alone
- PASS 3 · off leaves dashboard alone
- PASS 4 · native Inbox entry first
- PASS 5 · other folders preserved
- PASS 6 · count and destination agree
- PASS 7 · native Inbox entry first
- PASS 8 · other folders preserved
- PASS 9 · count and destination agree
- PASS 10 · malformed target rejected
- PASS 11 · hidden mailbox not linked
- PASS 12 · inaccessible target rejected
- PASS 13 · snoozed and restricted count
- PASS 14 · one aggregate across both surfaces and mailboxes
- PASS 15 · one Inbox during transition
