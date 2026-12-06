// Run on ?page=pending&mock=1. Browser-only receipt responses.
(async () => {
  const old = window.fetch,
    checks = [],
    check = (ok, label) => {
      if (!ok) throw new Error(label);
      checks.push(label);
    };
  try {
    window.fetch = async () =>
      new Response(
        JSON.stringify({ success: true, message: "Receipt saved." }),
        { headers: { "Content-Type": "application/json" } },
      );
    for (const kind of ["order", "vehicle-pass"]) {
      const trigger = document.querySelector('[data-kind="' + kind + '"]'),
        section = trigger.closest("[data-receipt-queue]");
      trigger.click();
      document.getElementById("receipt-number").value = "DEMO-" + kind;
      document
        .getElementById("receipt-form")
        .dispatchEvent(
          new Event("submit", { bubbles: true, cancelable: true }),
        );
      await new Promise((r) => setTimeout(r, 15));
      check(
        !section.querySelector("[data-receipt-entry]"),
        "Completed " + kind + " leaves the awaiting-receipt queue",
      );
      check(
        section.querySelector("[data-queue-count]").textContent === "0" &&
          section.textContent.includes("All receipts"),
        "Completed " + kind + " shows an accurate count and empty state",
      );
      check(
        document.activeElement === section.querySelector("h2"),
        "Completed " + kind + " returns focus to the queue heading",
      );
    }
    return JSON.stringify({ passed: checks.length, checks });
  } finally {
    window.fetch = old;
  }
})();
