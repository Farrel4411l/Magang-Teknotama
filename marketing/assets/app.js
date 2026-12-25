/**
 * Tekno AI Marketing - Frontend Controller (Vanilla ES6+)
 * Connects exclusively to ./api.php with CSRF verification & XSS-safe rendering.
 */
(function () {
    'use strict';

    const state = {
        user: null,
        permissions: {
            can_manage_users: false,
            can_manage_system: false,
            can_manage_pricing: false,
            can_purge_trash: false,
            can_manage_workspace_config: false
        },
        csrfToken: '',
        business: {},
        leads: [],
        recentUpdates: [],
        trash: [],
        teamMembers: [],
        pricing: [],
        outbound: [],
        caseStudies: [],
        researchAccounts: [],
        ignoredCompanies: [],
        rssFeeds: [],
        rssMeta: null,
        marketSignals: [],
        searchQuota: { total_used: 0, monthly_limit: 1000, remaining: 1000 },
        prospectorCatalog: null,
        prospectorSelectedSector: 'manufacturing',
        prospectorResults: null,
        researchMode: 'desk',
        discoverSubTab: 'sector',
        signalFilter: 'company',
        leadsOwnerFilter: 'all',
        highlightOutboundId: '',
        funnelStats: null,
        funnelCoach: null,
        logs: [],
        users: [],
        quota: { sent_count: 0, daily_limit: 25, remaining: 25 },
        integrations: {},
        autoScheduler: null,
        autoTickStarted: false,
        activeView: 'overview',
        selectedCaseId: '',
        selectedResearchId: '',
        selectedResearchContact: {},
        leadsViewMode: 'kanban',
        selectedSiteLeadId: '',
        siteDetailTab: 'docs',
        reminderFilter: 'mine',
        initialReminderNotified: false
    };

    const VIEW_TITLES = {
        overview: 'Ringkasan & Pantauan Tim',
        research: 'Cari Target Klien & Radar Berita',
        funnel: 'Analisa Funnel Konversi',
        leads: 'Pipeline Proyek & Site Tracker',
        reports: 'Laporan Manajemen (Excel & PDF)',
        outbound: 'Outbox & Antrean Email Prospek B2B',
        pricing: 'Master Harga Internal & Estimasi',
        casestudy: 'Draf Studi Kasus & Proposal AI',
        settings: 'Pengaturan Akun & Tim',
        hub_overview: 'Trafik & Konversi Ekosistem',
        hub_keywords: 'Kata Kunci & Halaman Organik',
        hub_seo_cms: 'Kelola Tag SEO & Rollback',
        hub_copilot: 'Peluang CTR & Tren AI'
    };

    const HUB_VIEWS = ['hub_overview', 'hub_keywords', 'hub_seo_cms', 'hub_copilot'];

    const OPTIONAL_TOOL_VIEWS = ['outbound', 'pricing', 'casestudy', 'funnel'];

    const ROLE_LABEL_MAP = {
        admin: { text: 'Admin IT', cls: 'bg-slate-900 text-white' },
        ceo: { text: 'CEO / Direksi', cls: 'bg-red-50 text-[#d9141d] border border-red-200' },
        manager: { text: 'Ketua Marketing', cls: 'bg-amber-50 text-amber-800 border border-amber-200' },
        staff: { text: 'Marketing', cls: 'bg-slate-100 text-slate-700 border border-slate-200' },
        viewer: { text: 'Pengamat / Analis', cls: 'bg-sky-50 text-sky-800 border border-sky-200' }
    };

    const PIPELINE_STAGES = [
        { key: 'New Lead',              label: 'New Lead',              accent: 'border-t-slate-400',   pill: 'bg-slate-100 text-slate-700 border-slate-200' },
        { key: 'Contacted',             label: 'Contacted',             accent: 'border-t-sky-500',     pill: 'bg-sky-50 text-sky-700 border-sky-200' },
        { key: 'Meeting / Site Visit',  label: 'Meeting / Site Visit',  accent: 'border-t-amber-500',   pill: 'bg-amber-50 text-amber-700 border-amber-200' },
        { key: 'Quotation',             label: 'Quotation',             accent: 'border-t-indigo-500',  pill: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
        { key: 'Won / Instalasi',       label: 'Won / Instalasi',       accent: 'border-t-emerald-500', pill: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
        { key: 'Dokumentasi & Selesai', label: 'Dokumentasi & Selesai', accent: 'border-t-green-600',   pill: 'bg-green-50 text-green-700 border-green-200' },
        { key: 'Stuck / Lost',          label: 'Stuck / Lost',          accent: 'border-t-[#d9141d]',   pill: 'bg-red-50 text-[#d9141d] border-red-200' }
    ];

    function getCsrfToken() {
        if (state.csrfToken) {
            return state.csrfToken;
        }
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function safeHttpUrl(url) {
        const raw = String(url == null ? '' : url).trim();
        return /^https?:\/\//i.test(raw) ? raw : '#';
    }

    function isTrustedEmbedUrl(url) {
        const clean = safeHttpUrl(url);
        return /^https:\/\/(?:drive\.google\.com|docs\.google\.com|www\.youtube-nocookie\.com|www\.loom\.com|player\.vimeo\.com)\//i.test(clean);
    }

    function renderSafeMarkdown(rawText) {
        const escaped = escapeHtml(rawText);
        const lines = escaped.split(/\r?\n/);
        let html = '';
        let inUl = false;
        let inOl = false;

        function closeLists() {
            if (inUl) {
                html += '</ul>';
                inUl = false;
            }
            if (inOl) {
                html += '</ol>';
                inOl = false;
            }
        }

        function formatInline(line) {
            let out = line
                .replace(/\*\*([\s\S]+?)\*\*/g, '<strong>$1</strong>')
                .replace(/(^|[\s(>])\*([^*\n]+?)\*(?=[\s.,;:!?<)]|$)/g, '$1<em>$2</em>')
                .replace(/`([^`]+)`/g, '<code>$1</code>');
            return out.replace(/\*\*/g, '');
        }

        for (let i = 0; i < lines.length; i++) {
            const line = lines[i].trim();
            if (line === '') {
                closeLists();
                continue;
            }
            if (/^[-*_]{3,}$/.test(line)) {
                closeLists();
                html += '<hr class="border-slate-700/50 my-2">';
            } else if (/^#{1,4}\s+/.test(line)) {
                closeLists();
                html += '<h4>' + formatInline(line.replace(/^#{1,4}\s+/, '')) + '</h4>';
            } else if (/^\*\*[^*]+\*\*$/.test(line)) {
                closeLists();
                html += '<h4>' + formatInline(line.slice(2, -2)) + '</h4>';
            } else if (/^[-*•]\s+/.test(line)) {
                if (inOl) {
                    html += '</ol>';
                    inOl = false;
                }
                if (!inUl) {
                    html += '<ul>';
                    inUl = true;
                }
                html += '<li>' + formatInline(line.replace(/^[-*•]\s+/, '')) + '</li>';
            } else if (/^\d+\.\s+/.test(line)) {
                const olMatch = line.match(/^(\d+)\.\s+(.*)$/);
                const startNum = olMatch ? parseInt(olMatch[1], 10) : 1;
                const itemText = olMatch ? olMatch[2] : line;
                if (inUl) {
                    html += '</ul>';
                    inUl = false;
                }
                if (!inOl) {
                    html += startNum > 1 ? '<ol start="' + startNum + '">' : '<ol>';
                    inOl = true;
                }
                html += '<li>' + formatInline(itemText) + '</li>';
            } else {
                closeLists();
                html += '<p>' + formatInline(line) + '</p>';
            }
        }

        closeLists();
        return html || '<p>' + escaped + '</p>';
    }

    function formatIdr(num) {
        const val = Number(num) || 0;
        return 'Rp ' + val.toLocaleString('id-ID');
    }

    function formatBytes(bytes) {
        const b = Number(bytes) || 0;
        if (b <= 0) {
            return '';
        }
        if (b < 1024) {
            return b + ' B';
        }
        if (b < 1048576) {
            return Math.round(b / 1024) + ' KB';
        }
        return (b / 1048576).toFixed(1) + ' MB';
    }

    function isWonStatus(st) {
        return st === 'Won / Instalasi' || st === 'Dokumentasi & Selesai' || st === 'Won';
    }

    function isClosedStatus(st) {
        return st === 'Dokumentasi & Selesai' || st === 'Stuck / Lost' || st === 'Lost';
    }

    function stageMeta(st) {
        return PIPELINE_STAGES.find(function (s) { return s.key === st; }) || PIPELINE_STAGES[0];
    }

    function countChecklistDone(lead) {
        const cl = (lead && lead.checklist) || {};
        return (cl.followed_up ? 1 : 0) + (cl.meeting_done ? 1 : 0) + (cl.site_visit_done ? 1 : 0) + (cl.docs_complete ? 1 : 0);
    }

    function daysOverdue(dateStr) {
        if (!dateStr || !/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
            return 0;
        }
        const todayStr = new Date().toISOString().slice(0, 10);
        if (dateStr >= todayStr) {
            return 0;
        }
        const diff = Date.parse(todayStr + 'T00:00:00Z') - Date.parse(dateStr + 'T00:00:00Z');
        return Math.max(1, Math.round(diff / 86400000));
    }

    function docViewUrl(leadId, docId, download) {
        return './api.php?action=doc_view&lead_id=' + encodeURIComponent(leadId)
            + '&doc_id=' + encodeURIComponent(docId)
            + (download ? '&download=1' : '');
    }

    async function compressImageIfNeeded(file) {
        if (!file || !/^image\/(jpeg|png|webp)$/i.test(file.type) || file.size <= 450 * 1024) {
            return file;
        }
        return new Promise(function (resolve) {
            const reader = new FileReader();
            reader.onerror = function () { resolve(file); };
            reader.onload = function (ev) {
                const img = new Image();
                img.onerror = function () { resolve(file); };
                img.onload = function () {
                    try {
                        const maxDim = 1600;
                        let w = img.naturalWidth || img.width;
                        let h = img.naturalHeight || img.height;
                        if (w > maxDim || h > maxDim) {
                            if (w >= h) {
                                h = Math.round((h * maxDim) / w);
                                w = maxDim;
                            } else {
                                w = Math.round((w * maxDim) / h);
                                h = maxDim;
                            }
                        }
                        const canvas = document.createElement('canvas');
                        canvas.width = w;
                        canvas.height = h;
                        const ctx = canvas.getContext('2d');
                        if (!ctx) {
                            resolve(file);
                            return;
                        }
                        ctx.drawImage(img, 0, 0, w, h);
                        canvas.toBlob(function (blob) {
                            if (blob && blob.size > 0 && blob.size < file.size) {
                                const base = (file.name || 'foto').replace(/\.[^.]+$/, '');
                                resolve(new File([blob], base + '.jpg', { type: 'image/jpeg' }));
                            } else {
                                resolve(file);
                            }
                        }, 'image/jpeg', 0.82);
                    } catch (err) {
                        resolve(file);
                    }
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    async function apiUploadFile(action, formData) {
        const res = await fetch('./api.php?action=' + encodeURIComponent(action), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-Token': getCsrfToken()
            },
            body: formData
        });
        if (res.status === 401) {
            window.location.href = './login.php';
            throw new Error('Unauthorized');
        }
        const data = await res.json();
        if (!res.ok || !data.ok) {
            throw new Error(data.error || 'Upload gagal (' + res.status + ')');
        }
        return data;
    }

    function refreshIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function trackEvent(eventName, label) {
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({
            event: eventName,
            portal_section: label || state.activeView
        });
    }

    let toastTimer = null;
    function showToast(msg, isError) {
        const box = document.getElementById('toast-container');
        if (!box) {
            return;
        }
        box.textContent = msg;
        box.classList.remove('hidden', 'border-red-500/60', 'border-emerald-500/60');
        box.classList.add(isError ? 'border-red-500/60' : 'border-emerald-500/60');
        if (toastTimer) {
            clearTimeout(toastTimer);
        }
        toastTimer = setTimeout(function () {
            box.classList.add('hidden');
        }, 3600);
    }

    async function apiGet(action) {
        const res = await fetch('./api.php?action=' + encodeURIComponent(action), {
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

    async function apiPost(action, payload) {
        const res = await fetch('./api.php?action=' + encodeURIComponent(action), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': getCsrfToken()
            },
            body: JSON.stringify(payload || {})
        });
        if (res.status === 401) {
            window.location.href = './login.php';
            throw new Error('Unauthorized');
        }
        const data = await res.json();
        if (!res.ok || !data.ok) {
            throw new Error(data.error || 'Aksi gagal (' + res.status + ')');
        }
        return data;
    }

    function setBtnLoading(btn, loadingText) {
        if (!btn) {
            return function () {};
        }
        const origHtml = btn.innerHTML;
        const wasDisabled = btn.disabled;
        btn.disabled = true;
        btn.classList.add('opacity-70', 'cursor-wait');
        btn.innerHTML = '<span class="inline-block w-3 h-3 rounded-full border-2 border-current border-t-transparent animate-spin mr-1.5 align-middle"></span><span>' + escapeHtml(loadingText || 'Memproses...') + '</span>';
        return function () {
            btn.disabled = wasDisabled;
            btn.classList.remove('opacity-70', 'cursor-wait');
            btn.innerHTML = origHtml;
            refreshIcons();
        };
    }

    function setResearchMode(mode, subTab) {
        state.researchMode = mode === 'discover' ? 'discover' : 'desk';
        if (subTab && ['sector', 'signals', 'manual'].indexOf(subTab) !== -1) {
            state.discoverSubTab = subTab;
        }
        const deskPanel = document.getElementById('res-panel-desk');
        const discPanel = document.getElementById('res-panel-discover');
        const btnDesk = document.getElementById('btn-res-mode-desk');
        const btnDisc = document.getElementById('btn-res-mode-discover');
        const isDesk = state.researchMode === 'desk';

        if (deskPanel) { deskPanel.classList.toggle('hidden', !isDesk); }
        if (discPanel) { discPanel.classList.toggle('hidden', isDesk); }
        if (btnDesk) {
            btnDesk.className = isDesk
                ? 'px-3.5 py-2 rounded-xl bg-[#090d16] text-white text-xs font-bold flex items-center gap-2 transition-colors'
                : 'px-3.5 py-2 rounded-xl text-slate-700 hover:bg-slate-100 text-xs font-bold flex items-center gap-2 transition-colors';
        }
        if (btnDisc) {
            btnDisc.className = !isDesk
                ? 'px-3.5 py-2 rounded-xl bg-[#090d16] text-white text-xs font-bold flex items-center gap-2 transition-colors'
                : 'px-3.5 py-2 rounded-xl text-slate-700 hover:bg-slate-100 text-xs font-bold flex items-center gap-2 transition-colors';
        }

        const subMap = {
            sector: { btn: 'btn-disc-tab-sector', panel: 'res-disc-sector' },
            signals: { btn: 'btn-disc-tab-signals', panel: 'res-disc-signals' },
            manual: { btn: 'btn-disc-tab-manual', panel: 'res-disc-manual' }
        };
        Object.keys(subMap).forEach(function (key) {
            const active = state.discoverSubTab === key;
            const b = document.getElementById(subMap[key].btn);
            const p = document.getElementById(subMap[key].panel);
            if (p) { p.classList.toggle('hidden', !active); }
            if (b) {
                b.className = active
                    ? 'px-3.5 py-2 rounded-xl bg-[#090d16] text-white text-xs font-bold flex items-center gap-1.5 transition-colors'
                    : 'px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold flex items-center gap-1.5 transition-colors';
            }
        });
        refreshIcons();
    }

    function openModal(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.remove('hidden');
            refreshIcons();
        }
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.add('hidden');
        }
    }

    function switchView(viewName) {
        if (!VIEW_TITLES[viewName]) {
            return;
        }
        state.activeView = viewName;
        if (OPTIONAL_TOOL_VIEWS.indexOf(viewName) !== -1) {
            const toolsGroup = document.getElementById('sidebar-tools-group');
            if (toolsGroup) {
                toolsGroup.open = true;
            }
        }
        const isHubView = HUB_VIEWS.indexOf(viewName) !== -1;
        if (viewName !== 'settings') {
            applyWorkspaceChrome(isHubView ? 'hub' : 'crm');
        }
        document.querySelectorAll('.portal-view').forEach(function (sec) {
            sec.classList.toggle('hidden', sec.id !== 'view-' + viewName);
        });
        document.querySelectorAll('.nav-pill').forEach(function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-view') === viewName);
        });
        const titleEl = document.getElementById('header-view-title');
        if (titleEl) {
            titleEl.textContent = viewName === 'settings' && state.permissions && state.permissions.can_manage_system
                ? 'Pengaturan Akun, Tim & Integrasi Sistem'
                : VIEW_TITLES[viewName];
        }
        closeMobileSidebar();
        trackEvent('tkt_mkt_view_change', viewName);
        refreshIcons();
        if (isHubView && window.__TKT_HUB_ON_VIEW__) {
            window.__TKT_HUB_ON_VIEW__(viewName);
        }
    }

    function applyWorkspaceChrome(wsMode) {
        const ws = state.workspace || {};
        const canCrm = ws.can_access_crm !== false;
        const canHub = Boolean(ws.can_access_hub);
        const mode = (wsMode === 'hub' && canHub) ? 'hub' : (canCrm ? 'crm' : 'hub');
        state.activeWorkspace = mode;

        const swWrap = document.getElementById('workspace-switcher-wrap');
        const lockBadge = document.getElementById('workspace-locked-badge');
        const lockLbl = document.getElementById('workspace-locked-label');
        const navCrm = document.getElementById('nav-workspace-crm');
        const navHub = document.getElementById('nav-workspace-hub');
        const btnCrm = document.getElementById('btn-ws-crm');
        const btnHub = document.getElementById('btn-ws-hub');
        const remBtn = document.getElementById('header-reminder-btn');
        const quotaBox = document.getElementById('sidebar-quota-box');
        const syncGas = document.getElementById('header-sync-gas-btn');

        if (swWrap) { swWrap.classList.toggle('hidden', !(canCrm && canHub)); }
        if (lockBadge) {
            lockBadge.classList.toggle('hidden', canCrm || !canHub);
            if (!canCrm && canHub && lockLbl) {
                const cat = ws.scope_catalog || {};
                const props = ws.allowed_properties || [];
                lockLbl.textContent = props.map(function (p) { return (cat[p] && cat[p].short_label) || p; }).join(', ');
            }
        }
        if (navCrm) { navCrm.classList.toggle('hidden', mode !== 'crm' || !canCrm); }
        if (navHub) { navHub.classList.toggle('hidden', mode !== 'hub' || !canHub); }
        if (btnCrm) {
            btnCrm.className = mode === 'crm'
                ? 'px-2 py-1.5 rounded-lg text-[11px] font-bold bg-[#d9141d] text-white transition-colors truncate'
                : 'px-2 py-1.5 rounded-lg text-[11px] font-bold text-slate-300 hover:text-white transition-colors truncate';
        }
        if (btnHub) {
            btnHub.className = mode === 'hub'
                ? 'px-2 py-1.5 rounded-lg text-[11px] font-bold bg-[#d9141d] text-white transition-colors truncate'
                : 'px-2 py-1.5 rounded-lg text-[11px] font-bold text-slate-300 hover:text-white transition-colors truncate';
        }
        if (remBtn) { remBtn.classList.toggle('hidden', !canCrm || mode === 'hub'); }
        if (quotaBox) { quotaBox.classList.toggle('hidden', !canCrm || mode === 'hub'); }
        if (syncGas && (!canCrm || mode === 'hub')) {
            syncGas.classList.add('hidden');
            syncGas.classList.remove('inline-flex');
        }
    }

    function openMobileSidebar() {
        const sb = document.getElementById('portal-sidebar');
        const bd = document.getElementById('mobile-sidebar-backdrop');
        if (sb) {
            sb.classList.remove('-translate-x-full');
        }
        if (bd) {
            bd.classList.remove('hidden');
        }
    }

    function closeMobileSidebar() {
        const sb = document.getElementById('portal-sidebar');
        const bd = document.getElementById('mobile-sidebar-backdrop');
        if (sb) {
            sb.classList.add('-translate-x-full');
        }
        if (bd) {
            bd.classList.add('hidden');
        }
    }

    /* ========================================================================
     * RENDERERS
     * ======================================================================== */

    function renderAll() {
        renderOverview();
        renderResearch();
        renderFunnel();
        renderLeads();
        renderReports();
        renderOutboundTable();
        renderPricingTable();
        renderCaseStudies();
        renderSettings();
        renderTrash();
        renderIgnoredCompanies();
        renderReminders();
        renderTeamDatalist();
        renderQuotaIndicators();
        if (state.selectedSiteLeadId) {
            const modal = document.getElementById('modal-site-detail');
            if (modal && !modal.classList.contains('hidden')) {
                renderSiteDetailModal();
            }
        }
        refreshIcons();
    }

    function renderTeamDatalist() {
        const dl = document.getElementById('team-members-datalist');
        if (!dl) {
            return;
        }
        dl.innerHTML = (state.teamMembers || []).map(function (m) {
            const name = m.full_name || m.username || '';
            return '<option value="' + escapeHtml(name) + '">' + escapeHtml(m.role_label || '') + '</option>';
        }).join('');
    }

    function renderTrash() {
        const count = (state.trash || []).length;
        const badgeTop = document.getElementById('badge-trash-count');
        const badgeSet = document.getElementById('settings-trash-count');
        if (badgeTop) {
            badgeTop.textContent = String(count);
            badgeTop.className = count > 0
                ? 'px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800'
                : 'px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-700';
        }
        if (badgeSet) {
            badgeSet.textContent = String(count);
        }

        const box = document.getElementById('trash-list-box');
        if (!box) {
            return;
        }
        if (count === 0) {
            box.innerHTML = '<div class="p-6 rounded-2xl border border-dashed border-slate-300 text-center text-slate-500">Kotak Sampah kosong. Semua data Lead/Site dan dokumentasi proyek dalam keadaan aman.</div>';
            return;
        }

        const canPurge = Boolean(state.permissions && state.permissions.can_purge_trash);
        box.innerHTML = state.trash.map(function (tr) {
            const isDoc = tr.item_type === 'document';
            const typeBadge = isDoc
                ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">Dokumen</span>'
                : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">Lead / Site</span>';
            return '<div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">'
                + '<div class="min-w-0 space-y-0.5">'
                + '<div class="flex flex-wrap items-center gap-1.5">' + typeBadge
                + '<span class="font-extrabold text-slate-950 truncate">' + escapeHtml(tr.label || tr.trash_id) + '</span></div>'
                + (tr.detail ? '<span class="block text-[11px] text-slate-600">' + escapeHtml(tr.detail) + '</span>' : '')
                + '<span class="block text-[10px] text-slate-400">Dihapus ' + escapeHtml(tr.deleted_at || '') + ' oleh ' + escapeHtml(tr.deleted_by || 'Tim') + '</span>'
                + '</div>'
                + '<div class="flex items-center gap-1.5 flex-shrink-0">'
                + '<button type="button" data-action="trash-restore" data-id="' + escapeHtml(tr.trash_id) + '" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition-colors">Pulihkan</button>'
                + (canPurge ? '<button type="button" data-action="trash-purge" data-id="' + escapeHtml(tr.trash_id) + '" data-name="' + escapeHtml(tr.label || tr.trash_id) + '" class="px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-[11px] font-bold transition-colors">Hapus Permanen</button>' : '')
                + '</div>'
                + '</div>';
        }).join('');
    }

    function renderQuotaIndicators() {
        const q = state.quota || { sent_count: 0, daily_limit: 25 };
        const pct = Math.min(100, Math.round((q.sent_count / Math.max(1, q.daily_limit)) * 100));
        const label = q.sent_count + ' / ' + q.daily_limit;
        const sbLabel = document.getElementById('sidebar-quota-label');
        const sbBar = document.getElementById('sidebar-quota-bar');
        const outPill = document.getElementById('outbound-quota-pill');
        if (sbLabel) {
            sbLabel.textContent = label;
        }
        if (sbBar) {
            sbBar.style.width = pct + '%';
        }
        if (outPill) {
            outPill.textContent = label;
        }

        const badgeLeads = document.getElementById('badge-leads-count');
        const badgeOut = document.getElementById('badge-outbound-count');
        const badgeRes = document.getElementById('badge-research-count');
        if (badgeLeads) {
            badgeLeads.textContent = String(state.leads.length);
        }
        if (badgeOut) {
            badgeOut.textContent = String(state.outbound.length);
        }
        if (badgeRes) {
            badgeRes.textContent = String(state.researchAccounts.length);
        }

        const sbRole = document.getElementById('sidebar-user-role');
        if (sbRole && state.user) {
            const rKey = String(state.user.role || 'staff').toLowerCase();
            sbRole.textContent = state.user.role_label || (ROLE_LABEL_MAP[rKey] && ROLE_LABEL_MAP[rKey].text) || 'Marketing';
        }

        const syncBtn = document.getElementById('header-sync-gas-btn');
        if (syncBtn) {
            const canCfg = Boolean(state.permissions && (state.permissions.can_manage_workspace_config || state.permissions.can_manage_system));
            const showSync = canCfg && Boolean((state.permissions && state.permissions.can_manage_system) || (state.integrations && state.integrations.gas_configured));
            syncBtn.classList.toggle('hidden', !showSync);
            syncBtn.classList.toggle('md:inline-flex', showSync);
        }
    }

    function getDueReminderItems() {
        const today = new Date().toISOString().slice(0, 10);
        const meFull = state.user && state.user.full_name ? String(state.user.full_name).trim().toLowerCase() : '';
        const meUser = state.user && state.user.username ? String(state.user.username).trim().toLowerCase() : '';
        const items = [];
        (state.leads || []).forEach(function (l) {
            if (isClosedStatus(l.status)) { return; }
            const isDue = (!l.next_followup_at || l.next_followup_at <= today);
            const missingBast = isWonStatus(l.status) && !(l.checklist && l.checklist.docs_complete);
            if (!isDue && !missingBast) { return; }
            const pic = String(l.assigned_to || '').trim().toLowerCase();
            const isMine = pic === '' || pic === meFull || pic === meUser;
            const od = l.next_followup_at ? daysOverdue(l.next_followup_at) : 0;
            items.push({ lead: l, isDue: isDue, missingBast: missingBast, isMine: isMine, overdueDays: od });
        });
        items.sort(function (a, b) {
            if (a.overdueDays !== b.overdueDays) { return b.overdueDays - a.overdueDays; }
            return (a.missingBast ? 0 : 1) - (b.missingBast ? 0 : 1);
        });
        return items;
    }

    function renderReminders() {
        const allItems = getDueReminderItems();
        const badge = document.getElementById('badge-reminder-count');
        if (badge) {
            badge.textContent = String(allItems.length);
            badge.className = allItems.length > 0
                ? 'px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#d9141d] text-white'
                : 'px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-200 text-slate-700';
        }

        const btnMine = document.getElementById('btn-rem-filter-mine');
        const btnAll = document.getElementById('btn-rem-filter-all');
        if (btnMine && btnAll) {
            btnMine.className = state.reminderFilter === 'mine'
                ? 'px-3 py-1 rounded-lg bg-[#090d16] text-white text-[11px] font-bold'
                : 'px-3 py-1 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold';
            btnAll.className = state.reminderFilter === 'all'
                ? 'px-3 py-1 rounded-lg bg-[#090d16] text-white text-[11px] font-bold'
                : 'px-3 py-1 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold';
        }

        const box = document.getElementById('reminders-list-box');
        if (!box) { return; }

        const visible = state.reminderFilter === 'mine'
            ? allItems.filter(function (it) { return it.isMine; })
            : allItems;

        if (allItems.length === 0) {
            box.innerHTML = '<div class="p-6 rounded-2xl border border-dashed border-emerald-300 bg-emerald-50/40 text-center text-slate-600">Semua tugas Follow-Up &amp; BAST hari ini sudah bersih.</div>';
            return;
        }
        if (visible.length === 0) {
            box.innerHTML = '<div class="p-5 rounded-2xl border border-slate-200 bg-slate-50 text-center text-slate-600">Tidak ada tugas khusus atas nama Anda saat ini, namun ada <strong>' + allItems.length + ' tugas tim</strong> lain. Klik tab <strong>Semua Tim</strong> di atas untuk melihatnya.</div>';
            return;
        }

        box.innerHTML = visible.map(function (it) {
            const l = it.lead;
            const kindBadge = it.missingBast
                ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">BAST Belum Lengkap</span>'
                : (it.overdueDays > 0
                    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-[#d9141d] border border-red-200">Terlewat ' + it.overdueDays + ' hari</span>'
                    : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">Jadwal Hari Ini</span>');
            const waBtnHtml = l.wa_url
                ? '<a href="' + escapeHtml(l.wa_url) + '" target="_blank" rel="noopener noreferrer" data-action="rem-wa" data-id="' + escapeHtml(l.lead_id) + '" class="px-2.5 py-1.5 rounded-lg bg-[#25D366] hover:bg-[#1ebe5d] text-white text-[11px] font-bold">Buka WA</a>'
                : '';
            return '<div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2 min-w-0">'
                + '<div class="flex flex-wrap items-start justify-between gap-2 min-w-0">'
                + '<div class="min-w-0 flex-1">'
                + '<div class="flex flex-wrap items-center gap-1.5 mb-0.5">' + kindBadge
                + '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ' + stageMeta(l.status).pill + '">' + escapeHtml(l.status) + '</span></div>'
                + '<span class="block font-extrabold text-slate-950 text-xs break-words">' + escapeHtml(l.company_name) + (l.site_name ? ' — ' + escapeHtml(l.site_name) : '') + '</span>'
                + '<span class="block text-[11px] text-slate-600 break-words">PIC Klien: ' + escapeHtml(l.pic_name) + (l.whatsapp ? ' &bull; ' + escapeHtml(l.whatsapp) : '') + (l.email ? ' &bull; ' + escapeHtml(l.email) : '') + '</span>'
                + '<span class="block text-[10px] text-slate-400">PIC Mkt: ' + escapeHtml(l.assigned_to || 'Tim') + ' &bull; Target: ' + escapeHtml(l.next_followup_at || 'Hari Ini') + '</span>'
                + '</div>'
                + '</div>'
                + '<div class="flex flex-wrap gap-1.5">'
                + waBtnHtml
                + '<button type="button" data-action="lead-ai" data-id="' + escapeHtml(l.lead_id) + '" class="px-2.5 py-1.5 rounded-lg bg-[#090d16] hover:bg-[#d9141d] text-white text-[11px] font-bold">AI &amp; Email</button>'
                + '<button type="button" data-action="rem-snooze" data-id="' + escapeHtml(l.lead_id) + '" class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-[11px] font-bold">Tunda +2 Hr</button>'
                + '<button type="button" data-action="lead-detail" data-id="' + escapeHtml(l.lead_id) + '" class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-bold">Detail</button>'
                + '</div>'
                + '</div>';
        }).join('');
    }

    function renderOverview() {
        const leads = state.leads;
        const highCount = leads.filter(function (l) {
            return l.ai_score === 'High' || l.status === 'Meeting / Site Visit' || l.status === 'Site Survey';
        }).length;
        const wonLeads = leads.filter(function (l) {
            return isWonStatus(l.status);
        });
        const wonNeedDocs = wonLeads.filter(function (l) {
            return !(l.checklist && l.checklist.docs_complete);
        }).length;
        const sentOut = state.outbound.filter(function (o) {
            return o.approval_status === 'Sent';
        }).length;

        document.getElementById('kpi-total-leads').textContent = String(leads.length);
        document.getElementById('kpi-high-leads').textContent = String(highCount);
        document.getElementById('kpi-won-leads').textContent = String(wonLeads.length);
        document.getElementById('kpi-outbound-sent').textContent = String(sentOut);

        const wonHintEl = document.getElementById('kpi-won-docs-hint');
        if (wonHintEl) {
            if (wonNeedDocs > 0) {
                wonHintEl.textContent = wonNeedDocs + ' perlu BAST';
                wonHintEl.className = 'text-[11px] font-bold text-amber-600';
            } else {
                wonHintEl.textContent = 'Closing';
                wonHintEl.className = 'text-[11px] font-semibold text-emerald-700';
            }
        }

        const today = new Date().toISOString().slice(0, 10);
        const dueLeads = leads.filter(function (l) {
            return !isClosedStatus(l.status) && (!l.next_followup_at || l.next_followup_at <= today);
        }).slice(0, 6);

        const dueBox = document.getElementById('overview-followup-list');
        if (!dueBox) {
            return;
        }
        if (dueLeads.length === 0) {
            dueBox.innerHTML = '<div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 text-center">Belum ada antrean follow-up yang jatuh tempo. Tambahkan lead baru di tab Pipeline &amp; Site Tracker.</div>';
        } else {
            dueBox.innerHTML = dueLeads.map(function (l) {
                const od = daysOverdue(l.next_followup_at);
                const odPill = od > 0
                    ? '<span class="ml-1.5 px-1.5 py-0.5 rounded bg-red-100 text-[#d9141d] text-[9px] font-extrabold">Lewat ' + od + ' hr</span>'
                    : '';
                return '<div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">'
                    + '<div class="min-w-0">'
                    + '<span class="block font-bold text-slate-900 truncate">' + escapeHtml(l.company_name) + (l.site_name ? ' — ' + escapeHtml(l.site_name) : '') + odPill + '</span>'
                    + '<span class="block text-[11px] text-slate-500 truncate">' + escapeHtml(l.pic_name) + ' &bull; ' + escapeHtml(l.service_category) + ' &bull; Target: ' + escapeHtml(l.next_followup_at || 'Hari ini') + '</span>'
                    + '</div>'
                    + '<div class="flex items-center gap-1.5 flex-shrink-0">'
                    + '<span class="hidden sm:inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold border ' + stageMeta(l.status).pill + '">' + escapeHtml(l.status) + '</span>'
                    + '<button type="button" data-action="lead-detail" data-id="' + escapeHtml(l.lead_id) + '" class="px-2.5 py-1 rounded-lg bg-[#090d16] hover:bg-[#d9141d] text-white text-[10px] font-bold transition-colors">Detail Site</button>'
                    + '</div>'
                    + '</div>';
            }).join('');
        }

        const intInfo = state.integrations || {};
        const aiAny = Boolean(intInfo.ai_groq_ready || intInfo.ai_gemini_ready || intInfo.ai_openrouter_ready);
        const aiPill = document.getElementById('ai-engine-pill');
        if (aiPill) {
            aiPill.innerHTML = '<span class="w-2 h-2 rounded-full ' + (aiAny ? 'bg-emerald-500' : 'bg-amber-500') + '"></span>'
                + '<span>' + (aiAny ? 'Asisten AI Aktif' : 'Mode AI Lokal') + '</span>';
        }

        const bastAlert = document.getElementById('overview-bast-alert');
        if (bastAlert) {
            const missingBast = wonLeads.filter(function (l) {
                return !(l.checklist && l.checklist.docs_complete);
            });
            if (missingBast.length > 0) {
                bastAlert.classList.remove('hidden');
                bastAlert.innerHTML = '<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">'
                    + '<div><strong>' + missingBast.length + ' proyek Deal/Instalasi belum lengkap BAST:</strong> '
                    + missingBast.slice(0, 4).map(function (w) {
                        return '<button type="button" data-action="lead-detail" data-id="' + escapeHtml(w.lead_id) + '" class="underline font-bold hover:text-[#d9141d] mr-2">' + escapeHtml(w.company_name + (w.site_name ? ' (' + w.site_name + ')' : '')) + '</button>';
                    }).join('')
                    + '</div>'
                    + '</div>';
            } else {
                bastAlert.classList.add('hidden');
            }
        }

        const updatesBox = document.getElementById('overview-recent-updates');
        if (updatesBox) {
            const updates = (state.recentUpdates || []).slice(0, 6);
            if (updates.length === 0) {
                updatesBox.innerHTML = '<div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 text-center">Belum ada catatan update lapangan. Buka kartu proyek di Pipeline &amp; Site untuk mencatat progres kunjungan.</div>';
            } else {
                updatesBox.innerHTML = updates.map(function (u) {
                    const stInfo = stageMeta(u.status);
                    return '<div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-start justify-between gap-3">'
                        + '<div class="min-w-0">'
                        + '<div class="flex flex-wrap items-center gap-1.5">'
                        + '<span class="font-bold text-slate-900 truncate">' + escapeHtml(u.company_name) + (u.site_name ? ' — ' + escapeHtml(u.site_name) : '') + '</span>'
                        + '<span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold border ' + stInfo.pill + '">' + escapeHtml(u.status) + '</span>'
                        + '</div>'
                        + '<p class="text-[11px] text-slate-700 mt-0.5 line-clamp-2">' + escapeHtml(u.reason) + '</p>'
                        + '<span class="block text-[10px] text-slate-400 mt-0.5">' + escapeHtml(u.actor || u.assigned_to || 'Tim') + (u.assigned_to ? ' &bull; PIC: ' + escapeHtml(u.assigned_to) : '') + ' &bull; ' + escapeHtml(u.created_at || '') + '</span>'
                        + '</div>'
                        + '<button type="button" data-action="lead-detail" data-id="' + escapeHtml(u.lead_id) + '" class="px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold flex-shrink-0">Buka</button>'
                        + '</div>';
                }).join('');
            }
        }

        const statusBox = document.getElementById('overview-integration-badges');
        if (statusBox) {
            const isAdminSys = Boolean(state.permissions && state.permissions.can_manage_system);
            const rows = [
                { label: 'Asisten AI (Analisa Prospek & Draf)', ok: aiAny, note: aiAny ? 'Siap Dipakai' : 'Mode Lokal Aktif' },
                { label: 'Penyimpanan Data & Foto/PDF BAST', ok: true, note: 'Aman & Siap Ekspor' }
            ];
            if (intInfo.gdrive_folder_url || isAdminSys) {
                rows.push({ label: 'Folder Arsip Google Drive Kantor', ok: Boolean(intInfo.gdrive_folder_url), note: intInfo.gdrive_folder_url ? 'Terhubung' : 'Opsional (Pengaturan Admin IT)' });
            }
            if (isAdminSys || intInfo.telegram_configured) {
                rows.push({ label: 'Notifikasi Telegram Tim', ok: Boolean(intInfo.telegram_configured), note: intInfo.telegram_configured ? 'Terhubung' : 'Opsional (Belum diisi)' });
            }
            if (isAdminSys || intInfo.gas_configured || intInfo.gsheet_url) {
                rows.push({ label: 'Google Sheets CRM', ok: Boolean(intInfo.gas_configured || intInfo.gsheet_url), note: intInfo.gas_configured ? 'Sinkron Otomatis' : (intInfo.gsheet_url ? 'Link Tersimpan' : 'Opsional (Pakai Ekspor CSV)') });
            }
            statusBox.innerHTML = rows.map(function (r) {
                return '<div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200">'
                    + '<span class="font-semibold text-slate-700">' + escapeHtml(r.label) + '</span>'
                    + '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold ' + (r.ok ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-200/70 text-slate-600') + '">' + escapeHtml(r.note) + '</span>'
                    + '</div>';
            }).join('');
        }

        const wsBox = document.getElementById('overview-workspace-links');
        if (wsBox) {
            const btns = [];
            if (intInfo.gdrive_folder_url) {
                btns.push('<button type="button" data-action="ws-preview-drive" class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold inline-flex items-center gap-1.5"><i data-lucide="folder-open" class="w-3.5 h-3.5"></i><span>Preview Drive Kantor</span></button>');
                btns.push('<a href="' + escapeHtml(safeHttpUrl(intInfo.gdrive_folder_url)) + '" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-[11px] font-bold">Buka Drive</a>');
            }
            if (intInfo.gsheet_url) {
                btns.push('<button type="button" data-action="ws-preview-sheet" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold inline-flex items-center gap-1.5"><i data-lucide="table" class="w-3.5 h-3.5"></i><span>Preview Sheet CRM</span></button>');
                btns.push('<a href="' + escapeHtml(safeHttpUrl(intInfo.gsheet_url)) + '" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-[11px] font-bold">Buka Sheet</a>');
            }
            wsBox.innerHTML = btns.join('');
            wsBox.classList.toggle('hidden', btns.length === 0);
        }
    }

    function getFilteredLeads() {
        const searchEl = document.getElementById('leads-search');
        const statusEl = document.getElementById('leads-status-filter');
        const typeEl = document.getElementById('leads-client-type-filter');
        const query = ((searchEl && searchEl.value) || '').toLowerCase().trim();
        const statusFilter = (statusEl && statusEl.value) || 'all';
        const typeFilter = (typeEl && typeEl.value) || 'all';
        const meFull = state.user && state.user.full_name ? String(state.user.full_name).trim().toLowerCase() : '';
        const meUser = state.user && state.user.username ? String(state.user.username).trim().toLowerCase() : '';

        return state.leads.filter(function (l) {
            if (state.leadsOwnerFilter === 'mine') {
                const pic = String(l.assigned_to || '').trim().toLowerCase();
                if (pic !== '' && pic !== meFull && pic !== meUser) {
                    return false;
                }
            }
            if (statusFilter !== 'all' && l.status !== statusFilter) {
                return false;
            }
            if (typeFilter !== 'all' && (l.client_type || 'New Candidate') !== typeFilter) {
                return false;
            }
            if (!query) {
                return true;
            }
            const text = [l.company_name, l.site_name, l.site_address, l.pic_name, l.assigned_to, l.location, l.service_category, l.project_scheme, l.blocker_reason].join(' ').toLowerCase();
            return text.indexOf(query) !== -1;
        });
    }

    function renderLeadsStageJumpBar(filtered) {
        const bar = document.getElementById('leads-stage-jumpbar');
        if (!bar) { return; }
        const isKanban = state.leadsViewMode === 'kanban';
        bar.classList.toggle('hidden', !isKanban);
        if (!isKanban) { return; }
        const shortLabels = {
            'New Lead': 'New Lead',
            'Contacted': 'Contacted',
            'Meeting / Site Visit': 'Visit / Meeting',
            'Quotation': 'Quotation',
            'Won / Instalasi': 'Won / Instalasi',
            'Dokumentasi & Selesai': 'Selesai',
            'Stuck / Lost': 'Stuck / Lost'
        };
        bar.innerHTML = PIPELINE_STAGES.map(function (st) {
            const cnt = filtered.filter(function (l) { return l.status === st.key; }).length;
            return '<button type="button" data-action="kanban-jump" data-stage="' + escapeHtml(st.key) + '" class="flex-shrink-0 px-2.5 py-1 rounded-full border text-[11px] font-bold transition-colors hover:border-[#090d16] ' + (cnt > 0 ? st.pill : 'bg-white text-slate-500 border-slate-200') + '">'
                + escapeHtml(shortLabels[st.key] || st.label) + ' <span class="font-extrabold">(' + cnt + ')</span></button>';
        }).join('');
    }

    function renderLeads() {
        const kanbanWrap = document.getElementById('leads-kanban-wrap');
        const tableWrap = document.getElementById('leads-table-wrap');
        const btnKanban = document.getElementById('btn-leads-mode-kanban');
        const btnTable = document.getElementById('btn-leads-mode-table');
        const ownerAll = document.getElementById('leads-owner-all');
        const ownerMine = document.getElementById('leads-owner-mine');
        if (ownerAll && ownerMine) {
            const isMine = state.leadsOwnerFilter === 'mine';
            ownerAll.className = !isMine
                ? 'px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-[#090d16] text-white transition-colors'
                : 'px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-slate-600 hover:text-slate-950 transition-colors';
            ownerMine.className = isMine
                ? 'px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-[#090d16] text-white transition-colors'
                : 'px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-slate-600 hover:text-slate-950 transition-colors';
        }
        if (kanbanWrap && tableWrap) {
            const isKanban = state.leadsViewMode === 'kanban';
            kanbanWrap.classList.toggle('hidden', !isKanban);
            tableWrap.classList.toggle('hidden', isKanban);
            if (btnKanban) { btnKanban.classList.toggle('active', isKanban); }
            if (btnTable) { btnTable.classList.toggle('active', !isKanban); }
        }

        const filtered = getFilteredLeads();
        renderLeadsStageJumpBar(filtered);
        renderLeadsKanban(filtered);
        renderLeadsTable(filtered);
        refreshIcons();
    }

    function renderLeadsKanban(filtered) {
        const board = document.getElementById('leads-kanban-board');
        if (!board) {
            return;
        }
        const statusFilter = (document.getElementById('leads-status-filter') && document.getElementById('leads-status-filter').value) || 'all';
        const visibleStages = statusFilter === 'all'
            ? PIPELINE_STAGES
            : PIPELINE_STAGES.filter(function (s) { return s.key === statusFilter; });

        board.innerHTML = visibleStages.map(function (st) {
            const items = filtered.filter(function (l) { return l.status === st.key; });
            const cardsHtml = items.length === 0
                ? '<div class="p-4 rounded-xl border border-dashed border-slate-200 text-center text-[11px] text-slate-400">Belum ada proyek di tahap ini.</div>'
                : items.map(function (l) {
                    const chkDone = countChecklistDone(l);
                    const docsCount = (l.attachments || []).length;
                    const od = !isClosedStatus(l.status) ? daysOverdue(l.next_followup_at) : 0;
                    const typePill = l.client_type === 'Existing Partner'
                        ? '<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9px] font-bold">Existing</span>'
                        : '<span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 text-[9px] font-bold">New</span>';
                    const srcPill = l.source === 'web_booking'
                        ? '<span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[9px] font-bold">Web</span>'
                        : (l.source === 'research_ai' ? '<span class="px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 text-[9px] font-bold">Riset AI</span>' : '');
                    const odPill = od > 0
                        ? '<span class="px-1.5 py-0.5 rounded bg-red-100 text-[#d9141d] text-[9px] font-extrabold">Lewat ' + od + ' hr</span>'
                        : '';
                    const lastTl = (l.timeline && l.timeline.length > 0) ? l.timeline[0] : null;
                    const noteSnippet = l.blocker_reason
                        ? '<div class="p-2 rounded-lg bg-red-50 border border-red-200 text-[10px] text-red-800 line-clamp-2"><strong>Kendala:</strong> ' + escapeHtml(l.blocker_reason) + '</div>'
                        : (lastTl && lastTl.reason ? '<p class="text-[10px] text-slate-500 line-clamp-2"><strong class="text-slate-700">Update:</strong> ' + escapeHtml(lastTl.reason) + '</p>' : '');

                    return '<div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm hover:border-red-300 transition-colors space-y-2">'
                        + '<div class="flex flex-wrap items-center justify-between gap-1">'
                        + '<div class="flex flex-wrap items-center gap-1">' + typePill + srcPill + odPill + '</div>'
                        + '<span class="text-[10px] font-bold text-slate-500">' + escapeHtml(l.branch_count || 1) + ' cab</span>'
                        + '</div>'
                        + '<div>'
                        + '<button type="button" data-action="lead-detail" data-id="' + escapeHtml(l.lead_id) + '" class="text-left block w-full font-extrabold text-xs text-slate-950 hover:text-[#d9141d] leading-snug">' + escapeHtml(l.company_name) + '</button>'
                        + (l.site_name ? '<span class="block text-[11px] font-semibold text-slate-700 truncate">' + escapeHtml(l.site_name) + '</span>' : '')
                        + '<span class="block text-[10px] text-slate-500 truncate">' + escapeHtml(l.pic_name) + ' &bull; ' + escapeHtml(l.location) + (l.assigned_to ? ' &bull; Mkt: ' + escapeHtml(l.assigned_to) : '') + '</span>'
                        + '</div>'
                        + '<div class="flex flex-wrap gap-1 text-[10px]">'
                        + '<span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold truncate max-w-full">' + escapeHtml(l.service_category) + '</span>'
                        + '<span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 font-semibold">' + escapeHtml(l.project_scheme || 'Turnkey A-Z') + '</span>'
                        + '</div>'
                        + '<div class="flex items-center justify-between text-[10px] text-slate-600 pt-0.5">'
                        + '<span class="font-semibold">Checklist: <strong class="' + (chkDone === 4 ? 'text-emerald-600' : 'text-slate-900') + '">' + chkDone + '/4</strong></span>'
                        + '<span class="font-semibold">Docs: <strong class="text-slate-900">' + docsCount + '</strong></span>'
                        + '</div>'
                        + noteSnippet
                        + '<div class="flex items-center gap-1.5 pt-1 border-t border-slate-100">'
                        + '<button type="button" data-action="lead-detail" data-id="' + escapeHtml(l.lead_id) + '" class="flex-1 py-1.5 px-2 rounded-lg bg-[#090d16] hover:bg-[#d9141d] text-white text-[10px] font-bold transition-colors text-center">Detail Site &amp; Docs</button>'
                        + '<button type="button" data-action="lead-ai" data-id="' + escapeHtml(l.lead_id) + '" class="py-1.5 px-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-bold" title="AI Score &amp; Balas">AI</button>'
                        + '<button type="button" data-action="lead-edit" data-id="' + escapeHtml(l.lead_id) + '" class="py-1.5 px-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold">Edit</button>'
                        + '</div>'
                        + '</div>';
                }).join('');

            return '<div data-stage-col="' + escapeHtml(st.key) + '" class="kanban-col bg-slate-100/90 border border-slate-200 border-t-4 ' + st.accent + ' rounded-2xl p-3 space-y-2.5">'
                + '<div class="flex items-center justify-between gap-2 px-0.5">'
                + '<h3 class="text-xs font-extrabold text-slate-900 truncate">' + escapeHtml(st.label) + '</h3>'
                + '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-white border border-slate-200 text-slate-700">' + items.length + '</span>'
                + '</div>'
                + '<div class="space-y-2.5">' + cardsHtml + '</div>'
                + '</div>';
        }).join('');
    }

    function renderLeadsTable(filtered) {
        const tbody = document.getElementById('leads-table-body');
        if (!tbody) {
            return;
        }
        const rows = Array.isArray(filtered) ? filtered : getFilteredLeads();

        if (rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada data proyek / lead B2B yang cocok. Klik <strong>Tambah Lead / Site</strong> untuk memulai.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map(function (l) {
            const chkDone = countChecklistDone(l);
            const docsCount = (l.attachments || []).length;
            const od = !isClosedStatus(l.status) ? daysOverdue(l.next_followup_at) : 0;
            const typeBadge = l.client_type === 'Existing Partner'
                ? ' <span class="ml-1 inline-flex px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9px] font-bold uppercase align-middle">Existing</span>'
                : ' <span class="ml-1 inline-flex px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 text-[9px] font-bold uppercase align-middle">New</span>';
            const sourceBadge = l.source === 'web_booking'
                ? ' <span class="ml-1 inline-flex px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[9px] font-bold uppercase align-middle">Web</span>'
                : '';
            const stInfo = stageMeta(l.status);
            return '<tr class="hover:bg-slate-50/70">'
                + '<td class="py-3 px-4 align-top">'
                + '<button type="button" data-action="lead-detail" data-id="' + escapeHtml(l.lead_id) + '" class="text-left font-extrabold text-slate-950 hover:text-[#d9141d]">' + escapeHtml(l.company_name) + '</button>' + typeBadge + sourceBadge
                + (l.site_name ? '<span class="block text-[11px] font-semibold text-slate-700">' + escapeHtml(l.site_name) + '</span>' : '')
                + '<span class="block text-[11px] text-slate-500">' + escapeHtml(l.pic_name) + ' &bull; ' + escapeHtml(l.email || l.whatsapp) + (l.assigned_to ? ' &bull; <strong class="text-slate-700">PIC Mkt: ' + escapeHtml(l.assigned_to) + '</strong>' : '') + '</span>'
                + '</td>'
                + '<td class="py-3 px-4 align-top">'
                + '<span class="block font-semibold text-slate-800">' + escapeHtml(l.service_category) + '</span>'
                + '<span class="block text-[11px] text-slate-500">' + escapeHtml(l.project_scheme || 'Turnkey A-Z') + ' &bull; ' + escapeHtml(l.branch_count || 1) + ' cabang &bull; ' + escapeHtml(l.location) + '</span>'
                + '</td>'
                + '<td class="py-3 px-4 align-top">'
                + '<span class="block text-[11px] font-bold text-slate-800">Checklist: ' + chkDone + '/4</span>'
                + '<span class="block text-[11px] text-slate-500">' + docsCount + ' dokumentasi' + (l.checklist && l.checklist.docs_complete ? ' (BAST OK)' : '') + '</span>'
                + '</td>'
                + '<td class="py-3 px-4 align-top">'
                + '<span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold border ' + stInfo.pill + '">' + escapeHtml(l.status) + '</span>'
                + (l.blocker_reason ? '<span class="block text-[10px] text-red-700 mt-1 max-w-[200px] truncate" title="' + escapeHtml(l.blocker_reason) + '">Kendala: ' + escapeHtml(l.blocker_reason) + '</span>' : '')
                + '</td>'
                + '<td class="py-3 px-4 align-top text-[11px] ' + (od > 0 ? 'text-[#d9141d] font-bold' : 'text-slate-600') + '">'
                + escapeHtml(l.next_followup_at || '-')
                + (od > 0 ? '<span class="block text-[10px]">Lewat ' + od + ' hari</span>' : '')
                + '</td>'
                + '<td class="py-3 px-4 align-top text-right whitespace-nowrap space-x-1">'
                + '<button type="button" data-action="lead-detail" data-id="' + escapeHtml(l.lead_id) + '" class="px-2.5 py-1.5 rounded-lg bg-[#d9141d] hover:bg-[#b50e16] text-white text-[11px] font-bold">Detail Site</button>'
                + '<button type="button" data-action="lead-ai" data-id="' + escapeHtml(l.lead_id) + '" class="px-2.5 py-1.5 rounded-lg bg-[#090d16] hover:bg-slate-800 text-white text-[11px] font-bold transition-colors">AI Balas</button>'
                + '<button type="button" data-action="lead-edit" data-id="' + escapeHtml(l.lead_id) + '" class="px-2 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold">Edit</button>'
                + '<button type="button" data-action="lead-delete" data-id="' + escapeHtml(l.lead_id) + '" class="px-2 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-[11px] font-bold">Hapus</button>'
                + '</td>'
                + '</tr>';
        }).join('');
    }

    /* ========================================================================
     * SITE DETAIL MODAL (MINI-GDRIVE + IN-PAGE PREVIEW + ACTIVITY TIMELINE)
     * ======================================================================== */

    function setSiteDetailTab(tabName) {
        state.siteDetailTab = tabName === 'timeline' ? 'timeline' : 'docs';
        const btnDocs = document.getElementById('sd-tab-btn-docs');
        const btnTl = document.getElementById('sd-tab-btn-timeline');
        const panelDocs = document.getElementById('sd-panel-docs');
        const panelTl = document.getElementById('sd-panel-timeline');
        const isDocs = state.siteDetailTab === 'docs';
        if (btnDocs) { btnDocs.classList.toggle('active', isDocs); }
        if (btnTl) { btnTl.classList.toggle('active', !isDocs); }
        if (panelDocs) { panelDocs.classList.toggle('hidden', !isDocs); }
        if (panelTl) { panelTl.classList.toggle('hidden', isDocs); }
    }

    function openSiteDetailModal(leadId) {
        state.selectedSiteLeadId = leadId;
        setSiteDetailTab(state.siteDetailTab || 'docs');
        renderSiteDetailModal();
        openModal('modal-site-detail');
    }

    function renderSiteDetailModal() {
        const lead = state.leads.find(function (x) { return x.lead_id === state.selectedSiteLeadId; });
        if (!lead) {
            return;
        }

        const stInfo = stageMeta(lead.status);
        const badgesEl = document.getElementById('sd-badges');
        if (badgesEl) {
            badgesEl.innerHTML = '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border ' + stInfo.pill + '">' + escapeHtml(lead.status) + '</span>'
                + '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200/80 text-slate-700">' + escapeHtml(lead.client_type || 'New Candidate') + '</span>'
                + '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">' + escapeHtml(lead.project_scheme || 'Turnkey A-Z') + ' &bull; ' + escapeHtml(lead.branch_count || 1) + ' Cabang</span>';
        }

        document.getElementById('sd-title').textContent = lead.company_name + (lead.site_name ? ' — ' + lead.site_name : '');
        document.getElementById('sd-subtitle').textContent = lead.service_category + ' • ' + lead.location + ' • Follow-Up: ' + (lead.next_followup_at || '-');
        document.getElementById('sd-address').textContent = lead.site_address || (lead.location + ' (lengkapi alamat detail di Edit Info untuk pin Maps presisi)');
        document.getElementById('sd-pic-contact').textContent = lead.pic_name + (lead.whatsapp ? ' • WA/HP: ' + lead.whatsapp : '') + (lead.email ? ' • Email: ' + lead.email : '');
        const sdAssigned = document.getElementById('sd-assigned');
        if (sdAssigned) {
            sdAssigned.textContent = lead.assigned_to || 'Belum ditentukan';
        }
        document.getElementById('sd-boq').textContent = lead.boq_summary || '-';

        const mapsBtn = document.getElementById('sd-btn-maps');
        const waBtn = document.getElementById('sd-btn-wa');
        const telBtn = document.getElementById('sd-btn-tel');
        if (mapsBtn) {
            mapsBtn.href = lead.maps_url || ('https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(lead.company_name + ' ' + lead.location));
        }
        if (waBtn) {
            const hasWa = Boolean(lead.wa_url && lead.wa_url !== '#');
            waBtn.href = hasWa ? lead.wa_url : '#';
            waBtn.classList.toggle('hidden', !hasWa);
        }
        if (telBtn) {
            const digits = String(lead.whatsapp || '').replace(/[^\d+]/g, '');
            telBtn.href = digits ? ('tel:' + digits) : '#';
            telBtn.classList.toggle('hidden', !digits);
        }

        document.getElementById('sd-status-select').value = lead.status;
        document.getElementById('sd-status-reason').value = '';
        const blkBanner = document.getElementById('sd-blocker-banner');
        if (blkBanner) {
            if (lead.blocker_reason) {
                blkBanner.classList.remove('hidden');
                blkBanner.innerHTML = '<strong>Alasan / Kendala Tercatat:</strong> ' + escapeHtml(lead.blocker_reason);
            } else {
                blkBanner.classList.add('hidden');
            }
        }

        const cl = lead.checklist || {};
        document.getElementById('sd-chk-followup').checked = Boolean(cl.followed_up);
        document.getElementById('sd-chk-meeting').checked = Boolean(cl.meeting_done);
        document.getElementById('sd-chk-visit').checked = Boolean(cl.site_visit_done);
        document.getElementById('sd-chk-docs').checked = Boolean(cl.docs_complete);
        document.getElementById('sd-checklist-badge').textContent = countChecklistDone(lead) + ' / 4 Selesai';

        const wsBanner = document.getElementById('sd-workspace-drive-banner');
        if (wsBanner) {
            const gUrl = state.integrations && state.integrations.gdrive_folder_url;
            if (gUrl) {
                wsBanner.innerHTML = '<div class="min-w-0"><strong class="text-blue-950 block">Folder Arsip Dokumentasi Google Drive Kantor Tersambung</strong><span class="text-[11px] text-blue-700">Klik Preview untuk menelusuri folder Google Drive tanpa meninggalkan portal, lalu tempel link video panjang di form kanan.</span></div>'
                    + '<div class="flex items-center gap-2 flex-shrink-0">'
                    + '<button type="button" data-action="ws-preview-drive" class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold">Preview Drive di Sini</button>'
                    + '<a href="' + escapeHtml(safeHttpUrl(gUrl)) + '" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-xl bg-white border border-blue-200 hover:bg-blue-100 text-blue-800 text-[11px] font-bold">Buka Tab Drive</a>'
                    + '</div>';
                wsBanner.classList.remove('hidden');
            } else {
                wsBanner.classList.add('hidden');
            }
        }

        const atts = lead.attachments || [];
        const tls = lead.timeline || [];
        document.getElementById('sd-docs-count-pill').textContent = String(atts.length);
        document.getElementById('sd-timeline-count-pill').textContent = String(tls.length);

        const docsGrid = document.getElementById('sd-docs-grid');
        if (docsGrid) {
            if (atts.length === 0) {
                docsGrid.innerHTML = '<div class="sm:col-span-2 lg:col-span-3 p-6 rounded-2xl border border-dashed border-slate-300 text-center text-xs text-slate-500">Belum ada foto, PDF BAST, video, atau link Google Drive untuk site ini. Unggah dari form di atas agar tim kantor bisa langsung memverifikasi.</div>';
            } else {
                docsGrid.innerHTML = atts.map(function (att) {
                    const isLocal = Boolean(att.filename);
                    const viewHref = isLocal ? docViewUrl(lead.lead_id, att.doc_id, false) : safeHttpUrl(att.external_url);
                    const downloadHref = isLocal ? docViewUrl(lead.lead_id, att.doc_id, true) : safeHttpUrl(att.external_url);
                    let thumbHtml = '';
                    if (isLocal && att.kind === 'image') {
                        thumbHtml = '<button type="button" data-action="doc-preview" data-id="' + escapeHtml(lead.lead_id) + '" data-doc="' + escapeHtml(att.doc_id) + '" class="block w-full h-36 bg-slate-100 overflow-hidden relative group">'
                            + '<img src="' + escapeHtml(viewHref) + '" alt="' + escapeHtml(att.title) + '" class="w-full h-full object-cover group-hover:scale-105 transition-transform" loading="lazy">'
                            + '<span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-md bg-slate-950/75 text-white text-[10px] font-bold">Klik Preview</span>'
                            + '</button>';
                    } else {
                        const iconName = att.kind === 'pdf' ? 'file-text'
                            : (att.kind === 'video' ? 'video' : (String(att.provider || '').indexOf('Folder') !== -1 ? 'folder-open' : 'play-circle'));
                        const bgTone = att.kind === 'pdf' ? 'bg-red-50 text-[#d9141d]'
                            : (att.kind === 'video' ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700');
                        thumbHtml = '<button type="button" data-action="doc-preview" data-id="' + escapeHtml(lead.lead_id) + '" data-doc="' + escapeHtml(att.doc_id) + '" class="w-full h-36 ' + bgTone + ' flex flex-col items-center justify-center gap-1.5 hover:opacity-90 transition-opacity px-3">'
                            + '<i data-lucide="' + iconName + '" class="w-9 h-9"></i>'
                            + '<span class="text-[11px] font-extrabold">' + escapeHtml(att.provider || att.kind.toUpperCase()) + '</span>'
                            + '<span class="px-2 py-0.5 rounded-full bg-white/80 text-[10px] font-bold">Preview Langsung di Sini</span>'
                            + '</button>';
                    }

                    return '<div class="rounded-2xl border border-slate-200 bg-white overflow-hidden flex flex-col">'
                        + thumbHtml
                        + '<div class="p-3 flex-1 flex flex-col justify-between gap-2">'
                        + '<div>'
                        + '<h5 class="text-xs font-extrabold text-slate-950 truncate" title="' + escapeHtml(att.title) + '">' + escapeHtml(att.title) + '</h5>'
                        + (att.caption ? '<p class="text-[11px] text-slate-600 line-clamp-2 mt-0.5">' + escapeHtml(att.caption) + '</p>' : '')
                        + '<span class="block text-[10px] text-slate-400 mt-1">' + escapeHtml(att.uploaded_by || 'Tim') + ' &bull; ' + escapeHtml(att.uploaded_at || '') + (att.size_bytes ? ' &bull; ' + formatBytes(att.size_bytes) : '') + '</span>'
                        + '</div>'
                        + '<div class="flex items-center gap-1.5 pt-1">'
                        + '<button type="button" data-action="doc-preview" data-id="' + escapeHtml(lead.lead_id) + '" data-doc="' + escapeHtml(att.doc_id) + '" class="flex-1 py-1.5 px-2 rounded-lg bg-[#090d16] hover:bg-[#d9141d] text-white text-[10px] font-bold transition-colors">Preview</button>'
                        + '<a href="' + escapeHtml(downloadHref) + '" ' + (isLocal ? '' : 'target="_blank" rel="noopener noreferrer"') + ' class="py-1.5 px-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold">' + (isLocal ? 'Unduh' : 'Tab Baru') + '</a>'
                        + '<button type="button" data-action="doc-delete" data-id="' + escapeHtml(lead.lead_id) + '" data-doc="' + escapeHtml(att.doc_id) + '" class="py-1.5 px-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-[10px] font-bold">Hapus</button>'
                        + '</div>'
                        + '</div>'
                        + '</div>';
                }).join('');
            }
        }

        const tlBox = document.getElementById('sd-timeline-list');
        if (tlBox) {
            if (tls.length === 0) {
                tlBox.innerHTML = '<div class="p-5 rounded-2xl border border-dashed border-slate-300 text-center text-xs text-slate-500">Belum ada catatan riwayat kunjungan atau follow-up. Catat aktivitas pertama di formulir atas.</div>';
            } else {
                const typeLabels = {
                    site_visit: { label: 'Site Visit', cls: 'bg-amber-50 text-amber-800 border-amber-200' },
                    followup: { label: 'Follow-Up', cls: 'bg-sky-50 text-sky-700 border-sky-200' },
                    meeting: { label: 'Meeting', cls: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
                    install_update: { label: 'Instalasi', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
                    blocker: { label: 'Kendala / Blocker', cls: 'bg-red-50 text-[#d9141d] border-red-200' },
                    doc_upload: { label: 'Dokumentasi', cls: 'bg-purple-50 text-purple-700 border-purple-200' },
                    status_change: { label: 'Update Tahap', cls: 'bg-slate-100 text-slate-700 border-slate-200' }
                };
                tlBox.innerHTML = tls.map(function (t) {
                    const info = typeLabels[t.type] || typeLabels.status_change;
                    return '<div class="p-3.5 rounded-2xl bg-white border border-slate-200 space-y-1.5">'
                        + '<div class="flex flex-wrap items-center justify-between gap-2">'
                        + '<div class="flex flex-wrap items-center gap-1.5">'
                        + '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ' + info.cls + '">' + escapeHtml(info.label) + '</span>'
                        + (t.status_to ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-900 text-white">&rarr; ' + escapeHtml(t.status_to) + '</span>' : '')
                        + '</div>'
                        + '<span class="text-[10px] text-slate-400">' + escapeHtml(t.created_at) + ' &bull; ' + escapeHtml(t.actor) + '</span>'
                        + '</div>'
                        + '<p class="text-xs text-slate-800 leading-relaxed whitespace-pre-line">' + escapeHtml(t.reason) + '</p>'
                        + (t.next_step ? '<p class="text-[11px] font-semibold text-[#d9141d]">Langkah Lanjut: ' + escapeHtml(t.next_step) + '</p>' : '')
                        + '</div>';
                }).join('');
            }
        }
        refreshIcons();
    }

    function openMediaPreviewModal(leadId, docId) {
        const lead = state.leads.find(function (x) { return x.lead_id === leadId; });
        if (!lead) { return; }
        const att = (lead.attachments || []).find(function (a) { return a.doc_id === docId; });
        if (!att) { return; }

        const isLocal = Boolean(att.filename);
        const stage = document.getElementById('mp-stage');
        const extBtn = document.getElementById('mp-open-external');
        const extLabel = document.getElementById('mp-open-label');
        const hintEl = document.getElementById('mp-hint');

        document.getElementById('mp-provider').textContent = att.provider || (isLocal ? 'Server Upload' : 'Link');
        document.getElementById('mp-title').textContent = att.title || 'Preview Dokumentasi';
        document.getElementById('mp-meta').textContent = (att.caption ? att.caption + ' • ' : '') + 'Oleh ' + (att.uploaded_by || 'Tim') + ' (' + (att.uploaded_at || '') + ')';

        if (isLocal) {
            const url = docViewUrl(lead.lead_id, att.doc_id, false);
            const dlUrl = docViewUrl(lead.lead_id, att.doc_id, true);
            extBtn.href = dlUrl;
            extBtn.removeAttribute('target');
            extLabel.textContent = 'Unduh File';
            hintEl.textContent = 'File tersimpan aman di server internal (terproteksi login).';

            if (att.kind === 'image') {
                stage.innerHTML = '<img src="' + escapeHtml(url) + '" alt="' + escapeHtml(att.title) + '" class="max-w-full max-h-[74vh] object-contain rounded-xl shadow-lg">';
            } else if (att.kind === 'video') {
                stage.innerHTML = '<video controls playsinline preload="metadata" src="' + escapeHtml(url) + '" class="w-full max-h-[74vh] rounded-xl bg-black shadow-lg"></video>';
            } else if (att.kind === 'pdf') {
                stage.innerHTML = '<iframe src="' + escapeHtml(url) + '" title="' + escapeHtml(att.title) + '" class="w-full h-[74vh] bg-white rounded-xl border-0"></iframe>';
            } else {
                stage.innerHTML = '<p class="text-sm text-slate-300">Gunakan tombol Unduh File di kanan atas.</p>';
            }
        } else {
            const extUrl = safeHttpUrl(att.external_url);
            const embUrl = safeHttpUrl(att.embed_url || att.external_url);
            extBtn.href = extUrl;
            extBtn.setAttribute('target', '_blank');
            extLabel.textContent = 'Buka Tab Baru';

            if (att.preview_mode === 'image' && embUrl !== '#') {
                hintEl.textContent = 'Preview gambar eksternal langsung di halaman.';
                stage.innerHTML = '<img src="' + escapeHtml(embUrl) + '" alt="' + escapeHtml(att.title) + '" class="max-w-full max-h-[74vh] object-contain rounded-xl">';
            } else if (att.preview_mode === 'video' && embUrl !== '#') {
                hintEl.textContent = 'Preview video eksternal langsung di halaman.';
                stage.innerHTML = '<video controls playsinline preload="metadata" src="' + escapeHtml(embUrl) + '" class="w-full max-h-[74vh] rounded-xl bg-black"></video>';
            } else if (embUrl !== '#' && isTrustedEmbedUrl(embUrl)) {
                hintEl.textContent = String(att.provider || '').indexOf('Google') !== -1
                    ? 'Pastikan link Google Drive disetel "Siapa saja yang memiliki link" agar preview tampil tanpa perlu pindah halaman.'
                    : 'Embed aktif dari penyedia tepercaya (' + escapeHtml(att.provider || 'Eksternal') + ').';
                stage.innerHTML = '<iframe src="' + escapeHtml(embUrl) + '" title="' + escapeHtml(att.title) + '" class="w-full h-[74vh] bg-white rounded-xl border-0" sandbox="allow-scripts allow-same-origin allow-presentation allow-popups" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="no-referrer"></iframe>';
            } else if (extUrl !== '#') {
                hintEl.textContent = 'Tautan eksternal non-embed dibuka terpisah di tab baru demi keamanan CSP & sandbox.';
                stage.innerHTML = '<div class="p-6 rounded-2xl bg-slate-900 border border-slate-700 text-center space-y-3 max-w-md">'
                    + '<p class="text-sm font-bold text-white">' + escapeHtml(att.title || 'Tautan Eksternal') + '</p>'
                    + '<p class="text-xs text-slate-300 break-all">' + escapeHtml(extUrl) + '</p>'
                    + '<a href="' + escapeHtml(extUrl) + '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold">Buka Tautan di Tab Baru</a>'
                    + '</div>';
            } else {
                hintEl.textContent = '';
                stage.innerHTML = '<p class="text-sm text-red-300">URL link tidak valid.</p>';
            }
        }

        openModal('modal-media-preview');
    }

    function closeMediaPreviewModal() {
        const stage = document.getElementById('mp-stage');
        if (stage) {
            stage.innerHTML = '';
        }
        closeModal('modal-media-preview');
    }

    function toWorkspaceEmbedUrl(rawUrl, kind) {
        const clean = safeHttpUrl(rawUrl);
        if (clean === '#') {
            return '#';
        }
        if (kind === 'drive') {
            const fMatch = clean.match(/\/folders\/([a-zA-Z0-9_-]{10,})/);
            if (fMatch) {
                return 'https://drive.google.com/embeddedfolderview?id=' + fMatch[1] + '#grid';
            }
        }
        if (kind === 'sheet') {
            const sMatch = clean.match(/\/spreadsheets\/d\/([a-zA-Z0-9_-]{10,})/);
            if (sMatch) {
                return 'https://docs.google.com/spreadsheets/d/' + sMatch[1] + '/preview';
            }
        }
        return clean;
    }

    function openWorkspacePreviewModal(kind) {
        const intInfo = state.integrations || {};
        const rawUrl = kind === 'sheet' ? intInfo.gsheet_url : intInfo.gdrive_folder_url;
        if (!rawUrl) {
            showToast('Link belum diatur di menu Integrasi & Pengaturan.', true);
            return;
        }
        const embUrl = toWorkspaceEmbedUrl(rawUrl, kind);
        const stage = document.getElementById('mp-stage');
        const extBtn = document.getElementById('mp-open-external');
        const extLabel = document.getElementById('mp-open-label');
        document.getElementById('mp-provider').textContent = kind === 'sheet' ? 'Google Sheets CRM' : 'Google Drive Folder';
        document.getElementById('mp-title').textContent = kind === 'sheet' ? 'Tekno AI Marketing — Sheet CRM Kantor' : 'Arsip Dokumentasi Google Drive Kantor';
        document.getElementById('mp-meta').textContent = 'Terhubung langsung dari pengaturan workspace PT Teknotama';
        document.getElementById('mp-hint').textContent = 'Jika akun browser belum login Google atau folder bersifat privat, klik "Buka Tab Baru" di kanan atas.';
        extBtn.href = safeHttpUrl(rawUrl);
        extBtn.setAttribute('target', '_blank');
        extLabel.textContent = 'Buka Tab Baru';
        stage.innerHTML = isTrustedEmbedUrl(embUrl)
            ? '<iframe src="' + escapeHtml(embUrl) + '" title="Workspace Preview" class="w-full h-[74vh] bg-white rounded-xl border-0" sandbox="allow-scripts allow-same-origin allow-presentation allow-popups" allowfullscreen referrerpolicy="no-referrer"></iframe>'
            : '<div class="p-6 text-center text-slate-300 text-xs">URL workspace harus berasal dari domain resmi Google Drive / Google Sheets.</div>';
        openModal('modal-media-preview');
    }

    /* ========================================================================
     * LAPORAN MANAJEMEN (BULANAN / TAHUNAN - EXCEL CSV & CETAK PDF)
     * ======================================================================== */

    function renderReports() {
        const modeEl = document.getElementById('report-period-mode');
        const monthEl = document.getElementById('report-month-input');
        const yearEl = document.getElementById('report-year-input');
        const typeEl = document.getElementById('report-client-type');
        if (!modeEl || !monthEl || !yearEl || !typeEl) {
            return;
        }

        const now = new Date();
        const curYear = String(now.getFullYear());
        const curMonth = now.toISOString().slice(0, 7);
        if (!monthEl.value) {
            monthEl.value = curMonth;
        }

        const yearsSet = new Set([curYear]);
        state.leads.forEach(function (l) {
            const y = String(l.created_at || '').slice(0, 4);
            if (/^\d{4}$/.test(y)) {
                yearsSet.add(y);
            }
        });
        const sortedYears = Array.from(yearsSet).sort().reverse();
        const prevYearSel = yearEl.value || curYear;
        yearEl.innerHTML = sortedYears.map(function (y) {
            return '<option value="' + escapeHtml(y) + '">' + escapeHtml(y) + '</option>';
        }).join('');
        yearEl.value = sortedYears.indexOf(prevYearSel) !== -1 ? prevYearSel : curYear;

        const mode = modeEl.value || 'all';
        monthEl.classList.toggle('hidden', mode !== 'month');
        yearEl.classList.toggle('hidden', mode !== 'year');

        const periodPrefix = mode === 'month' ? monthEl.value : (mode === 'year' ? yearEl.value : '');
        const clientType = typeEl.value || 'all';

        const filtered = state.leads.filter(function (l) {
            if (periodPrefix && String(l.created_at || '').indexOf(periodPrefix) !== 0) {
                return false;
            }
            if (clientType !== 'all' && (l.client_type || 'New Candidate') !== clientType) {
                return false;
            }
            return true;
        });

        const periodLabel = mode === 'month' ? ('Bulan ' + monthEl.value) : (mode === 'year' ? ('Tahun ' + yearEl.value) : 'Semua Periode');
        const subtitleEl = document.getElementById('report-period-subtitle');
        if (subtitleEl) {
            subtitleEl.textContent = 'Periode: ' + periodLabel + (clientType !== 'all' ? ' • Tipe: ' + clientType : '') + ' • Dicetak: ' + new Date().toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
        }

        const exportBtn = document.getElementById('btn-report-export-csv');
        if (exportBtn) {
            exportBtn.href = './api.php?action=export_csv&module=leads'
                + (periodPrefix ? '&period=' + encodeURIComponent(periodPrefix) : '')
                + (clientType !== 'all' ? '&client_type=' + encodeURIComponent(clientType) : '');
        }

        const total = filtered.length;
        const wonItems = filtered.filter(function (l) { return isWonStatus(l.status); });
        const lostItems = filtered.filter(function (l) { return l.status === 'Stuck / Lost' || l.status === 'Lost'; });
        const progressItems = filtered.filter(function (l) { return !isWonStatus(l.status) && l.status !== 'Stuck / Lost' && l.status !== 'Lost'; });
        const wonDocsComplete = wonItems.filter(function (l) { return l.checklist && l.checklist.docs_complete; }).length;
        const wonDocsMissing = wonItems.filter(function (l) { return !(l.checklist && l.checklist.docs_complete); });
        const winRate = total > 0 ? Math.round((wonItems.length / total) * 1000) / 10 : 0;

        document.getElementById('rep-kpi-total').textContent = String(total);
        document.getElementById('rep-kpi-progress').textContent = String(progressItems.length);
        document.getElementById('rep-kpi-won').textContent = String(wonItems.length);
        document.getElementById('rep-kpi-lost').textContent = String(lostItems.length);
        document.getElementById('rep-kpi-docs').textContent = wonDocsComplete + ' / ' + wonItems.length;
        document.getElementById('report-win-rate').textContent = winRate + '%';

        const alertEl = document.getElementById('report-billing-alert');
        if (alertEl) {
            if (wonDocsMissing.length > 0) {
                alertEl.classList.remove('hidden');
                alertEl.innerHTML = '<strong>Perhatian Penagihan (Billing):</strong> Ada <strong>' + wonDocsMissing.length + ' proyek Deal/Instalasi</strong> yang dokumentasi BAST-nya belum ditandai lengkap: '
                    + wonDocsMissing.map(function (w) { return '<strong>' + escapeHtml(w.company_name + (w.site_name ? ' - ' + w.site_name : '')) + '</strong>'; }).join(', ') + '.';
            } else {
                alertEl.classList.add('hidden');
            }
        }

        const blockersBox = document.getElementById('report-blockers-list');
        if (blockersBox) {
            const withBlocker = filtered.filter(function (l) {
                return l.status === 'Stuck / Lost' || Boolean(l.blocker_reason);
            });
            if (withBlocker.length === 0) {
                blockersBox.innerHTML = '<p class="text-slate-500">Tidak ada catatan proyek Stuck / Lost atau kendala pada periode ini.</p>';
            } else {
                blockersBox.innerHTML = withBlocker.map(function (b) {
                    return '<div class="p-3 rounded-xl bg-red-50/70 border border-red-200 flex flex-col sm:flex-row sm:items-start justify-between gap-2">'
                        + '<div>'
                        + '<span class="font-extrabold text-slate-950">' + escapeHtml(b.company_name) + (b.site_name ? ' — ' + escapeHtml(b.site_name) : '') + '</span>'
                        + '<p class="text-slate-700 mt-0.5">' + escapeHtml(b.blocker_reason || 'Belum ada alasan tercatat') + '</p>'
                        + '</div>'
                        + '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-white text-[#d9141d] border border-red-200 flex-shrink-0">' + escapeHtml(b.status) + '</span>'
                        + '</div>';
                }).join('');
            }
        }

        const tbody = document.getElementById('report-sites-tbody');
        if (tbody) {
            if (filtered.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada data proyek pada periode yang dipilih.</td></tr>';
            } else {
                tbody.innerHTML = filtered.map(function (l) {
                    const docsCount = (l.attachments || []).length;
                    const bastOk = Boolean(l.checklist && l.checklist.docs_complete);
                    const lastTl = (l.timeline && l.timeline.length > 0) ? l.timeline[0] : null;
                    const lastReason = l.blocker_reason || (lastTl ? lastTl.reason : (l.notes || '-'));
                    const stInfo = stageMeta(l.status);
                    return '<tr>'
                        + '<td class="py-2.5 px-4 align-top"><span class="block font-bold text-slate-950">' + escapeHtml(l.company_name) + '</span>' + (l.site_name ? '<span class="block text-[11px] text-slate-600">' + escapeHtml(l.site_name) + '</span>' : '') + '<span class="block text-[10px] text-slate-400">' + escapeHtml(l.location) + (l.assigned_to ? ' &bull; PIC Mkt: ' + escapeHtml(l.assigned_to) : '') + '</span></td>'
                        + '<td class="py-2.5 px-4 align-top"><span class="block font-semibold text-slate-800">' + escapeHtml(l.client_type || 'New Candidate') + '</span><span class="block text-[10px] text-slate-500">' + escapeHtml(l.project_scheme || 'Turnkey A-Z') + ' &bull; ' + escapeHtml(l.branch_count || 1) + ' cab</span></td>'
                        + '<td class="py-2.5 px-4 align-top"><span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold border ' + stInfo.pill + '">' + escapeHtml(l.status) + '</span></td>'
                        + '<td class="py-2.5 px-4 align-top"><span class="block font-semibold ' + (bastOk ? 'text-emerald-700' : 'text-slate-700') + '">' + docsCount + ' file &bull; ' + (bastOk ? 'BAST Lengkap' : 'Belum BAST') + '</span></td>'
                        + '<td class="py-2.5 px-4 align-top text-[11px] text-slate-700 max-w-xs">' + escapeHtml(lastReason) + '</td>'
                        + '</tr>';
                }).join('');
            }
        }
    }

    function renderOutboundTable() {
        const tbody = document.getElementById('outbound-table-body');
        if (!tbody) {
            return;
        }
        if (state.outbound.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-slate-500 space-y-2">'
                + '<span class="block">Belum ada antrean email prospek di Outbox.</span>'
                + '<div class="flex flex-wrap items-center justify-center gap-2 pt-1">'
                + '<button type="button" data-jump-view="research" class="px-3 py-1.5 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-[11px] font-bold">Buka Meja Kerja Calon Klien &rarr;</button>'
                + '</div></td></tr>';
            return;
        }
        tbody.innerHTML = state.outbound.map(function (o) {
            const isHi = state.highlightOutboundId && o.prospect_id === state.highlightOutboundId;
            const st = o.approval_status || 'Draft';
            const stClass = st === 'Sent'
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : (st === 'Scheduled'
                    ? 'bg-sky-50 text-sky-700 border-sky-200'
                    : (st === 'Failed'
                        ? 'bg-red-50 text-[#d9141d] border-red-200'
                        : (st === 'Ready Review' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200')));
            const metaSub = st === 'Scheduled' && o.scheduled_at
                ? '<span class="block text-[10px] text-sky-700 mt-0.5">Jadwal: ' + escapeHtml(o.scheduled_at) + '</span>'
                : (st === 'Failed' && o.last_error
                    ? '<span class="block text-[10px] text-red-700 mt-0.5 break-words">' + escapeHtml(o.last_error) + '</span>'
                    : (st === 'Sent' && o.sent_at
                        ? '<span class="block text-[10px] text-emerald-700 mt-0.5">Terkirim: ' + escapeHtml(o.sent_at) + (o.transport_used === 'custom_smtp' ? ' (SMTP Akun)' : '') + '</span>'
                        : ''));
            const pipePill = o.source_lead_id
                ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9px] font-bold">Pipeline</span>'
                : '';
            return '<tr data-out-row="' + escapeHtml(o.prospect_id) + '" class="' + (isHi ? 'bg-amber-50/70 ring-2 ring-inset ring-amber-400' : 'hover:bg-slate-50/70') + '">'
                + '<td class="py-3 px-4 align-top"><span class="block font-extrabold text-slate-950">' + escapeHtml(o.company_name) + pipePill + '</span><span class="block text-[11px] text-slate-500">' + escapeHtml(o.pic_name) + ' (' + escapeHtml(o.pic_role) + ') &bull; ' + escapeHtml(o.email) + '</span></td>'
                + '<td class="py-3 px-4 align-top font-semibold text-slate-700">' + escapeHtml(o.segment) + '</td>'
                + '<td class="py-3 px-4 align-top text-slate-600">' + escapeHtml(o.trigger_signal) + '</td>'
                + '<td class="py-3 px-4 align-top"><span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold border ' + stClass + '">' + escapeHtml(st) + '</span>' + metaSub + '</td>'
                + '<td class="py-3 px-4 align-top text-right whitespace-nowrap space-x-1">'
                + '<button type="button" data-action="out-ai" data-id="' + escapeHtml(o.prospect_id) + '" class="px-2.5 py-1.5 rounded-lg bg-[#090d16] hover:bg-[#d9141d] text-white text-[11px] font-bold transition-colors">' + (o.ai_draft_body ? 'Buka Draf' : 'Draf AI') + '</button>'
                + (o.ai_draft_body ? '<button type="button" data-action="out-review" data-id="' + escapeHtml(o.prospect_id) + '" class="px-2.5 py-1.5 rounded-lg bg-[#d9141d] hover:bg-[#b50e16] text-white text-[11px] font-bold">Review &amp; Kirim</button>' : '')
                + '<button type="button" data-action="out-delete" data-id="' + escapeHtml(o.prospect_id) + '" class="px-2 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-[11px] font-bold">Hapus</button>'
                + '</td>'
                + '</tr>';
        }).join('');
    }

    function renderPricingTable() {
        const tbody = document.getElementById('pricing-table-body');
        const estList = document.getElementById('estimator-inputs-list');
        if (!tbody || !estList) {
            return;
        }

        const canManagePricing = Boolean(state.permissions && state.permissions.can_manage_pricing);
        const editControls = document.getElementById('pricing-edit-controls');
        const readonlyHint = document.getElementById('pricing-readonly-hint');
        if (editControls) {
            editControls.classList.toggle('hidden', !canManagePricing);
        }
        if (readonlyHint) {
            readonlyHint.classList.toggle('hidden', canManagePricing);
        }

        if (state.pricing.length === 0) {
            tbody.innerHTML = canManagePricing
                ? '<tr><td colspan="4" class="py-8 text-center text-slate-500">Daftar harga masih kosong. Klik <strong>Muat Template (Rp 0)</strong> atau <strong>+ Item Harga</strong> untuk mengisi tarif aktual Teknotama.</td></tr>'
                : '<tr><td colspan="4" class="py-8 text-center text-slate-500">Daftar harga belum diisi. Hubungi Ketua Marketing atau CEO untuk mengisi Master Harga.</td></tr>';
            estList.innerHTML = '<p class="text-xs text-slate-400">Daftar item di Master Harga belum tersedia.</p>';
            return;
        }

        tbody.innerHTML = state.pricing.map(function (p) {
            const actionsCell = canManagePricing
                ? '<button type="button" data-action="prc-edit" data-code="' + escapeHtml(p.item_code) + '" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold">Edit</button>'
                    + '<button type="button" data-action="prc-delete" data-code="' + escapeHtml(p.item_code) + '" class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-[11px] font-bold">Hapus</button>'
                : '<span class="text-[10px] text-slate-400 font-semibold">Baca saja</span>';
            return '<tr class="hover:bg-slate-50/70">'
                + '<td class="py-2.5 px-3"><span class="block font-bold text-slate-900">' + escapeHtml(p.item_name) + '</span><span class="block text-[10px] font-mono text-slate-500">' + escapeHtml(p.item_code) + ' &bull; ' + escapeHtml(p.category) + '</span></td>'
                + '<td class="py-2.5 px-3 text-slate-600">' + escapeHtml(p.unit) + '</td>'
                + '<td class="py-2.5 px-3 font-semibold text-slate-800">' + escapeHtml(formatIdr(p.min_price_idr) + ' - ' + formatIdr(p.max_price_idr)) + '</td>'
                + '<td class="py-2.5 px-3 text-right whitespace-nowrap space-x-1">' + actionsCell + '</td>'
                + '</tr>';
        }).join('');

        estList.innerHTML = state.pricing.map(function (p) {
            return '<div class="flex items-center justify-between gap-3 bg-slate-900/90 border border-slate-800 rounded-xl px-3 py-2">'
                + '<div class="min-w-0">'
                + '<span class="block text-xs font-bold text-white truncate">' + escapeHtml(p.item_name) + '</span>'
                + '<span class="block text-[10px] text-slate-400">' + escapeHtml(formatIdr(p.min_price_idr) + ' - ' + formatIdr(p.max_price_idr)) + ' / ' + escapeHtml(p.unit) + '</span>'
                + '</div>'
                + '<input type="number" min="0" value="0" data-est-code="' + escapeHtml(p.item_code) + '" class="w-20 px-2 py-1 rounded-lg bg-[#090d16] border border-slate-700 text-xs text-white text-right">'
                + '</div>';
        }).join('');
    }

    function renderCaseStudies() {
        const listEl = document.getElementById('casestudy-history-list');
        const previewEl = document.getElementById('casestudy-preview-box');
        if (!listEl || !previewEl) {
            return;
        }

        if (state.caseStudies.length === 0) {
            listEl.innerHTML = '';
            previewEl.innerHTML = '<p class="text-slate-500">Belum ada studi kasus tersimpan. Isi formulir 3 menit di sebelah kiri untuk membuat draf studi kasus &amp; proposal AI pertama.</p>';
            return;
        }

        const current = state.caseStudies.find(function (c) {
            return c.case_id === state.selectedCaseId;
        }) || state.caseStudies[0];
        state.selectedCaseId = current.case_id;

        previewEl.innerHTML = '<div class="space-y-4">'
            + '<div class="border-b border-slate-200 pb-3">'
            + '<span class="text-[10px] font-bold uppercase tracking-wider text-[#d9141d]">' + escapeHtml(current.industry) + ' &bull; ' + escapeHtml(current.created_at) + '</span>'
            + '<h3 class="text-base font-extrabold text-slate-950 mt-0.5">' + escapeHtml(current.project_title) + '</h3>'
            + '</div>'
            + '<div>'
            + '<div class="flex items-center justify-between mb-1"><strong class="text-slate-900">1. Draf Artikel Studi Kasus (SEO)</strong><button type="button" data-action="copy-text" data-target="cs-article-raw" class="text-[11px] font-bold text-[#d9141d] hover:underline no-print">Salin Artikel</button></div>'
            + '<div class="ai-markdown ai-markdown-light bg-slate-50 border border-slate-200 rounded-xl p-4 text-slate-700 leading-relaxed">' + renderSafeMarkdown(current.seo_article_draft) + '</div>'
            + '<textarea id="cs-article-raw" class="hidden" readonly>' + escapeHtml(current.seo_article_draft) + '</textarea>'
            + '</div>'
            + '<div>'
            + '<div class="flex items-center justify-between mb-1"><strong class="text-slate-900">2. Outline Proposal / Portofolio</strong><button type="button" data-action="copy-text" data-target="cs-proposal-raw" class="text-[11px] font-bold text-[#d9141d] hover:underline no-print">Salin Proposal</button></div>'
            + '<div class="ai-markdown ai-markdown-light bg-slate-50 border border-slate-200 rounded-xl p-4 text-slate-700 leading-relaxed">' + renderSafeMarkdown(current.proposal_outline) + '</div>'
            + '<textarea id="cs-proposal-raw" class="hidden" readonly>' + escapeHtml(current.proposal_outline) + '</textarea>'
            + '</div>'
            + '</div>';

        listEl.innerHTML = state.caseStudies.map(function (c) {
            const active = c.case_id === current.case_id;
            return '<div class="tkt-card rounded-xl p-3 flex items-center justify-between gap-2 ' + (active ? 'border-[#d9141d]' : '') + '">'
                + '<button type="button" data-action="cs-select" data-id="' + escapeHtml(c.case_id) + '" class="text-left min-w-0 flex-1">'
                + '<span class="block text-xs font-bold text-slate-900 truncate">' + escapeHtml(c.project_title) + '</span>'
                + '<span class="block text-[10px] text-slate-500">' + escapeHtml(c.industry) + ' &bull; ' + escapeHtml(c.created_at) + '</span>'
                + '</button>'
                + '<button type="button" data-action="cs-delete" data-id="' + escapeHtml(c.case_id) + '" class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-[11px] font-bold">Hapus</button>'
                + '</div>';
        }).join('');
    }

    function renderSettings() {
        const b = state.business || {};
        document.getElementById('biz-company').value = b.company_name || '';
        document.getElementById('biz-short').value = b.brand_short || '';
        document.getElementById('biz-email').value = b.official_email || '';
        document.getElementById('biz-wa').value = b.official_whatsapp || '';
        document.getElementById('biz-services').value = b.services_summary || '';
        document.getElementById('biz-value').value = b.value_proposition || '';

        const headerComp = document.getElementById('header-company-name');
        const sbBrand = document.getElementById('sidebar-brand-sub');
        if (headerComp) {
            headerComp.textContent = b.company_name || 'PT Teknotama Prakarsa Mulia';
        }
        if (sbBrand) {
            sbBrand.textContent = b.brand_short || 'Teknotama';
        }

        const intInfo = state.integrations || {};
        document.getElementById('int-tg-chat').value = intInfo.telegram_chat_id || '';
        document.getElementById('int-gas-url').value = intInfo.gas_webhook_url || '';
        const gdEl = document.getElementById('int-gdrive-folder');
        if (gdEl) { gdEl.value = intInfo.gdrive_folder_url || ''; }
        const gsEl = document.getElementById('int-gsheet-url');
        if (gsEl) { gsEl.value = intInfo.gsheet_url || ''; }
        document.getElementById('int-daily-limit').value = intInfo.outbound_daily_limit || 25;
        document.getElementById('int-tg-token').value = '';
        document.getElementById('int-gas-secret').value = '';

        const tgTokEl = document.getElementById('int-tg-token');
        if (tgTokEl) {
            tgTokEl.placeholder = intInfo.telegram_configured ? 'Sudah tersimpan (kosongkan jika tetap)' : 'Contoh: 123456:ABC...';
        }
        const tavEl = document.getElementById('int-tavily-key');
        if (tavEl) {
            tavEl.value = '';
            tavEl.placeholder = intInfo.search_tavily_ready ? 'Sudah tersimpan (kosongkan jika tetap)' : 'tvly-... (1.000 gratis/bln tanpa CC)';
        }
        const serpEl = document.getElementById('int-serper-key');
        if (serpEl) {
            serpEl.value = '';
            serpEl.placeholder = intInfo.search_serper_ready ? 'Sudah tersimpan (kosongkan jika tetap)' : 'Opsional (cadangan)';
        }
        const cronEl = document.getElementById('int-cron-secret');
        if (cronEl) {
            cronEl.value = '';
            cronEl.placeholder = intInfo.cron_configured ? 'Sudah tersimpan (kosongkan jika tetap)' : 'Opsional (Portal sudah punya Auto-Scheduler Bawaan)';
        }
        renderAutoSchedulerStatus();

        const uProf = state.user || {};
        const secEmailEl = document.getElementById('sec-email');
        if (secEmailEl && document.activeElement !== secEmailEl) {
            secEmailEl.value = uProf.email || '';
        }
        const secWaEl = document.getElementById('sec-phone-wa');
        if (secWaEl && document.activeElement !== secWaEl) {
            secWaEl.value = uProf.phone_wa || '';
        }
        const secJobEl = document.getElementById('sec-job-title');
        if (secJobEl && document.activeElement !== secJobEl) {
            secJobEl.value = uProf.job_title || '';
        }
        const secSigEl = document.getElementById('sec-signature');
        if (secSigEl && document.activeElement !== secSigEl) {
            secSigEl.value = uProf.email_signature || '';
        }
        const smtpModeEl = document.getElementById('sec-smtp-mode');
        if (smtpModeEl && document.activeElement !== smtpModeEl) {
            smtpModeEl.value = uProf.smtp_mode === 'custom' ? 'custom' : 'system';
        }
        const smtpHostEl = document.getElementById('sec-smtp-host');
        if (smtpHostEl && document.activeElement !== smtpHostEl) {
            smtpHostEl.value = uProf.smtp_host || '';
        }
        const smtpPortEl = document.getElementById('sec-smtp-port');
        if (smtpPortEl && document.activeElement !== smtpPortEl) {
            const pVal = Number(uProf.smtp_port || 587);
            smtpPortEl.value = (pVal === 465) ? '465' : '587';
        }
        const smtpEncEl = document.getElementById('sec-smtp-enc');
        if (smtpEncEl && document.activeElement !== smtpEncEl) {
            smtpEncEl.value = (uProf.smtp_encryption === 'ssl') ? 'ssl' : 'tls';
        }
        const smtpUserEl = document.getElementById('sec-smtp-user');
        if (smtpUserEl && document.activeElement !== smtpUserEl) {
            smtpUserEl.value = uProf.smtp_user || '';
        }
        const smtpPassEl = document.getElementById('sec-smtp-pass');
        if (smtpPassEl && document.activeElement !== smtpPassEl) {
            smtpPassEl.value = '';
            smtpPassEl.placeholder = uProf.smtp_pass_set ? 'Tersimpan terenkripsi (kosongkan jika tetap)' : 'Masukkan password / App Password';
        }
        const smtpBox = document.getElementById('sec-smtp-custom-box');
        if (smtpBox && smtpModeEl) {
            smtpBox.classList.toggle('hidden', smtpModeEl.value !== 'custom');
        }
        ['sec-cur-pass', 'sec-new-pass', 'sec-conf-pass'].forEach(function (fid) {
            const el = document.getElementById(fid);
            if (el && document.activeElement !== el) {
                el.value = '';
            }
        });

        const curRole = state.user ? String(state.user.role || 'staff').toLowerCase() : 'staff';
        const perms = state.permissions || {};
        const canManageSystem = Boolean(perms.can_manage_system || curRole === 'admin');
        const isPriv = Boolean(perms.can_manage_users || curRole === 'admin' || curRole === 'ceo');

        const adminCol = document.getElementById('settings-admin-col');
        const mainCol = document.getElementById('settings-main-col');
        const logsCard = document.getElementById('system-logs-card');
        if (adminCol) {
            adminCol.classList.toggle('hidden', !canManageSystem);
        }
        if (mainCol) {
            mainCol.classList.toggle('lg:col-span-6', canManageSystem);
            mainCol.classList.toggle('lg:col-span-8', !canManageSystem);
            mainCol.classList.toggle('lg:col-start-3', !canManageSystem);
        }
        if (logsCard) {
            logsCard.classList.toggle('hidden', !canManageSystem);
        }

        const usersCard = document.getElementById('users-management-card');
        if (usersCard) {
            usersCard.classList.toggle('hidden', !isPriv);
        }

        const newRoleSel = document.getElementById('new-user-role');
        if (newRoleSel) {
            const adminOpt = newRoleSel.querySelector('option[data-admin-only="1"]');
            if (adminOpt) {
                adminOpt.hidden = !canManageSystem;
                adminOpt.disabled = !canManageSystem;
                if (!canManageSystem && newRoleSel.value === 'admin') {
                    newRoleSel.value = 'staff';
                }
            }
        }

        const usersList = document.getElementById('users-list-box');
        if (usersList && isPriv) {
            const curUid = state.user ? state.user.user_id : '';
            usersList.innerHTML = (state.users || []).map(function (u) {
                const uRole = String(u.role || 'staff').toLowerCase();
                const rMeta = ROLE_LABEL_MAP[uRole] || ROLE_LABEL_MAP.staff;
                const isSelf = u.user_id === curUid;
                const lockedByAdmin = uRole === 'admin' && !canManageSystem;
                const roleOptionsHtml = '<option value="staff"' + (uRole === 'staff' ? ' selected' : '') + '>Marketing</option>'
                    + '<option value="manager"' + (uRole === 'manager' ? ' selected' : '') + '>Ketua Marketing</option>'
                    + '<option value="viewer"' + (uRole === 'viewer' ? ' selected' : '') + '>Pengamat / Analis</option>'
                    + '<option value="ceo"' + (uRole === 'ceo' ? ' selected' : '') + '>CEO / Direksi</option>'
                    + ((canManageSystem || uRole === 'admin') ? '<option value="admin"' + (uRole === 'admin' ? ' selected' : '') + '>Admin IT</option>' : '');

                const scopeLabelsArr = Array.isArray(u.scope_labels) ? u.scope_labels : [];
                const scopesBadgesHtml = scopeLabelsArr.map(function (sl) {
                    return '<span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-800 border border-sky-200 text-[9px] font-bold">' + escapeHtml(sl) + '</span>';
                }).join(' ');
                const scopesCsv = Array.isArray(u.scopes) ? u.scopes.join(',') : '';

                return '<div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">'
                    + '<div class="min-w-0">'
                    + '<div class="flex flex-wrap items-center gap-1.5">'
                    + '<span class="font-extrabold text-slate-950 truncate">' + escapeHtml(u.full_name) + '</span>'
                    + '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold ' + rMeta.cls + '">' + escapeHtml(rMeta.text) + '</span>'
                    + scopesBadgesHtml
                    + (isSelf ? '<span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[9px] font-bold">Anda</span>' : '')
                    + '</div>'
                    + '<span class="block text-[11px] text-slate-500 break-words">@' + escapeHtml(u.username)
                    + (u.email ? ' &bull; ' + escapeHtml(u.email) : ' &bull; <span class="text-amber-700 font-semibold">Email belum diatur</span>')
                    + (!lockedByAdmin ? ' <button type="button" data-action="user-edit-email" data-id="' + escapeHtml(u.user_id) + '" data-name="' + escapeHtml(u.full_name) + ' (@' + escapeHtml(u.username) + ')" data-email="' + escapeHtml(u.email || '') + '" class="ml-1 text-[#d9141d] font-bold hover:underline">' + (u.email ? 'Ubah Email' : '+ Email') + '</button>' : '')
                    + (!lockedByAdmin ? ' <button type="button" data-action="user-edit-scopes" data-id="' + escapeHtml(u.user_id) + '" data-name="' + escapeHtml(u.full_name) + ' (@' + escapeHtml(u.username) + ')" data-scopes="' + escapeHtml(scopesCsv) + '" class="ml-1 text-sky-700 font-bold hover:underline">Label Akses</button>' : '')
                    + (u.last_login_at ? ' &bull; Login terakhir: ' + escapeHtml(u.last_login_at) : '') + '</span>'
                    + '</div>'
                    + '<div class="flex flex-wrap items-center gap-1.5 flex-shrink-0">'
                    + (lockedByAdmin
                        ? '<span class="px-2.5 py-1 rounded-lg bg-slate-200/80 text-slate-600 text-[10px] font-bold">Dikelola Admin IT</span>'
                        : '<select data-action="user-role" data-id="' + escapeHtml(u.user_id) + '" ' + (isSelf ? 'disabled title="Tidak bisa mengubah peran akun sendiri di sini"' : '') + ' class="px-2 py-1 rounded-lg bg-white border border-slate-200 text-[10px] font-bold text-slate-700 disabled:opacity-50">' + roleOptionsHtml + '</select>'
                            + (!isSelf ? '<button type="button" data-action="user-reset-pass" data-id="' + escapeHtml(u.user_id) + '" data-name="' + escapeHtml(u.full_name) + ' (@' + escapeHtml(u.username) + ')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 text-[10px] font-bold">Reset Pass</button>' : '')
                            + '<button type="button" data-action="user-toggle" data-id="' + escapeHtml(u.user_id) + '" ' + (isSelf ? 'disabled' : '') + ' class="px-2.5 py-1 rounded-lg text-[10px] font-bold disabled:opacity-50 ' + (u.active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-200 text-slate-600') + '">' + (u.active ? 'Aktif' : 'Nonaktif') + '</button>'
                            + (!isSelf ? '<button type="button" data-action="user-delete" data-id="' + escapeHtml(u.user_id) + '" data-name="' + escapeHtml(u.full_name) + '" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-[10px] font-bold">Hapus</button>' : '')
                    )
                    + '</div>'
                    + '</div>';
            }).join('');
        }

        const logsBox = document.getElementById('system-logs-list');
        if (logsBox) {
            if (!state.logs || state.logs.length === 0) {
                logsBox.innerHTML = '<p class="text-slate-500">Belum ada catatan aktivitas.</p>';
            } else {
                logsBox.innerHTML = state.logs.map(function (lg) {
                    const lvlClass = (lg.level === 'ERROR' || lg.level === 'SECURITY')
                        ? 'text-red-700 bg-red-50 border-red-200'
                        : (lg.level === 'WARN' ? 'text-amber-700 bg-amber-50 border-amber-200' : 'text-slate-600 bg-slate-50 border-slate-200');
                    const ipPart = lg.ip ? ' &bull; IP: ' + escapeHtml(lg.ip) : '';
                    return '<div class="p-2 rounded-lg border ' + lvlClass + '">'
                        + '<span class="font-mono font-bold">[' + escapeHtml(lg.level) + ']</span> '
                        + '<span class="font-semibold">' + escapeHtml(lg.module) + '</span>: '
                        + escapeHtml(lg.message)
                        + ' <span class="text-[10px] opacity-75">(' + escapeHtml(lg.created_at) + ' oleh ' + escapeHtml(lg.actor) + ipPart + ')</span>'
                        + '</div>';
                }).join('');
            }
        }
    }

    function buildContactSearchLinks(companyName, websiteUrl) {
        const cleanComp = String(companyName || '').replace(/"/g, '').trim();
        let host = '';
        if (websiteUrl) {
            try {
                const u = new URL(websiteUrl.indexOf('://') === -1 ? ('https://' + websiteUrl) : websiteUrl);
                host = String(u.hostname || '').toLowerCase().replace(/^www\./, '');
            } catch (_ignore) {}
        }
        const emailQuery = host
            ? ('"@' + host + '" email OR procurement OR kontak')
            : ('"' + cleanComp + '" email kontak OR procurement');
        const linkedinQuery = 'site:linkedin.com/in "' + (cleanComp || host) + '" ("IT" OR "Infrastructure" OR "General Affairs" OR "Procurement")';
        return {
            host: host,
            emailLabel: host ? ('Cari Email ("@' + host + '")') : 'Cari Email di Google',
            emailUrl: 'https://www.google.com/search?q=' + encodeURIComponent(emailQuery),
            linkedinLabel: 'Cari PIC IT/GA (LinkedIn)',
            linkedinUrl: 'https://www.google.com/search?q=' + encodeURIComponent(linkedinQuery)
        };
    }

    function renderIgnoredCompanies() {
        const list = state.ignoredCompanies || [];
        const cntEl = document.getElementById('res-ignored-count');
        const footCntEl = document.getElementById('res-ignored-footer-count');
        if (cntEl) { cntEl.textContent = String(list.length); }
        if (footCntEl) { footCntEl.textContent = String(list.length); }

        const box = document.getElementById('ignored-companies-list');
        if (!box) { return; }
        if (list.length === 0) {
            box.innerHTML = '<div class="p-6 rounded-2xl border border-dashed border-slate-300 text-center text-slate-500">Belum ada perusahaan yang diabaikan. Jika Anda menghapus kandidat dari Meja Kerja, namanya otomatis dicatat di sini agar tidak masuk ulang saat scan berita.</div>';
            return;
        }
        box.innerHTML = list.map(function (it) {
            return '<div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 min-w-0">'
                + '<div class="min-w-0">'
                + '<span class="block font-extrabold text-slate-950 break-words">' + escapeHtml(it.company_name || it.root_host) + '</span>'
                + (it.root_host ? '<span class="block text-[11px] font-mono text-slate-500 break-all">' + escapeHtml(it.root_host) + '</span>' : '')
                + '<span class="block text-[10px] text-slate-400">Diabaikan ' + escapeHtml(it.created_at || '') + ' oleh ' + escapeHtml(it.actor || 'Tim') + '</span>'
                + '</div>'
                + '<button type="button" data-action="ign-restore" data-id="' + escapeHtml(it.ignore_id) + '" class="px-3 py-1.5 rounded-xl bg-white hover:bg-emerald-50 border border-slate-300 hover:border-emerald-300 text-slate-800 hover:text-emerald-800 text-[11px] font-bold flex-shrink-0 transition-colors">Buka Blokir</button>'
                + '</div>';
        }).join('');
    }

    function collisionBadgeHtml(col) {
        if (!col || !col.status || col.status === 'trend') {
            return '';
        }
        const map = {
            'new': 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'in_pipeline': 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'in_outbound': 'bg-purple-50 text-purple-700 border-purple-200',
            'in_research': 'bg-sky-50 text-sky-700 border-sky-200',
            'ignored': 'bg-slate-200 text-slate-700 border-slate-300'
        };
        const cls = map[col.status] || map.new;
        return '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ' + cls + '">' + escapeHtml(col.label || col.status) + '</span>';
    }

    function renderProspector() {
        const defaultCatalog = {
            sectors: [
                { id: 'manufacturing', label: 'Pabrik & Manufaktur', industry: 'Manufaktur & Pabrik' },
                { id: 'logistics', label: 'Gudang, Logistik & 3PL', industry: 'Logistik & Gudang' },
                { id: 'healthcare', label: 'Rumah Sakit & Klinik', industry: 'Rumah Sakit & Kesehatan' },
                { id: 'office_fitout', label: 'Kantor Korporat & Gedung', industry: 'Korporat & Perkantoran' },
                { id: 'hospitality_edu', label: 'Hotel, Kampus & Sekolah', industry: 'Hospitality & Pendidikan' },
                { id: 'interior_partner', label: 'Mitra Kontraktor Interior / MEP', industry: 'Kontraktor Fit-Out & MEP' }
            ],
            regions: ['Cikarang', 'Karawang', 'Bekasi', 'Tangerang / BSD', 'Jakarta Timur / Pulogadung', 'Jakarta Selatan / CBD', 'Surabaya / Sidoarjo', 'Indonesia (Nasional)'],
            intents: [
                { id: 'active_companies', label: 'Perusahaan & Fasilitas Aktif' },
                { id: 'hiring_it', label: 'Sedang Rekrut Tim IT / Infrastruktur' },
                { id: 'expansion_vendor', label: 'Ekspansi, Cabang Baru & e-Procurement' }
            ]
        };
        const cat = state.prospectorCatalog || defaultCatalog;

        const chipsBox = document.getElementById('prospector-sector-chips');
        if (chipsBox) {
            chipsBox.innerHTML = (cat.sectors || []).map(function (s) {
                const active = state.prospectorSelectedSector === s.id;
                return '<button type="button" data-action="prosp-sector" data-sector="' + escapeHtml(s.id) + '" class="px-3 py-1.5 rounded-xl border text-xs font-bold transition-colors '
                    + (active ? 'bg-[#090d16] text-white border-[#090d16]' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200')
                    + '">' + escapeHtml(s.label) + '</button>';
            }).join('');
        }

        const regSel = document.getElementById('prospector-region');
        if (regSel && regSel.options.length === 0) {
            regSel.innerHTML = (cat.regions || []).map(function (r) {
                return '<option value="' + escapeHtml(r) + '">' + escapeHtml(r) + '</option>';
            }).join('');
        }
        const intSel = document.getElementById('prospector-intent');
        if (intSel && intSel.options.length === 0) {
            intSel.innerHTML = (cat.intents || []).map(function (it) {
                return '<option value="' + escapeHtml(it.id) + '">' + escapeHtml(it.label) + '</option>';
            }).join('');
        }

        const meter = document.getElementById('prospector-quota-meter');
        if (meter) {
            const q = state.searchQuota || { total_used: 0, monthly_limit: 1000 };
            const apiReady = Boolean((state.integrations && (state.integrations.search_tavily_ready || state.integrations.search_serper_ready)));
            meter.innerHTML = apiReady
                ? 'Kuota Pencarian Gratis: <strong>' + escapeHtml(q.total_used || 0) + ' / ' + escapeHtml(q.monthly_limit || 1000) + '</strong> bln ini &bull; Cache 24 jam aktif'
                : '<span class="text-amber-700">API Key Tavily/Serper belum aktif</span> &bull; Mode Google Terkurasi siap dipakai (0 biaya)';
        }

        const listBox = document.getElementById('prospector-results-list');
        const titleEl = document.getElementById('prospector-results-title');
        const subEl = document.getElementById('prospector-results-subtitle');
        const actBox = document.getElementById('prospector-results-actions');
        if (!listBox) { return; }

        const res = state.prospectorResults;
        if (!res) {
            if (actBox) { actBox.classList.add('hidden'); }
            return;
        }

        const items = Array.isArray(res.items) ? res.items : [];
        const newItems = items.filter(function (it) { return !it.collision || it.collision.status === 'new'; });
        if (titleEl) {
            titleEl.textContent = items.length > 0
                ? ('Hasil Preview Kandidat (' + items.length + ' perusahaan)')
                : 'Hasil Preview Kandidat';
        }
        if (subEl) {
            if (!res.api_ready) {
                subEl.textContent = 'API Key pencarian belum dipasang — gunakan tombol pencarian Google terkurasi di bawah.';
            } else if (res.from_cache) {
                subEl.textContent = 'Dimuat dari Cache 24 jam (0 kredit pencarian terpakai) • Preview 0 token AI.';
            } else {
                subEl.textContent = 'Hasil segar dari ' + String(res.provider || 'search').toUpperCase() + ' • Pilih target yang relevan untuk dicek kontaknya.';
            }
        }
        if (actBox) {
            actBox.classList.toggle('hidden', newItems.length === 0);
        }

        if (!res.api_ready) {
            listBox.innerHTML = '<div class="p-4 rounded-xl bg-amber-50 border border-amber-200 space-y-2.5 text-amber-950">'
                + '<strong class="block text-xs text-amber-900">Mode Pencarian Otomatis Memerlukan Kunci Gratis Tavily / Serper</strong>'
                + '<p class="text-[11px] leading-relaxed">' + escapeHtml(res.note || 'Admin IT dapat menempelkan Tavily API Key gratis (1.000 pencarian/bulan tanpa kartu kredit) di menu Pengaturan → Integrasi.') + '</p>'
                + '<div class="flex flex-wrap items-center gap-2 pt-1">'
                + '<a id="prospector-google-fallback" href="' + escapeHtml(safeHttpUrl(res.google_fallback_url)) + '" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-[#090d16] hover:bg-[#d9141d] text-white text-[11px] font-bold inline-flex items-center gap-1.5 transition-colors">Buka Pencarian Google Terkurasi &rarr;</a>'
                + '<button type="button" data-action="prosp-goto-manual" class="px-3 py-2 rounded-xl bg-white hover:bg-slate-100 border border-amber-300 text-amber-900 text-[11px] font-bold">Tempel Hasil ke Input Manual</button>'
                + '</div></div>';
            return;
        }

        if (items.length === 0) {
            listBox.innerHTML = '<div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-slate-600">'
                + '<p>' + escapeHtml(res.note || 'Belum ditemukan domain perusahaan baru untuk kombinasi filter ini.') + '</p>'
                + '<a id="prospector-google-fallback" href="' + escapeHtml(safeHttpUrl(res.google_fallback_url)) + '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-bold text-[#d9141d] hover:underline">Buka Pencarian Google Terkurasi &rarr;</a>'
                + '</div>';
            return;
        }

        listBox.innerHTML = items.map(function (it, idx) {
            const col = it.collision || { status: 'new', label: 'Baru', detail: '' };
            const isInDesk = col.status === 'in_research' && col.detail;
            const actionBtn = isInDesk
                ? '<button type="button" data-action="prosp-open-existing" data-id="' + escapeHtml(col.detail) + '" class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 border border-sky-200 text-sky-800 text-[11px] font-bold flex-shrink-0">Buka di Meja Kerja</button>'
                : '<button type="button" data-action="prosp-import-one" data-idx="' + idx + '" class="px-3 py-1.5 rounded-xl ' + (col.status === 'new' ? 'bg-[#090d16] hover:bg-[#d9141d] text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200') + ' text-[11px] font-bold flex-shrink-0 transition-colors">' + (col.status === 'new' ? '+ Ambil &amp; Cek Kontak' : 'Tetap Ambil') + '</button>';
            return '<div class="p-3.5 rounded-xl bg-white border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">'
                + '<div class="min-w-0 flex-1 space-y-1">'
                + '<div class="flex flex-wrap items-center gap-1.5">'
                + '<span class="font-extrabold text-slate-950 break-words">' + escapeHtml(it.company_name) + '</span>'
                + collisionBadgeHtml(col)
                + '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Skor Awal ' + escapeHtml(it.initial_score || 65) + '</span>'
                + '</div>'
                + '<a href="' + escapeHtml(safeHttpUrl(it.website_url)) + '" target="_blank" rel="noopener noreferrer" class="block text-[11px] font-mono text-[#d9141d] hover:underline break-all">' + escapeHtml(it.website_url) + '</a>'
                + (it.snippet ? '<p class="text-[11px] text-slate-600 line-clamp-2 break-words">' + escapeHtml(it.snippet) + '</p>' : '')
                + '</div>'
                + actionBtn
                + '</div>';
        }).join('');
    }

    function renderResearch() {
        const detailBox = document.getElementById('research-detail-body');
        const listBox = document.getElementById('research-accounts-list');
        const feedsBox = document.getElementById('rss-feeds-list');
        const signalsBox = document.getElementById('market-signals-list');
        if (!detailBox || !listBox || !feedsBox || !signalsBox) {
            return;
        }

        setResearchMode(state.researchMode, state.discoverSubTab);
        renderProspector();

        const deskCountEl = document.getElementById('res-tab-desk-count');
        const mobQueueCnt = document.getElementById('res-mobile-queue-count');
        const mobBackBar = document.getElementById('res-mobile-back-bar');
        const totalAccs = state.researchAccounts.length;
        if (deskCountEl) { deskCountEl.textContent = String(totalAccs); }
        if (mobQueueCnt) { mobQueueCnt.textContent = String(totalAccs); }
        if (mobBackBar) { mobBackBar.classList.toggle('hidden', totalAccs === 0); }

        const rssMeta = state.rssMeta || {
            total_feeds_count: state.rssFeeds.length,
            active_feeds_count: state.rssFeeds.filter(function (f) { return f.active; }).length,
            last_scan_at: '',
            is_stale: true,
            new_today_count: 0,
            company_signals_count: state.marketSignals.filter(function (s) { return Boolean(s.detected_company); }).length,
            trend_signals_count: state.marketSignals.filter(function (s) { return !s.detected_company; }).length
        };
        const sigTabBadge = document.getElementById('res-tab-signals-badge');
        if (sigTabBadge) {
            const nNew = Number(rssMeta.new_today_count || 0);
            sigTabBadge.textContent = '+' + nNew + ' sinyal baru';
            sigTabBadge.classList.toggle('hidden', nNew <= 0);
        }
        const discSigPill = document.getElementById('disc-signals-count-pill');
        if (discSigPill) { discSigPill.textContent = String(state.marketSignals.length); }
        const feedsCntBadge = document.getElementById('rss-feeds-count-badge');
        if (feedsCntBadge) { feedsCntBadge.textContent = String(state.rssFeeds.length); }
        const freshHint = document.getElementById('res-queue-freshness-hint');
        if (freshHint) {
            freshHint.textContent = rssMeta.last_scan_at ? ('Berita: ' + rssMeta.last_scan_at.slice(5, 16)) : 'Berita belum discan';
        }

        const lowCta = document.getElementById('res-low-stock-cta');
        const lowMsg = document.getElementById('res-low-stock-msg');
        if (lowCta) {
            lowCta.classList.toggle('hidden', totalAccs > 2);
            if (lowMsg) {
                lowMsg.textContent = totalAccs === 0
                    ? 'Meja Kerja masih kosong. Mulai temukan perusahaan target baru per sektor atau dari 10 sumber berita B2B.'
                    : ('Stok calon klien menipis (' + totalAccs + ' tersisa). Tambah target baru per sektor atau dari 10 sumber berita B2B.');
            }
        }

        const q = (document.getElementById('research-search').value || '').toLowerCase().trim();
        const filtered = state.researchAccounts.filter(function (r) {
            if (!q) { return true; }
            return (r.company_name + ' ' + r.industry + ' ' + r.website_url).toLowerCase().indexOf(q) !== -1;
        });

        const selected = state.researchAccounts.find(function (r) {
            return r.research_id === state.selectedResearchId;
        }) || state.researchAccounts[0] || null;
        if (selected) {
            state.selectedResearchId = selected.research_id;
        }

        if (!selected) {
            detailBox.innerHTML = '<div class="p-6 rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 text-center space-y-3">'
                + '<p class="text-slate-600 font-semibold">Belum ada calon klien di Meja Kerja.</p>'
                + '<p class="text-[11px] text-slate-500">Gunakan <strong>Cari per Sektor &amp; Wilayah</strong>, <strong>Sinyal Berita (10 Sumber)</strong>, atau <strong>Input Manual</strong> untuk mengisi daftar prospek Anda.</p>'
                + '<button type="button" data-action="res-goto-discover" class="px-4 py-2 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold shadow-sm">+ Temukan Prospek Baru &rarr;</button>'
                + '</div>';
        } else {
            const fitLabels = {
                'High Fit': 'Sangat Cocok',
                'Medium Fit': 'Cukup Cocok',
                'Low Fit': 'Kurang Cocok'
            };
            const resStatusMeta = {
                'Auto Discovered': { text: 'Dari Berita (Belum Cek Web)', cls: 'bg-amber-50 text-amber-800 border-amber-200' },
                'Queued': { text: 'Antrean Riset', cls: 'bg-slate-100 text-slate-700 border-slate-200' },
                'Analyzed': { text: 'Sudah Dicek', cls: 'bg-sky-50 text-sky-700 border-sky-200' },
                'Promoted Outbound': { text: 'Masuk Outbox', cls: 'bg-purple-50 text-purple-700 border-purple-200' },
                'Promoted CRM': { text: 'Sudah di Pipeline', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' }
            };
            const fitText = fitLabels[selected.icp_tier] || (selected.icp_score >= 75 ? 'Sangat Cocok' : (selected.icp_score >= 55 ? 'Cukup Cocok' : 'Kurang Cocok'));
            const stBadge = resStatusMeta[selected.status] || resStatusMeta.Analyzed;
            const tierBadge = selected.icp_score >= 75
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : (selected.icp_score >= 55 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-slate-100 text-slate-600 border-slate-200');
            const primaryEmails = Array.isArray(selected.emails_primary) && selected.emails_primary.length
                ? selected.emails_primary
                : (selected.website_url ? [] : (selected.emails_found || []));
            const affiliatedEmails = Array.isArray(selected.emails_affiliated) ? selected.emails_affiliated : [];
            const phonesList = Array.isArray(selected.phones_found) ? selected.phones_found : [];
            const allSelectableEmails = primaryEmails.concat(affiliatedEmails.map(function (af) { return af.email; }));
            const curSelContact = state.selectedResearchContact[selected.research_id] || {};
            const activeEmail = (curSelContact.email && allSelectableEmails.indexOf(curSelContact.email) !== -1)
                ? curSelContact.email
                : (primaryEmails[0] || (affiliatedEmails[0] ? affiliatedEmails[0].email : ''));
            const activePhone = (curSelContact.phone && phonesList.indexOf(curSelContact.phone) !== -1)
                ? curSelContact.phone
                : (phonesList[0] || '');
            state.selectedResearchContact[selected.research_id] = { email: activeEmail, phone: activePhone };
            const activeEmailIsAffiliated = activeEmail !== '' && primaryEmails.indexOf(activeEmail) === -1 && affiliatedEmails.some(function (af) { return af.email === activeEmail; });

            const emailsHtml = primaryEmails.length
                ? primaryEmails.map(function (em) {
                    const isPicked = em === activeEmail;
                    return '<button type="button" data-action="res-pick-email" data-id="' + escapeHtml(selected.research_id) + '" data-email="' + escapeHtml(em) + '" class="px-2 py-0.5 rounded border font-mono text-[10px] break-all transition-colors ' + (isPicked ? 'bg-sky-700 text-white border-sky-700 font-bold' : 'bg-blue-50 text-blue-700 border-blue-200 hover:bg-blue-100') + '">' + (isPicked ? '&#10003; ' : '') + escapeHtml(em) + '</button>';
                }).join(' ')
                : '<span class="text-slate-400">' + (selected.website_url ? 'Tidak ada email dengan domain utama situs ini' : 'Belum ditemukan (isi website resmi perusahaan di atas)') + '</span>';
            const contactHelpers = buildContactSearchLinks(selected.company_name, selected.website_url);
            const emailHelperCls = primaryEmails.length === 0
                ? 'bg-amber-50 hover:bg-amber-100 text-amber-900 border-amber-300'
                : 'bg-white hover:bg-slate-100 text-slate-700 border-slate-200';
            const contactHelpersHtml = '<div id="res-contact-helpers" class="flex flex-wrap items-center gap-1.5 mt-2 pt-1.5 border-t border-slate-200/70">'
                + '<a href="' + escapeHtml(contactHelpers.emailUrl) + '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border text-[10px] font-bold transition-colors ' + emailHelperCls + '">' + escapeHtml(contactHelpers.emailLabel) + ' &rarr;</a>'
                + '<a href="' + escapeHtml(contactHelpers.linkedinUrl) + '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border bg-sky-50 hover:bg-sky-100 text-sky-900 border-sky-200 text-[10px] font-bold transition-colors">' + escapeHtml(contactHelpers.linkedinLabel) + ' &rarr;</a>'
                + '</div>';

            const affEmailsHtml = affiliatedEmails.length
                ? '<div id="res-affiliated-emails" class="p-2.5 rounded-xl bg-amber-50/80 border border-amber-200 space-y-1.5 min-w-0">'
                    + '<span class="block text-[10px] font-extrabold uppercase text-amber-900">Kontak Domain Lain / Anak Usaha Terdeteksi (Beda Domain Utama)</span>'
                    + '<p class="text-[10px] text-amber-800">Email berikut berasal dari domain berbeda (kemungkinan anak usaha / afiliasi Holding). Klik <strong>+ Riset Entitas Ini</strong> untuk meriset situs anak perusahaannya secara terpisah.</p>'
                    + '<div class="space-y-1.5">'
                    + affiliatedEmails.map(function (af) {
                        const isPicked = af.email === activeEmail;
                        return '<div class="flex flex-wrap items-center justify-between gap-1.5 p-1.5 rounded-lg bg-white border border-amber-200/80 min-w-0">'
                            + '<button type="button" data-action="res-pick-email" data-id="' + escapeHtml(selected.research_id) + '" data-email="' + escapeHtml(af.email) + '" class="px-2 py-0.5 rounded border font-mono text-[10px] break-all text-left ' + (isPicked ? 'bg-sky-700 text-white border-sky-700 font-bold' : 'bg-slate-50 text-slate-800 border-slate-200 hover:bg-amber-50') + '">' + (isPicked ? '&#10003; ' : '') + escapeHtml(af.email) + '</button>'
                            + (af.is_corporate && af.suggested_url
                                ? '<button type="button" data-action="res-spawn-affiliate" data-id="' + escapeHtml(selected.research_id) + '" data-url="' + escapeHtml(af.suggested_url) + '" data-domain="' + escapeHtml(af.domain) + '" data-email="' + escapeHtml(af.email) + '" class="px-2 py-0.5 rounded bg-[#090d16] hover:bg-[#d9141d] text-white text-[10px] font-bold flex-shrink-0">+ Riset Entitas Ini</button>'
                                : '<span class="text-[10px] text-slate-400">Webmail umum</span>')
                            + '</div>';
                    }).join('')
                    + '</div></div>'
                : '';

            const phonesHtml = phonesList.length
                ? phonesList.map(function (ph) {
                    const isPicked = ph === activePhone;
                    return '<button type="button" data-action="res-pick-phone" data-id="' + escapeHtml(selected.research_id) + '" data-phone="' + escapeHtml(ph) + '" class="px-2 py-0.5 rounded border font-mono text-[10px] break-all transition-colors ' + (isPicked ? 'bg-emerald-700 text-white border-emerald-700 font-bold' : 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100') + '">' + (isPicked ? '&#10003; ' : '') + escapeHtml(ph) + '</button>';
                }).join(' ')
                : '<span class="text-slate-400">-</span>';
            const locHtml = (selected.locations_found || []).length ? selected.locations_found.join(', ') : '-';
            const googleSearchUrl = 'https://www.google.com/search?q=' + encodeURIComponent((selected.company_name || '') + ' official website kontak');
            const needsWebsite = !selected.website_url;
            const entityLevel = selected.entity_level === 'holding' ? 'holding' : 'subsidiary';
            const entityBadgeLabel = entityLevel === 'holding' ? 'Induk / Holding' : 'Anak Perusahaan / Site';
            const nextEntityLabel = entityLevel === 'holding' ? 'Ubah ke Anak Usaha' : 'Ubah ke Holding';
            const ver = selected.website_verification || null;
            const verifyBadge = ver
                ? (ver.status === 'verified'
                    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Domain Terverifikasi</span>'
                    : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">' + (ver.status === 'holding_warning' ? 'Indikasi Induk / Beda Entitas' : 'Perlu Verifikasi Website') + '</span>')
                : '';
            const verifyBannerHtml = (ver && ver.status !== 'verified')
                ? '<div id="res-verify-banner" class="p-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 text-[11px] space-y-1 min-w-0 break-words">'
                    + '<strong class="block text-amber-900">' + (ver.status === 'holding_warning' ? 'Peringatan Ketepatan Entitas (Induk vs Anak Usaha)' : 'Perlu Verifikasi Kecocokan Website') + '</strong>'
                    + '<p>' + escapeHtml(ver.reason || 'Periksa apakah URL ini benar-benar situs resmi entitas yang Anda sasar.') + '</p>'
                    + '</div>'
                : '';
            const dupMatches = Array.isArray(selected.duplicate_domain_matches) ? selected.duplicate_domain_matches : [];
            const dupBannerHtml = dupMatches.length
                ? '<div id="res-duplicate-banner" class="p-2.5 rounded-xl bg-orange-50 border border-orange-200 text-orange-950 text-[11px] min-w-0 break-words">'
                    + '<strong>Peringatan Duplikat Domain:</strong> Website ini juga dipakai oleh <strong>'
                    + escapeHtml(dupMatches.map(function (d) { return d.company_name; }).join(', '))
                    + '</strong>. Hapus duplikat lama di daftar kiri atau ganti ke website spesifik anak usahanya.'
                    + '</div>'
                : '';
            const cands = Array.isArray(selected.website_candidates) ? selected.website_candidates : [];
            const otherCands = cands.filter(function (c) { return c && c.url && c.url !== selected.website_url; }).slice(0, 3);
            const otherCandsHtml = otherCands.length
                ? '<div id="res-candidates-box" class="space-y-1.5 pt-1 min-w-0">'
                    + '<span class="block text-[10px] font-bold text-slate-700">' + (needsWebsite ? 'Kandidat website ditemukan (Verify-Before-Lock — pilih yang benar-benar cocok):' : 'Kandidat website lain:') + '</span>'
                    + otherCands.map(function (c) {
                        const cWarn = c.verify_status && c.verify_status !== 'verified';
                        return '<div class="p-2 rounded-lg bg-white border ' + (cWarn ? 'border-amber-300' : 'border-slate-200') + ' flex flex-wrap items-center justify-between gap-2 min-w-0">'
                            + '<div class="min-w-0 flex-1">'
                            + '<span class="block text-[11px] font-bold text-slate-900 break-words">' + escapeHtml(c.title || c.url) + '</span>'
                            + '<span class="block text-[10px] font-mono text-[#d9141d] break-all">' + escapeHtml(c.url) + '</span>'
                            + (c.verify_note && cWarn ? '<span class="block text-[10px] text-amber-800 break-words">' + escapeHtml(c.verify_note) + '</span>' : '')
                            + '</div>'
                            + '<button type="button" data-action="res-pick-candidate" data-id="' + escapeHtml(selected.research_id) + '" data-url="' + escapeHtml(c.url) + '" class="px-2.5 py-1 rounded-lg bg-[#090d16] hover:bg-[#d9141d] text-white text-[10px] font-bold flex-shrink-0">Pilih &amp; Analisa</button>'
                            + '</div>';
                    }).join('')
                    + '</div>'
                : '';
            const resSrcTag = selected.website_resolution_source && selected.website_resolution_source !== 'manual' && selected.website_resolution_source !== 'none'
                ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Auto-Web (' + escapeHtml(selected.website_resolution_source) + ')</span>'
                : '';
            // Auto-Cari Web memakai gaya Secondary Outline (bukan crimson) agar 1 Primary CTA terjaga sesuai DESIGN.md
            const urlInlineBar = '<form id="res-detail-url-form" data-id="' + escapeHtml(selected.research_id) + '" class="p-3 rounded-xl border min-w-0 ' + (needsWebsite ? 'bg-amber-50 border-amber-200' : 'bg-slate-50 border-slate-200') + ' space-y-2">'
                + '<div class="flex flex-wrap items-center justify-between gap-2 min-w-0">'
                + '<span class="text-[11px] font-bold break-words min-w-0 ' + (needsWebsite ? 'text-amber-900' : 'text-slate-700') + '">'
                + (needsWebsite ? 'Website perusahaan ini belum dikunci. Klik Auto-Cari Web, pilih kandidat, atau tempel URL resmi:' : 'Perbarui / cek ulang website perusahaan:')
                + '</span>'
                + '<div class="flex flex-wrap items-center gap-2 flex-shrink-0">'
                + '<button type="button" data-action="res-auto-resolve" data-id="' + escapeHtml(selected.research_id) + '" class="px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 text-[10px] font-bold transition-colors">Auto-Cari Web</button>'
                + '<a href="' + escapeHtml(googleSearchUrl) + '" target="_blank" rel="noopener noreferrer" class="text-[11px] font-bold text-slate-700 hover:text-[#d9141d] underline">Cari Manual &rarr;</a>'
                + '</div>'
                + '</div>'
                + '<div class="flex flex-col sm:flex-row gap-2 min-w-0">'
                + '<input id="res-detail-url-input" type="text" value="' + escapeHtml(selected.website_url || '') + '" placeholder="https://websiteperusahaan.co.id" class="w-full min-w-0 sm:flex-1 px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs focus:outline-none focus:border-[#d9141d]">'
                + '<button type="submit" class="w-full sm:w-auto px-3 py-1.5 rounded-lg bg-[#090d16] hover:bg-slate-800 text-white text-[11px] font-bold flex-shrink-0">' + (needsWebsite ? 'Cek Website &amp; Analisa' : 'Analisa Ulang Website') + '</button>'
                + '</div>'
                + otherCandsHtml
                + '</form>';

            const selectedContactPreview = (activeEmail || activePhone)
                ? '<div id="res-selected-contact-preview" class="px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-[11px] text-slate-700 flex flex-wrap items-center gap-1.5 min-w-0 break-all">'
                    + '<span class="font-bold text-slate-900">Kontak terpilih untuk promosi:</span>'
                    + (activeEmail ? '<span class="font-mono text-slate-900">' + escapeHtml(activeEmail) + '</span>' : '<span class="text-slate-400">(tanpa email)</span>')
                    + (activeEmailIsAffiliated ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10px]">Domain Afiliasi</span>' : '')
                    + (activePhone ? '<span>&bull;</span><span class="font-mono text-emerald-800">' + escapeHtml(activePhone) + '</span>' : '')
                    + '</div>'
                : '';

            // 4-Zone Visual Hierarchy (DESIGN.md 5.2B): Zona 1 Identity -> Zona 2 Kontak Siap Pakai (ATAS!) -> Zona 3 Analisa AI -> Zona 4 Action Footer
            detailBox.innerHTML = '<div class="space-y-3.5 min-w-0">'
                // ZONA 1: Identitas & Status Verifikasi
                + '<div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-200 pb-3">'
                + '<div class="min-w-0 flex-1">'
                + '<div class="flex flex-wrap items-center gap-1.5 mb-1">'
                + '<span class="text-[10px] font-bold uppercase text-slate-500">' + escapeHtml(selected.industry) + '</span>'
                + '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ' + stBadge.cls + '">' + escapeHtml(stBadge.text) + '</span>'
                + '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ' + (entityLevel === 'holding' ? 'bg-purple-50 text-purple-800 border-purple-200' : 'bg-slate-100 text-slate-800 border-slate-300') + '">' + escapeHtml(entityBadgeLabel) + '</span>'
                + '<button type="button" data-action="res-toggle-entity" data-id="' + escapeHtml(selected.research_id) + '" data-next="' + (entityLevel === 'holding' ? 'subsidiary' : 'holding') + '" class="text-[10px] font-bold text-slate-600 hover:text-[#d9141d] underline">' + escapeHtml(nextEntityLabel) + '</button>'
                + verifyBadge
                + resSrcTag
                + '</div>'
                + '<h3 class="text-base font-extrabold text-slate-950 break-words">' + escapeHtml(selected.company_name) + '</h3>'
                + (selected.website_url ? '<a href="' + escapeHtml(safeHttpUrl(selected.website_url)) + '" target="_blank" rel="noopener noreferrer" class="text-[11px] text-[#d9141d] hover:underline break-all">' + escapeHtml(selected.website_url) + '</a>' : '')
                + '<span class="block text-[10px] text-slate-400 mt-0.5 break-words">' + escapeHtml(selected.crawl_note) + '</span>'
                + '</div>'
                + '<span class="px-3 py-1 rounded-full text-xs font-extrabold border flex-shrink-0 ' + tierBadge + '">Skor Kecocokan: ' + escapeHtml(selected.icp_score) + '/100 (' + escapeHtml(fitText) + ')</span>'
                + '</div>'
                + verifyBannerHtml
                + dupBannerHtml
                + urlInlineBar
                // ZONA 2: Kontak Siap Pakai (DIPINDAH KE ATAS SEBELUM RINGKASAN PANJANG)
                + '<div id="res-contacts-zone" class="grid sm:grid-cols-2 gap-2.5 bg-slate-50 border border-slate-200 rounded-xl p-3">'
                + '<div class="min-w-0"><span class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Email Domain Utama (Klik untuk Pilih)</span><div id="res-primary-emails" class="flex flex-wrap gap-1">' + emailsHtml + '</div>' + contactHelpersHtml + '</div>'
                + '<div class="min-w-0"><span class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Telepon / Lokasi (Klik untuk Pilih)</span><div class="flex flex-wrap gap-1 mb-1">' + phonesHtml + '</div><span class="text-[11px] text-slate-600 break-words">' + escapeHtml(locHtml) + '</span></div>'
                + '</div>'
                + affEmailsHtml
                // ZONA 3: Analisa Profil & Potensi IT
                + '<div id="res-summary-zone" class="space-y-3 min-w-0">'
                + '<p class="text-slate-700 leading-relaxed break-words">' + escapeHtml(selected.company_summary) + '</p>'
                + '<div><strong class="block text-slate-900 mb-1">Potensi Kebutuhan Infrastruktur IT:</strong><ul class="list-disc ml-4 space-y-1 text-slate-700 break-words">'
                + (selected.it_infrastructure_signals || []).map(function (s) { return '<li>' + escapeHtml(s) + '</li>'; }).join('')
                + '</ul></div>'
                + '<div class="grid sm:grid-cols-2 gap-3">'
                + '<div class="p-3 rounded-xl bg-red-50/60 border border-red-200/80 min-w-0 break-words"><strong class="block text-[11px] text-[#d9141d] mb-1">Jabatan Pengambil Keputusan</strong><span class="text-slate-800">' + escapeHtml((selected.decision_maker_roles || []).join(', ')) + '</span></div>'
                + '<div class="p-3 rounded-xl bg-slate-50 border border-slate-200 min-w-0 break-words"><strong class="block text-[11px] text-slate-900 mb-1">Ide Penawaran Awal</strong><span class="text-slate-700">' + escapeHtml(selected.recommended_entry_offer) + '</span></div>'
                + '</div>'
                + '<div class="p-3 rounded-xl bg-slate-900 text-slate-100 text-xs leading-relaxed break-words"><strong class="text-red-400">Strategi Pendekatan:</strong> ' + escapeHtml(selected.approach_strategy) + '</div>'
                + '</div>'
                // ZONA 4: Action Footer (1 Primary Brand CTA)
                + selectedContactPreview
                + '<div class="flex flex-wrap gap-2 pt-1">'
                + '<button type="button" data-action="res-promote-lead" data-id="' + escapeHtml(selected.research_id) + '" class="px-3.5 py-2 rounded-xl bg-[#d9141d] hover:bg-[#b50e16] text-white text-xs font-bold shadow-sm">Pindahkan ke Pipeline &amp; Site</button>'
                + '<button type="button" data-action="res-promote-out" data-id="' + escapeHtml(selected.research_id) + '" class="px-3.5 py-2 rounded-xl bg-[#090d16] hover:bg-slate-800 text-white text-xs font-bold">Buat Draf Email Perkenalan</button>'
                + '<button type="button" data-action="res-reanalyze" data-id="' + escapeHtml(selected.research_id) + '" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold">Analisa Ulang</button>'
                + '</div>'
                + '</div>';
        }

        const itemStatusLabels = {
            'Auto Discovered': 'Belum Cek Web',
            'Queued': 'Antrean',
            'Analyzed': 'Sudah Dicek',
            'Promoted Outbound': 'Di Outbox',
            'Promoted CRM': 'Di Pipeline'
        };
        if (filtered.length === 0) {
            listBox.innerHTML = '<p class="text-xs text-slate-500 py-4 text-center">' + (q ? 'Tidak ada nama perusahaan yang cocok dengan pencarian.' : 'Belum ada calon klien di Meja Kerja.') + '</p>';
        } else {
            listBox.innerHTML = filtered.map(function (r) {
                const isSel = selected && r.research_id === selected.research_id;
                const stText = itemStatusLabels[r.status] || r.status || 'Siap';
                const hasDup = Array.isArray(r.duplicate_domain_matches) && r.duplicate_domain_matches.length > 0;
                const webWarn = r.website_verification && r.website_verification.status && r.website_verification.status !== 'verified';
                const webTag = !r.website_url ? '' : (webWarn ? ' &bull; <span class="text-amber-700 font-bold">Cek Ulang Web</span>' : ' &bull; Web OK');
                const dupTag = hasDup ? ' &bull; <span class="text-orange-700 font-bold">Duplikat</span>' : '';
                return '<div class="p-3 rounded-xl border flex items-center justify-between gap-2 min-w-0 transition-colors ' + (isSel ? 'border-[#d9141d] bg-red-50/40' : 'border-slate-200 bg-white hover:border-slate-300') + '">'
                    + '<button type="button" data-action="res-select" data-id="' + escapeHtml(r.research_id) + '" class="text-left min-w-0 flex-1">'
                    + '<span class="block text-xs font-extrabold text-slate-950 truncate">' + escapeHtml(r.company_name) + ' <span class="font-mono text-[10px] text-[#d9141d]">(Skor ' + escapeHtml(r.icp_score) + ')</span></span>'
                    + '<span class="block text-[11px] text-slate-500 truncate">' + escapeHtml(r.industry) + ' &bull; ' + escapeHtml(stText) + webTag + dupTag + '</span>'
                    + '</button>'
                    + '<button type="button" data-action="res-delete" data-id="' + escapeHtml(r.research_id) + '" title="Hapus & masukkan ke Daftar Diabaikan" class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-[11px] font-bold flex-shrink-0">Hapus</button>'
                    + '</div>';
            }).join('');
        }

        // Mode 2 Sub-Panel B: Freshness Header, Filter Pills, Signals & Feed Manager
        const freshEl = document.getElementById('rss-freshness-meta');
        if (freshEl) {
            const activeCnt = Number(rssMeta.active_feeds_count || 0);
            const totalCnt = Number(rssMeta.total_feeds_count || 0);
            if (totalCnt === 0) {
                freshEl.innerHTML = '<span class="text-amber-700 font-semibold">Belum ada sumber berita terpasang</span> &bull; Klik <strong>Muat 10 Sumber B2B RI</strong> lalu <strong>Segarkan Berita Sekarang</strong>.';
            } else {
                const tsTxt = rssMeta.last_scan_at ? (escapeHtml(rssMeta.last_scan_at) + ' WIB') : 'Belum pernah disegarkan';
                freshEl.innerHTML = '<strong>' + activeCnt + ' / ' + totalCnt + ' Sumber Aktif</strong> &bull; Terakhir diperbarui: <span class="' + (rssMeta.is_stale ? 'text-amber-700 font-bold' : 'text-emerald-700 font-bold') + '">' + tsTxt + '</span>';
            }
        }

        const canManageCfg = Boolean(state.permissions && (state.permissions.can_manage_workspace_config || state.permissions.can_manage_system));
        const btnRssPresetsEl = document.getElementById('btn-rss-presets');
        const rssFormEl = document.getElementById('rss-feed-form');
        if (btnRssPresetsEl) { btnRssPresetsEl.classList.toggle('hidden', !canManageCfg); }
        if (rssFormEl) { rssFormEl.classList.toggle('hidden', !canManageCfg); }

        feedsBox.innerHTML = state.rssFeeds.length === 0
            ? '<p class="text-[11px] text-slate-400">Belum ada feed RSS tersimpan.' + (canManageCfg ? ' Klik <strong>Muat 10 Sumber B2B RI</strong> di atas.' : ' Hubungi Ketua Marketing / Admin IT untuk memuat sumber RSS.') + '</p>'
            : state.rssFeeds.map(function (f) {
                const isAct = Boolean(f.active);
                const catTag = f.category ? '<span class="px-1.5 py-0.5 rounded bg-slate-200/70 text-slate-600 text-[9px] font-bold uppercase">' + escapeHtml(String(f.category).replace(/_/g, ' ')) + '</span>' : '';
                const ctrlHtml = canManageCfg
                    ? ('<button type="button" data-action="rss-toggle" data-id="' + escapeHtml(f.feed_id) + '" class="px-2 py-1 rounded-lg text-[10px] font-bold border ' + (isAct ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-200 text-slate-600 border-slate-300') + '">' + (isAct ? 'Aktif' : 'Nonaktif') + '</button>'
                        + '<button type="button" data-action="rss-delete" data-id="' + escapeHtml(f.feed_id) + '" class="px-2 py-1 rounded-lg bg-red-50 text-red-700 text-[10px] font-bold">Hapus</button>')
                    : ('<span class="px-2 py-1 rounded-lg text-[10px] font-bold border ' + (isAct ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-200 text-slate-600 border-slate-300') + '">' + (isAct ? 'Aktif' : 'Nonaktif') + '</span>');
                return '<div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2 min-w-0">'
                    + '<div class="min-w-0 flex-1">'
                    + '<div class="flex flex-wrap items-center gap-1.5"><span class="font-bold text-slate-800 truncate">' + escapeHtml(f.label) + '</span>' + catTag + '</div>'
                    + '<span class="block text-[10px] text-slate-500 truncate">' + escapeHtml(f.feed_url) + '</span>'
                    + '</div>'
                    + '<div class="flex items-center gap-1.5 flex-shrink-0">'
                    + ctrlHtml
                    + '</div></div>';
            }).join('');

        const sigAll = state.marketSignals || [];
        const sigWithComp = sigAll.filter(function (s) { return Boolean(s.detected_company); });
        const sigTrends = sigAll.filter(function (s) { return !s.detected_company; });
        const cntCompEl = document.getElementById('sig-count-company');
        const cntAllEl = document.getElementById('sig-count-all');
        const cntTrendEl = document.getElementById('sig-count-trend');
        if (cntCompEl) { cntCompEl.textContent = String(sigWithComp.length); }
        if (cntAllEl) { cntAllEl.textContent = String(sigAll.length); }
        if (cntTrendEl) { cntTrendEl.textContent = String(sigTrends.length); }

        document.querySelectorAll('#rss-signal-filters [data-sig-filter]').forEach(function (fb) {
            const active = fb.getAttribute('data-sig-filter') === state.signalFilter;
            fb.className = active
                ? 'px-3 py-1.5 rounded-xl bg-[#090d16] text-white text-[11px] font-bold transition-colors'
                : 'px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 text-[11px] font-bold transition-colors';
        });

        const visibleSignals = state.signalFilter === 'company'
            ? sigWithComp
            : (state.signalFilter === 'trend' ? sigTrends : sigAll);

        if (sigAll.length === 0) {
            signalsBox.innerHTML = '<div class="p-5 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-center space-y-2 text-slate-500">'
                + '<p>Belum ada berita sinyal peluang. Klik <strong>Segarkan Berita Sekarang</strong> di atas untuk memindai 10 sumber berita B2B Indonesia secara paralel.</p>'
                + '</div>';
        } else if (visibleSignals.length === 0) {
            signalsBox.innerHTML = '<div class="p-5 rounded-xl bg-slate-50 border border-slate-200 text-center space-y-2 text-slate-600">'
                + '<p>Belum ada berita pada filter ini (' + (state.signalFilter === 'company' ? 'Ada Nama Perusahaan' : 'Info Tren Pasar') + ').</p>'
                + '<button type="button" data-action="sig-show-all" class="px-3 py-1.5 rounded-xl bg-[#090d16] text-white text-[11px] font-bold">Lihat Semua Berita (' + sigAll.length + ')</button>'
                + '</div>';
        } else {
            signalsBox.innerHTML = visibleSignals.map(function (s) {
                const detPill = s.detected_company
                    ? '<span class="inline-block max-w-full truncate px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Target: ' + escapeHtml(s.detected_company) + '</span>'
                    : '<span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">Info Tren Pasar</span>';
                const colHtml = s.detected_company && s.collision ? collisionBadgeHtml(s.collision) : '';
                const queueBtn = s.detected_company
                    ? '<button type="button" data-action="sig-queue" data-id="' + escapeHtml(s.signal_id) + '" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold">+ Masukkan ke Meja Kerja</button>'
                    : '';
                return '<div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5 min-w-0">'
                    + '<div class="flex items-start justify-between gap-2 min-w-0">'
                    + '<a href="' + escapeHtml(safeHttpUrl(s.link)) + '" target="_blank" rel="noopener noreferrer" class="font-bold text-slate-950 hover:text-[#d9141d] min-w-0 break-words">' + escapeHtml(s.title) + '</a>'
                    + '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 flex-shrink-0">Relevansi ' + escapeHtml(s.relevance_score) + '</span>'
                    + '</div>'
                    + '<div class="flex flex-wrap items-center gap-1.5">' + detPill + colHtml + '</div>'
                    + '<p class="text-[11px] text-slate-600 break-words">' + escapeHtml(s.summary) + '</p>'
                    + '<div class="flex flex-wrap items-center justify-between gap-2 pt-1 min-w-0">'
                    + '<span class="text-[10px] text-slate-500 min-w-0 break-words">' + escapeHtml(s.source_label) + ' &bull; ' + escapeHtml(s.published_at) + ((s.matched_keywords || []).length ? ' &bull; Kata kunci: ' + escapeHtml(s.matched_keywords.join(', ')) : '') + '</span>'
                    + '<div class="flex flex-wrap gap-1.5 flex-shrink-0">'
                    + queueBtn
                    + '<button type="button" data-action="sig-analyze" data-id="' + escapeHtml(s.signal_id) + '" class="px-2.5 py-1 rounded-lg bg-[#090d16] hover:bg-[#d9141d] text-white text-[10px] font-bold">Riset Perusahaan</button>'
                    + '<button type="button" data-action="sig-delete" data-id="' + escapeHtml(s.signal_id) + '" class="px-2 py-1 rounded-lg bg-red-50 text-red-700 text-[10px] font-bold">Hapus</button>'
                    + '</div></div></div>';
            }).join('');
        }
    }

    function renderFunnel() {
        const fs = state.funnelStats;
        if (!fs) {
            return;
        }
        const conv = fs.conversions || {};
        document.getElementById('funnel-rate-qualified').textContent = (conv.lead_to_qualified_pct || 0) + '%';
        document.getElementById('funnel-rate-survey').textContent = (conv.lead_to_survey_pct || 0) + '%';
        document.getElementById('funnel-rate-quote').textContent = (conv.survey_to_quote_pct || 0) + '%';
        document.getElementById('funnel-rate-won').textContent = (conv.lead_to_won_pct || 0) + '%';

        const traffic = fs.traffic || {};
        document.getElementById('fn-web-visits').value = traffic.web_visits || 0;
        document.getElementById('fn-boq-uses').value = traffic.boq_calculator_uses || 0;
        document.getElementById('fn-period').value = traffic.period_label || 'Bulan Berjalan';
        const fnForm = document.getElementById('funnel-traffic-form');
        const canManageCfgFn = Boolean(state.permissions && (state.permissions.can_manage_workspace_config || state.permissions.can_manage_system));
        if (fnForm) {
            const fnBtn = fnForm.querySelector('button[type="submit"]');
            if (fnBtn) { fnBtn.classList.toggle('hidden', !canManageCfgFn); }
        }

        const stages = fs.stages || [];
        const maxVal = Math.max(1, Math.max.apply(null, stages.map(function (s) { return Number(s.count) || 0; })));
        const barsBox = document.getElementById('funnel-stages-bars');
        barsBox.innerHTML = stages.map(function (st) {
            const pct = Math.max(4, Math.round(((Number(st.count) || 0) / maxVal) * 100));
            const zoneBadge = st.zone === 'TOFU'
                ? 'bg-slate-100 text-slate-700'
                : (st.zone === 'MOFU' ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-[#d9141d]');
            return '<div class="space-y-1">'
                + '<div class="flex items-center justify-between gap-2">'
                + '<span><span class="px-1.5 py-0.5 rounded text-[9px] font-bold mr-1.5 ' + zoneBadge + '">' + escapeHtml(st.zone) + '</span><strong class="text-slate-900">' + escapeHtml(st.label) + '</strong></span>'
                + '<span class="font-extrabold text-slate-950">' + escapeHtml(st.count) + (st.sub ? ' <span class="text-[10px] font-normal text-slate-500">(' + escapeHtml(st.sub) + ')</span>' : '') + '</span>'
                + '</div>'
                + '<div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden"><div class="h-full bg-[#d9141d] rounded-full transition-all" style="width:' + pct + '%;"></div></div>'
                + '</div>';
        }).join('');

        const srcBox = document.getElementById('funnel-source-breakdown');
        const sc = fs.source_counts || {};
        srcBox.innerHTML = [
            { label: 'Form Website (kontak.html)', val: sc.web_booking || 0 },
            { label: 'Riset AI / Outbound', val: sc.research_ai || 0 },
            { label: 'Input Manual Sales', val: sc.manual || 0 }
        ].map(function (row) {
            return '<div class="flex justify-between p-2 rounded-lg bg-slate-50 border border-slate-200"><span class="text-slate-700">' + escapeHtml(row.label) + '</span><strong class="text-slate-950">' + escapeHtml(row.val) + '</strong></div>';
        }).join('');

        const svcBox = document.getElementById('funnel-service-breakdown');
        const svcEntries = Object.entries(fs.service_counts || {});
        svcBox.innerHTML = svcEntries.length === 0
            ? '<p class="text-slate-400">Belum ada distribusi layanan.</p>'
            : svcEntries.map(function (pair) {
                return '<div class="flex justify-between p-2 rounded-lg bg-slate-50 border border-slate-200"><span class="text-slate-700 truncate pr-2">' + escapeHtml(pair[0]) + '</span><strong class="text-slate-950">' + escapeHtml(pair[1]) + '</strong></div>';
            }).join('');

        const coachOut = document.getElementById('funnel-coach-output');
        const coachBtn = document.getElementById('btn-run-funnel-coach');
        if (coachOut && state.funnelCoach && state.funnelCoach.advice) {
            coachOut.innerHTML = '<div class="mb-2 flex items-center justify-between text-[10px] text-emerald-300 font-bold"><span>Tersimpan di DB (0 Token) &bull; ' + escapeHtml(state.funnelCoach.generated_at || '') + '</span></div>'
                + renderSafeMarkdown(state.funnelCoach.advice);
            if (coachBtn) { coachBtn.textContent = 'Analisa Ulang AI'; }
        }
    }

    async function loadBootstrap() {
        const data = await apiGet('bootstrap');
        state.user = data.user;
        state.permissions = data.permissions || {
            can_manage_users: false,
            can_manage_system: false,
            can_manage_pricing: false,
            can_purge_trash: false,
            can_manage_workspace_config: false
        };
        state.csrfToken = data.csrf_token;
        state.business = data.business || {};
        state.leads = data.leads || [];
        state.recentUpdates = data.recent_updates || [];
        state.trash = data.trash || [];
        state.teamMembers = data.team_members || [];
        state.pricing = data.pricing || [];
        state.outbound = data.outbound || [];
        state.caseStudies = data.case_studies || [];
        state.researchAccounts = data.research_accounts || [];
        state.ignoredCompanies = data.ignored_companies || [];
        state.rssFeeds = data.rss_feeds || [];
        state.rssMeta = data.rss_meta || null;
        state.marketSignals = data.market_signals || [];
        state.searchQuota = data.search_quota || state.searchQuota;
        state.prospectorCatalog = data.prospector_catalog || state.prospectorCatalog;
        state.funnelStats = data.funnel_stats || null;
        state.funnelCoach = data.funnel_coach || null;
        state.logs = data.logs || [];
        state.users = data.users || [];
        state.quota = data.quota || state.quota;
        state.integrations = data.integrations || {};
        state.workspace = data.workspace || { default_workspace: 'crm', can_access_crm: true, can_access_hub: false, allowed_properties: [], scope_catalog: {} };
        state.autoScheduler = data.auto_scheduler || null;
        renderAll();
        if (!state.activeWorkspace) {
            const defWs = state.workspace.default_workspace === 'hub' ? 'hub' : 'crm';
            applyWorkspaceChrome(defWs);
            if (defWs === 'hub' && HUB_VIEWS.indexOf(state.activeView) === -1 && state.activeView !== 'settings') {
                switchView('hub_overview');
            }
        } else {
            applyWorkspaceChrome(state.activeWorkspace);
        }
        if (window.__TKT_HUB_HYDRATE__) {
            window.__TKT_HUB_HYDRATE__();
        }
        startAutoSchedulerHeartbeat();

        if (state.workspace.can_access_crm !== false && !state.initialReminderNotified) {
            state.initialReminderNotified = true;
            const dueItems = getDueReminderItems();
            if (dueItems.length > 0) {
                showToast('Ada ' + dueItems.length + ' tugas Follow-Up / BAST hari ini — klik Pengingat di atas.');
                const today = new Date().toISOString().slice(0, 10);
                try {
                    if (window.Notification && Notification.permission === 'granted' && !sessionStorage.getItem('tkt_rem_notif_' + today)) {
                        sessionStorage.setItem('tkt_rem_notif_' + today, '1');
                        new Notification('Tekno AI Marketing: ' + dueItems.length + ' Tugas Hari Ini', {
                            body: dueItems.slice(0, 3).map(function (it) { return it.lead.company_name; }).join(', ')
                        });
                    }
                } catch (_ignore) {}
            }
        }
    }

    /* ========================================================================
     * EVENT HANDLERS
     * ======================================================================== */

    function bindEvents() {
        document.querySelectorAll('[data-no-autofill="1"]').forEach(function (inp) {
            function unlockReadonly() {
                if (inp.hasAttribute('readonly')) {
                    inp.removeAttribute('readonly');
                }
            }
            inp.addEventListener('pointerdown', unlockReadonly);
            inp.addEventListener('focus', unlockReadonly);
            inp.addEventListener('keydown', unlockReadonly);
        });

        setTimeout(function () {
            ['int-tg-token', 'int-gas-secret', 'int-tavily-key', 'int-serper-key', 'int-cron-secret', 'new-user-name', 'new-user-username', 'new-user-email', 'new-user-password', 'sec-cur-pass', 'sec-new-pass', 'sec-conf-pass', 'sec-smtp-pass', 'ur-new-pass', 'ue-email'].forEach(function (fid) {
                const el = document.getElementById(fid);
                if (el && el.hasAttribute('readonly')) {
                    el.value = '';
                }
            });
            const tgChatEl = document.getElementById('int-tg-chat');
            if (tgChatEl && tgChatEl.hasAttribute('readonly')) {
                tgChatEl.value = (state.integrations && state.integrations.telegram_chat_id) || '';
            }
            const secEmailEl = document.getElementById('sec-email');
            if (secEmailEl && secEmailEl.hasAttribute('readonly')) {
                secEmailEl.value = (state.user && state.user.email) || '';
            }
            const secWaEl = document.getElementById('sec-phone-wa');
            if (secWaEl && secWaEl.hasAttribute('readonly')) {
                secWaEl.value = (state.user && state.user.phone_wa) || '';
            }
            const smtpUserEl = document.getElementById('sec-smtp-user');
            if (smtpUserEl && smtpUserEl.hasAttribute('readonly')) {
                smtpUserEl.value = (state.user && state.user.smtp_user) || '';
            }
        }, 120);

        document.querySelectorAll('.nav-pill').forEach(function (btn) {
            btn.addEventListener('click', function () {
                switchView(btn.getAttribute('data-view'));
            });
        });

        document.body.addEventListener('click', function (e) {
            const jBtn = e.target.closest('[data-jump-view]');
            if (!jBtn) { return; }
            switchView(jBtn.getAttribute('data-jump-view'));
        });

        document.getElementById('mobile-sidebar-open').addEventListener('click', openMobileSidebar);
        document.getElementById('mobile-sidebar-close').addEventListener('click', closeMobileSidebar);
        document.getElementById('mobile-sidebar-backdrop').addEventListener('click', closeMobileSidebar);

        document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeModal(btn.getAttribute('data-close-modal'));
            });
        });

        document.body.addEventListener('click', function (e) {
            const tog = e.target.closest('[data-toggle-pw]');
            if (!tog) { return; }
            const inp = document.getElementById(tog.getAttribute('data-toggle-pw'));
            if (!inp) { return; }
            const show = inp.type === 'password';
            inp.type = show ? 'text' : 'password';
            tog.textContent = show ? 'Tutup' : 'Lihat';
        });

        document.getElementById('leads-search').addEventListener('input', renderLeads);
        document.getElementById('leads-status-filter').addEventListener('change', renderLeads);
        document.getElementById('leads-client-type-filter').addEventListener('change', renderLeads);

        const ownerAllBtn = document.getElementById('leads-owner-all');
        const ownerMineBtn = document.getElementById('leads-owner-mine');
        if (ownerAllBtn) {
            ownerAllBtn.addEventListener('click', function () {
                state.leadsOwnerFilter = 'all';
                renderLeads();
            });
        }
        if (ownerMineBtn) {
            ownerMineBtn.addEventListener('click', function () {
                state.leadsOwnerFilter = 'mine';
                renderLeads();
            });
        }

        document.getElementById('btn-leads-mode-kanban').addEventListener('click', function () {
            state.leadsViewMode = 'kanban';
            renderLeads();
        });
        document.getElementById('btn-leads-mode-table').addEventListener('click', function () {
            state.leadsViewMode = 'table';
            renderLeads();
        });

        function syncLeadBlockerField() {
            const st = document.getElementById('lead-status').value;
            const wrap = document.getElementById('lead-blocker-wrap');
            if (wrap) {
                wrap.classList.toggle('hidden', st !== 'Stuck / Lost');
            }
        }
        document.getElementById('lead-status').addEventListener('change', syncLeadBlockerField);

        document.getElementById('btn-open-add-lead').addEventListener('click', function () {
            document.getElementById('modal-lead-title').textContent = 'Tambah Lead & Proyek Site B2B';
            document.getElementById('lead-form').reset();
            document.getElementById('lead-id').value = '';
            document.getElementById('lead-branches').value = '1';
            const assignedEl = document.getElementById('lead-assigned');
            if (assignedEl) {
                assignedEl.value = (state.user && (state.user.full_name || state.user.username)) || '';
            }
            syncLeadBlockerField();
            openModal('modal-lead');
        });

        document.getElementById('lead-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                const assignedEl = document.getElementById('lead-assigned');
                await apiPost('lead_save', {
                    lead_id: document.getElementById('lead-id').value,
                    client_type: document.getElementById('lead-client-type').value,
                    project_scheme: document.getElementById('lead-scheme').value,
                    company_name: document.getElementById('lead-company').value,
                    site_name: document.getElementById('lead-site-name').value,
                    site_address: document.getElementById('lead-site-address').value,
                    branch_count: Number(document.getElementById('lead-branches').value || 1),
                    pic_name: document.getElementById('lead-pic').value,
                    assigned_to: assignedEl ? assignedEl.value : '',
                    email: document.getElementById('lead-email').value,
                    whatsapp: document.getElementById('lead-wa').value,
                    location: document.getElementById('lead-location').value,
                    service_category: document.getElementById('lead-service').value,
                    status: document.getElementById('lead-status').value,
                    blocker_reason: document.getElementById('lead-blocker-reason').value,
                    next_followup_at: document.getElementById('lead-followup').value,
                    boq_summary: document.getElementById('lead-boq').value,
                    notes: document.getElementById('lead-notes').value
                });
                closeModal('modal-lead');
                await loadBootstrap();
                showToast('Data proyek / lead berhasil disimpan.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        // Site Detail Modal Controls
        document.getElementById('sd-tab-btn-docs').addEventListener('click', function () {
            setSiteDetailTab('docs');
        });
        document.getElementById('sd-tab-btn-timeline').addEventListener('click', function () {
            setSiteDetailTab('timeline');
        });

        document.getElementById('sd-btn-edit').addEventListener('click', function () {
            if (!state.selectedSiteLeadId) { return; }
            const l = state.leads.find(function (x) { return x.lead_id === state.selectedSiteLeadId; });
            if (!l) { return; }
            populateLeadEditModal(l);
            openModal('modal-lead');
        });

        document.getElementById('sd-btn-move-status').addEventListener('click', async function () {
            if (!state.selectedSiteLeadId) { return; }
            const newStatus = document.getElementById('sd-status-select').value;
            const reasonEl = document.getElementById('sd-status-reason');
            const reason = (reasonEl.value || '').trim();
            if (newStatus === 'Stuck / Lost' && !reason) {
                reasonEl.focus();
                showToast('Wajib isi alasan kendala / penyebab Stuck / Lost terlebih dahulu.', true);
                return;
            }
            try {
                await apiPost('lead_status_move', {
                    lead_id: state.selectedSiteLeadId,
                    status: newStatus,
                    reason: reason
                });
                reasonEl.value = '';
                await loadBootstrap();
                showToast('Tahap proyek diperbarui ke ' + newStatus + '.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        ['sd-chk-followup', 'sd-chk-meeting', 'sd-chk-visit', 'sd-chk-docs'].forEach(function (chkId) {
            document.getElementById(chkId).addEventListener('change', async function () {
                if (!state.selectedSiteLeadId) { return; }
                try {
                    await apiPost('lead_checklist_save', {
                        lead_id: state.selectedSiteLeadId,
                        checklist: {
                            followed_up: document.getElementById('sd-chk-followup').checked,
                            meeting_done: document.getElementById('sd-chk-meeting').checked,
                            site_visit_done: document.getElementById('sd-chk-visit').checked,
                            docs_complete: document.getElementById('sd-chk-docs').checked
                        }
                    });
                    await loadBootstrap();
                    showToast('Checklist lapangan diperbarui.');
                } catch (err) {
                    showToast(err.message, true);
                }
            });
        });

        document.getElementById('sd-upload-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!state.selectedSiteLeadId) { return; }
            const fileInput = document.getElementById('sd-upload-file');
            const rawFile = fileInput && fileInput.files && fileInput.files[0];
            if (!rawFile) {
                showToast('Pilih file foto, PDF BAST, atau video pendek terlebih dahulu.', true);
                return;
            }
            const submitBtn = document.getElementById('sd-btn-upload-submit');
            if (submitBtn) { submitBtn.disabled = true; }
            try {
                let fileToUpload = rawFile;
                if (/^image\/(jpeg|png|webp)$/i.test(rawFile.type) && rawFile.size > 450 * 1024) {
                    showToast('Mengompresi foto otomatis agar ringan...');
                    fileToUpload = await compressImageIfNeeded(rawFile);
                }
                showToast('Mengunggah dokumentasi ke server terproteksi...');
                const fd = new FormData();
                fd.append('lead_id', state.selectedSiteLeadId);
                fd.append('title', document.getElementById('sd-upload-title').value);
                fd.append('caption', document.getElementById('sd-upload-caption').value);
                fd.append('csrf_token', getCsrfToken());
                fd.append('file', fileToUpload, fileToUpload.name || rawFile.name);

                await apiUploadFile('doc_upload', fd);
                document.getElementById('sd-upload-form').reset();
                await loadBootstrap();
                showToast('Dokumentasi berhasil diunggah & siap di-preview.');
            } catch (err) {
                showToast(err.message, true);
            } finally {
                if (submitBtn) { submitBtn.disabled = false; }
            }
        });

        document.getElementById('sd-link-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!state.selectedSiteLeadId) { return; }
            try {
                const res = await apiPost('doc_add_link', {
                    lead_id: state.selectedSiteLeadId,
                    url: document.getElementById('sd-link-url').value,
                    title: document.getElementById('sd-link-title').value,
                    caption: document.getElementById('sd-link-caption').value
                });
                document.getElementById('sd-link-form').reset();
                await loadBootstrap();
                showToast('Link ' + (res.attachment && res.attachment.provider ? res.attachment.provider : 'eksternal') + ' tersimpan — klik Preview untuk buka di halaman ini.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        document.getElementById('sd-timeline-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!state.selectedSiteLeadId) { return; }
            try {
                await apiPost('lead_timeline_add', {
                    lead_id: state.selectedSiteLeadId,
                    type: document.getElementById('sd-tl-type').value,
                    status_to: document.getElementById('sd-tl-status').value,
                    next_followup_at: document.getElementById('sd-tl-followup').value,
                    reason: document.getElementById('sd-tl-reason').value,
                    next_step: document.getElementById('sd-tl-next').value
                });
                document.getElementById('sd-timeline-form').reset();
                await loadBootstrap();
                showToast('Riwayat kunjungan & catatan tersimpan di timeline.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        document.getElementById('mp-close-btn').addEventListener('click', closeMediaPreviewModal);
        document.getElementById('modal-media-preview').addEventListener('click', function (e) {
            if (e.target === this) {
                closeMediaPreviewModal();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const mp = document.getElementById('modal-media-preview');
                if (mp && !mp.classList.contains('hidden')) {
                    closeMediaPreviewModal();
                    return;
                }
                const tr = document.getElementById('modal-trash');
                if (tr && !tr.classList.contains('hidden')) {
                    closeModal('modal-trash');
                    return;
                }
                const sd = document.getElementById('modal-site-detail');
                if (sd && !sd.classList.contains('hidden')) {
                    closeModal('modal-site-detail');
                }
            }
        });

        // Reports filters & PDF print
        ['report-period-mode', 'report-month-input', 'report-year-input', 'report-client-type'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('change', renderReports);
            }
        });
        document.getElementById('btn-report-print-pdf').addEventListener('click', function () {
            window.print();
        });

        function populateLeadEditModal(l) {
            document.getElementById('modal-lead-title').textContent = 'Edit Lead & Proyek Site B2B';
            document.getElementById('lead-id').value = l.lead_id;
            document.getElementById('lead-client-type').value = l.client_type || 'New Candidate';
            document.getElementById('lead-scheme').value = l.project_scheme || 'Turnkey A-Z';
            document.getElementById('lead-company').value = l.company_name || '';
            document.getElementById('lead-site-name').value = l.site_name || '';
            document.getElementById('lead-site-address').value = l.site_address || '';
            document.getElementById('lead-branches').value = String(l.branch_count || 1);
            document.getElementById('lead-pic').value = l.pic_name || '';
            const assignedEl = document.getElementById('lead-assigned');
            if (assignedEl) {
                assignedEl.value = l.assigned_to || '';
            }
            document.getElementById('lead-email').value = l.email || '';
            document.getElementById('lead-wa').value = l.whatsapp || '';
            document.getElementById('lead-location').value = l.location || '';
            document.getElementById('lead-service').value = l.service_category || 'Fiber Optic & LAN Cat6/Cat6A';
            document.getElementById('lead-status').value = l.status || 'New Lead';
            document.getElementById('lead-blocker-reason').value = l.blocker_reason || '';
            document.getElementById('lead-followup').value = l.next_followup_at || '';
            document.getElementById('lead-boq').value = l.boq_summary || '';
            document.getElementById('lead-notes').value = l.notes || '';
            syncLeadBlockerField();
        }

        function normalizeWaDigits(raw) {
            let digits = String(raw || '').replace(/\D+/g, '');
            if (digits.indexOf('620') === 0 && digits.length >= 10) {
                digits = '62' + digits.slice(3);
            }
            if (digits.indexOf('0') === 0) {
                digits = '62' + digits.slice(1);
            } else if (digits && digits.indexOf('62') !== 0) {
                digits = '62' + digits;
            }
            return digits.length >= 9 ? digits : '';
        }

        function syncAiModalContactState() {
            const emailEl = document.getElementById('ai-lead-to-email');
            const waEl = document.getElementById('ai-lead-to-wa');
            const draftEl = document.getElementById('ai-lead-wa-draft');
            const waBtn = document.getElementById('btn-lead-open-wa');
            const waLbl = document.getElementById('btn-lead-open-wa-label');
            const hintEl = document.getElementById('ai-lead-contact-hint');
            if (!waBtn) { return; }

            const emailVal = emailEl ? emailEl.value.trim() : '';
            const waRaw = waEl ? waEl.value.trim() : '';
            const draftVal = draftEl ? draftEl.value : '';
            const waDigits = normalizeWaDigits(waRaw);
            const isMobileWa = /^628[1-9]/.test(waDigits);
            const isLandline = !!waDigits && !isMobileWa && /^62[2-79]/.test(waDigits);

            if (waDigits) {
                waBtn.href = 'https://wa.me/' + waDigits + '?text=' + encodeURIComponent(draftVal);
                waBtn.setAttribute('target', '_blank');
                waBtn.dataset.waReady = '1';
                if (isLandline) {
                    waBtn.className = 'py-2.5 px-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold flex items-center justify-center gap-1.5 transition-colors';
                    if (waLbl) { waLbl.textContent = 'Coba Buka wa.me (Telepon Kantor)'; }
                } else {
                    waBtn.className = 'py-2.5 px-3 rounded-xl bg-[#25D366] hover:bg-[#1ebe5d] text-white text-xs font-bold flex items-center justify-center gap-1.5 transition-colors';
                    if (waLbl) { waLbl.textContent = 'Buka WhatsApp (wa.me) dengan Draf'; }
                }
            } else {
                waBtn.setAttribute('href', '#');
                waBtn.removeAttribute('target');
                waBtn.dataset.waReady = '0';
                waBtn.className = 'py-2.5 px-3 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition-colors';
                if (waLbl) { waLbl.textContent = 'Isi No. WA untuk Buka wa.me'; }
            }

            if (hintEl) {
                if (!emailVal && !waDigits) {
                    hintEl.className = 'text-[11px] leading-relaxed rounded-lg px-2.5 py-1.5 border bg-amber-50 text-amber-900 border-amber-200';
                    hintEl.textContent = 'Email & No. WA lead ini masih kosong. Isi kontak tujuan di atas (mis. info@perusahaan.co.id / 0812...), atau pakai tombol Salin Email / Salin Draf WA untuk ditempel ke formulir Kontak website klien.';
                } else if (isLandline && !emailVal) {
                    hintEl.className = 'text-[11px] leading-relaxed rounded-lg px-2.5 py-1.5 border bg-amber-50 text-amber-900 border-amber-200';
                    hintEl.textContent = 'Nomor terdeteksi (' + waRaw + ') tampak seperti telepon kantor (bukan HP/WA 08xx). Lengkapi Email Tujuan atau ganti dengan nomor WA HP agar wa.me terhubung.';
                } else if (isLandline) {
                    hintEl.className = 'text-[11px] leading-relaxed rounded-lg px-2.5 py-1.5 border bg-sky-50 text-sky-900 border-sky-200';
                    hintEl.textContent = 'Catatan: Nomor ' + waRaw + ' adalah telepon kantor (bukan HP/WA 08xx). Bila tidak aktif di WhatsApp, gunakan Kirim Email atau hubungi nomor kantor tersebut.';
                } else if (!emailVal) {
                    hintEl.className = 'text-[11px] leading-relaxed rounded-lg px-2.5 py-1.5 border bg-amber-50 text-amber-900 border-amber-200';
                    hintEl.textContent = 'Email tujuan belum terisi — isi Email Tujuan di atas sebelum klik Kirim Email, atau langsung klik Buka WhatsApp.';
                } else if (!waDigits) {
                    hintEl.className = 'text-[11px] leading-relaxed rounded-lg px-2.5 py-1.5 border bg-slate-100 text-slate-700 border-slate-200';
                    hintEl.textContent = 'No. WhatsApp belum terisi — Anda dapat langsung klik Kirim Email, atau isi No. WA HP (08...) untuk mengaktifkan tombol wa.me.';
                } else {
                    hintEl.className = 'hidden text-[11px] leading-relaxed rounded-lg px-2.5 py-1.5 border';
                    hintEl.textContent = '';
                }
            }
        }

        document.getElementById('btn-lead-send-approved-email').addEventListener('click', async function () {
            const leadId = document.getElementById('ai-lead-id').value;
            const toEmailEl = document.getElementById('ai-lead-to-email');
            const toWaEl = document.getElementById('ai-lead-to-wa');
            const toEmail = toEmailEl ? toEmailEl.value.trim() : '';
            const toWa = toWaEl ? toWaEl.value.trim() : '';
            const subject = document.getElementById('ai-lead-email-subject').value;
            const body = document.getElementById('ai-lead-email-body').value;
            if (!toEmail) {
                showToast('Isi Email Tujuan Klien terlebih dahulu (atau klik Salin Email untuk form website klien).', true);
                if (toEmailEl) { toEmailEl.focus(); }
                return;
            }
            const sendBtn = this;
            sendBtn.disabled = true;
            try {
                const sendRes = await apiPost('lead_send_email', { lead_id: leadId, email: toEmail, whatsapp: toWa, subject: subject, body: body });
                if (sendRes && sendRes.quota) {
                    state.quota = sendRes.quota;
                }
                closeModal('modal-lead-ai');
                await loadBootstrap();
                showToast('Email penawaran berhasil dikirim.');
            } catch (err) {
                showToast(err.message, true);
            } finally {
                sendBtn.disabled = false;
            }
        });

        const btnLeadSaveContact = document.getElementById('btn-lead-save-contact');
        if (btnLeadSaveContact) {
            btnLeadSaveContact.addEventListener('click', async function () {
                const leadId = document.getElementById('ai-lead-id').value;
                const toEmailEl = document.getElementById('ai-lead-to-email');
                const toWaEl = document.getElementById('ai-lead-to-wa');
                const toEmail = toEmailEl ? toEmailEl.value.trim() : '';
                const toWa = toWaEl ? toWaEl.value.trim() : '';
                btnLeadSaveContact.disabled = true;
                try {
                    await apiPost('lead_quick_contact_save', { lead_id: leadId, email: toEmail, whatsapp: toWa });
                    await loadBootstrap();
                    syncAiModalContactState();
                    showToast('Kontak tujuan lead berhasil disimpan.');
                } catch (err) {
                    showToast(err.message, true);
                } finally {
                    btnLeadSaveContact.disabled = false;
                }
            });
        }

        async function openLeadAiModal(leadId, forceRegenerate) {
            showToast(forceRegenerate ? 'Menyusun ulang draf AI (PII Masked)...' : 'Memuat draf & skor AI...');
            const res = await apiPost('lead_score_draft', { lead_id: leadId, force_regenerate: Boolean(forceRegenerate) });
            const d = res.draft;
            const lead = state.leads.find(function (x) { return x.lead_id === leadId; });
            document.getElementById('ai-lead-id').value = leadId;
            document.getElementById('ai-lead-score-banner').innerHTML = '<strong>Skor AI: ' + escapeHtml(d.ai_score) + ' (' + escapeHtml(d.score_numeric) + '/100)</strong> &bull; Engine: <code>' + escapeHtml(d.engine) + '</code><br>'
                + '<span class="text-slate-600">' + escapeHtml((d.score_reasons || []).join(' • ')) + '</span><br>'
                + '<span class="text-[#d9141d] font-semibold">Tip Sales: ' + escapeHtml(d.next_step_tip) + '</span>';
            const cacheBadge = document.getElementById('ai-lead-cache-badge');
            if (cacheBadge) {
                cacheBadge.classList.remove('hidden');
                if (d.cached) {
                    cacheBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold border bg-emerald-50 text-emerald-700 border-emerald-200';
                    cacheBadge.textContent = d.context_stale
                        ? 'Tersimpan DB (0 Token • Data berubah)'
                        : ('Tersimpan DB (0 Token' + (d.generated_at ? ' • ' + d.generated_at : '') + ')');
                } else {
                    cacheBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold border bg-sky-50 text-sky-700 border-sky-200';
                    cacheBadge.textContent = 'Baru Dibuat AI';
                }
            }
            document.getElementById('ai-lead-masked-preview').textContent = d.masked_prompt_preview || '';
            const toEmailEl = document.getElementById('ai-lead-to-email');
            const toWaEl = document.getElementById('ai-lead-to-wa');
            if (toEmailEl) { toEmailEl.value = (d.lead_email !== undefined ? d.lead_email : (lead ? lead.email : '')) || ''; }
            if (toWaEl) { toWaEl.value = (d.lead_whatsapp !== undefined ? d.lead_whatsapp : (lead ? lead.whatsapp : '')) || ''; }
            document.getElementById('ai-lead-email-subject').value = d.email_subject || '';
            document.getElementById('ai-lead-email-body').value = d.email_body || '';
            document.getElementById('ai-lead-wa-draft').value = d.wa_draft || '';
            const helperBox = document.getElementById('ai-lead-contact-helpers');
            if (helperBox && lead) {
                const noteUrlMatch = String(lead.notes || '').match(/https?:\/\/[^\s\)\]]+/i);
                const leadWeb = noteUrlMatch ? noteUrlMatch[0].replace(/[.,;:\)\]]+$/, '') : '';
                const lh = buildContactSearchLinks(lead.company_name || '', leadWeb);
                helperBox.innerHTML = '<span class="text-[10px] font-bold text-slate-500">Bantu cari kontak:</span>'
                    + '<a href="' + escapeHtml(lh.emailUrl) + '" target="_blank" rel="noopener noreferrer" class="px-2 py-1 rounded-lg border bg-amber-50 hover:bg-amber-100 text-amber-900 border-amber-300 text-[10px] font-bold">' + escapeHtml(lh.emailLabel) + ' &rarr;</a>'
                    + '<a href="' + escapeHtml(lh.linkedinUrl) + '" target="_blank" rel="noopener noreferrer" class="px-2 py-1 rounded-lg border bg-sky-50 hover:bg-sky-100 text-sky-900 border-sky-200 text-[10px] font-bold">' + escapeHtml(lh.linkedinLabel) + ' &rarr;</a>';
                helperBox.classList.remove('hidden');
            }
            syncAiModalContactState();
            trackEvent('tkt_mkt_ai_draft', 'leads');
            openModal('modal-lead-ai');
            await loadBootstrap();
        }

        let leadDraftSaveTimer = null;
        function scheduleLeadDraftAutosave() {
            const leadId = document.getElementById('ai-lead-id').value;
            if (!leadId) { return; }
            if (leadDraftSaveTimer) { clearTimeout(leadDraftSaveTimer); }
            leadDraftSaveTimer = setTimeout(function () {
                const subEl = document.getElementById('ai-lead-email-subject');
                const bodyEl = document.getElementById('ai-lead-email-body');
                const waDraftEl = document.getElementById('ai-lead-wa-draft');
                apiPost('lead_draft_save', {
                    lead_id: leadId,
                    email_subject: subEl ? subEl.value : '',
                    email_body: bodyEl ? bodyEl.value : '',
                    wa_draft: waDraftEl ? waDraftEl.value : ''
                }).catch(function () {});
            }, 900);
        }
        ['ai-lead-email-subject', 'ai-lead-email-body', 'ai-lead-wa-draft'].forEach(function (fid) {
            const el = document.getElementById(fid);
            if (el) { el.addEventListener('input', scheduleLeadDraftAutosave); }
        });

        const btnRegenLeadAi = document.getElementById('btn-lead-ai-regenerate');
        if (btnRegenLeadAi) {
            btnRegenLeadAi.addEventListener('click', async function () {
                const leadId = document.getElementById('ai-lead-id').value;
                if (!leadId) { return; }
                btnRegenLeadAi.disabled = true;
                try {
                    await openLeadAiModal(leadId, true);
                } catch (err) {
                    showToast(err.message, true);
                } finally {
                    btnRegenLeadAi.disabled = false;
                }
            });
        }

        const btnLeadQueueOutbound = document.getElementById('btn-lead-queue-outbound');
        if (btnLeadQueueOutbound) {
            btnLeadQueueOutbound.addEventListener('click', async function () {
                const leadId = document.getElementById('ai-lead-id').value;
                const toEmailEl = document.getElementById('ai-lead-to-email');
                const toWaEl = document.getElementById('ai-lead-to-wa');
                const toEmail = toEmailEl ? toEmailEl.value.trim() : '';
                const toWa = toWaEl ? toWaEl.value.trim() : '';
                const subject = document.getElementById('ai-lead-email-subject').value;
                const body = document.getElementById('ai-lead-email-body').value;
                if (!toEmail) {
                    showToast('Isi Email Tujuan Klien terlebih dahulu sebelum menjadwalkan Outbox.', true);
                    if (toEmailEl) { toEmailEl.focus(); }
                    return;
                }
                btnLeadQueueOutbound.disabled = true;
                try {
                    const qRes = await apiPost('lead_queue_outbound', {
                        lead_id: leadId,
                        email: toEmail,
                        whatsapp: toWa,
                        subject: subject,
                        body: body
                    });
                    if (qRes && qRes.prospect && qRes.prospect.prospect_id) {
                        state.highlightOutboundId = qRes.prospect.prospect_id;
                        const toolsGrp = document.getElementById('sidebar-tools-group');
                        if (toolsGrp) { toolsGrp.open = true; }
                    }
                    closeModal('modal-lead-ai');
                    await loadBootstrap();
                    showToast('Masuk ke Outbox & Antrean Terjadwal!');
                } catch (err) {
                    showToast(err.message, true);
                } finally {
                    btnLeadQueueOutbound.disabled = false;
                }
            });
        }

        const aiLeadOpenWaBtn = document.getElementById('btn-lead-open-wa');
        if (aiLeadOpenWaBtn) {
            aiLeadOpenWaBtn.addEventListener('click', function (e) {
                if (this.dataset.waReady !== '1') {
                    e.preventDefault();
                    showToast('Isi No. WhatsApp tujuan terlebih dahulu (misal 0812...) sebelum membuka wa.me.', true);
                    const waEl = document.getElementById('ai-lead-to-wa');
                    if (waEl) { waEl.focus(); }
                    return;
                }
                const leadId = document.getElementById('ai-lead-id').value;
                const waEl = document.getElementById('ai-lead-to-wa');
                const waDraftEl = document.getElementById('ai-lead-wa-draft');
                const toWa = waEl ? waEl.value.trim() : '';
                apiPost('lead_log_wa_outreach', {
                    lead_id: leadId,
                    whatsapp: toWa,
                    wa_draft: waDraftEl ? waDraftEl.value : ''
                }).then(function () {
                    return loadBootstrap();
                }).catch(function () {});
            });
        }

        ['ai-lead-to-email', 'ai-lead-to-wa', 'ai-lead-wa-draft'].forEach(function (elId) {
            const el = document.getElementById(elId);
            if (el) {
                el.addEventListener('input', syncAiModalContactState);
            }
        });

        document.getElementById('btn-open-add-outbound').addEventListener('click', function () {
            document.getElementById('outbound-form').reset();
            document.getElementById('out-id').value = '';
            openModal('modal-outbound');
        });

        document.getElementById('outbound-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                await apiPost('outbound_save', {
                    prospect_id: document.getElementById('out-id').value,
                    segment: document.getElementById('out-segment').value,
                    company_name: document.getElementById('out-company').value,
                    pic_name: document.getElementById('out-pic').value,
                    pic_role: document.getElementById('out-role').value,
                    email: document.getElementById('out-email').value,
                    whatsapp: document.getElementById('out-wa').value,
                    trigger_signal: document.getElementById('out-trigger').value
                });
                closeModal('modal-outbound');
                await loadBootstrap();
                showToast('Target outbound disimpan.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        document.getElementById('btn-outbound-send-approved').addEventListener('click', async function () {
            try {
                await apiPost('outbound_send_approved', {
                    prospect_id: document.getElementById('rev-out-id').value,
                    subject: document.getElementById('rev-out-subject').value,
                    body: document.getElementById('rev-out-body').value
                });
                closeModal('modal-outbound-review');
                trackEvent('tkt_mkt_outbound_sent', 'outbound');
                await loadBootstrap();
                showToast('Email Outbox berhasil dikirim.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        const btnOutSchedule = document.getElementById('btn-outbound-schedule');
        if (btnOutSchedule) {
            btnOutSchedule.addEventListener('click', async function () {
                try {
                    await apiPost('outbound_send_approved', {
                        prospect_id: document.getElementById('rev-out-id').value,
                        subject: document.getElementById('rev-out-subject').value,
                        body: document.getElementById('rev-out-body').value,
                        schedule_only: true
                    });
                    closeModal('modal-outbound-review');
                    await loadBootstrap();
                    showToast('Email dijadwalkan ke Antrean Outbox.');
                } catch (err) {
                    showToast(err.message, true);
                }
            });
        }

        const btnOutRegen = document.getElementById('btn-outbound-regen-draft');
        if (btnOutRegen) {
            btnOutRegen.addEventListener('click', async function () {
                const pid = document.getElementById('rev-out-id').value;
                if (!pid) { return; }
                btnOutRegen.disabled = true;
                try {
                    const res = await apiPost('outbound_generate_draft', { prospect_id: pid, force_regenerate: true });
                    document.getElementById('rev-out-subject').value = res.draft.subject || '';
                    document.getElementById('rev-out-body').value = res.draft.body || '';
                    const b = document.getElementById('rev-out-cache-badge');
                    if (b) {
                        b.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold border bg-sky-50 text-sky-700 border-sky-200';
                        b.textContent = 'Baru Dibuat AI';
                    }
                    await loadBootstrap();
                    showToast('Draf outbound baru berhasil dibuat.');
                } catch (err) {
                    showToast(err.message, true);
                } finally {
                    btnOutRegen.disabled = false;
                }
            });
        }

        const btnOutProcessQueue = document.getElementById('btn-outbound-process-queue');
        if (btnOutProcessQueue) {
            btnOutProcessQueue.addEventListener('click', async function () {
                btnOutProcessQueue.disabled = true;
                try {
                    const res = await apiPost('outbound_process_queue', {});
                    await loadBootstrap();
                    if ((res.processed || 0) === 0) {
                        showToast('Tidak ada antrean email berstatus Scheduled saat ini.');
                    } else {
                        showToast('Antrean diproses: ' + (res.sent || 0) + ' terkirim, ' + (res.failed || 0) + ' gagal.');
                    }
                } catch (err) {
                    showToast(err.message, true);
                } finally {
                    btnOutProcessQueue.disabled = false;
                }
            });
        }

        document.getElementById('btn-load-pricing-starter').addEventListener('click', async function () {
            try {
                await apiPost('pricing_load_starter', {});
                await loadBootstrap();
                showToast('Template kategori standar (Rp 0) berhasil dimuat.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        document.getElementById('btn-open-add-pricing').addEventListener('click', function () {
            document.getElementById('pricing-form').reset();
            document.getElementById('prc-code').readOnly = false;
            openModal('modal-pricing');
        });

        document.getElementById('pricing-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                await apiPost('pricing_save', {
                    item_code: document.getElementById('prc-code').value,
                    item_name: document.getElementById('prc-name').value,
                    category: document.getElementById('prc-category').value,
                    unit: document.getElementById('prc-unit').value,
                    min_price_idr: Number(document.getElementById('prc-min').value || 0),
                    max_price_idr: Number(document.getElementById('prc-max').value || 0),
                    spec_notes: document.getElementById('prc-notes').value,
                    is_active: true
                });
                closeModal('modal-pricing');
                await loadBootstrap();
                showToast('Item Master Harga disimpan.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        document.getElementById('btn-run-internal-estimate').addEventListener('click', async function () {
            const quantities = {};
            document.querySelectorAll('[data-est-code]').forEach(function (inp) {
                const qty = parseInt(inp.value, 10) || 0;
                if (qty > 0) {
                    quantities[inp.getAttribute('data-est-code')] = qty;
                }
            });
            try {
                const res = await apiPost('estimate_calculate', { quantities: quantities });
                const box = document.getElementById('estimator-result-box');
                const rangeText = document.getElementById('estimator-range-text');
                const bdList = document.getElementById('estimator-breakdown-list');
                box.classList.remove('hidden');
                rangeText.textContent = formatIdr(res.total_min_idr) + ' — ' + formatIdr(res.total_max_idr);
                bdList.innerHTML = (res.breakdown || []).map(function (b) {
                    return '<li>&bull; ' + escapeHtml(b.item_name) + ' (' + b.qty + ' ' + escapeHtml(b.unit) + '): ' + escapeHtml(formatIdr(b.sub_min) + ' - ' + formatIdr(b.sub_max)) + '</li>';
                }).join('') || '<li>Pilih minimal 1 kuantitas item di atas.</li>';
                if (res.has_zero_price) {
                    showToast('Catatan: sebagian item masih bernilai Rp 0 di Master Harga.');
                }
            } catch (err) {
                showToast(err.message, true);
            }
        });

        document.getElementById('casestudy-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            showToast('Menyusun studi kasus & proposal dengan AI...');
            try {
                const res = await apiPost('casestudy_generate', {
                    project_title: document.getElementById('cs-title').value,
                    industry: document.getElementById('cs-industry').value,
                    points_count: document.getElementById('cs-points').value,
                    problem_summary: document.getElementById('cs-problem').value,
                    test_result: document.getElementById('cs-test').value
                });
                state.selectedCaseId = res.item.case_id;
                document.getElementById('casestudy-form').reset();
                trackEvent('tkt_mkt_casestudy_generated', 'casestudy');
                await loadBootstrap();
                showToast('Studi kasus & proposal AI berhasil dibuat.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        document.getElementById('btn-print-casestudy').addEventListener('click', function () {
            window.print();
        });

        document.getElementById('business-profile-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                await apiPost('business_save', {
                    company_name: document.getElementById('biz-company').value,
                    brand_short: document.getElementById('biz-short').value,
                    official_email: document.getElementById('biz-email').value,
                    official_whatsapp: document.getElementById('biz-wa').value,
                    services_summary: document.getElementById('biz-services').value,
                    value_proposition: document.getElementById('biz-value').value
                });
                await loadBootstrap();
                showToast('Profil bisnis modular diperbarui.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        document.getElementById('integrations-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                await apiPost('integrations_save', {
                    telegram_bot_token: document.getElementById('int-tg-token').value,
                    telegram_chat_id: document.getElementById('int-tg-chat').value,
                    gdrive_folder_url: document.getElementById('int-gdrive-folder') ? document.getElementById('int-gdrive-folder').value : '',
                    gsheet_url: document.getElementById('int-gsheet-url') ? document.getElementById('int-gsheet-url').value : '',
                    gas_webhook_url: document.getElementById('int-gas-url').value,
                    gas_shared_secret: document.getElementById('int-gas-secret').value,
                    tavily_api_key: document.getElementById('int-tavily-key') ? document.getElementById('int-tavily-key').value : '',
                    serper_api_key: document.getElementById('int-serper-key') ? document.getElementById('int-serper-key').value : '',
                    cron_secret: document.getElementById('int-cron-secret') ? document.getElementById('int-cron-secret').value : '',
                    outbound_daily_limit: Number(document.getElementById('int-daily-limit').value || 25)
                });
                document.getElementById('int-tg-token').value = '';
                document.getElementById('int-gas-secret').value = '';
                if (document.getElementById('int-tavily-key')) { document.getElementById('int-tavily-key').value = ''; }
                if (document.getElementById('int-serper-key')) { document.getElementById('int-serper-key').value = ''; }
                if (document.getElementById('int-cron-secret')) { document.getElementById('int-cron-secret').value = ''; }
                await loadBootstrap();
                showToast('Pengaturan integrasi disimpan.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        const btnTestReminders = document.getElementById('btn-test-reminders');
        if (btnTestReminders) {
            btnTestReminders.addEventListener('click', async function () {
                btnTestReminders.disabled = true;
                try {
                    const res = await apiPost('reminders_test_dispatch', {});
                    showToast('Pengingat diproses: ' + (res.due_count || 0) + ' item, ' + (res.emails_sent || 0) + ' email terkirim.');
                } catch (err) {
                    showToast(err.message, true);
                } finally {
                    btnTestReminders.disabled = false;
                }
            });
        }

        document.getElementById('btn-test-telegram').addEventListener('click', async function () {
            try {
                await apiPost('test_telegram', {});
                showToast('Pesan uji Telegram terkirim!');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        document.getElementById('header-sync-gas-btn').addEventListener('click', async function () {
            try {
                await apiPost('sync_gas', {});
                showToast('Snapshot berhasil disinkronkan ke Google Apps Script.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        document.getElementById('user-add-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                const roleEl = document.getElementById('new-user-role');
                const emailEl = document.getElementById('new-user-email');
                const selectedScopes = Array.from(document.querySelectorAll('input[name="new_user_scopes"]:checked')).map(function (el) { return el.value; });
                await apiPost('user_save', {
                    full_name: document.getElementById('new-user-name').value,
                    username: document.getElementById('new-user-username').value,
                    email: emailEl ? emailEl.value.trim() : '',
                    password: document.getElementById('new-user-password').value,
                    role: roleEl ? roleEl.value : 'staff',
                    scopes: selectedScopes
                });
                document.getElementById('user-add-form').reset();
                await loadBootstrap();
                showToast('Anggota baru berhasil ditambahkan.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        const smtpModeSel = document.getElementById('sec-smtp-mode');
        if (smtpModeSel) {
            smtpModeSel.addEventListener('change', function () {
                const box = document.getElementById('sec-smtp-custom-box');
                if (box) { box.classList.toggle('hidden', this.value !== 'custom'); }
            });
        }
        const btnPresetGmail = document.getElementById('btn-smtp-preset-gmail');
        if (btnPresetGmail) {
            btnPresetGmail.addEventListener('click', function () {
                document.getElementById('sec-smtp-host').value = 'smtp.gmail.com';
                document.getElementById('sec-smtp-port').value = '587';
                document.getElementById('sec-smtp-enc').value = 'tls';
                const u = document.getElementById('sec-smtp-user');
                const em = document.getElementById('sec-email');
                if (u) {
                    u.removeAttribute('readonly');
                    if (!u.value && em && em.value) { u.value = em.value; }
                }
            });
        }
        const btnPresetCpanel = document.getElementById('btn-smtp-preset-cpanel');
        if (btnPresetCpanel) {
            btnPresetCpanel.addEventListener('click', function () {
                document.getElementById('sec-smtp-host').value = 'mail.teknotama.com';
                document.getElementById('sec-smtp-port').value = '465';
                document.getElementById('sec-smtp-enc').value = 'ssl';
                const u = document.getElementById('sec-smtp-user');
                if (u) { u.removeAttribute('readonly'); }
            });
        }
        const btnSmtpTest = document.getElementById('btn-account-smtp-test');
        if (btnSmtpTest) {
            btnSmtpTest.addEventListener('click', async function () {
                btnSmtpTest.disabled = true;
                try {
                    const res = await apiPost('account_smtp_test', {
                        to_email: (document.getElementById('sec-email').value || '').trim()
                    });
                    showToast('Email tes berhasil dikirim via ' + (res.transport === 'custom_smtp' ? 'SMTP Akun Anda!' : '@teknotama.com'));
                } catch (err) {
                    showToast(err.message, true);
                } finally {
                    btnSmtpTest.disabled = false;
                }
            });
        }

        const headerRemBtn = document.getElementById('header-reminder-btn');
        if (headerRemBtn) {
            headerRemBtn.addEventListener('click', function () {
                renderReminders();
                openModal('modal-reminders');
            });
        }
        const btnRemMine = document.getElementById('btn-rem-filter-mine');
        const btnRemAll = document.getElementById('btn-rem-filter-all');
        if (btnRemMine) {
            btnRemMine.addEventListener('click', function () { state.reminderFilter = 'mine'; renderReminders(); });
        }
        if (btnRemAll) {
            btnRemAll.addEventListener('click', function () { state.reminderFilter = 'all'; renderReminders(); });
        }
        const btnBrowserNotif = document.getElementById('btn-enable-browser-notif');
        if (btnBrowserNotif) {
            btnBrowserNotif.addEventListener('click', async function () {
                if (!window.Notification) {
                    showToast('Browser ini tidak mendukung Web Notification.', true);
                    return;
                }
                const perm = await Notification.requestPermission();
                showToast(perm === 'granted' ? 'Notifikasi browser diaktifkan untuk pengingat harian.' : 'Izin notifikasi belum diberikan di browser.', perm !== 'granted');
            });
        }

        const secForm = document.getElementById('account-security-form');
        if (secForm) {
            secForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                const emailVal = (document.getElementById('sec-email').value || '').trim();
                const curPass = document.getElementById('sec-cur-pass').value || '';
                const newPass = document.getElementById('sec-new-pass').value || '';
                const confPass = document.getElementById('sec-conf-pass').value || '';
                if (newPass || confPass) {
                    if (!curPass) {
                        showToast('Masukkan password saat ini untuk mengganti password.', true);
                        return;
                    }
                    if (newPass.length < 8) {
                        showToast('Password baru minimal 8 karakter.', true);
                        return;
                    }
                    if (newPass !== confPass) {
                        showToast('Konfirmasi password baru tidak cocok.', true);
                        return;
                    }
                }
                try {
                    const payload = {
                        email: emailVal,
                        phone_wa: document.getElementById('sec-phone-wa') ? document.getElementById('sec-phone-wa').value.trim() : '',
                        job_title: document.getElementById('sec-job-title') ? document.getElementById('sec-job-title').value.trim() : '',
                        email_signature: document.getElementById('sec-signature') ? document.getElementById('sec-signature').value : '',
                        smtp_mode: document.getElementById('sec-smtp-mode') ? document.getElementById('sec-smtp-mode').value : 'system',
                        smtp_host: document.getElementById('sec-smtp-host') ? document.getElementById('sec-smtp-host').value.trim() : '',
                        smtp_port: document.getElementById('sec-smtp-port') ? Number(document.getElementById('sec-smtp-port').value || 587) : 587,
                        smtp_encryption: document.getElementById('sec-smtp-enc') ? document.getElementById('sec-smtp-enc').value : 'tls',
                        smtp_user: document.getElementById('sec-smtp-user') ? document.getElementById('sec-smtp-user').value.trim() : '',
                        smtp_password: document.getElementById('sec-smtp-pass') ? document.getElementById('sec-smtp-pass').value : '',
                        current_password: curPass,
                        new_password: newPass
                    };
                    const res = await apiPost('account_security_save', payload);
                    document.getElementById('sec-cur-pass').value = '';
                    document.getElementById('sec-new-pass').value = '';
                    document.getElementById('sec-conf-pass').value = '';
                    if (document.getElementById('sec-smtp-pass')) { document.getElementById('sec-smtp-pass').value = ''; }
                    await loadBootstrap();
                    showToast(res && res.password_changed ? 'Profil pengirim & password berhasil diperbarui.' : 'Profil pengirim, SMTP & keamanan akun disimpan.');
                } catch (err) {
                    showToast(err.message, true);
                }
            });
        }

        const urForm = document.getElementById('user-reset-form');
        if (urForm) {
            urForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                const uid = document.getElementById('ur-user-id').value || '';
                const newPass = document.getElementById('ur-new-pass').value || '';
                try {
                    await apiPost('user_reset_password', {
                        user_id: uid,
                        new_password: newPass
                    });
                    closeModal('modal-user-reset');
                    urForm.reset();
                    await loadBootstrap();
                    showToast('Password anggota berhasil direset.');
                } catch (err) {
                    showToast(err.message, true);
                }
            });
        }

        const ueForm = document.getElementById('user-email-form');
        if (ueForm) {
            ueForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                const uid = document.getElementById('ue-user-id').value || '';
                const emailVal = (document.getElementById('ue-email').value || '').trim();
                try {
                    await apiPost('user_update_email', {
                        user_id: uid,
                        email: emailVal
                    });
                    closeModal('modal-user-email');
                    await loadBootstrap();
                    showToast(emailVal ? 'Email pemulihan anggota disimpan.' : 'Email pemulihan anggota dikosongkan.');
                } catch (err) {
                    showToast(err.message, true);
                }
            });
        }

        document.body.addEventListener('change', async function (e) {
            const sel = e.target.closest('select[data-action="user-role"]');
            if (!sel) {
                return;
            }
            const uid = sel.getAttribute('data-id') || '';
            const newRole = sel.value || 'staff';
            try {
                await apiPost('user_update_role', { user_id: uid, role: newRole });
                await loadBootstrap();
                const rLabel = (ROLE_LABEL_MAP[newRole] && ROLE_LABEL_MAP[newRole].text) || newRole;
                showToast('Peran anggota diperbarui ke ' + rLabel + '.');
            } catch (err) {
                await loadBootstrap();
                showToast(err.message, true);
            }
        });

        document.getElementById('research-search').addEventListener('input', renderResearch);

        const btnModeDesk = document.getElementById('btn-res-mode-desk');
        const btnModeDisc = document.getElementById('btn-res-mode-discover');
        if (btnModeDesk) {
            btnModeDesk.addEventListener('click', function () {
                setResearchMode('desk');
            });
        }
        if (btnModeDisc) {
            btnModeDisc.addEventListener('click', function () {
                setResearchMode('discover', state.discoverSubTab || 'sector');
            });
        }
        ['sector', 'signals', 'manual'].forEach(function (stKey) {
            const tabBtn = document.getElementById('btn-disc-tab-' + stKey);
            if (tabBtn) {
                tabBtn.addEventListener('click', function () {
                    setResearchMode('discover', stKey);
                });
            }
        });

        const sigFiltersBox = document.getElementById('rss-signal-filters');
        if (sigFiltersBox) {
            sigFiltersBox.addEventListener('click', function (e) {
                const fb = e.target.closest('[data-sig-filter]');
                if (!fb) { return; }
                state.signalFilter = fb.getAttribute('data-sig-filter') || 'company';
                renderResearch();
            });
        }

        const prospForm = document.getElementById('prospector-search-form');
        if (prospForm) {
            prospForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                const btn = document.getElementById('btn-prospector-search');
                const restoreBtn = setBtnLoading(btn, 'Mencari perusahaan...');
                try {
                    const regionEl = document.getElementById('prospector-region');
                    const intentEl = document.getElementById('prospector-intent');
                    const kwEl = document.getElementById('prospector-keyword');
                    const forceEl = document.getElementById('prospector-force-refresh');
                    const res = await apiPost('research_prospector_search', {
                        sector: state.prospectorSelectedSector || 'manufacturing',
                        region: regionEl ? regionEl.value : 'Cikarang',
                        intent: intentEl ? intentEl.value : 'active_companies',
                        custom_keyword: kwEl ? kwEl.value.trim() : '',
                        force_refresh: Boolean(forceEl && forceEl.checked)
                    });
                    state.prospectorResults = res;
                    if (res.quota) { state.searchQuota = res.quota; }
                    if (forceEl) { forceEl.checked = false; }
                    renderProspector();
                    if (!res.api_ready) {
                        showToast('API Key pencarian belum dipasang — gunakan tombol Buka Pencarian Google Terkurasi.');
                    } else {
                        showToast('Ditemukan ' + (res.items ? res.items.length : 0) + ' kandidat' + (res.from_cache ? ' (dari cache 24 jam, 0 kredit).' : '.'));
                    }
                } catch (err) {
                    showToast(err.message, true);
                } finally {
                    restoreBtn();
                }
            });
        }

        const btnProspImportTop = document.getElementById('btn-prospector-import-top');
        if (btnProspImportTop) {
            btnProspImportTop.addEventListener('click', async function () {
                const items = (state.prospectorResults && Array.isArray(state.prospectorResults.items)) ? state.prospectorResults.items : [];
                const topNew = items.filter(function (it) { return !it.collision || it.collision.status === 'new'; }).slice(0, 3);
                if (topNew.length === 0) {
                    showToast('Semua kandidat sudah ada di Meja Kerja atau Pipeline.', true);
                    return;
                }
                const restoreBtn = setBtnLoading(btnProspImportTop, 'Mengimpor & cek kontak...');
                try {
                    const res = await apiPost('research_prospector_import', { items: topNew });
                    if (res.first_research_id) {
                        state.selectedResearchId = res.first_research_id;
                    }
                    state.researchMode = 'desk';
                    await loadBootstrap();
                    showToast(res.imported_count + ' perusahaan masuk Meja Kerja & kontaknya dicek.');
                } catch (err) {
                    showToast(err.message, true);
                } finally {
                    restoreBtn();
                }
            });
        }

        document.getElementById('research-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = document.getElementById('btn-run-research');
            const restoreBtn = setBtnLoading(btn, 'Memindai situs & analisa AI...');
            showToast('Memindai situs publik & menyusun analisa ICP AI...');
            try {
                const res = await apiPost('research_analyze', {
                    company_name: document.getElementById('res-company').value,
                    industry: document.getElementById('res-industry').value,
                    entity_level: document.getElementById('res-entity-level') ? document.getElementById('res-entity-level').value : 'subsidiary',
                    website_url: document.getElementById('res-url').value,
                    notes: document.getElementById('res-notes').value
                });
                state.selectedResearchId = res.item.research_id;
                state.researchMode = 'desk';
                document.getElementById('research-form').reset();
                trackEvent('tkt_mkt_research_analyze', 'research');
                await loadBootstrap();
                showToast(res.needs_confirmation ? 'Kandidat website ditemukan — konfirmasi kecocokan di Meja Kerja sebelum dikunci.' : 'Riset & analisa company profile selesai.');
            } catch (err) {
                showToast(err.message, true);
            } finally {
                restoreBtn();
            }
        });

        document.getElementById('btn-research-batch').addEventListener('click', async function () {
            const raw = document.getElementById('res-batch-text').value || '';
            const rows = raw.split(/\r?\n/).map(function (line) {
                const parts = line.split(',').map(function (p) { return p.trim(); });
                if (!parts[0] && !parts[1]) { return null; }
                return { company_name: parts[0] || '', website_url: parts[1] || '', industry: parts[2] || '' };
            }).filter(Boolean);
            if (rows.length === 0) {
                showToast('Masukkan minimal 1 baris (Nama, URL, Industri).', true);
                return;
            }
            const btn = document.getElementById('btn-research-batch');
            const restoreBtn = setBtnLoading(btn, 'Memasukkan ke antrean...');
            try {
                const res = await apiPost('research_batch_import', { rows: rows });
                document.getElementById('res-batch-text').value = '';
                state.researchMode = 'desk';
                await loadBootstrap();
                showToast(res.added + ' perusahaan ditambahkan ke Meja Kerja Calon Klien.');
            } catch (err) {
                showToast(err.message, true);
            } finally {
                restoreBtn();
            }
        });

        document.getElementById('rss-feed-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                await apiPost('rss_feed_save', {
                    label: document.getElementById('rss-label').value,
                    feed_url: document.getElementById('rss-url').value,
                    keywords: document.getElementById('rss-keywords').value
                });
                document.getElementById('rss-feed-form').reset();
                await loadBootstrap();
                showToast('Feed RSS Radar ditambahkan.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        const btnRssDiscover = document.getElementById('btn-rss-auto-discover');
        if (btnRssDiscover) {
            btnRssDiscover.addEventListener('click', async function () {
                const restoreBtn = setBtnLoading(btnRssDiscover, 'Memindai sumber berita...');
                showToast('Memindai seluruh sumber berita B2B Indonesia secara paralel...');
                try {
                    // Opsi A: segarkan daftar berita tanpa mengubah Meja Kerja diam-diam
                    const res = await apiPost('rss_scan_now', { auto_discover: false });
                    await loadBootstrap();
                    showToast('Radar diperbarui: ' + (res.new_count || 0) + ' berita baru (' + (res.company_signals_count || 0) + ' punya target perusahaan) dari ' + (res.feeds_scanned || 0) + ' sumber.');
                } catch (err) {
                    showToast(err.message, true);
                } finally {
                    restoreBtn();
                }
            });
        }

        const btnRssPresets = document.getElementById('btn-rss-presets');
        if (btnRssPresets) {
            btnRssPresets.addEventListener('click', async function () {
                const restoreBtn = setBtnLoading(btnRssPresets, 'Memuat sumber...');
                try {
                    const res = await apiPost('rss_load_presets', {});
                    await loadBootstrap();
                    showToast(res.added > 0 ? (res.added + ' sumber berita B2B Indonesia ditambahkan (total ' + (res.total_feeds || 10) + ').') : 'Seluruh 10 sumber berita B2B Indonesia sudah aktif.');
                } catch (err) {
                    showToast(err.message, true);
                } finally {
                    restoreBtn();
                }
            });
        }

        document.getElementById('funnel-traffic-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                await apiPost('funnel_traffic_save', {
                    web_visits: Number(document.getElementById('fn-web-visits').value || 0),
                    boq_calculator_uses: Number(document.getElementById('fn-boq-uses').value || 0),
                    period_label: document.getElementById('fn-period').value
                });
                await loadBootstrap();
                showToast('Metrik TOFU diperbarui.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        document.getElementById('btn-run-funnel-coach').addEventListener('click', async function () {
            const outBox = document.getElementById('funnel-coach-output');
            const alreadyHad = Boolean(state.funnelCoach && state.funnelCoach.advice);
            if (outBox) { outBox.innerHTML = '<p class="text-slate-400">Menganalisa metrik funnel...</p>'; }
            try {
                const res = await apiPost('funnel_ai_coach', { force_regenerate: alreadyHad });
                state.funnelCoach = res.coach;
                renderFunnel();
                showToast(res.coach && res.coach.cached ? 'Dimuat dari database tersimpan (0 token).' : 'Analisa AI Funnel selesai & disimpan.');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        document.body.addEventListener('submit', async function (e) {
            const urlForm = e.target.closest('#res-detail-url-form');
            if (!urlForm) {
                return;
            }
            e.preventDefault();
            const rid = urlForm.getAttribute('data-id') || '';
            const urlInp = document.getElementById('res-detail-url-input');
            const newUrl = urlInp ? urlInp.value.trim() : '';
            if (!newUrl) {
                showToast('Masukkan alamat website resmi perusahaan terlebih dahulu.', true);
                if (urlInp) { urlInp.focus(); }
                return;
            }
            const subBtn = urlForm.querySelector('button[type="submit"]');
            const restoreBtn = setBtnLoading(subBtn, 'Memindai web...');
            showToast('Memindai website perusahaan & memperbarui kontak...');
            try {
                await apiPost('research_analyze', { research_id: rid, website_url: newUrl });
                await loadBootstrap();
                showToast('Website perusahaan selesai dipindai & dianalisa.');
            } catch (err) {
                showToast(err.message, true);
            } finally {
                restoreBtn();
            }
        });

        // Delegasi tombol dinamis di tabel & daftar
        document.body.addEventListener('click', async function (e) {
            const btn = e.target.closest('[data-action]');
            if (!btn) {
                return;
            }
            const action = btn.getAttribute('data-action');
            const id = btn.getAttribute('data-id') || '';
            const code = btn.getAttribute('data-code') || '';
            const docId = btn.getAttribute('data-doc') || '';

            try {
                if (action === 'lead-detail') {
                    openSiteDetailModal(id);
                } else if (action === 'ws-preview-drive') {
                    openWorkspacePreviewModal('drive');
                } else if (action === 'ws-preview-sheet') {
                    openWorkspacePreviewModal('sheet');
                } else if (action === 'doc-preview') {
                    openMediaPreviewModal(id, docId);
                } else if (action === 'doc-delete') {
                    await apiPost('doc_delete', { lead_id: id, doc_id: docId });
                    await loadBootstrap();
                    showToast('Dokumentasi dipindahkan ke Kotak Sampah (dapat dipulihkan).');
                } else if (action === 'lead-edit') {
                    const l = state.leads.find(function (x) { return x.lead_id === id; });
                    if (!l) { return; }
                    populateLeadEditModal(l);
                    openModal('modal-lead');
                } else if (action === 'lead-delete') {
                    await apiPost('lead_delete', { lead_id: id });
                    await loadBootstrap();
                    showToast('Lead/Site dipindahkan ke Kotak Sampah (dapat dipulihkan).');
                } else if (action === 'trash-open') {
                    renderTrash();
                    openModal('modal-trash');
                } else if (action === 'trash-restore') {
                    await apiPost('trash_restore', { trash_id: id });
                    await loadBootstrap();
                    showToast('Item berhasil dipulihkan dari Kotak Sampah.');
                } else if (action === 'trash-purge') {
                    const targetName = btn.getAttribute('data-name') || id;
                    if (!window.confirm('Yakin hapus permanen "' + targetName + '"? File lampiran terkait tidak dapat dikembalikan lagi.')) {
                        return;
                    }
                    await apiPost('trash_purge', { trash_id: id });
                    await loadBootstrap();
                    showToast('Item dihapus permanen dari Kotak Sampah.');
                } else if (action === 'lead-ai') {
                    closeModal('modal-reminders');
                    await openLeadAiModal(id, false);
                } else if (action === 'rem-wa') {
                    apiPost('lead_log_wa_outreach', { lead_id: id }).then(function () {
                        return loadBootstrap();
                    }).catch(function () {});
                    showToast('Membuka WhatsApp & mencatat status follow-up.');
                } else if (action === 'rem-snooze') {
                    await apiPost('lead_snooze_followup', { lead_id: id, days: 2 });
                    await loadBootstrap();
                    showToast('Jadwal follow-up ditunda +2 hari.');
                } else if (action === 'out-ai') {
                    showToast('Memuat draf Outbox...');
                    const res = await apiPost('outbound_generate_draft', { prospect_id: id });
                    await loadBootstrap();
                    document.getElementById('rev-out-id').value = id;
                    document.getElementById('rev-out-subject').value = res.draft.subject || '';
                    document.getElementById('rev-out-body').value = res.draft.body || '';
                    const b = document.getElementById('rev-out-cache-badge');
                    if (b) {
                        b.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold border ' + (res.draft.cached ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-sky-50 text-sky-700 border-sky-200');
                        b.textContent = res.draft.cached ? 'Tersimpan DB (0 Token)' : 'Baru Dibuat AI';
                    }
                    openModal('modal-outbound-review');
                } else if (action === 'out-review') {
                    const o = state.outbound.find(function (x) { return x.prospect_id === id; });
                    if (!o) { return; }
                    document.getElementById('rev-out-id').value = o.prospect_id;
                    document.getElementById('rev-out-subject').value = o.ai_draft_subject || '';
                    document.getElementById('rev-out-body').value = o.ai_draft_body || '';
                    const b = document.getElementById('rev-out-cache-badge');
                    if (b) {
                        b.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold border bg-emerald-50 text-emerald-700 border-emerald-200';
                        b.textContent = 'Tersimpan DB (0 Token)';
                    }
                    openModal('modal-outbound-review');
                } else if (action === 'out-delete') {
                    await apiPost('outbound_delete', { prospect_id: id });
                    await loadBootstrap();
                    showToast('Target outbound dihapus.');
                } else if (action === 'prc-edit') {
                    const p = state.pricing.find(function (x) { return x.item_code === code; });
                    if (!p) { return; }
                    document.getElementById('prc-code').value = p.item_code;
                    document.getElementById('prc-code').readOnly = true;
                    document.getElementById('prc-unit').value = p.unit;
                    document.getElementById('prc-name').value = p.item_name;
                    document.getElementById('prc-category').value = p.category;
                    document.getElementById('prc-min').value = p.min_price_idr;
                    document.getElementById('prc-max').value = p.max_price_idr;
                    document.getElementById('prc-notes').value = p.spec_notes || '';
                    openModal('modal-pricing');
                } else if (action === 'prc-delete') {
                    await apiPost('pricing_delete', { item_code: code });
                    await loadBootstrap();
                    showToast('Item harga dihapus.');
                } else if (action === 'cs-select') {
                    state.selectedCaseId = id;
                    renderCaseStudies();
                } else if (action === 'cs-delete') {
                    await apiPost('casestudy_delete', { case_id: id });
                    if (state.selectedCaseId === id) {
                        state.selectedCaseId = '';
                    }
                    await loadBootstrap();
                    showToast('Studi kasus dihapus.');
                } else if (action === 'copy-text') {
                    const target = document.getElementById(btn.getAttribute('data-target'));
                    if (target) {
                        const rawText = typeof target.value === 'string' ? target.value : target.textContent;
                        if (!rawText || !rawText.trim()) {
                            showToast('Belum ada teks untuk disalin.', true);
                        } else if (navigator.clipboard) {
                            await navigator.clipboard.writeText(rawText);
                            showToast('Teks berhasil disalin ke clipboard.');
                        }
                    }
                } else if (action === 'user-reset-pass') {
                    const targetName = btn.getAttribute('data-name') || id;
                    const uidEl = document.getElementById('ur-user-id');
                    const lblEl = document.getElementById('ur-user-label');
                    const passEl = document.getElementById('ur-new-pass');
                    if (uidEl) { uidEl.value = id; }
                    if (lblEl) { lblEl.textContent = 'Setel password baru sementara untuk ' + targetName + '.'; }
                    if (passEl) {
                        passEl.type = 'password';
                        passEl.value = '';
                        passEl.setAttribute('readonly', 'readonly');
                    }
                    const tog = document.querySelector('#modal-user-reset [data-toggle-pw="ur-new-pass"]');
                    if (tog) { tog.textContent = 'Lihat'; }
                    openModal('modal-user-reset');
                } else if (action === 'gen-reset-pass') {
                    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
                    let gen = '';
                    const rnd = new Uint32Array(12);
                    window.crypto.getRandomValues(rnd);
                    for (let gi = 0; gi < rnd.length; gi++) {
                        gen += chars[rnd[gi] % chars.length];
                    }
                    const passEl = document.getElementById('ur-new-pass');
                    if (passEl) {
                        passEl.removeAttribute('readonly');
                        passEl.type = 'text';
                        passEl.value = gen;
                    }
                    const tog = document.querySelector('#modal-user-reset [data-toggle-pw="ur-new-pass"]');
                    if (tog) { tog.textContent = 'Tutup'; }
                    showToast('Password acak dibuat. Klik Salin lalu Simpan.');
                } else if (action === 'user-edit-email') {
                    const targetName = btn.getAttribute('data-name') || id;
                    const curEmail = btn.getAttribute('data-email') || '';
                    const uidEl = document.getElementById('ue-user-id');
                    const lblEl = document.getElementById('ue-user-label');
                    const emailEl = document.getElementById('ue-email');
                    if (uidEl) { uidEl.value = id; }
                    if (lblEl) { lblEl.textContent = 'Atur email pemulihan OTP Lupa Password untuk ' + targetName + '.'; }
                    if (emailEl) {
                        emailEl.value = curEmail;
                        emailEl.setAttribute('readonly', 'readonly');
                    }
                    openModal('modal-user-email');
                } else if (action === 'user-toggle') {
                    await apiPost('user_toggle', { user_id: id });
                    await loadBootstrap();
                    showToast('Status pengguna diperbarui.');
                } else if (action === 'user-delete') {
                    const targetName = btn.getAttribute('data-name') || id;
                    if (!window.confirm('Yakin hapus permanen akun anggota "' + targetName + '"?')) {
                        return;
                    }
                    await apiPost('user_delete', { user_id: id });
                    await loadBootstrap();
                    showToast('Anggota ' + targetName + ' berhasil dihapus.');
                } else if (action === 'open-reminders') {
                    renderReminders();
                    openModal('modal-reminders');
                } else if (action === 'kanban-jump') {
                    const stKey = btn.getAttribute('data-stage') || '';
                    const wrap = document.getElementById('leads-kanban-wrap');
                    const col = wrap ? wrap.querySelector('[data-stage-col="' + stKey.replace(/"/g, '\\"') + '"]') : null;
                    if (wrap && col) {
                        wrap.scrollTo({ left: Math.max(0, col.offsetLeft - 8), behavior: 'smooth' });
                    }
                } else if (action === 'res-goto-discover') {
                    setResearchMode('discover', state.discoverSubTab || 'sector');
                } else if (action === 'res-scroll-queue') {
                    const qCol = document.getElementById('res-queue-col');
                    if (qCol && typeof qCol.scrollIntoView === 'function') {
                        qCol.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                } else if (action === 'ign-open') {
                    renderIgnoredCompanies();
                    openModal('modal-ignored-companies');
                } else if (action === 'ign-restore') {
                    await apiPost('research_ignored_restore', { ignore_id: id });
                    await loadBootstrap();
                    showToast('Blokir dibuka — perusahaan bisa muncul kembali pada pencarian baru.');
                } else if (action === 'prosp-sector') {
                    state.prospectorSelectedSector = btn.getAttribute('data-sector') || 'manufacturing';
                    renderProspector();
                } else if (action === 'prosp-goto-manual') {
                    setResearchMode('discover', 'manual');
                    const compInp = document.getElementById('res-company');
                    if (compInp) { compInp.focus(); }
                } else if (action === 'prosp-open-existing') {
                    state.selectedResearchId = id;
                    setResearchMode('desk');
                    renderResearch();
                } else if (action === 'prosp-import-one') {
                    const idx = Number(btn.getAttribute('data-idx'));
                    const items = (state.prospectorResults && Array.isArray(state.prospectorResults.items)) ? state.prospectorResults.items : [];
                    const chosen = items[idx];
                    if (!chosen) { return; }
                    const restoreBtn = setBtnLoading(btn, 'Cek kontak...');
                    try {
                        const res = await apiPost('research_prospector_import', { items: [chosen] });
                        if (res.first_research_id) {
                            state.selectedResearchId = res.first_research_id;
                        }
                        state.researchMode = 'desk';
                        await loadBootstrap();
                        showToast(res.imported_count > 0 ? ('Berhasil mengambil ' + chosen.company_name + ' ke Meja Kerja!') : 'Perusahaan sudah ada di Meja Kerja — langsung dibuka.');
                    } finally {
                        restoreBtn();
                    }
                } else if (action === 'res-select') {
                    state.selectedResearchId = id;
                    renderResearch();
                    if (window.innerWidth < 1024) {
                        const dCard = document.getElementById('research-detail-card');
                        if (dCard && typeof dCard.scrollIntoView === 'function') {
                            dCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    }
                } else if (action === 'res-delete') {
                    await apiPost('research_delete', { research_id: id });
                    if (state.selectedResearchId === id) {
                        state.selectedResearchId = '';
                    }
                    await loadBootstrap();
                    showToast('Dihapus & masuk Daftar Diabaikan (dapat dibuka blokir kapan saja).');
                } else if (action === 'res-reanalyze') {
                    const restoreBtn = setBtnLoading(btn, 'Menganalisa...');
                    showToast('Menganalisa ulang website & ICP AI...');
                    try {
                        await apiPost('research_analyze', { research_id: id, force_regenerate: true });
                        await loadBootstrap();
                        showToast('Analisa ulang selesai.');
                    } finally {
                        restoreBtn();
                    }
                } else if (action === 'res-auto-resolve') {
                    const restoreBtn = setBtnLoading(btn, 'Mencari web...');
                    showToast('Mencari website resmi & memverifikasi kecocokan entitas...');
                    try {
                        const res = await apiPost('research_auto_resolve_site', { research_id: id });
                        await loadBootstrap();
                        if (res.needs_confirmation) {
                            showToast(res.message || 'Kandidat website ditemukan — pilih kandidat yang tepat di panel detail.');
                        } else {
                            showToast('Website resmi terverifikasi: ' + (res.item && res.item.website_url ? res.item.website_url : 'Selesai'));
                        }
                    } finally {
                        restoreBtn();
                    }
                } else if (action === 'res-toggle-entity') {
                    const nextLevel = btn.getAttribute('data-next') || 'subsidiary';
                    await apiPost('research_set_entity_level', { research_id: id, entity_level: nextLevel });
                    await loadBootstrap();
                    showToast('Tingkat entitas diperbarui ke ' + (nextLevel === 'holding' ? 'Induk / Holding' : 'Anak Perusahaan / Site') + '.');
                } else if (action === 'res-pick-email') {
                    const pickedEmail = btn.getAttribute('data-email') || '';
                    if (!state.selectedResearchContact[id]) { state.selectedResearchContact[id] = {}; }
                    state.selectedResearchContact[id].email = pickedEmail;
                    renderResearch();
                } else if (action === 'res-pick-phone') {
                    const pickedPhone = btn.getAttribute('data-phone') || '';
                    if (!state.selectedResearchContact[id]) { state.selectedResearchContact[id] = {}; }
                    state.selectedResearchContact[id].phone = pickedPhone;
                    renderResearch();
                } else if (action === 'res-spawn-affiliate') {
                    const affUrl = btn.getAttribute('data-url') || '';
                    const affDomain = btn.getAttribute('data-domain') || '';
                    const affEmail = btn.getAttribute('data-email') || '';
                    const parentAcc = state.researchAccounts.find(function (x) { return x.research_id === id; });
                    if (!affUrl) { return; }
                    const restoreBtn = setBtnLoading(btn, 'Meriset...');
                    showToast('Membuat profil riset khusus entitas ' + affDomain + '...');
                    try {
                        const res = await apiPost('research_analyze', {
                            company_name: '',
                            website_url: affUrl,
                            industry: parentAcc ? (parentAcc.industry || 'Korporat B2B') : 'Korporat B2B',
                            entity_level: 'subsidiary',
                            auto_name_from_title: true,
                            force_regenerate: true,
                            notes: 'Anak perusahaan / afiliasi ditemukan dari ' + (parentAcc ? parentAcc.company_name : 'Holding') + (affEmail ? ' (kontak referensi: ' + affEmail + ')' : '')
                        });
                        if (res.item && res.item.research_id) {
                            state.selectedResearchId = res.item.research_id;
                        }
                        await loadBootstrap();
                        showToast('Riset terpisah untuk entitas ' + (res.item && res.item.company_name ? res.item.company_name : affDomain) + ' siap!');
                    } finally {
                        restoreBtn();
                    }
                } else if (action === 'res-pick-candidate') {
                    const pickedUrl = btn.getAttribute('data-url') || '';
                    if (!pickedUrl) { return; }
                    const restoreBtn = setBtnLoading(btn, 'Memindai...');
                    showToast('Memindai website kandidat: ' + pickedUrl);
                    try {
                        await apiPost('research_analyze', { research_id: id, website_url: pickedUrl, force_regenerate: true });
                        await loadBootstrap();
                        showToast('Website kandidat selesai dipindai & dianalisa.');
                    } finally {
                        restoreBtn();
                    }
                } else if (action === 'res-promote-out') {
                    const r = state.researchAccounts.find(function (x) { return x.research_id === id; });
                    const picked = state.selectedResearchContact[id] || {};
                    const prims = r && Array.isArray(r.emails_primary) ? r.emails_primary : [];
                    const chosenEmail = picked.email || prims[0] || (r && r.emails_found && r.emails_found[0]) || '';
                    const chosenPhone = picked.phone || (r && r.phones_found && r.phones_found[0]) || '';
                    if (r && !chosenEmail) {
                        document.getElementById('outbound-form').reset();
                        document.getElementById('out-id').value = '';
                        document.getElementById('out-company').value = r.company_name || '';
                        document.getElementById('out-role').value = (r.decision_maker_roles && r.decision_maker_roles[0]) || 'IT Manager';
                        document.getElementById('out-wa').value = chosenPhone;
                        document.getElementById('out-trigger').value = (r.it_infrastructure_signals && r.it_infrastructure_signals[0]) || r.industry || '';
                        openModal('modal-outbound');
                        showToast('Email tidak tercantum di web target — lengkapi email untuk Outbound.');
                        return;
                    }
                    const isHoldingWarn = r && r.website_verification && r.website_verification.status === 'holding_warning';
                    const isAffPicked = r && prims.length > 0 && chosenEmail && prims.indexOf(chosenEmail) === -1;
                    if ((isHoldingWarn || isAffPicked) && !window.confirm('Perhatian Ketepatan Target:\nEmail tujuan: ' + chosenEmail + (isAffPicked ? ' (domain afiliasi berbeda dari situs utama)' : ' (situs terindikasi Induk / Holding)') + '.\n\nLanjutkan membuat draf email perkenalan dengan kontak ini?')) {
                        return;
                    }
                    const resOut = await apiPost('research_promote_outbound', { research_id: id, email: chosenEmail, whatsapp: chosenPhone });
                    if (resOut && resOut.prospect && resOut.prospect.prospect_id) {
                        state.highlightOutboundId = resOut.prospect.prospect_id;
                        setTimeout(function () {
                            state.highlightOutboundId = '';
                            renderOutboundTable();
                        }, 3500);
                    }
                    await loadBootstrap();
                    switchView('outbound');
                    showToast('Masuk ke Outbox (' + chosenEmail + ') lengkap dengan draf AI!');
                } else if (action === 'res-promote-lead') {
                    const r = state.researchAccounts.find(function (x) { return x.research_id === id; });
                    const picked = state.selectedResearchContact[id] || {};
                    const prims = r && Array.isArray(r.emails_primary) ? r.emails_primary : [];
                    const chosenEmail = picked.email || prims[0] || (r && r.emails_found && r.emails_found[0]) || '';
                    const chosenPhone = picked.phone || (r && r.phones_found && r.phones_found[0]) || '';
                    const isHoldingWarn = r && r.website_verification && r.website_verification.status === 'holding_warning';
                    const isAffPicked = r && prims.length > 0 && chosenEmail && prims.indexOf(chosenEmail) === -1;
                    if ((isHoldingWarn || isAffPicked) && !window.confirm('Perhatian Ketepatan Target:\nSitus ini terindikasi Induk/Holding atau email terpilih (' + chosenEmail + ') berbeda domain utama.\n\nYakin pindahkan ke Pipeline & Site memakai kontak tersebut?')) {
                        return;
                    }
                    await apiPost('research_promote_lead', { research_id: id, email: chosenEmail, whatsapp: chosenPhone });
                    await loadBootstrap();
                    switchView('leads');
                    showToast('Berhasil dipindahkan ke Pipeline & Site' + (chosenEmail ? ' (' + chosenEmail + ')' : '') + '.');
                } else if (action === 'rss-toggle') {
                    const resTog = await apiPost('rss_feed_toggle', { feed_id: id });
                    await loadBootstrap();
                    showToast('Sumber berita ' + (resTog.item && resTog.item.active ? 'diaktifkan.' : 'dinonaktifkan.'));
                } else if (action === 'rss-delete') {
                    await apiPost('rss_feed_delete', { feed_id: id });
                    await loadBootstrap();
                    showToast('Feed RSS dihapus.');
                } else if (action === 'sig-show-all') {
                    state.signalFilter = 'all';
                    renderResearch();
                } else if (action === 'sig-queue') {
                    const restoreBtn = setBtnLoading(btn, 'Memasukkan...');
                    try {
                        const resQ = await apiPost('research_signal_queue', { signal_id: id });
                        if (resQ.item && resQ.item.research_id) {
                            state.selectedResearchId = resQ.item.research_id;
                        }
                        state.researchMode = 'desk';
                        await loadBootstrap();
                        showToast(resQ.already_exists ? 'Perusahaan sudah ada di Meja Kerja — langsung dibuka.' : ('"' + (resQ.item ? resQ.item.company_name : 'Kandidat') + '" masuk ke Meja Kerja Calon Klien!'));
                    } finally {
                        restoreBtn();
                    }
                } else if (action === 'sig-delete') {
                    await apiPost('signal_delete', { signal_id: id });
                    await loadBootstrap();
                    showToast('Berita sinyal dihapus.');
                } else if (action === 'sig-analyze') {
                    const sig = state.marketSignals.find(function (x) { return x.signal_id === id; });
                    if (!sig) { return; }
                    switchView('research');
                    setResearchMode('discover', 'manual');
                    const isNewsUrl = /https?:\/\/(?:[^/]+\.)?(?:news\.google\.|antaranews\.|kontan\.co\.id|kompas\.|bisnis\.com|cnbcindonesia\.|detik\.com|tempo\.co)/i.test(sig.link || '');
                    document.getElementById('res-company').value = sig.detected_company || '';
                    document.getElementById('res-url').value = isNewsUrl ? '' : (sig.link || '');
                    document.getElementById('res-notes').value = sig.title + (sig.summary ? ' — ' + sig.summary : '') + (isNewsUrl && sig.link ? '\nSumber berita: ' + sig.link : '');
                    const resForm = document.getElementById('research-form');
                    if (resForm && typeof resForm.scrollIntoView === 'function') {
                        resForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                    (sig.detected_company ? document.getElementById('res-url') : document.getElementById('res-company')).focus();
                    showToast(sig.detected_company ? ('Kandidat "' + sig.detected_company + '" diisi ke form — tempel website resminya lalu klik Riset Website.') : 'Berita diterapkan ke form — isi nama & website perusahaan lalu klik Riset.');
                }
            } catch (err) {
                showToast(err.message, true);
            }
        });
    }

    function renderAutoSchedulerStatus() {
        const autoEl = document.getElementById('auto-scheduler-status');
        if (!autoEl) { return; }
        const sched = state.autoScheduler || {};
        const lastRun = sched.last_run_at ? ('Terakhir jalan: ' + escapeHtml(sched.last_run_at) + (sched.last_summary ? ' (' + escapeHtml(sched.last_summary) + ')' : '')) : 'Menunggu antrean / jadwal 07:00 & 08:30 WIB pertama';
        const queued = Number(sched.pending_scheduled_count || 0);
        const lastRss = sched.last_rss_refresh_date ? (' &bull; Radar Berita (Opsi A): ' + escapeHtml(sched.last_rss_refresh_date)) : '';
        autoEl.innerHTML = '<strong>Auto-Scheduler Bawaan Aktif (Tanpa cPanel):</strong> berjalan otomatis di latar belakang saat portal dibuka atau standby.'
            + '<span class="block text-[10px] text-emerald-800 mt-0.5">' + lastRun + ' &bull; Antrean Outbox terjadwal: <strong>' + queued + '</strong>' + lastRss + '</span>';
    }

    async function runBackgroundAutoTick() {
        if (!state.csrfToken) { return; }
        try {
            const res = await apiPost('auto_tick', {});
            if (res && res.auto_scheduler) {
                state.autoScheduler = res.auto_scheduler;
                renderAutoSchedulerStatus();
            }
            const hasUpdates = Boolean(
                (res && res.result && res.result.queue && Number(res.result.queue.processed || 0) > 0)
                || (res && res.result && res.result.rss && Number(res.result.rss.new_count || 0) > 0)
            );
            // DESIGN.md Sec 6 #4: Jangan me-reset form saat pengguna sedang aktif mengetik
            const activeTag = document.activeElement ? document.activeElement.tagName : '';
            const isTyping = activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT';
            if (hasUpdates && !isTyping) {
                await loadBootstrap();
            }
        } catch (_ignore) {}
    }

    function startAutoSchedulerHeartbeat() {
        if (state.autoTickStarted) { return; }
        state.autoTickStarted = true;
        if (state.autoScheduler && (state.autoScheduler.queue_due_now || state.autoScheduler.reminder_due_now || state.autoScheduler.rss_refresh_due_now)) {
            setTimeout(function () {
                runBackgroundAutoTick();
            }, 3500);
        }
        setInterval(function () {
            runBackgroundAutoTick();
        }, 300000);
    }

    window.__TKT_MKT_BRIDGE__ = {
        state: state,
        apiGet: apiGet,
        apiPost: apiPost,
        escapeHtml: escapeHtml,
        showToast: showToast,
        setBtnLoading: setBtnLoading,
        switchView: switchView,
        applyWorkspaceChrome: applyWorkspaceChrome,
        refreshIcons: refreshIcons,
        openModal: openModal,
        closeModal: closeModal,
        renderSafeMarkdown: renderSafeMarkdown,
        loadBootstrap: loadBootstrap
    };

    document.addEventListener('DOMContentLoaded', async function () {
        bindEvents();
        refreshIcons();
        try {
            await loadBootstrap();
        } catch (err) {
            if (err.message !== 'Unauthorized') {
                showToast('Gagal memuat data portal: ' + err.message, true);
            }
        }
    });
})();
