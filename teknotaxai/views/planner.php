<?php
/**
 * TeknoTaxAI — 3-Panel Legal Tax Planner Workspace (/planner/ & /en/planner/)
 *
 * Panel 1: Guided Financial Intake
 * Panel 2: Deterministic Scenario Dashboard + Print PDF + Copy Brief + Two-Mode HITL CTA
 * Panel 3: Grounded AI Tax Chat (PII Masked + Citation Whitelist + Honest Deterministic Reference Fallback)
 *
 * @var array<string, mixed> $viewData
 */

declare(strict_types=1);

$lang = (string) ($viewData['lang'] ?? 'id');
$appConfig = $viewData['app_config'] ?? ttx_app_config();
$bundleVer = (string) ($appConfig['bundle_version'] ?? 'v2026.12');
$aiConfigured = (bool) ($viewData['ai_configured'] ?? false);
$turnstileSiteKey = (string) ($viewData['turnstile_site_key'] ?? '');
$hitlCfg = $appConfig['hitl'] ?? [];
$consultantWa = preg_replace('/[^0-9]/', '', (string) ($hitlCfg['consultant_whatsapp'] ?? '')) ?: '';
$consultantEmail = trim((string) ($hitlCfg['consultant_email'] ?? ''));
$hitlWebhookEnabled = (bool) ($viewData['hitl_webhook_enabled'] ?? false);
$chatQuota = isset($viewData['chat_quota']) && is_array($viewData['chat_quota']) ? $viewData['chat_quota'] : [];
$dailyCap = max(1, (int) ($chatQuota['ip_daily_cap'] ?? ($appConfig['rate_limits']['ai_per_day_per_ip'] ?? 5)));
$dailyRemaining = max(0, min($dailyCap, (int) ($chatQuota['ip_daily_remaining'] ?? $dailyCap)));
$quotaExhausted = (bool) ($chatQuota['exhausted'] ?? ($dailyRemaining <= 0));
$ptkpOpts = ['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'];
$printTitle = ttx_t('planner_h1', $lang);
?>

<section class="no-print bg-white border-b border-slate-200 py-7 sm:py-9">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <nav class="text-xs font-medium text-slate-500 mb-2.5" aria-label="Breadcrumb">
      <a href="<?= ttx_e(ttx_route_url('home', $lang)) ?>" class="hover:text-slate-900">TeknoTaxAI</a>
      <span class="mx-1.5">/</span>
      <span class="text-slate-900"><?= ttx_e(ttx_t('nav_planner', $lang)) ?></span>
    </nav>
    <div class="flex flex-wrap items-center gap-2 mb-2.5">
      <span class="ttx-badge-verified"><?= ttx_e(ttx_t('badge_bundle', $lang, ['version' => $bundleVer])) ?></span>
      <span class="ttx-badge-neutral"><?= ttx_e(ttx_t('badge_zero_pii', $lang)) ?></span>
      <?php if ($aiConfigured): ?>
      <span class="ttx-badge-verified"><?= $lang === 'en' ? 'Grounded AI Mode Ready' : 'Mode AI Bersitasi Aktif' ?></span>
      <?php else: ?>
      <span class="ttx-badge-warn"><?= $lang === 'en' ? 'Deterministic Reference Mode (No LLM Key)' : 'Mode Referensi Deterministik (Tanpa LLM Key)' ?></span>
      <?php endif; ?>
    </div>
    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900"><?= ttx_e(ttx_t('planner_h1', $lang)) ?></h1>
    <p class="mt-2 text-sm sm:text-base text-slate-600 max-w-4xl leading-relaxed"><?= ttx_e(ttx_t('planner_sub', $lang)) ?></p>
  </div>
</section>

