(async () => {
  if (location.hostname !== "127.0.0.1" || location.port !== "8099")
    throw new Error("Use the isolated student fixture.");
  const checks = [],
    check = (ok, label) => {
      if (!ok) throw new Error(label);
      checks.push(label);
    };
  const tick = (ms = 50) => new Promise((resolve) => setTimeout(resolve, ms));
  const frame = document.createElement("iframe");
  Object.assign(frame.style, {
    position: "fixed",
    inset: "0",
    width: "390px",
    height: "900px",
    border: "0",
    zIndex: "15000",
  });
  document.body.append(frame);
  async function open(page) {
    const target = "/?page=" + page + "&mock=1";
    frame.src = target;
    await new Promise((resolve, reject) => {
      const started = Date.now();
      const timer = setInterval(() => {
        if (frame.contentWindow.location.href.endsWith(target) && frame.contentDocument.readyState !== "loading" && frame.contentWindow.StudentShell) {
          clearInterval(timer); resolve();
        } else if (Date.now() - started > 20000) {
          clearInterval(timer); reject(new Error("Preview did not initialize: " + target));
        }
      }, 25);
    });
    await tick(100);
    return [frame.contentWindow, frame.contentDocument];
  }
  try {
    let [win, doc] = await open("orders");
    const visible = () =>
      [...doc.querySelectorAll(".order-item")].filter(
        (node) => node.style.display !== "none",
      );
    doc.getElementById("tab-ready").click();
    await tick();
    check(
      visible().length === 1 && visible()[0].dataset.status === "ready",
      "Ready tab filters the list without another dialog",
    );
    check(
      doc.getElementById("tab-ready").getAttribute("aria-pressed") === "true" &&
        doc.getElementById("status-filter").value === "ready",
      "Status button and dropdown stay synchronized",
    );
    const search = doc.getElementById("orders-search");
    search.value = "does-not-exist";
    search.dispatchEvent(new win.Event("input"));
    await tick(200);
    check(
      !doc.getElementById("no-results").classList.contains("hidden"),
      "No matching orders has a visible recovery state",
    );
    win.clearAllFilters();
    await tick();
    check(
      visible().length === 6 &&
        doc.getElementById("tab-all").getAttribute("aria-pressed") === "true",
      "Reset restores all orders and status state",
    );
    search.value = "<img src=x onerror=alert(1)>";
    search.dispatchEvent(new win.Event("input"));
    await tick(200);
    check(
      !doc.querySelector("#active-filters img, #search-results img") &&
        doc.getElementById("active-filters").textContent.includes("<img"),
      "Search summaries render entered text safely",
    );
    win.clearAllFilters();
    doc.getElementById("sort-filter").value = "amount-high";
    doc.getElementById("sort-filter").dispatchEvent(new win.Event("change"));
    check(
      Number(doc.querySelector(".order-item").dataset.amount) === 500,
      "Amount sorting reorders the cards",
    );
    doc.querySelector('[onclick^="cancelOrder"]').click();
    await tick();
    check(
      doc.getElementById("cancel-order-modal") &&
        !win.__fixtureRequests.some((request) => request.method === "POST"),
      "Cancel opens a confirmation without changing an order",
    );
    doc.dispatchEvent(
      new win.KeyboardEvent("keydown", { key: "Escape", bubbles: true }),
    );
    await tick(350);
    check(
      !doc.getElementById("cancel-order-modal") &&
        win.__fixtureErrors.length === 0,
      "Escape closes order confirmation without browser errors",
    );

    [win, doc] = await open("profile");
    doc.getElementById("tab-personal").focus();
    doc.activeElement.dispatchEvent(
      new win.KeyboardEvent("keydown", { key: "ArrowRight", bubbles: true }),
    );
    await tick(150);
    check(
      doc.activeElement.id === "tab-security" &&
        !doc.getElementById("content-security").classList.contains("hidden"),
      "Arrow key opens and focuses the next profile tab",
    );
    doc.getElementById("tab-activity").click();
    check(
      doc.getElementById("tab-activity").getAttribute("aria-selected") ===
        "true" &&
        doc.getElementById("content-security").classList.contains("hidden"),
      "Profile tabs expose the selected state",
    );
    doc.querySelector(".page-heading a").click();
    check(
      !doc.getElementById("content-personal").classList.contains("hidden") &&
        !doc.getElementById("full_name").readOnly,
      "Edit details returns to editable profile fields",
    );
    check(
      doc
        .querySelector(".profile-id-reminder")
        .textContent.includes("You can continue using the portal"),
      "Optional school ID and office submission guidance remain visible",
    );
    check(
      !win.__fixtureRequests.some((request) => request.method === "POST") &&
        win.__fixtureErrors.length === 0,
      "Profile navigation performs no account mutations or browser errors",
    );

    [win, doc] = await open("vehicle-pass");
    const requirements = doc.querySelector(".vehicle-requirements");
    requirements.querySelector("summary").click();
    check(
      requirements.open &&
        requirements.textContent.includes("Certificate of Registration"),
      "Requirements expand with the required documents",
    );
    doc.querySelector('[onclick="showParkingPolicyModal()"]').click();
    check(
      !doc.getElementById("parkingPolicyModal").classList.contains("hidden"),
      "Parking policy opens",
    );
    doc.dispatchEvent(
      new win.KeyboardEvent("keydown", { key: "Escape", bubbles: true }),
    );
    check(
      doc.getElementById("parkingPolicyModal").classList.contains("hidden"),
      "Escape closes the parking policy",
    );
    doc.querySelector('[onclick^="showCancelModal"]').click();
    check(
      !doc.getElementById("cancelModal").classList.contains("hidden") &&
        !win.__fixtureRequests.some((request) => request.method === "POST"),
      "Vehicle cancellation opens confirmation only",
    );
    doc.dispatchEvent(
      new win.KeyboardEvent("keydown", { key: "Escape", bubbles: true }),
    );
    check(
      doc.getElementById("cancelModal").classList.contains("hidden") &&
        win.__fixtureErrors.length === 0,
      "Vehicle confirmation closes without browser errors",
    );

    await tick(5500);
    check(
      doc.querySelectorAll(".vehicle-application .bg-meta-3").length > 0,
      "Approved status badges remain visible after alert timeout",
    );

    [win, doc] = await open("products");
    win.toggleCartModal();
    await tick(100);
    check(
      !doc.getElementById("empty-cart-message").classList.contains("hidden") &&
        doc.getElementById("cart-summary").classList.contains("hidden"),
      "Empty cart has no zero subtotal or duplicate footer actions",
    );
    check(
      doc.getElementById("cart-modal").dataset.cartState === "empty",
      "Empty cart uses centered drawer presentation",
    );
    win.cartManager.items = [
      {
        id: 21,
        product_id: 900000,
        name: "Fixture shirt",
        price: 250,
        adjusted_price: 250,
        quantity: 1,
        stock: 10,
        total: 250,
      },
    ];
    win.cartManager.renderCartItems();
    check(
      !doc.getElementById("cart-summary").classList.contains("hidden") &&
        win.getSelectedCartItems().length === 1,
      "Filled carts restore selection and checkout",
    );
    win.cartManager.items = [];
    win.cartManager.renderCartItems();
    check(
      doc
        .getElementById("cart-select-all-container")
        .classList.contains("hidden") &&
        win.getSelectedCartItems().length === 0,
      "Returning to an empty cart clears selection controls",
    );
    win.toggleCartModal();
    const original = win.openVariationModal;
    let action;
    win.openVariationModal = (id, mode) => {
      action = [id, mode];
    };
    doc.querySelector(".catalog-actions button").click();
    check(
      action[0] === 900000 && action[1] === "cart",
      "Add to cart still opens product options",
    );
    doc.querySelector(".catalog-actions button:nth-child(2)").click();
    check(
      action[1] === "buy_now",
      "Buy now still selects quantity and variations",
    );
    win.openVariationModal = original;
    const requests = [];
    win.fetch = async (input) => {
      const requested = new URL(String(input), win.location.href);
      requests.push(requested);
      const fixture = new URL("/?page=products&mock=1", location.href);
      for (const key of ["search", "category", "sort", "availability"])
        if (requested.searchParams.has(key))
          fixture.searchParams.set(key, requested.searchParams.get(key));
      const html = await new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open("GET", fixture.href);
        xhr.onload = () => resolve(xhr.responseText);
        xhr.onerror = reject;
        xhr.send();
      });
      return new Response(html);
    };
    const productSearch = doc.getElementById("product-search");
    productSearch.value = "Tote";
    productSearch.dispatchEvent(new win.Event("input"));
    await tick(550);
    check(
      doc.querySelectorAll(".catalog-card").length === 1 &&
        doc.querySelector(".catalog-card h3").textContent === "Campus Tote Bag",
      "Product search renders filtered results",
    );
    check(requests.length === 1, "One product search sends one request");
    win.clearAllFilters();
    await tick(150);
    doc.querySelector('[data-availability="inactive"]').click();
    await tick(150);
    check(
      doc.querySelectorAll(".catalog-card").length === 1 &&
        doc.querySelector(".catalog-card h3").textContent === "Campus Jacket",
      "Availability filters show out-of-stock products",
    );
    doc.querySelector("[data-catalog-page]:last-child").click();
    await tick(150);
    check(
      requests.at(-1).searchParams.get("availability") === "inactive" &&
        requests.at(-1).searchParams.get("page") === "2",
      "Pagination preserves the availability filter",
    );
    win.fetch = async () => {
      throw new Error("Fixture network failure");
    };
    win.clearAllFilters();
    await tick();
    check(
      doc
        .getElementById("catalog-feedback")
        .textContent.includes("Try again") &&
        doc.querySelectorAll(".catalog-card").length === 1 &&
        doc.getElementById("catalog-results").getAttribute("aria-busy") ===
          "false",
      "Failed catalog requests retain prior results and offer retry",
    );
    const html = doc.documentElement.outerHTML;
    let finishOld;
    win.fetch = () =>
      new Promise((resolve) => {
        finishOld = resolve;
      });
    productSearch.value = "old";
    win.filterProducts();
    await tick();
    win.fetch = async () =>
      new Response(html.replaceAll("Campus Jacket", "Newest result"));
    productSearch.value = "new";
    win.filterProducts();
    await tick();
    finishOld(new Response(html));
    await tick();
    check(
      doc
        .querySelector(".catalog-card")
        .textContent.includes("Newest result") &&
        win.location.search.includes("search=new"),
      "Late search responses cannot overwrite newer results",
    );
    win.history.replaceState({}, "", "/student/products?search=back");
    win.dispatchEvent(new win.PopStateEvent("popstate"));
    await tick();
    check(
      productSearch.value === "back",
      "History navigation restores the product filters",
    );
    check(
      win.__fixtureErrors.length === 0,
      "Catalog interactions have no browser errors",
    );
    return { passed: checks.length, checks };
  } finally {
    frame.remove();
  }
})();
