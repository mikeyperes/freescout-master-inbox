// Uses the inbox the way a person does, in a real browser, and saves a picture of each look and size:
//   node Tests/browser.mjs <help desk folder> <address> <playwright package> <pictures folder> <staff ID> <four test ticket IDs, with commas>
//
// Every page is answered by Tests/preview.php (read there what it refuses), so nobody else sees it and no customer or colleague hears of it.
// Notes, status and assignment really change, on the test tickets only: their state is for the caller to keep and put back.
// MI_SEARCH: a search that lists the four test tickets first. MI_LOOKS: only these looks, "standard,rail". MI_PART: "looks" or "work" for one half of it.
import path from 'node:path';
import { start } from './window.mjs';

const { desk, out, tickets } = await start();
const LOOKS = (process.env.MI_LOOKS || 'standard,rail,letter,board,signal').split(',');
const PART = process.env.MI_PART || 'looks,work';
const SIZES = [[1440, 900], [1280, 800], [1024, 768], [390, 844]];
const failed = [];

/** Prints one check's result and remembers a failure. */
function check(ok, what) {
  console.log(`${ok ? 'PASS' : 'FAIL'}  ${what}`);
  if (!ok) failed.push(what);
}

/** What is wrong with the page as it is drawn: too wide, a control without a name or under something else, a word cut off that should show whole. */
function faults(wide) {
  const wrong = [], sheet = document.querySelector('.modal.in, .mi-menu:popover-open, .mi-side-shown .mi-side');
  if (document.documentElement.scrollWidth > innerWidth) wrong.push(`is ${document.documentElement.scrollWidth} wide in a window of ${innerWidth}`);
  for (const part of (sheet || document.querySelector('#app')).querySelectorAll('button, a[href], input:not([type=hidden]), select, textarea, summary')) {
    if (!part.checkVisibility({ opacityProperty: true, visibilityProperty: true }) || part.closest('[inert]')) continue;
    const name = part.getAttribute('aria-label') || part.innerText?.trim() || part.title || part.labels?.[0]?.innerText || part.placeholder || part.querySelector('img')?.alt;
    if (!name) wrong.push(`${part.outerHTML.slice(0, 90)} has no name`);
    if (part.matches('.mi-ib') && !part.title && ![...part.querySelectorAll('span')].some((s) => s.offsetWidth > 2)) wrong.push(`${name}: an icon without a hover text`);
    part.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    const box = part.getBoundingClientRect();
    if (box.right > innerWidth + 1 || box.left < -1 || box.bottom > innerHeight + 1) { wrong.push(`${name} is out of the window`); continue; }
    const top = document.elementFromPoint(box.left + box.width / 2, box.top + box.height / 2);
    if (top && top !== part && !part.contains(top) && !top.contains(part) && !top.closest('.mi-acts')) wrong.push(`${name} is covered by ${top.outerHTML.slice(0, 70)}`);
  }
  if (wide) {
    for (const part of document.querySelectorAll('.mi-folder-name, .mi-me-name strong, .mi-card .mi-chip .mi-clip, .mi-card time, .mi-num, .mi-peek-chips .mi-chip')) {
      if (part.checkVisibility() && part.scrollWidth > part.clientWidth + 1 && part.clientWidth) wrong.push(`"${part.textContent.trim()}" is cut off`);
    }
    for (const top of document.querySelectorAll('.mi-card-top')) if (top.scrollHeight > 21) wrong.push(`${top.innerText} wraps`);
  }
  return wrong;
}

