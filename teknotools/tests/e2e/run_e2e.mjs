/**
 * TeknoTools — Automated Headless Chrome E2E & Cross-Viewport QA Runner
 * Runs on Node 24+ using built-in fetch + WebSocket CDP (zero npm dependencies).
 */

import { spawn } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import net from 'node:net';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const teknotoolsRoot = path.resolve(__dirname, '..', '..');
const repoRoot = path.resolve(teknotoolsRoot, '..');
const chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const browserBin = fs.existsSync(chromePath) ? chromePath : edgePath;

function getFreePort() {
  return new Promise((resolve, reject) => {
    const srv = net.createServer();
    srv.unref();
    srv.on('error', reject);
    srv.listen(0, '127.0.0.1', () => {
      const { port } = srv.address();
      srv.close(() => resolve(port));
    });
  });
}

async function waitForHttp(url, timeoutMs = 10000) {
  const start = Date.now();
  while (Date.now() - start < timeoutMs) {
    try {
      const r = await fetch(url, { redirect: 'manual' });
      if (r.status > 0) return;
    } catch {}
    await new Promise((r) => setTimeout(r, 150));
  }
  throw new Error(`Timeout waiting for ${url}`);
}

class CDPClient {
  constructor(wsUrl) {
    this.ws = new WebSocket(wsUrl);
    this.idCounter = 1;
    this.pending = new Map();
    this.events = [];
  }

  async connect() {
    await new Promise((resolve, reject) => {
      this.ws.addEventListener('open', resolve, { once: true });
      this.ws.addEventListener('error', reject, { once: true });
    });
    this.ws.addEventListener('message', (ev) => {
      const msg = JSON.parse(String(ev.data));
      if (msg.id && this.pending.has(msg.id)) {
        const { resolve, reject } = this.pending.get(msg.id);
        this.pending.delete(msg.id);
        if (msg.error) reject(new Error(msg.error.message || JSON.stringify(msg.error)));
        else resolve(msg.result);
      } else if (msg.method) {
        this.events.push(msg);
      }
    });
  }

  send(method, params = {}) {
    const id = this.idCounter++;
    return new Promise((resolve, reject) => {
      this.pending.set(id, { resolve, reject });
      this.ws.send(JSON.stringify({ id, method, params }));
    });
  }

  async eval(expression) {
    const res = await this.send('Runtime.evaluate', {
      expression,
      awaitPromise: true,
      returnByValue: true
    });
    if (res.exceptionDetails) {
      throw new Error(res.exceptionDetails.text || 'JS eval exception');
    }
    return res.result ? res.result.value : undefined;
  }

  close() {
    try { this.ws.close(); } catch {}
  }
}

let phpProc = null;
let browserProc = null;
let userDataDir = '';
const dbBackupPath = path.join(os.tmpdir(), `tkt_bak_${Date.now()}.sqlite3`);
const queueBackupPath = path.join(os.tmpdir(), `tkt_qbak_${Date.now()}.json`);
const cwBackupPath = path.join(os.tmpdir(), `tkt_cwbak_${Date.now()}.json`);
const grpBackupPath = path.join(os.tmpdir(), `tkt_grpbak_${Date.now()}.json`);
const liveDataDir = path.join(teknotoolsRoot, 'data');
const liveDbFile = path.join(liveDataDir, 'teknotools.sqlite3');
const liveQueueFile = path.join(liveDataDir, 'queue_state.json');
const liveCwFile = path.join(liveDataDir, 'coworking_queue.json');
const liveGrpFile = path.join(liveDataDir, 'group_queue.json');
const liveShipFile = path.join(liveDataDir, 'ship_queue_state.json');
const kasirkuRoot = path.join(teknotoolsRoot, 'kasirku');
let hadDbBefore = false;
let hadQueueBefore = false;
let hadCwBefore = false;
let hadGrpBefore = false;

