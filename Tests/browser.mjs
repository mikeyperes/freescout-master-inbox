// Uses the inbox the way a person does, in a real browser, and saves a picture of each look and size:
//   node Tests/browser.mjs <help desk folder> <address> <playwright package> <pictures folder> <staff ID> <four test ticket IDs, with commas>
//
// Every page is answered by Tests/preview.php (read there what it refuses), so nobody else sees it and no customer or colleague hears of it.
// Notes, drafts, files, status and assignment really change, on the test tickets only: their state is for the caller to keep and put back.
// A reply and a forward are rehearsed up to the job that would hand them to the mail server.
// MI_SEARCH: a search that lists the four test tickets first. MI_LOOKS: only these looks, "standard,rail". MI_PART: "looks", "work", "pane" or "controls" for one part of it.
import path from 'node:path';
import { start } from './window.mjs';

const { desk, out, tickets } = await start();
const LOOKS = (process.env.MI_LOOKS || 'standard,rail,letter,board,signal').split(',');
const PART = process.env.MI_PART || 'looks,work,pane,controls';
const SIZES = [[1440, 900], [1280, 800], [1024, 768], [390, 844]];
const failed = [];

/** Prints one check's result and remembers a failure. */
function check(ok, what) {
  console.log(`${ok ? 'PASS' : 'FAIL'}  ${what}`);
  if (!ok) failed.push(what);
}