/** Text whose color is too close to the field behind it (under 4.5, or 3 for large text). */
function pale() {
  const canvas = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
  /** A written color, laid over the ones under it, as numbers. */
  const paint = (colors) => { canvas.fillStyle = '#fff'; canvas.fillRect(0, 0, 1, 1); for (const c of colors) { canvas.fillStyle = c; canvas.fillRect(0, 0, 1, 1); } return [...canvas.getImageData(0, 0, 1, 1).data]; };
  /** How light a color is. */
  const light = (c) => c.slice(0, 3).map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; }).reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0);
  const low = new Set();
  for (const root of document.querySelectorAll('.layout-2col, .mi-menu:popover-open, .modal.in .modal-content')) {
    const walk = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    while (walk.nextNode()) {
      const part = walk.currentNode.parentElement, text = walk.currentNode.textContent.trim();
      if (!text || !part.checkVisibility({ opacityProperty: true, visibilityProperty: true }) || part.closest('.sr-only, script, style, option') || part.getBoundingClientRect().width < 3) continue;
      const under = [];
      for (let at = part; at; at = at.parentElement) under.unshift(getComputedStyle(at).backgroundColor);
      const style = getComputedStyle(part), back = paint(under), [a, b] = [light(paint([...under, style.color])), light(back)];
      const ratio = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05), size = parseFloat(style.fontSize);
      if (ratio < (size >= 24 || (size >= 18.6 && style.fontWeight >= 700) ? 3 : 4.5)) low.add(`${part.className || part.tagName} "${text.slice(0, 24)}" ${ratio.toFixed(2)}`);
    }
  }
  return [...low];
}

/** Reports everything wrong with what is shown now, and takes its picture. */
async function judge(w, name, wide = false) {
  await w.page.evaluate(() => document.fonts.ready);
  await w.page.waitForTimeout(220);
  const wrong = [...await w.page.evaluate(faults, wide), ...(await w.page.evaluate(pale)).map((text) => `pale text ${text}`), ...w.state.faults.splice(0), ...w.state.refused.splice(0)];
  check(!wrong.length, `${name}${wrong.length ? `: ${wrong.slice(0, 8).join('; ')}` : ''}`);
  // Looking at every control has moved the columns.
  await w.page.evaluate(() => document.querySelectorAll('.mi-cards, .mi-messages, .mi-folders, .modal').forEach((column) => { column.scrollTop = 0; }));
  await w.page.mouse.move(2, 2);
  await w.page.screenshot({ path: path.join(out, `${name}.png`) });
}

/** The card of one ticket. */
const card = (w, id) => w.page.locator(`.mi-card[data-ticket="${id}"]`);
/** Waits until the pane shows one ticket. */
const shown = (w, id) => w.page.waitForSelector(`[data-mi-open="${id}"]`, { timeout: 30000 });
/** Does something and waits for the server's answer to it, and for the list that follows. */
async function doing(w, act, part = '/master-inbox/') {
  const answered = w.page.waitForResponse((r) => r.request().method() === 'POST' && r.url().includes(part), { timeout: 30000 });
  // A press that fails is reported as itself, not as the answer that never came.
  answered.catch(() => {});
  await act();
  const answer = await answered;
  await w.page.waitForResponse((r) => r.url().includes('/master-inbox/refresh'), { timeout: 30000 }).catch(() => {});
  await w.page.waitForTimeout(150);
  return answer;
}

