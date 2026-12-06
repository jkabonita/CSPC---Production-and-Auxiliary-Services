// Run on ?page=gsu&mock=1. Mock dashboard reads; no application writes.
(async () => {
  const checks = [],
    check = (ok, label) => {
      if (!ok) throw new Error(label);
      checks.push(label);
    },
    oldFetch = window.fetch;
  const button = document.getElementById("gsu-refresh"),
    json = (body) =>
      new Response(JSON.stringify(body), {
        headers: { "Content-Type": "application/json" },
      }),
    wait = () => new Promise((r) => setTimeout(r, 20));
  try {
    const app = {
      id: 900001,
      student_name: "<img src=x onerror=alert(1)>",
      application_number: "VP-DEMO-002",
      created_at: "2026-12-07 09:00:00",
      status: "pending",
    };
    window.fetch = async () =>
      json({
        success: true,
        stats: { pending: 8, under_review: 3, approved: 11, total: 22 },
        priorityApplications: [app],
        recentApplications: [app],
        monthlyApplications: [{ year: 2026, month: 12, count: 22 }],
      });
    button.click();
    await wait();
    check(
      document.querySelector('[data-gsu-stat="pending"]').textContent === "8",
      "Overview consumes the dashboard statistics contract",
    );
    check(
      document.getElementById("staff-pending-count").textContent === "8",
      "Navigation queue badge refreshes with the same request",
    );
    check(
      document
        .getElementById("gsu-review-queue")
        .textContent.includes("VP-DEMO-002") &&
        document
          .getElementById("gsu-recent")
          .textContent.includes("VP-DEMO-002"),
      "Queue and recent activity refresh together",
    );
    check(
      !document.querySelector("#gsu-review-queue img,#gsu-recent img"),
      "Applicant names render as text during live updates",
    );
    check(
      document
        .getElementById("gsu-refresh-status")
        .textContent.includes("Updated") && !button.disabled,
      "Successful refresh reports its timestamp and restores controls",
    );
    window.fetch = async () => new Response("", { status: 500 });
    button.click();
    await wait();
    check(
      document.querySelector('[data-gsu-stat="pending"]').textContent === "8" &&
        document.getElementById("gsu-refresh-status").dataset.state === "error",
      "Failed refresh preserves the last values and reports unavailable status",
    );
    const oldInterval = window.setInterval;
    let tick,
      calls = 0,
      resolve;
    window.setInterval = (callback) => {
      tick = callback;
      return 0;
    };
    StaffShell.poll(() => {
      calls++;
      return new Promise((r) => (resolve = r));
    });
    window.setInterval = oldInterval;
    const first = tick();
    await tick();
    check(calls === 1, "Background refresh does not overlap requests");
    resolve();
    await first;
    confirmLogout();
    await tick();
    check(calls === 1, "Background refresh pauses while a dialog is open");
    hideLogoutModal();
    return JSON.stringify({ passed: checks.length, checks });
  } finally {
    window.fetch = oldFetch;
  }
})();
