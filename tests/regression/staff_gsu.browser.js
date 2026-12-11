// Run via agent-browser eval --stdin on the isolated staff fixture.
(async () => {
  const checks = [],
    check = (ok, label) => {
      if (!ok) throw new Error(label);
      checks.push(label);
    };
  const frame = document.createElement("iframe");
  frame.style.cssText =
    "position:fixed;inset:0;width:100vw;height:100vh;border:0;z-index:99999;background:white";
  document.body.append(frame);
  async function page(name, extra = "") {
    const target = "/?page=" + name + "&mock=1" + extra;
    frame.src = target;
    await new Promise((resolve, reject) => {
      const started = Date.now();
      const timer = setInterval(() => {
        if (frame.contentWindow.location.href.endsWith(target) && frame.contentDocument.readyState !== "loading" && frame.contentWindow.StaffShell) {
          clearInterval(timer); resolve();
        } else if (Date.now() - started > 20000) {
          clearInterval(timer); reject(new Error("Preview did not initialize: " + target));
        }
      }, 25);
    });
    await new Promise((r) => setTimeout(r, 100));
    return [frame.contentWindow, frame.contentDocument];
  }
  try {
    let [win, doc] = await page("applications");
    win.filterApplications("pending", "status");
    check(
      [...doc.querySelectorAll(".application-row")].filter(
        (e) => e.style.display !== "none",
      ).length === 1,
      "Status tabs filter the application list",
    );
    doc.getElementById("searchInput").value = "No such applicant";
    win.applyUnifiedSearch();
    check(
      doc.getElementById("empty-state-row").style.display !== "none",
      "Unmatched application search has a clear empty state",
    );
    win.clearUnifiedSearch();
    check(
      doc.getElementById("empty-state-row").style.display === "none",
      "Clearing search restores the matching queue",
    );
    const before = win.__staffFixtureRequests.length;
    win.showParkingPolicyModal();
    await Promise.resolve();
    check(
      win.StaffShell.isEditing(),
      "Open legacy dialogs suspend background refresh",
    );
    win.refreshVehiclePassData();
    check(
      win.__staffFixtureRequests.length === before,
      "Application refresh leaves an open dialog intact",
    );
    check(
      doc.getElementById("parkingPolicyModal").contains(doc.activeElement),
      "Legacy policy dialog receives keyboard focus",
    );
    doc.dispatchEvent(
      new win.KeyboardEvent("keydown", { key: "Escape", bubbles: true }),
    );
    check(
      doc.getElementById("parkingPolicyModal").classList.contains("hidden"),
      "Escape closes the policy dialog",
    );
    [win, doc] = await page("approved");
    const row = doc.querySelector("[data-app-id]");
    doc.getElementById("filter-date").value = "week";
    row.dataset.approvedDate = "2026-01-02";
    win.filterApprovedApplications();
    check(
      row.style.display === "none",
      "This-week filter rejects older dates in the same year",
    );
    const today = new Date();
    row.dataset.approvedDate = [
      today.getFullYear(),
      String(today.getMonth() + 1).padStart(2, "0"),
      String(today.getDate()).padStart(2, "0"),
    ].join("-");
    win.filterApprovedApplications();
    check(
      row.style.display === "",
      "This-week filter includes current approvals",
    );
    doc.getElementById("filter-date").value = "";
    doc.getElementById("search-approved").value = "No such applicant";
    win.filterApprovedApplications();
    const intervals = [],
      oldInterval = win.setInterval,
      oldTimeout = win.setTimeout;
    let redirect = false;
    win.setInterval = (callback) => {
      intervals.push(callback);
      return 0;
    };
    win.setTimeout = (callback, delay) => {
      if (delay === 2000) {
        redirect = true;
        return 0;
      }
      return oldTimeout(callback, 0);
    };
    win.initializeRealTimeUpdates();
    await new Promise((r) => setTimeout(r, 10));
    check(!redirect, "Full-access staff can remain on the approved page");
    await intervals.find((fn) => fn.name === "refreshApprovedData")();
    check(
      doc.getElementById("showing-count").textContent === "0" &&
        doc.getElementById("approved-filter-empty"),
      "Approved refresh reapplies search and visible counts",
    );
    win.setInterval = oldInterval;
    win.setTimeout = oldTimeout;
    [win, doc] = await page("approved", "&access=partial");
    check(
      doc.querySelectorAll(".staff-nav a").length === 1 &&
        doc
          .querySelector(".staff-nav a")
          .href.endsWith("/gsu/vehicle-pass/approved"),
      "Partial-access navigation only exposes approved passes",
    );
    [win, doc] = await page("details");
    win.updateStatus(900001, "under_review");
    await Promise.resolve();
    const modal = doc.getElementById("statusUpdateModal");
    check(
      modal.contains(doc.activeElement) &&
        modal.getAttribute("aria-modal") === "true",
      "Application review dialog has focus and dialog semantics",
    );
    check(
      !doc.getElementById("resubmissionSection").classList.contains("hidden"),
      "Under-review action retains document resubmission controls",
    );
    doc.dispatchEvent(
      new win.KeyboardEvent("keydown", { key: "Escape", bubbles: true }),
    );
    await new Promise((resolve) => setTimeout(resolve, 0));
    check(
      modal.classList.contains("hidden") && !win.__staffFixtureErrors.length,
      "Escape closes review without touching conditionally absent dialogs",
    );
    win.closeStatusModal();
    let printed = "";
    const originalOpen = win.open,
      originalTimeout = win.setTimeout;
    win.open = () => ({
      document: { write: (html) => (printed = html), close: () => {} },
      print: () => {},
    });
    win.printApplication();
    check(
      printed.includes("VEHICLE PASS APPLICATION") &&
        printed.includes("paxs-logo.png"),
      "Application print retains details and the project logo",
    );
    win.open = () => null;
    win.printApplication();
    check(
      doc
        .getElementById("toast-container")
        .textContent.includes("allow pop-ups"),
      "Blocked print windows give useful feedback",
    );
    win.open = originalOpen;
    win.setTimeout = originalTimeout;
    [win, doc] = await page("statistics");
    win.updateChartsData([
      {
        year: new Date().getFullYear(),
        month: 12,
        count: 9,
        approved_count: 4,
      },
    ]);
    check(
      win.monthlyChart.data.datasets[0].data.length === 12 &&
        win.monthlyChart.data.datasets[0].data[11] === 9,
      "Monthly statistics stay aligned to calendar months",
    );
    check(
      !win.__staffFixtureErrors.length,
      "GSU pages complete interactions without JavaScript errors",
    );
    return JSON.stringify({ passed: checks.length, checks });
  } finally {
    frame.remove();
  }
})();
