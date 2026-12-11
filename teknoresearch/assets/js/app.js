/**
 * TeknoResearch — Public UI Interactions & GTM Events (Vanilla ES6, Zero Dependencies)
 */
(function () {
  'use strict';

  function pushEvent(eventName, payload) {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push(Object.assign({ event: eventName }, payload || {}));
  }

  // 1. Mobile Navigation Toggle
  const menuBtn = document.getElementById('tr-mobile-toggle');
  const mobileMenu = document.getElementById('tr-mobile-menu');
  const iconOpen = document.getElementById('tr-menu-icon-open');
  const iconClose = document.getElementById('tr-menu-icon-close');

  function setMenuOpen(isOpen) {
    if (!menuBtn || !mobileMenu) return;
    mobileMenu.hidden = !isOpen;
    menuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    if (iconOpen) iconOpen.classList.toggle('hidden', isOpen);
    if (iconClose) iconClose.classList.toggle('hidden', !isOpen);
  }

  if (menuBtn && mobileMenu) {
    menuBtn.addEventListener('click', function () {
      setMenuOpen(mobileMenu.hidden);
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && !mobileMenu.hidden) {
        setMenuOpen(false);
        menuBtn.focus();
      }
    });
  }

  // 2. Catalog Auto-Submit Selects & GTM Filter Event
  const filterForm = document.getElementById('tr-catalog-filter-form');
  if (filterForm) {
    const autoSelects = filterForm.querySelectorAll('select[data-auto-submit]');
    autoSelects.forEach(function (sel) {
      sel.addEventListener('change', function () {
        if (typeof filterForm.requestSubmit === 'function') {
          filterForm.requestSubmit();
        } else {
          filterForm.submit();
        }
      });
    });

    filterForm.addEventListener('submit', function () {
      const fd = new FormData(filterForm);
      pushEvent('research_catalog_filter', {
        entity: String(fd.get('entity') || ''),
        topic: String(fd.get('topic') || ''),
        year: String(fd.get('year') || ''),
        type: String(fd.get('type') || ''),
        has_query: String(fd.get('q') || '').trim() !== ''
      });
    });
  }

  // 3. Paper Detail Analytics, Lazy PDF Viewer & Citation Tabs
  const paperArticle = document.querySelector('article[data-paper-slug]');
  if (paperArticle) {
    const slug = paperArticle.getAttribute('data-paper-slug') || '';
    const pType = paperArticle.getAttribute('data-paper-type') || '';
    const pEntity = paperArticle.getAttribute('data-paper-entity') || '';
    const pLang = paperArticle.getAttribute('data-paper-lang') || 'en';

    pushEvent('research_paper_view', {
      slug: slug,
      type: pType,
      entity_id: pEntity,
      lang: pLang
    });

    const pdfDl = document.querySelector('[data-track-pdf-download]');
    if (pdfDl) {
      pdfDl.addEventListener('click', function () {
        pushEvent('research_pdf_download', { slug: slug, entity_id: pEntity, lang: pLang });
      });
    }

    const bibDl = document.querySelector('[data-track-bib]');
    if (bibDl) {
      bibDl.addEventListener('click', function () {
        pushEvent('research_bibtex_download', { slug: slug });
      });
    }

    // Lazy PDF Preview Toggle
    const previewBtn = document.getElementById('tr-pdf-preview-btn');
    const previewLabel = document.getElementById('tr-pdf-preview-label');
    const previewPanel = document.getElementById('tr-pdf-viewer-panel');
    const frameHost = document.getElementById('tr-pdf-frame-host');

    if (previewBtn && previewPanel && frameHost) {
      previewBtn.addEventListener('click', function () {
        const willOpen = previewPanel.hidden;
        if (willOpen && !frameHost.querySelector('iframe')) {
          const pdfSrc = previewBtn.getAttribute('data-pdf-src') || '';
          const iframe = document.createElement('iframe');
          iframe.src = pdfSrc;
          iframe.title = 'PDF Publication Preview';
          iframe.loading = 'lazy';
          iframe.className = 'h-[520px] w-full border-0 sm:h-[680px]';
          frameHost.appendChild(iframe);
          pushEvent('research_pdf_preview_open', { slug: slug, lang: pLang });
        }
        previewPanel.hidden = !willOpen;
        previewBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        if (previewLabel) {
          previewLabel.textContent = willOpen
            ? (previewBtn.getAttribute('data-label-close') || 'Hide PDF Preview')
            : (previewBtn.getAttribute('data-label-open') || 'Preview PDF Inline');
        }
      });
    }

    // Citation Format Switcher & Copy
    let activeFormat = 'apa';
    const citeTabs = document.querySelectorAll('.tr-cite-tab');
    const citePanes = {
      apa: document.getElementById('tr-cite-apa'),
      ieee: document.getElementById('tr-cite-ieee'),
      bibtex: document.getElementById('tr-cite-bibtex')
    };

    citeTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        const fmt = tab.getAttribute('data-cite-tab') || 'apa';
        activeFormat = fmt;
        citeTabs.forEach(function (btn) {
          const isMatch = btn.getAttribute('data-cite-tab') === fmt;
          btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
          btn.className = isMatch
            ? 'tr-cite-tab rounded-lg border border-navy-900 bg-navy-900 px-3 py-1.5 text-xs font-semibold text-white'
            : 'tr-cite-tab rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-xs font-semibold text-slateink hover:bg-sand';
        });
        Object.keys(citePanes).forEach(function (key) {
          if (citePanes[key]) {
            citePanes[key].hidden = (key !== fmt);
          }
        });
      });
    });

    const copyBtn = document.getElementById('tr-copy-cite-btn');
    const copyLabel = document.getElementById('tr-copy-cite-label');
    if (copyBtn) {
      copyBtn.addEventListener('click', function () {
        const pane = citePanes[activeFormat];
        const text = pane ? (pane.textContent || '') : '';
        if (!text) return;

        const markCopied = function () {
          if (copyLabel) {
            const defTxt = copyBtn.getAttribute('data-label-default') || 'Copy Citation';
            const okTxt = copyBtn.getAttribute('data-label-copied') || 'Copied';
            copyLabel.textContent = okTxt;
            setTimeout(function () {
              copyLabel.textContent = defTxt;
            }, 1800);
          }
          pushEvent('research_citation_copy', { slug: slug, format: activeFormat });
        };

        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
          navigator.clipboard.writeText(text).then(markCopied).catch(function () {
            fallbackCopy(text);
            markCopied();
          });
        } else {
          fallbackCopy(text);
          markCopied();
        }
      });
    }
  }

  function fallbackCopy(text) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand('copy');
    } catch (_) {}
    document.body.removeChild(ta);
  }
})();