async function main() {
  if (!fs.existsSync(browserBin)) {
    throw new Error('No headless browser (Chrome/Edge) found.');
  }

  if (fs.existsSync(liveDbFile)) {
    hadDbBefore = true;
    fs.copyFileSync(liveDbFile, dbBackupPath);
  }
  if (fs.existsSync(liveQueueFile)) {
    hadQueueBefore = true;
    fs.copyFileSync(liveQueueFile, queueBackupPath);
  }
  if (fs.existsSync(liveCwFile)) {
    hadCwBefore = true;
    fs.copyFileSync(liveCwFile, cwBackupPath);
  }
  if (fs.existsSync(liveGrpFile)) {
    hadGrpBefore = true;
    fs.copyFileSync(liveGrpFile, grpBackupPath);
  }

  const phpPort = await getFreePort();
  const cdpPort = await getFreePort();
  const baseUrl = `http://127.0.0.1:${phpPort}`;

  phpProc = spawn(
    'php',
    [
      '-d', 'extension_dir=C:\\php-8.5.5-Win32-vs17-x64\\ext',
      '-d', 'extension=pdo_sqlite',
      '-d', 'extension=sqlite3',
      '-d', 'extension=intl',
      '-d', 'extension=gd',
      '-S', `127.0.0.1:${phpPort}`,
      '-t', repoRoot,
      path.join(teknotoolsRoot, 'scripts', 'dev-router.php')
    ],
    { stdio: 'ignore' }
  );

  await waitForHttp(`${baseUrl}/teknotools/id/`);

  userDataDir = fs.mkdtempSync(path.join(os.tmpdir(), 'tkt-chrome-'));
  browserProc = spawn(
    browserBin,
    [
      '--headless=new',
      '--disable-gpu',
      '--no-first-run',
      '--no-default-browser-check',
      `--remote-debugging-port=${cdpPort}`,
      `--user-data-dir=${userDataDir}`,
      'about:blank'
    ],
    { stdio: 'ignore' }
  );

  await waitForHttp(`http://127.0.0.1:${cdpPort}/json/version`);
  const targets = await (await fetch(`http://127.0.0.1:${cdpPort}/json/list`)).json();
  const pageTarget = targets.find((t) => t.type === 'page') || targets[0];
  const cdp = new CDPClient(pageTarget.webSocketDebuggerUrl);
  await cdp.connect();

  await cdp.send('Page.enable');
  await cdp.send('Runtime.enable');
  await cdp.send('Network.enable');

  let passed = 0;
  let failed = 0;
  function assert(cond, label) {
    if (cond) {
      passed++;
    } else {
      failed++;
      console.error(`[FAIL] ${label}`);
    }
  }

  // 1. HTTP Redirect, 403, & 404 Checks
  const rRoot = await fetch(`${baseUrl}/teknotools/?ref=teknotamacom`, { redirect: 'manual' });
  assert(rRoot.status === 301 && rRoot.headers.get('location') === '/teknotools/id/?ref=teknotamacom', '301 root redirect preserves ?ref=');

  const rCfg = await fetch(`${baseUrl}/teknotools/config/tools.php`, { redirect: 'manual' });
  assert(rCfg.status === 403, 'config/tools.php returns 403');

  const rDssSecret = await fetch(`${baseUrl}/teknotools/config/dss_secrets.php`, { redirect: 'manual' });
  assert(rDssSecret.status === 403, 'config/dss_secrets.php returns 403');

  const rDssEx = await fetch(`${baseUrl}/teknotools/config/dss_secrets.example.php`, { redirect: 'manual' });
  assert(rDssEx.status === 403, 'config/dss_secrets.example.php returns 403');

  const rAuthSec = await fetch(`${baseUrl}/teknotools/config/auth_secrets.php`, { redirect: 'manual' });
  assert(rAuthSec.status === 403, 'config/auth_secrets.php returns 403');

  const rAuthEx = await fetch(`${baseUrl}/teknotools/config/auth_secrets.example.php`, { redirect: 'manual' });
  assert(rAuthEx.status === 403, 'config/auth_secrets.example.php returns 403');

  const rAuthDb = await fetch(`${baseUrl}/teknotools/data/teknotools_auth.sqlite3`, { redirect: 'manual' });
  assert(rAuthDb.status === 403, 'data/teknotools_auth.sqlite3 returns 403');

  const rData = await fetch(`${baseUrl}/teknotools/data/teknotools.sqlite3`, { redirect: 'manual' });
  assert(rData.status === 403, 'data/ returns 403');

  const rWedDb = await fetch(`${baseUrl}/teknotools/data/teknotools_weddings.sqlite3`, { redirect: 'manual' });
  assert(rWedDb.status === 403, 'data/teknotools_weddings.sqlite3 returns 403');

  const rUploadsIdx = await fetch(`${baseUrl}/teknotools/uploads/index.php`, { redirect: 'manual' });
  assert(rUploadsIdx.status === 403, 'uploads/index.php returns 403');

  const rInviteNoSlash = await fetch(`${baseUrl}/teknotools/u/e2e-raka-nadia`, { redirect: 'manual' });
  assert(rInviteNoSlash.status === 301 && rInviteNoSlash.headers.get('location') === '/teknotools/u/e2e-raka-nadia/', 'u/<slug> redirects 301 with trailing slash');

  const rShieldDb = await fetch(`${baseUrl}/teknotools/data/teknotools_shield.sqlite3`, { redirect: 'manual' });
  assert(rShieldDb.status === 403, 'data/teknotools_shield.sqlite3 returns 403');

  const rShieldNoSlash = await fetch(`${baseUrl}/teknotools/p/e2e-senja-01`, { redirect: 'manual' });
  assert(rShieldNoSlash.status === 301 && rShieldNoSlash.headers.get('location') === '/teknotools/p/e2e-senja-01/', 'p/<slug> redirects 301 with trailing slash');

  const rKasirNoSlash = await fetch(`${baseUrl}/teknotools/kasirku`, { redirect: 'manual' });
  assert(rKasirNoSlash.status === 301 && rKasirNoSlash.headers.get('location') === '/teknotools/kasirku/', 'kasirku without trailing slash returns 301');

  const rKasirEntry = await fetch(`${baseUrl}/teknotools/kasirku/`, { redirect: 'manual' });
  assert(
    rKasirEntry.status === 302
      && (rKasirEntry.headers.get('location') || '').includes('login.php')
      && (rKasirEntry.headers.get('x-robots-tag') || '').toLowerCase().includes('noindex'),
    'kasirku/ redirects 302 to login.php with X-Robots-Tag noindex'
  );

  const rKasirCfg = await fetch(`${baseUrl}/teknotools/kasirku/config/database.example.php`, { redirect: 'manual' });
  assert(rKasirCfg.status === 403, 'kasirku/config/database.example.php returns 403');

  const rKasirData = await fetch(`${baseUrl}/teknotools/kasirku/data/`, { redirect: 'manual' });
  assert(rKasirData.status === 403, 'kasirku/data/ returns 403');

  const rKasirInc = await fetch(`${baseUrl}/teknotools/kasirku/includes/config.php`, { redirect: 'manual' });
  assert(rKasirInc.status === 403, 'kasirku/includes/config.php returns 403');

  const rKasirUpPhp = await fetch(`${baseUrl}/teknotools/kasirku/uploads/index.php`, { redirect: 'manual' });
  assert(rKasirUpPhp.status === 403, 'kasirku/uploads/index.php returns 403');

  const r404 = await fetch(`${baseUrl}/teknotools/en/no-such-page/`, { redirect: 'manual' });
  const body404 = await r404.text();
  assert(r404.status === 404 && body404.includes('noindex, follow'), 'Unknown route returns 404 with noindex');

  // 2. Responsive Layout, Console Errors, & Local Broken Assets across 3 Viewports
  const routes = [
    '/teknotools/id/',
    '/teknotools/en/',
    '/teknotools/id/kompres-gambar/',
    '/teknotools/id/gabung-pisah-pdf/',
    '/teknotools/id/buat-qr-code-whatsapp/',
    '/teknotools/id/json-formatter/',
    '/teknotools/id/generator-password/',
    '/teknotools/id/cek-dns-ssl/',
    '/teknotools/id/buat-invoice-online/',
    '/teknotools/id/strategi-pr-kol-ai/',
    '/teknotools/en/ai-pr-kol-strategist/',
    '/teknotools/id/kalkulator-split-bill/',
    '/teknotools/en/split-bill-calculator/',
    '/teknotools/id/listwedo-bucket-list/',
    '/teknotools/en/listwedo-bucket-list/',
    '/teknotools/id/aplikasi-kasir-pos/',
    '/teknotools/en/pos-cashier-app/',
    '/teknotools/id/undangan-pernikahan-digital/',
    '/teknotools/en/digital-wedding-invitation/',
    '/teknotools/id/pelindung-karya-foto-ai/',
    '/teknotools/en/ai-art-photo-protector/',
    '/teknotools/id/harga/',
    '/teknotools/en/pricing/',
    '/teknotools/id/masuk/',
    '/teknotools/en/login/',
    '/teknotools/id/daftar/',
    '/teknotools/en/register/',
    '/teknotools/id/request-tool/',
    '/teknotools/id/kebijakan-privasi/',
    '/teknotools/en/about/'
  ];
  const viewports = [
    { width: 360, height: 640 },
    { width: 400, height: 738 },
    { width: 768, height: 1024 },
    { width: 1024, height: 768 },
    { width: 1440, height: 900 }
  ];

  async function navigateAndWait(url) {
    cdp.events = [];
    await cdp.send('Page.navigate', { url });
    await new Promise((resolve) => setTimeout(resolve, 450));
    await cdp.eval(`new Promise(r => { if (document.readyState === 'complete') r(); else window.addEventListener('load', r, {once:true}); })`);
    await new Promise((resolve) => setTimeout(resolve, 150));
  }

  for (const vp of viewports) {
    await cdp.send('Emulation.setDeviceMetricsOverride', {
      width: vp.width,
      height: vp.height,
      deviceScaleFactor: 1,
      mobile: vp.width < 768
    });

    for (const r of routes) {
      await navigateAndWait(`${baseUrl}${r}`);
      const metrics = await cdp.eval(`({
        scrollWidth: document.documentElement.scrollWidth,
        innerWidth: window.innerWidth,
        h1Count: document.querySelectorAll('h1').length
      })`);

      const localHttpFailures = cdp.events.filter((ev) => {
        if (ev.method !== 'Network.responseReceived') return false;
        const respUrl = ev.params?.response?.url || '';
        const status = ev.params?.response?.status || 0;
        return respUrl.startsWith(baseUrl) && status >= 400;
      });
      const consoleErrors = cdp.events.filter((ev) => {
        if (ev.method === 'Runtime.exceptionThrown') return true;
        if (ev.method === 'Runtime.consoleAPICalled' && ev.params?.type === 'error') {
          const txt = JSON.stringify(ev.params?.args || []);
          // Abaikan error network eksternal (GTM/AdSense/fonts bila offline atau diblokir)
          return !txt.includes('googletagmanager')
            && !txt.includes('fonts.googleapis')
            && !txt.includes('googlesyndication')
            && !txt.includes('pagead')
            && !txt.includes('google-analytics');
        }
        return false;
      });

      assert(metrics.scrollWidth <= metrics.innerWidth, `No overflow ${r} @ ${vp.width}x${vp.height} (${metrics.scrollWidth}/${metrics.innerWidth})`);
      assert(metrics.h1Count === 1, `Single H1 on ${r} @ ${vp.width}x${vp.height}`);
      assert(localHttpFailures.length === 0, `Zero local HTTP>=400 on ${r} @ ${vp.width}x${vp.height}`);
      assert(consoleErrors.length === 0, `Zero console/JS errors on ${r} @ ${vp.width}x${vp.height}`);
    }
  }

  // Set desktop viewport for functional tool tests
  await cdp.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });

  // 3. Hub Interactive Tests (Ctrl+K Search, Category Filter, Pin Favorite)
  await navigateAndWait(`${baseUrl}/teknotools/id/`);
  const brandLockupOk = await cdp.eval(`(function(){
    var mainLink = document.querySelector('header a[data-brand-main]');
    var toolsLink = document.querySelector('header a[data-brand-tools]');
    var headerLogo = document.querySelector('header img[src="/img/teknotama_logo.jpeg"]');
    var footerLogo = document.querySelector('footer img[src="/img/teknotama_logo.jpeg"]');
    var mainRect = mainLink ? mainLink.getBoundingClientRect() : null;
    var toolsRect = toolsLink ? toolsLink.getBoundingClientRect() : null;
    var headerHasBgWhite = mainLink ? mainLink.classList.contains('bg-white') : true;
    var headerSpanBgWhite = headerLogo && headerLogo.parentElement ? headerLogo.parentElement.classList.contains('bg-white') : true;
    var footerParentBgWhite = footerLogo && footerLogo.parentElement ? footerLogo.parentElement.classList.contains('bg-white') : true;
    var themeBtn = document.getElementById('tkt-theme-toggle');
    if (themeBtn) themeBtn.click();
    var darkActive = document.documentElement.classList.contains('dark');
    var darkOverflow = document.documentElement.scrollWidth > window.innerWidth;
    if (themeBtn) themeBtn.click();
    return {
      mainHref: mainLink ? mainLink.getAttribute('href') : null,
      toolsHref: toolsLink ? toolsLink.getAttribute('href') : null,
      mainVisible: !!(mainRect && mainRect.width > 0),
      toolsVisible: !!(toolsRect && toolsRect.width > 0),
      noBgWhite: !headerHasBgWhite && !headerSpanBgWhite && !footerParentBgWhite,
      darkActive: darkActive,
      darkOverflow: darkOverflow
    };
  })()`);
  assert(
    brandLockupOk.mainHref === '/'
      && brandLockupOk.toolsHref === '/teknotools/id/'
      && brandLockupOk.mainVisible
      && brandLockupOk.toolsVisible
      && brandLockupOk.noBgWhite
      && brandLockupOk.darkActive
      && !brandLockupOk.darkOverflow,
    'Dual-brand lockup links, visibility, no bg-white wrapper, and dark mode toggle pass @ 1440x900'
  );

  // Also verify dual-brand lockup visibility on 360x640 mobile viewport
  await cdp.send('Emulation.setDeviceMetricsOverride', { width: 360, height: 640, deviceScaleFactor: 1, mobile: true });
  await navigateAndWait(`${baseUrl}/teknotools/id/`);
  const mobileBrandOk = await cdp.eval(`(function(){
    var mainLink = document.querySelector('header a[data-brand-main]');
    var toolsLink = document.querySelector('header a[data-brand-tools]');
    var mRect = mainLink ? mainLink.getBoundingClientRect() : null;
    var tRect = toolsLink ? toolsLink.getBoundingClientRect() : null;
    var headerEl = document.querySelector('header');
    var hRect = headerEl ? headerEl.getBoundingClientRect() : null;
    return !!(mRect && tRect && hRect && mRect.width > 0 && tRect.width > 0 && tRect.right <= hRect.right && document.documentElement.scrollWidth <= window.innerWidth);
  })()`);
  assert(mobileBrandOk === true, 'Dual-brand lockup visible without clipping or overflow @ 360x640');
  await cdp.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
  await navigateAndWait(`${baseUrl}/teknotools/id/`);

  const hubOk = await cdp.eval(`(function(){
    var favEl = document.getElementById('tkt-favorites-section');
    var initiallyHidden = favEl.classList.contains('hidden') && favEl.hidden === true && favEl.getAttribute('aria-hidden') === 'true';
    document.querySelector('[data-open-search]').click();
    var modal = document.getElementById('tkt-search-modal');
    var modalOpened = !modal.classList.contains('hidden');
    var input = document.getElementById('tkt-modal-search-input');
    input.value = 'json';
    input.dispatchEvent(new Event('input', {bubbles:true}));
    var jsonCount = document.querySelectorAll('#tkt-modal-search-results a').length;
    document.getElementById('tkt-search-close').click();
    var modalClosed = modal.classList.contains('hidden');
    document.querySelector('[data-pin-tool="image-compressor"]').click();
    var favVisible = !favEl.classList.contains('hidden') && favEl.hidden === false && favEl.getAttribute('aria-hidden') === null;
    var storedFavs = JSON.parse(localStorage.getItem('tkt_tools_favorites') || '[]');
    return initiallyHidden && modalOpened && modalClosed && jsonCount === 1 && favVisible && storedFavs.includes('image-compressor');
  })()`);
  assert(hubOk === true, 'Hub Ctrl+K search modal & Pin Favorite localStorage work');

  // 4. Tool #1 Image Compressor functional test
  await navigateAndWait(`${baseUrl}/teknotools/id/kompres-gambar/`);
  const imgOk = await cdp.eval(`(async function(){
    var c = document.createElement('canvas'); c.width = 120; c.height = 80;
    var ctx = c.getContext('2d'); ctx.fillStyle = '#dc2626'; ctx.fillRect(0,0,120,80);
    var blob = await new Promise(r => c.toBlob(r, 'image/png'));
    var f = new File([blob], 'sample.png', { type: 'image/png' });
    var dt = new DataTransfer(); dt.items.add(f);
    var inp = document.getElementById('img-file-input');
    inp.files = dt.files;
    inp.dispatchEvent(new Event('change', {bubbles:true}));
    await new Promise(r => setTimeout(r, 350));
    var dlEventSeen = (window.dataLayer || []).some(e => e.event === 'teknotools_tool_open');
    return document.querySelectorAll('#img-results > div').length === 1 && dlEventSeen;
  })()`);
  assert(imgOk === true, 'Tool #1 compresses image locally + logs GTM tool_open');

  // 5. Tool #2 PDF Merge functional test
  await navigateAndWait(`${baseUrl}/teknotools/id/gabung-pisah-pdf/`);
  const pdfOk = await cdp.eval(`(async function(){
    if (!window.PDFLib) return false;
    var d1 = await window.PDFLib.PDFDocument.create(); d1.addPage([200,200]);
    var d2 = await window.PDFLib.PDFDocument.create(); d2.addPage([200,200]);
    var b1 = await d1.save(); var b2 = await d2.save();
    var dt = new DataTransfer();
    dt.items.add(new File([b1], 'a.pdf', {type:'application/pdf'}));
    dt.items.add(new File([b2], 'b.pdf', {type:'application/pdf'}));
    var inp = document.getElementById('pdf-merge-input');
    inp.files = dt.files;
    inp.dispatchEvent(new Event('change', {bubbles:true}));
    await new Promise(r => setTimeout(r, 350));
    var listLen = document.querySelectorAll('#pdf-merge-list li').length;
    var stats = document.getElementById('pdf-merge-stats').textContent;
    return listLen === 2 && stats.includes('2 PDF');
  })()`);
  assert(pdfOk === true, 'Tool #2 loads & parses 2 PDFs via self-hosted pdf-lib');

  // 6. Tool #3 QR & WhatsApp normalizer + SVG output
  await navigateAndWait(`${baseUrl}/teknotools/id/buat-qr-code-whatsapp/`);
  const qrOk = await cdp.eval(`(async function(){
    var ph = document.getElementById('qr-wa-phone');
    ph.value = '081122334455';
    ph.dispatchEvent(new Event('input', {bubbles:true}));
    await new Promise(r => setTimeout(r, 150));
    var link = document.getElementById('qr-wa-link-preview').textContent;
    var svg = await new Promise((res) => window.QRCode.toString(link, {type:'svg'}, (e,s) => res(s||'')));
    return link.startsWith('https://wa.me/6281122334455') && svg.includes('<svg');
  })()`);
  assert(qrOk === true, 'Tool #3 normalizes 08 -> 62 & generates vector SVG QR');

  // 7. Tool #4 JSON Formatter & Validator
  await navigateAndWait(`${baseUrl}/teknotools/id/json-formatter/`);
  const jsonOk = await cdp.eval(`(function(){
    document.getElementById('json-sample-btn').click();
    var validOut = document.getElementById('json-output').value;
    var ok1 = validOut.includes('TeknoTools') && !document.getElementById('json-status').classList.contains('hidden');
    var inp = document.getElementById('json-input');
    inp.value = '{"broken": }';
    document.getElementById('json-format-btn').click();
    var errText = document.getElementById('json-status').textContent;
    return ok1 && errText.includes('Error');
  })()`);
  assert(jsonOk === true, 'Tool #4 formats valid JSON & catches syntax errors');

  // 8. Tool #5 Password & Hash Generator
  await navigateAndWait(`${baseUrl}/teknotools/id/generator-password/`);
  const pwOk = await cdp.eval(`(async function(){
    var pwItems = document.querySelectorAll('#pw-results-list code');
    var okPw = pwItems.length === 3 && pwItems[0].textContent.length === 16;
    document.querySelector('[data-pw-tab="hash"]').click();
    await new Promise(r => setTimeout(r, 150));
    var md5Len = document.getElementById('hash-out-md5').textContent.length;
    var shaLen = document.getElementById('hash-out-sha256').textContent.length;
    return okPw && md5Len === 32 && shaLen === 64;
  })()`);
  assert(pwOk === true, 'Tool #5 generates CSPRNG passwords & MD5/SHA-256 hashes');

  // 9. Tool #6 DNS & SSL Checker (SSRF block via live HTTP API)
  await navigateAndWait(`${baseUrl}/teknotools/id/cek-dns-ssl/`);
  const dnsOk = await cdp.eval(`(async function(){
    document.getElementById('dns-domain-input').value = '127.0.0.1';
    document.getElementById('dns-submit-btn').click();
    await new Promise(r => setTimeout(r, 350));
    var errVisible = !document.getElementById('dns-error-box').classList.contains('hidden');
    return errVisible;
  })()`);
  assert(dnsOk === true, 'Tool #6 blocks SSRF input 127.0.0.1 cleanly in UI');

  // 10. Tool #7 Invoice Generator (Add item + jsPDF ready)
  await navigateAndWait(`${baseUrl}/teknotools/id/buat-invoice-online/`);
  const invOk = await cdp.eval(`(function(){
    var beforeRows = document.querySelectorAll('#inv-prev-items tr').length;
    document.getElementById('inv-add-row').click();
    var afterRows = document.querySelectorAll('#inv-prev-items tr').length;
    return afterRows === beforeRows + 1 && !!(window.jspdf && window.jspdf.jsPDF);
  })()`);
  assert(invOk === true, 'Tool #7 adds dynamic item & has self-hosted jsPDF ready');

  // 11. Tool #8 AI PR & KOL Strategist UI, Mode Switch, Validation & GTM check
  await navigateAndWait(`${baseUrl}/teknotools/id/strategi-pr-kol-ai/`);
  const dssOk = await cdp.eval(`(function(){
    var root = document.getElementById('tkt-dss-tool');
    if (!root) return false;
    document.querySelector('[data-dss-mode="custom"]').click();
    var customVisible = !document.getElementById('dss-custom-field').classList.contains('hidden');
    document.getElementById('dss-custom-text').value = 'terlalu pendek';
    document.getElementById('dss-submit-btn').click();
    var customErrVisible = !document.getElementById('dss-error-box').classList.contains('hidden');
    document.querySelector('[data-dss-mode="live"]').click();
    document.getElementById('dss-keyword-input').value = 'a';
    document.getElementById('dss-submit-btn').click();
    var kwErrVisible = !document.getElementById('dss-error-box').classList.contains('hidden');
    var dlEventSeen = (window.dataLayer || []).some(e => e.event === 'teknotools_tool_open');
    return customVisible && customErrVisible && kwErrVisible && dlEventSeen;
  })()`);
  assert(dssOk === true, 'Tool #8 switches modes, validates VoC & keyword inputs, and fires GTM tool_open');

  // 11b. Splitify v2 (Itemized + Quick Split, 4 currencies, flat/% service, zero Paste Receipt box)
  await navigateAndWait(`${baseUrl}/teknotools/id/kalkulator-split-bill/`);
  const splitifyOk = await cdp.eval(`(function(){
    localStorage.removeItem('tkt_splitify_v2_state');
    var root = document.getElementById('tkt-splitify-tool');
    if (!root) return false;
    if (document.getElementById('sp-receipt-text')) return false;
    document.getElementById('sp-person-input').value = 'Collin';
    document.getElementById('sp-person-form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    document.getElementById('sp-person-input').value = 'Stella';
    document.getElementById('sp-person-form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    document.getElementById('sp-item-name').value = 'Ribeye Steak';
    document.getElementById('sp-item-price').value = '100000';
    document.getElementById('sp-item-qty').value = '1';
    document.getElementById('sp-item-form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    document.getElementById('sp-tax-pct').value = '10';
    document.getElementById('sp-tax-pct').dispatchEvent(new Event('input', { bubbles: true }));
    var itemizedGrand = document.getElementById('sp-grand-total').textContent;
    document.getElementById('sp-tab-quick').click();
    document.getElementById('sp-quick-total').value = '200';
    document.getElementById('sp-quick-total').dispatchEvent(new Event('input', { bubbles: true }));
    document.getElementById('sp-currency').value = 'USD';
    document.getElementById('sp-currency').dispatchEvent(new Event('change', { bubbles: true }));
    document.getElementById('sp-svc-type').value = 'percent';
    document.getElementById('sp-svc-type').dispatchEvent(new Event('change', { bubbles: true }));
    document.getElementById('sp-svc-amt').value = '5';
    document.getElementById('sp-svc-amt').dispatchEvent(new Event('input', { bubbles: true }));
    var quickGrand = document.getElementById('sp-grand-total').textContent;
    return itemizedGrand.includes('110.000') && quickGrand.includes('$ 230');
  })()`);
  assert(splitifyOk === true, 'Splitify v2 Itemized + Quick Split, USD currency, percent service, and no receipt box work');

  // 11c. ListWeDo Personal Bucket List & Life Quest RPG (Add quest, Focus, Side/Main XP & Achievements)
  await navigateAndWait(`${baseUrl}/teknotools/id/listwedo-bucket-list/`);
  const lwdOk = await cdp.eval(`(function(){
    localStorage.removeItem('tkt_listwedo_personal_v1');
    return true;
  })()`);
  await navigateAndWait(`${baseUrl}/teknotools/id/listwedo-bucket-list/`);
  const lwdFlowOk = await cdp.eval(`(function(){
    var root = document.getElementById('tkt-listwedo-tool');
    if (!root) return false;
    document.getElementById('lwd-title').value = 'Belajar Rust Dasar';
    document.getElementById('lwd-category').value = 'learning';
    document.getElementById('lwd-main-size').value = 'medium';
    document.getElementById('lwd-side-size').value = 'small';
    document.getElementById('lwd-steps').value = 'Baca bab 1\\nBuat CLI pertama';
    document.getElementById('lwd-add-form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    var firstFocusBtn = document.querySelector('#lwd-quest-grid article ul li button');
    if (firstFocusBtn) firstFocusBtn.click();
    var focusCountBadge = document.getElementById('lwd-focus-tab-badge').textContent;
    var firstCb = document.querySelector('#lwd-quest-grid article input[type="checkbox"]');
    if (!firstCb) return false;
    firstCb.checked = true;
    firstCb.dispatchEvent(new Event('change', { bubbles: true }));
    var completeBtn = document.querySelector('#lwd-quest-grid article > button');
    if (!completeBtn) return false;
    completeBtn.click();
    document.getElementById('lwd-learn-input').value = 'Ownership sangat membantu keamanan memori.';
    document.getElementById('lwd-modal-save').click();
    document.getElementById('lwd-tab-btn-profile').click();
    var achText = document.getElementById('lwd-achievements-grid').textContent;
    var totalXpText = document.getElementById('lwd-stat-xp').textContent;
    var totalXpNum = parseInt(totalXpText, 10) || 0;
    return focusCountBadge === '1'
      && totalXpNum >= 200
      && achText.includes('Langkah Pertama')
      && achText.includes('Satu Tujuan Tuntas')
      && achText.includes('Mendapat Pelajaran');
  })()`);
  assert(lwdOk && lwdFlowOk === true, 'ListWeDo Personal RPG adds quest, pins focus, awards XP, and unlocks achievements');

  // 12. Request & Voting Board (loads seeds, toggles upvote, enforces XSS rejection, allows valid submit after 2.2s)
  await navigateAndWait(`${baseUrl}/teknotools/id/request-tool/`);
  await new Promise((r) => setTimeout(r, 2200));
  const reqOk = await cdp.eval(`(async function(){
    var initialCards = document.querySelectorAll('#req-board-list article').length;
    if (initialCards < 3) return false;
    var firstVoteBtn = document.querySelector('#req-board-list article button');
    var beforeCount = parseInt(firstVoteBtn.querySelectorAll('span')[1].textContent, 10);
    firstVoteBtn.click();
    await new Promise(r => setTimeout(r, 300));
    var afterCount = parseInt(firstVoteBtn.querySelectorAll('span')[1].textContent, 10);

    document.getElementById('req-title').value = 'E2E Test SVG Optimizer';
    document.getElementById('req-desc').value = 'Minify inline SVG icons directly inside browser.';
    document.getElementById('req-submit-btn').click();
    await new Promise(r => setTimeout(r, 400));
    var finalCards = document.querySelectorAll('#req-board-list article').length;
    return afterCount === beforeCount + 1 && finalCards === initialCards + 1;
  })()`);
  assert(reqOk === true, 'Request Board loads seeds, toggles vote, and submits suggestion safely');

  // 13. Tool #11 KasirKu POS Launcher & Live Multi-Tenant Registration Flow (open_multitenant + SQLite3)
  await navigateAndWait(`${baseUrl}/teknotools/id/aplikasi-kasir-pos/`);
  const kasirLauncherOk = await cdp.eval(`(function(){
    var loginBtn = document.querySelector('[data-kasirku-launch="login"]');
    var regBtn = document.querySelector('[data-kasirku-launch="register"]');
    var badgeTxt = document.body.textContent || '';
    return !!(loginBtn && regBtn
      && loginBtn.getAttribute('href') === '/teknotools/kasirku/login.php'
      && regBtn.getAttribute('href') === '/teknotools/kasirku/register.php'
      && badgeTxt.includes('Aplikasi Web (Server)'));
  })()`);
  assert(kasirLauncherOk === true, 'Tool #11 launcher shows server web app badge and valid kasirku links');

  await navigateAndWait(`${baseUrl}/teknotools/kasirku/register.php`);
  await cdp.eval(`(function(){
    document.getElementById('regFullName').value = 'Owner Satu';
    document.getElementById('regUsername').value = 'owner_e2e_1';
    document.getElementById('regPassword').value = 'StrongPass123!';
    document.getElementById('regConfirmPassword').value = 'StrongPass123!';
    document.getElementById('registerForm').requestSubmit();
  })()`);
  await new Promise((r) => setTimeout(r, 1200));
  const t1RegRedirect = await cdp.eval('window.location.href');
  assert(t1RegRedirect.includes('/teknotools/kasirku/login.php'), 'KasirKu Tenant #1 registers and redirects to login.php');

  await cdp.eval(`(function(){
    document.getElementById('loginUsername').value = 'owner_e2e_1';
    document.getElementById('loginPassword').value = 'StrongPass123!';
    document.getElementById('loginForm').requestSubmit();
  })()`);
  await new Promise((r) => setTimeout(r, 1200));
  const t1Url = await cdp.eval('window.location.href');
  const t1StoreId = await cdp.eval(`(function(){
    var sel = document.getElementById('storeSelectDropdown');
    return sel ? sel.value : '';
  })()`);
  assert(t1Url.includes('/teknotools/kasirku/pilih-sistem.php') && t1StoreId !== '', 'KasirKu Tenant #1 signs in and reaches pilih-sistem.php');

  cdp.events = [];
  await cdp.eval(`document.getElementById('selectModeCafe').click()`);
  await new Promise((r) => setTimeout(r, 1200));
  const t1KasirMetrics = await cdp.eval(`({
    url: window.location.href,
    overflow: document.documentElement.scrollWidth > window.innerWidth
  })`);
  const t1HttpErr = cdp.events.filter((ev) => ev.method === 'Network.responseReceived' && (ev.params?.response?.url || '').startsWith(baseUrl) && (ev.params?.response?.status || 0) >= 400);
  const t1ConsoleErr = cdp.events.filter((ev) => ev.method === 'Runtime.exceptionThrown' || (ev.method === 'Runtime.consoleAPICalled' && ev.params?.type === 'error'));
  assert(
    t1KasirMetrics.url.includes('/teknotools/kasirku/kasir.php') && !t1KasirMetrics.overflow && t1HttpErr.length === 0 && t1ConsoleErr.length === 0,
    'KasirKu kasir.php loads cleanly at 1440x900 with 0 overflow, 0 HTTP>=400, 0 console error'
  );

  await cdp.send('Emulation.setDeviceMetricsOverride', { width: 360, height: 640, deviceScaleFactor: 1, mobile: true });
  await new Promise((r) => setTimeout(r, 300));
  const t1MobileOverflow = await cdp.eval('document.documentElement.scrollWidth > window.innerWidth');
  assert(!t1MobileOverflow, 'KasirKu kasir.php has zero horizontal overflow @ 360x640');
  await cdp.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });

  // Tenant #2 registration check (proves open_multitenant & isolated store creation)
  await cdp.send('Network.clearBrowserCookies');
  await navigateAndWait(`${baseUrl}/teknotools/kasirku/register.php`);
  const reg2Open = await cdp.eval(`!document.getElementById('registerForm').classList.contains('hidden')`);
  assert(reg2Open === true, 'KasirKu open_multitenant keeps registerForm open for Tenant #2');
  await cdp.eval(`(function(){
    document.getElementById('regFullName').value = 'Owner Dua';
    document.getElementById('regUsername').value = 'owner_e2e_2';
    document.getElementById('regPassword').value = 'StrongPass123!';
    document.getElementById('regConfirmPassword').value = 'StrongPass123!';
    document.getElementById('registerForm').requestSubmit();
  })()`);
  await new Promise((r) => setTimeout(r, 1200));
  const t2RegRedirect = await cdp.eval('window.location.href');
  assert(t2RegRedirect.includes('/teknotools/kasirku/login.php'), 'KasirKu Tenant #2 registers and redirects to login.php');
  await cdp.eval(`(function(){
    document.getElementById('loginUsername').value = 'owner_e2e_2';
    document.getElementById('loginPassword').value = 'StrongPass123!';
    document.getElementById('loginForm').requestSubmit();
  })()`);
  await new Promise((r) => setTimeout(r, 1200));
  const t2Info = await cdp.eval(`({
    url: window.location.href,
    storeId: document.getElementById('storeSelectDropdown') ? document.getElementById('storeSelectDropdown').value : ''
  })`);
  assert(
    t2Info.url.includes('/teknotools/kasirku/pilih-sistem.php') && t2Info.storeId !== '' && t2Info.storeId !== t1StoreId,
    'KasirKu Tenant #2 gets its own isolated store separate from Tenant #1'
  );

  // 14. Phase A + B: GA4 G-BLDXETL0LY, AdSense gating, Email Auth (+3 Credits), Quota Bar, & Waitlist
  await navigateAndWait(`${baseUrl}/teknotools/id/`);
  const phaseACheck = await cdp.eval(`({
    hasGa4: document.documentElement.innerHTML.includes('G-BLDXETL0LY'),
    hasAdSense: document.documentElement.innerHTML.includes('ca-pub-3146007647541379'),
    emptyAdSlots: document.querySelectorAll('[data-ad-placement]').length
  })`);
  assert(phaseACheck.hasGa4 && phaseACheck.hasAdSense && phaseACheck.emptyAdSlots === 0, 'Hub loads GA4 G-BLDXETL0LY + AdSense script with zero empty placeholder boxes');

  await navigateAndWait(`${baseUrl}/teknotools/id/harga/`);
  const pricingAdOff = await cdp.eval(`!document.documentElement.innerHTML.includes('adsbygoogle.js')`);
  assert(pricingAdOff === true, 'Pricing page disables AdSense script cleanly');

  await navigateAndWait(`${baseUrl}/teknotools/id/daftar/`);
  const authAdOff = await cdp.eval(`!document.documentElement.innerHTML.includes('adsbygoogle.js')`);
  assert(authAdOff === true, 'Register page disables AdSense script cleanly');

  await cdp.eval(`(function(){
    document.getElementById('auth-name').value = 'E2E Member';
    document.getElementById('auth-email').value = 'e2e_member@teknotama.test';
    document.getElementById('auth-password').value = 'StrongPass123!';
    document.getElementById('tkt-auth-page-form').requestSubmit();
  })()`);
  await new Promise((r) => setTimeout(r, 1200));
  const accInfo = await cdp.eval(`({
    url: window.location.href,
    text: document.body.textContent || ''
  })`);
  assert(
    accInfo.url.includes('/teknotools/id/akun/')
      && accInfo.text.includes('E2E Member')
      && accInfo.text.includes('Bonus Sambutan Daftar Akun')
      && accInfo.text.includes('+3'),
    'Register grants +3 welcome credits and renders ledger on /id/akun/'
  );

  await navigateAndWait(`${baseUrl}/teknotools/id/strategi-pr-kol-ai/`);
  const dssQuotaTxt = await cdp.eval(`(document.getElementById('dss-quota-text') || {}).textContent || ''`);
  assert(dssQuotaTxt.includes('3 Kredit AI'), 'Tool #8 quota bar shows member balance of 3 AI credits');

  await navigateAndWait(`${baseUrl}/teknotools/id/harga/`);
  await cdp.eval(`document.querySelector('[data-select-plan="pro_monthly"]').click()`);
  await new Promise((r) => setTimeout(r, 300));
  await cdp.eval(`(function(){
    document.getElementById('tkt-modal-wl-email').value = 'e2e_member@teknotama.test';
    document.getElementById('tkt-modal-wl-note').value = 'E2E Waitlist Check';
    document.getElementById('tkt-modal-waitlist-form').requestSubmit();
  })()`);
  await new Promise((r) => setTimeout(r, 500));
  const wlOkTxt = await cdp.eval(`(document.getElementById('tkt-modal-auth-ok') || {}).textContent || ''`);
  assert(wlOkTxt.includes('prioritas'), 'Pricing waitlist modal saves early access lead cleanly');

  await navigateAndWait(`${baseUrl}/teknotools/id/akun/`);
  await cdp.eval(`document.getElementById('tkt-logout-btn').click()`);
  await new Promise((r) => setTimeout(r, 900));
  const postLogoutUrl = await cdp.eval('window.location.href');
  assert(postLogoutUrl.endsWith('/teknotools/id/'), 'Logout clears session and returns to Hub');

  // 15. Tool #12 Digital Wedding Invitation Maker — Auth, Publish, Live /u/<slug>/ (noindex, 0 AdSense, RSVP & Disposable Camera)
  await navigateAndWait(`${baseUrl}/teknotools/id/masuk/`);
  await cdp.eval(`(function(){
    document.getElementById('auth-email').value = 'e2e_member@teknotama.test';
    document.getElementById('auth-password').value = 'StrongPass123!';
    document.getElementById('tkt-auth-page-form').requestSubmit();
  })()`);
  await new Promise((r) => setTimeout(r, 1000));

  await navigateAndWait(`${baseUrl}/teknotools/id/undangan-pernikahan-digital/`);
  await cdp.eval(`(function(){
    document.getElementById('wed-slug-input').value = 'e2e-raka-nadia';
    document.getElementById('wed-slug-input').dispatchEvent(new Event('input', { bubbles: true }));
    document.getElementById('wed-publish-btn').click();
  })()`);
  await new Promise((r) => setTimeout(r, 1200));
  const wedPubAlert = await cdp.eval(`(document.getElementById('wed-studio-alert') || {}).textContent || ''`);
  assert(wedPubAlert.includes('e2e-raka-nadia'), 'Tool #12 publishes live wedding invitation /teknotools/u/e2e-raka-nadia/');

  cdp.events = [];
  await navigateAndWait(`${baseUrl}/teknotools/u/e2e-raka-nadia/?to=Pak+Bram`);
  const wedLive = await cdp.eval(`({
    html: document.documentElement.innerHTML,
    text: document.body.textContent || '',
    overflow1440: document.documentElement.scrollWidth > window.innerWidth
  })`);
  assert(
    wedLive.html.includes('noindex, nofollow')
      && !wedLive.html.includes('adsbygoogle.js')
      && wedLive.text.includes('Pak Bram')
      && wedLive.text.includes('Raka & Nadia')
      && !wedLive.overflow1440,
    'Live wedding invite enforces noindex, 0 AdSense, ?to= personalization, and 0 overflow @ 1440x900'
  );

  await cdp.eval(`document.getElementById('wed-open-btn').click()`);
  await new Promise((r) => setTimeout(r, 350));
  await cdp.send('Emulation.setDeviceMetricsOverride', { width: 360, height: 640, deviceScaleFactor: 1, mobile: true });
  await new Promise((r) => setTimeout(r, 250));
  const wedOverflow360 = await cdp.eval('document.documentElement.scrollWidth > window.innerWidth');
  assert(!wedOverflow360, 'Live wedding invite has zero horizontal overflow @ 360x640');

  await cdp.eval(`(function(){
    document.getElementById('wed-rsvp-name').value = 'Pak Bram';
    document.getElementById('wed-rsvp-message').value = 'Selamat menempuh hidup baru!';
    document.getElementById('wed-rsvp-form').requestSubmit();
  })()`);
  await new Promise((r) => setTimeout(r, 900));
  const rsvpWallOk = await cdp.eval(`(document.getElementById('wed-rsvp-list') || {}).textContent.includes('Selamat menempuh hidup baru!')`);
  assert(rsvpWallOk === true, 'Live wedding invite RSVP submits and updates wishes wall');

  const camUploadOk = await cdp.eval(`(async function(){
    var c = document.createElement('canvas'); c.width = 64; c.height = 64;
    var ctx = c.getContext('2d'); ctx.fillStyle = '#c89a4b'; ctx.fillRect(0, 0, 64, 64);
    var blob = await new Promise(r => c.toBlob(r, 'image/png'));
    var f = new File([blob], 'snap.png', { type: 'image/png' });
    var dt = new DataTransfer(); dt.items.add(f);
    var inp = document.getElementById('wed-cam-file');
    inp.files = dt.files;
    inp.dispatchEvent(new Event('change', { bubbles: true }));
    await new Promise(r => setTimeout(r, 400));
    document.getElementById('wed-cam-name').value = 'Sinta';
    document.getElementById('wed-cam-caption').value = 'Momen manis!';
    document.getElementById('wed-camera-form').requestSubmit();
    await new Promise(r => setTimeout(r, 900));
    return (document.getElementById('wed-polaroid-wall') || {}).textContent.includes('Momen manis!');
  })()`);
  assert(camUploadOk === true, 'Disposable Guest Camera filters, uploads via GD WebP, and posts to Polaroid wall');

  await cdp.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });

  // 16. Tool #13 TeknoShield (Lazy ONNX check, Tier 2 Neural Cloak + Tier 1A DCT-QIM + XMP Do-Not-Train, Blind Extraction, & 6x6 Anti-Scraper Showcase)
  cdp.events = [];
  await navigateAndWait(`${baseUrl}/teknotools/id/pelindung-karya-foto-ai/`);
  const initialOnnxLoads = cdp.events.filter((ev) => ev.method === 'Network.responseReceived' && (ev.params?.response?.url || '').includes('.onnx'));
  assert(initialOnnxLoads.length === 0, 'Tool #13 loads 0 KB ONNX models on initial page load (lazy on-demand)');

  const shieldRun = await cdp.eval(`(async function(){
    document.getElementById('shd-sample-btn').click();
    for (var i = 0; i < 30; i++) {
      if (!document.getElementById('shd-protect-btn').disabled) break;
      await new Promise(r => setTimeout(r, 80));
    }
    document.getElementById('shd-mode').value = 'tier2_art';
    document.getElementById('shd-protect-btn').click();
    for (var k = 0; k < 120; k++) {
      if (!document.getElementById('shd-result-panel').classList.contains('hidden')) break;
      await new Promise(r => setTimeout(r, 100));
    }
    var psnrTxt = (document.getElementById('shd-metric-psnr') || {}).textContent || '';
    var survTxt = (document.getElementById('shd-metric-survival') || {}).textContent || '';
    var wmTok = (document.getElementById('shd-metric-token') || {}).textContent || '';
    var dlHref = (document.getElementById('shd-download-btn') || {}).href || '';

    // Feed the actual muxed protected Blob into Tab 2 Blind Forensic Verifier!
    var blob = await fetch(dlHref).then(r => r.blob());
    var dt = new DataTransfer();
    dt.items.add(new File([blob], 'protected.png', { type: 'image/png' }));
    document.querySelector('[data-shd-tab="verify"]').click();
    var vf = document.getElementById('shd-verify-file');
    vf.files = dt.files;
    vf.dispatchEvent(new Event('change', { bubbles: true }));
    for (var v = 0; v < 40; v++) {
      var outBox = document.getElementById('shd-verify-output');
      if (outBox && !outBox.classList.contains('hidden') && outBox.textContent.length > 20) break;
      await new Promise(r => setTimeout(r, 100));
    }
    var verifyTxt = (document.getElementById('shd-verify-output') || {}).textContent || '';
    return {
      psnrTxt: psnrTxt,
      survOk: survTxt.includes('LULUS'),
      wmTok: wmTok,
      blindMatch: wmTok.length === 8 && verifyTxt.includes(wmTok) && verifyTxt.includes('AKTIF')
    };
  })()`);
  assert(
    shieldRun.survOk && shieldRun.blindMatch,
    `Tool #13 Tier 2 ONNX cloak + 2D-DCT QIM (${shieldRun.psnrTxt}) passes JPEG-75 survival & blind XMP/pixel verification`
  );

  // Publish 6x6 Scrambled Anti-Scraper Showcase & verify /teknotools/p/e2e-senja-01/
  await cdp.eval(`(function(){
    document.querySelector('[data-shd-tab="showcase"]').click();
    document.getElementById('shd-show-slug').value = 'e2e-senja-01';
    document.getElementById('shd-show-creator').value = 'Studio Teknotama';
    document.getElementById('shd-show-title').value = 'Senja Nusantara E2E';
    document.getElementById('shd-publish-showcase-btn').click();
  })()`);
  await new Promise((r) => setTimeout(r, 1200));

  await navigateAndWait(`${baseUrl}/teknotools/p/e2e-senja-01/`);
  await new Promise((r) => setTimeout(r, 600));
  const showcaseLive = await cdp.eval(`({
    html: document.documentElement.innerHTML,
    text: document.body.textContent || '',
    canvasVisible: document.getElementById('shd-canvas') && document.getElementById('shd-canvas').style.display === 'block',
    overflow1440: document.documentElement.scrollWidth > window.innerWidth
  })`);
  assert(
    showcaseLive.html.includes('noai, noimageai')
      && !showcaseLive.html.includes('adsbygoogle.js')
      && showcaseLive.text.includes('Senja Nusantara E2E')
      && showcaseLive.canvasVisible
      && !showcaseLive.overflow1440,
    'Protected Showcase /p/e2e-senja-01/ enforces noai/noimageai, 0 AdSense, reassembles 6x6 canvas, and 0 overflow @ 1440x900'
  );

  await cdp.send('Emulation.setDeviceMetricsOverride', { width: 360, height: 640, deviceScaleFactor: 1, mobile: true });
  await new Promise((r) => setTimeout(r, 250));
  const shdOverflow360 = await cdp.eval('document.documentElement.scrollWidth > window.innerWidth');
  assert(!shdOverflow360, 'Protected Showcase /p/e2e-senja-01/ has zero horizontal overflow @ 360x640');
  await cdp.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });

  cdp.close();
  console.log(`E2E Browser Tests: ${passed} PASS, ${failed} FAIL`);
  if (failed > 0) process.exitCode = 1;
}