<section class="py-6 sm:py-8"
         id="ttx-planner-root"
         data-ai-configured="<?= $aiConfigured ? '1' : '0' ?>"
         data-daily-cap="<?= (int) $dailyCap ?>"
         data-daily-remaining="<?= (int) $dailyRemaining ?>"
         data-quota-exhausted="<?= $quotaExhausted ? '1' : '0' ?>"
         data-hitl-wa="<?= ttx_e($consultantWa) ?>"
         data-hitl-email="<?= ttx_e($consultantEmail) ?>"
         data-hitl-webhook="<?= $hitlWebhookEnabled ? '1' : '0' ?>">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <?php require TTX_ROOT . '/views/partials/print_header.php'; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start ttx-print-grid-single">
      <!-- PANEL 1: Guided Financial Intake -->
      <form id="pln-intake-form" class="ttx-form-panel ttx-card p-5 lg:col-span-3 space-y-4" novalidate>
        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
          <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-900">
            <?= $lang === 'en' ? '1. Guided Intake' : '1. Profil Usaha' ?>
          </h2>
          <span class="text-[11px] text-slate-400">IDR / <?= $lang === 'en' ? 'yr' : 'thn' ?></span>
        </div>

        <div>
          <label for="pln-entity" class="ttx-label"><?= $lang === 'en' ? 'Current Entity' : 'Bentuk Usaha Saat Ini' ?></label>
          <select id="pln-entity" name="entity_type" class="ttx-select py-2 text-xs">
            <option value="op"><?= $lang === 'en' ? 'Individual (Orang Pribadi)' : 'Orang Pribadi (OP)' ?></option>
            <option value="pt_perorangan"><?= $lang === 'en' ? 'Single-Member PT (PT Perorangan)' : 'PT Perorangan' ?></option>
            <option value="cv">CV (Persekutuan Komanditer)</option>
            <option value="pt"><?= $lang === 'en' ? 'Standard PT (PT Biasa)' : 'PT Biasa' ?></option>
            <option value="firma">Firma</option>
            <option value="koperasi"><?= $lang === 'en' ? 'Cooperative (Koperasi)' : 'Koperasi' ?></option>
          </select>
        </div>

        <div>
          <label for="pln-omzet" class="ttx-label"><?= $lang === 'en' ? 'Annual Revenue' : 'Omzet Bruto Tahunan' ?></label>
          <input id="pln-omzet" name="omzet" type="text" inputmode="numeric" data-idr-input value="3.000.000.000" class="ttx-input py-2 text-xs ttx-num font-semibold">
        </div>

        <div>
          <label for="pln-profit" class="ttx-label"><?= $lang === 'en' ? 'Net Operating Profit' : 'Laba Usaha (Sebelum Gaji Dir.)' ?></label>
          <input id="pln-profit" name="profit" type="text" inputmode="numeric" data-idr-input value="600.000.000" class="ttx-input py-2 text-xs ttx-num font-semibold">
        </div>

        <div class="grid grid-cols-12 gap-2.5">
          <div class="col-span-7">
            <label for="pln-reg-date" class="ttx-label"><?= $lang === 'en' ? 'NPWP Timing' : 'Terdaftar' ?></label>
            <select id="pln-reg-date" name="registered_date" class="ttx-select px-2.5 py-2 text-xs whitespace-nowrap">
              <option value="2026-06-01">&ge; 22 Apr 2026</option>
              <option value="2024-01-15">&lt; 22 Apr 2026</option>
            </select>
          </div>
          <div class="col-span-5">
            <label for="pln-years-used" class="ttx-label"><?= $lang === 'en' ? '0.5% Yrs Used' : 'Thn 0,5%' ?></label>
            <input id="pln-years-used" name="years_used" type="number" min="0" max="10" value="0" class="ttx-input py-2 text-xs ttx-num">
          </div>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
          <div>
            <label for="pln-ptkp" class="ttx-label">PTKP</label>
            <select id="pln-ptkp" name="ptkp_status" class="ttx-select py-2 text-xs">
              <?php foreach ($ptkpOpts as $opt): ?>
              <option value="<?= ttx_e($opt) ?>"><?= ttx_e($opt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="pln-dividend-mode" class="ttx-label"><?= $lang === 'en' ? 'Dividend' : 'Dividen PT' ?></label>
            <select id="pln-dividend-mode" name="dividend_reinvested" class="ttx-select py-2 text-xs">
              <option value="0"><?= $lang === 'en' ? 'Cash (10%)' : 'Tunai (10%)' ?></option>
              <option value="1"><?= $lang === 'en' ? 'Reinvest (0%)' : 'Reinvest (0%)' ?></option>
            </select>
          </div>
        </div>

        <div>
          <label for="pln-min-living" class="ttx-label"><?= $lang === 'en' ? 'Min Living Cash / mo' : 'Kas Hidup Min / bln' ?></label>
          <input id="pln-min-living" name="min_monthly_living_cash" type="text" inputmode="numeric" data-idr-input value="15.000.000" class="ttx-input py-2 text-xs ttx-num font-semibold">
        </div>

        <div class="space-y-2 pt-1 text-xs">
          <label class="flex items-start gap-2 cursor-pointer text-slate-700">
            <input id="pln-wife-combined" name="wife_business_combined" type="checkbox" class="mt-0.5 h-3.5 w-3.5 rounded border-slate-300 text-slate-900">
            <span><?= $lang === 'en' ? 'Combine spouse business income (K/I)' : 'Usaha istri digabung (K/I)' ?></span>
          </label>

          <label class="flex items-start gap-2 cursor-pointer text-slate-700">
            <input id="pln-free-prof" name="is_free_profession" type="checkbox" class="mt-0.5 h-3.5 w-3.5 rounded border-slate-300 text-slate-900">
            <span><?= $lang === 'en' ? 'Free profession / consultant / creator' : 'Pekerjaan bebas / jasa ahli' ?></span>
          </label>

          <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5 space-y-2">
            <label class="flex items-start gap-2 cursor-pointer text-slate-700">
              <input id="pln-has-agg" type="checkbox" class="mt-0.5 h-3.5 w-3.5 rounded border-slate-300 text-slate-900">
              <span><?= $lang === 'en' ? 'Spouse / other Single-Member PT revenue? (Art. 58)' : 'Ada omzet pasangan / PT Perorangan lain? (Ps. 58)' ?></span>
            </label>
            <div id="pln-agg-wrap" class="hidden">
              <input id="pln-combined-omzet" name="combined_other_omzet" type="text" inputmode="numeric" data-idr-input value="0" placeholder="Rp 0" class="ttx-input py-1.5 text-xs ttx-num">
            </div>
          </div>

          <label class="flex items-start gap-2 cursor-pointer text-slate-700">
            <input id="pln-is-pkp" name="is_already_pkp" type="checkbox" class="mt-0.5 h-3.5 w-3.5 rounded border-slate-300 text-slate-900">
            <span><?= $lang === 'en' ? 'Already PKP registered' : 'Sudah berstatus PKP' ?></span>
          </label>

          <label class="flex items-start gap-2 cursor-pointer text-slate-700">
            <input id="pln-luxury" name="sells_luxury_goods" type="checkbox" class="mt-0.5 h-3.5 w-3.5 rounded border-slate-300 text-slate-900">
            <span><?= $lang === 'en' ? 'Luxury goods (PPnBM 12% VAT)' : 'Barang mewah PPnBM (PPN 12%)' ?></span>
          </label>
        </div>

        <button type="submit" class="ttx-btn-primary w-full py-2 text-xs">
          <?= ttx_e(ttx_t('btn_calculate', $lang)) ?>
        </button>
      </form>

      <!-- PANEL 2: Deterministic Scenario Dashboard -->
      <div class="lg:col-span-4 space-y-4">
        <div class="ttx-card p-5 space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-900">
              <?= $lang === 'en' ? '2. Scenario Dashboard' : '2. Dashboard Deterministik' ?>
            </h2>
            <div class="flex items-center gap-1.5 text-[11px] text-slate-500">
              <span id="pln-sim-dot" class="h-2 w-2 rounded-full bg-emerald-500"></span>
              <span id="pln-sim-status"><?= ttx_e(ttx_t('status_ready', $lang)) ?></span>
            </div>
          </div>

          <!-- Dynamic DOM Dashboard Mount (100% DOM Builder / .textContent) -->
          <div id="pln-dashboard-mount" class="space-y-3" aria-live="polite">
            <p class="text-xs text-slate-500 py-6 text-center"><?= ttx_e(ttx_t('status_calculating', $lang)) ?></p>
          </div>

          <!-- Print / Copy / HITL Escalation Actions -->
          <div class="no-print pt-3 border-t border-slate-100 space-y-2.5">
            <div class="grid grid-cols-2 gap-2">
              <button type="button" id="pln-copy-btn" class="ttx-btn-secondary py-2 px-3 text-xs w-full">
                <?= ttx_e(ttx_t('btn_copy_summary', $lang)) ?>
              </button>
              <button type="button" id="pln-print-btn" class="ttx-btn-secondary py-2 px-3 text-xs w-full">
                <?= ttx_e(ttx_t('btn_print_pdf', $lang)) ?>
              </button>
            </div>
            <button type="button" id="pln-open-hitl-btn" class="ttx-btn-emerald w-full py-2.5 text-xs">
              <?= ttx_e(ttx_t('planner_hitl_cta', $lang)) ?> &rarr;
            </button>
          </div>
        </div>
      </div>

      <!-- PANEL 3: Grounded AI Tax Chat & Statutory Citations -->
      <div class="no-print lg:col-span-5 space-y-4">
        <div class="ttx-card p-5 flex flex-col gap-4">
          <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-900">
              <?= $lang === 'en' ? '3. Grounded AI & Statutes' : '3. Asisten & Sitasi Hukum' ?>
            </h2>
            <div class="flex flex-wrap items-center gap-1.5">
              <span id="pln-quota-badge" class="<?= $quotaExhausted ? 'ttx-badge-danger' : 'ttx-badge-neutral' ?> ttx-num">
                <?= $lang === 'en'
                  ? 'Free Quota: ' . (int) $dailyRemaining . ' / ' . (int) $dailyCap . ' today'
                  : 'Kuota Gratis: ' . (int) $dailyRemaining . ' / ' . (int) $dailyCap . ' hari ini' ?>
              </span>
              <span id="pln-chat-mode-badge" class="<?= $aiConfigured ? 'ttx-badge-verified' : 'ttx-badge-warn' ?>">
                <?= $aiConfigured
                  ? ($lang === 'en' ? 'Grounded AI Ready' : 'AI Bersitasi Aktif')
                  : ($lang === 'en' ? 'Deterministic Reference Mode' : 'Mode Referensi Deterministik') ?>
              </span>
            </div>
          </div>

          <!-- Permanent Compact Legal Disclaimer inside Panel 3 -->
          <div class="rounded-lg border border-amber-200 bg-amber-50/80 px-3 py-2 text-[11px] text-amber-950 leading-relaxed">
            <?= $lang === 'en'
              ? 'Educational simulation only — NOT a licensed Tax Consultant (BKP). Numbers come strictly from Panel 2 PHP calculations.'
              : 'Referensi edukatif berbasis hukum positif — BUKAN pengganti Konsultan Pajak (BKP). Angka berasal mutlak dari mesin PHP Panel 2.' ?>
          </div>

          <!-- Quick Legal Question Chips -->
          <div class="flex flex-wrap gap-1.5" id="pln-quick-prompts">
            <?php
            $chips = $lang === 'en' ? [
                'Can a newly created CV still use the 0.5% MSME rate in 2026?',
                'Compare director salary vs reinvested dividends under PMK 18/2021',
                'When is PKP VAT registration mandatory above Rp4.8B?',
            ] : [
                'Apakah CV baru masih boleh memakai PPh Final 0,5% pada 2026?',
                'Bandingkan gaji direktur vs dividen reinvestasi PMK 18/2021',
                'Kapan batas wajib daftar PKP jika omzet lewat Rp4,8 Miliar?',
            ];
            foreach ($chips as $chip): ?>
            <button type="button"
                    data-quick-prompt="<?= ttx_e($chip) ?>"
                    class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 hover:border-slate-300 transition text-left">
              <?= ttx_e($chip) ?>
            </button>
            <?php endforeach; ?>
          </div>

          <!-- PII Redaction Transparency Banner (hidden until triggered) -->
          <div id="pln-pii-banner" class="hidden rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-[11px] font-medium text-sky-900"></div>

          <!-- Anti-XSS Pure DOM Chat Transcript -->
          <div id="pln-chat-log"
               class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-3 min-h-[260px] max-h-[430px] overflow-y-auto text-xs"
               aria-live="polite">
          </div>

          <!-- Freemium Daily Chat Quota Gate Card (shown automatically when 5/5 preview quota is exhausted) -->
          <div id="pln-quota-gate" class="<?= $quotaExhausted ? '' : 'hidden ' ?>rounded-xl border border-rose-200 bg-rose-50/80 p-3.5 text-xs text-rose-950 space-y-2">
            <p class="font-extrabold text-rose-900">
              <?= $lang === 'en'
                ? 'Free Daily AI Chat Preview Reached (' . (int) $dailyCap . '/' . (int) $dailyCap . ' messages)'
                : 'Kuota Preview Chat AI Gratis Hari Ini Tercapai (' . (int) $dailyCap . '/' . (int) $dailyCap . ' pesan)' ?>
            </p>
            <p class="text-[11px] text-rose-900/90 leading-relaxed">
              <?= $lang === 'en'
                ? 'To prevent bot spam and protect API capacity during pre-launch validation, free AI chat is capped at ' . (int) $dailyCap . ' queries per day. All deterministic calculators (Panels 1–2 & Simulators) remain 100% free & unlimited. Pro account access & direct Certified Tax Consultant (BKP) validation are available below.'
                : 'Untuk mencegah spam bot dan menjaga kuota API selama tahap riset & validasi, Chat AI gratis dibatasi ' . (int) $dailyCap . ' pertanyaan per hari. Seluruh kalkulator pajak deterministik (Panel 1–2 & Simulator) tetap gratis tanpa batas. Akses akun Pro / validasi langsung Konsultan Pajak (BKP) tersedia di bawah.' ?>
            </p>
            <button type="button" id="pln-quota-hitl-btn" class="ttx-btn-emerald py-1.5 px-3 text-xs">
              <?= $lang === 'en' ? 'Escalate Scenario to Certified Tax Consultant (BKP)' : 'Lanjut Validasi Skenario ke Konsultan Pajak (BKP)' ?> &rarr;
            </button>
          </div>

          <!-- Mandatory UU PDP Consent + Anti-Bot Honeypot + Optional Turnstile + Input -->
          <form id="pln-chat-form" class="space-y-3" novalidate>
            <div class="hidden" aria-hidden="true">
              <label for="pln-website-hp">Company Website</label>
              <input id="pln-website-hp" name="website_hp" type="text" tabindex="-1" autocomplete="off" value="">
            </div>
            <label class="flex items-start gap-2 text-[11px] text-slate-700 cursor-pointer">
              <input id="pln-consent-chk" type="checkbox" class="mt-0.5 h-3.5 w-3.5 rounded border-slate-300 text-slate-900">
              <span>
                <?= $lang === 'en'
                  ? 'I understand TeknoTaxAI provides educational tax planning simulations (not binding BKP advice) and agree to anonymized processing without server chat storage (UU PDP).'
                  : 'Saya memahami TeknoTaxAI memberikan simulasi perencanaan pajak edukatif (bukan opini BKP mengikat) dan menyetujui pemrosesan teranonimisasi tanpa simpan riwayat chat (UU PDP).' ?>
              </span>
            </label>

            <?php if ($turnstileSiteKey !== ''): ?>
            <div class="cf-turnstile" data-sitekey="<?= ttx_e($turnstileSiteKey) ?>"></div>
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            <?php endif; ?>

            <div class="space-y-2">
              <label for="pln-chat-input" class="sr-only"><?= $lang === 'en' ? 'Ask legal tax planning question' : 'Tulis pertanyaan perencanaan pajak legal' ?></label>
              <textarea id="pln-chat-input"
                        rows="3"
                        maxlength="1200"
                        placeholder="<?= $lang === 'en' ? 'Ask about PP 20/2026, PT vs CV, salary vs dividend, or PKP...' : 'Tanya strategi legal: PP 20/2026, PT vs CV, gaji vs dividen, atau batas PKP...' ?>"
                        class="ttx-input text-xs resize-y"></textarea>
              <div class="flex items-center justify-between gap-2">
                <span id="pln-char-counter" class="text-[11px] text-slate-400 ttx-num">0 / 1200</span>
                <button type="submit" id="pln-chat-send" disabled class="ttx-btn-primary py-2 px-4 text-xs">
                  <?= $lang === 'en' ? 'Ask Legal Guidance' : 'Kirim Pertanyaan' ?>
                </button>
              </div>
            </div>
          </form>

          <!-- Auto-Surfaced Statutory Basis Cards from Panel 2 -->
          <div class="pt-3 border-t border-slate-100">
            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-600 mb-2">
              <?= ttx_e(ttx_t('label_cited_regs', $lang)) ?>
            </h3>
            <div id="pln-auto-regs" class="space-y-2 max-h-60 overflow-y-auto text-xs"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Two-Mode HITL Consultation Modal (Zero Dummy Contact Details) -->
<div id="hitl-modal"
     class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-sm p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="hitl-modal-title">
  <div class="mx-auto my-8 max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl space-y-4">
    <div class="flex items-start justify-between gap-3">
      <div>
        <span class="ttx-badge-verified"><?= $lang === 'en' ? 'Human-in-the-Loop Escalation' : 'Validasi Praktisi Pajak (HITL)' ?></span>
        <h2 id="hitl-modal-title" class="mt-2 text-lg font-extrabold text-slate-900">
          <?= ttx_e(ttx_t('planner_hitl_cta', $lang)) ?>
        </h2>
      </div>
      <button type="button" id="hitl-close-btn" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold text-slate-600 hover:bg-slate-100">
        &times;
      </button>
    </div>

    <p class="text-xs text-slate-600 leading-relaxed">
      <?= $lang === 'en'
        ? 'The brief below contains ONLY anonymized tax simulation figures and statutory bundle version (zero NPWP, company name, or personal data stored).'
        : 'Ringkasan di bawah HANYA berisi angka simulasi anonim & versi bundel regulasi (nol NPWP, nama perusahaan, maupun data pribadi tersimpan di server).' ?>
    </p>

    <div>
      <label for="hitl-brief-preview" class="ttx-label"><?= $lang === 'en' ? 'Non-PII Scenario Brief (<= 1,200 chars)' : 'Ringkasan Skenario Non-PII (<= 1.200 karakter)' ?></label>
      <textarea id="hitl-brief-preview" rows="6" readonly class="ttx-input text-[11px] font-mono bg-slate-50"></textarea>
    </div>

    <!-- Mode A: Direct Client Handoff -->
    <div class="space-y-2">
      <div class="flex flex-wrap gap-2">
        <?php if ($consultantWa !== ''): ?>
        <a id="hitl-wa-link" href="#" target="_blank" rel="noopener noreferrer" class="ttx-btn-emerald flex-1 py-2.5 text-xs">
          <?= $lang === 'en' ? 'Send Brief via WhatsApp' : 'Kirim Ringkasan via WhatsApp' ?> &nearr;
        </a>
        <?php endif; ?>
        <?php if ($consultantEmail !== ''): ?>
        <a id="hitl-email-link" href="#" class="ttx-btn-secondary flex-1 py-2.5 text-xs">
          <?= $lang === 'en' ? 'Send Brief via Email' : 'Kirim Ringkasan via Email' ?>
        </a>
        <?php endif; ?>
        <button type="button" id="hitl-copy-btn" class="ttx-btn-primary w-full py-2.5 text-xs">
          <?= $lang === 'en' ? 'Copy Brief for Your Consultant' : 'Salin Ringkasan Skenario untuk Konsultan Anda' ?>
        </button>
      </div>
      <?php if ($consultantWa === '' && $consultantEmail === '' && !$hitlWebhookEnabled): ?>
      <p class="text-[11px] text-slate-500">
        <?= $lang === 'en'
          ? 'Partner WhatsApp/Email/Webhook is left blank until production onboarding (zero dummy contacts). Copy the brief above to share directly with your licensed BKP tax consultant.'
          : 'Kontak WA/Email/Webhook konsultan mitra dibiarkan kosong hingga onboarding produksi (nol data dummy). Klik salin ringkasan di atas untuk dibagikan langsung ke Konsultan Pajak (BKP) pilihan Anda.' ?>
      </p>
      <?php endif; ?>
    </div>

    <!-- Mode B: Direct Webhook Submission (Rendered ONLY when HITL_WEBHOOK_URL is configured) -->
    <?php if ($hitlWebhookEnabled): ?>
    <form id="hitl-webhook-form" class="pt-4 border-t border-slate-200 space-y-3" novalidate>
      <p class="text-xs font-bold text-slate-800"><?= $lang === 'en' ? 'Or Request Partner Callback via Secure Webhook' : 'Atau Kirim Permintaan Jadwal via Webhook Aman' ?></p>
      <div>
        <label for="hitl-contact-handle" class="ttx-label"><?= $lang === 'en' ? 'Active WhatsApp / Email Contact' : 'Kontak WhatsApp / Email Aktif Anda' ?></label>
        <input id="hitl-contact-handle" type="text" maxlength="120" required class="ttx-input py-2 text-xs">
      </div>
      <label class="flex items-start gap-2 text-[11px] text-slate-600 cursor-pointer">
        <input id="hitl-webhook-consent" type="checkbox" class="mt-0.5 h-3.5 w-3.5 rounded border-slate-300">
        <span><?= $lang === 'en' ? 'Agree to transmit this brief to partner tax advisor (not saved in TeknoTaxAI SQLite).' : 'Setuju meneruskan ringkasan ini ke mitra konsultan pajak (tidak disimpan di database TeknoTaxAI).' ?></span>
      </label>
      <button type="submit" id="hitl-webhook-submit" class="ttx-btn-emerald w-full py-2 text-xs">
        <?= $lang === 'en' ? 'Submit Consultation Request' : 'Kirim Permintaan Konsultasi' ?>
      </button>
      <p id="hitl-webhook-status" class="hidden text-xs font-medium" role="status"></p>
    </form>
    <?php endif; ?>
  </div>
</div>
