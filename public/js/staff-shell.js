(() => {
  "use strict";
  const config = window.APP_CONFIG || {};
  const url = (path) =>
    (config.baseUrl || location.origin).replace(/\/$/, "") +
    "/" +
    path.replace(/^\/+/, "");
  const visible = (el) =>
    el &&
    !el.classList.contains("hidden") &&
    getComputedStyle(el).display !== "none";
  const focusable = (el) =>
    [
      ...el.querySelectorAll(
        'a[href],button,input,select,textarea,[tabindex="0"]',
      ),
    ].filter((e) => !e.disabled && e.getClientRects().length);
  let activeDialog = null,
    previousFocus = null;
  function dialog(el, open, origin) {
    if (!el) return;
    if (open) {
      previousFocus = origin || document.activeElement;
      el.classList.remove("hidden");
      el.setAttribute("role", "dialog");
      el.setAttribute("aria-modal", "true");
      activeDialog = el;
      document.body.style.overflow = "hidden";
      (focusable(el)[0] || el).focus();
    } else {
      el.classList.add("hidden");
      activeDialog = null;
      document.body.style.overflow = "";
      previousFocus?.focus();
    }
  }
  function toast(message, type = "info") {
    const host = document.getElementById("toast-container");
    if (!host) return;
    const item = document.createElement("div");
    item.className = "staff-toast";
    item.dataset.type = type;
    const text = document.createElement("span");
    text.textContent = message;
    const close = document.createElement("button");
    close.type = "button";
    close.textContent = "×";
    close.setAttribute("aria-label", "Dismiss notification");
    close.onclick = () => item.remove();
    item.append(text, close);
    host.append(item);
    setTimeout(() => item.remove(), 7000);
  }
  async function request(path, options = {}) {
    const headers = new Headers(options.headers || {});
    headers.set("X-Requested-With", "XMLHttpRequest");
    headers.set("Accept", "application/json");
    if (options.body && !(options.body instanceof FormData))
      headers.set("Content-Type", "application/json");
    if (config.csrfToken)
      headers.set(config.csrfHeader || "X-CSRF-TOKEN", config.csrfToken);
    const response = await fetch(url(path), {
      ...options,
      headers,
      credentials: "same-origin",
    });
    if (response.redirected || [401, 403].includes(response.status))
      throw new Error(
        "Your session may have expired. Refresh the page and sign in again.",
      );
    let data;
    try {
      data = await response.json();
    } catch {
      throw new Error(
        "The server could not complete this request. Please try again.",
      );
    }
    if (data.csrfToken) config.csrfToken = data.csrfToken;
    if (!response.ok || data.success === false)
      throw new Error(
        data.message || data.error || "Unable to complete the request.",
      );
    return data;
  }
  const isEditing = () =>
    [
      ...document.querySelectorAll(
        '.staff-modal,[role="dialog"],.staff-content .fixed.inset-0',
      ),
    ].some(visible) ||
    ["INPUT", "TEXTAREA", "SELECT"].includes(document.activeElement?.tagName);
  function poll(callback, delay = 30000) {
    let busy = false;
    const run = async () => {
      if (busy || document.hidden || isEditing()) return;
      busy = true;
      try {
        await callback();
      } finally {
        busy = false;
      }
    };
    const id = setInterval(run, delay);
    return () => clearInterval(id);
  }
  function updateCounts(stats) {
    const badge = document.getElementById("staff-pending-count");
    if (!badge) return;
    const count = Number(stats.pending || 0);
    badge.textContent = count.toLocaleString();
    badge.hidden = count === 0;
    badge.setAttribute("aria-label", count + " awaiting review");
  }
  window.StaffShell = {
    url,
    request,
    toast,
    dialog,
    isEditing,
    poll,
    updateCounts,
  };
  window.Utils = { ...(window.Utils || {}), showToast: toast };
  window.showNotification = toast;
  window.confirmLogout = () =>
    dialog(document.getElementById("logout-modal"), true);
  window.hideLogoutModal = () =>
    dialog(document.getElementById("logout-modal"), false);
  const sidebar = document.getElementById("staff-sidebar"),
    toggle = document.getElementById("staff-menu-toggle"),
    backdrop = document.getElementById("staff-backdrop");
  const mobile = matchMedia("(max-width:1023px)");
  function menu(open) {
    if (!sidebar) return;
    sidebar.classList.toggle("is-open", open);
    sidebar.inert = mobile.matches && !open;
    toggle.setAttribute("aria-expanded", String(open));
    toggle.setAttribute(
      "aria-label",
      open ? "Close navigation" : "Open navigation",
    );
    backdrop.hidden = !open;
    document.body.style.overflow = open ? "hidden" : "";
    if (open) focusable(sidebar)[0]?.focus();
    else toggle.focus();
  }
  if (sidebar) {
    toggle.addEventListener("click", () =>
      menu(!sidebar.classList.contains("is-open")),
    );
    backdrop.addEventListener("click", () => menu(false));
    document
      .getElementById("staff-menu-close")
      ?.addEventListener("click", () => menu(false));
    sidebar.inert = mobile.matches;
    mobile.addEventListener("change", () => {
      menu(false);
      sidebar.inert = mobile.matches;
    });
  }
  document.addEventListener("keydown", (event) => {
    const legacy = [
      ...document.querySelectorAll(".staff-content .fixed.inset-0"),
    ].find(visible);
    const target =
      activeDialog ||
      legacy ||
      (sidebar?.classList.contains("is-open") ? sidebar : null);
    if (!target) return;
    if (event.key === "Escape") {
      event.preventDefault();
      if (target === sidebar) menu(false);
      else {
        const cancel = [...target.querySelectorAll("button")].find((b) =>
          /cancel|close|back|hide/i.test(
            b.textContent +
              " " +
              b.getAttribute("aria-label") +
              " " +
              b.getAttribute("onclick"),
          ),
        );
        if (cancel) cancel.click();
        else if (target === activeDialog) dialog(target, false);
      }
    }
    if (event.key === "Tab") {
      const items = focusable(target);
      if (!items.length) return;
      const first = items[0],
        last = items.at(-1);
      if (
        event.shiftKey &&
        (!target.contains(document.activeElement) ||
          document.activeElement === first)
      ) {
        event.preventDefault();
        last.focus();
      } else if (
        !event.shiftKey &&
        (!target.contains(document.activeElement) ||
          document.activeElement === last)
      ) {
        event.preventDefault();
        first.focus();
      }
    }
  });
  // Bring existing application dialogs into the same keyboard and focus behavior.
  const legacyDialogs = new Map();
  function syncDialogs() {
    let index = 0;
    document.querySelectorAll(".staff-content .fixed.inset-0").forEach((el) => {
      if (visible(el)) {
        if (!legacyDialogs.has(el)) {
          legacyDialogs.set(el, document.activeElement);
          el.setAttribute("role", "dialog");
          el.setAttribute("aria-modal", "true");
          const title = el.querySelector("h2,h3");
          if (title) {
            if (!title.id)
              title.id = "staff-dialog-title-" + ++index + "-" + Date.now();
            el.setAttribute("aria-labelledby", title.id);
          }
          el.querySelectorAll("button").forEach((button) => {
            if (
              !button.textContent.trim() &&
              !button.getAttribute("aria-label")
            )
              button.setAttribute(
                "aria-label",
                button.title ||
                  (/close|hide/i.test(button.getAttribute("onclick") || "")
                    ? "Close dialog"
                    : "Dialog action"),
              );
          });
          focusable(el)[0]?.focus();
        }
      } else if (legacyDialogs.has(el)) {
        const origin = legacyDialogs.get(el);
        legacyDialogs.delete(el);
        origin?.focus();
      }
    });
    const locked =
      legacyDialogs.size ||
      (activeDialog && visible(activeDialog)) ||
      sidebar?.classList.contains("is-open");
    if (document.body.style.overflow !== (locked ? "hidden" : ""))
      document.body.style.overflow = locked ? "hidden" : "";
  }
  new MutationObserver(syncDialogs).observe(document.body, {
    subtree: true,
    attributes: true,
    attributeFilter: ["class", "style"],
  });
  syncDialogs();
})();
