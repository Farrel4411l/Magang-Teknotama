/**
 * Tekno AI Marketing v9.0 - Workspace 2 Controller (SEO & Analytics Hub)
 * Pure Vanilla ES6+, Zero CDN, Zero inline scripts, Pure-SVG Responsive Charts.
 * Strictly compliant with OWASP ASVS v5.0 & v8.1 Strict CSP.
 */
(function () {
    'use strict';

    const hubState = {
        selectedProperty: 'all',
        seoProperty: '',
        rangeDays: 28,
        engineMode: 'compare',
        liveDrawerOpen: false,
        kwTab: 'queries',
        kwFilter: 'all',
        kwSearch: '',
        copTab: 'ctr',
        radarProperty: '',
        radarFilter: 'all',
        radarData: null,
        radarSpec: null,
        serpDevice: 'desktop',
        dashboard: null,
        selectedQuadrant: 'hidden_gems',
        seoPages: [],
        seoSearch: '',
        selectedPageKey: '',
        selectedPageDetail: null,
        selectedPageRevisions: [],
        faqDraftItems: [],
        copilotData: null,
        seoSubTab: 'tags',
        bannersList: [],
        bannersCanManage: false,
        editingBannerId: '',
        initialized: false
    };

    function B() {
        return window.__TKT_MKT_BRIDGE__ || null;
    }

    async function apiGetQuery(action, params) {
        const qs = new URLSearchParams(Object.assign({ action: action }, params || {}));
        const res = await fetch('./api.php?' + qs.toString(), {
            method: 'GET',
            credentials: 'same-origin'
        });
        if (res.status === 401) {
            window.location.href = './login.php';
            throw new Error('Unauthorized');
        }
        const data = await res.json();
        if (!res.ok || !data.ok) {
            throw new Error(data.error || 'Permintaan gagal (' + res.status + ')');
        }
        return data;
    }

    function fmtNum(n) {
        return (Number(n) || 0).toLocaleString('id-ID');
    }

    function estimateSerpPx(text, isTitle) {
        const s = String(text || '');
        const scale = isTitle ? 1.0 : 0.72;
        let px = 0;
        for (let i = 0; i < s.length; i++) {
            const ch = s[i];
            if ('ilIjtf.,:;\'|! '.indexOf(ch) !== -1) px += 4.2 * scale;
            else if ('MWQGO@%'.indexOf(ch) !== -1) px += 13.0 * scale;
            else if (/[A-Z]/.test(ch)) px += 10.6 * scale;
            else if (ch === 'm' || ch === 'w') px += 11.4 * scale;
            else if (/[0-9]/.test(ch)) px += 8.6 * scale;
            else px += 8.0 * scale;
        }
        return Math.round(px);
    }

    function formatDeltaHtml(val, suffix, invertLabel) {
        const v = Number(val) || 0;
        const unit = suffix || '%';
        if (v === 0) {
            return '<span class="text-slate-400">0' + unit + ' vs periode sblm</span>';
        }
        const pos = v > 0;
        const cls = pos ? 'text-emerald-600' : 'text-[#d9141d]';
        const arrow = pos ? '&#9650;' : '&#9660;';
        return '<span class="' + cls + '">' + arrow + ' ' + (pos ? '+' : '') + v + unit + (invertLabel ? (' ' + invertLabel) : '') + '</span>';
    }

    function getAllowedProps() {
        const b = B();
        if (!b || !b.state || !b.state.workspace) return [];
        return Array.isArray(b.state.workspace.allowed_properties) ? b.state.workspace.allowed_properties : [];
    }

    function getScopeLabel(pid) {
        const b = B();
        const cat = (b && b.state && b.state.workspace && b.state.workspace.scope_catalog) || {};
        return (cat[pid] && cat[pid].short_label) || pid;
    }

    function renderScopePills() {
        const b = B();
        if (!b) return;
        const allowed = getAllowedProps();
        if (allowed.length === 0) return;

        if (hubState.selectedProperty !== 'all' && allowed.indexOf(hubState.selectedProperty) === -1) {
            hubState.selectedProperty = allowed.length === 1 ? allowed[0] : 'all';
        }
        if (allowed.length === 1) {
            hubState.selectedProperty = allowed[0];
        }
        if (!hubState.seoProperty || allowed.indexOf(hubState.seoProperty) === -1) {
            hubState.seoProperty = allowed[0];
        }

        const pillBox = document.getElementById('hub-scope-pills');
        if (pillBox) {
            let html = '';
            if (allowed.length > 1) {
                const actAll = hubState.selectedProperty === 'all';
                html += '<button type="button" data-hub-scope="all" class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-colors '
                    + (actAll ? 'bg-[#090d16] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200') + '">Semua Ekosistem</button>';
            }
            allowed.forEach(function (pid) {
                const act = hubState.selectedProperty === pid;
                html += '<button type="button" data-hub-scope="' + b.escapeHtml(pid) + '" class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-colors '
                    + (act ? 'bg-[#090d16] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200') + '">' + b.escapeHtml(getScopeLabel(pid)) + '</button>';
            });
            pillBox.innerHTML = html;
        }

        const seoBox = document.getElementById('seo-scope-pills');
        if (seoBox) {
            seoBox.innerHTML = allowed.map(function (pid) {
                const act = hubState.seoProperty === pid;
                return '<button type="button" data-seo-scope="' + b.escapeHtml(pid) + '" class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-colors '
                    + (act ? 'bg-[#090d16] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200') + '">' + b.escapeHtml(getScopeLabel(pid)) + '</button>';
            }).join('');
        }

        const briefProp = document.getElementById('cop-brief-prop');
        if (briefProp) {
            briefProp.innerHTML = allowed.map(function (pid) {
                return '<option value="' + b.escapeHtml(pid) + '">' + b.escapeHtml(getScopeLabel(pid)) + '</option>';
            }).join('');
        }

        const radarProps = allowed.filter(function (pid) { return pid === 'teknogame' || pid === 'teknotools'; });
        const radarTabBtn = document.getElementById('btn-cop-tab-radar');
        if (radarTabBtn) {
            radarTabBtn.classList.toggle('hidden', radarProps.length === 0);
        }
        if (radarProps.length > 0) {
            if (!hubState.radarProperty || radarProps.indexOf(hubState.radarProperty) === -1) {
                hubState.radarProperty = (hubState.selectedProperty === 'teknogame' || hubState.selectedProperty === 'teknotools') && radarProps.indexOf(hubState.selectedProperty) !== -1
                    ? hubState.selectedProperty
                    : radarProps[0];
            }
        } else {
            hubState.radarProperty = '';
            if (hubState.copTab === 'radar') {
                setCopilotTab('ctr');
            }
        }
    }

    function formatWibDate(dt) {
        try {
            return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(dt);
        } catch (e) {
            const wib = new Date(dt.getTime() + (7 * 3600000));
            return wib.toISOString().slice(0, 10);
        }
    }

    function computeDateWindow(days) {
        const end = new Date();
        const start = new Date(end.getTime() - (Math.max(1, days - 1) * 86400000));
        return {
            start: formatWibDate(start),
            end: formatWibDate(end)
        };
    }

    /* ------------------------------------------------------------------------
     * PURE-SVG RESPONSIVE DUAL-LINE CHART + 14D FORECAST BAND + ANOMALIES (CSP-SAFE)
     * Keeps strictly 2 <polyline> series for historical regression parity.
     * ------------------------------------------------------------------------ */
    function renderDualLineSvgChart(container, series, annotations, forecastData, anomaliesList) {
        const b = B();
        if (!container || !b) return;
        const rows = Array.isArray(series) ? series : [];
        if (rows.length === 0) {
            container.innerHTML = '<div class="p-8 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-center text-xs text-slate-500">Belum ada data deret waktu untuk periode ini.</div>';
            return;
        }
        const fcOk = forecastData && forecastData.status === 'ok' && Array.isArray(forecastData.forecast) && forecastData.forecast.length > 0;
        const fcRows = fcOk ? forecastData.forecast : [];
        const fcMetric = fcOk ? (forecastData.metric || 'ga4_active_users') : 'ga4_active_users';
        const totalPoints = rows.length + fcRows.length;

        const tasDataReady = Boolean(hubState.dashboard && hubState.dashboard.tas && hubState.dashboard.tas.has_data);
        const mode = hubState.engineMode || 'compare';
        let redMetric = 'gsc_clicks';
        let blueMetric = 'ga4_active_users';
        let redLabel = 'Klik Organik (GSC)';
        let blueLabel = 'Pengunjung Aktif (GA4)';
        let chartTitle = 'Tren Klik Organik & Pengunjung Aktif';

        if (mode === 'compare' && tasDataReady) {
            redMetric = 'tas_unique_visitors';
            blueMetric = 'ga4_active_users';
            redLabel = 'Manusia Asli (TAS)';
            blueLabel = 'Pengunjung Aktif (GA4)';
            chartTitle = 'Perbandingan Harian: TeknoAnalyticSystem vs GA4 + Proyeksi 14 Hari';
        } else if (mode === 'tas' && tasDataReady) {
            redMetric = 'tas_unique_visitors';
            blueMetric = 'tas_deep_engaged';
            redLabel = 'Manusia Asli (TAS)';
            blueLabel = 'Sesi Mendalam (Deep Engaged)';
            chartTitle = 'Tren Manusia Terverifikasi & Konsumsi Mendalam (TeknoAnalyticSystem)';
        }

        const titleEl = document.getElementById('hub-chart-title');
        if (titleEl) titleEl.textContent = chartTitle;
        const legRedEl = document.getElementById('hub-chart-leg-red');
        if (legRedEl) legRedEl.textContent = redLabel;
        const legBlueEl = document.getElementById('hub-chart-leg-blue');
        if (legBlueEl) legBlueEl.textContent = blueLabel;

        const W = 720, H = 228;
        const padL = 42, padR = 16, padT = 22, padB = 34;
        const plotW = W - padL - padR;
        const plotH = H - padT - padB;

        let maxVal = 10;
        rows.forEach(function (r) {
            const rv = Number(r[redMetric]) || 0;
            const bv = Number(r[blueMetric]) || 0;
            if (rv > maxVal) maxVal = rv;
            if (bv > maxVal) maxVal = bv;
            if ((Number(r[fcMetric]) || 0) > maxVal) maxVal = Number(r[fcMetric]) || 0;
        });
        fcRows.forEach(function (f) {
            if (Number(f.upper_80) > maxVal) maxVal = Number(f.upper_80);
        });
        maxVal = Math.ceil(maxVal * 1.15);

        const stepX = totalPoints > 1 ? plotW / (totalPoints - 1) : plotW;
        const xPos = function (idx) { return padL + (idx * stepX); };
        const yPos = function (val) { return padT + plotH - ((val / maxVal) * plotH); };

        const clkPts = rows.map(function (r, i) { return xPos(i).toFixed(1) + ',' + yPos(Number(r[redMetric]) || 0).toFixed(1); }).join(' ');
        const usrPts = rows.map(function (r, i) { return xPos(i).toFixed(1) + ',' + yPos(Number(r[blueMetric]) || 0).toFixed(1); }).join(' ');

        let grid = '';
        for (let g = 0; g <= 3; g++) {
            const gv = Math.round((maxVal * g) / 3);
            const gy = yPos(gv).toFixed(1);
            grid += '<line x1="' + padL + '" y1="' + gy + '" x2="' + (W - padR) + '" y2="' + gy + '" stroke="#e2e8f0" stroke-width="1"/>';
            grid += '<text x="' + (padL - 6) + '" y="' + (Number(gy) + 3) + '" text-anchor="end" font-size="10" fill="#64748b">' + gv + '</text>';
        }

        // Forecast 80% confidence band (<polygon>) & dashed forecast line (<path>)
        let fcSvg = '';
        if (fcOk) {
            const lastIdx = rows.length - 1;
            const anchorVal = Number(rows[lastIdx][fcMetric]) || 0;
            const divX = xPos(lastIdx).toFixed(1);
            const fcColor = fcMetric === 'gsc_clicks' ? '#d9141d' : '#0284c7';
            fcSvg += '<line x1="' + divX + '" y1="' + padT + '" x2="' + divX + '" y2="' + (padT + plotH) + '" stroke="#94a3b8" stroke-width="1" stroke-dasharray="2,3"/>';

            const upperPts = [xPos(lastIdx).toFixed(1) + ',' + yPos(anchorVal).toFixed(1)];
            const lowerPts = [xPos(lastIdx).toFixed(1) + ',' + yPos(anchorVal).toFixed(1)];
            let pathD = 'M ' + xPos(lastIdx).toFixed(1) + ' ' + yPos(anchorVal).toFixed(1);
            fcRows.forEach(function (f, fi) {
                const ix = lastIdx + 1 + fi;
                upperPts.push(xPos(ix).toFixed(1) + ',' + yPos(Number(f.upper_80) || 0).toFixed(1));
                lowerPts.unshift(xPos(ix).toFixed(1) + ',' + yPos(Number(f.lower_80) || 0).toFixed(1));
                pathD += ' L ' + xPos(ix).toFixed(1) + ' ' + yPos(Number(f.point) || 0).toFixed(1);
            });
            fcSvg += '<polygon points="' + upperPts.concat(lowerPts).join(' ') + '" fill="' + fcColor + '" fill-opacity="0.12"/>';
            fcSvg += '<path d="' + pathD + '" fill="none" stroke="' + fcColor + '" stroke-width="2" stroke-dasharray="5,4"/>';
        }

        // Annotation pins
        let pins = '';
        const dateIdxMap = {};
        rows.forEach(function (r, i) { dateIdxMap[r.date] = i; });
        (annotations || []).forEach(function (an) {
            const idx = dateIdxMap[an.change_date];
            if (idx === undefined) return;
            const px = xPos(idx).toFixed(1);
            pins += '<line x1="' + px + '" y1="' + padT + '" x2="' + px + '" y2="' + (padT + plotH) + '" stroke="#f59e0b" stroke-width="1.5" stroke-dasharray="3,3"/>';
            pins += '<circle cx="' + px + '" cy="' + (padT - 5) + '" r="4" fill="#f59e0b"><title>' + b.escapeHtml(an.change_date + ' • ' + (an.note || an.action_type)) + '</title></circle>';
        });

        // Anomaly dots
        let anomalySvg = '';
        (anomaliesList || []).forEach(function (an) {
            const idx = dateIdxMap[an.date];
            if (idx === undefined) return;
            const val = Number(an.value) || 0;
            const dotFill = an.type === 'drop' ? '#e11d48' : '#059669';
            anomalySvg += '<circle cx="' + xPos(idx).toFixed(1) + '" cy="' + yPos(val).toFixed(1) + '" r="4.2" fill="' + dotFill + '" stroke="#ffffff" stroke-width="1.5"><title>' + b.escapeHtml(an.date + ' • ' + an.metric_lbl + ' (' + an.type.toUpperCase() + ' M=' + an.modified_z + ')') + '</title></circle>';
        });

        // X-axis labels
        const allDates = rows.map(function (r) { return r.date; }).concat(fcRows.map(function (f) { return f.date; }));
        const labelIdxs = allDates.length > 3 ? [0, Math.floor(rows.length / 2), rows.length - 1, allDates.length - 1] : [0, allDates.length - 1];
        let xLabels = '';
        const seen = {};
        labelIdxs.forEach(function (idx) {
            if (!allDates[idx] || seen[idx]) return;
            seen[idx] = true;
            xLabels += '<text x="' + xPos(idx).toFixed(1) + '" y="' + (H - 10) + '" text-anchor="middle" font-size="10" fill="#64748b">' + b.escapeHtml(allDates[idx].slice(5)) + '</text>';
        });

        container.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" class="w-full h-auto block select-none" role="img" aria-label="Grafik Tren Klik Organik, Pengunjung Aktif, dan Proyeksi 14 Hari">'
            + grid + pins + fcSvg
            + '<polyline fill="none" stroke="#0284c7" stroke-width="2.5" stroke-linejoin="round" points="' + usrPts + '"/>'
            + '<polyline fill="none" stroke="#d9141d" stroke-width="2.5" stroke-linejoin="round" points="' + clkPts + '"/>'
            + anomalySvg
            + xLabels
            + '</svg>';
    }

    async function loadDashboard() {
        const b = B();
        if (!b || !b.state.workspace || !b.state.workspace.can_access_hub) return;
        renderScopePills();
        const win = computeDateWindow(hubState.rangeDays);
        const qs = 'analytics_dashboard&property_id=' + encodeURIComponent(hubState.selectedProperty)
            + '&start_date=' + encodeURIComponent(win.start)
            + '&end_date=' + encodeURIComponent(win.end);
        const expLink = document.getElementById('btn-hub-export-csv');
        if (expLink) {
            expLink.href = './api.php?action=export_csv&module=analytics_overview&property_id=' + encodeURIComponent(hubState.selectedProperty)
                + '&start_date=' + encodeURIComponent(win.start) + '&end_date=' + encodeURIComponent(win.end);
        }
        const wbExpLink = document.getElementById('btn-hub-export-workbench');
        if (wbExpLink) {
            wbExpLink.href = './api.php?action=analytics_export_workbench&property_id=' + encodeURIComponent(hubState.selectedProperty)
                + '&start_date=' + encodeURIComponent(win.start) + '&end_date=' + encodeURIComponent(win.end);
        }
        const kwExp = document.getElementById('btn-kw-export-csv');
        if (kwExp) {
            kwExp.href = './api.php?action=export_csv&module=' + (hubState.kwTab === 'pages' ? 'analytics_pages' : 'analytics_keywords')
                + '&property_id=' + encodeURIComponent(hubState.selectedProperty)
                + '&start_date=' + encodeURIComponent(win.start) + '&end_date=' + encodeURIComponent(win.end);
        }

        try {
            const data = await apiGetQuery('analytics_dashboard', {
                property_id: hubState.selectedProperty,
                start_date: win.start,
                end_date: win.end
            });
            hubState.dashboard = data;
            renderDashboard();
            renderKeywordsView();
        } catch (err) {
            b.showToast(err.message, true);
        }
    }

    function renderDashboard() {
        const b = B();
        const d = hubState.dashboard;
        if (!b || !d) return;
        const k = d.kpis || {};
        const dl = d.deltas || {};

        const setText = function (id, txt) { const el = document.getElementById(id); if (el) el.textContent = txt; };
        const setHtml = function (id, html) { const el = document.getElementById(id); if (el) el.innerHTML = html; };

        setText('hub-kpi-imp', fmtNum(k.gsc_impressions));
        setHtml('hub-delta-imp', formatDeltaHtml(dl.gsc_impressions, '%'));
        setText('hub-kpi-clk', fmtNum(k.gsc_clicks));
        setHtml('hub-delta-clk', formatDeltaHtml(dl.gsc_clicks, '%'));
        setText('hub-kpi-ctr', (Number(k.gsc_ctr) || 0) + '%');
        setText('hub-delta-pos', 'Pos rata-rata ' + (Number(k.gsc_avg_position) || 0));
        setText('hub-kpi-users', fmtNum(k.ga4_active_users));
        setHtml('hub-delta-users', formatDeltaHtml(dl.ga4_active_users, '%'));
        setText('hub-kpi-eng', (Number(k.ga4_engagement_rate) || 0) + '%');
        setHtml('hub-delta-eng', formatDeltaHtml(dl.ga4_engagement_rate, ' pp'));
        setText('hub-kpi-conv', fmtNum(k.fp_conversions));
        setHtml('hub-delta-conv', formatDeltaHtml(dl.fp_conversions, '%'));

        const info = b.state.integrations || {};
        const authMode = info.google_auth_mode || (info.google_oauth_connected ? 'oauth' : (info.google_sa_configured ? 'service_account' : 'none'));
        const ready = Boolean(authMode !== 'none' || (b.state.workspace && b.state.workspace.analytics_ready));
        const connLabel = authMode === 'oauth'
            ? '<span class="text-emerald-700 font-bold">Terhubung OAuth2 (Read-Only)</span>'
            : (authMode === 'service_account'
                ? '<span class="text-emerald-700 font-bold">Terhubung Service Account (Read-Only)</span>'
                : (ready
                    ? '<span class="text-emerald-700 font-bold">Terhubung (Read-Only)</span>'
                    : '<span class="text-amber-700 font-bold">Mode Konversi Lokal (Hubungkan Google OAuth2 / SA di Pengaturan Admin IT untuk data GSC/GA4 live)</span>'));
        const lastSync = (d.sync_runs && d.sync_runs[0] && d.sync_runs[0].executed_at) || b.state.workspace.analytics_last_at || '';
        setHtml('hub-sync-meta',
            'Database: <strong class="uppercase">' + b.escapeHtml(d.driver || 'sqlite3') + '</strong>'
            + ' &bull; Koneksi Google: ' + connLabel
            + (lastSync ? (' &bull; Sinkron terakhir: <strong>' + b.escapeHtml(lastSync) + '</strong>') : '')
            + ' &bull; Periode: ' + b.escapeHtml((d.period && d.period.start) + ' s.d. ' + (d.period && d.period.end))
        );

        // Persistent, self-clearing operational reminders (#1 OAuth2 7-day expiry & #3 TeknoGame GA4 0 users)
        const remBox = document.getElementById('hub-ops-reminders');
        if (remBox) {
            const rems = [];
            const canCfg = Boolean(b.state.permissions && b.state.permissions.can_manage_analytics_config);
            if (info.google_oauth_connected && !info.google_oauth_published && canCfg) {
                rems.push('<div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-amber-900">'
                    + '<span><strong>Pengingat #1 (OAuth2 Testing 7 Hari):</strong> Aplikasi Google Auth Platform masih berstatus <em>Testing</em> — refresh token dapat kedaluwarsa tiap 7 hari. Klik <strong>Publish app</strong> di Google Cloud Console &rarr; <em>Google Auth Platform &rarr; Audience</em> bila sudah siap permanen.</span>'
                    + '<button type="button" data-hub-mark-oauth-published="1" class="px-2.5 py-1 rounded-lg bg-white hover:bg-amber-100 border border-amber-300 text-[10px] font-bold text-amber-900 flex-shrink-0">Tandai Sudah Publish</button>'
                    + '</div>');
            }
            const canSeeOps = canCfg || (b.state.user && b.state.user.role === 'ceo');
            if (canSeeOps) {
                const gameRow = (d.property_breakdown || []).find(function (p) { return p.property_id === 'teknogame'; });
                if (gameRow && (Number(gameRow.gsc_impressions) || 0) > 0 && (Number(gameRow.ga4_active_users) || 0) === 0 && !info.ga4_override_teknogame) {
                    rems.push('<div class="p-2.5 rounded-xl bg-sky-50 border border-sky-200 text-[11px] text-sky-900">'
                        + '<strong>Pengingat #3 (GA4 TeknoGame 0 Pengunjung):</strong> GSC sudah merekam <strong>' + fmtNum(gameRow.gsc_impressions) + ' tayangan</strong> untuk <code>/games/</code>, namun GA4 <em>Tekno Main</em> masih <strong>0</strong>. Tambahkan dual-config <code>gtag(&#39;config&#39;, &#39;G-C7DB0J5TH0&#39;)</code> di tim game atau isi <em>GA4 Override TeknoGame</em> bila punya akses ke properti <code>G-BB3GKDLTSQ</code>.'
                        + '</div>');
                }
            }
            remBox.classList.toggle('hidden', rems.length === 0);
            remBox.innerHTML = rems.join('');
        }

        renderTasSovereignPanel(d.tas || null, k);

        const di = d.decision_intelligence || null;
        renderDualLineSvgChart(
            document.getElementById('hub-trend-chart'),
            d.series,
            d.seo_annotations,
            di ? di.forecast_14d : null,
            di && di.anomalies_decay ? di.anomalies_decay.anomalies : []
        );
        renderDecisionIntelligence(di);

        const pBody = document.getElementById('hub-property-table');
        if (pBody) {
            pBody.innerHTML = (d.property_breakdown || []).map(function (p) {
                const tasUv = Number(p.tas_unique_visitors) || 0;
                const tasSh = Number(p.tas_adblock_recovery_pct) || 0;
                return '<tr class="hover:bg-slate-50">'
                    + '<td class="py-2 pr-3 font-bold text-slate-900">' + b.escapeHtml(p.label) + ' <span class="text-[10px] font-mono text-slate-400">' + b.escapeHtml(p.path_prefix) + '</span></td>'
                    + '<td class="py-2 px-2 text-right font-mono">' + fmtNum(p.gsc_impressions) + '</td>'
                    + '<td class="py-2 px-2 text-right font-mono font-bold text-[#d9141d]">' + fmtNum(p.gsc_clicks) + '</td>'
                    + '<td class="py-2 px-2 text-right font-mono">' + p.gsc_ctr + '%</td>'
                    + '<td class="py-2 px-2 text-right font-mono">' + p.gsc_avg_position + '</td>'
                    + '<td class="py-2 px-2 text-right font-mono font-bold text-emerald-700">' + fmtNum(tasUv) + (tasSh > 0 ? (' <span class="text-[9px] text-emerald-600">(+' + tasSh + '% AB)</span>') : '') + '</td>'
                    + '<td class="py-2 px-2 text-right font-mono text-sky-700">' + fmtNum(p.ga4_active_users) + '</td>'
                    + '<td class="py-2 pl-2 text-right font-mono font-bold text-emerald-700">' + fmtNum(p.fp_conversions) + '</td>'
                    + '</tr>';
            }).join('') || '<tr><td colspan="8" class="py-4 text-center text-slate-400">Belum ada data subfolder.</td></tr>';
        }

        const fBox = document.getElementById('hub-funnel-box');
        if (fBox) {
            const stages = [
                { lbl: '1. Tayang di Google (Impressions)', val: k.gsc_impressions || 0, cls: 'bg-slate-700' },
                { lbl: '2. Klik Organik (SERP Clicks)', val: k.gsc_clicks || 0, cls: 'bg-[#d9141d]' },
                { lbl: '3. Sesi Engaged (GA4)', val: k.ga4_engaged_sessions || 0, cls: 'bg-sky-600' },
                { lbl: '4. Konversi Bisnis (1st-Party)', val: k.fp_conversions || 0, cls: 'bg-emerald-600' }
            ];
            const topVal = Math.max(1, stages[0].val, stages[1].val, stages[2].val, stages[3].val);
            fBox.innerHTML = stages.map(function (st) {
                const pct = Math.max(st.val > 0 ? 6 : 0, Math.round((st.val / topVal) * 100));
                return '<div class="space-y-1">'
                    + '<div class="flex justify-between text-[11px]"><span class="font-semibold text-slate-700">' + b.escapeHtml(st.lbl) + '</span><span class="font-extrabold font-mono text-slate-950">' + fmtNum(st.val) + '</span></div>'
                    + '<div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full ' + st.cls + ' rounded-full" style="width:' + pct + '%"></div></div>'
                    + '</div>';
            }).join('');
        }

        const renderMiniList = function (elId, rows, labelFn, valFn, emptyMsg) {
            const el = document.getElementById(elId);
            if (!el) return;
            if (!rows || rows.length === 0) {
                el.innerHTML = '<p class="text-slate-400 text-[11px]">' + b.escapeHtml(emptyMsg) + '</p>';
                return;
            }
            el.innerHTML = rows.slice(0, 8).map(function (r) {
                return '<div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100 last:border-0">'
                    + '<span class="truncate font-semibold text-slate-800">' + b.escapeHtml(labelFn(r)) + '</span>'
                    + '<span class="font-mono font-bold text-slate-900 flex-shrink-0">' + b.escapeHtml(valFn(r)) + '</span>'
                    + '</div>';
            }).join('');
        };

        const tasSrc = (d.tas && d.tas.has_data && d.tas.channels && d.tas.channels.length) ? d.tas.channels : null;
        const tasDev = (d.tas && d.tas.has_data && d.tas.devices && d.tas.devices.length) ? d.tas.devices : null;

        if (hubState.engineMode === 'tas' && tasSrc) {
            renderMiniList('hub-channels-box', tasSrc,
                function (r) { return r.dim_key + ' (TAS)'; },
                function (r) { return fmtNum(r.sessions) + ' sesi'; },
                'Menunggu sinyal first-party TAS.');
        } else {
            renderMiniList('hub-channels-box', (d.sources && d.sources.length ? d.sources : (tasSrc || d.channels)),
                function (r) { return r.dim_key; },
                function (r) { return fmtNum(r.sessions) + ' sesi'; },
                'Menunggu sinkronisasi GA4 / TAS.');
        }

        if (hubState.engineMode === 'tas' && tasDev) {
            renderMiniList('hub-devices-box', tasDev,
                function (r) { return r.dim_key + ' (TAS)'; },
                function (r) { return fmtNum(r.visitors) + ' manusia'; },
                'Menunggu sinyal first-party TAS.');
        } else {
            renderMiniList('hub-devices-box', (d.devices && d.devices.length ? d.devices : tasDev),
                function (r) { return r.dim_key; },
                function (r) { return fmtNum(r.active_users !== undefined ? r.active_users : r.visitors) + ' user'; },
                'Menunggu sinkronisasi GA4 / TAS.');
        }

        renderMiniList('hub-conversions-box', d.conversions,
            function (r) { return getScopeLabel(r.property_id) + ' • ' + r.event_key; },
            function (r) { return fmtNum(r.total_hits); },
            'Belum ada konversi internal tercatat.');
    }

    function renderTasSovereignPanel(tas, ga4Kpis) {
        const b = B();
        if (!b) return;
        const mode = hubState.engineMode || 'compare';

        document.querySelectorAll('[data-tas-engine-mode]').forEach(function (btn) {
            const act = btn.getAttribute('data-tas-engine-mode') === mode;
            btn.className = 'px-3 py-1.5 rounded-xl text-[11px] font-bold transition-colors '
                + (act ? 'bg-[#090d16] text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700');
        });

        const sovPanel = document.getElementById('tas-sovereign-panel');
        const recCard = document.getElementById('tas-reconcile-card');
        const ecoCard = document.getElementById('tas-ecosystem-card');
        const baseStrip = document.getElementById('hub-baseline-kpi-strip');
        if (sovPanel) sovPanel.classList.toggle('hidden', mode === 'classic');
        if (recCard) recCard.classList.toggle('hidden', mode === 'tas');
        if (ecoCard) {
            ecoCard.className = (mode === 'tas' ? 'lg:col-span-12' : 'lg:col-span-5') + ' tkt-card rounded-2xl p-4 sm:p-5 space-y-3.5 min-w-0';
        }
        if (baseStrip) baseStrip.classList.toggle('opacity-80', mode === 'tas');

        const setText = function (id, txt) { const el = document.getElementById(id); if (el) el.textContent = txt; };

        // Live 5-minute active pulse
        const live = (tas && tas.live_5m) || { active_humans: 0, shielded_live: 0, active_pages: [] };
        setText('tas-live-count', fmtNum(live.active_humans || 0));
        const drawer = document.getElementById('tas-live-pages-drawer');
        if (drawer) {
            drawer.classList.toggle('hidden', !hubState.liveDrawerOpen);
            const lPages = Array.isArray(live.active_pages) ? live.active_pages : [];
            if (lPages.length === 0) {
                drawer.innerHTML = '<p class="text-[11px] text-slate-500">Belum ada pengunjung manusia aktif dalam 5 menit terakhir pada cakupan properti Anda.</p>';
            } else {
                drawer.innerHTML = '<div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-bold text-slate-800">'
                    + '<span>Halaman Aktif Saat Ini (5 Menit Terakhir)</span>'
                    + '<span class="text-emerald-700">' + fmtNum(live.shielded_live || 0) + ' memakai AdBlocker</span></div>'
                    + '<div class="grid sm:grid-cols-2 gap-1.5">'
                    + lPages.map(function (lp) {
                        return '<div class="flex items-center justify-between gap-2 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[11px]">'
                            + '<span class="font-mono truncate text-slate-800">' + b.escapeHtml(lp.page_path) + ' <span class="text-slate-400">(' + b.escapeHtml(getScopeLabel(lp.property_id)) + ')</span></span>'
                            + '<span class="font-mono font-extrabold text-emerald-700 flex-shrink-0">' + fmtNum(lp.active_humans) + ' aktif</span></div>';
                    }).join('') + '</div>';
            }
        }

        if (!tas) return;
        const tk = tas.kpis || {};
        const ns = tas.north_star || {};
        const rec = tas.reconciliation || {};

        setText('tas-kpi-uv', fmtNum(tk.unique_visitors || 0));
        const gaUv = Number((ga4Kpis && ga4Kpis.ga4_active_users) || 0);
        setText('tas-sub-adblock',
            (Number(tk.ga_blocked_visitors) || 0) + ' AdBlock (' + (tk.adblock_recovery_pct || 0) + '%)'
            + (mode === 'compare' ? (' • GA4: ' + fmtNum(gaUv)) : '')
        );

        const aatSec = Number(tk.avg_aat_sec) || 0;
        setText('tas-kpi-aat', aatSec >= 90 ? ((aatSec / 60).toFixed(1) + ' mnt') : (aatSec + ' dtk'));
        setText('tas-sub-qei', 'Skor Kualitas QEI: ' + (tk.avg_qei || 0) + '/100');

        setText('tas-kpi-deep', (tk.deep_engaged_rate_pct || 0) + '%');
        setText('tas-sub-bounce', 'Skimmer ' + (tk.skimmer_rate_pct || 0) + '% • Bounce ' + (tk.hard_bounce_rate_pct || 0) + '%');

        setText('tas-kpi-purity', (tk.human_purity_pct !== undefined ? tk.human_purity_pct : 100) + '%');
        setText('tas-sub-bots', fmtNum(tk.suspected_bots || 0) + ' Scraper • ' + fmtNum(tk.search_ai_bots || 0) + ' Bot AI/Search');

        setText('tas-kpi-northstar-lbl', ns.label || 'KPI Utama Zona');
        setText('tas-kpi-northstar', ns.value !== undefined ? String(ns.value) : '0');
        setText('tas-sub-northstar', ns.subtitle || 'Adaptif per subfolder');

        setText('tas-kpi-ux', (tk.friction_free_pct !== undefined ? tk.friction_free_pct : 100) + '%');
        setText('tas-sub-friction', fmtNum(tk.rage_sessions || 0) + ' Rage • ' + fmtNum(tk.dead_click_sessions || 0) + ' Dead-Click');

        // Reconciliation table (TAS vs GA4)
        setText('tas-reconcile-headline', rec.headline || '');
        const recBody = document.getElementById('tas-reconcile-tbody');
        if (recBody) {
            recBody.innerHTML = (rec.rows || []).map(function (r) {
                return '<tr class="hover:bg-slate-50">'
                    + '<td class="py-2 pr-2 font-bold text-slate-900">' + b.escapeHtml(r.metric) + '</td>'
                    + '<td class="py-2 px-2 text-right font-mono font-extrabold text-emerald-700">' + b.escapeHtml(r.tas) + '</td>'
                    + '<td class="py-2 px-2 text-right font-mono text-sky-700">' + b.escapeHtml(r.ga4) + '</td>'
                    + '<td class="py-2 px-2 text-right font-mono font-bold text-slate-900">' + b.escapeHtml(r.delta) + '</td>'
                    + '<td class="py-2 pl-2 text-[11px] text-slate-600">' + b.escapeHtml(r.reason) + '</td>'
                    + '</tr>';
            }).join('') || '<tr><td colspan="5" class="py-4 text-center text-slate-400">Menunggu data perbandingan.</td></tr>';
        }

        // Cross-Subfolder Ecosystem Halo (hidden for single-scope users per SEC-V10-04)
        const allowed = getAllowedProps();
        const haloSec = document.getElementById('tas-halo-section');
        const haloBox = document.getElementById('tas-halo-box');
        if (haloSec) haloSec.classList.toggle('hidden', allowed.length < 2);
        if (haloBox && allowed.length >= 2) {
            const flows = Array.isArray(tas.ecosystem_halo) ? tas.ecosystem_halo : [];
            if (flows.length === 0) {
                haloBox.innerHTML = '<p class="text-[11px] text-slate-500 bg-slate-50 border border-slate-200 rounded-xl p-2.5">Belum tercatat perpindahan pengunjung lintas-subfolder pada rentang ini.</p>';
            } else {
                haloBox.innerHTML = flows.slice(0, 5).map(function (fl) {
                    return '<div class="flex flex-wrap items-center justify-between gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 text-[11px]">'
                        + '<span class="font-bold text-slate-900">' + b.escapeHtml(getScopeLabel(fl.from_property)) + ' &rarr; ' + b.escapeHtml(getScopeLabel(fl.to_property)) + '</span>'
                        + '<span class="font-mono text-slate-700">' + fmtNum(fl.visitors) + ' orang (' + fmtNum(fl.transitions) + 'x)'
                        + (fl.attention_credit > 0 ? (' • <strong class="text-emerald-700">Kredit AAT ' + fl.attention_credit + '</strong>') : '')
                        + '</span></div>';
                }).join('');
            }
        }

        // UX Friction Radar & AI/Search Bot Crawler Summary
        const fbBox = document.getElementById('tas-friction-bots-box');
        if (fbBox) {
            const fricPages = (tas.top_pages || []).filter(function (p) { return (Number(p.friction_events) || 0) > 0; }).slice(0, 3);
            const bots = Array.isArray(tas.bot_crawlers) ? tas.bot_crawlers.slice(0, 5) : [];
            let fbHtml = '';
            if (fricPages.length > 0) {
                fbHtml += '<div class="space-y-1">' + fricPages.map(function (fp) {
                    return '<div class="p-2 rounded-lg bg-amber-50 border border-amber-200 text-[11px] text-amber-950 break-words">'
                        + '<strong>Friksi UX:</strong> <span class="font-mono">' + b.escapeHtml(fp.page_path) + '</span> (' + fp.rage_clicks + ' rage, ' + fp.dead_clicks + ' dead'
                        + (fp.top_friction_target ? (' pada <code>' + b.escapeHtml(fp.top_friction_target) + '</code>') : '') + ')</div>';
                }).join('') + '</div>';
            } else {
                fbHtml += '<p class="text-[11px] text-emerald-700 font-semibold">0 titik frustrasi Rage-Click / Dead-Click terdeteksi.</p>';
            }
            if (bots.length > 0) {
                fbHtml += '<div class="flex flex-wrap gap-1.5 pt-1">' + bots.map(function (bt) {
                    return '<span class="px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-900 text-[10px] font-mono font-bold">'
                        + b.escapeHtml(bt.bot_family) + ': ' + fmtNum(bt.total_hits) + '</span>';
                }).join('') + '</div>';
            }
            fbBox.innerHTML = fbHtml;
        }
    }

    function renderDecisionIntelligence(di) {
        const b = B();
        if (!b || !di) return;
        const setText = function (id, txt) { const el = document.getElementById(id); if (el) el.textContent = txt; };
        const exec = di.executive_summary || {};
        const sc = di.sample_confidence || {};
        const hs = di.health_scores || {};
        const rc = di.root_cause || {};
        const ko = rc.kitagawa_oaxaca || {};
        const ad = di.anomalies_decay || {};
        const fc = di.forecast_14d || {};

        setText('hub-di-headline', exec.headline || 'Menunggu data analitik.');
        if (di.disclaimer_text) {
            setText('hub-di-disclaimer-text', di.disclaimer_text);
        }

        const healthEl = document.getElementById('hub-di-health-badge');
        if (healthEl) {
            const hScore = Number(hs.overall_score) || 0;
            const hCls = hScore >= 75 ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                : (hScore >= 55 ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-red-50 border-red-200 text-red-700');
            healthEl.className = 'px-2.5 py-0.5 rounded-full border text-[10px] font-bold ' + hCls;
            healthEl.textContent = 'Skor Kesehatan: ' + hScore + '/100 (' + (hs.overall_tier_label || '-') + ')';
        }
        const sampleEl = document.getElementById('hub-di-sample-badge');
        if (sampleEl) {
            sampleEl.className = 'px-2.5 py-0.5 rounded-full border text-[10px] font-bold ' + (sc.badge_cls || 'bg-slate-100 border-slate-200 text-slate-700');
            sampleEl.textContent = sc.label || 'Sampel';
        }

        // Layer 1 Card 1: Root Cause
        const rcBox = document.getElementById('hub-di-rootcause-box');
        if (rcBox) {
            const topSub = (rc.by_subfolder_users && rc.by_subfolder_users.rows) ? rc.by_subfolder_users.rows.slice(0, 2) : [];
            let rcHtml = '<p class="text-slate-800 font-medium">' + b.escapeHtml(ko.business_summary || 'Belum ada perbandingan periode sebelumnya.') + '</p>';
            if (topSub.length > 0) {
                rcHtml += '<div class="space-y-1 pt-1 border-t border-slate-200/70">';
                topSub.forEach(function (sr) {
                    const pos = Number(sr.delta) >= 0;
                    rcHtml += '<div class="flex items-center justify-between gap-2 text-[11px]"><span class="truncate font-semibold">' + b.escapeHtml(getScopeLabel(sr.key)) + '</span>'
                        + '<span class="font-mono font-bold flex-shrink-0 ' + (pos ? 'text-emerald-700' : 'text-[#d9141d]') + '">' + (pos ? '+' : '') + sr.delta + ' (' + sr.abs_weight_pct + '%)</span></div>';
                });
                rcHtml += '</div>';
            }
            rcBox.innerHTML = rcHtml;
        }

        // Layer 1 Card 2: Anomalies & Content Decay
        const anBox = document.getElementById('hub-di-anomaly-box');
        if (anBox) {
            const items = [];
            (ad.tracking_gaps || []).forEach(function (tg) {
                items.push('<p class="text-[11px] text-sky-900 bg-sky-50 border border-sky-200 rounded-lg px-2 py-1"><strong>Tracking Gap:</strong> ' + b.escapeHtml(tg.message) + '</p>');
            });
            (ad.anomalies || []).slice(0, 2).forEach(function (an) {
                const drop = an.type === 'drop';
                items.push('<p class="text-[11px] ' + (drop ? 'text-rose-800 bg-rose-50 border-rose-200' : 'text-emerald-800 bg-emerald-50 border-emerald-200') + ' border rounded-lg px-2 py-1">'
                    + '<strong>' + (drop ? 'Penurunan' : 'Lonjakan') + ' ' + b.escapeHtml(an.date) + ':</strong> '
                    + b.escapeHtml(an.metric_lbl) + ' = ' + an.value + ' (normal ' + b.escapeHtml(an.stratum_lbl) + ' ~' + an.median + ').</p>');
            });
            (ad.content_decay || []).slice(0, 2).forEach(function (cd) {
                items.push('<p class="text-[11px] text-amber-900 bg-amber-50 border border-amber-200 rounded-lg px-2 py-1">'
                    + '<strong>Mulai Layu:</strong> <span class="font-mono break-all">' + b.escapeHtml(cd.page_path) + '</span> (' + cd.imp_w1 + '&rarr;' + cd.imp_w2 + '&rarr;' + cd.imp_w3 + ', -' + cd.drop_pct + '%).</p>');
            });
            anBox.innerHTML = items.length > 0 ? items.join('') : '<p class="text-[11px] text-emerald-700 font-semibold">Tidak ditemukan anomali ekstrem maupun penurunan konten monotonik pada periode ini.</p>';
        }

        // Layer 1 Card 3: Action Queue (Secondary dark buttons, zero extra #d9141d CTA)
        const actBox = document.getElementById('hub-di-actions-box');
        if (actBox) {
            const acts = (hs.action_queue || []).slice(0, 3);
            actBox.innerHTML = acts.map(function (a) {
                return '<div class="p-2 rounded-lg bg-white border border-slate-200 space-y-1 min-w-0">'
                    + '<div class="flex items-start justify-between gap-2">'
                    + '<span class="text-[11px] font-bold text-slate-900 break-words">' + b.escapeHtml(a.title) + '</span>'
                    + '<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[9px] font-mono font-bold flex-shrink-0">' + a.impact_score + '</span>'
                    + '</div>'
                    + '<p class="text-[10px] text-slate-600">' + b.escapeHtml(a.business_reason) + '</p>'
                    + '<button type="button" data-di-jump-view="' + b.escapeHtml(a.jump_view) + '" data-di-jump-prop="' + b.escapeHtml(a.property_id || '') + '" data-di-jump-path="' + b.escapeHtml(a.page_path || '') + '" class="px-2 py-1 rounded-lg bg-[#090d16] hover:bg-slate-800 text-white text-[10px] font-bold">' + b.escapeHtml(a.jump_label || 'Tindak Lanjuti') + ' &rarr;</button>'
                    + '</div>';
            }).join('') || '<p class="text-[11px] text-slate-500">Belum ada rekomendasi prioritas mendesak. Pertahankan ritme pemantauan.</p>';
        }

        // Forecast meta line below chart
        const fcMeta = document.getElementById('hub-forecast-meta');
        if (fcMeta) {
            if (fc.status === 'ok') {
                const pos = Number(fc.delta_pct) >= 0;
                fcMeta.innerHTML = 'Proyeksi 14 Hari (' + b.escapeHtml(fc.metric_lbl) + ', Damped Holt): estimasi <strong>' + fmtNum(fc.total_14d) + '</strong> vs 14 hari terakhir ' + fmtNum(fc.recent_14d)
                    + ' (<span class="font-bold ' + (pos ? 'text-emerald-700' : 'text-[#d9141d]') + '">' + (pos ? '+' : '') + fc.delta_pct + '%</span>) &bull; Pita kepercayaan 80%, &sigma;&#770;_e=' + (fc.parameters ? fc.parameters.sigma_e : '-') + '.';
            } else {
                fcMeta.textContent = fc.message || 'Proyeksi 14 hari memerlukan minimal 14 hari data historis.';
            }
        }

        renderQuadrants(di.quadrant_matrix || null);
        renderAnalystWorkbench(di);
    }

    function renderQuadrants(qm) {
        const b = B();
        const body = document.getElementById('hub-quadrant-body');
        if (!b || !body || !qm) return;
        const cnts = qm.counts || {};
        ['hidden_gems', 'stars', 'leaky_bucket', 'dormant'].forEach(function (k) {
            const cEl = document.getElementById('q-cnt-' + k);
            if (cEl) cEl.textContent = String(cnts[k] || 0);
        });
        document.querySelectorAll('[data-di-quadrant]').forEach(function (btn) {
            const act = btn.getAttribute('data-di-quadrant') === hubState.selectedQuadrant;
            btn.className = 'px-2.5 py-1 rounded-full text-[10px] font-bold transition-colors '
                + (act ? 'bg-[#090d16] text-white' : 'bg-slate-100 border border-slate-200 text-slate-700 hover:bg-slate-200');
        });
        const meta = document.getElementById('hub-quadrant-meta');
        if (meta && qm.medians) {
            meta.innerHTML = 'Batas Median Aktif: <strong>~' + fmtNum(qm.medians.visitors_approx) + ' pengunjung</strong> (L&#771;=' + qm.medians.log_traffic + ') &bull; <strong>' + qm.medians.action_rate_pct + '% skor aksi</strong>. Label memisahkan <strong>[Konversi DB Riil]</strong> dan <strong>[Proksi Engagement GA4]</strong>.';
        }
        const rows = (qm.quadrants && qm.quadrants[hubState.selectedQuadrant]) || [];
        body.innerHTML = rows.map(function (p) {
            const isTierA = p.action_tier === 'tier_a_db';
            const badgeCls = isTierA ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-sky-50 text-sky-900 border-sky-200';
            return '<tr class="hover:bg-slate-50">'
                + '<td class="py-2 pr-2"><span class="font-mono font-bold text-slate-900 break-all">' + b.escapeHtml(p.page_path) + '</span><span class="block text-[10px] text-slate-500">' + b.escapeHtml(getScopeLabel(p.property_id)) + ' &bull; ' + b.escapeHtml(p.sub_status || '') + '</span></td>'
                + '<td class="py-2 px-2 text-right font-mono">' + fmtNum(p.visitors) + '</td>'
                + '<td class="py-2 px-2 text-right font-mono font-bold">' + fmtNum(p.db_actions) + '</td>'
                + '<td class="py-2 px-2 text-right font-mono font-bold">' + p.action_rate + '%</td>'
                + '<td class="py-2 px-2"><span class="px-1.5 py-0.5 rounded border text-[9px] font-bold ' + badgeCls + '">' + b.escapeHtml(p.action_badge) + '</span></td>'
                + '<td class="py-2 pl-2 text-right"><button type="button" data-hub-jump-seo="' + b.escapeHtml(p.property_id) + '" data-hub-jump-path="' + b.escapeHtml(p.page_path) + '" class="px-2 py-1 rounded-lg bg-slate-900 hover:bg-slate-700 text-white text-[10px] font-bold whitespace-nowrap">Optimasi SEO &rarr;</button></td>'
                + '</tr>';
        }).join('') || '<tr><td colspan="6" class="py-5 text-center text-slate-400">Belum ada halaman di kuadran ini.</td></tr>';
    }

    function renderAnalystWorkbench(di) {
        const b = B();
        const box = document.getElementById('hub-di-workbench-body');
        if (!b || !box || !di) return;
        const rc = di.root_cause || {};
        const ko = rc.kitagawa_oaxaca || {};
        const ad = di.anomalies_decay || {};
        const fc = di.forecast_14d || {};
        const fp = fc.parameters || {};
        const hs = di.health_scores || {};
        const st = (di.sibling_truth && di.sibling_truth.sources_status) || {};

        let html = '';
        // Section 1: Kitagawa-Oaxaca & Contribution proof
        html += '<div class="space-y-2 min-w-0">'
            + '<h4 class="font-extrabold text-slate-900">A. Dekomposisi Dua-Faktor Kitagawa-Oaxaca (GSC Clicks)</h4>'
            + '<p class="text-[11px] font-mono bg-slate-50 border border-slate-200 rounded-lg p-2 break-words">' + b.escapeHtml(ko.formula || '') + '</p>'
            + '<div class="overflow-x-auto max-w-full"><table class="w-full text-[11px] text-left min-w-[540px]">'
            + '<thead class="text-[10px] uppercase text-slate-500 border-b border-slate-200"><tr><th class="py-1.5 pr-2">Impresi Cur/Prev</th><th class="py-1.5 px-2">Klik Cur/Prev</th><th class="py-1.5 px-2">CTR Cur/Prev</th><th class="py-1.5 px-2 text-right">Efek Pasar</th><th class="py-1.5 px-2 text-right">Efek CTR/Rank</th><th class="py-1.5 pl-2 text-right">Residu</th></tr></thead>'
            + '<tbody><tr><td class="py-1.5 pr-2 font-mono">' + fmtNum(ko.impressions_cur) + ' / ' + fmtNum(ko.impressions_prev) + '</td>'
            + '<td class="py-1.5 px-2 font-mono">' + fmtNum(ko.clicks_cur) + ' / ' + fmtNum(ko.clicks_prev) + '</td>'
            + '<td class="py-1.5 px-2 font-mono">' + (ko.ctr_cur_pct || 0) + '% / ' + (ko.ctr_prev_pct || 0) + '%</td>'
            + '<td class="py-1.5 px-2 text-right font-mono font-bold">' + (ko.demand_effect >= 0 ? '+' : '') + (ko.demand_effect || 0) + '</td>'
            + '<td class="py-1.5 px-2 text-right font-mono font-bold">' + (ko.ctr_rank_effect >= 0 ? '+' : '') + (ko.ctr_rank_effect || 0) + '</td>'
            + '<td class="py-1.5 pl-2 text-right font-mono">' + (ko.identity_residual || 0) + '</td></tr></tbody></table></div>'
            + '</div>';

        // Section 2: MAD strata & Content Decay
        const ga4St = (ad.ga4_mad && ad.ga4_mad.strata) || {};
        const guarded = (ad.gsc_h2_guarded_dates || []).join(', ') || 'Tidak ada';
        html += '<div class="space-y-2 min-w-0">'
            + '<h4 class="font-extrabold text-slate-900">B. Bukti Statistik Anomali Modified Z-Score (MAD Strata) &amp; Content Decay</h4>'
            + '<p class="text-[11px] font-mono bg-slate-50 border border-slate-200 rounded-lg p-2 break-words">' + b.escapeHtml((ad.ga4_mad && ad.ga4_mad.formula) || '') + ' | GSC H-2 Guarded: ' + b.escapeHtml(guarded) + '</p>'
            + '<div class="grid sm:grid-cols-2 gap-2 text-[11px]">'
            + '<div class="p-2 rounded-lg bg-slate-50 border border-slate-200"><strong>Hari Kerja (GA4):</strong> N=' + ((ga4St.weekday && ga4St.weekday.n) || 0) + ', Median=' + ((ga4St.weekday && ga4St.weekday.median) || 0) + ', MAD=' + ((ga4St.weekday && ga4St.weekday.mad) || 0) + ', &sigma;_min=' + ((ga4St.weekday && ga4St.weekday.sigma_min) || 0) + '</div>'
            + '<div class="p-2 rounded-lg bg-slate-50 border border-slate-200"><strong>Akhir Pekan (GA4):</strong> N=' + ((ga4St.weekend && ga4St.weekend.n) || 0) + ', Median=' + ((ga4St.weekend && ga4St.weekend.median) || 0) + ', MAD=' + ((ga4St.weekend && ga4St.weekend.mad) || 0) + ', &sigma;_min=' + ((ga4St.weekend && ga4St.weekend.sigma_min) || 0) + '</div>'
            + '</div>';
        if ((ad.content_decay || []).length > 0) {
            html += '<div class="overflow-x-auto max-w-full"><table class="w-full text-[11px] text-left min-w-[500px]"><thead class="text-[10px] uppercase text-slate-500 border-b border-slate-200"><tr><th class="py-1 pr-2">Halaman</th><th class="py-1 px-2 text-right">W1</th><th class="py-1 px-2 text-right">W2</th><th class="py-1 px-2 text-right">W3</th><th class="py-1 px-2 text-right">Turun</th><th class="py-1 pl-2 text-right">Pos W1&rarr;W3</th></tr></thead><tbody>'
                + ad.content_decay.map(function (cd) {
                    return '<tr><td class="py-1 pr-2 font-mono break-all">' + b.escapeHtml(cd.page_path) + '</td><td class="py-1 px-2 text-right font-mono">' + cd.imp_w1 + '</td><td class="py-1 px-2 text-right font-mono">' + cd.imp_w2 + '</td><td class="py-1 px-2 text-right font-mono">' + cd.imp_w3 + '</td><td class="py-1 px-2 text-right font-mono text-rose-700">-' + cd.drop_pct + '%</td><td class="py-1 pl-2 text-right font-mono">' + cd.pos_w1 + '&rarr;' + cd.pos_w3 + '</td></tr>';
                }).join('') + '</tbody></table></div>';
        }
        html += '</div>';

        // Section 3: Damped Holt 14d forecast proof
        html += '<div class="space-y-2 min-w-0">'
            + '<h4 class="font-extrabold text-slate-900">C. Parameter Proyeksi 14 Hari Damped Holt Seasonal</h4>'
            + '<p class="text-[11px] font-mono bg-slate-50 border border-slate-200 rounded-lg p-2 break-words">Status=' + b.escapeHtml(fc.status || '-') + ' | N=' + (fc.n_days || 0) + ' | &alpha;=' + (fp.alpha || 0.35) + ' | &beta;=' + (fp.beta || 0.15) + ' | &phi;=' + (fp.phi || 0.90)
            + (fp.rmse !== undefined ? (' | RMSE=' + fp.rmse + ' | MAD_res=' + fp.mad_residual + ' | &sigma;&#770;_e=' + fp.sigma_e) : '') + '</p>';
        if (fc.status === 'ok' && Array.isArray(fc.forecast) && fc.forecast.length > 0) {
            html += '<div class="overflow-x-auto max-w-full"><table class="w-full text-[11px] text-left min-w-[440px]"><thead class="text-[10px] uppercase text-slate-500 border-b border-slate-200"><tr><th class="py-1 pr-2">Tanggal</th><th class="py-1 px-2">h</th><th class="py-1 px-2 text-right">Prediksi</th><th class="py-1 px-2 text-right">Bawah 80%</th><th class="py-1 pl-2 text-right">Atas 80%</th></tr></thead><tbody>'
                + fc.forecast.map(function (fr) {
                    return '<tr><td class="py-1 pr-2 font-mono">' + b.escapeHtml(fr.date) + '</td><td class="py-1 px-2 font-mono">+' + fr.h + '</td><td class="py-1 px-2 text-right font-mono font-bold">' + fr.point + '</td><td class="py-1 px-2 text-right font-mono">' + fr.lower_80 + '</td><td class="py-1 pl-2 text-right font-mono">' + fr.upper_80 + '</td></tr>';
                }).join('') + '</tbody></table></div>';
        }
        html += '</div>';

        // Section 4: Health Score & Sibling Read-Only Sources
        const stRows = Object.keys(st).map(function (k) {
            const s = st[k];
            const ok = s.status === 'available';
            return '<span class="px-2 py-0.5 rounded border text-[10px] font-mono ' + (ok ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-100 border-slate-200 text-slate-600') + '">' + b.escapeHtml(getScopeLabel(k)) + ': ' + b.escapeHtml(s.status) + '</span>';
        }).join(' ');
        html += '<div class="space-y-2 min-w-0">'
            + '<h4 class="font-extrabold text-slate-900">D. Rincian Skor Kesehatan &amp; Sumber Read-Only Lintas-Database</h4>'
            + '<div class="flex flex-wrap gap-1.5">' + (stRows || '<span class="text-slate-400 text-[11px]">-</span>') + '</div>'
            + '<p class="text-[10px] font-mono text-slate-500 break-words">' + b.escapeHtml(hs.formula || '') + '</p>'
            + '<div class="overflow-x-auto max-w-full"><table class="w-full text-[11px] text-left min-w-[500px]"><thead class="text-[10px] uppercase text-slate-500 border-b border-slate-200"><tr><th class="py-1 pr-2">Subfolder</th><th class="py-1 px-2 text-right">Skor</th><th class="py-1 px-2 text-right">Momentum (30%)</th><th class="py-1 px-2 text-right">CTR (25%)</th><th class="py-1 px-2 text-right">Aksi (25%)</th><th class="py-1 pl-2 text-right">Stabilitas (20%)</th></tr></thead><tbody>'
            + (hs.by_property || []).map(function (hp) {
                return '<tr><td class="py-1 pr-2 font-bold">' + b.escapeHtml(hp.label) + '</td><td class="py-1 px-2 text-right font-mono font-bold">' + hp.score + '</td><td class="py-1 px-2 text-right font-mono">' + hp.momentum + '</td><td class="py-1 px-2 text-right font-mono">' + hp.serp_ctr + '</td><td class="py-1 px-2 text-right font-mono">' + hp.engagement_action + '</td><td class="py-1 pl-2 text-right font-mono">' + hp.stability + '</td></tr>';
            }).join('') + '</tbody></table></div>'
            + '</div>';

        // Section 5: TeknoAnalyticSystem (TAS v10.0) White-Box Formulas Proof
        const tas = hubState.dashboard && hubState.dashboard.tas ? hubState.dashboard.tas : null;
        if (tas && Array.isArray(tas.formulas_catalog)) {
            html += '<div class="space-y-2 min-w-0 pt-2 border-t border-slate-200">'
                + '<h4 class="font-extrabold text-slate-900">E. Spesifikasi Rumus White-Box TeknoAnalyticSystem (TAS v10.0)</h4>'
                + '<div class="overflow-x-auto max-w-full"><table class="w-full text-[11px] text-left min-w-[500px]"><thead class="text-[10px] uppercase text-slate-500 border-b border-slate-200"><tr><th class="py-1 pr-2">Komponen</th><th class="py-1 px-2">Rumus Deterministik</th><th class="py-1 pl-2">Tata Kelola</th></tr></thead><tbody>'
                + tas.formulas_catalog.map(function (fcRow) {
                    return '<tr><td class="py-1.5 pr-2 font-bold text-slate-900">' + b.escapeHtml(fcRow.metric) + '</td><td class="py-1.5 px-2 font-mono text-[10px] break-all">' + b.escapeHtml(fcRow.formula) + '</td><td class="py-1.5 pl-2 text-slate-600">' + b.escapeHtml(fcRow.note) + '</td></tr>';
                }).join('') + '</tbody></table></div>'
                + '</div>';
        }

        box.innerHTML = html;
    }

    function renderKeywordsView() {
        const b = B();
        const d = hubState.dashboard;
        if (!b || !d) return;
        const thead = document.getElementById('hub-kw-thead');
        const tbody = document.getElementById('hub-kw-tbody');
        const chipsWrap = document.getElementById('hub-kw-filter-chips');
        if (!thead || !tbody) return;

        const q = hubState.kwSearch.toLowerCase().trim();
        if (chipsWrap) chipsWrap.classList.toggle('hidden', hubState.kwTab !== 'queries');

        if (hubState.kwTab === 'pages') {
            thead.innerHTML = '<tr><th class="py-2 pr-2">Halaman</th><th class="py-2 px-2 text-right">Impresi</th><th class="py-2 px-2 text-right">Klik</th><th class="py-2 px-2 text-right">CTR</th><th class="py-2 px-2 text-right">Pos</th><th class="py-2 px-2 text-right">Views GA4</th><th class="py-2 pl-2 text-right">Aksi</th></tr>';
            const rows = (d.top_pages || []).filter(function (p) {
                return q === '' || String(p.page_path).toLowerCase().indexOf(q) !== -1 || String(p.property_id).toLowerCase().indexOf(q) !== -1;
            });
            tbody.innerHTML = rows.map(function (p) {
                return '<tr class="hover:bg-slate-50">'
                    + '<td class="py-2 pr-2"><span class="font-mono font-bold text-slate-900 break-all">' + b.escapeHtml(p.page_path) + '</span><span class="block text-[10px] text-slate-400">' + b.escapeHtml(getScopeLabel(p.property_id)) + '</span></td>'
                    + '<td class="py-2 px-2 text-right font-mono">' + fmtNum(p.gsc_impressions) + '</td>'
                    + '<td class="py-2 px-2 text-right font-mono font-bold text-[#d9141d]">' + fmtNum(p.gsc_clicks) + '</td>'
                    + '<td class="py-2 px-2 text-right font-mono">' + p.gsc_ctr + '%</td>'
                    + '<td class="py-2 px-2 text-right font-mono">' + p.gsc_avg_position + '</td>'
                    + '<td class="py-2 px-2 text-right font-mono text-sky-700">' + fmtNum(p.ga4_pageviews) + '</td>'
                    + '<td class="py-2 pl-2 text-right"><button type="button" data-hub-jump-seo="' + b.escapeHtml(p.property_id) + '" data-hub-jump-path="' + b.escapeHtml(p.page_path) + '" class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-[#d9141d] text-white text-[10px] font-bold whitespace-nowrap">Optimasi SEO &rarr;</button></td>'
                    + '</tr>';
            }).join('') || '<tr><td colspan="7" class="py-6 text-center text-slate-400">Belum ada data halaman.</td></tr>';
            return;
        }

        thead.innerHTML = '<tr><th class="py-2 pr-2">Kata Kunci Google</th><th class="py-2 px-2">Halaman</th><th class="py-2 px-2 text-right">Impresi</th><th class="py-2 px-2 text-right">Klik</th><th class="py-2 px-2 text-right">CTR</th><th class="py-2 px-2 text-right">Pos</th><th class="py-2 pl-2">Label</th></tr>';
        const rows = (d.top_keywords || []).filter(function (kw) {
            if (hubState.kwFilter !== 'all' && (!Array.isArray(kw.flags) || kw.flags.indexOf(hubState.kwFilter) === -1)) return false;
            return q === '' || String(kw.query_text).toLowerCase().indexOf(q) !== -1 || String(kw.page_path).toLowerCase().indexOf(q) !== -1;
        });
        tbody.innerHTML = rows.map(function (kw) {
            const flagBadges = (kw.flags || []).map(function (f) {
                const cls = f === 'striking_distance' ? 'bg-amber-50 text-amber-900 border-amber-200'
                    : (f === 'low_ctr' ? 'bg-red-50 text-red-700 border-red-200'
                        : (f === 'rising' ? 'bg-sky-50 text-sky-900 border-sky-200' : 'bg-slate-100 text-slate-700 border-slate-200'));
                const lbl = f === 'striking_distance' ? 'Pos 4–20' : (f === 'low_ctr' ? 'CTR Rendah' : (f === 'rising' ? 'Rising' : 'Bentrok'));
                return '<span class="px-1.5 py-0.5 rounded border text-[9px] font-bold ' + cls + '">' + lbl + '</span>';
            }).join(' ');
            return '<tr class="hover:bg-slate-50">'
                + '<td class="py-2 pr-2 font-bold text-slate-900">' + b.escapeHtml(kw.query_text) + '</td>'
                + '<td class="py-2 px-2 font-mono text-[11px] text-slate-600 break-all">' + b.escapeHtml(kw.page_path) + '</td>'
                + '<td class="py-2 px-2 text-right font-mono">' + fmtNum(kw.impressions) + '</td>'
                + '<td class="py-2 px-2 text-right font-mono font-bold text-[#d9141d]">' + fmtNum(kw.clicks) + '</td>'
                + '<td class="py-2 px-2 text-right font-mono">' + kw.ctr + '%</td>'
                + '<td class="py-2 px-2 text-right font-mono">' + kw.avg_position + '</td>'
                + '<td class="py-2 pl-2"><div class="flex flex-wrap gap-1">' + (flagBadges || '&mdash;') + '</div></td>'
                + '</tr>';
        }).join('') || '<tr><td colspan="7" class="py-6 text-center text-slate-400">Belum ada kata kunci GSC sesuai filter.</td></tr>';
    }

    /* ------------------------------------------------------------------------
     * SEO CMS (PHASE 9B & 9C)
     * ------------------------------------------------------------------------ */
    async function loadSeoPages() {
        const b = B();
        if (!b || !hubState.seoProperty) return;
        renderScopePills();
        try {
            const res = await apiGetQuery('seo_pages_list', { property_id: hubState.seoProperty });
            hubState.seoPages = res.pages || [];
            renderSeoPagesList();
            if (!hubState.selectedPageKey && hubState.seoPages.length > 0) {
                await selectSeoPage(hubState.seoPages[0].page_key);
            }
        } catch (err) {
            b.showToast(err.message, true);
        }
    }

    function renderSeoPagesList() {
        const b = B();
        const box = document.getElementById('seo-pages-list');
        const cnt = document.getElementById('seo-page-count-badge');
        if (!box || !b) return;
        const q = hubState.seoSearch.toLowerCase().trim();
        const filtered = hubState.seoPages.filter(function (p) {
            return q === '' || String(p.url_path).toLowerCase().indexOf(q) !== -1 || String(p.baseline_title).toLowerCase().indexOf(q) !== -1;
        });
        if (cnt) cnt.textContent = String(filtered.length);
        box.innerHTML = filtered.map(function (p) {
            const act = p.page_key === hubState.selectedPageKey;
            const stBadge = p.status === 'published'
                ? '<span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-800 border border-sky-200 text-[9px] font-bold">Override Aktif</span>'
                : (p.status === 'draft' ? '<span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[9px] font-bold">Draf</span>' : '');
            return '<button type="button" data-seo-select-page="' + b.escapeHtml(p.page_key) + '" class="w-full text-left p-2.5 rounded-xl border transition-colors '
                + (act ? 'bg-red-50/70 border-[#d9141d]/50' : 'bg-slate-50 border-slate-200 hover:bg-slate-100') + '">'
                + '<span class="block text-xs font-mono font-bold text-slate-900 truncate">' + b.escapeHtml(p.url_path) + '</span>'
                + '<div class="mt-1 flex flex-wrap items-center gap-1">'
                + (Number(p.is_money_page) === 1 ? '<span class="px-1.5 py-0.5 rounded bg-slate-900 text-white text-[9px] font-bold">Utama</span>' : '')
                + stBadge
                + '<span class="text-[10px] text-slate-500 ml-auto">H1: ' + (p.h1_score || 0) + '%</span>'
                + '</div></button>';
        }).join('') || '<p class="text-xs text-slate-400 p-3 text-center">Belum ada halaman di inventaris sitemap.</p>';
    }

    async function selectSeoPage(pageKey) {
        const b = B();
        if (!b || !pageKey) return;
        hubState.selectedPageKey = pageKey;
        renderSeoPagesList();
        try {
            const res = await apiGetQuery('seo_page_detail', { property_id: hubState.seoProperty, page_key: pageKey });
            hubState.selectedPageDetail = res.page;
            hubState.selectedPageRevisions = res.revisions || [];
            fillSeoEditor();
        } catch (err) {
            b.showToast(err.message, true);
        }
    }

    function fillSeoEditor() {
        const b = B();
        const p = hubState.selectedPageDetail;
        if (!b || !p) return;
        const empty = document.getElementById('seo-editor-empty');
        const form = document.getElementById('seo-editor-form');
        const backBar = document.getElementById('seo-mobile-back-bar');
        if (empty) empty.classList.add('hidden');
        if (form) form.classList.remove('hidden');
        if (backBar) backBar.classList.remove('hidden');

        document.getElementById('seo-ed-page-key').value = p.page_key;
        document.getElementById('seo-ed-path').textContent = p.url_path;
        document.getElementById('seo-ed-mode-badge').textContent = p.delivery_mode === 'static_html' ? 'Static HTML (Backup Auto)' : (p.delivery_mode === 'nextjs_rsc' ? 'Next.js 19 RSC Dual-Sync' : 'PHP 8.3 Hook (<0.1ms)');
        document.getElementById('seo-ed-h1-text').textContent = p.detected_h1 || '(Tidak terdeteksi statis)';
        document.getElementById('seo-ed-title').value = p.override_title || p.baseline_title || '';
        document.getElementById('seo-ed-title-en').value = p.override_title_en || p.baseline_title_en || '';
        document.getElementById('seo-ed-title-en-wrap').classList.toggle('hidden', p.property_id !== 'company_profile');
        document.getElementById('seo-ed-desc').value = p.override_description || p.baseline_description || '';
        document.getElementById('seo-ed-og').value = p.override_og_image || '';
        document.getElementById('seo-ed-focus').value = p.focus_query || '';
        document.getElementById('seo-ed-robots').value = p.override_robots || '';
        document.getElementById('seo-ed-note').value = '';

        let faqs = [];
        try { if (p.faq_schema_json) faqs = JSON.parse(p.faq_schema_json) || []; } catch (_ignore) {}
        hubState.faqDraftItems = Array.isArray(faqs) ? faqs : [];
        renderFaqInputs();

        const canPub = Boolean(b.state.permissions && b.state.permissions.can_publish_seo);
        const canDraft = Boolean(b.state.permissions && b.state.permissions.can_edit_seo_draft);
        const btnPub = document.getElementById('btn-seo-publish');
        const btnDraft = document.getElementById('btn-seo-save-draft');
        if (btnPub) btnPub.classList.toggle('hidden', !canPub);
        if (btnDraft) btnDraft.classList.toggle('hidden', !canDraft);

        updateSerpPreview();
        renderSeoRevisions();
    }

    function updateSerpPreview() {
        const p = hubState.selectedPageDetail;
        const titleEl = document.getElementById('seo-ed-title');
        const descEl = document.getElementById('seo-ed-desc');
        if (!p || !titleEl || !descEl) return;
        const t = titleEl.value || p.baseline_title || '';
        const d = descEl.value || p.baseline_description || '';
        const tPx = estimateSerpPx(t, true);
        const dPx = estimateSerpPx(d, false);
        document.getElementById('serp-prev-url').textContent = 'https://teknotama.com' + p.url_path;
        document.getElementById('serp-prev-title').textContent = t || '(Kosong)';
        document.getElementById('serp-prev-desc').textContent = d || '(Kosong)';
        document.getElementById('seo-title-meter').textContent = t.length + ' char • ' + tPx + '/580px';
        document.getElementById('seo-desc-meter').textContent = d.length + ' char • ' + dPx + '/920px';
        document.getElementById('seo-title-meter').className = 'text-[10px] font-mono ' + (tPx > 580 || t.length > 60 ? 'text-[#d9141d] font-bold' : 'text-emerald-700');
        document.getElementById('seo-desc-meter').className = 'text-[10px] font-mono ' + (dPx > 920 || d.length > 160 ? 'text-amber-700 font-bold' : 'text-emerald-700');
        const prevBox = document.getElementById('seo-serp-preview-box');
        if (prevBox) {
            prevBox.className = hubState.serpDevice === 'mobile'
                ? 'p-3 rounded-xl bg-white border border-slate-200 space-y-0.5 max-w-[340px]'
                : 'p-3 rounded-xl bg-white border border-slate-200 space-y-0.5 max-w-[600px]';
        }
        const h1Score = (p.metrics && typeof p.metrics.h1_score === 'number') ? p.metrics.h1_score : 0;
        const h1Badge = document.getElementById('seo-ed-h1-badge');
        if (h1Badge) {
            h1Badge.textContent = 'Selaras H1: ' + h1Score + '/100';
            h1Badge.className = 'px-2.5 py-1 rounded-full text-[10px] font-bold border ' + (h1Score >= 40 ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-900');
        }
    }

    function renderFaqInputs() {
        const b = B();
        const box = document.getElementById('seo-faq-items-box');
        if (!box || !b) return;
        if (hubState.faqDraftItems.length === 0) {
            box.innerHTML = '<p class="text-[11px] text-slate-400">Belum ada FAQ tambahan.</p>';
            return;
        }
        box.innerHTML = hubState.faqDraftItems.map(function (it, idx) {
            return '<div class="p-2.5 rounded-xl bg-white border border-slate-200 space-y-1.5">'
                + '<div class="flex items-center justify-between gap-2"><span class="text-[10px] font-bold text-slate-500">FAQ #' + (idx + 1) + '</span>'
                + '<button type="button" data-seo-remove-faq="' + idx + '" class="text-[10px] font-bold text-red-700 hover:underline">Hapus</button></div>'
                + '<input type="text" data-faq-q="' + idx + '" value="' + b.escapeHtml(it.q || '') + '" placeholder="Pertanyaan..." class="w-full px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs">'
                + '<textarea rows="2" data-faq-a="' + idx + '" placeholder="Jawaban akurat..." class="w-full px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs">' + b.escapeHtml(it.a || '') + '</textarea>'
                + '</div>';
        }).join('');
    }

    function collectSeoPayload() {
        const faqItems = [];
        document.querySelectorAll('#seo-faq-items-box [data-faq-q]').forEach(function (qEl) {
            const idx = qEl.getAttribute('data-faq-q');
            const aEl = document.querySelector('#seo-faq-items-box [data-faq-a="' + idx + '"]');
            const qVal = qEl.value.trim();
            const aVal = aEl ? aEl.value.trim() : '';
            if (qVal !== '' || aVal !== '') faqItems.push({ q: qVal, a: aVal });
        });
        return {
            property_id: hubState.seoProperty,
            page_key: document.getElementById('seo-ed-page-key').value,
            override_title: document.getElementById('seo-ed-title').value.trim(),
            override_title_en: document.getElementById('seo-ed-title-en').value.trim(),
            override_description: document.getElementById('seo-ed-desc').value.trim(),
            override_og_image: document.getElementById('seo-ed-og').value.trim(),
            override_robots: document.getElementById('seo-ed-robots').value,
            focus_query: document.getElementById('seo-ed-focus').value.trim(),
            note: document.getElementById('seo-ed-note').value.trim(),
            faq_items: faqItems
        };
    }

    function renderSeoRevisions() {
        const b = B();
        const box = document.getElementById('seo-revisions-list');
        if (!box || !b) return;
        const canPub = Boolean(b.state.permissions && b.state.permissions.can_publish_seo);
        if (!hubState.selectedPageRevisions || hubState.selectedPageRevisions.length === 0) {
            box.innerHTML = '<p class="text-slate-400">Belum ada riwayat perubahan pada halaman ini.</p>';
            return;
        }
        box.innerHTML = hubState.selectedPageRevisions.map(function (rv) {
            return '<div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-2">'
                + '<div class="min-w-0">'
                + '<span class="font-bold text-slate-900">Rev #' + rv.revision_no + ' &bull; ' + b.escapeHtml(rv.action_type) + '</span>'
                + '<span class="block text-[11px] text-slate-600">' + b.escapeHtml(rv.note || '-') + '</span>'
                + '<span class="block text-[10px] text-slate-400">' + b.escapeHtml(rv.created_at) + ' oleh @' + b.escapeHtml(rv.actor_username) + '</span>'
                + '</div>'
                + (canPub && (rv.action_type === 'publish' || rv.action_type === 'experiment_start')
                    ? '<button type="button" data-seo-rollback-id="' + rv.id + '" class="px-2.5 py-1 rounded-lg bg-white hover:bg-amber-50 border border-slate-300 text-slate-800 text-[10px] font-bold">Kembalikan Versi Sebelumnya</button>'
                    : '')
                + '</div>';
        }).join('');
    }

    /* ------------------------------------------------------------------------
     * MULTI-PORTAL HOLIDAY & PROMO BANNER CMS (v9.2)
     * ------------------------------------------------------------------------ */
    const BANNER_THEMES = {
        holiday_purple_gold: {
            ribbonBg: 'linear-gradient(90deg,#1b0b36 0%,#3b1469 50%,#7c183c 100%)',
            ribbonBorder: 'rgba(251,191,36,0.42)',
            cardBg: 'linear-gradient(115deg,#180930 0%,#2a0f4d 58%,#4d1344 100%)',
            overlay: 'linear-gradient(90deg,rgba(20,7,42,0.94) 0%,rgba(28,10,56,0.82) 48%,rgba(28,10,56,0.22) 100%)',
            ctaBg: '#d9141d'
        },
        crimson: {
            ribbonBg: 'linear-gradient(90deg,#090d16 0%,#7f1d1d 55%,#b50e16 100%)',
            ribbonBorder: 'rgba(248,113,113,0.45)',
            cardBg: 'linear-gradient(115deg,#090d16 0%,#3b0d14 60%,#7f1d1d 100%)',
            overlay: 'linear-gradient(90deg,rgba(9,13,22,0.94) 0%,rgba(20,10,16,0.82) 50%,rgba(20,10,16,0.25) 100%)',
            ctaBg: '#d9141d'
        },
        ramadan_emerald: {
            ribbonBg: 'linear-gradient(90deg,#06281e 0%,#065f46 55%,#047857 100%)',
            ribbonBorder: 'rgba(251,191,36,0.4)',
            cardBg: 'linear-gradient(115deg,#04211a 0%,#064e3b 58%,#0f5132 100%)',
            overlay: 'linear-gradient(90deg,rgba(4,33,26,0.94) 0%,rgba(6,78,59,0.82) 50%,rgba(6,78,59,0.25) 100%)',
            ctaBg: '#059669'
        },
        imlek_gold: {
            ribbonBg: 'linear-gradient(90deg,#450a0a 0%,#991b1b 52%,#b45309 100%)',
            ribbonBorder: 'rgba(251,191,36,0.55)',
            cardBg: 'linear-gradient(115deg,#3b0a0a 0%,#7f1d1d 58%,#92400e 100%)',
            overlay: 'linear-gradient(90deg,rgba(59,10,10,0.94) 0%,rgba(127,29,29,0.82) 50%,rgba(127,29,29,0.25) 100%)',
            ctaBg: '#d97706'
        }
    };

    function renderBannerTargetCheckboxes(selectedTargets) {
        const b = B();
        const box = document.getElementById('bn-targets-box');
        if (!b || !box) return;
        const allowed = getAllowedProps();
        const sel = Array.isArray(selectedTargets) ? selectedTargets : [];
        box.innerHTML = allowed.map(function (pid) {
            const chk = sel.indexOf(pid) !== -1 ? ' checked' : '';
            const dis = hubState.bannersCanManage ? '' : ' disabled';
            return '<label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200 font-semibold cursor-pointer">'
                + '<input type="checkbox" name="bn_targets" value="' + b.escapeHtml(pid) + '"' + chk + dis + '> '
                + '<span>' + b.escapeHtml(getScopeLabel(pid)) + '</span></label>';
        }).join('') || '<span class="text-slate-400">Tidak ada properti tersedia.</span>';
    }

    function updateBannerPreview() {
        const themeKey = (document.getElementById('bn-theme') || {}).value || 'holiday_purple_gold';
        const th = BANNER_THEMES[themeKey] || BANNER_THEMES.holiday_purple_gold;
        const ribEl = document.getElementById('banner-preview-ribbon');
        const cardEl = document.getElementById('banner-preview-card');
        const ovEl = document.getElementById('banner-prev-ov');
        const imgEl = document.getElementById('banner-prev-img');
        const badgeEl = document.getElementById('banner-prev-badge');
        const titleEl = document.getElementById('banner-prev-title');
        const msgEl = document.getElementById('banner-prev-msg');
        const ctaEl = document.getElementById('banner-prev-cta');
        const val = function (id) { const el = document.getElementById(id); return el ? el.value.trim() : ''; };

        if (ribEl) {
            ribEl.style.background = th.ribbonBg;
            ribEl.style.borderColor = th.ribbonBorder;
            ribEl.textContent = '\u2728 ' + (val('bn-ribbon-id') || val('bn-title-id') || 'Pratinjau Pita Pengumuman');
            ribEl.classList.toggle('opacity-40', !(document.getElementById('bn-show-ribbon') || {}).checked);
        }
        if (cardEl) {
            cardEl.style.background = th.cardBg;
            cardEl.classList.toggle('opacity-40', !(document.getElementById('bn-show-card') || {}).checked);
        }
        if (ovEl) ovEl.style.background = th.overlay;
        const imgUrl = val('bn-image-url');
        if (imgEl) {
            if (/^\/assets\/banners\/[a-zA-Z0-9._\-]+\.(?:webp|jpe?g|png)$/i.test(imgUrl)) {
                imgEl.src = imgUrl;
                imgEl.classList.remove('hidden');
            } else {
                imgEl.classList.add('hidden');
            }
        }
        if (badgeEl) badgeEl.textContent = val('bn-badge-id') || 'PT Teknotama Prakarsa Mulia';
        if (titleEl) titleEl.textContent = val('bn-title-id') || 'Judul Banner';
        if (msgEl) msgEl.textContent = val('bn-msg-id') || 'Pesan ucapan tampil di sini...';
        const ctaTxt = val('bn-cta-id');
        if (ctaEl) {
            ctaEl.textContent = ctaTxt;
            ctaEl.style.background = th.ctaBg;
            ctaEl.classList.toggle('hidden', !ctaTxt);
        }
    }

    function fillBannerForm(bn) {
        const setVal = function (id, v) { const el = document.getElementById(id); if (el) el.value = v || ''; };
        const setChk = function (id, v) { const el = document.getElementById(id); if (el) el.checked = Boolean(v); };
        const isNew = !bn;
        const allowed = getAllowedProps();
        hubState.editingBannerId = isNew ? '' : String(bn.id || '');
        setVal('bn-id', hubState.editingBannerId);
        setChk('bn-enabled', isNew ? true : bn.enabled);
        setChk('bn-show-ribbon', isNew ? true : bn.show_ribbon);
        setChk('bn-show-card', isNew ? true : bn.show_hero_card);
        setChk('bn-dismissible', isNew ? true : bn.dismissible);
        setVal('bn-theme', isNew ? 'holiday_purple_gold' : (bn.theme || 'holiday_purple_gold'));
        setVal('bn-start', isNew ? new Date().toISOString().slice(0, 10) : (bn.start_date || ''));
        setVal('bn-end', isNew ? '' : (bn.end_date || ''));
        setVal('bn-image-url', isNew ? '/assets/banners/natal-2026-teknotama.webp' : (bn.image_url || ''));
        setVal('bn-badge-id', isNew ? 'PT Teknotama Prakarsa Mulia' : (bn.badge_id || ''));
        setVal('bn-badge-en', isNew ? 'PT Teknotama Prakarsa Mulia' : (bn.badge_en || ''));
        setVal('bn-title-id', isNew ? '' : (bn.title_id || ''));
        setVal('bn-title-en', isNew ? '' : (bn.title_en || ''));
        setVal('bn-ribbon-id', isNew ? '' : (bn.ribbon_id || ''));
        setVal('bn-ribbon-en', isNew ? '' : (bn.ribbon_en || ''));
        setVal('bn-msg-id', isNew ? '' : (bn.message_id || ''));
        setVal('bn-msg-en', isNew ? '' : (bn.message_en || ''));
        setVal('bn-cta-id', isNew ? '' : (bn.cta_label_id || ''));
        setVal('bn-cta-en', isNew ? '' : (bn.cta_label_en || ''));
        setVal('bn-cta-url', isNew ? '' : (bn.cta_url || ''));
        renderBannerTargetCheckboxes(isNew ? (allowed.length ? [allowed[0]] : []) : (bn.targets || []));

        const delBtn = document.getElementById('btn-banner-delete');
        const saveBtn = document.getElementById('btn-banner-save');
        const permBadge = document.getElementById('banner-perm-badge');
        const heading = document.getElementById('banner-form-heading');
        if (heading) heading.textContent = isNew ? 'Buat Banner Baru' : ('Edit Banner: ' + (bn.title_id || bn.id));
        if (delBtn) delBtn.classList.toggle('hidden', isNew || !hubState.bannersCanManage);
        if (saveBtn) saveBtn.classList.toggle('hidden', !hubState.bannersCanManage);
        if (permBadge) permBadge.classList.toggle('hidden', hubState.bannersCanManage);
        updateBannerPreview();
    }

    function renderBannersList() {
        const b = B();
        const box = document.getElementById('banner-list-box');
        if (!b || !box) return;
        const list = hubState.bannersList || [];
        if (list.length === 0) {
            box.innerHTML = '<p class="text-slate-400 p-2 text-center">Belum ada banner untuk properti Anda.</p>';
            return;
        }
        box.innerHTML = list.map(function (bn) {
            const act = bn.id === hubState.editingBannerId;
            const stCls = bn.enabled ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200';
            const tLbls = (bn.targets || []).map(getScopeLabel).join(', ');
            return '<button type="button" data-bn-select="' + b.escapeHtml(bn.id) + '" class="w-full text-left p-2.5 rounded-xl border transition-colors '
                + (act ? 'bg-red-50/70 border-[#d9141d]/50' : 'bg-slate-50 border-slate-200 hover:bg-slate-100') + '">'
                + '<div class="flex items-center justify-between gap-1.5">'
                + '<span class="font-bold text-slate-900 truncate">' + b.escapeHtml(bn.title_id || bn.id) + '</span>'
                + '<span class="px-1.5 py-0.5 rounded border text-[9px] font-bold flex-shrink-0 ' + stCls + '">' + (bn.enabled ? 'AKTIF' : 'OFF') + '</span>'
                + '</div>'
                + '<span class="block text-[10px] text-slate-500 mt-0.5 truncate">' + b.escapeHtml(tLbls) + '</span>'
                + '<span class="block text-[10px] font-mono text-slate-400">' + b.escapeHtml((bn.start_date || '∞') + ' s.d. ' + (bn.end_date || '∞')) + '</span>'
                + '</button>';
        }).join('');
    }

    async function loadBanners() {
        const b = B();
        if (!b || !b.state.workspace || !b.state.workspace.can_access_hub) return;
        try {
            const res = await apiGetQuery('banner_list', {});
            hubState.bannersList = res.banners || [];
            hubState.bannersCanManage = Boolean(res.can_manage);
            const newBtn = document.getElementById('btn-banner-new');
            if (newBtn) newBtn.classList.toggle('hidden', !hubState.bannersCanManage);
            renderBannersList();
            const activeItem = hubState.bannersList.find(function (x) { return x.id === hubState.editingBannerId; }) || hubState.bannersList[0] || null;
            fillBannerForm(activeItem);
        } catch (err) {
            b.showToast(err.message, true);
        }
    }

    function setSeoSubTab(tab) {
        hubState.seoSubTab = tab === 'banners' ? 'banners' : 'tags';
        const btnT = document.getElementById('btn-seo-subtab-tags');
        const btnB = document.getElementById('btn-seo-subtab-banners');
        const pT = document.getElementById('seo-panel-tags');
        const pB = document.getElementById('seo-panel-banners');
        if (btnT) btnT.className = hubState.seoSubTab === 'tags' ? 'px-3 py-1.5 rounded-lg bg-[#090d16] text-white text-xs font-bold' : 'px-3 py-1.5 rounded-lg text-slate-700 text-xs font-bold';
        if (btnB) btnB.className = hubState.seoSubTab === 'banners' ? 'px-3 py-1.5 rounded-lg bg-[#090d16] text-white text-xs font-bold' : 'px-3 py-1.5 rounded-lg text-slate-700 text-xs font-bold';
        if (pT) pT.classList.toggle('hidden', hubState.seoSubTab !== 'tags');
        if (pB) pB.classList.toggle('hidden', hubState.seoSubTab !== 'banners');
        if (hubState.seoSubTab === 'banners') loadBanners();
    }

    /* ------------------------------------------------------------------------
     * SMART HITL SEO COPILOT (PHASE 9D)
     * ------------------------------------------------------------------------ */
    async function loadCopilot() {
        const b = B();
        if (!b || !b.state.workspace || !b.state.workspace.can_access_hub) return;
        renderScopePills();
        try {
            const res = await apiGetQuery('copilot_opportunities', { property_id: hubState.selectedProperty });
            hubState.copilotData = res;
            renderCopilot();
        } catch (err) {
            b.showToast(err.message, true);
        }
    }

    function renderCopilot() {
        const b = B();
        const c = hubState.copilotData;
        if (!b || !c) return;
        const canPub = Boolean(b.state.permissions && b.state.permissions.can_publish_seo);

        const sBox = document.getElementById('cop-striking-list');
        if (sBox) {
            const list = c.striking_distance || [];
            sBox.innerHTML = list.map(function (it) {
                return '<div class="tkt-card rounded-2xl p-4 space-y-2.5 min-w-0">'
                    + '<div class="flex flex-wrap items-start justify-between gap-2">'
                    + '<div class="min-w-0">'
                    + '<span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-900 text-[10px] font-bold">' + b.escapeHtml(getScopeLabel(it.property_id)) + ' &bull; Pos ' + it.avg_position + ' &bull; +' + it.upside_clicks + ' potensi klik</span>'
                    + '<h4 class="text-sm font-extrabold text-slate-950 mt-1 break-words">&ldquo;' + b.escapeHtml(it.query_text) + '&rdquo;</h4>'
                    + '<span class="block text-[11px] font-mono text-slate-500 break-all">' + b.escapeHtml(it.page_path) + ' &bull; Imp: ' + fmtNum(it.impressions) + ' &bull; CTR: ' + it.ctr + '% (Target: ' + it.expected_ctr + '%)</span>'
                    + '</div>'
                    + '<button type="button" data-cop-gen-ctr="1" data-prop="' + b.escapeHtml(it.property_id) + '" data-page-key="' + b.escapeHtml(it.page_key) + '" data-query="' + b.escapeHtml(it.query_text) + '" class="px-3 py-1.5 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-[11px] font-bold flex-shrink-0">Buat Saran AI</button>'
                    + '</div>'
                    + '<div id="cop-sugg-' + b.escapeHtml(it.page_key) + '" class="hidden space-y-2 pt-2 border-t border-slate-100"></div>'
                    + '</div>';
            }).join('') || '<div class="tkt-card rounded-2xl p-6 text-center text-slate-500">Belum ada query posisi 4–20 ber-CTR rendah pada periode ini. Hubungkan Google Search Console atau tunggu data 28 hari terisi.</div>';
        }

        const eBody = document.getElementById('cop-experiments-tbody');
        if (eBody) {
            const exps = c.experiments || [];
            eBody.innerHTML = exps.map(function (ex) {
                const vCls = ex.verdict === 'winner' ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : (ex.verdict === 'negative' ? 'bg-red-50 text-red-700 border-red-200'
                        : (ex.verdict === 'reverted' ? 'bg-slate-200 text-slate-600 border-slate-300' : 'bg-sky-50 text-sky-800 border-sky-200'));
                return '<tr>'
                    + '<td class="py-2 pr-2"><span class="font-bold text-slate-900 block">&ldquo;' + b.escapeHtml(ex.target_query) + '&rdquo;</span><span class="font-mono text-[10px] text-slate-500">' + b.escapeHtml(ex.url_path || ex.property_id) + '</span></td>'
                    + '<td class="py-2 px-2 font-mono text-[11px]">' + fmtNum(ex.pre_14d_clicks) + ' klik (' + ex.pre_14d_ctr + '%)</td>'
                    + '<td class="py-2 px-2 font-mono text-[11px]">' + fmtNum(ex.post_14d_clicks) + ' klik (' + ex.post_14d_ctr + '%)</td>'
                    + '<td class="py-2 px-2"><span class="px-2 py-0.5 rounded-full border text-[10px] font-bold uppercase ' + vCls + '">' + b.escapeHtml(ex.verdict) + '</span></td>'
                    + '<td class="py-2 pl-2 text-right">' + (canPub && ex.verdict !== 'reverted' ? '<button type="button" data-cop-revert-exp="' + ex.id + '" data-prop="' + b.escapeHtml(ex.property_id) + '" class="px-2.5 py-1 rounded-lg bg-white hover:bg-red-50 border border-slate-300 text-red-700 text-[10px] font-bold">Kembalikan</button>' : '&mdash;') + '</td>'
                    + '</tr>';
            }).join('') || '<tr><td colspan="5" class="py-5 text-center text-slate-400">Belum ada eksperimen CTR 14-hari aktif.</td></tr>';
        }

        const tBox = document.getElementById('cop-trends-list');
        if (tBox) {
            const tr = c.trends || [];
            tBox.innerHTML = tr.map(function (t) {
                return '<div class="tkt-card rounded-2xl p-4 flex flex-col justify-between gap-2">'
                    + '<div>'
                    + '<span class="px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-900 text-[10px] font-bold">' + b.escapeHtml(getScopeLabel(t.property_id)) + ' &bull; ' + (t.source === 'google_trends_id' ? 'Google Trends ID' : ('GSC +' + t.growth_pct + '%')) + '</span>'
                    + '<h4 class="text-sm font-extrabold text-slate-950 mt-1">' + b.escapeHtml(t.topic) + '</h4>'
                    + (t.page_path ? '<span class="block text-[10px] font-mono text-slate-500">' + b.escapeHtml(t.page_path) + '</span>' : '')
                    + '</div>'
                    + '<button type="button" data-cop-run-trend="1" data-prop="' + b.escapeHtml(t.property_id) + '" data-topic="' + b.escapeHtml(t.topic) + '" class="w-full py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-[11px] font-bold">Buat Paket FAQ &amp; Brief</button>'
                    + '</div>';
            }).join('') || '<div class="md:col-span-2 tkt-card rounded-2xl p-6 text-center text-slate-500">Belum ada sinyal tren baru otomatis. Anda tetap dapat mengetik topik manual di form atas.</div>';
        }
    }

    /* ------------------------------------------------------------------------
     * v10.1 PRODUCT TREND & CATALOG-GAP ROADMAP RADAR (TEKNOGAME & TEKNOTOOLS)
     * ------------------------------------------------------------------------ */
    function getAllowedRadarProps() {
        return getAllowedProps().filter(function (pid) {
            return pid === 'teknogame' || pid === 'teknotools';
        });
    }

    function setCopilotTab(tab) {
        const valid = (tab === 'trends' || tab === 'radar') ? tab : 'ctr';
        hubState.copTab = valid;
        const cTabCtr = document.getElementById('btn-cop-tab-ctr');
        const cTabTr = document.getElementById('btn-cop-tab-trends');
        const cTabRd = document.getElementById('btn-cop-tab-radar');
        const actCls = 'px-3 py-1.5 rounded-lg bg-[#090d16] text-white text-xs font-bold';
        const idleCls = 'px-3 py-1.5 rounded-lg text-slate-700 text-xs font-bold';
        if (cTabCtr) cTabCtr.className = valid === 'ctr' ? actCls : idleCls;
        if (cTabTr) cTabTr.className = valid === 'trends' ? actCls : idleCls;
        if (cTabRd) {
            const hasRadar = getAllowedRadarProps().length > 0;
            cTabRd.className = (valid === 'radar' ? actCls : idleCls) + (hasRadar ? '' : ' hidden');
        }
        const pCtr = document.getElementById('cop-panel-ctr');
        const pTr = document.getElementById('cop-panel-trends');
        const pRd = document.getElementById('cop-panel-radar');
        if (pCtr) pCtr.classList.toggle('hidden', valid !== 'ctr');
        if (pTr) pTr.classList.toggle('hidden', valid !== 'trends');
        if (pRd) pRd.classList.toggle('hidden', valid !== 'radar');
        if (valid === 'radar') {
            loadProductRadar();
        }
    }

    async function loadProductRadar() {
        const b = B();
        if (!b || !b.state.workspace || !b.state.workspace.can_access_hub) return;
        const radarProps = getAllowedRadarProps();
        if (radarProps.length === 0) return;
        if (!hubState.radarProperty || radarProps.indexOf(hubState.radarProperty) === -1) {
            hubState.radarProperty = radarProps[0];
        }
        if (hubState.radarProperty !== 'teknotools' && hubState.radarFilter === 'user_board') {
            hubState.radarFilter = 'all';
        }
        try {
            const res = await apiGetQuery('product_radar_overview', { property_id: hubState.radarProperty });
            hubState.radarData = res;
            renderProductRadar();
        } catch (err) {
            b.showToast(err.message, true);
        }
    }

    function renderRadarSpecBox() {
        const b = B();
        const box = document.getElementById('radar-spec-box');
        if (!b || !box) return;
        const sp = hubState.radarSpec;
        if (!sp || !sp.ok) {
            box.classList.add('hidden');
            box.innerHTML = '';
            return;
        }
        const canEdit = Boolean(b.state.permissions && b.state.permissions.can_edit_seo_draft);
        const gapBadge = sp.gap_type === 'new_gap'
            ? '<span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-bold">Celah Baru — Belum Ada di Katalog</span>'
            : '<span class="px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-900 text-[10px] font-bold">Ekspansi / Mode Baru Katalog</span>';
        const overlapLine = (sp.overlaps && sp.overlaps.length > 0)
            ? '<p class="text-[11px] text-sky-900 bg-sky-50/80 border border-sky-200 rounded-xl px-3 py-2 break-words"><strong>Produk Aktif Terkait:</strong> '
                + sp.overlaps.map(function (o) { return b.escapeHtml(o.name) + ' (<code class="font-mono">' + b.escapeHtml(o.url_path) + '</code>)'; }).join(', ')
                + '</p>'
            : '';

        box.classList.remove('hidden');
        box.innerHTML = '<div class="flex flex-wrap items-start justify-between gap-2 min-w-0">'
            + '<div class="space-y-1 min-w-0">'
            + '<div class="flex flex-wrap items-center gap-1.5">'
            + '<span class="px-2 py-0.5 rounded-full bg-slate-900 text-white text-[10px] font-bold">' + b.escapeHtml(sp.spec_type || 'Spesifikasi Produk') + '</span>'
            + gapBadge
            + '<span class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold">' + (sp.cached ? 'Tersimpan Cache 24j (0 Token)' : b.escapeHtml(sp.engine || 'deterministic')) + '</span>'
            + '</div>'
            + '<h4 class="text-sm sm:text-base font-extrabold text-slate-950 break-words">' + b.escapeHtml(sp.idea_title) + '</h4>'
            + '</div>'
            + '<div class="flex flex-wrap items-center gap-1.5 flex-shrink-0">'
            + '<button type="button" id="btn-radar-copy-spec" class="px-3 py-1.5 rounded-xl bg-[#090d16] hover:bg-slate-800 text-white text-[11px] font-bold">Salin Spesifikasi</button>'
            + (canEdit ? '<button type="button" data-radar-regen-spec="1" class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-[11px] font-bold">Buat Ulang</button>' : '')
            + '<button type="button" id="btn-radar-close-spec" class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-bold">Tutup</button>'
            + '</div>'
            + '</div>'
            + overlapLine
            + '<div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 min-w-0">'
            + (sp.sections || []).map(function (sec) {
                return '<div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1 min-w-0">'
                    + '<strong class="block text-[11px] font-extrabold text-slate-900 break-words">' + b.escapeHtml(sec.heading || '') + '</strong>'
                    + '<p class="text-xs text-slate-700 leading-relaxed break-words">' + b.escapeHtml(sec.body || '') + '</p>'
                    + '</div>';
            }).join('')
            + '</div>'
            + ((sp.seo_keywords && sp.seo_keywords.length > 0)
                ? '<div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 min-w-0">'
                    + '<span class="text-[10px] font-extrabold uppercase text-slate-600">Target Keyword SEO Rilis:</span>'
                    + sp.seo_keywords.map(function (kw) {
                        return '<span class="px-2 py-0.5 rounded-lg bg-slate-100 border border-slate-200 font-mono text-[10px] text-slate-800 break-all">' + b.escapeHtml(kw) + '</span>';
                    }).join('')
                    + '</div>'
                : '');
    }

    function renderProductRadar() {
        const b = B();
        const d = hubState.radarData;
        if (!b || !d || !d.ok) return;
        const canEdit = Boolean(b.state.permissions && b.state.permissions.can_edit_seo_draft);
        const radarProps = getAllowedRadarProps();
        const isGame = d.property_id === 'teknogame';
        const sum = d.summary || {};

        const refreshBtn = document.getElementById('btn-radar-refresh');
        if (refreshBtn) refreshBtn.classList.toggle('hidden', !canEdit);
        const customForm = document.getElementById('radar-custom-form');
        if (customForm) customForm.classList.toggle('hidden', !canEdit);
        const customInput = document.getElementById('radar-custom-title');
        if (customInput) {
            customInput.placeholder = isGame
                ? 'Punya ide game HTML5 baru? Ketik konsepnya (mis: Game Parkour Bajigur / Kuis Provinsi Mabar) untuk cek katalog & buat Mini-GDD...'
                : 'Punya ide web tool baru? Ketik konsepnya (mis: Generator Slip Gaji PDF / Kalkulator Diskon Grosir) untuk cek katalog & buat Mini-PRD...';
        }

        const pillBox = document.getElementById('radar-prop-pills');
        if (pillBox) {
            pillBox.innerHTML = radarProps.map(function (pid) {
                const act = pid === d.property_id;
                const lbl = pid === 'teknogame' ? 'TeknoGame (/games/)' : 'TeknoTools (/teknotools/)';
                return '<button type="button" data-radar-prop="' + b.escapeHtml(pid) + '" class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors '
                    + (act ? 'bg-[#090d16] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200') + '">' + b.escapeHtml(lbl) + '</button>';
            }).join('');
        }

        const syncMeta = document.getElementById('radar-sync-meta');
        if (syncMeta) {
            syncMeta.textContent = (d.cached_ext ? 'Cache 12j • ' : 'Segar • ') + (d.generated_at || '-');
        }

        const chipBox = document.getElementById('radar-filter-chips');
        if (chipBox) {
            const chips = [
                { key: 'all', label: 'Semua (' + (d.opportunities || []).length + ')' },
                { key: 'new_gap', label: 'Celah Baru (' + (sum.new_gap_count || 0) + ')' },
                { key: 'expansion', label: 'Ekspansi Katalog (' + (sum.expansion_count || 0) + ')' }
            ];
            if (!isGame) {
                chips.push({ key: 'user_board', label: 'Usulan User (' + (sum.user_backed_ideas || 0) + ')' });
            }
            chipBox.innerHTML = chips.map(function (c) {
                const act = hubState.radarFilter === c.key;
                return '<button type="button" data-radar-filter="' + b.escapeHtml(c.key) + '" class="px-2.5 py-1 rounded-full text-[11px] font-bold transition-colors '
                    + (act ? 'bg-[#090d16] text-white' : 'bg-slate-100 border border-slate-200 text-slate-700 hover:bg-slate-200') + '">' + b.escapeHtml(c.label) + '</button>';
            }).join('');
        }

        const kpiBox = document.getElementById('radar-kpi-grid');
        if (kpiBox) {
            const catUnit = isGame ? 'Game Aktif' : 'Tool Aktif';
            const thirdTitle = isGame ? 'Sumber Tren Pasar' : 'Vote Request Board User';
            const thirdVal = isGame ? fmtNum((sum.sources_active || []).length) + ' Sumber' : fmtNum(sum.user_votes_total || 0) + ' Vote';
            const thirdSub = isGame
                ? ((sum.external_signals_cnt || 0) + ' sinyal pasar + matriks HTML5')
                : ((sum.user_requests_count || 0) + ' usulan publik di teknotools.sqlite3');

            kpiBox.innerHTML = '<div class="tkt-card rounded-2xl p-3.5 min-w-0">'
                + '<span class="block text-[10px] font-bold uppercase text-slate-500">Katalog Dipindai Otomatis</span>'
                + '<strong class="block text-lg font-extrabold text-slate-950 mt-0.5">' + fmtNum(sum.active_catalog_count || 0) + ' ' + catUnit + '</strong>'
                + '<span class="block text-[11px] text-slate-500 truncate">' + b.escapeHtml(isGame ? 'Dari games/play/*.html JSON-LD' : 'Dari teknotools/config/tools.php') + '</span>'
                + '</div>'
                + '<div class="tkt-card rounded-2xl p-3.5 min-w-0">'
                + '<span class="block text-[10px] font-bold uppercase text-emerald-700">Celah Produk Baru</span>'
                + '<strong class="block text-lg font-extrabold text-emerald-800 mt-0.5">' + fmtNum(sum.new_gap_count || 0) + ' Prioritas Buat</strong>'
                + '<span class="block text-[11px] text-slate-500 truncate">+' + fmtNum(sum.expansion_count || 0) + ' ide ekspansi produk eksisting</span>'
                + '</div>'
                + '<div class="tkt-card rounded-2xl p-3.5 min-w-0">'
                + '<span class="block text-[10px] font-bold uppercase text-slate-500">' + thirdTitle + '</span>'
                + '<strong class="block text-lg font-extrabold text-slate-950 mt-0.5">' + thirdVal + '</strong>'
                + '<span class="block text-[11px] text-slate-500 truncate">' + b.escapeHtml(thirdSub) + '</span>'
                + '</div>'
                + '<div class="tkt-card rounded-2xl p-3.5 min-w-0">'
                + '<span class="block text-[10px] font-bold uppercase text-sky-700">Rumpun Terkuat di TAS</span>'
                + '<strong class="block text-xs sm:text-sm font-extrabold text-slate-950 mt-1 break-words">' + b.escapeHtml(sum.top_appetite_note || '-') + '</strong>'
                + '</div>';
        }

        const gridBox = document.getElementById('radar-ideas-grid');
        if (gridBox) {
            const list = (d.opportunities || []).filter(function (op) {
                if (hubState.radarFilter === 'new_gap') return op.gap_type === 'new_gap';
                if (hubState.radarFilter === 'expansion') return op.gap_type === 'expansion';
                if (hubState.radarFilter === 'user_board') return Boolean(op.from_user_board);
                return true;
            });

            const btnSpecLabel = isGame ? 'Buat Mini-GDD' : 'Buat Mini-PRD Tool';
            gridBox.innerHTML = list.map(function (op) {
                const isNew = op.gap_type === 'new_gap';
                const gapBadge = isNew
                    ? '<span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-bold">Celah Baru &bull; Prioritas Buat</span>'
                    : '<span class="px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-900 text-[10px] font-bold">Ekspansi Katalog</span>';
                const voteBadge = op.from_user_board
                    ? '<span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-900 text-[10px] font-bold">Request User (' + fmtNum(op.user_votes || 0) + ' vote)</span>'
                    : '';
                const bosCls = op.bos_score >= 90
                    ? 'bg-emerald-900 text-white'
                    : 'bg-slate-900 text-white';
                const ss = op.sub_scores || {};
                const overlapNotice = (!isNew && op.overlaps && op.overlaps.length > 0)
                    ? '<div class="px-2.5 py-1.5 rounded-xl bg-sky-50/80 border border-sky-200 text-[11px] text-sky-950 break-words"><strong>Upgrade di atas produk aktif:</strong> '
                        + op.overlaps.map(function (o) { return b.escapeHtml(o.name); }).join(', ') + '</div>'
                    : '';

                return '<div class="tkt-card rounded-2xl p-4 flex flex-col justify-between gap-3 min-w-0">'
                    + '<div class="space-y-2.5 min-w-0">'
                    + '<div class="flex flex-wrap items-start justify-between gap-2 min-w-0">'
                    + '<div class="flex flex-wrap items-center gap-1.5 min-w-0">'
                    + gapBadge
                    + voteBadge
                    + '<span class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-semibold">' + b.escapeHtml(op.category_label || '') + '</span>'
                    + '</div>'
                    + '<span class="px-2.5 py-1 rounded-xl font-mono text-xs font-extrabold flex-shrink-0 ' + bosCls + '">BOS ' + fmtNum(op.bos_score) + '/100</span>'
                    + '</div>'
                    + '<h4 class="text-sm font-extrabold text-slate-950 leading-snug break-words">' + b.escapeHtml(op.title) + '</h4>'
                    + '<p class="text-xs text-slate-700 leading-relaxed break-words">' + b.escapeHtml(op.summary) + '</p>'
                    + '<p class="text-[11px] text-slate-500 leading-relaxed break-words"><strong>Mengapa Potensial:</strong> ' + b.escapeHtml(op.why_hot) + '</p>'
                    + overlapNotice
                    + '<div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 pt-1 text-[10px] min-w-0">'
                    + '<div class="p-1.5 rounded-lg bg-slate-50 border border-slate-200"><span class="text-slate-500 block">Pasar (35%)</span><strong class="text-slate-900 font-mono">' + fmtNum(ss.market_trend) + '</strong></div>'
                    + '<div class="p-1.5 rounded-lg bg-slate-50 border border-slate-200"><span class="text-slate-500 block">Audiens TAS (25%)</span><strong class="text-slate-900 font-mono">' + fmtNum(ss.internal_appetite) + '</strong></div>'
                    + '<div class="p-1.5 rounded-lg bg-slate-50 border border-slate-200"><span class="text-slate-500 block">Celah (25%)</span><strong class="text-slate-900 font-mono">' + fmtNum(ss.catalog_gap) + '</strong></div>'
                    + '<div class="p-1.5 rounded-lg bg-slate-50 border border-slate-200"><span class="text-slate-500 block">Kelayakan (15%)</span><strong class="text-slate-900 font-mono">' + fmtNum(ss.build_feasibility) + '</strong></div>'
                    + '</div>'
                    + '<div class="flex flex-wrap items-center gap-1.5 text-[10px] text-slate-600">'
                    + '<span class="px-2 py-0.5 rounded-lg bg-slate-100 font-semibold">' + b.escapeHtml(op.effort_badge || '') + '</span>'
                    + '<span class="px-2 py-0.5 rounded-lg bg-slate-100 font-mono break-words">' + b.escapeHtml(op.tech_badge || '') + '</span>'
                    + '<span class="px-2 py-0.5 rounded-lg bg-slate-100 break-words">' + b.escapeHtml(op.mobile_badge || '') + '</span>'
                    + '</div>'
                    + '<ul class="space-y-0.5 text-[11px] text-slate-600 list-disc pl-4 break-words">'
                    + (op.evidence || []).map(function (ev) { return '<li>' + b.escapeHtml(ev) + '</li>'; }).join('')
                    + '</ul>'
                    + '</div>'
                    + '<div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-slate-100 min-w-0">'
                    + '<span class="text-[10px] font-mono text-slate-500 truncate max-w-full">SEO: ' + b.escapeHtml((op.target_keywords && op.target_keywords[0]) || '-') + '</span>'
                    + (canEdit
                        ? '<button type="button" data-radar-build-spec="1" data-arc-id="' + b.escapeHtml(op.id || '') + '" data-idea="' + b.escapeHtml(op.title) + '" data-cat="' + b.escapeHtml(op.category_label || '') + '" class="px-3 py-1.5 rounded-xl bg-[#090d16] hover:bg-slate-800 text-white text-[11px] font-bold flex-shrink-0">' + btnSpecLabel + '</button>'
                        : '<span class="text-[10px] text-slate-400">Mode Pengamat</span>')
                    + '</div>'
                    + '</div>';
            }).join('') || '<div class="lg:col-span-2 tkt-card rounded-2xl p-6 text-center text-slate-500">Tidak ada peluang yang cocok dengan filter ini. Pilih filter Semua untuk melihat seluruh rekomendasi.</div>';
        }

        const evBox = document.getElementById('radar-catalog-evidence');
        if (evBox) {
            const cb = d.catalog_brief || {};
            const rs = d.raw_signals || {};
            const cats = cb.categories || {};
            const catPills = Object.keys(cats).map(function (k) {
                return '<span class="px-2 py-0.5 rounded-lg bg-slate-100 border border-slate-200 text-[11px]">' + b.escapeHtml(k) + ': <strong>' + fmtNum(cats[k]) + '</strong></span>';
            }).join(' ');
            const rawList = [].concat(rs.itch_sample || [], rs.autocomplete_sample || [], (rs.gsc_rising_sample || []).map(function (g) { return g.query + ' (' + g.impressions + ' imp)'; }));

            evBox.innerHTML = '<div class="space-y-1.5 min-w-0">'
                + '<strong class="block text-[11px] uppercase text-slate-600">Distribusi Katalog Aktif (' + fmtNum(cb.total_active || 0) + ' Produk):</strong>'
                + '<div class="flex flex-wrap gap-1.5">' + (catPills || '<span class="text-slate-400">-</span>') + '</div>'
                + '<p class="text-[11px] text-slate-500 break-words">Contoh produk terdeteksi: ' + b.escapeHtml((cb.sample_names || []).join(', ') || '-') + '</p>'
                + '</div>'
                + (rawList.length > 0
                    ? '<div class="space-y-1 min-w-0"><strong class="block text-[11px] uppercase text-slate-600">Sampel Sinyal Eksternal &amp; Pencarian:</strong>'
                        + '<p class="text-[11px] font-mono text-slate-600 break-words">' + b.escapeHtml(rawList.slice(0, 10).join(' • ')) + '</p></div>'
                    : '')
                + '<div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-950 leading-relaxed break-words">'
                + '<strong>Catatan Cross-Check Tim Developer &amp; Product Lead:</strong> ' + b.escapeHtml(d.formula_note || '')
                + '</div>';
        }

        renderRadarSpecBox();
    }

    async function requestRadarSpec(ideaTitle, categoryLabel, forceRegen, triggerBtn, archetypeId) {
        const b = B();
        if (!b || !hubState.radarProperty) return;
        const restore = triggerBtn ? b.setBtnLoading(triggerBtn, 'Menyusun...') : function () {};
        try {
            const res = await b.apiPost('product_radar_spec', {
                property_id: hubState.radarProperty,
                idea_title: ideaTitle,
                category_label: categoryLabel || '',
                archetype_id: archetypeId || '',
                force_regenerate: Boolean(forceRegen)
            });
            hubState.radarSpec = res;
            renderRadarSpecBox();
            const specEl = document.getElementById('radar-spec-box');
            if (specEl) {
                specEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            b.showToast((res.spec_type || 'Spesifikasi') + ' siap dipakai!');
        } catch (err) {
            b.showToast(err.message, true);
        } finally {
            restore();
        }
    }

    function hydrateAdminAnalyticsCard() {
        const b = B();
        if (!b) return;
        const info = b.state.integrations || {};
        const badge = document.getElementById('an-sa-status-badge');
        if (badge) {
            if (info.google_oauth_connected) {
                badge.innerHTML = 'Status: <strong class="text-emerald-700">Terhubung OAuth2 Read-Only</strong>'
                    + (info.google_oauth_email ? ' &bull; Akun: <code class="font-mono">' + b.escapeHtml(info.google_oauth_email) + '</code>' : '')
                    + ' &bull; <span class="text-slate-500">Refresh Token terenkripsi v2:</span>';
            } else if (info.google_sa_configured) {
                badge.innerHTML = 'Status: <strong class="text-emerald-700">Terhubung Service Account</strong> &bull; Email: <code class="font-mono">' + b.escapeHtml(info.google_sa_email || '-') + '</code>';
            } else if (info.google_oauth_client_id && info.google_oauth_secret_set) {
                badge.innerHTML = 'Status: <strong class="text-amber-700">OAuth2 Client Siap</strong> &mdash; klik <strong>Hubungkan Akun Google (OAuth2)</strong> untuk memberi izin baca-saja.';
            } else {
                badge.innerHTML = 'Status: <strong>Belum dikonfigurasi</strong> (First-Party Conversion lokal tetap berjalan; isi OAuth2 Read-Only atau Service Account untuk menarik data GSC &amp; GA4).';
            }
        }
        const setIfIdle = function (id, val) {
            const el = document.getElementById(id);
            if (el && document.activeElement !== el) el.value = val || '';
        };
        setIfIdle('an-gsc-site-url', info.gsc_site_url || 'https://teknotama.com/');
        setIfIdle('an-ga4-main', info.ga4_main_property_id || '565390864');
        setIfIdle('an-ga4-ov-game', info.ga4_override_teknogame || '');
        setIfIdle('an-ga4-ov-tools', info.ga4_override_teknotools || '');
        setIfIdle('an-ga4-ov-research', info.ga4_override_teknoresearch || '');
        setIfIdle('an-ga4-ov-tax', info.ga4_override_teknotaxai || '');
        setIfIdle('an-oauth-client-id', info.google_oauth_client_id || '');
        const redirEl = document.getElementById('an-oauth-redirect-uri');
        if (redirEl && info.google_oauth_redirect_uri) {
            redirEl.value = info.google_oauth_redirect_uri;
        }
        const secEl = document.getElementById('an-oauth-client-secret');
        if (secEl) {
            secEl.placeholder = info.google_oauth_secret_set ? 'Tersimpan terenkripsi v2: (kosongkan jika tetap)' : 'GOCSPX-...';
        }
        const refEl = document.getElementById('an-oauth-refresh-token');
        if (refEl) {
            refEl.placeholder = info.google_oauth_connected ? 'Tersimpan terenkripsi v2: (kosongkan jika tetap)' : '1//0g...';
        }
        const discBtn = document.getElementById('btn-google-oauth-disconnect');
        if (discBtn) {
            discBtn.classList.toggle('hidden', !info.google_oauth_connected);
        }
    }

    function collectAnalyticsConfigPayload() {
        return {
            gsc_site_url: document.getElementById('an-gsc-site-url').value.trim(),
            ga4_main_property_id: document.getElementById('an-ga4-main').value.trim(),
            ga4_override_teknogame: document.getElementById('an-ga4-ov-game').value.trim(),
            ga4_override_teknotools: document.getElementById('an-ga4-ov-tools').value.trim(),
            ga4_override_teknoresearch: document.getElementById('an-ga4-ov-research').value.trim(),
            ga4_override_teknotaxai: document.getElementById('an-ga4-ov-tax').value.trim(),
            google_oauth_client_id: (document.getElementById('an-oauth-client-id') ? document.getElementById('an-oauth-client-id').value.trim() : ''),
            google_oauth_client_secret: (document.getElementById('an-oauth-client-secret') ? document.getElementById('an-oauth-client-secret').value.trim() : ''),
            google_oauth_refresh_token: (document.getElementById('an-oauth-refresh-token') ? document.getElementById('an-oauth-refresh-token').value.trim() : ''),
            google_sa_json: (document.getElementById('an-sa-json') ? document.getElementById('an-sa-json').value.trim() : '')
        };
    }

    function clearAnalyticsSecretInputs() {
        ['an-oauth-client-secret', 'an-oauth-refresh-token', 'an-sa-json'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
    }

    async function checkPendingOAuthCallback() {
        const b = B();
        if (!b || hubState.oauthChecking) return;
        const qs = new URLSearchParams(window.location.search || '');
        const oauthFinish = qs.get('oauth_finish') || '';
        const oauthErr = qs.get('oauth_err') || '';
        if (!oauthFinish && !oauthErr) return;
        hubState.oauthChecking = true;

        qs.delete('oauth_finish');
        qs.delete('oauth_err');
        const nextUrl = window.location.pathname + (qs.toString() ? '?' + qs.toString() : '') + (window.location.hash || '#settings');
        try { window.history.replaceState({}, '', nextUrl); } catch (err) {}

        if (oauthErr) {
            b.switchView('settings');
            const errMap = {
                denied: 'Otorisasi Google OAuth2 dibatalkan.',
                invalid_state: 'State OAuth2 tidak valid. Silakan coba lagi.',
                expired: 'Sesi otorisasi OAuth2 kedaluwarsa. Silakan hubungkan ulang.'
            };
            b.showToast(errMap[oauthErr] || 'Otorisasi Google OAuth2 gagal.', true);
            return;
        }
        try {
            b.switchView('settings');
            const res = await b.apiPost('google_oauth_finish', { state: oauthFinish });
            await b.loadBootstrap();
            b.showToast('Google OAuth2 Read-Only berhasil terhubung' + (res.email ? ' (' + res.email + ')' : '') + '!');
        } catch (err) {
            b.showToast(err.message || 'Gagal menyelesaikan otorisasi OAuth2.', true);
        }
    }

    function bindHubEvents() {
        const b = B();
        if (!b || hubState.initialized) return;
        hubState.initialized = true;

        // Workspace switcher buttons
        const btnWsCrm = document.getElementById('btn-ws-crm');
        const btnWsHub = document.getElementById('btn-ws-hub');
        if (btnWsCrm) btnWsCrm.addEventListener('click', function () { b.applyWorkspaceChrome('crm'); b.switchView('overview'); });
        if (btnWsHub) btnWsHub.addEventListener('click', function () { b.applyWorkspaceChrome('hub'); b.switchView('hub_overview'); });

        // Range & Sync & Print
        const rangeSel = document.getElementById('hub-range-select');
        if (rangeSel) rangeSel.addEventListener('change', function () { hubState.rangeDays = parseInt(this.value, 10) || 28; loadDashboard(); });
        const syncBtn = document.getElementById('btn-hub-sync-now');
        if (syncBtn) syncBtn.addEventListener('click', async function () {
            const restore = b.setBtnLoading(syncBtn, 'Menyinkronkan...');
            try {
                const res = await b.apiPost('analytics_sync_now', { days: hubState.rangeDays });
                b.showToast(res.configured ? 'Sinkronisasi GSC/GA4 selesai.' : (res.message || 'Service Account belum diatur.'));
                await loadDashboard();
            } catch (err) { b.showToast(err.message, true); }
            finally { restore(); }
        });
        const printBtn = document.getElementById('btn-hub-print');
        if (printBtn) printBtn.addEventListener('click', function () { window.print(); });
        const wbExpBtn = document.getElementById('btn-hub-export-workbench');
        if (wbExpBtn) wbExpBtn.addEventListener('click', function (e) { e.stopPropagation(); });
        const aiBriefBtn = document.getElementById('btn-hub-ai-brief');
        if (aiBriefBtn) aiBriefBtn.addEventListener('click', async function () {
            const win = computeDateWindow(hubState.rangeDays);
            const restore = b.setBtnLoading(aiBriefBtn, 'Merangkum...');
            try {
                const res = await b.apiPost('analytics_ai_brief', {
                    property_id: hubState.selectedProperty,
                    start_date: win.start,
                    end_date: win.end
                });
                const box = document.getElementById('hub-di-ai-brief-box');
                if (box) {
                    box.classList.remove('hidden');
                    box.innerHTML = '<div class="flex flex-wrap items-center justify-between gap-2">'
                        + '<strong class="text-[11px] uppercase text-slate-700">Ringkasan Bahasa Rapat AI</strong>'
                        + '<span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-600">' + (res.cached ? 'Tersimpan Cache (0 Token)' : b.escapeHtml(res.engine || 'deterministic')) + '</span>'
                        + '</div>'
                        + '<div class="ai-markdown text-xs text-slate-800">' + b.renderSafeMarkdown(res.brief || '') + '</div>';
                }
            } catch (err) { b.showToast(err.message, true); }
            finally { restore(); }
        });

        // Keywords tabs & filters
        const tabQ = document.getElementById('btn-kw-tab-queries');
        const tabP = document.getElementById('btn-kw-tab-pages');
        if (tabQ) tabQ.addEventListener('click', function () {
            hubState.kwTab = 'queries';
            tabQ.className = 'px-3 py-1.5 rounded-lg bg-[#090d16] text-white text-xs font-bold';
            if (tabP) tabP.className = 'px-3 py-1.5 rounded-lg text-slate-700 text-xs font-bold';
            loadDashboard();
        });
        if (tabP) tabP.addEventListener('click', function () {
            hubState.kwTab = 'pages';
            tabP.className = 'px-3 py-1.5 rounded-lg bg-[#090d16] text-white text-xs font-bold';
            if (tabQ) tabQ.className = 'px-3 py-1.5 rounded-lg text-slate-700 text-xs font-bold';
            loadDashboard();
        });
        const kwSearch = document.getElementById('hub-kw-search');
        if (kwSearch) kwSearch.addEventListener('input', function () { hubState.kwSearch = this.value; renderKeywordsView(); });

        // SEO CMS Sub-tabs (Tags vs Holiday/Promo Banners v9.2)
        const subTags = document.getElementById('btn-seo-subtab-tags');
        const subBanners = document.getElementById('btn-seo-subtab-banners');
        if (subTags) subTags.addEventListener('click', function () { setSeoSubTab('tags'); });
        if (subBanners) subBanners.addEventListener('click', function () { setSeoSubTab('banners'); });

        const btnBnNew = document.getElementById('btn-banner-new');
        if (btnBnNew) btnBnNew.addEventListener('click', function () { fillBannerForm(null); renderBannersList(); });
        ['bn-theme', 'bn-show-ribbon', 'bn-show-card', 'bn-image-url', 'bn-badge-id', 'bn-title-id', 'bn-ribbon-id', 'bn-msg-id', 'bn-cta-id'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', updateBannerPreview);
                el.addEventListener('change', updateBannerPreview);
            }
        });
        const bnFile = document.getElementById('bn-image-file');
        if (bnFile) bnFile.addEventListener('change', async function () {
            const f = bnFile.files && bnFile.files[0];
            if (!f) return;
            const fd = new FormData();
            fd.append('image', f);
            fd.append('csrf_token', b.state.csrfToken || '');
            try {
                const res = await fetch('./api.php?action=banner_upload_image', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'X-CSRF-Token': b.state.csrfToken || '' },
                    body: fd
                });
                const data = await res.json();
                if (!res.ok || !data.ok) throw new Error(data.error || 'Gagal mengunggah poster.');
                const urlEl = document.getElementById('bn-image-url');
                if (urlEl) urlEl.value = data.image_url;
                updateBannerPreview();
                b.showToast('Poster banner diunggah & dioptimasi WebP (' + data.filename + ').');
            } catch (err) {
                b.showToast(err.message, true);
            } finally {
                bnFile.value = '';
            }
        });
        const bnForm = document.getElementById('banner-editor-form');
        if (bnForm) bnForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const val = function (id) { const el = document.getElementById(id); return el ? el.value.trim() : ''; };
            const chk = function (id) { const el = document.getElementById(id); return el ? el.checked : false; };
            const targets = Array.from(document.querySelectorAll('input[name="bn_targets"]:checked')).map(function (el) { return el.value; });
            const saveBtn = document.getElementById('btn-banner-save');
            const restore = saveBtn ? b.setBtnLoading(saveBtn, 'Menyimpan...') : function () {};
            try {
                const res = await b.apiPost('banner_save', {
                    id: val('bn-id'),
                    enabled: chk('bn-enabled'),
                    show_ribbon: chk('bn-show-ribbon'),
                    show_hero_card: chk('bn-show-card'),
                    dismissible: chk('bn-dismissible'),
                    targets: targets,
                    theme: val('bn-theme'),
                    start_date: val('bn-start'),
                    end_date: val('bn-end'),
                    image_url: val('bn-image-url'),
                    badge_id: val('bn-badge-id'),
                    badge_en: val('bn-badge-en'),
                    title_id: val('bn-title-id'),
                    title_en: val('bn-title-en'),
                    ribbon_id: val('bn-ribbon-id'),
                    ribbon_en: val('bn-ribbon-en'),
                    message_id: val('bn-msg-id'),
                    message_en: val('bn-msg-en'),
                    cta_label_id: val('bn-cta-id'),
                    cta_label_en: val('bn-cta-en'),
                    cta_url: val('bn-cta-url')
                });
                hubState.editingBannerId = res.banner ? res.banner.id : '';
                b.showToast('Banner disimpan & langsung diterbitkan ke manifest publik!');
                await loadBanners();
            } catch (err) {
                b.showToast(err.message, true);
            } finally {
                restore();
            }
        });
        const btnBnDel = document.getElementById('btn-banner-delete');
        if (btnBnDel) btnBnDel.addEventListener('click', async function () {
            if (!hubState.editingBannerId) return;
            if (!window.confirm('Hapus banner "' + hubState.editingBannerId + '" dari publik?')) return;
            try {
                await b.apiPost('banner_delete', { id: hubState.editingBannerId });
                hubState.editingBannerId = '';
                b.showToast('Banner berhasil dihapus.');
                await loadBanners();
            } catch (err) {
                b.showToast(err.message, true);
            }
        });

        // SEO CMS controls
        const seoSearch = document.getElementById('seo-page-search');
        if (seoSearch) seoSearch.addEventListener('input', function () { hubState.seoSearch = this.value; renderSeoPagesList(); });
        ['seo-ed-title', 'seo-ed-desc'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.addEventListener('input', updateSerpPreview);
        });
        const btnDesk = document.getElementById('btn-serp-desktop');
        const btnMob = document.getElementById('btn-serp-mobile');
        if (btnDesk) btnDesk.addEventListener('click', function () { hubState.serpDevice = 'desktop'; btnDesk.className = 'px-2 py-0.5 rounded bg-slate-900 text-white'; if (btnMob) btnMob.className = 'px-2 py-0.5 rounded text-slate-600'; updateSerpPreview(); });
        if (btnMob) btnMob.addEventListener('click', function () { hubState.serpDevice = 'mobile'; btnMob.className = 'px-2 py-0.5 rounded bg-slate-900 text-white'; if (btnDesk) btnDesk.className = 'px-2 py-0.5 rounded text-slate-600'; updateSerpPreview(); });
        const btnAddFaq = document.getElementById('btn-seo-add-faq');
        if (btnAddFaq) btnAddFaq.addEventListener('click', function () {
            if (hubState.faqDraftItems.length >= 8) { b.showToast('Maksimal 8 item FAQ per halaman.', true); return; }
            hubState.faqDraftItems.push({ q: '', a: '' });
            renderFaqInputs();
        });
        const btnScrollList = document.getElementById('btn-seo-scroll-list');
        if (btnScrollList) btnScrollList.addEventListener('click', function () {
            const lc = document.getElementById('seo-list-col');
            if (lc) lc.scrollIntoView({ behavior: 'smooth' });
        });
        const btnRescan = document.getElementById('btn-seo-rescan');
        if (btnRescan) btnRescan.addEventListener('click', async function () {
            const restore = b.setBtnLoading(btnRescan, 'Memindai...');
            try {
                const res = await b.apiPost('seo_inventory_scan', { property_id: hubState.seoProperty });
                b.showToast('Sitemap dipindai: ' + (res.scanned || 0) + ' halaman.');
                await loadSeoPages();
            } catch (err) { b.showToast(err.message, true); }
            finally { restore(); }
        });
        const btnPatch = document.getElementById('btn-seo-export-patch');
        if (btnPatch) btnPatch.addEventListener('click', async function () {
            try {
                const res = await apiGetQuery('seo_export_git_patch', { property_id: hubState.seoProperty });
                const blob = new Blob([JSON.stringify(res.bundle, null, 2)], { type: 'application/json' });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'seo_overrides_' + hubState.seoProperty + '.json';
                a.click();
                b.showToast('Bundel patch SEO Git berhasil diunduh.');
            } catch (err) { b.showToast(err.message, true); }
        });
        const btnDraft = document.getElementById('btn-seo-save-draft');
        if (btnDraft) btnDraft.addEventListener('click', async function () {
            try {
                const res = await b.apiPost('seo_page_save_draft', collectSeoPayload());
                const wEl = document.getElementById('seo-ed-warnings');
                if (wEl) {
                    const ws = res.warnings || [];
                    wEl.classList.toggle('hidden', ws.length === 0);
                    wEl.innerHTML = ws.map(function (w) { return '<p>&bull; ' + b.escapeHtml(w) + '</p>'; }).join('');
                }
                b.showToast('Draf SEO berhasil disimpan.');
                await selectSeoPage(hubState.selectedPageKey);
            } catch (err) { b.showToast(err.message, true); }
        });
        const seoForm = document.getElementById('seo-editor-form');
        if (seoForm) seoForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                const res = await b.apiPost('seo_page_publish', collectSeoPayload());
                const wEl = document.getElementById('seo-ed-warnings');
                if (wEl) {
                    const ws = res.warnings || [];
                    wEl.classList.toggle('hidden', ws.length === 0);
                    wEl.innerHTML = ws.map(function (w) { return '<p>&bull; ' + b.escapeHtml(w) + '</p>'; }).join('');
                }
                b.showToast('Perubahan SEO diterbitkan (rev #' + res.revision_no + ').');
                await loadSeoPages();
                await selectSeoPage(hubState.selectedPageKey);
            } catch (err) { b.showToast(err.message, true); }
        });

        // Copilot tabs & brief form
        const cTabCtr = document.getElementById('btn-cop-tab-ctr');
        const cTabTr = document.getElementById('btn-cop-tab-trends');
        const cTabRd = document.getElementById('btn-cop-tab-radar');
        if (cTabCtr) cTabCtr.addEventListener('click', function () { setCopilotTab('ctr'); });
        if (cTabTr) cTabTr.addEventListener('click', function () { setCopilotTab('trends'); });
        if (cTabRd) cTabRd.addEventListener('click', function () { setCopilotTab('radar'); });

        const btnRadarRefresh = document.getElementById('btn-radar-refresh');
        if (btnRadarRefresh) btnRadarRefresh.addEventListener('click', async function () {
            if (!hubState.radarProperty) return;
            const restore = b.setBtnLoading(btnRadarRefresh, 'Menyegarkan...');
            try {
                const res = await b.apiPost('product_radar_refresh', { property_id: hubState.radarProperty });
                hubState.radarData = res;
                renderProductRadar();
                b.showToast('Sinyal tren pasar & katalog ' + getScopeLabel(hubState.radarProperty) + ' diperbarui.');
            } catch (err) { b.showToast(err.message, true); }
            finally { restore(); }
        });

        const radarCustomForm = document.getElementById('radar-custom-form');
        if (radarCustomForm) radarCustomForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const titleEl = document.getElementById('radar-custom-title');
            const catEl = document.getElementById('radar-custom-cat');
            const subBtn = document.getElementById('btn-radar-custom-submit');
            const idea = titleEl ? titleEl.value.trim() : '';
            const cat = catEl ? catEl.value.trim() : '';
            if (!idea) return;
            await requestRadarSpec(idea, cat, false, subBtn);
        });
        const briefForm = document.getElementById('cop-manual-brief-form');
        if (briefForm) briefForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                const res = await b.apiPost('copilot_trend_brief', {
                    property_id: document.getElementById('cop-brief-prop').value,
                    topic: document.getElementById('cop-brief-topic').value
                });
                const box = document.getElementById('cop-brief-result');
                if (box) {
                    box.classList.remove('hidden');
                    box.innerHTML = '<div class="flex items-center justify-between gap-2"><h4 class="text-sm font-extrabold text-slate-950">Paket Brief &amp; FAQ: ' + b.escapeHtml(res.topic) + '</h4>'
                        + '<span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">' + (res.cached ? 'Tersimpan DB (0 Token)' : b.escapeHtml(res.engine || 'ai')) + '</span></div>'
                        + '<div class="ai-markdown text-xs text-slate-700">' + b.renderSafeMarkdown(res.outline || '') + '</div>'
                        + '<div class="space-y-1.5 pt-2 border-t border-slate-100">'
                        + (res.faq_items || []).map(function (f) {
                            return '<div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200"><strong>Q: ' + b.escapeHtml(f.q) + '</strong><p class="mt-0.5 text-slate-600">A: ' + b.escapeHtml(f.a) + '</p></div>';
                        }).join('') + '</div>';
                }
            } catch (err) { b.showToast(err.message, true); }
        });

        // Admin Analytics Integration Form (OAuth2 Read-Only + Service Account)
        const anForm = document.getElementById('analytics-integrations-form');
        if (anForm) anForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                await b.apiPost('analytics_config_save', collectAnalyticsConfigPayload());
                clearAnalyticsSecretInputs();
                await b.loadBootstrap();
                b.showToast('Konfigurasi Google Search Console & GA4 berhasil disimpan (AES-256-GCM v2:).');
            } catch (err) { b.showToast(err.message, true); }
        });
        const btnCopyOauthUri = document.getElementById('btn-copy-oauth-uri');
        if (btnCopyOauthUri) btnCopyOauthUri.addEventListener('click', async function () {
            const uriEl = document.getElementById('an-oauth-redirect-uri');
            const val = uriEl ? uriEl.value : '';
            if (!val) return;
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(val);
                    b.showToast('Redirect URI disalin ke clipboard.');
                } else {
                    uriEl.select();
                    document.execCommand('copy');
                    b.showToast('Redirect URI disalin.');
                }
            } catch (err) {
                uriEl.select();
                b.showToast('Tekan Ctrl+C untuk menyalin Redirect URI.');
            }
        });
        const btnOauthConnect = document.getElementById('btn-google-oauth-connect');
        if (btnOauthConnect) btnOauthConnect.addEventListener('click', async function () {
            const restore = b.setBtnLoading(btnOauthConnect, 'Menyiapkan...');
            try {
                const payload = collectAnalyticsConfigPayload();
                if (payload.google_oauth_client_id || payload.google_oauth_client_secret || payload.google_oauth_refresh_token) {
                    await b.apiPost('analytics_config_save', payload);
                    clearAnalyticsSecretInputs();
                }
                const res = await b.apiPost('google_oauth_start', {});
                if (res.auth_url) {
                    window.location.href = res.auth_url;
                }
            } catch (err) { b.showToast(err.message, true); restore(); }
        });
        const btnOauthDisc = document.getElementById('btn-google-oauth-disconnect');
        if (btnOauthDisc) btnOauthDisc.addEventListener('click', async function () {
            if (!window.confirm('Putus koneksi Google OAuth2 Read-Only?')) return;
            try {
                await b.apiPost('analytics_config_save', Object.assign(collectAnalyticsConfigPayload(), { clear_google_oauth: true }));
                await b.loadBootstrap();
                b.showToast('Koneksi Google OAuth2 diputus.');
            } catch (err) { b.showToast(err.message, true); }
        });
        const btnTestGa = document.getElementById('btn-test-google-analytics');
        if (btnTestGa) btnTestGa.addEventListener('click', async function () {
            const restore = b.setBtnLoading(btnTestGa, 'Menguji...');
            try {
                const res = await b.apiPost('analytics_test_connection', {});
                const chk = res.checks || {};
                const okGsc = chk.gsc && chk.gsc.ok;
                const okGa = chk.ga4_main && chk.ga4_main.ok;
                const ovT = chk.ga4_override_teknotools;
                const parts = [
                    'Mode: <strong>' + b.escapeHtml(chk.auth_mode === 'oauth' ? 'OAuth2 Read-Only' : (chk.auth_mode === 'service_account' ? 'Service Account' : '-')) + '</strong>' + (chk.account_email ? ' (' + b.escapeHtml(chk.account_email) + ')' : ''),
                    'GSC: ' + (okGsc ? '<strong class="text-emerald-700">OK</strong>' : '<strong class="text-red-700">Gagal</strong> (' + b.escapeHtml(chk.gsc ? chk.gsc.error : '-') + ')'),
                    'GA4 Utama: ' + (okGa ? '<strong class="text-emerald-700">OK</strong>' : '<strong class="text-red-700">Gagal</strong> (' + b.escapeHtml(chk.ga4_main ? chk.ga4_main.error : '-') + ')')
                ];
                if (ovT) {
                    parts.push('GA4 TeknoTools: ' + (ovT.ok ? '<strong class="text-emerald-700">OK</strong>' : '<strong class="text-red-700">Gagal</strong> (' + b.escapeHtml(ovT.error || '-') + ')'));
                }
                const badge = document.getElementById('an-sa-status-badge');
                if (badge) badge.innerHTML = parts.join(' &bull; ');
                b.showToast('Tes selesai — GSC: ' + (okGsc ? 'OK' : 'Gagal') + ' | GA4: ' + (okGa ? 'OK' : 'Gagal'), !(okGsc && okGa));
            } catch (err) { b.showToast(err.message, true); }
            finally { restore(); }
        });
        const btnInitSync = document.getElementById('btn-an-sync-initial');
        if (btnInitSync) btnInitSync.addEventListener('click', async function () {
            const restore = b.setBtnLoading(btnInitSync, 'Menarik...');
            try {
                const res = await b.apiPost('analytics_sync_now', { days: 28 });
                b.showToast(res.configured ? 'Penarikan awal 28 hari selesai.' : res.message);
            } catch (err) { b.showToast(err.message, true); }
            finally { restore(); }
        });

        // Edit User Scopes Modal
        const usForm = document.getElementById('user-scopes-form');
        if (usForm) usForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                const uid = document.getElementById('us-user-id').value;
                const scopes = Array.from(document.querySelectorAll('input[name="edit_user_scopes"]:checked')).map(function (el) { return el.value; });
                await b.apiPost('user_update_scopes', { user_id: uid, scopes: scopes });
                b.closeModal('modal-user-scopes');
                await b.loadBootstrap();
                b.showToast('Label akses anggota berhasil diperbarui.');
            } catch (err) { b.showToast(err.message, true); }
        });

        // Delegated Click Handlers for dynamic Hub elements
        document.addEventListener('click', async function (e) {
            const modeBtn = e.target.closest('[data-tas-engine-mode]');
            if (modeBtn) {
                hubState.engineMode = modeBtn.getAttribute('data-tas-engine-mode') || 'compare';
                renderDashboard();
                return;
            }
            const livePill = e.target.closest('#tas-live-pulse-pill');
            if (livePill) {
                hubState.liveDrawerOpen = !hubState.liveDrawerOpen;
                try {
                    const pulseRes = await apiGetQuery('tas_live_pulse', { property_id: hubState.selectedProperty });
                    if (hubState.dashboard && hubState.dashboard.tas && pulseRes.live_5m) {
                        hubState.dashboard.tas.live_5m = pulseRes.live_5m;
                    }
                } catch (err) {}
                renderDashboard();
                return;
            }
            const markPubBtn = e.target.closest('[data-hub-mark-oauth-published]');
            if (markPubBtn) {
                const restore = b.setBtnLoading(markPubBtn, 'Menyimpan...');
                try {
                    await b.apiPost('analytics_config_save', { only_oauth_published_flag: true, google_oauth_published: true });
                    await b.loadBootstrap();
                    await loadDashboard();
                    b.showToast('Pengingat Publish OAuth2 ditandai selesai.');
                } catch (err) { b.showToast(err.message, true); }
                finally { restore(); }
                return;
            }
            const qTabBtn = e.target.closest('[data-di-quadrant]');
            if (qTabBtn) {
                hubState.selectedQuadrant = qTabBtn.getAttribute('data-di-quadrant');
                if (hubState.dashboard && hubState.dashboard.decision_intelligence) {
                    renderQuadrants(hubState.dashboard.decision_intelligence.quadrant_matrix);
                }
                return;
            }
            const diJumpBtn = e.target.closest('[data-di-jump-view]');
            if (diJumpBtn) {
                const jView = diJumpBtn.getAttribute('data-di-jump-view');
                const jProp = diJumpBtn.getAttribute('data-di-jump-prop');
                const jPath = diJumpBtn.getAttribute('data-di-jump-path');
                if (jView === 'hub_seo_cms' && jProp) {
                    hubState.seoProperty = jProp;
                    hubState.selectedPageKey = '';
                    b.switchView('hub_seo_cms');
                    await loadSeoPages();
                    if (jPath) {
                        const hit = hubState.seoPages.find(function (p) { return p.url_path === jPath; });
                        if (hit) await selectSeoPage(hit.page_key);
                    }
                } else if (jView && jView !== 'hub_overview') {
                    b.switchView(jView);
                }
                return;
            }
            const scopeBtn = e.target.closest('[data-hub-scope]');
            if (scopeBtn) {
                hubState.selectedProperty = scopeBtn.getAttribute('data-hub-scope');
                if ((hubState.selectedProperty === 'teknogame' || hubState.selectedProperty === 'teknotools') && getAllowedRadarProps().indexOf(hubState.selectedProperty) !== -1) {
                    hubState.radarProperty = hubState.selectedProperty;
                }
                await loadDashboard();
                if (b.state.activeView === 'hub_copilot') {
                    await loadCopilot();
                    if (hubState.copTab === 'radar') await loadProductRadar();
                }
                return;
            }
            const seoScopeBtn = e.target.closest('[data-seo-scope]');
            if (seoScopeBtn) {
                hubState.seoProperty = seoScopeBtn.getAttribute('data-seo-scope');
                hubState.selectedPageKey = '';
                await loadSeoPages();
                return;
            }
            const kwChip = e.target.closest('[data-kw-filter]');
            if (kwChip) {
                hubState.kwFilter = kwChip.getAttribute('data-kw-filter');
                document.querySelectorAll('[data-kw-filter]').forEach(function (c) {
                    const act = c.getAttribute('data-kw-filter') === hubState.kwFilter;
                    c.className = 'px-3 py-1 rounded-full text-[11px] font-bold ' + (act ? 'bg-[#090d16] text-white' : 'bg-slate-100 border border-slate-200 text-slate-700');
                });
                renderKeywordsView();
                return;
            }
            const jumpBtn = e.target.closest('[data-hub-jump-seo]');
            if (jumpBtn) {
                hubState.seoProperty = jumpBtn.getAttribute('data-hub-jump-seo');
                const jPath = jumpBtn.getAttribute('data-hub-jump-path');
                hubState.selectedPageKey = '';
                b.switchView('hub_seo_cms');
                await loadSeoPages();
                const hit = hubState.seoPages.find(function (p) { return p.url_path === jPath; });
                if (hit) await selectSeoPage(hit.page_key);
                return;
            }
            const pgBtn = e.target.closest('[data-seo-select-page]');
            if (pgBtn) {
                await selectSeoPage(pgBtn.getAttribute('data-seo-select-page'));
                const ec = document.getElementById('seo-editor-col');
                if (ec && window.innerWidth < 1024) ec.scrollIntoView({ behavior: 'smooth' });
                return;
            }
            const rmFaq = e.target.closest('[data-seo-remove-faq]');
            if (rmFaq) {
                const idx = parseInt(rmFaq.getAttribute('data-seo-remove-faq'), 10);
                hubState.faqDraftItems.splice(idx, 1);
                renderFaqInputs();
                return;
            }
            const rbBtn = e.target.closest('[data-seo-rollback-id]');
            if (rbBtn) {
                if (!window.confirm('Kembalikan tag SEO halaman ini ke kondisi sebelum revisi tersebut?')) return;
                try {
                    await b.apiPost('seo_page_rollback', {
                        property_id: hubState.seoProperty,
                        page_key: hubState.selectedPageKey,
                        revision_id: parseInt(rbBtn.getAttribute('data-seo-rollback-id'), 10)
                    });
                    b.showToast('Rollback SEO berhasil dipulihkan.');
                    await selectSeoPage(hubState.selectedPageKey);
                } catch (err) { b.showToast(err.message, true); }
                return;
            }
            const bnSelBtn = e.target.closest('[data-bn-select]');
            if (bnSelBtn) {
                const bid = bnSelBtn.getAttribute('data-bn-select');
                const found = (hubState.bannersList || []).find(function (x) { return x.id === bid; });
                if (found) { fillBannerForm(found); renderBannersList(); }
                return;
            }
            const editScopeBtn = e.target.closest('[data-action="user-edit-scopes"]');
            if (editScopeBtn) {
                document.getElementById('us-user-id').value = editScopeBtn.getAttribute('data-id');
                document.getElementById('us-user-label').textContent = 'Pilih label akses untuk ' + (editScopeBtn.getAttribute('data-name') || 'anggota') + '.';
                const cur = (editScopeBtn.getAttribute('data-scopes') || '').split(',');
                document.querySelectorAll('input[name="edit_user_scopes"]').forEach(function (cb) {
                    cb.checked = cur.indexOf(cb.value) !== -1;
                });
                b.openModal('modal-user-scopes');
                return;
            }
            const genCtrBtn = e.target.closest('[data-cop-gen-ctr]');
            if (genCtrBtn) {
                const restore = b.setBtnLoading(genCtrBtn, 'Menyusun...');
                const prop = genCtrBtn.getAttribute('data-prop');
                const pKey = genCtrBtn.getAttribute('data-page-key');
                const qry = genCtrBtn.getAttribute('data-query');
                try {
                    const res = await b.apiPost('copilot_suggest_ctr', { property_id: prop, page_key: pKey, query_text: qry });
                    const outBox = document.getElementById('cop-sugg-' + pKey);
                    const canPub = Boolean(b.state.permissions && b.state.permissions.can_publish_seo);
                    if (outBox) {
                        outBox.classList.remove('hidden');
                        outBox.innerHTML = (res.options || []).map(function (opt) {
                            return '<div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">'
                                + '<div class="flex items-center justify-between gap-2"><span class="text-xs font-extrabold text-blue-700">' + b.escapeHtml(opt.title) + '</span><span class="text-[10px] font-bold text-emerald-700">H1 ' + opt.h1_score + '/100</span></div>'
                                + '<p class="text-[11px] text-slate-600">' + b.escapeHtml(opt.description) + '</p>'
                                + '<p class="text-[10px] italic text-slate-500">' + b.escapeHtml(opt.rationale || '') + '</p>'
                                + (canPub ? '<button type="button" data-cop-approve="1" data-prop="' + b.escapeHtml(prop) + '" data-page-key="' + b.escapeHtml(pKey) + '" data-query="' + b.escapeHtml(qry) + '" data-title="' + b.escapeHtml(opt.title) + '" data-desc="' + b.escapeHtml(opt.description) + '" class="px-3 py-1.5 rounded-lg bg-[#d9141d] hover:bg-[#b50e16] text-white text-[11px] font-bold">Setujui &amp; Mulai Uji 14 Hari</button>' : '')
                                + '</div>';
                        }).join('');
                    }
                } catch (err) { b.showToast(err.message, true); }
                finally { restore(); }
                return;
            }
            const apprBtn = e.target.closest('[data-cop-approve]');
            if (apprBtn) {
                try {
                    await b.apiPost('copilot_approve_experiment', {
                        property_id: apprBtn.getAttribute('data-prop'),
                        page_key: apprBtn.getAttribute('data-page-key'),
                        query_text: apprBtn.getAttribute('data-query'),
                        title: apprBtn.getAttribute('data-title'),
                        description: apprBtn.getAttribute('data-desc')
                    });
                    b.showToast('Eksperimen CTR 14 hari dimulai & tag SEO diterbitkan!');
                    await loadCopilot();
                } catch (err) { b.showToast(err.message, true); }
                return;
            }
            const revExpBtn = e.target.closest('[data-cop-revert-exp]');
            if (revExpBtn) {
                if (!window.confirm('Kembalikan halaman ini ke judul/deskripsi sebelum eksperimen?')) return;
                try {
                    await b.apiPost('copilot_revert_experiment', {
                        property_id: revExpBtn.getAttribute('data-prop'),
                        experiment_id: parseInt(revExpBtn.getAttribute('data-cop-revert-exp'), 10)
                    });
                    b.showToast('Eksperimen dibatalkan & versi awal dipulihkan.');
                    await loadCopilot();
                } catch (err) { b.showToast(err.message, true); }
                return;
            }
            const runTrBtn = e.target.closest('[data-cop-run-trend]');
            if (runTrBtn) {
                document.getElementById('cop-brief-prop').value = runTrBtn.getAttribute('data-prop');
                document.getElementById('cop-brief-topic').value = runTrBtn.getAttribute('data-topic');
                if (briefForm) briefForm.dispatchEvent(new Event('submit', { cancelable: true }));
                return;
            }
            const rPropBtn = e.target.closest('[data-radar-prop]');
            if (rPropBtn) {
                hubState.radarProperty = rPropBtn.getAttribute('data-radar-prop');
                hubState.radarFilter = 'all';
                hubState.radarSpec = null;
                await loadProductRadar();
                return;
            }
            const rFiltBtn = e.target.closest('[data-radar-filter]');
            if (rFiltBtn) {
                hubState.radarFilter = rFiltBtn.getAttribute('data-radar-filter') || 'all';
                renderProductRadar();
                return;
            }
            const rSpecBtn = e.target.closest('[data-radar-build-spec]');
            if (rSpecBtn) {
                await requestRadarSpec(
                    rSpecBtn.getAttribute('data-idea') || '',
                    rSpecBtn.getAttribute('data-cat') || '',
                    false,
                    rSpecBtn,
                    rSpecBtn.getAttribute('data-arc-id') || ''
                );
                return;
            }
            const rRegenBtn = e.target.closest('[data-radar-regen-spec]');
            if (rRegenBtn && hubState.radarSpec) {
                await requestRadarSpec(
                    hubState.radarSpec.idea_title || '',
                    hubState.radarSpec.category_label || '',
                    true,
                    rRegenBtn,
                    hubState.radarSpec.archetype_id || ''
                );
                return;
            }
            if (e.target.closest('#btn-radar-close-spec')) {
                hubState.radarSpec = null;
                renderRadarSpecBox();
                return;
            }
            if (e.target.closest('#btn-radar-copy-spec') && hubState.radarSpec) {
                const sp = hubState.radarSpec;
                const txt = '[' + (sp.spec_type || 'Spec') + '] ' + sp.idea_title + '\n'
                    + (sp.sections || []).map(function (s) { return '\n' + s.heading + '\n' + s.body; }).join('\n')
                    + ((sp.seo_keywords && sp.seo_keywords.length) ? ('\n\nTarget Keyword SEO: ' + sp.seo_keywords.join(', ')) : '');
                try {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        await navigator.clipboard.writeText(txt);
                    }
                    b.showToast('Spesifikasi disalin ke clipboard.');
                } catch (err) {
                    b.showToast('Gagal menyalin otomatis.', true);
                }
                return;
            }
        });
    }

    window.__TKT_HUB_HYDRATE__ = function () {
        bindHubEvents();
        hydrateAdminAnalyticsCard();
        renderScopePills();
        checkPendingOAuthCallback();
    };

    window.__TKT_HUB_ON_VIEW__ = function (viewName) {
        bindHubEvents();
        renderScopePills();
        if (viewName === 'hub_overview' || viewName === 'hub_keywords') {
            loadDashboard();
        } else if (viewName === 'hub_seo_cms') {
            loadSeoPages();
        } else if (viewName === 'hub_copilot') {
            loadCopilot();
            if (hubState.copTab === 'radar') {
                loadProductRadar();
            }
        }
    };
})();