/** Opens and uses everything that changes nothing, in one look and size. */
async function looks(look, dark, [width, height]) {
  const name = `${look}-${dark ? 'dark' : 'light'}-${width}`, w = await desk.open({ look, dark, width, height }), { page } = w, phone = width < 500;
  try {
    await w.visit('/master-inbox?status=inbox');
    await judge(w, `${name}-list`, width >= 1280);
    const first = page.locator('.mi-card').first();
    if (!phone) {
      // Every icon of a card, by its name.
      await first.hover();
      check(await first.locator('.mi-acts > .mi-ib').evaluateAll((all) => all.length >= 3 && all.every((b) => b.checkVisibility({ opacityProperty: true }) && b.title && document.elementFromPoint(b.getBoundingClientRect().x + 9, b.getBoundingClientRect().y + 9)?.closest('.mi-ib') === b)), `${name}: a card's icons show under the pointer, can be pressed and have names`);
      await first.locator('.mi-acts [popovertarget]').click();
      await judge(w, `${name}-card-menu`);
      await page.keyboard.press('Escape');
      await first.hover();
      await first.locator('[data-mi-pick="snooze"]').click();
      check(await page.locator('#mi-pick-snooze [data-mi-day]').evaluateAll((all) => all.every((b) => /^\d{4}-\d\d-\d\dT09:00$/.test(b.value) && b.innerText.includes('\n') | b.querySelector('small').innerText.length)), `${name}: the snooze list opens with its dates`);
      await judge(w, `${name}-snooze`);
      await page.keyboard.press('Escape');
    }
    if (!await page.locator('.mi-side').isVisible()) {
      await page.locator('.mi-side-open').click();
      await page.waitForTimeout(250);
      await judge(w, `${name}-folders`);
      await page.locator('#mi-as').isVisible();
      if (phone) await page.locator('.mi-shade').click({ position: { x: 370, y: 300 } });
      else await page.locator('.mi-side [data-mi-side]').first().click();
      await page.waitForTimeout(250);
      check(!await page.locator('.mi-side').isVisible(), `${name}: the folders close again`);
    }
    for (const [button, part] of [['[popovertarget="mi-filters"]', 'filters'], ['[popovertarget="mi-list-menu"]', 'list-menu']]) {
      await page.locator(button).click();
      await judge(w, `${name}-${part}`);
      await page.keyboard.press('Escape');
    }
    // A range: one tick, then another with Shift.
    const boxes = page.locator('.mi-pick');
    await boxes.nth(0).click();
    await boxes.nth(3).click({ modifiers: ['Shift'] });
    check(await page.locator('.mi-ticked').count() === 4 && (await page.locator('[data-mi-ticked]').innerText()) === '4', `${name}: Shift ticks the four tickets from the first to the last`);
    await judge(w, `${name}-selected`);
    for (const pick of ['assign', 'move']) {
      await page.locator(`#mi-bulk [data-mi-pick="${pick}"]`).click();
      check(await page.locator(`#mi-pick-${pick}`).isVisible(), `${name}: the ${pick} list opens for the ticked tickets`);
      await page.keyboard.press('Escape');
    }
    await page.locator('[data-mi-clear]').click();
    check(await page.locator('.mi-ticked').count() === 0 && await page.locator('#mi-search').isVisible(), `${name}: clearing brings the search back`);
    // A ticket with a history, in the pane.
    await page.locator('.mi-card:has(.mi-count)').first().click();
    await page.waitForSelector('.mi-open', { timeout: 30000 });
    await judge(w, `${name}-ticket`, width >= 1280);
    const bar = phone ? '.mi-pane-foot' : '.mi-answers';
    await page.locator(`${bar} [data-mi-write="note"]`).click();
    check(await page.locator('[data-mi-say="note"]').isVisible() && !await page.locator('[data-mi-say="reply"]').isVisible(), `${name}: Note opens a note, without a send button`);
    await judge(w, `${name}-note`);
    await page.locator('.mi-choice [data-mi-write="reply"]').click();
    check(await page.locator('[data-mi-say="reply"]').isVisible() && await page.locator('.mi-to.mi-for-reply').isVisible(), `${name}: Reply shows who gets it`);
    await judge(w, `${name}-reply`);
    await page.locator('[data-mi-cancel]').click();
    for (const button of ['[popovertarget="mi-status"]', '.mi-labelled [data-mi-pick="move"]', '.mi-labelled [data-mi-pick="assign"]', '.mi-labelled [data-mi-pick="snooze"]', '[popovertarget="mi-more-open"]']) {
      await page.locator(button).click();
      check(await page.locator('.mi-menu:popover-open').count() === 1, `${name}: ${button} opens one menu`);
      await judge(w, `${name}-pane-menu`);
      await page.keyboard.press('Escape');
    }
    if (phone) {
      const now = await page.locator('.mi-open').getAttribute('data-mi-open');
      await page.locator('[data-mi-step="1"]').click();
      await page.waitForFunction((id) => document.querySelector('.mi-open')?.dataset.miOpen !== id, now);
      await page.locator('[data-mi-dismiss]').click();
      await page.waitForTimeout(200);
      check(await page.locator('.mi-cards').isVisible() && !await page.locator('.mi-pane').isVisible(), `${name}: back leads to the list`);
    }
    // The two dialogs, by pressing what is in them.
    await page.keyboard.press('?');
    await page.waitForTimeout(500);
    await judge(w, `${name}-keys`);
    await page.locator('#mi-keys .close').click();
    await page.waitForTimeout(500);
    if (!await page.locator('.mi-side').isVisible()) await page.locator('.mi-side-open').click();
    await page.waitForTimeout(250);
    await page.locator('.mi-folder[data-target="#mi-view-dialog"]').click();
    await page.waitForTimeout(500);
    check(await page.evaluate(() => document.activeElement.id) === 'mi-view-name', `${name}: the view dialog takes typing`);
    await judge(w, `${name}-save-view`);
    await page.locator('#mi-view-dialog .btn-default').click();
    await page.waitForTimeout(500);
    check(!await page.locator('#mi-view-dialog').isVisible(), `${name}: the view dialog closes`);
  } catch (error) {
    check(false, `${name}: ${error.message.split('\n').slice(0, 3).join(' ')}`);
    await page.screenshot({ path: path.join(out, `${name}-stopped.png`) });
  }
  await w.close();
}

