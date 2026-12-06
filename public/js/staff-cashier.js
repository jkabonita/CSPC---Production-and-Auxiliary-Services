(() => {
  "use strict";
  const dialog = document.getElementById("receipt-dialog");
  if (!dialog) return;
  const form = document.getElementById("receipt-form"),
    input = document.getElementById("receipt-number"),
    save = document.getElementById("receipt-save"),
    cancel = document.getElementById("receipt-cancel"),
    error = document.getElementById("receipt-error");
  let trigger = null,
    busy = false;
  document.addEventListener("click", (event) => {
    const button = event.target.closest("[data-receipt-entry]");
    if (!button || busy) return;
    trigger = button;
    input.value = button.dataset.or || "";
    error.hidden = true;
    document.getElementById("receipt-title").textContent = input.value
      ? "Edit official receipt"
      : "Record official receipt";
    document.getElementById("receipt-description").textContent =
      button.dataset.reference +
      " · ₱" +
      Number(button.dataset.amount).toLocaleString("en-PH", {
        minimumFractionDigits: 2,
      });
    StaffShell.dialog(dialog, true, button);
    input.focus();
  });
  cancel.addEventListener("click", () => {
    if (!busy) StaffShell.dialog(dialog, false);
  });
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (busy || !trigger || !form.reportValidity()) return;
    const value = input.value.trim();
    if (!value) {
      input.focus();
      return;
    }
    busy = true;
    save.disabled = cancel.disabled = true;
    save.textContent = "Saving…";
    error.hidden = true;
    try {
      const data = await StaffShell.request(
        "cashier/" +
          trigger.dataset.kind +
          "/" +
          trigger.dataset.id +
          "/add-or",
        { method: "POST", body: JSON.stringify({ or_number: value }) },
      );
      const row = trigger.closest("tr");
      row.querySelector("[data-row-receipt]").textContent = value;
      const status = row.querySelector("[data-row-status]");
      if (status) {
        status.textContent = "completed";
        status.className = "staff-pill completed";
      }
      trigger.dataset.or = value;
      trigger.textContent = "Edit OR";
      StaffShell.dialog(dialog, false);
      StaffShell.toast(data.message || "Official receipt saved.", "success");
      const queue = row.closest("[data-receipt-queue]");
      if (queue) {
        const body = row.parentElement;
        row.remove();
        const remaining = body.querySelectorAll("[data-receipt-entry]");
        queue.querySelector("[data-queue-count]").textContent =
          remaining.length;
        if (!remaining.length) {
          const tr = document.createElement("tr"),
            td = document.createElement("td");
          td.colSpan = 6;
          td.className = "staff-empty";
          td.textContent = "All receipts in this queue have been recorded.";
          tr.append(td);
          body.append(tr);
        }
        const next = remaining[0] || queue.querySelector("h2");
        next.tabIndex = next.tagName === "H2" ? -1 : 0;
        next.focus();
      }
      if (document.querySelector("[data-cashier-stat]")) {
        StaffShell.request("cashier/api/stats")
          .then((stats) =>
            document.querySelectorAll("[data-cashier-stat]").forEach((el) => {
              if (stats[el.dataset.cashierStat] === undefined) return;
              const value = Number(stats[el.dataset.cashierStat]);
              el.textContent =
                el.dataset.money === "1"
                  ? "₱" +
                    value.toLocaleString("en-PH", {
                      minimumFractionDigits: 2,
                      maximumFractionDigits: 2,
                    })
                  : value.toLocaleString();
            }),
          )
          .catch(() => {});
      }
    } catch (e) {
      error.textContent = e.message;
      error.hidden = false;
      input.focus();
    } finally {
      busy = false;
      save.disabled = cancel.disabled = false;
      save.textContent = "Save receipt";
    }
  });
})();
