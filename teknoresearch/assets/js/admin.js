/**
 * TeknoResearch — Research Publishing Studio Interactive Logic (Vanilla ES6, Strict XSS-Safe)
 */
(function () {
  'use strict';

  const dataNode = document.getElementById('tr-studio-data');
  if (!dataNode) return;

  let studioData = {};
  try {
    studioData = JSON.parse(dataNode.textContent || '{}');
  } catch (_) {
    studioData = {};
  }

  const apiUrl = studioData.apiUrl || '/teknoresearch/admin/api';
  const csrfToken = studioData.csrf || (document.querySelector('meta[name="tr-csrf"]')?.getAttribute('content') || '');
  const toastEl = document.getElementById('tr-toast');
  let toastTimer = null;

  function showToast(msg, isError) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.className = isError
      ? 'fixed bottom-4 right-4 z-50 max-w-sm rounded-lg border border-red-300 bg-red-800 px-4 py-3 text-sm font-medium text-white shadow-lg'
      : 'fixed bottom-4 right-4 z-50 max-w-sm rounded-lg border border-stone-300 bg-ink px-4 py-3 text-sm font-medium text-white shadow-lg';
    toastEl.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      toastEl.hidden = true;
    }, 3400);
  }

  function slugify(val) {
    return String(val || '')
      .toLowerCase()
      .trim()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');
  }

  async function postForm(formData) {
    const res = await fetch(apiUrl, {
      method: 'POST',
      headers: { 'X-TR-CSRF': csrfToken },
      body: formData
    });
    const json = await res.json().catch(function () {
      return { ok: false, error: 'Respons server tidak valid.' };
    });
    if (!res.ok || !json.ok) {
      throw new Error(json.error || 'Permintaan gagal diproses.');
    }
    return json;
  }

  async function postJson(payload) {
    const res = await fetch(apiUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-TR-CSRF': csrfToken
      },
      body: JSON.stringify(payload)
    });
    const json = await res.json().catch(function () {
      return { ok: false, error: 'Respons server tidak valid.' };
    });
    if (!res.ok || !json.ok) {
      throw new Error(json.error || 'Permintaan gagal diproses.');
    }
    return json;
  }

  // 1. Studio Tabs
  const tabs = document.querySelectorAll('.tr-studio-tab');
  const panels = document.querySelectorAll('.tr-studio-panel');
  function activateTab(tabName) {
    tabs.forEach(function (t) {
      const match = t.getAttribute('data-studio-tab') === tabName;
      t.className = match
        ? 'tr-studio-tab rounded-lg bg-navy-900 px-3.5 py-2 text-xs font-semibold text-white'
        : 'tr-studio-tab rounded-lg border border-stone-300 bg-white px-3.5 py-2 text-xs font-semibold text-ink hover:bg-sand';
    });
    panels.forEach(function (p) {
      p.hidden = p.id !== ('tab-' + tabName);
    });
  }
  tabs.forEach(function (t) {
    t.addEventListener('click', function () {
      activateTab(t.getAttribute('data-studio-tab') || 'papers');
    });
  });

  // 2. Live SEO Counters & Citation Preview on Paper Form
  const pfTitle = document.getElementById('pf-title');
  const pfSlug = document.getElementById('pf-slug');
  const pfOrigSlug = document.getElementById('pf-original-slug');
  const pfSeoTitle = document.getElementById('pf-seo-title');
  const pfSeoTitleCount = document.getElementById('pf-seo-title-count');
  const pfSeoDesc = document.getElementById('pf-seo-desc');
  const pfSeoDescCount = document.getElementById('pf-seo-desc-count');
  const pfCitePreview = document.getElementById('pf-citation-preview');
  const pfDate = document.getElementById('pf-date');
  const pfEntity = document.getElementById('pf-entity');
  const pfType = document.getElementById('pf-type');
  const pfVersion = document.getElementById('pf-version');
  let slugManuallyEdited = false;

  if (pfSlug) {
    pfSlug.addEventListener('input', function () {
      slugManuallyEdited = pfSlug.value.trim() !== '';
    });
  }
  if (pfTitle && pfSlug) {
    pfTitle.addEventListener('input', function () {
      if (!slugManuallyEdited && (!pfOrigSlug || pfOrigSlug.value === '')) {
        pfSlug.value = slugify(pfTitle.value).slice(0, 105);
      }
      if (pfSeoTitle && pfSeoTitle.value.trim() === '') {
        pfSeoTitleCount && updateCounters();
      }
      updateCitePreview();
    });
  }

  function updateCounters() {
    if (pfSeoTitle && pfSeoTitleCount) {
      const len = pfSeoTitle.value.length;
      pfSeoTitleCount.textContent = len + '/60';
      pfSeoTitleCount.className = len > 60 ? 'font-mono text-[11px] font-bold text-red-700' : 'font-mono text-[11px] text-muted';
    }
    if (pfSeoDesc && pfSeoDescCount) {
      const len = pfSeoDesc.value.length;
      pfSeoDescCount.textContent = len + '/160';
      pfSeoDescCount.className = (len > 0 && len < 50) || len > 160
        ? 'font-mono text-[11px] font-bold text-amber-700'
        : 'font-mono text-[11px] text-muted';
    }
  }

  function updateCitePreview() {
    if (!pfCitePreview) return;
    const title = (pfTitle && pfTitle.value.trim()) || 'Untitled Publication';
    const year = ((pfDate && pfDate.value) || '').slice(0, 4) || String(new Date().getFullYear());
    const ver = (pfVersion && pfVersion.value.trim()) || '1.0';
    const entOpt = pfEntity && pfEntity.options[pfEntity.selectedIndex];
    const pub = entOpt ? entOpt.textContent : 'PT Teknotama Prakarsa Mulia';
    const typeOpt = pfType && pfType.options[pfType.selectedIndex];
    const typeLabel = typeOpt ? typeOpt.textContent.split('(')[0].trim() : 'Technical Whitepaper';
    const checkedAuthors = [];
    document.querySelectorAll('.pf-author-cb:checked').forEach(function (cb) {
      const span = cb.parentElement ? cb.parentElement.querySelector('span') : null;
      if (span && span.textContent) checkedAuthors.push(span.textContent.trim());
    });
    const authorStr = checkedAuthors.length > 0 ? checkedAuthors.join(', ') : pub;
    const slugVal = (pfSlug && pfSlug.value.trim()) || slugify(title) || 'publication';
    pfCitePreview.textContent = authorStr + ' (' + year + '). ' + title + ' (' + typeLabel + ', v' + ver + '). ' + pub + '. https://teknotama.com/teknoresearch/en/papers/' + slugVal + '/';
  }

  [pfSeoTitle, pfSeoDesc].forEach(function (el) {
    if (el) el.addEventListener('input', updateCounters);
  });
  [pfDate, pfEntity, pfType, pfVersion, pfSlug].forEach(function (el) {
    if (el) el.addEventListener('change', updateCitePreview);
  });
  document.querySelectorAll('.pf-author-cb').forEach(function (cb) {
    cb.addEventListener('change', updateCitePreview);
  });
  updateCounters();
  updateCitePreview();

  // 3. Submit Paper Form
  const paperForm = document.getElementById('tr-paper-form');
  if (paperForm) {
    paperForm.addEventListener('submit', async function (ev) {
      ev.preventDefault();
      try {
        const fd = new FormData(paperForm);
        await postForm(fd);
        showToast('Publikasi berhasil disimpan.', false);
        setTimeout(function () { window.location.reload(); }, 500);
      } catch (err) {
        showToast(err.message, true);
      }
    });
  }

  const resetPaperBtn = document.getElementById('btn-reset-paper-form');
  if (resetPaperBtn && paperForm) {
    resetPaperBtn.addEventListener('click', function () {
      paperForm.reset();
      if (pfOrigSlug) pfOrigSlug.value = '';
      slugManuallyEdited = false;
      updateCounters();
      updateCitePreview();
    });
  }

  // Edit Paper Prefill
  document.querySelectorAll('[data-edit-paper]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetSlug = btn.getAttribute('data-edit-paper');
      const paper = (studioData.papers || []).find(function (p) { return p.slug === targetSlug; });
      if (!paper || !paperForm) return;
      activateTab('papers');
      pfOrigSlug.value = paper.slug || '';
      pfSlug.value = paper.slug || '';
      slugManuallyEdited = true;
      pfTitle.value = paper.title || '';
      document.getElementById('pf-title-id').value = paper.title_id || '';
      pfEntity.value = paper.entity_id || 'teknotama';
      pfType.value = paper.type || 'technical-whitepaper';
      pfDate.value = paper.published_date || '';
      document.getElementById('pf-status').value = paper.status || 'published';
      document.getElementById('pf-identifier').value = paper.identifier || '';
      pfVersion.value = paper.version || '1.0';
      document.getElementById('pf-doi').value = paper.doi || '';
      document.getElementById('pf-topics').value = (paper.topics || []).join(', ');
      document.getElementById('pf-keywords').value = (paper.keywords || []).join(', ');
      pfSeoTitle.value = paper.seo_title || '';
      pfSeoDesc.value = paper.seo_description || '';
      document.getElementById('pf-abstract').value = paper.abstract || '';
      document.getElementById('pf-abstract-id').value = paper.abstract_id || '';
      document.getElementById('pf-takeaways').value = (paper.takeaways || []).join('\n');
      document.getElementById('pf-body-md').value = paper._body_md || '';
      document.getElementById('pf-body-id-md').value = paper._body_id_md || '';
      document.getElementById('pf-featured').checked = Boolean(paper.featured);

      const auSet = new Set(paper.authors || []);
      document.querySelectorAll('.pf-author-cb').forEach(function (cb) {
        cb.checked = auSet.has(cb.value);
      });
      updateCounters();
      updateCitePreview();
      paperForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  // 4. Entity Form (Subsidiaries)
  const entityForm = document.getElementById('tr-entity-form');
  const efName = document.getElementById('ef-name');
  const efSlug = document.getElementById('ef-slug');
  const efId = document.getElementById('ef-id');

  if (efName && efSlug) {
    efName.addEventListener('input', function () {
      if (!efId.value) {
        efSlug.value = slugify(efName.value);
      }
    });
  }
  if (entityForm) {
    entityForm.addEventListener('submit', async function (ev) {
      ev.preventDefault();
      try {
        await postForm(new FormData(entityForm));
        showToast('Entitas berhasil disimpan.', false);
        setTimeout(function () { window.location.reload(); }, 500);
      } catch (err) {
        showToast(err.message, true);
      }
    });
  }
  const resetEntBtn = document.getElementById('btn-reset-entity-form');
  if (resetEntBtn && entityForm) {
    resetEntBtn.addEventListener('click', function () {
      entityForm.reset();
      if (efId) efId.value = '';
      document.getElementById('ef-type').disabled = false;
    });
  }
  document.querySelectorAll('[data-edit-entity]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const id = btn.getAttribute('data-edit-entity');
      const ent = (studioData.entities || []).find(function (e) { return e.id === id; });
      if (!ent || !entityForm) return;
      activateTab('entities');
      efId.value = ent.id || '';
      efName.value = ent.name || '';
      efSlug.value = ent.slug || '';
      document.getElementById('ef-short').value = ent.short_name || '';
      document.getElementById('ef-website').value = ent.website || '';
      document.getElementById('ef-tagline-en').value = (ent.tagline && ent.tagline.en) || '';
      document.getElementById('ef-tagline-id').value = (ent.tagline && ent.tagline.id) || '';
      document.getElementById('ef-desc-en').value = (ent.description && ent.description.en) || '';
      document.getElementById('ef-desc-id').value = (ent.description && ent.description.id) || '';
      document.getElementById('ef-focus').value = (ent.research_focus || []).join(', ');
      entityForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  // 5. Author Form
  const authorForm = document.getElementById('tr-author-form');
  const afName = document.getElementById('af-name');
  const afSlug = document.getElementById('af-slug');
  if (afName && afSlug) {
    afName.addEventListener('input', function () {
      if (!afSlug.dataset.locked) {
        afSlug.value = slugify(afName.value);
      }
    });
  }
  if (authorForm) {
    authorForm.addEventListener('submit', async function (ev) {
      ev.preventDefault();
      try {
        await postForm(new FormData(authorForm));
        showToast('Profil peneliti berhasil disimpan.', false);
        setTimeout(function () { window.location.reload(); }, 500);
      } catch (err) {
        showToast(err.message, true);
      }
    });
  }
  const resetAuthorBtn = document.getElementById('btn-reset-author-form');
  if (resetAuthorBtn && authorForm) {
    resetAuthorBtn.addEventListener('click', function () {
      authorForm.reset();
      if (afSlug) delete afSlug.dataset.locked;
    });
  }
  document.querySelectorAll('[data-edit-author]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const slug = btn.getAttribute('data-edit-author');
      const au = (studioData.authors || []).find(function (a) { return a.slug === slug; });
      if (!au || !authorForm) return;
      activateTab('authors');
      afName.value = au.name || '';
      afSlug.value = au.slug || '';
      afSlug.dataset.locked = '1';
      document.getElementById('af-entity').value = au.entity_id || 'teknotama';
      document.getElementById('af-role-en').value = (au.role && au.role.en) || '';
      document.getElementById('af-role-id').value = (au.role && au.role.id) || '';
      document.getElementById('af-bio-en').value = (au.bio && au.bio.en) || '';
      document.getElementById('af-bio-id').value = (au.bio && au.bio.id) || '';
      document.getElementById('af-scholar').value = (au.links && au.links.google_scholar) || '';
      document.getElementById('af-orcid').value = (au.links && au.links.orcid) || '';
      document.getElementById('af-linkedin').value = (au.links && au.links.linkedin) || '';
      document.getElementById('af-github').value = (au.links && au.links.github) || '';
      document.getElementById('af-is-org').checked = Boolean(au.is_organization);
      authorForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  // 6. Toggle Paper Status, Soft Delete, Trash Restore/Purge, Team Actions
  document.querySelectorAll('[data-toggle-paper]').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      try {
        await postJson({ action: 'paper_toggle_status', slug: btn.getAttribute('data-toggle-paper') });
        window.location.reload();
      } catch (err) {
        showToast(err.message, true);
      }
    });
  });

  document.querySelectorAll('[data-soft-delete]').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      const type = btn.getAttribute('data-soft-delete');
      const key = btn.getAttribute('data-delete-key');
      if (!window.confirm('Pindahkan ' + type + ' "' + key + '" ke Kotak Sampah?')) return;
      try {
        await postJson({ action: 'soft_delete', item_type: type, item_key: key });
        window.location.reload();
      } catch (err) {
        showToast(err.message, true);
      }
    });
  });

  document.querySelectorAll('[data-trash-restore]').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      try {
        await postJson({ action: 'trash_restore', trash_id: btn.getAttribute('data-trash-restore') });
        window.location.reload();
      } catch (err) {
        showToast(err.message, true);
      }
    });
  });

  document.querySelectorAll('[data-trash-purge]').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      if (!window.confirm('Hapus permanen item beserta file fisiknya? Tindakan ini tidak dapat dibatalkan.')) return;
      try {
        await postJson({ action: 'trash_purge', trash_id: btn.getAttribute('data-trash-purge') });
        window.location.reload();
      } catch (err) {
        showToast(err.message, true);
      }
    });
  });

  const ownPwForm = document.getElementById('tr-own-password-form');
  if (ownPwForm) {
    ownPwForm.addEventListener('submit', async function (ev) {
      ev.preventDefault();
      try {
        await postForm(new FormData(ownPwForm));
        ownPwForm.reset();
        showToast('Password berhasil diperbarui.', false);
      } catch (err) {
        showToast(err.message, true);
      }
    });
  }

  const teamCreateForm = document.getElementById('tr-team-create-form');
  if (teamCreateForm) {
    teamCreateForm.addEventListener('submit', async function (ev) {
      ev.preventDefault();
      try {
        await postForm(new FormData(teamCreateForm));
        window.location.reload();
      } catch (err) {
        showToast(err.message, true);
      }
    });
  }

  document.querySelectorAll('[data-toggle-user]').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      try {
        await postJson({ action: 'user_save', sub_mode: 'toggle', username: btn.getAttribute('data-toggle-user') });
        window.location.reload();
      } catch (err) {
        showToast(err.message, true);
      }
    });
  });
})();