/** Works on the test tickets: every action, every key, what is kept for a person, and what a colleague's screen shows. */
async function work(look, dark, [width, height]) {
  const name = `work-${look}-${width}`, w = await desk.open({ look, dark, width, height }), { page, state } = w, [a, b, c, d] = tickets, phone = width < 500;
  const LIST = `/master-inbox?status=all&q=${encodeURIComponent(process.env.MI_SEARCH || '')}`;
  /** The state word on a card. */
  const says = (id) => card(w, id).locator('.mi-chip[class*="mi-state-"]').innerText();
  try {
    await w.visit(LIST);
    const me = await page.locator('.mi-me-name strong').innerText();
    /** Whose initials stand on a card. */
    const owner = (id) => card(w, id).locator('.mi-owner').getAttribute('title');
    const order = await page.locator('.mi-card').evaluateAll((all) => all.map((one) => one.dataset.ticket));
    check([...order.slice(0, 4)].sort().join() === [...tickets].sort().join(), `${name}: the search shows the four test tickets first`);
    /** Ticks the four test tickets, and nothing else the search found. */
    const four = async () => { await card(w, order[0]).locator('.mi-pick').click(); await card(w, order[3]).locator('.mi-pick').click({ modifiers: ['Shift'] }); };
    await card(w, a).locator('.mi-ticket').click();
    await shown(w, a);
    check(page.url().endsWith(`#ticket-${a}`), `${name}: a click on a subject opens the ticket here, and the address remembers it`);
    if (!phone) {
      await doing(w, () => page.locator('.mi-labelled [data-mi-do="close"]').click());
      check(await says(a) === 'Closed' && await page.locator('.mi-peek-chips [popovertarget="mi-status"]').innerText() === 'Closed', `${name}: Close closes it on the card and in the pane`);
      await doing(w, () => page.locator('.mi-labelled [data-mi-do="reopen"]').click());
      check(await says(a) === 'Active', `${name}: Reopen opens it again`);
      await page.locator('[popovertarget="mi-status"]').click();
      await doing(w, () => page.locator('#mi-status').getByText('Pending').click());
      check(await says(a) === 'Pending', `${name}: the state chip changes the status`);
      await page.locator('[popovertarget="mi-status"]').click();
      await doing(w, () => page.locator('#mi-status').getByText('Active').click());
      await page.locator('.mi-labelled [data-mi-pick="assign"]').click();
      await doing(w, () => page.locator('#mi-pick-assign button:visible').filter({ hasText: me }).click());
      check((await owner(a)).includes(me), `${name}: Assign gives it to the person chosen`);
      // The icons on a card.
      await card(w, b).hover();
      await doing(w, () => card(w, b).locator('.mi-acts [data-mi-do="mine"]').click());
      check((await owner(b)).includes(me), `${name}: Assign to me on a card`);
      await card(w, b).hover();
      await doing(w, () => card(w, b).locator('.mi-acts [data-mi-do="close"]').click());
      check(await says(b) === 'Closed', `${name}: Close on a card`);
      await card(w, b).hover();
      await card(w, b).locator('.mi-acts [data-mi-pick="snooze"]').click();
      await doing(w, () => page.locator('#mi-pick-snooze [data-mi-day="7"]').click(), '/snooze/');
      check(await card(w, b).count() === 0, `${name}: a snoozed ticket leaves the list`);
      await w.visit('/master-inbox?status=snoozed');
      check(await card(w, b).locator('.mi-until').isVisible(), `${name}: Snoozed shows it with its date`);
      await judge(w, `${name}-snoozed`, true);
      await card(w, b).hover();
      await doing(w, () => card(w, b).locator('[data-mi-do="snooze"]').click(), '/snooze/');
      check(await card(w, b).count() === 0, `${name}: Unsnooze wakes it`);
      await w.visit(LIST);
      await card(w, b).hover();
      await doing(w, () => card(w, b).locator('.mi-acts [data-mi-do="reopen"]').click());
      // Ticked tickets.
      await four();
      await doing(w, () => page.locator('#mi-bulk [data-mi-do="close"]').click(), '/bulk');
      check((await Promise.all(tickets.map(says))).every((word) => word === 'Closed') && await page.locator('.mi-ticked').count() === 0, `${name}: Close on all ticked tickets`);
      await four();
      await doing(w, () => page.locator('#mi-bulk [data-mi-do="reopen"]').click(), '/bulk');
      check((await Promise.all(tickets.map(says))).every((word) => word === 'Active'), `${name}: Reopen on all ticked tickets`);
      await page.locator('.mi-find-bar [data-mi-all]').click();
      check(await page.locator('.mi-ticked').count() === order.length && await page.evaluate(() => document.activeElement.matches('#mi-bulk [data-mi-all]')), `${name}: the box over the list ticks the whole page, and the keyboard's place moves with it`);
      await page.keyboard.press('Space');
      check(await page.locator('.mi-ticked').count() === 0, `${name}: and clears it again`);
      // Move and spam are answered and then taken back, so only that the server accepts them is seen here. Tests/Bulk/ActionsTest does them for real.
      for (const [icon, choice] of [['[data-mi-do="spam"]', null], ['[data-mi-pick="move"]', '#mi-pick-move button']]) {
        await card(w, c).locator('.mi-pick').click();
        const answer = await doing(w, async () => { await page.locator(`#mi-bulk ${icon}`).click(); if (choice) await page.locator(choice).first().click(); }, '/bulk');
        check((await answer.json()).done.join() === c, `${name}: ${icon} is accepted for a ticked ticket`);
      }
      // The keyboard.
      await w.visit(LIST);
      await page.locator('body').click({ position: { x: 3, y: height - 3 } });
      await page.keyboard.press('j');
      const top = await page.locator('.mi-current').getAttribute('data-ticket');
      await page.keyboard.press('j');
      await page.keyboard.press('k');
      check(await page.locator('.mi-current').getAttribute('data-ticket') === top, `${name}: J and K move through the list`);
      await page.keyboard.press('Enter');
      await shown(w, top);
      await page.keyboard.press('j');
      await page.waitForFunction((id) => document.querySelector('.mi-open') && document.querySelector('.mi-open').dataset.miOpen !== id, top);
      check(true, `${name}: Enter opens it, and the pane follows J`);
      await page.keyboard.press('u');
      check(await page.locator('.mi-idle').isVisible(), `${name}: U goes back`);
      const chosen = await page.locator('.mi-current').getAttribute('data-ticket');
      for (const [key, word] of [['e', 'Closed'], ['m', null]]) {
        await doing(w, () => page.keyboard.press(key));
        check(word ? await says(chosen) === word : (await owner(chosen)).includes(me), `${name}: ${key.toUpperCase()} works on the chosen ticket`);
      }
      for (const [key, menu] of [['a', 'assign'], ['v', 'move'], ['b', 'snooze']]) {
        await page.keyboard.press(key);
        check(await page.locator(`#mi-pick-${menu}`).isVisible(), `${name}: ${key.toUpperCase()} opens the ${menu} list`);
        await page.keyboard.press('Escape');
      }
      await page.keyboard.press('/');
      check(await page.evaluate(() => document.activeElement.id) === 'mi-search', `${name}: / goes to the search`);
      await page.keyboard.type('jjee');
      check(await page.inputValue('#mi-search') === 'jjee' && await page.locator('.mi-ticked').count() === 0, `${name}: typing is not taken for keys`);
      await page.locator('body').click({ position: { x: 3, y: height - 3 } });
      await page.keyboard.press('k'); await page.keyboard.press('k'); await page.keyboard.press('k');
      await page.keyboard.press('Shift+J'); await page.keyboard.press('Shift+J');
      check(await page.locator('.mi-ticked').count() === 3, `${name}: Shift and J tick a range`);
      await page.keyboard.press('x');
      check(await page.locator('.mi-ticked').count() === 2, `${name}: X clears the tick of the chosen ticket`);
      await page.keyboard.press('Escape');
      check(await page.locator('.mi-ticked').count() === 0, `${name}: Esc clears the selection`);
      const answer = await doing(w, () => page.keyboard.press('!'));
      check(answer.status() === 200, `${name}: ! marks as spam`);
      await page.keyboard.press('n');
      await page.waitForSelector('.mi-writing[data-mode="note"]');
      check(await page.evaluate(() => document.activeElement.id) === 'mi-message', `${name}: N opens a note with the cursor in it`);
      await page.keyboard.press('Escape');
    }
    // An answer that is not sent stays with its ticket.
    await w.visit(LIST);
    await card(w, a).locator('.mi-ticket').click();
    await shown(w, a);
    await page.locator(`${phone ? '.mi-pane-foot' : '.mi-answers'} [data-mi-write="reply"]`).click();
    await page.keyboard.type('Never sent, only typed by a check.');
    if (phone) { await page.locator('[data-mi-dismiss]').click(); await page.waitForTimeout(200); }
    await card(w, c).locator('.mi-ticket').click();
    await shown(w, c);
    if (phone) { await page.locator('[data-mi-dismiss]').click(); await page.waitForTimeout(200); }
    await card(w, a).locator('.mi-ticket').click();
    await shown(w, a);
    check((await page.inputValue('#mi-message')).startsWith('Never sent'), `${name}: a reply not sent is still there after reading another ticket`);
    await page.locator('[data-mi-cancel]').click();
    check(await page.inputValue('#mi-message') === '', `${name}: Cancel empties it`);
    // A note, on the test ticket.
    await page.locator(`${phone ? '.mi-pane-foot' : '.mi-answers'} [data-mi-write="note"]`).click();
    await page.keyboard.type(`Note by the browser check (${name}).`);
    await doing(w, () => page.locator('[data-mi-say="note"]').click(), '/preview/');
    await page.waitForSelector('.mi-message-note', { timeout: 30000 });
    check((await page.locator('.mi-message-note').first().innerText()).includes('Note by the browser check'), `${name}: the note stands in the ticket, marked for staff only`);
    await judge(w, `${name}-with-note`);
    if (phone) {
      await page.goBack();
      check(await page.locator('.mi-cards').isVisible(), `${name}: the browser's back button leads to the list`);
      await w.close();
      return check(!state.asked.some((one) => /operation=reply|send=yes/.test(one)), `${name}: no reply was sent`);
    }
    // What a person keeps: density, folded groups, a hidden folder column, a view.
    await page.locator('[popovertarget="mi-list-menu"]').click();
    for (const density of ['roomy', 'compact']) {
      await doing(w, () => page.locator(`[data-mi-density] [value="${density}"]`).click(), '/density').catch(() => {});
      check(await page.locator(`#master-inbox.mi-density-${density}`).count() === 1, `${name}: ${density} density`);
      await page.screenshot({ path: path.join(out, `${name}-${density}.png`) });
    }
    await page.keyboard.press('Escape');
    await w.visit('/master-inbox?status=inbox');
    check(await page.locator('#master-inbox.mi-density-compact').count() === 1, `${name}: the density is kept for the next visit`);
    await judge(w, `${name}-compact`, true);
    await page.locator('[popovertarget="mi-list-menu"]').click();
    await page.locator('[data-mi-density] [value="regular"]').click();
    await page.waitForResponse((r) => r.url().includes('/density'));
    await page.keyboard.press('Escape');
    if (await page.locator('.mi-side').evaluate((side) => getComputedStyle(side).position !== 'absolute')) {
      await page.locator('[data-mi-group="waiting"] summary').click();
      await page.locator('.mi-side [data-mi-side]').first().click();
      await page.reload();
      check(!await page.locator('.mi-side').isVisible() && await page.locator('.mi-side-open').isVisible(), `${name}: hidden folders stay hidden`);
      await page.locator('.mi-side-open').click();
      check(await page.locator('.mi-side').isVisible() && !await page.locator('.mi-folder-waiting_us').isVisible(), `${name}: a folded group stays folded`);
      await page.locator('[data-mi-group="waiting"] summary').click();
    }
    await page.locator('.mi-folder[data-target="#mi-view-dialog"]').click();
    await page.waitForTimeout(500);
    await page.fill('#mi-view-name', `Check ${look}`);
    await Promise.all([page.waitForURL(/status=saved_/, { timeout: 30000 }), page.locator('#mi-view-dialog [type="submit"]').click()]);
    check(await page.locator('.mi-folder.mi-on').innerText().then((text) => text.includes(`Check ${look}`)), `${name}: a saved view becomes a folder`);
    await page.locator('.mi-folder[data-target="#mi-view-dialog"]').click();
    await page.waitForTimeout(500);
    await judge(w, `${name}-remove-view`);
    await Promise.all([page.waitForURL((url) => !/saved_/.test(url.href), { timeout: 30000 }), page.locator('#mi-view-dialog [type="submit"]').click()]);
    check(await page.getByText(`Check ${look}`).count() === 0, `${name}: and can be removed`);
    // Filters, sorting, a mailbox, a page further on.
    await page.locator('[popovertarget="mi-filters"]').click();
    await page.selectOption('#mi-filter-assignee', 'unassigned');
    await Promise.all([page.waitForNavigation(), page.locator('#mi-filters .btn-primary').click()]);
    check(await page.locator('.mi-applied > a').count() === 2 && await page.locator('.mi-number').innerText() === '1', `${name}: a filter in use is named under the search`);
    await Promise.all([page.waitForNavigation(), page.locator('.mi-applied > a').first().click()]);
    await page.locator('[popovertarget="mi-list-menu"]').click();
    await Promise.all([page.waitForNavigation(), page.locator('#mi-list-menu').getByText('Customer').click()]);
    check(/sort=customer/.test(page.url()), `${name}: the order changes`);
    await Promise.all([page.waitForNavigation(), page.locator('[data-mi-group="mailboxes"] .mi-folder').first().click()]);
    check(/mailbox=\d/.test(page.url()) && await page.locator('[data-mi-group="mailboxes"] .mi-on').count() === 1, `${name}: a mailbox narrows the list`);
    await w.visit('/master-inbox?status=all');
    await Promise.all([page.waitForNavigation(), page.locator('.mi-pages [rel="next"]').click()]);
    check((await page.locator('.mi-foot').innerText()).includes('51–100'), `${name}: the next page`);
    // View As: the same screen, reading only.
    await page.locator('.mi-me').click();
    await Promise.all([page.waitForNavigation(), page.locator('#mi-as a').nth(1).click()]);
    check(await page.locator('.mi-acts, .mi-pick input, [data-mi-do], #mi-pick-assign').count() === 0 && await page.getByText('This view is read-only.').isVisible(), `${name}: View As shows no action`);
    if (await page.locator('.mi-card').count()) { await page.locator('.mi-card').first().click(); await page.waitForSelector('.mi-open'); }
    check(await page.locator('.mi-write, .mi-open a[href*="/conversation/"]').count() === 0, `${name}: and none in the pane`);
    await judge(w, `${name}-view-as`, true);
    await Promise.all([page.waitForNavigation(), page.getByText('Stop viewing as').click()]);
    // The menu of the help desk.
    for (const entry of await page.locator('.navbar-static-top .nav > li.dropdown > a').all()) {
      await entry.click();
      const box = await page.locator('.navbar-static-top li.open > .dropdown-menu').boundingBox();
      check(box && box.x >= 60 && box.y >= 0 && box.y + box.height <= height, `${name}: "${await entry.getAttribute('title')}" opens inside the window`);
      await page.keyboard.press('Escape');
      await page.locator('body').click({ position: { x: width - 5, y: 5 } });
    }
    await page.locator('a[href$="#mi-new"]').click();
    check(await page.locator('#mi-new a').count() > 1 && await page.locator('#mi-new').isVisible(), `${name}: New ticket asks for the mailbox`);
    await judge(w, `${name}-new-ticket`);
    await page.keyboard.press('Escape');
    // The full ticket opens with its forward box, and nothing is sent.
    await w.visit(`${LIST}#ticket-${a}`);
    await shown(w, a);
    await Promise.all([page.waitForURL(/\/conversation\//, { timeout: 30000 }), page.locator('.mi-answers a').click()]);
    await page.waitForTimeout(800);
    check(await page.locator('.conv-forward-block:visible').count() === 1 && !page.url().includes('#mi-'), `${name}: Forward opens the ticket's own forward box`);
    // An open page of another release loads itself again instead of taking the new parts.
    await w.visit('/master-inbox?status=inbox');
    await page.evaluate(() => { const inbox = document.getElementById('master-inbox'); inbox.dataset.refresh = inbox.dataset.refresh.replace(/release=[^&]*/, 'release=1.0.0'); window.old = true; window.MasterInbox.refresh(); });
    await page.waitForFunction(() => !window.old, null, { timeout: 30000 });
    check(true, `${name}: a page of another release loads itself again`);
    // The words of the page tell a screen reader what a colour or place shows.
    const spoken = await page.locator('.mi-waiting').first().ariaSnapshot();
    check(/Waiting on us/.test(spoken) && /(Assigned to|Unassigned)/.test(spoken) && /Select ticket/.test(spoken), `${name}: a card tells who waits, who has it and how to tick it`);
  } catch (error) {
    check(false, `${name}: ${error.message.split('\n').slice(0, 4).join(' ')}`);
    await page.screenshot({ path: path.join(out, `${name}-stopped.png`) });
  }
  check(!state.asked.some((one) => /operation=reply|send=yes/.test(one)), `${name}: no reply was sent`);
  await w.close();
}

try {
  if (PART.includes('work')) {
    await work('standard', false, SIZES[0]);
    await work('standard', false, SIZES[3]);
  }
  if (PART.includes('looks')) {
    const list = LOOKS.flatMap((look) => (look === 'standard' ? [false] : [false, true]).flatMap((dark) => SIZES.map((size) => [look, dark, size])));
    // Three windows at a time: the preview answers four requests at once.
    await Promise.all([0, 1, 2].map(async () => { while (list.length) await looks(...list.shift()); }));
  }
} finally {
  await desk.close();
}
console.log(failed.length ? `${failed.length} FAILED` : 'ALL PASS');
process.exit(failed.length ? 1 : 0);
