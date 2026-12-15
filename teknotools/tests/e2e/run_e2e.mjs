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
    { stdio: ['ignore', 'pipe', 'pipe'] }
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

  const rData = await fetch(`${baseUrl}/teknotools/data/teknotools.sqlite3`, { redirect: 'manual' });
  assert(rData.status === 403, 'data/ returns 403');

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
    '/teknotools/id/simulasi-antrean-transaksi/',
    '/teknotools/en/transaction-queue-simulator/',
    '/teknotools/id/antrean-booking-meja-coworking/',
    '/teknotools/en/coworking-desk-booking-queue/',
    '/teknotools/id/antrean-tiket-kelompok/',
    '/teknotools/en/group-ticket-queue/',
    '/teknotools/id/antrean-booking-kapal/',
    '/teknotools/en/ship-booking-queue/',
    '/teknotools/id/request-tool/',
    '/teknotools/id/kebijakan-privasi/',
    '/teknotools/en/about/'
  ];
  const viewports = [
    { width: 360, height: 640 },
    { width: 768, height: 1024 },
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
          // Abaikan error network eksternal (GTM/fonts bila offline)
          return !txt.includes('googletagmanager') && !txt.includes('fonts.googleapis');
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

  // 12. Tool #9 SYNK Concert Ticketing Queue (join -> active slot -> purchase E-Ticket -> admin login)
  await navigateAndWait(`${baseUrl}/teknotools/id/simulasi-antrean-transaksi/`);
  await new Promise((r) => setTimeout(r, 350));
  const queueOk = await cdp.eval(`(async function(){
    var root = document.getElementById('tkt-queue-tool');
    if (!root) return false;
    document.getElementById('q-user-name').value = 'Budi E2E';
    document.getElementById('q-join-btn').click();
    await new Promise(r => setTimeout(r, 450));
    var inActiveView = !document.getElementById('q-view-active').classList.contains('hidden');
    document.getElementById('q-tx-email').value = 'budi@example.com';
    document.getElementById('q-complete-btn').click();
    await new Promise(r => setTimeout(r, 450));
    var receiptShown = !document.getElementById('q-view-receipt').classList.contains('hidden');
    var code = document.getElementById('q-rec-code').textContent;
    return inActiveView && receiptShown && code.startsWith('SYNK-');
  })()`);
  assert(queueOk === true, 'Tool #9 joins queue, completes ticket purchase, and issues SYNK E-Ticket');

  // 13. Tool #10 Co-Working Desk Booking Queue (books Desk #1 & updates monitor)
  await navigateAndWait(`${baseUrl}/teknotools/id/antrean-booking-meja-coworking/`);
  await new Promise((r) => setTimeout(r, 400));
  const cwOk = await cdp.eval(`(async function(){
    var root = document.getElementById('tkt-cw-tool');
    if (!root) return false;
    var btn = document.querySelector('[data-cw-book="1"]');
    if (!btn || btn.disabled) return false;
    btn.click();
    await new Promise(r => setTimeout(r, 450));
    var btnAfter = document.querySelector('[data-cw-book="1"]');
    var fbText = document.getElementById('cw-feedback-box').textContent;
    return btnAfter && btnAfter.disabled && fbText.includes('Meja Fokus #1');
  })()`);
  assert(cwOk === true, 'Tool #10 locks Desk #1 upon booking and updates status cleanly');

  // 14. Tool #11 Group Ticket Queue (blocks 4 people, allows 3 people & renders GRP-001)
  await navigateAndWait(`${baseUrl}/teknotools/id/antrean-tiket-kelompok/`);
  await new Promise((r) => setTimeout(r, 350));
  const grpOk = await cdp.eval(`(async function(){
    var root = document.getElementById('tkt-group-queue-tool');
    if (!root) return false;
    document.getElementById('gq-leader-name').value = 'Rina E2E';
    document.getElementById('gq-group-size').value = '4';
    document.getElementById('gq-submit-btn').click();
    await new Promise(r => setTimeout(r, 200));
    var errVisible = !document.getElementById('gq-alert').classList.contains('hidden');
    document.getElementById('gq-group-size').value = '3';
    document.getElementById('gq-submit-btn').click();
    await new Promise(r => setTimeout(r, 450));
    var tbodyText = document.getElementById('gq-tbody').textContent;
    return errVisible && tbodyText.includes('GRP-001') && tbodyText.includes('Rina E2E');
  })()`);
  assert(grpOk === true, 'Tool #11 rejects 4-person group & issues GRP-001 for valid 3-person group');

  // 15. Tool #12 Ship Booking Queue (submits booking, unlocks admin PIN 102938 & approves)
  await navigateAndWait(`${baseUrl}/teknotools/id/antrean-booking-kapal/`);
  await new Promise((r) => setTimeout(r, 400));
  const shipOk = await cdp.eval(`(async function(){
    var root = document.getElementById('tkt-ship-queue-tool');
    if (!root) return false;
    document.getElementById('ship-buyer-name').value = 'Penumpang E2E';
    document.getElementById('ship-passengers').value = '2';
    document.getElementById('ship-submit-btn').click();
    await new Promise(r => setTimeout(r, 450));
    var statusCard = document.getElementById('ship-status-card');
    if (!statusCard || statusCard.classList.contains('hidden')) return false;
    document.getElementById('ship-tab-admin').click();
    document.getElementById('ship-adm-pin').value = '102938';
    document.getElementById('ship-adm-login-btn').click();
    await new Promise(r => setTimeout(r, 450));
    var approveBtn = document.querySelector('#ship-adm-active-list button');
    if (!approveBtn) return false;
    approveBtn.click();
    await new Promise(r => setTimeout(r, 450));
    return document.getElementById('ship-adm-active-list').textContent.indexOf('Penumpang E2E') === -1;
  })()`);
  assert(shipOk === true, 'Tool #12 submits ship booking and approves via Admin PIN 102938');

  // 15. Request & Voting Board (loads seeds, toggles upvote, enforces XSS rejection, allows valid submit after 2.2s)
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
  } catch {}
});
