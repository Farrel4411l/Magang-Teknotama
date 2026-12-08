/**
 * Tool #6 Logic: DNS & SSL Checker (Calls PHP 8.3 Micro-API /api/dns-ssl.php)
 */
(function () {
  'use strict';

  var form = document.getElementById('dns-lookup-form');
  var domainInput = document.getElementById('dns-domain-input');
  var submitBtn = document.getElementById('dns-submit-btn');
  var errorBox = document.getElementById('dns-error-box');
  var resultsBox = document.getElementById('dns-results');
  var resDomainEl = document.getElementById('dns-res-domain');
  var resMetaEl = document.getElementById('dns-res-meta');
  var sslBadge = document.getElementById('ssl-status-badge');
  var sslDetails = document.getElementById('ssl-details-list');
  var emailSecEl = document.getElementById('email-sec-details');
  var recordsContainer = document.getElementById('dns-records-container');
  var copyBtn = document.getElementById('dns-copy-report-btn');
  if (!form || !domainInput) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var lastPayload = null;

  function addSslRow(label, value) {
    var dt = document.createElement('dt');
    dt.className = 'font-bold text-slate-500 dark:text-slate-400';
    dt.textContent = label;
    var dd = document.createElement('dd');
    dd.className = 'font-mono text-slate-900 dark:text-slate-100 break-words';
    dd.textContent = value || '-';
    sslDetails.appendChild(dt);
    sslDetails.appendChild(dd);
  }

  function renderSsl(ssl) {
    sslDetails.textContent = '';
    sslBadge.className = 'text-[11px] font-extrabold px-2.5 py-1 rounded-full';

    if (!ssl || ssl.status === 'unreachable' || ssl.status === 'no_ip' || ssl.status === 'no_certificate' || ssl.status === 'parse_error') {
      sslBadge.classList.add('bg-amber-100', 'text-amber-800');
      sslBadge.textContent = isId ? 'Tidak Terjangkau' : 'Unavailable';
      addSslRow(isId ? 'Catatan' : 'Note', (ssl && ssl.error) || 'No TLS info');
      return;
    }

    var valid = ssl.status === 'valid';
    var days = Number(ssl.days_remaining || 0);
    if (valid && days > 14) {
      sslBadge.classList.add('bg-emerald-100', 'text-emerald-800');
      sslBadge.textContent = isId ? 'Valid (' + days + ' hari lagi)' : 'Valid (' + days + ' days left)';
    } else if (valid) {
      sslBadge.classList.add('bg-amber-100', 'text-amber-800');
      sslBadge.textContent = isId ? 'Segera Berakhir (' + days + ' hari)' : 'Expiring Soon (' + days + 'd)';
    } else {
      sslBadge.classList.add('bg-red-100', 'text-red-800');
      sslBadge.textContent = String(ssl.status || 'Invalid').toUpperCase();
    }

    addSslRow('Subject CN', ssl.subject_cn || '-');
    addSslRow(isId ? 'Penerbit (Issuer)' : 'Issuer', ssl.issuer || '-');
    addSslRow(isId ? 'Berlaku Dari' : 'Valid From', ssl.valid_from || '-');
    addSslRow(isId ? 'Berakhir Pada' : 'Valid Until', ssl.valid_to || '-');
    addSslRow(isId ? 'Algoritma' : 'Signature', ssl.signature_algorithm || '-');
    addSslRow('SANs', Array.isArray(ssl.san) ? ssl.san.slice(0, 6).join(', ') + (ssl.san.length > 6 ? ' (+' + (ssl.san.length - 6) + ')' : '') : '-');
  }

  function renderEmailSecurity(emailSec) {
    emailSecEl.textContent = '';
    var items = [
      { label: 'SPF (Sender Policy Framework)', ok: !!(emailSec && emailSec.has_spf), values: (emailSec && emailSec.spf) || [] },
      { label: 'DMARC (_dmarc TXT)', ok: !!(emailSec && emailSec.has_dmarc), values: (emailSec && emailSec.dmarc) || [] }
    ];

    items.forEach(function (item) {
      var box = document.createElement('div');
      box.className = 'rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-tech-dark p-3 space-y-1';

      var top = document.createElement('div');
      top.className = 'flex items-center justify-between gap-2';
      var lbl = document.createElement('span');
      lbl.className = 'font-bold text-slate-900 dark:text-white';
      lbl.textContent = item.label;
      var st = document.createElement('span');
      st.className = 'text-[11px] font-extrabold px-2 py-0.5 rounded-full ' + (item.ok ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800');
      st.textContent = item.ok ? (isId ? 'Aktif' : 'Present') : (isId ? 'Tidak Ada' : 'Missing');
      top.appendChild(lbl);
      top.appendChild(st);
      box.appendChild(top);

      if (item.values.length > 0) {
        var val = document.createElement('p');
        val.className = 'font-mono text-[11px] text-slate-600 dark:text-slate-300 break-all';
        val.textContent = item.values[0];
        box.appendChild(val);
      }
      emailSecEl.appendChild(box);
    });
  }

  function renderRecords(records) {
    recordsContainer.textContent = '';
    var order = ['A', 'AAAA', 'CNAME', 'MX', 'NS', 'TXT', 'CAA'];
    order.forEach(function (type) {
      var rows = (records && records[type]) || [];
      if (rows.length === 0) return;

      var wrap = document.createElement('div');
      wrap.className = 'rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden';

      var header = document.createElement('div');
      header.className = 'bg-slate-100 dark:bg-tech-dark px-4 py-2.5 flex items-center justify-between';
      var title = document.createElement('span');
      title.className = 'text-xs font-extrabold text-slate-900 dark:text-white';
      title.textContent = type + ' Records (' + rows.length + ')';
      header.appendChild(title);
      wrap.appendChild(header);

      var tableWrap = document.createElement('div');
      tableWrap.className = 'overflow-x-auto';
      var table = document.createElement('table');
      table.className = 'w-full text-left text-xs';
      var tbody = document.createElement('tbody');
      tbody.className = 'divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-tech-card';

      rows.forEach(function (row) {
        var tr = document.createElement('tr');
        var tdVal = document.createElement('td');
        tdVal.className = 'px-4 py-2.5 font-mono text-slate-900 dark:text-slate-100 break-all';
        tdVal.textContent = (row.priority !== undefined ? '[' + row.priority + '] ' : '') + (row.value || '');
        var tdTtl = document.createElement('td');
        tdTtl.className = 'px-4 py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap w-24 text-right font-mono';
        tdTtl.textContent = 'TTL ' + (row.ttl || 0);
        tr.appendChild(tdVal);
        tr.appendChild(tdTtl);
        tbody.appendChild(tr);
      });

      table.appendChild(tbody);
      tableWrap.appendChild(table);
      wrap.appendChild(tableWrap);
      recordsContainer.appendChild(wrap);
    });
  }

  function runLookup(domain) {
    errorBox.classList.add('hidden');
    submitBtn.disabled = true;
    var origText = submitBtn.textContent;
    submitBtn.textContent = isId ? 'Memeriksa...' : 'Checking...';

    fetch('/teknotools/api/dns-ssl.php?domain=' + encodeURIComponent(domain), {
      method: 'GET',
      credentials: 'same-origin'
    })
      .then(function (resp) {
        return resp.json().then(function (data) {
          return { status: resp.status, data: data };
        });
      })
      .then(function (res) {
        if (!res.data || !res.data.ok) {
          resultsBox.classList.add('hidden');
          errorBox.textContent = (res.data && res.data.error) || (isId ? 'Gagal memeriksa domain.' : 'Lookup failed.');
          errorBox.classList.remove('hidden');
          return;
        }
        lastPayload = res.data;
        resultsBox.classList.remove('hidden');
        resDomainEl.textContent = res.data.domain;
        resMetaEl.textContent = (res.data.cached ? (isId ? 'Hasil cache (<=120 dtk) • ' : 'Cached (<=120s) • ') : (isId ? 'Lookup langsung • ' : 'Live lookup • ')) + res.data.checked_at;
        renderSsl(res.data.ssl);
        renderEmailSecurity(res.data.email_security);
        renderRecords(res.data.records);
        if (window.TktAnalytics) {
          window.TktAnalytics.track('tool_calculate', {
            ssl_status: (res.data.ssl && res.data.ssl.status) || 'unknown'
          });
        }
      })
      .catch(function () {
        errorBox.textContent = isId ? 'Koneksi ke server terputus.' : 'Network error while contacting lookup service.';
        errorBox.classList.remove('hidden');
      })
      .finally(function () {
        submitBtn.disabled = false;
        submitBtn.textContent = origText;
      });
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    runLookup(domainInput.value.trim());
  });

  document.querySelectorAll('[data-dns-preset]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var d = btn.getAttribute('data-dns-preset');
      domainInput.value = d;
      runLookup(d);
    });
  });

  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      if (!lastPayload) return;
      var lines = [
        'Domain: ' + lastPayload.domain,
        'Checked: ' + lastPayload.checked_at,
        'SSL Status: ' + (lastPayload.ssl ? lastPayload.ssl.status : 'unknown'),
        'SSL Issuer: ' + (lastPayload.ssl && lastPayload.ssl.issuer ? lastPayload.ssl.issuer : '-'),
        'SSL Valid Until: ' + (lastPayload.ssl && lastPayload.ssl.valid_to ? lastPayload.ssl.valid_to : '-'),
        'SPF: ' + (lastPayload.email_security && lastPayload.email_security.has_spf ? 'Present' : 'Missing'),
        'DMARC: ' + (lastPayload.email_security && lastPayload.email_security.has_dmarc ? 'Present' : 'Missing')
      ];
      ['A', 'AAAA', 'MX', 'NS'].forEach(function (t) {
        var vals = ((lastPayload.records && lastPayload.records[t]) || []).map(function (r) { return r.value; });
        if (vals.length > 0) lines.push(t + ': ' + vals.join(', '));
      });
      window.TktUI.copyText(lines.join('\n'));
      if (window.TktAnalytics) window.TktAnalytics.track('tool_export', { kind: 'dns_ssl_summary' });
    });
  }
})();