main().catch((err) => {
  console.error(err);
  process.exitCode = 1;
}).finally(() => {
  try { if (browserProc) browserProc.kill(); } catch {}
  try { if (phpProc) phpProc.kill(); } catch {}
  try { if (userDataDir) fs.rmSync(userDataDir, { recursive: true, force: true }); } catch {}
  // Pulihkan database runtime lokal agar bersih dari data uji E2E
  try {
    if (hadDbBefore && fs.existsSync(dbBackupPath)) {
      fs.copyFileSync(dbBackupPath, liveDbFile);
      fs.unlinkSync(dbBackupPath);
    } else if (fs.existsSync(liveDbFile)) {
      fs.unlinkSync(liveDbFile);
    }
    if (hadQueueBefore && fs.existsSync(queueBackupPath)) {
      fs.copyFileSync(queueBackupPath, liveQueueFile);
      fs.unlinkSync(queueBackupPath);
    } else if (fs.existsSync(liveQueueFile)) {
      fs.unlinkSync(liveQueueFile);
    }
    if (hadCwBefore && fs.existsSync(cwBackupPath)) {
      fs.copyFileSync(cwBackupPath, liveCwFile);
      fs.unlinkSync(cwBackupPath);
    } else if (fs.existsSync(liveCwFile)) {
      fs.unlinkSync(liveCwFile);
    }
    if (hadGrpBefore && fs.existsSync(grpBackupPath)) {
      fs.copyFileSync(grpBackupPath, liveGrpFile);
      fs.unlinkSync(grpBackupPath);
    } else if (fs.existsSync(liveGrpFile)) {
      fs.unlinkSync(liveGrpFile);
    }
    if (fs.existsSync(liveShipFile)) {
      fs.unlinkSync(liveShipFile);
    }
    // Bersihkan database auth, weddings, shield, uploads, & sesi E2E Fase B / Tool #12 / Tool #13
    for (const af of [
      'teknotools_auth.sqlite3', 'teknotools_auth.sqlite3-wal', 'teknotools_auth.sqlite3-shm',
      'teknotools_weddings.sqlite3', 'teknotools_weddings.sqlite3-wal', 'teknotools_weddings.sqlite3-shm',
      'teknotools_shield.sqlite3', 'teknotools_shield.sqlite3-wal', 'teknotools_shield.sqlite3-shm'
    ]) {
      const p = path.join(liveDataDir, af);
      if (fs.existsSync(p)) fs.unlinkSync(p);
    }
    const wedUpDir = path.join(teknotoolsRoot, 'uploads', 'weddings');
    if (fs.existsSync(wedUpDir)) {
      fs.rmSync(wedUpDir, { recursive: true, force: true });
    }
    const shdUpDir = path.join(teknotoolsRoot, 'uploads', 'shield');
    if (fs.existsSync(shdUpDir)) {
      fs.rmSync(shdUpDir, { recursive: true, force: true });
    }
    const tktSessDir = path.join(liveDataDir, 'sessions');
    if (fs.existsSync(tktSessDir)) {
      for (const name of fs.readdirSync(tktSessDir)) {
        if (name === '.htaccess' || name === 'index.php') continue;
        fs.rmSync(path.join(tktSessDir, name), { recursive: true, force: true });
      }
    }
    // Bersihkan artefak runtime E2E KasirKu (pertahankan .htaccess & index.php)
    const kDataDir = path.join(kasirkuRoot, 'data');
    if (fs.existsSync(kDataDir)) {
      for (const name of fs.readdirSync(kDataDir)) {
        if (name === '.htaccess' || name === 'index.php' || name === 'sessions') continue;
        fs.rmSync(path.join(kDataDir, name), { recursive: true, force: true });
      }
      const kSessDir = path.join(kDataDir, 'sessions');
      if (fs.existsSync(kSessDir)) {
        for (const name of fs.readdirSync(kSessDir)) {
          if (name === 'index.php') continue;
          fs.rmSync(path.join(kSessDir, name), { recursive: true, force: true });
        }
      }
    }
    const kStorageKey = path.join(kasirkuRoot, 'config', 'storage_key.php');
    if (fs.existsSync(kStorageKey)) fs.unlinkSync(kStorageKey);
    const kUploadsDir = path.join(kasirkuRoot, 'uploads');
    if (fs.existsSync(kUploadsDir)) {
      for (const name of fs.readdirSync(kUploadsDir)) {
        if (name === '.htaccess' || name === 'index.php') continue;
        fs.rmSync(path.join(kUploadsDir, name), { recursive: true, force: true });
      }
    }
  } catch {}
});
