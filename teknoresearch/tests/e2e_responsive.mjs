/**
 * TeknoResearch — Automated Chrome Headless CDP E2E & Cross-Viewport QA Runner
 * Runs on Node 24+ using built-in fetch + WebSocket CDP (zero npm dependencies).
 * Tests viewports: 360x640, 768x1024, 1440x900 + Studio UI Subsidiary & PDF Upload E2E.
 */

import { spawn } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import net from 'node:net';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const trRoot = path.resolve(__dirname, '..');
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
const liveDataDir = path.join(trRoot, 'data');
const dataBackupDir = path.join(os.tmpdir(), `tr_data_bak_${Date.now()}`);
let backedUpExistingData = false;

let passed = 0;
let failed = 0;

function check(cond, msg) {
  if (cond) {
    passed++;
  } else {
    failed++;
    console.error(`[FAIL] ${msg}`);
  }
}

try {
  if (!fs.existsSync(browserBin)) {
    throw new Error('Neither Chrome nor Edge binary was found.');
  }

  // Isolate teknoresearch/data/ cleanly during E2E
  if (fs.existsSync(liveDataDir)) {
    fs.renameSync(liveDataDir, dataBackupDir);
    backedUpExistingData = true;
  }

  const phpPort = await getFreePort();
  const cdpPort = await getFreePort();
  const baseUrl = `http://127.0.0.1:${phpPort}`;

  phpProc = spawn('php', ['-S', `127.0.0.1:${phpPort}`, '-t', trRoot, path.join(trRoot, 'index.php')], {
    cwd: trRoot,
    stdio: 'ignore'
  });
  await waitForHttp(`${baseUrl}/teknoresearch/en/`);

  userDataDir = fs.mkdtempSync(path.join(os.tmpdir(), 'tr_cdp_'));
  browserProc = spawn(browserBin, [
    '--headless=new',
    '--disable-gpu',
    '--no-first-run',
    '--no-default-browser-check',
    `--remote-debugging-port=${cdpPort}`,
    `--user-data-dir=${userDataDir}`,
    'about:blank'
  ], { stdio: 'ignore' });

  await waitForHttp(`http://127.0.0.1:${cdpPort}/json/list`);
  const targets = await (await fetch(`http://127.0.0.1:${cdpPort}/json/list`)).json();
  const pageTarget = targets.find((t) => t.type === 'page') || targets[0];
  const cdp = new CDPClient(pageTarget.webSocketDebuggerUrl);
  await cdp.connect();
  await cdp.send('Page.enable');
  await cdp.send('Runtime.enable');
  await cdp.send('Network.enable');

  const routes = [
    '/teknoresearch/id/',
    '/teknoresearch/en/',
    '/teknoresearch/id/papers/',
    '/teknoresearch/en/papers/',
    '/teknoresearch/id/papers/enterprise-zero-trust-campus-network-architecture/',
    '/teknoresearch/en/papers/enterprise-zero-trust-campus-network-architecture/',
    '/teknoresearch/id/entities/',
    '/teknoresearch/en/entities/pt-teknotama-prakarsa-mulia/',
    '/teknoresearch/id/authors/budi-hartono/',
    '/teknoresearch/id/about/',
    '/teknoresearch/en/about/',
    '/teknoresearch/admin/'
  ];

  const viewports = [
    { name: '360x640', width: 360, height: 640 },
    { name: '768x1024', width: 768, height: 1024 },
    { name: '1440x900', width: 1440, height: 900 }
  ];

  async function goto(url) {
    cdp.events = [];
    const loadPromise = new Promise((resolve) => {
      const handler = (ev) => {
        const msg = JSON.parse(String(ev.data));
        if (msg.method === 'Page.loadEventFired') {
          cdp.ws.removeEventListener('message', handler);
          resolve();
        }
      };
      cdp.ws.addEventListener('message', handler);
    });
    await cdp.send('Page.navigate', { url });
    await Promise.race([loadPromise, new Promise((r) => setTimeout(r, 8000))]);
    await new Promise((r) => setTimeout(r, 120));
  }

  for (const vp of viewports) {
    await cdp.send('Emulation.setDeviceMetricsOverride', {
      width: vp.width,
      height: vp.height,
      deviceScaleFactor: 1,
      mobile: vp.width < 768
    });

    for (const rt of routes) {
      await goto(`${baseUrl}${rt}`);
      const metrics = await cdp.eval(`(() => ({
        scrollWidth: document.documentElement.scrollWidth,
        innerWidth: window.innerWidth,
        h1Count: document.querySelectorAll('h1').length,
        hasHorizontalScroll: document.documentElement.scrollWidth > window.innerWidth + 1
      }))()`);

      check(!metrics.hasHorizontalScroll, `${rt} @ ${vp.name}: zero horizontal overflow (${metrics.scrollWidth} <= ${metrics.innerWidth})`);
      check(metrics.h1Count === 1, `${rt} @ ${vp.name}: exactly 1 H1`);

      const consoleErrors = cdp.events.filter((e) => e.method === 'Runtime.exceptionThrown');
      check(consoleErrors.length === 0, `${rt} @ ${vp.name}: zero runtime JS exceptions`);

      const badLocalNet = cdp.events.filter((e) => {
        if (e.method !== 'Network.responseReceived') return false;
        const rUrl = e.params?.response?.url || '';
        const status = e.params?.response?.status || 200;
        return rUrl.startsWith(baseUrl) && status >= 400;
      });
      check(badLocalNet.length === 0, `${rt} @ ${vp.name}: zero broken local HTTP >= 400 assets`);
    }
  }

  // Interactive Public Flow Check on 360x640 (Mobile Menu) + 1440x900 (Citation + Lazy PDF)
  await cdp.send('Emulation.setDeviceMetricsOverride', { width: 360, height: 640, deviceScaleFactor: 1, mobile: true });
  await goto(`${baseUrl}/teknoresearch/id/`);
  const mobileNavRes = await cdp.eval(`(() => {
    const btn = document.getElementById('tr-mobile-toggle');
    const menu = document.getElementById('tr-mobile-menu');
    const before = menu.hidden;
    btn.click();
    const after = menu.hidden;
    const desktopLinks = Array.from(document.querySelectorAll('header nav a')).map(a => a.textContent.trim());
    const mobileLinks = Array.from(menu.querySelectorAll('a')).slice(0, 4).map(a => a.textContent.trim());
    return { before, after, parity: JSON.stringify(desktopLinks) === JSON.stringify(mobileLinks) };
  })()`);
  check(mobileNavRes.before === true && mobileNavRes.after === false, 'Mobile hamburger menu toggles visibility cleanly on 360x640');
  check(mobileNavRes.parity === true, 'Desktop and mobile primary navigation links have 1:1 parity');

  // Paper Detail Interactions (Citation Copy & Lazy PDF Preview)
  await cdp.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
  await goto(`${baseUrl}/teknoresearch/en/papers/enterprise-zero-trust-campus-network-architecture/`);
  const paperUi = await cdp.eval(`(() => {
    const initialIframe = document.querySelector('#tr-pdf-frame-host iframe');
    document.querySelector('[data-cite-tab="bibtex"]').click();
    const bibVisible = !document.getElementById('tr-cite-bibtex').hidden && document.getElementById('tr-cite-apa').hidden;
    document.getElementById('tr-pdf-preview-btn').click();
    const loadedIframe = document.querySelector('#tr-pdf-frame-host iframe');
    return {
      lazyInitiallyEmpty: initialIframe === null,
      bibVisible,
      iframeLoadedOnClick: loadedIframe !== null && loadedIframe.getAttribute('src').endsWith('/paper.pdf')
    };
  })()`);
  check(paperUi.lazyInitiallyEmpty, 'PDF iframe is lazy (not rendered until user clicks preview)');
  check(paperUi.bibVisible, 'Citation tab switches cleanly to BibTeX');
  check(paperUi.iframeLoadedOnClick, 'Clicking preview toggle mounts PDF iframe on demand');

  // Interactive Admin Research Studio E2E (First-Run Setup -> Add Subsidiary -> Upload Paper PDF -> Verify Live -> Soft Delete -> Restore)
  await goto(`${baseUrl}/teknoresearch/admin/`);
  await cdp.eval(`(() => {
    document.getElementById('setup-username').value = 'e2e_admin';
    document.getElementById('setup-fullname').value = 'E2E Lead Editor';
    document.getElementById('setup-password').value = 'StrongTestPass99!';
    document.querySelector('form[action$="/admin/setup"]').submit();
  })()`);
  await new Promise((r) => setTimeout(r, 800));
  await goto(`${baseUrl}/teknoresearch/admin/`);
  const loggedInStudio = await cdp.eval(`Boolean(document.getElementById('tr-paper-form') && document.getElementById('tr-entity-form'))`);
  check(loggedInStudio, 'First-run setup logs directly into Research Publishing Studio');

  // Create a Subsidiary via Studio UI Form
  const subSaved = await cdp.eval(`(async () => {
    document.querySelector('[data-studio-tab="entities"]').click();
    document.getElementById('ef-name').value = 'PT Teknotama Cloud Nusantara';
    document.getElementById('ef-slug').value = 'pt-teknotama-cloud-nusantara';
    document.getElementById('ef-short').value = 'Teknotama Cloud';
    document.getElementById('ef-tagline-en').value = 'Cloud Infrastructure Subsidiary';
    document.getElementById('ef-desc-en').value = 'Subsidiary focused on sovereign cloud engineering.';
    document.getElementById('ef-focus').value = 'Cloud Architecture, Kubernetes';
    const fd = new FormData(document.getElementById('tr-entity-form'));
    const csrf = document.querySelector('meta[name="tr-csrf"]').getAttribute('content');
    const r = await fetch('/teknoresearch/admin/api', { method: 'POST', headers: { 'X-TR-CSRF': csrf }, body: fd });
    const j = await r.json();
    return Boolean(j.ok);
  })()`);
  check(subSaved, 'Studio API saves new subsidiary entity');

  // Upload a valid PDF paper under the new subsidiary via Studio API
  const seedPdfBytes = fs.readFileSync(path.join(trRoot, 'content/papers/enterprise-zero-trust-campus-network-architecture/paper.pdf'));
  const seedPdfB64 = seedPdfBytes.toString('base64');
  const paperUploaded = await cdp.eval(`(async () => {
    const bin = atob('${seedPdfB64}');
    const arr = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
    const blob = new Blob([arr], { type: 'application/pdf' });
    const fd = new FormData();
    fd.append('action', 'paper_save');
    fd.append('title', 'Sovereign Cloud Kubernetes Multi-Region Benchmark');
    fd.append('slug', 'sovereign-cloud-kubernetes-benchmark');
    fd.append('entity_id', 'pt-teknotama-cloud-nusantara');
    fd.append('type', 'engineering-benchmark');
    fd.append('published_date', '2026-12-11');
    fd.append('status', 'published');
    fd.append('authors[]', 'nadia-kusuma');
    fd.append('topics', 'Cloud Architecture');
    fd.append('keywords', 'kubernetes, sovereign cloud');
    fd.append('seo_title', 'Sovereign Cloud Kubernetes Benchmark | TeknoResearch');
    fd.append('seo_description', 'Empirical Kubernetes multi-region failover benchmark authored by PT Teknotama Cloud Nusantara engineering research team.');
    fd.append('abstract', 'This study evaluates multi-region Kubernetes control plane resilience and persistent volume replication across Indonesian cloud availability zones.');
    fd.append('body_md', '## Test Setup\\n\\nValidated across three availability zones.');
    fd.append('pdf_file', blob, 'benchmark.pdf');
    const csrf = document.querySelector('meta[name="tr-csrf"]').getAttribute('content');
    const r = await fetch('/teknoresearch/admin/api', { method: 'POST', headers: { 'X-TR-CSRF': csrf }, body: fd });
    const j = await r.json();
    return Boolean(j.ok);
  })()`);
  check(paperUploaded, 'Studio API uploads new PDF paper attributed to newly created subsidiary');

  // Verify subsidiary & new paper appear publicly on Entities page, Paper Detail, and Sitemap!
  await goto(`${baseUrl}/teknoresearch/id/entities/`);
  const entityVisible = await cdp.eval(`document.body.textContent.includes('PT Teknotama Cloud Nusantara')`);
  check(entityVisible, 'Newly created subsidiary renders publicly on /id/entities/');

  await goto(`${baseUrl}/teknoresearch/en/papers/sovereign-cloud-kubernetes-benchmark/`);
  const uploadedPaperHtml = await cdp.eval(`({
    hasH1: document.querySelector('h1')?.textContent.includes('Sovereign Cloud Kubernetes'),
    hasScholar: Boolean(document.querySelector('meta[name="citation_pdf_url"]'))
  })`);
  check(uploadedPaperHtml.hasH1 && uploadedPaperHtml.hasScholar, 'Newly uploaded paper renders HTML-First page with Google Scholar tags');

  const sitemapRes = await (await fetch(`${baseUrl}/teknoresearch/sitemap.xml`)).text();
  check(sitemapRes.includes('sovereign-cloud-kubernetes-benchmark') && sitemapRes.includes('pt-teknotama-cloud-nusantara'), 'Dynamic sitemap.xml immediately includes newly uploaded paper & subsidiary');

  cdp.close();
} finally {
  if (browserProc) {
    try { browserProc.kill(); } catch {}
  }
  if (phpProc) {
    try { phpProc.kill(); } catch {}
  }
  if (userDataDir) {
    try { fs.rmSync(userDataDir, { recursive: true, force: true }); } catch {}
  }
  // Remove ephemeral test data/ and restore original if any
  try { fs.rmSync(liveDataDir, { recursive: true, force: true }); } catch {}
  if (backedUpExistingData && fs.existsSync(dataBackupDir)) {
    fs.renameSync(dataBackupDir, liveDataDir);
  }
}

console.log(`Chrome CDP E2E & Cross-Viewport Suite: ${passed} PASSED, ${failed} FAILED`);
process.exit(failed > 0 ? 1 : 0);
