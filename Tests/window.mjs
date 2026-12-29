// A real browser window on the inbox, answered by Tests/preview.php on the command line: nobody else sees it, and it cannot reach a customer.
// Tests/browser.mjs uses it for the checks. Pictures, style sheets and scripts come from the help desk's own public folder.
import path from 'node:path';
import { spawn } from 'node:child_process';

/** One line in, one line out, for as long as the browser runs: each request still gets a PHP process of its own. */
function worker(run, folder) {
  const php = '/opt/alt/php82/usr/bin/php';
  const loop = `while IFS= read -r line; do printf '%s' "$line" | unshare -r -n ${php} ${folder}/Modules/MasterInbox/Tests/preview.php ${folder} 2>/dev/null | tr -d '\\n'; echo; done`;
  const words = [...run, 'bash', '-c', loop];
  const child = spawn(words[0], words.slice(1), { stdio: ['pipe', 'pipe', 'ignore'] });
  let text = '', wanted = null, last = Promise.resolve();
  child.stdout.on('data', (part) => {
    text += part;
    for (let end = text.indexOf('\n'); end > -1; end = text.indexOf('\n')) {
      const line = text.slice(0, end);
      text = text.slice(end + 1);
      // The words a runner prints before the first answer are not one.
      if (wanted && (line.includes('{"status"') || !line.trim())) { wanted(line); wanted = null; }
    }
  });
  const one = { busy: 0 };
  /** Asks for one answer, after the ones asked before it. */
  one.ask = (request) => {
    one.busy += 1;
    const turn = last.then(() => new Promise((done) => { wanted = done; child.stdin.write(`${JSON.stringify(request)}\n`); }));
    last = turn.finally(() => { one.busy -= 1; });
    return turn;
  };
  /** Ends the process: closing its input alone leaves a runner in front of it waiting. */
  one.end = () => { child.stdin.end(); child.kill(); };
  return one;
}

/** The windows a set of checks needs: open(options) gives one, close() ends the browser and the workers. */
export function desk({ folder, site, store, staff, tickets, run, launch }) {
  const workers = Array.from({ length: 4 }, () => worker(run, folder));
  let browser = null;

  /** Answers one request of the browser through the preview, following redirects here so none leaves for the live site. */
  async function answer(route, state) {
    const request = route.request(), url = new URL(request.url());
    if (['stylesheet', 'script', 'image', 'font', 'manifest'].includes(request.resourceType()) || url.pathname.startsWith('/storage/')) return route.continue();
    if (/^\/(polycast|broadcasting)/.test(url.pathname)) return route.fulfill({ status: 200, contentType: 'application/json', body: '{}' });
    state.asked.push(`${request.method()} ${url.pathname}${url.search} ${request.postData() || ''}`);
    const cookies = Object.fromEntries((await state.context.cookies(site)).map((c) => [c.name, decodeURIComponent(c.value)]));
    const sent = request.headers(), headers = {};
    for (const name of ['x-requested-with', 'x-csrf-token', 'x-mi-since', 'accept']) if (sent[name]) headers[name] = sent[name];
    let ask = { method: request.method(), url: request.url(), body: request.postData() || '', headers };
    const kept = [];
    for (;;) {
      const free = workers.reduce((a, b) => (b.busy < a.busy ? b : a));
      const text = await free.ask({ ...ask, cookies, store, staff: state.staff || staff, tickets, options: state.options });
      const made = text.includes('{"status"') ? JSON.parse(text.slice(text.indexOf('{"status"'))) : { status: 500, headers: {}, body: '' };
      for (const line of (made.headers['Set-Cookie'] || '').split('\n').filter(Boolean)) {
        const [, name, value] = /^([^=]+)=([^;]*)/.exec(line);
        kept.push({ name, value, url: site });
        cookies[name] = decodeURIComponent(value);
      }
      if (made.status >= 300 && made.status < 400 && made.headers.Location) {
        ask = { method: 'GET', url: made.headers.Location, body: '', headers: {} };
        continue;
      }
      if (made.status >= 400) state.refused.push(`${made.status} ${ask.method} ${ask.url}`);
      const { 'Set-Cookie': skip, ...rest } = made.headers;
      if (kept.length) await state.context.addCookies(kept).catch(() => {});
      return route.fulfill({ status: made.status, headers: rest, body: Buffer.from(made.body, 'base64') }).catch(() => {});
    }
  }

  /** A window of one size in one look, by day or by night. */
  async function open({ look = 'standard', dark = false, width = 1440, height = 900, options = {}, touch = false, staff: who = null } = {}) {
    browser = browser || await launch();
    const context = await browser.newContext({ viewport: { width, height }, colorScheme: dark ? 'dark' : 'light', hasTouch: touch, isMobile: touch });
    const state = { context, asked: [], refused: [], faults: [], staff: who, options: { themes_theme: look, themes_mode: 'auto', ...options } };
    await context.route(`${site}/**`, (route) => answer(route, state));
    const page = await context.newPage();
    page.on('pageerror', (error) => state.faults.push(error.message));
    page.on('console', (line) => { if (line.type() === 'error' && !/status of 4\d\d/.test(line.text())) state.faults.push(line.text()); });
    page.on('request', (request) => { if (!request.url().startsWith(site) && !/^(data|blob):/.test(request.url())) state.faults.push(`asks another server: ${request.url()}`); });
    return { page, state, context, visit: (address) => page.goto(site + address), close: () => context.close() };
  }

  /** Ends the browser and the workers. */
  async function close() {
    workers.forEach((one) => one.end());
    if (browser) await browser.close();
  }
  return { open, close };
}

/**
 * What every browser script of this folder is started with:
 * <help desk folder> <address> <playwright package> <pictures folder> <staff ID> <test ticket IDs, with commas>.
 * MI_RUN holds words put before each command, to run it as the help desk's own user. MI_STORE is a folder for the visitor's session.
 */
export async function start() {
  const [folder, site, tools, out, staff, tickets] = process.argv.slice(2);
  const { launchIsolated } = await import(path.join(tools, 'index.mjs'));
  const run = (process.env.MI_RUN || '').split(' ').filter(Boolean);
  return { out, tickets: tickets.split(','), desk: desk({ folder, site, store: process.env.MI_STORE, staff: Number(staff), tickets: tickets.split(','), run, launch: launchIsolated }) };
}
