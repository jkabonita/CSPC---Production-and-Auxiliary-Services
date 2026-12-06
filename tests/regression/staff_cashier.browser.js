// Run on ?page=cashier&mock=1. All receipt responses remain in the browser.
(async () => {
  const results = [],
    check = (ok, label) => {
      if (!ok) throw new Error(label);
      results.push(label);
    };
  const oldFetch = window.fetch,
    json = (body) =>
      new Response(JSON.stringify(body), {
        headers: { "Content-Type": "application/json" },
      });
  const form = document.getElementById("receipt-form"),
    dialog = document.getElementById("receipt-dialog"),
    input = document.getElementById("receipt-number"),
    save = document.getElementById("receipt-save");
  const trigger = document.querySelector('[data-kind="order"]'),
    row = trigger.closest("tr");
  try {
    trigger.click();
    check(
      dialog.contains(document.activeElement) &&
        document.activeElement === input,
      "Receipt dialog focuses its input",
    );
    check(
      document
        .getElementById("receipt-description")
        .textContent.includes("450.00"),
      "Receipt shows reference and amount",
    );
    let requests = [],
      resolve;
    window.fetch = (url, options) => {
      requests.push({ url: String(url), options });
      return new Promise((r) => (resolve = r));
    };
    input.value = "OR-DEMO-42";
    form.dispatchEvent(
      new Event("submit", { bubbles: true, cancelable: true }),
    );
    form.dispatchEvent(
      new Event("submit", { bubbles: true, cancelable: true }),
    );
    check(
      requests.length === 1 && save.disabled,
      "Duplicate submits are blocked while saving",
    );
    check(
      requests[0].url.endsWith("/cashier/order/900002/add-or") &&
        JSON.parse(requests[0].options.body).or_number === "OR-DEMO-42",
      "Uses canonical receipt route and JSON payload",
    );
    check(
      requests[0].options.headers.get("X-Requested-With") === "XMLHttpRequest",
      "Receipt sends the required AJAX header",
    );
    resolve(
      json({ success: false, message: "This receipt number is already used." }),
    );
    await new Promise((r) => setTimeout(r, 10));
    check(
      !dialog.classList.contains("hidden") &&
        input.value === "OR-DEMO-42" &&
        !save.disabled,
      "Failed receipt preserves input and allows retry",
    );
    check(
      document
        .getElementById("receipt-error")
        .textContent.includes("already used"),
      "Server validation appears in the dialog",
    );
    window.fetch = async () =>
      json({ success: true, message: "Receipt saved." });
    form.dispatchEvent(
      new Event("submit", { bubbles: true, cancelable: true }),
    );
    await new Promise((r) => setTimeout(r, 10));
    check(
      dialog.classList.contains("hidden") &&
        row.querySelector("[data-row-receipt]").textContent === "OR-DEMO-42",
      "Successful receipt updates the row without reloading",
    );
    check(
      row.querySelector("[data-row-status]").textContent === "completed" &&
        trigger.dataset.or === "OR-DEMO-42",
      "Completed status and editable receipt stay in sync",
    );
    const pass = document.querySelector('[data-kind="vehicle-pass"]');
    pass.click();
    input.value = "VP-OR-DEMO";
    requests = [];
    window.fetch = async (url, options) => {
      requests.push({ url: String(url), options });
      return json({ success: true });
    };
    form.dispatchEvent(
      new Event("submit", { bubbles: true, cancelable: true }),
    );
    await new Promise((r) => setTimeout(r, 10));
    check(
      requests[0].url.endsWith("/cashier/vehicle-pass/900001/add-or"),
      "Vehicle pass uses the canonical receipt route",
    );
    check(
      pass.closest("tr").querySelector("[data-row-receipt]").textContent ===
        "VP-OR-DEMO",
      "Vehicle pass receipt updates in place",
    );
    window.fetch = async () =>
      new Response("<html>Error</html>", { status: 500 });
    trigger.click();
    form.dispatchEvent(
      new Event("submit", { bubbles: true, cancelable: true }),
    );
    await new Promise((r) => setTimeout(r, 10));
    check(
      !save.disabled &&
        document
          .getElementById("receipt-error")
          .textContent.includes("try again"),
      "Non-JSON server failure restores controls",
    );
    document.getElementById("receipt-cancel").click();
    check(
      dialog.classList.contains("hidden") && document.activeElement === trigger,
      "Cancel restores the original action focus",
    );
    StaffShell.toast("<img src=x onerror=alert(1)>", "error");
    check(
      !document.querySelector("#toast-container img"),
      "Notifications display messages as text",
    );
    return JSON.stringify({ passed: results.length, checks: results });
  } finally {
    window.fetch = oldFetch;
    StaffShell.dialog(dialog, false);
  }
})();