/** What is wrong with the page as it is drawn: too wide, a control without a name or under something else, a word cut off that should show whole. */
function faults(wide) {
  const wrong = [], sheet = document.querySelector('.modal.in, .mi-menu:popover-open, .mi-side-shown .mi-side, .mi-inner .open > .dropdown-menu');
  if (document.documentElement.scrollWidth > innerWidth) wrong.push(`is ${document.documentElement.scrollWidth} wide in a window of ${innerWidth}`);
  for (const part of (sheet || document.querySelector('#app')).querySelectorAll('button, a[href], input:not([type=hidden]), select, textarea, summary')) {
    if (!part.checkVisibility({ opacityProperty: true, visibilityProperty: true }) || part.closest('[inert], .thread-content, .thread-original') || part.matches('textarea[readonly]')) continue;
    const name = part.getAttribute('aria-label') || part.innerText?.trim() || part.title || part.labels?.[0]?.innerText || part.placeholder || part.querySelector('img')?.alt
      // FreeScout names some of its own icons only in the hover text it made of the title, or by the file they load.
      || part.closest('[data-original-title]')?.dataset.originalTitle || (part.hasAttribute('download') && 'Download');
    if (!name && !part.closest('.thread-content')) wrong.push(`${part.outerHTML.slice(0, 90)} has no name`);
    if (part.matches('.mi-ib') && !part.title && ![...part.querySelectorAll('span')].some((s) => s.offsetWidth > 2)) wrong.push(`${name}: an icon without a hover text`);
    part.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    const box = part.getBoundingClientRect();
    if (box.right > innerWidth + 1 || box.left < -1 || box.bottom > innerHeight + 1) { wrong.push(`${name} is out of the window`); continue; }
    const top = document.elementFromPoint(box.left + box.width / 2, box.top + box.height / 2);
    if (top && !top.closest('.alert-floating') && top !== part && !part.contains(top) && !top.contains(part) && !top.closest('.mi-acts')) wrong.push(`${name} is covered by ${top.outerHTML.slice(0, 70)}`);
  }
  if (wide) {
    for (const part of document.querySelectorAll('.mi-folder-name, .mi-me-name strong, .mi-card .mi-chip .mi-clip, .mi-card time, .mi-num')) {
      if (part.checkVisibility() && part.scrollWidth > part.clientWidth + 1 && part.clientWidth) wrong.push(`"${part.textContent.trim()}" is cut off`);
    }
    for (const time of document.querySelectorAll('.mi-card time')) if (time.getBoundingClientRect().right > time.closest('.mi-card').getBoundingClientRect().right - 8) wrong.push(`the date of ${time.closest('.mi-card').querySelector('.mi-name').innerText} runs off its card`);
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
      if (!text || part.closest('.thread-content, .thread-original, #editor_signature, .note-editable, .hc-ui') || !part.checkVisibility({ opacityProperty: true, visibilityProperty: true }) || part.closest('.sr-only, script, style, option') || part.getBoundingClientRect().width < 3) continue;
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
  const inner = await opened(w), place = inner && await inner.evaluate(() => document.scrollingElement.scrollTop);
  const wrong = [...await w.page.evaluate(faults, wide), ...(await w.page.evaluate(pale)).map((text) => `pale text ${text}`)];
  // The ticket's page is looked at in the same way. What a customer wrote is theirs, and so are the pictures in it.
  if (inner) wrong.push(...(await inner.evaluate(faults, false)).map((text) => `ticket: ${text}`), ...(await inner.evaluate(pale)).map((text) => `ticket: pale text ${text}`));
  wrong.push(...w.state.faults.splice(0).filter((text) => !/asks another server|unload is not allowed/.test(text)), ...w.state.refused.splice(0));
  check(!wrong.length, `${name}${wrong.length ? `: ${wrong.slice(0, 8).join('; ')}` : ''}`);
  // Looking at every control has moved the columns.
  await w.page.evaluate(() => document.querySelectorAll('.mi-cards, .mi-folders, .modal').forEach((column) => { column.scrollTop = 0; }));
  if (inner) await inner.evaluate((top) => { document.scrollingElement.scrollTop = top; }, place);
  await w.page.mouse.move(2, 2);
  await w.page.screenshot({ path: path.join(out, `${name}.png`) });
}

/** The card of one ticket. */
const card = (w, id) => w.page.locator(`.mi-card[data-ticket="${id}"]`);
/** The page of the open ticket, once it is there; null while no ticket is open. */
async function opened(w) {
  if (!await w.page.locator('.mi-reading').count()) return null;
  const frame = await (await w.page.waitForSelector('.mi-frame:not(.mi-frame-off)', { timeout: 60000 })).contentFrame();
  await frame.waitForFunction(() => document.body?.classList.contains('mi-ready'), null, { timeout: 60000 });
  return frame;
}
/** Waits until the pane shows one ticket, and gives its page. */
async function shown(w, id) {
  await w.page.waitForSelector(`[data-mi-open="${id}"]`, { timeout: 60000 });
  await w.page.waitForFunction((n) => { const frame = document.querySelector('.mi-frame:not(.mi-frame-off)'); return frame?.contentWindow.MasterInboxTicket?.ticket === n; }, id, { timeout: 60000 });
  return opened(w);
}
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
    let inner = await opened(w);
    await judge(w, `${name}-ticket`, width >= 1280);
    const scrolls = await page.evaluate(() => [...document.querySelectorAll('.mi-pane, .mi-pane *')].filter((part) => part.scrollHeight > part.clientHeight + 1 && /auto|scroll/.test(getComputedStyle(part).overflowY)).length)
      + await inner.evaluate(() => [...document.querySelectorAll('body *')].filter((part) => part.checkVisibility() && part.scrollHeight > part.clientHeight + 1 && /auto|scroll/.test(getComputedStyle(part).overflowY) && !part.closest('.thread-content, .dropdown-menu')).length);
    check(scrolls === 0 && await inner.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${name}: the ticket has one scroll bar, its page's own`);
    for (const [menu, part] of [['#conv-status .conv-info-val', 'status'], ['#conv-assignee .conv-info-val', 'assignee'], ['.conv-actions .dropdown > .dropdown-toggle', 'more']]) {
      await inner.locator(menu).click();
      check(await inner.evaluate(() => { const box = document.querySelector('.open > .dropdown-menu')?.getBoundingClientRect(); return box && box.left >= 0 && box.right <= innerWidth + 1 && box.top >= 0; }), `${name}: the ${part} menu opens inside the pane`);
      await judge(w, `${name}-ticket-${part}`);
      await inner.locator('.conv-subjtext').hover();
      await page.locator('.mi-foot, .mi-pane').first().dispatchEvent('mousedown');
      check(await inner.locator('.open > .dropdown-menu').count() === 0, `${name}: a click in the list closes it`);
    }
    await inner.locator('[data-mi-pick="snooze"]').click();
    check(await page.evaluate(() => { const box = document.querySelector('#mi-pick-snooze:popover-open')?.getBoundingClientRect(); return box && box.left >= 0 && box.right <= innerWidth && box.top >= 0 && box.bottom <= innerHeight; }), `${name}: the snooze list opens beside its icon in the ticket`);
    await page.keyboard.press('Escape');
    // A pane as narrow as a phone, beside a theme's wide menu, has the answers at its foot too.
    const small = await inner.evaluate(() => innerWidth <= 500);
    await inner.locator(small ? '.mi-foot-bar [data-mi-write="note"]' : '.conv-actions > .conv-add-note').click();
    await inner.waitForSelector('.conv-note-block');
    await page.waitForTimeout(500);
    check(await inner.evaluate(() => { const box = document.querySelector('.note-editor').getBoundingClientRect(); return box.top >= document.querySelector('.conv-actions').getBoundingClientRect().bottom - 1 && box.top < innerHeight * 0.75; }), `${name}: the note stands in view`);
    check(await inner.locator('.note-statusbar .btn-add-note-text').isVisible() && !await inner.locator('.note-statusbar .btn-send-text').isVisible(), `${name}: Note opens a note, without a send button`);
    await judge(w, `${name}-note`);
    await inner.evaluate(() => { $('#body').summernote('code', ''); rememberNote(); forgetNote(); });
    await page.locator('.mi-pane').evaluate(() => MasterInbox.step(1));
    await page.waitForTimeout(300);
    inner = await opened(w);
    await inner.locator(small ? '.mi-foot-bar [data-mi-write="reply"]' : '.mi-answer-line button').click();
    await inner.waitForSelector('body.mi-writing');
    await page.waitForTimeout(900);
    check(await inner.locator('.note-statusbar .btn-send-text').isVisible() && await inner.locator('#hbt-ai-wrap, #hbt-sig-wrap').count() === 2, `${name}: Reply opens FreeScout's form with what modules add to it`);
    check(await inner.evaluate(() => { const box = document.querySelector('.note-editor').getBoundingClientRect(); return box.top >= document.querySelector('.conv-actions').getBoundingClientRect().bottom - 1 && box.top < innerHeight * 0.75; }), `${name}: the editor stands in view`);
    await judge(w, `${name}-reply`);
    await inner.locator('.note-statusbar .btn-send-menu').click();
    check(await inner.evaluate(() => { const box = document.querySelector('.note-statusbar .dropdown-after-send').getBoundingClientRect(); return box.top >= 0 && box.bottom <= innerHeight && box.right <= innerWidth && document.elementFromPoint(box.left + 20, box.top + 20)?.closest('.dropdown-after-send'); }), `${name}: the send menu opens in view`);
    await judge(w, `${name}-send-menu`);
    await inner.evaluate(() => MasterInboxTicket.closeMenus());
    if (!phone) {
      await page.evaluate(() => { MasterInbox.leave(); window.focus(); });
      await page.waitForTimeout(300);
    } else {
      await inner.locator('.mi-back').click();
      await page.waitForTimeout(400);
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

/** Works inside the pane: FreeScout's editor with files, drafts, a note, a rehearsed reply, Undo, and the keys, links and pages that could lead out of it. */
async function answers(look, dark, [width, height]) {
  const name = `pane-${look}-${width}`, w = await desk.open({ look, dark, width, height }), { page, state } = w, [a, b, c] = tickets, phone = width < 500;
  const LIST = `/master-inbox?status=all&q=${encodeURIComponent(process.env.MI_SEARCH || '')}`, words = `Browser check ${name}`;
  /** Opens a ticket from its card. */
  const go = async (id) => {
    if (phone && await page.locator('.mi-reading').count()) { await page.evaluate(() => MasterInbox.leave()); await page.waitForTimeout(400); }
    await card(w, id).locator('.mi-ticket').click();
    return shown(w, id);
  };
  /** Opens a reply, note or forward with the button a person presses. */
  const write = async (inner, mode) => {
    await inner.locator(phone ? `.mi-foot-bar [data-mi-write="${mode}"]` : { reply: '.conv-actions > .conv-reply', note: '.conv-actions > .conv-add-note', forward: '.conv-actions > .conv-forward' }[mode]).click();
    await inner.waitForSelector('body.mi-writing');
    await page.waitForTimeout(400);
  };
  /** What the last request with one action sent. */
  const sent = (action) => new URLSearchParams(state.asked.filter((one) => one.includes(`action=${action}`)).at(-1)?.split(' ').slice(2).join(' ') || '');
  try {
    await w.visit(LIST);
    check(!await page.evaluate(() => [...document.scripts].some((script) => /summernote/.test(script.src))), `${name}: the list loads no editor`);
    let inner = await go(a);

    // ---- The editor ----
    await write(inner, 'reply');
    const buttons = await inner.locator('.note-toolbar .note-btn:visible').evaluateAll((all) => all.map((one) => one.getAttribute('aria-label') || one.title || one.innerText.trim()));
    check(['Attach', 'Bold', 'Italic', 'Underline', 'List', 'Remove', 'Link', 'Picture', 'Code', 'Draft', 'Discard'].every((word) => buttons.some((one) => new RegExp(word, 'i').test(one))), `${name}: every button of FreeScout's editor (${buttons.length}: ${buttons.join(', ')})`);
    const text = inner.locator('.note-editable');
    for (const [button, made] of [['Bold', 'b, strong'], ['Italic', 'i, em'], ['Underline', 'u']]) {
      await inner.evaluate(() => $('#body').summernote('code', '<div>word</div>'));
      await text.click();
      await page.keyboard.press('Control+A');
      await inner.locator(`.note-toolbar .note-btn[aria-label^="${button}"]`).click();
      check(await text.locator(made).count() > 0, `${name}: ${button} works`);
    }
    await inner.locator('.note-toolbar .note-btn[aria-label^="Remove"]').first().click();
    await page.waitForTimeout(150);
    check(await text.locator('b, strong, i, em, u').count() === 0, `${name}: Remove formatting works`);
    await inner.locator('.note-toolbar .note-btn[aria-label="List"]').click();
    await inner.locator('.note-toolbar .note-btn[aria-label^="Unordered"]').click();
    check(await text.locator('ul li').count() > 0, `${name}: a list works`);
    await page.keyboard.press('Control+A');
    await inner.locator('.note-toolbar .note-btn[aria-label^="Link"]').click();
    await inner.locator('.note-link-text').waitFor({ state: 'visible' });
    await page.waitForTimeout(400);
    if (!await inner.locator('.note-link-text').inputValue()) await inner.locator('.note-link-text').pressSequentially('word');
    await inner.locator('.note-link-url').pressSequentially('https://example.com/');
    check(await inner.evaluate(() => { const box = document.querySelector('.modal.in .modal-content, .modal:not([style*="none"]) .modal-content')?.getBoundingClientRect(); return box && box.left >= 0 && box.right <= innerWidth; }), `${name}: the link dialog opens inside the pane`);
    await inner.locator('.note-link-btn').click();
    await page.waitForTimeout(500);
    check(await text.locator('a[href="https://example.com/"]').count() > 0, `${name}: a link works`);
    await inner.locator('.note-toolbar .btn-codeview').click();
    check(await inner.locator('.note-codable').isVisible() && (await inner.locator('.note-codable').inputValue()).includes('example.com'), `${name}: the code view works`);
    await inner.locator('.note-toolbar .btn-codeview').click();

    // ---- Typing is never taken for a key, and the keys work while the cursor is in the ticket but in no field ----
    const before = state.asked.length;
    await inner.evaluate(() => $('#body').summernote('code', '<div><br></div>'));
    await text.click();
    await page.keyboard.type('jk?/xeur !nfb');
    await inner.locator('.note-toolbar .note-btn[aria-label^="Bold"]').focus();
    await page.keyboard.type('ojk');
    check((await text.innerText()).includes('jk?/xeur !nfb') && await page.evaluate(() => MasterInbox.shown()) === a && await page.locator('.mi-ticked, #mi-keys.in, .mi-menu:popover-open').count() === 0
      && !state.asked.slice(before).some((one) => /POST \/master-inbox/.test(one)), `${name}: typing in the editor triggers no key`);

    // ---- To, Cc, Bcc, files, pictures ----
    await inner.locator('#toggle-cc').click();
    for (const [field, address] of [['cc', 'copy@example.com'], ['bcc', 'hidden@example.com']]) {
      await inner.locator(`#${field} + .select2 .select2-search__field`).fill(address);
      await inner.locator('.select2-results__option').filter({ hasText: address }).waitFor({ timeout: 15000 });
      await page.keyboard.press('Enter');
    }
    check(await inner.evaluate(() => $('#cc').val().join() + '|' + $('#bcc').val().join()) === 'copy@example.com|hidden@example.com', `${name}: Cc and Bcc take addresses`);
    const picker = page.waitForEvent('filechooser');
    await inner.locator('.note-toolbar .note-btn[aria-label*="Attach"], .note-btn-attachment').first().click();
    await (await picker).setFiles({ name: 'check.txt', mimeType: 'text/plain', buffer: Buffer.from('a file of the browser check') });
    await inner.waitForSelector('.attachments-upload .attachment-loaded', { timeout: 30000 });
    check(await inner.locator('.attachments-upload .attachment-loaded').innerText().then((line) => line.includes('check.txt')), `${name}: a file is attached`);
    const dot = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    for (const way of ['paste', 'drop']) {
      await inner.evaluate(([way, dot]) => {
        const data = new DataTransfer(), at = document.querySelector(way === 'paste' ? '.note-editable' : '.note-dropzone');
        data.items.add(new File([Uint8Array.from(atob(dot), (c) => c.charCodeAt(0))], `${way}.png`, { type: 'image/png' }));
        document.querySelector('.note-editable').focus();
        at.dispatchEvent(way === 'paste' ? new ClipboardEvent('paste', { clipboardData: data, bubbles: true, cancelable: true }) : new DragEvent('drop', { dataTransfer: data, bubbles: true, cancelable: true }));
      }, [way, dot]);
      const count = way === 'paste' ? 1 : 2;
      const there = await inner.waitForFunction((n) => document.querySelectorAll('.note-editable img').length >= n, count, { timeout: 20000 }).then(() => true, () => false);
      check(there, `${name}: a picture that is ${way === 'paste' ? 'pasted' : 'dropped'} stands in the text`);
    }

    // ---- The draft: saved while typing, kept when another ticket is read, found again ----
    await text.click();
    await page.keyboard.press('Control+End');
    await page.keyboard.type(words);
    inner = await go(b);
    check(sent('save_draft').get('body')?.includes(words), `${name}: another ticket is opened at once, and FreeScout saves the draft first`);
    await page.waitForFunction(() => document.querySelectorAll('.mi-frame').length === 1, null, { timeout: 30000 });
    inner = await go(a);
    check(await inner.locator('.thread-type-draft').filter({ hasText: words }).count() === 1, `${name}: the draft stands in the ticket`);
    await judge(w, `${name}-draft`);
    await inner.locator('.thread-type-draft .edit-draft-trigger').first().click();
    await inner.waitForSelector('body.mi-writing');
    await page.waitForTimeout(500);
    check((await inner.locator('.note-editable').innerText()).includes(words) && await inner.evaluate(() => $('#cc').val().join()) === 'copy@example.com' && await inner.locator('.attachments-upload .attachment-loaded').count() === 1, `${name}: Edit opens it with its text, Cc and file`);
    await w.visit('/master-inbox?status=drafts');
    check(await card(w, a).count() === 1, `${name}: and Drafts lists the ticket`);
    await w.visit(LIST);

    // ---- A rehearsed reply: everything up to the job that would hand the mail over ----
    inner = await go(a);
    await inner.locator('.thread-type-draft .edit-draft-trigger').first().click();
    await inner.waitForSelector('body.mi-writing');
    await page.waitForTimeout(500);
    await inner.locator('.note-statusbar [name="status"]').selectOption({ label: 'Closed' });
    await inner.locator('.note-statusbar .btn-send-menu').click();
    await inner.locator('.note-statusbar .dropdown-after-send [data-after-send="1"]').click();
    await inner.locator('.note-statusbar .btn-send-text').click();
    await inner.waitForSelector('.alert-floating', { timeout: 30000 });
    await page.waitForTimeout(500);
    inner = await shown(w, a);
    const mail = state.rehearsed.at(-1) || {};
    check(mail.jobs?.some((job) => job.endsWith('SendReplyToCustomer')) && mail.body.includes(words) && mail.to.length === 1 && mail.cc.join() === 'copy@example.com' && mail.bcc.join() === 'hidden@example.com' && mail.files.includes('check.txt') && mail.files.length === 3 && mail.status === 3 && mail.ticket_status === 3,
      `${name}: Send reply reaches the job for the mail server with text, Cc, Bcc, three files and the status (${JSON.stringify({ ...mail, body: undefined })})`);
    check(/Undo/.test(await inner.locator('.alert-floating').innerText()), `${name}: "send and stay" keeps the ticket, with FreeScout's Undo`);
    await judge(w, `${name}-sent`);

    // ---- Next active follows the list, and back to folder leads to it ----
    const order = await page.locator('.mi-card').evaluateAll((all) => all.map((one) => [one.dataset.ticket, one.dataset.status]));
    const at = order.findIndex(([id]) => id === a), next = order.slice(at + 1).find(([, status]) => status === '1') || order.slice(0, at).reverse().find(([, status]) => status === '1');
    for (const [choice, where] of [['2', 'next'], ['3', 'list']]) {
      inner = await go(a);
      await write(inner, 'reply');
      await inner.locator('.note-editable').click();
      await page.keyboard.type(`${words} ${where}`);
      await inner.locator('.note-statusbar .btn-send-menu').click();
      await inner.locator(`.note-statusbar .dropdown-after-send [data-after-send="${choice}"]`).click();
      await inner.locator('.note-statusbar .btn-send-text').click();
      if (where === 'next') {
        inner = await shown(w, next[0]);
        check(/Undo/.test(await inner.locator('.alert-floating').innerText()), `${name}: next active follows the list (#${a} to #${next[0]}), with FreeScout's Undo in it`);
      } else {
        await page.waitForSelector('body > .alert-floating', { timeout: 30000 });
        check(!await page.locator('.mi-reading').count() && /Undo/.test(await page.locator('body > .alert-floating').innerText()), `${name}: back to folder leads to the list, with FreeScout's Undo over it`);
        await page.screenshot({ path: path.join(out, `${name}-back.png`) });
        const href = await page.locator('body > .alert-floating a.text-danger').getAttribute('href');
        check(/\/conversation\/undo-reply\/\d+\/.+x_inbox=1/.test(href), `${name}: Undo is FreeScout's own address`);
      }
      await page.waitForTimeout(1200);
      const saved = state.asked.findLastIndex((one) => one.includes('action=save_draft') && one.includes(where === 'next' ? '+next' : '+list')), gone = state.asked.findLastIndex((one) => one.includes('action=send_reply'));
      check(saved < gone, `${name}: nothing that was sent is saved again as a draft`);
    }

    // ---- Discard, then a note that changes the status and the assignee ----
    inner = await go(a);
    for (let left = await inner.locator('.thread-type-draft').count(); left > 0; left -= 1) {
      await inner.locator('.thread-type-draft .discard-draft-trigger').first().click();
      await inner.locator('.discard-draft-confirm:visible').click();
      await page.waitForTimeout(900);
    }
    check(await inner.locator('.thread-type-draft').count() === 0, `${name}: Discard removes the draft`);
    await write(inner, 'note');
    await inner.locator('.note-editable').click();
    await page.keyboard.type(`${words} note`);
    await inner.locator('.note-statusbar [name="status"]').selectOption({ label: 'Pending' });
    await inner.locator('.note-statusbar [name="user_id"]').selectOption({ label: 'Me' });
    // Reading another ticket in between: FreeScout keeps a note in this browser.
    inner = await go(b);
    inner = await go(a);
    await inner.waitForSelector('.conv-note-block');
    check((await inner.locator('.note-editable').innerText()).includes(`${words} note`), `${name}: a note not added yet is still there after reading another ticket`);
    await inner.locator('.note-statusbar [name="status"]').selectOption({ label: 'Pending' });
    await inner.locator('.note-statusbar [name="user_id"]').selectOption({ label: 'Me' });
    await inner.locator('.note-statusbar .btn-send-menu').click();
    await inner.locator('.note-statusbar .dropdown-after-send [data-after-send="1"]').click();
    await inner.locator('.note-statusbar .btn-add-note-text').click();
    await inner.waitForFunction((text) => document.querySelector('.thread-type-note')?.innerText.includes(text), `${words} note`, { timeout: 30000 }).catch(() => {});
    inner = await shown(w, a);
    await page.waitForTimeout(700);
    check(await inner.locator('.thread-type-note').filter({ hasText: `${words} note` }).count() === 1 && await inner.locator('#conv-status .conv-info-val span').first().innerText() === 'Pending' && /Me/.test(await inner.locator('#conv-assignee .conv-info-val').innerText()), `${name}: the note is there, with the status and assignee set in the same step`);
    check(await card(w, a).getAttribute('data-status') === '2' && !await inner.locator('.mi-news').isVisible(), `${name}: the card follows, and one's own change is no news`);
    await judge(w, `${name}-note-added`);

    // ---- The keys, with the cursor in the ticket but in no field ----
    if (!phone) {
      await inner.locator('.conv-numnav').click({ position: { x: 45, y: 16 } });
      check(await page.evaluate(() => document.activeElement.matches('.mi-frame')), `${name}: the cursor is in the ticket's page`);
      await page.keyboard.press('?');
      await page.waitForTimeout(500);
      check(await page.locator('#mi-keys').isVisible(), `${name}: ? works from inside the ticket`);
      await page.locator('#mi-keys .close').click();
      await page.waitForTimeout(500);
      for (const [key, block] of [['r', '.conv-reply-block:not(.hidden, .conv-note-block, .conv-forward-block)'], ['n', '.conv-note-block:not(.hidden)'], ['f', '.conv-forward-block:not(.hidden)']]) {
        inner = await go(c);
        await inner.locator('.conv-numnav').click({ position: { x: 45, y: 16 } });
        await page.keyboard.press(key);
        await inner.waitForSelector(block, { timeout: 15000 });
        check(await inner.evaluate(() => document.activeElement.matches('.note-editable')), `${name}: ${key.toUpperCase()} works from inside the ticket and puts the cursor in the editor`);
        await inner.evaluate(() => { $('#body').summernote('code', ''); forgetNote(); });
        await go(b);
      }
      const from = await page.locator('.mi-card').evaluateAll((all) => all.map((one) => one.dataset.ticket));
      inner = await go(from[0]);
      await inner.locator('.conv-numnav').click({ position: { x: 45, y: 16 } });
      await page.keyboard.press('j');
      await shown(w, from[1]);
      inner = await opened(w);
      await inner.locator('.conv-numnav').click({ position: { x: 45, y: 16 } });
      await page.keyboard.press('k');
      await shown(w, from[0]);
      check(true, `${name}: J and K go through the list from inside the ticket`);
      inner = await opened(w);
      await inner.locator('.conv-numnav').click({ position: { x: 45, y: 16 } });
      await page.keyboard.press('Escape');
      await page.waitForTimeout(300);
      check(await page.locator('.mi-idle').isVisible(), `${name}: Esc leads back to the list from inside the ticket`);
    }

    // ---- Leaving the page with unsaved text ----
    inner = await go(c);
    await write(inner, 'reply');
    await inner.locator('.note-editable').click();
    await page.keyboard.type(`${words} unsaved`);
    let asks = 0;
    page.once('dialog', async (dialog) => { asks += dialog.type() === 'beforeunload' ? 1 : 0; await dialog.dismiss(); });
    await page.evaluate(() => { setTimeout(() => { location.href = '/master-inbox?status=closed'; }, 0); });
    await page.waitForTimeout(2500);
    check(asks === 1 && /status=all/.test(page.url()) && sent('save_draft').get('body')?.includes(`${words} unsaved`), `${name}: the browser asks before unsaved text is lost, and it is saved meanwhile`);
    await page.waitForFunction(() => !MasterInbox.unsent(), null, { timeout: 20000 });
    inner = await go(b);
    inner = await go(c);
    check(await inner.locator('.thread-type-draft').filter({ hasText: `${words} unsaved` }).count() === 1, `${name}: the text is in the draft`);
    await inner.locator('.thread-type-draft .discard-draft-trigger').first().click();
    await inner.locator('.discard-draft-confirm:visible').click();
    await page.waitForTimeout(900);

    // A draft FreeScout cannot save stays open where it is, and the person is told.
    inner = await go(b);
    await write(inner, 'reply');
    await inner.locator('.note-editable').click();
    await page.keyboard.type(`${words} kept`);
    const stop = (route) => (/action=save_draft/.test(route.request().postData() || '') ? route.fulfill({ status: 500, body: '' }) : route.fallback());
    await w.context.route('**/conversation/ajax*', stop);
    await go(c);
    await page.waitForSelector('body > .alert-floating', { timeout: 30000 });
    check(/could not be saved/.test(await page.locator('body > .alert-floating').first().innerText()), `${name}: a draft that cannot be saved is reported`);
    await w.context.unroute('**/conversation/ajax*', stop);
    inner = await go(b);
    check((await inner.locator('.note-editable').innerText()).includes(`${words} kept`), `${name}: and is still open as it was`);
    await inner.evaluate(() => { fs_reply_changed = false; $('#body').summernote('code', ''); });
    state.refused.splice(0);

    // ---- Links ----
    inner = await go(c);
    await inner.evaluate(() => { $('.thread-content').first().append('<p id="mi-check"><a href="https://example.com/from-a-mail">mail</a></p>'); });
    await w.context.route('https://example.com/**', (route) => route.fulfill({ status: 200, contentType: 'text/html', body: 'elsewhere' }));
    const [tab] = await Promise.all([w.context.waitForEvent('page'), inner.locator('#mi-check a').click()]);
    check(tab.url().startsWith('https://example.com/') && /conversation/.test(inner.url()) && await tab.evaluate(() => window.opener === null), `${name}: a link in a message opens a new tab, never the pane`);
    await tab.close();
    if (!phone) {
      const [full] = await Promise.all([page.waitForURL(/\/conversation\/\d+/, { timeout: 30000 }), inner.locator('.mi-bar-full').click()]);
      check(!/x_/.test(page.url()) && await page.locator('.navbar, .ht-nav').count() > 0 && !await page.locator('.mi-inner').count(), `${name}: "Open the full ticket" leads to FreeScout's own page, untouched`);
      await w.visit(`/conversation/${c}?x_embed=1&x_inbox=1`);
      await page.waitForURL((url) => !/x_/.test(url.search), { timeout: 30000 });
      check(true, `${name}: an address of the pane opened on its own becomes the full page`);
    }

    if (phone) {
      // One step back leads to the list, however much was done in the ticket.
      await w.visit(LIST);
      inner = await go(c);
      for (const state of ['Active', 'Closed']) {
        if (await inner.locator('#conv-status .conv-info-val span').first().innerText() === state) continue;
        await inner.locator('#conv-status .conv-info-val').click();
        await inner.locator('.conv-status').getByText(state).click();
        await page.waitForTimeout(3000);
        inner = await shown(w, c);
      }
      await page.goBack().catch(() => {});
      await page.waitForTimeout(500);
      check(await page.locator('.mi-cards').isVisible() && !await page.locator('.mi-reading').count(), `${name}: back leads to the list after all of that`);
    }

    // ---- Undo names the message, not the ticket. FreeScout then leads to the ticket with its draft open ----
    await w.visit(LIST);
    await go(b);
    const undo = /\/conversation\/undo-reply\//;
    await w.context.route(undo, (route) => route.fulfill({ status: 200, contentType: 'text/html', body: `<script>location.replace('/conversation/${a}?x_embed=1&x_inbox=1&x_list=all')</script>` }));
    await page.evaluate(() => { $('body').append('<div class="alert alert-floating"><div><a class="text-danger" href="/conversation/undo-reply/1/x?x_embed=1&x_inbox=1&x_list=all">Undo</a></div></div>'); fsFloatingAlertsInit(); });
    await page.locator('body > .alert-floating a').click();
    inner = await shown(w, a);
    check(page.url().endsWith(`#ticket-${a}`) && await page.locator('.mi-frame').count() === 1 && await page.locator('.mi-open-card').getAttribute('data-ticket') === a, `${name}: Undo over the list opens the ticket it belongs to, with its card marked`);
    await w.context.unroute(undo);

    // ---- Another site ----
    await w.context.route('https://elsewhere.example/**', (route) => route.fulfill({ status: 200, contentType: 'text/html', body: `<iframe src="${new URL(page.url()).origin}/conversation/${a}?x_embed=1&x_inbox=1"></iframe>` }));
    const foreign = await w.context.newPage();
    const refused = foreign.waitForEvent('console', { predicate: (line) => /frame-ancestors|X-Frame-Options/i.test(line.text()), timeout: 30000 }).then(() => true, () => false);
    await foreign.goto('https://elsewhere.example/');
    check(await refused && !await foreign.frames()[1]?.evaluate(() => !!document.getElementById('mi-ticket')).catch(() => false), `${name}: another site cannot show a ticket inside itself`);
    await foreign.close();
    state.faults.splice(0);

    // ---- Signed out ----
    await w.visit(LIST);
    await w.context.route(`**/conversation/${a}?**`, (route) => route.fulfill({ status: 200, contentType: 'text/html', body: '<script>location.replace("/login")</script>' }));
    await w.context.route('**/login', (route) => route.fulfill({ status: 200, contentType: 'text/html', body: '<form action="/login">sign in</form>' }));
    const again = page.waitForEvent('framenavigated', { predicate: (frame) => frame === page.mainFrame(), timeout: 30000 });
    await card(w, a).locator('.mi-ticket').click();
    await again;
    check(page.frames().filter((frame) => /\/login/.test(frame.url())).length === 0, `${name}: a sign-in page in the pane makes the whole window load again, which asks for the sign-in`);
  } catch (error) {
    check(false, `${name}: ${error.message.split('\n').slice(0, 4).join(' ')} ${error.stack.split('\n').find((line) => line.includes('browser.mjs')) || ''}`);
    await page.screenshot({ path: path.join(out, `${name}-stopped.png`) });
  }
  check(!state.asked.some((one) => /action=send_reply/.test(one) && !/is_note=1/.test(one)) || state.rehearsed.length > 0, `${name}: every reply was a rehearsal`);
  await w.close();
}

/** Presses what FreeScout's ticket page offers besides an answer, on two ordinary tickets with a history. Each change is answered and then taken back. */
async function controls([width, height]) {
  // Two sample tags, held in memory for this window, so the controls of the Ticket tags module are there on a help desk without any.
  const parts = { catalog: true, display: true, assignment: true, column: true, filter: true };
  const tags = { enabled: true, parts, fields: [], catalog: { first: { label: 'First', tone: 'accent' }, second: { label: 'Second', tone: 'highlight' } } };
  const w = await desk.open({ width, height, options: { hexacore_settings_tickettags: tags } }), { page, state } = w, name = `controls-${width}`;
  const asked = (word) => state.asked.some((one) => one.includes(word));
  try {
    await w.visit('/master-inbox?status=all&sort=activity&direction=desc');
    /** Opens tickets from the top of the list until one has what is needed. */
    const withPart = async (part) => {
      for (const id of await page.locator('.mi-card:has(.mi-count)').evaluateAll((all) => all.map((one) => one.dataset.ticket))) {
        await page.evaluate((ticket) => MasterInbox.open(ticket), id);
        const inner = await shown(w, id);
        if (await inner.locator(part).count()) return inner;
      }
      throw new Error(`no ticket on the first page has ${part}`);
    };
    let inner = await withPart('.thread-type-message .thread-edit-trigger');
    const more = async (text) => { await inner.locator('.conv-actions .dropdown > .dropdown-toggle').click(); await inner.locator('.conv-actions .dropdown-menu').getByText(text, { exact: true }).first().click(); };
    /** A dialog of FreeScout stands whole inside the pane, and closes again. */
    const dialog = async (what) => {
      await inner.waitForSelector('.modal.in .modal-body', { timeout: 20000 });
      await page.waitForTimeout(900);
      check(await inner.evaluate(() => { const box = document.querySelector('.modal.in .modal-content').getBoundingClientRect(); return box.left >= 0 && box.right <= innerWidth && box.top >= 0; }), `${name}: ${what} opens inside the pane`);
      await inner.locator('.modal.in .close').first().click();
      await page.waitForTimeout(600);
    };
    await more('Merge'); await dialog('Merge');
    await inner.locator('.conv-actions > a.conv-action').click(); await dialog('Move');
    await inner.locator('.customer-trigger > a').click();
    await inner.locator('.customer-trigger').getByText('Change Customer').click(); await dialog('Change Customer');
    await inner.locator('.thread:not(.thread-type-lineitem) .thread-options .dropdown-toggle').first().click();
    await inner.locator('.thread-options.open').getByText('Outgoing Emails').click(); await dialog('Outgoing Emails');
    await more('Follow');
    await inner.locator('.conv-star').first().click();
    await inner.locator('.conv-subjtext > span').click();
    await inner.locator('#conv-subj-value').fill('A new subject');
    await inner.locator('.conv-subj-editor button').click();
    await page.waitForTimeout(3000);
    check(asked('action=follow') && asked('action=star') && await inner.locator('.conv-subjtext > span').first().innerText() === 'A new subject' && !state.refused.length, `${name}: follow, star and a new subject are answered`);
    await inner.locator('#conv-watchers .conv-info-val').click();
    await inner.locator('#conv-watchers-list a').first().click();
    await page.waitForTimeout(2000);
    check(asked('/watchers') && !state.refused.length, `${name}: a watcher is answered`);
    await inner.evaluate(() => MasterInboxTicket.closeMenus());
    check(await inner.locator('.ticket-tags select').first().isVisible(), `${name}: the tag controls stand in the ticket`);
    await inner.locator('.thread-type-message:has(.thread-edit-trigger) .thread-options .dropdown-toggle').first().click();
    await inner.locator('.open .thread-edit-trigger').first().click();
    await inner.waitForSelector('.thread-editor-container .note-editable', { timeout: 20000 });
    check(await page.evaluate(() => MasterInbox.unsent()), `${name}: a sent message opens in the editor, and counts as unsaved`);
    await inner.locator('.thread-editor-cancel').first().click();
    check(!await page.evaluate(() => MasterInbox.unsent()), `${name}: and can be left again`);
    await inner.locator('.conv-actions .dropdown > .dropdown-toggle').click();
    const [print] = await Promise.all([w.context.waitForEvent('page'), inner.locator('.conv-actions .dropdown-menu').getByText('Print', { exact: true }).click()]);
    check(/print=1/.test(print.url()) && !/x_/.test(print.url()), `${name}: Print opens the print view in a new tab`);
    await print.close();
    inner = await withPart('.collapse-conv-prev .sidebar-block-list a');
    await inner.locator('.conv-sidebar-block .panel-title a').first().click();
    await page.waitForTimeout(700);
    check(await inner.locator('.collapse-conv-prev').evaluate((list) => list.offsetHeight > 20), `${name}: earlier tickets unfold`);
    const [earlier] = await Promise.all([w.context.waitForEvent('page'), inner.locator('.collapse-conv-prev .sidebar-block-list a').first().click()]);
    check(!/x_/.test(earlier.url()), `${name}: one of them opens as a full page in a new tab`);
    await earlier.close();
    // The bar has an icon for it, and on a phone the menu has a word.
    if (width > 500) await inner.locator('.conv-actions > .conv-delete').click();
    else await more('Delete');
    await inner.locator('.delete-conversation-ok:visible').click();
    await page.waitForSelector('#master-inbox:not(.mi-reading)', { timeout: 30000 });
    check(asked('action=delete_conversation'), `${name}: Delete asks first, then leads back to the list`);
  } catch (error) {
    check(false, `${name}: ${error.message.split('\n').slice(0, 4).join(' ')}`);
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
    let inner = await shown(w, a);
    check(page.url().endsWith(`#ticket-${a}`), `${name}: a click on a subject opens the ticket here, and the address remembers it`);
    if (!phone) {
      /** Does something in the open ticket and waits for its page to come back. */
      const inside = async (act, part) => { await doing(w, act, part); await page.waitForTimeout(400); inner = await shown(w, a); };
      /** The state word in the open ticket. */
      const word = () => inner.locator('#conv-status .conv-info-val span').first().innerText();
      // The test may find it closed.
      if (await word() === 'Closed') await inside(() => inner.locator('.mi-bar-close').click());
      await inside(() => inner.locator('.mi-bar-close').click());
      check(await says(a) === 'Closed' && await word() === 'Closed', `${name}: Close closes it on the card and in the pane`);
      await inside(() => inner.locator('.mi-bar-close').click());
      check(await says(a) === 'Active', `${name}: Reopen opens it again`);
      for (const state of ['Pending', 'Active']) {
        await inner.locator('#conv-status .conv-info-val').click();
        await inside(() => inner.locator('.conv-status').getByText(state).click(), '/conversation/ajax');
        check(await says(a) === state && await word() === state, `${name}: FreeScout's own status menu sets ${state}, and the card follows`);
      }
      if (!(await owner(a)).includes(me)) {
        await inner.locator('#conv-assignee .conv-info-val').click();
        await inside(() => inner.locator('.conv-user [data-user_id]').getByText('Me', { exact: true }).click(), '/conversation/ajax');
      }
      check((await owner(a)).includes(me), `${name}: FreeScout's own assignee menu gives it to the person chosen`);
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
      await page.waitForFunction((id) => document.querySelector('.mi-peek').dataset.miOpen !== id, top);
      await opened(w);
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
      await page.waitForTimeout(500);
      inner = await opened(w);
      await inner.waitForSelector('.conv-note-block');
      check(await inner.evaluate(() => document.activeElement.matches('.note-editable')), `${name}: N opens a note with the cursor in it`);
      await inner.evaluate(() => { $('#body').summernote('code', ''); forgetNote(); });
    }
    if (phone) {
      await page.goBack();
      check(await page.locator('.mi-cards').isVisible(), `${name}: the browser's back button leads to the list`);
      check(!state.asked.some((one) => /action=send_reply/.test(one)), `${name}: no reply was sent`);
      return w.close();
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
    if (await page.locator('.mi-card').count()) {
      await page.locator('.mi-card').first().click();
      const read = await opened(w);
      check(/\/master-inbox\/preview\//.test(read.url()) && await read.locator('.thread').count() > 0, `${name}: and FreeScout's messages in the pane`);
      check(await read.locator('form, textarea, [contenteditable], .conv-reply, [data-mi-do], [data-mi-write]').count() === 0 && !await read.locator('.thread-options, .thread-type-draft').first().isVisible(), `${name}: without a box, a button or a draft`);
    }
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
  check(!state.asked.some((one) => /action=send_reply/.test(one)), `${name}: no reply was sent`);
  await w.close();
}

try {
  if (PART.includes('work')) {
    await work('standard', false, SIZES[0]);
    await work('standard', false, SIZES[3]);
  }
  if (PART.includes('pane')) {
    await answers('standard', false, SIZES[0]);
    await answers('standard', false, SIZES[3]);
  }
  if (PART.includes('controls')) {
    await controls(SIZES[0]);
    await controls(SIZES[3]);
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
