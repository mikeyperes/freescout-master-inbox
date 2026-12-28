# Master Inbox 1.3.0 checks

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
