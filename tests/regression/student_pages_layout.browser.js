(async () => {
  if (location.hostname !== "127.0.0.1" || location.port !== "8099")
    throw new Error("Use the isolated student fixture.");
  const checks = [];
  const pages = window.__studentLayoutPage
    ? [window.__studentLayoutPage]
    : ["products", "orders", "vehicle-pass", "profile"];
  const frame = document.createElement("iframe");
  Object.assign(frame.style, {
    position: "fixed",
    inset: "0",
    height: "900px",
    border: "0",
    zIndex: "15000",
  });
  document.body.append(frame);
  try {
    for (const page of pages) {
      for (const width of [320, 390, 768, 1024, 1199, 1200, 1440]) {
        frame.style.width = width + "px";
        await new Promise((resolve, reject) => {
          frame.onload = resolve;
          frame.onerror = reject;
          frame.src = "/?page=" + page + "&mock=1";
        });
        await new Promise((resolve) => setTimeout(resolve, 100));
        const doc = frame.contentDocument,
          win = frame.contentWindow;
        if (
          !doc.querySelector(".portal-page") ||
          doc.querySelectorAll("h1").length !== 1
        )
          throw new Error(page + ": missing page content");
        if (doc.documentElement.scrollWidth > width + 1)
          throw new Error(page + ": horizontal overflow at " + width);
        const ids = [...doc.querySelectorAll("[id]")].map((node) => node.id);
        if (ids.length !== new Set(ids).size)
          throw new Error(page + ": duplicate IDs");
        if (win.__fixtureErrors.length)
          throw new Error(page + ": " + win.__fixtureErrors.join(", "));
        checks.push(page + " at " + width + "px");
      }
    }
    for (const page of pages) {
      for (const state of ["empty", "escaping"]) {
        frame.style.width = "390px";
        await new Promise((resolve) => {
          frame.onload = resolve;
          frame.src = "/?page=" + page + "&state=" + state + "&mock=1";
        });
        await new Promise((resolve) => setTimeout(resolve, 100));
        if (
          !frame.contentDocument.querySelector(".portal-page") ||
          frame.contentWindow.__fixtureErrors.length
        )
          throw new Error(page + ": " + state + " failed");
        if (frame.contentDocument.querySelector('.portal-page img[src="x"]'))
          throw new Error(page + ": unescaped fixture content");
        checks.push(page + " " + state + " state");
      }
    }
    return { passed: checks.length, checks };
  } finally {
    frame.remove();
  }
})();
