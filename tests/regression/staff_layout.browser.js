// Run via agent-browser eval --stdin on the isolated staff fixture at each viewport.
(async () => {
  const pages = [
    "cashier",
    "pending",
    "payments",
    "history",
    "gsu",
    "applications",
    "approved",
    "details",
    "statistics",
    "receipt",
    "login",
  ];
  const results = [];
  const frame = document.createElement("iframe");
  frame.style.cssText =
    "position:fixed;inset:0;width:100vw;height:100vh;border:0;z-index:99999;background:white";
  document.body.append(frame);
  try {
    for (const page of pages) {
      await new Promise((resolve, reject) => {
        frame.onload = resolve;
        frame.onerror = reject;
        frame.src = "/?page=" + page + "&mock=1";
      });
      const win = frame.contentWindow,
        doc = win.document;
      await new Promise((resolve) => setTimeout(resolve, 120));
      const check = (ok, label) => {
        if (!ok) throw new Error(page + " at " + innerWidth + "px: " + label);
      };
      check(
        doc.documentElement.scrollWidth <= win.innerWidth,
        "No document overflow (" + doc.documentElement.scrollWidth + ")",
      );
      check(
        !/Undefined array key|Undefined variable|Fatal error/.test(
          doc.body.textContent,
        ),
        "View renders without PHP diagnostics",
      );
      const ids = [...doc.querySelectorAll("[id]")].map((el) => el.id);
      check(new Set(ids).size === ids.length, "Unique element IDs");
      check(
        !win.__staffFixtureErrors?.length,
        "No JavaScript errors: " + win.__staffFixtureErrors,
      );
      if (win.StaffShell) {
        const side = doc.getElementById("staff-sidebar"),
          menu = doc.getElementById("staff-menu-toggle");
        if (win.innerWidth < 1024) {
          check(side.inert, "Offscreen navigation cannot receive focus");
          menu.click();
          check(
            !side.inert && menu.getAttribute("aria-expanded") === "true",
            "Mobile navigation opens",
          );
          doc.dispatchEvent(
            new win.KeyboardEvent("keydown", { key: "Escape", bubbles: true }),
          );
          check(
            side.inert &&
              menu.getAttribute("aria-expanded") === "false" &&
              doc.activeElement === menu,
            "Escape closes navigation and restores focus",
          );
        } else
          check(
            !side.inert && getComputedStyle(menu).display === "none",
            "Desktop navigation is available",
          );
        win.confirmLogout();
        const dialog = doc.getElementById("logout-modal");
        check(
          !dialog.classList.contains("hidden") &&
            dialog.contains(doc.activeElement),
          "Logout dialog receives focus",
        );
        doc.dispatchEvent(
          new win.KeyboardEvent("keydown", { key: "Escape", bubbles: true }),
        );
        check(
          dialog.classList.contains("hidden"),
          "Escape closes logout dialog",
        );
      }
      await new Promise((resolve) => setTimeout(resolve, 0));
      check(
        !win.__staffFixtureErrors?.length,
        "No errors after navigation and dialog keyboard interactions: " +
          win.__staffFixtureErrors,
      );
      results.push({
        page,
        width: win.innerWidth,
        overflow: doc.documentElement.scrollWidth,
      });
    }
    return JSON.stringify({ passed: results.length, results });
  } finally {
    frame.remove();
  }
})();
