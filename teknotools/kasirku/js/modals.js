/* ==========================================================================
   KasirKu POS v2.0 — Stack-Based Modal Manager & ARIA Focus Trap (AUD-18)
   Escape closes ONLY the topmost active modal and restores previous focus.
   ========================================================================== */

(function (global) {
  "use strict";

  const App = (global.KasirKuApp = global.KasirKuApp || {});
  const stack = []; // [{ id, prevFocus }]

  function getFocusableElements(container) {
    if (!container) return [];
    const nodes = container.querySelectorAll(
      'button:not([disabled]), [href], input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
    );
    return Array.from(nodes).filter((el) => {
      return el.offsetParent !== null || el.getClientRects().length > 0;
    });
  }

  function openModal(modalId) {
    const el = document.getElementById(modalId);
    if (!el) return;

    const existingIdx = stack.findIndex((item) => item.id === modalId);
    if (existingIdx !== -1) {
      stack.splice(existingIdx, 1);
    }

    stack.push({ id: modalId, prevFocus: document.activeElement });
    el.classList.remove("hidden");

    const focusables = getFocusableElements(el);
    if (focusables.length > 0 && !el.contains(document.activeElement)) {
      setTimeout(() => {
        if (!el.classList.contains("hidden") && typeof focusables[0].focus === "function") {
          focusables[0].focus();
        }
      }, 20);
    }
  }

  function closeModal(modalId) {
    const el = document.getElementById(modalId);
    if (!el) return;

    if (modalId === "qrisZoomModal" && typeof App.exitQrisFullscreen === "function") {
      App.exitQrisFullscreen();
    }
    el.classList.add("hidden");

    const idx = stack.findIndex((item) => item.id === modalId);
    let restoreEl = null;
    if (idx !== -1) {
      restoreEl = stack[idx].prevFocus;
      stack.splice(idx, 1);
    }

    if (modalId === "confirmModal" && App.state) {
      App.state.confirmCallback = null;
    }

    if (stack.length > 0) {
      const topEl = document.getElementById(stack[stack.length - 1].id);
      if (topEl && !topEl.classList.contains("hidden") && restoreEl && topEl.contains(restoreEl)) {
        restoreEl.focus();
      }
    } else if (restoreEl && typeof restoreEl.focus === "function") {
      restoreEl.focus();
    }
  }

  function closeTopModal() {
    if (stack.length === 0) {
      return false;
    }
    const top = stack[stack.length - 1];
    closeModal(top.id);
    return true;
  }

  function closeAllModals() {
    if (typeof App.exitQrisFullscreen === "function") {
      App.exitQrisFullscreen();
    }
    document.querySelectorAll(".modal-backdrop").forEach((m) => m.classList.add("hidden"));
    stack.length = 0;
    if (App.state) {
      App.state.confirmCallback = null;
    }
    if (typeof App.closeStockSortMenu === "function") {
      App.closeStockSortMenu();
    }
  }

  function askConfirm(title, message, onConfirm, okLabel) {
    const dom = App.dom;
    if (!dom || !dom.confirmModal) return;
    dom.confirmTitle.textContent = title;
    dom.confirmMessage.textContent = message;
    dom.confirmOkBtn.textContent = okLabel || App.t("common.yesContinue");
    App.state.confirmCallback = onConfirm;
    openModal("confirmModal");
  }

  function handleFocusTrap(e) {
    if (e.key !== "Tab" || stack.length === 0) return;
    const topEl = document.getElementById(stack[stack.length - 1].id);
    if (!topEl || topEl.classList.contains("hidden")) return;

    const focusables = getFocusableElements(topEl);
    if (focusables.length === 0) return;

    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    if (e.shiftKey) {
      if (document.activeElement === first || !topEl.contains(document.activeElement)) {
        e.preventDefault();
        last.focus();
      }
    } else if (document.activeElement === last || !topEl.contains(document.activeElement)) {
      e.preventDefault();
      first.focus();
    }
  }

  App.openModal = openModal;
  App.closeModal = closeModal;
  App.closeTopModal = closeTopModal;
  App.closeAllModals = closeAllModals;
  App.askConfirm = askConfirm;
  App.handleFocusTrap = handleFocusTrap;
})(window);
