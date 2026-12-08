/**
 * TeknoTools — Request & Voting Board JS (Strict textContent XSS-Safe)
 */
(function () {
  'use strict';

  var form = document.getElementById('req-submit-form');
  var listEl = document.getElementById('req-board-list');
  if (!form || !listEl) return;

  var isId = (window.__TKT_I18N__ && window.__TKT_I18N__.lang) === 'id';
  var token = form.getAttribute('data-token') || '';
  var titleInput = document.getElementById('req-title');
  var catSelect = document.getElementById('req-category');
  var descInput = document.getElementById('req-desc');
  var hpInput = document.getElementById('req-honeypot');
  var msgBox = document.getElementById('req-form-msg');
  var submitBtn = document.getElementById('req-submit-btn');
  var filterCat = document.getElementById('req-filter-cat');
  var sortBtns = document.querySelectorAll('[data-req-sort]');
  var currentSort = 'top';

  function showFormMsg(ok, msg) {
    msgBox.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'bg-red-50', 'border-red-200', 'text-red-800');
    msgBox.classList.add(ok ? 'bg-emerald-50' : 'bg-red-50', ok ? 'border-emerald-200' : 'border-red-200', ok ? 'text-emerald-800' : 'text-red-800');
    msgBox.textContent = msg;
  }

  function statusBadgeText(status) {
    if (status === 'planned') return isId ? 'Direncanakan' : 'Planned';
    if (status === 'shipped') return isId ? 'Sudah Rilis' : 'Shipped';
    return isId ? 'Terbuka' : 'Open';
  }

  function renderList(items) {
    listEl.textContent = '';
    if (!Array.isArray(items) || items.length === 0) {
      var empty = document.createElement('p');
      empty.className = 'tkt-card p-6 text-center text-sm text-slate-500 dark:text-slate-400';
      empty.textContent = isId ? 'Belum ada usulan pada filter ini.' : 'No requests match this filter yet.';
      listEl.appendChild(empty);
      return;
    }

    items.forEach(function (item) {
      var card = document.createElement('article');
      card.className = 'tkt-card p-4 sm:p-5 flex items-start justify-between gap-4';

      var body = document.createElement('div');
      body.className = 'min-w-0 flex-1 space-y-1.5';

      var metaRow = document.createElement('div');
      metaRow.className = 'flex flex-wrap items-center gap-2';

      var stBadge = document.createElement('span');
      stBadge.className = 'text-[11px] font-extrabold px-2.5 py-0.5 rounded-full ' +
        (item.status === 'planned' ? 'bg-amber-100 text-amber-800' : (item.status === 'shipped' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'));
      stBadge.textContent = statusBadgeText(item.status);

      var catBadge = document.createElement('span');
      catBadge.className = 'text-[11px] font-semibold text-slate-500 dark:text-slate-400';
      catBadge.textContent = item.category;

      metaRow.appendChild(stBadge);
      metaRow.appendChild(catBadge);

      var h3 = document.createElement('h3');
      h3.className = 'text-sm sm:text-base font-extrabold text-slate-950 dark:text-white break-words';
      h3.textContent = item.title;

      var desc = document.createElement('p');
      desc.className = 'text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed break-words';
      desc.textContent = item.description;

      body.appendChild(metaRow);
      body.appendChild(h3);
      body.appendChild(desc);

      var voteBtn = document.createElement('button');
      voteBtn.type = 'button';
      voteBtn.className = 'min-w-[60px] min-h-[54px] px-3 py-2 rounded-xl border flex flex-col items-center justify-center gap-0.5 font-extrabold transition-colors flex-shrink-0 ' +
        (item.has_voted ? 'bg-brand-600 border-brand-600 text-white' : 'bg-slate-50 dark:bg-tech-dark border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-brand-400');

      var arrowSpan = document.createElement('span');
      arrowSpan.className = 'text-xs leading-none';
      arrowSpan.textContent = '▲';

      var countSpan = document.createElement('span');
      countSpan.className = 'text-sm font-mono';
      countSpan.textContent = String(item.votes_count || 0);

      voteBtn.appendChild(arrowSpan);
      voteBtn.appendChild(countSpan);

      voteBtn.addEventListener('click', function () {
        voteBtn.disabled = true;
        fetch('/teknotools/api/requests.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-TKT-Token': token },
          body: JSON.stringify({ action: 'vote', request_id: item.id, token: token })
        })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res && res.ok) {
              item.votes_count = res.votes_count;
              item.has_voted = res.has_voted;
              countSpan.textContent = String(res.votes_count);
              voteBtn.className = 'min-w-[60px] min-h-[54px] px-3 py-2 rounded-xl border flex flex-col items-center justify-center gap-0.5 font-extrabold transition-colors flex-shrink-0 ' +
                (res.has_voted ? 'bg-brand-600 border-brand-600 text-white' : 'bg-slate-50 dark:bg-tech-dark border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-brand-400');
              if (window.TktAnalytics) window.TktAnalytics.track('tool_calculate', { action: 'vote', request_id: item.id });
            } else {
              window.TktUI.toast((res && res.error) || 'Vote failed.', true);
            }
          })
          .finally(function () { voteBtn.disabled = false; });
      });

      card.appendChild(body);
      card.appendChild(voteBtn);
      listEl.appendChild(card);
    });
  }

  function loadList() {
    var cat = filterCat.value || 'all';
    fetch('/teknotools/api/requests.php?sort=' + encodeURIComponent(currentSort) + '&category=' + encodeURIComponent(cat), {
      method: 'GET',
      credentials: 'same-origin'
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.ok) {
          if (res.token) token = res.token;
          renderList(res.items);
        }
      });
  }

  sortBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      currentSort = btn.getAttribute('data-req-sort') || 'top';
      sortBtns.forEach(function (b) {
        var sel = b === btn;
        b.classList.toggle('bg-white', sel);
        b.classList.toggle('dark:bg-tech-dark', sel);
        b.classList.toggle('text-brand-600', sel);
        b.classList.toggle('dark:text-brand-400', sel);
        b.classList.toggle('shadow-sm', sel);
      });
      loadList();
    });
  });

  filterCat.addEventListener('change', loadList);

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    submitBtn.disabled = true;
    msgBox.classList.add('hidden');

    fetch('/teknotools/api/requests.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-TKT-Token': token },
      body: JSON.stringify({
        action: 'create',
        title: titleInput.value.trim(),
        category: catSelect.value,
        description: descInput.value.trim(),
        lang: isId ? 'id' : 'en',
        company_website: hpInput ? hpInput.value : '',
        token: token
      })
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.ok) {
          if (res.token) token = res.token;
          titleInput.value = '';
          descInput.value = '';
          showFormMsg(true, isId ? 'Terima kasih! Usulan Anda berhasil ditambahkan.' : 'Thank you! Your tool idea has been submitted.');
          loadList();
          if (window.TktAnalytics) window.TktAnalytics.track('tool_calculate', { action: 'request_submit' });
        } else {
          showFormMsg(false, (res && res.error) || (isId ? 'Gagal mengirim usulan.' : 'Failed to submit suggestion.'));
        }
      })
      .catch(function () {
        showFormMsg(false, isId ? 'Koneksi terputus.' : 'Network error.');
      })
      .finally(function () { submitBtn.disabled = false; });
  });

  loadList();
})();
