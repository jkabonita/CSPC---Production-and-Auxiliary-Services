// Synthetic read responses only. No application controller is reached by this fixture.
window.__staffFixtureErrors = [];
window.addEventListener("error", (event) =>
  window.__staffFixtureErrors.push(event.message),
);
window.addEventListener("unhandledrejection", (event) =>
  window.__staffFixtureErrors.push(String(event.reason)),
);
window.__staffFixtureRequests = [];
window.fetch = async (url, options = {}) => {
  window.__staffFixtureRequests.push({
    url: String(url),
    method: options.method || "GET",
  });
  const json = (body) =>
    new Response(JSON.stringify(body), {
      headers: { "Content-Type": "application/json" },
    });
  if (options.method && options.method !== "GET")
    return json({ success: false, message: "Fixture writes are disabled." });
  if (String(url).includes("check-access-level"))
    return json({
      success: true,
      access_level: window.GSU_CONFIG?.accessLevel || "full",
    });
  if (String(url).includes("get-approved-applications"))
    return json({
      success: true,
      html: document.getElementById("approved-table-body")?.innerHTML,
      stats: { total_approved: 1 },
    });
  if (String(url).includes("dashboard-stats"))
    return json({
      success: true,
      stats: {
        total: 14,
        pending: 4,
        under_review: 2,
        approved: 6,
        rejected: 1,
        expired: 1,
      },
      priorityApplications: [],
      recentApplications: [],
      monthlyApplications: [],
    });
  return json({
    success: true,
    applications: [],
    statistics: {
      total_applications: 0,
      pending: 0,
      under_review: 0,
      approved: 0,
      rejected: 0,
      expired: 0,
    },
  });
};
