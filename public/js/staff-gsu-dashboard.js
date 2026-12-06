(() => {
  "use strict";
  let chart;
  const button = document.getElementById("gsu-refresh"),
    status = document.getElementById("gsu-refresh-status");
  const text = (tag, value, className = "") => {
    const e = document.createElement(tag);
    e.textContent = value;
    e.className = className;
    return e;
  };
  function trend(rows) {
    const labels = rows.map((r) =>
        new Date(Number(r.year), Number(r.month) - 1).toLocaleDateString("en", {
          month: "short",
          year: "2-digit",
        }),
      ),
      values = rows.map((r) => Number(r.count));
    document.getElementById("gsu-chart-summary").textContent = rows.length
      ? values.reduce((a, b) => a + b, 0) +
        " applications in the displayed months."
      : "No submissions recorded in the past year.";
    if (!window.Chart) return;
    if (chart) {
      chart.data.labels = labels;
      chart.data.datasets[0].data = values;
      chart.update("none");
      return;
    }
    chart = new Chart(document.getElementById("gsu-monthly-chart"), {
      type: "bar",
      data: {
        labels,
        datasets: [
          {
            label: "Applications",
            data: values,
            backgroundColor: "#3767b3",
            borderRadius: 5,
            maxBarThickness: 35,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { precision: 0 },
            grid: { color: "#edf1f6" },
          },
          x: { grid: { display: false } },
        },
      },
    });
  }
  trend(JSON.parse(document.getElementById("gsu-monthly-data").textContent));
  function queue(rows) {
    const host = document.getElementById("gsu-review-queue");
    host.replaceChildren();
    if (!rows.length) {
      const row = document.createElement("tr"),
        cell = document.createElement("td");
      cell.colSpan = 4;
      cell.append(
        text("div", "No applications waiting for review.", "staff-empty"),
      );
      row.append(cell);
      host.append(row);
      return;
    }
    rows.forEach((app) => {
      const row = document.createElement("tr"),
        who = document.createElement("td");
      who.append(
        text("strong", app.student_name || "Applicant"),
        text("small", app.application_number),
      );
      const state = document.createElement("td");
      state.append(
        text(
          "span",
          app.status.replaceAll("_", " "),
          "staff-pill " + app.status,
        ),
      );
      const action = document.createElement("td"),
        link = text("a", "Review →", "staff-link");
      link.href = StaffShell.url("gsu/vehicle-pass/view/" + Number(app.id));
      action.append(link);
      row.append(
        who,
        text(
          "td",
          new Date(app.created_at.replace(" ", "T")).toLocaleDateString("en", {
            month: "short",
            day: "numeric",
            year: "numeric",
          }),
        ),
        state,
        action,
      );
      host.append(row);
    });
  }
  function recent(rows) {
    const host = document.getElementById("gsu-recent");
    host.replaceChildren();
    if (!rows.length) {
      host.append(text("div", "No recent applications.", "staff-empty"));
      return;
    }
    rows.slice(0, 6).forEach((app) => {
      const link = document.createElement("a");
      link.href = StaffShell.url("gsu/vehicle-pass/view/" + Number(app.id));
      const details = text("span", "", "details");
      details.append(
        text("strong", app.student_name || "Applicant"),
        text("small", app.application_number),
      );
      link.append(
        details,
        text(
          "span",
          app.status.replaceAll("_", " "),
          "staff-pill " + app.status,
        ),
      );
      host.append(link);
    });
  }
  let busy = false;
  async function refresh() {
    if (busy) return;
    busy = true;
    button.disabled = true;
    try {
      const data = await StaffShell.request("gsu/api/dashboard-stats");
      document
        .querySelectorAll("[data-gsu-stat]")
        .forEach(
          (el) =>
            (el.textContent = Number(
              data.stats[el.dataset.gsuStat] || 0,
            ).toLocaleString()),
        );
      StaffShell.updateCounts(data.stats);
      queue(data.priorityApplications || data.newApplications || []);
      recent(data.recentApplications || []);
      trend(data.monthlyApplications || []);
      status.dataset.state = "ready";
      status.textContent =
        "Updated " +
        new Date().toLocaleTimeString([], {
          hour: "2-digit",
          minute: "2-digit",
        });
    } catch (e) {
      status.dataset.state = "error";
      status.textContent = "Refresh unavailable";
      if (!document.hidden) StaffShell.toast(e.message, "error");
    } finally {
      busy = false;
      button.disabled = false;
    }
  }
  button.addEventListener("click", refresh);
  StaffShell.poll(refresh, 30000);
})();
