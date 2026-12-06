(() => {
  "use strict";
  const form = document.getElementById("catalog-filter-form");
  const results = document.getElementById("catalog-results");
  const feedback = document.getElementById("catalog-feedback");
  if (!form || !results) return;
  let timer;
  let request;
  let revision = 0;
  const filtersUrl = () => {
    const url = new URL(form.action);
    for (const [key, raw] of new FormData(form)) {
      const value = String(raw).trim();
      if (value && !(key === "sort" && value === "name"))
        url.searchParams.set(key, value);
    }
    return url;
  };
  async function load(url, push = true) {
    clearTimeout(timer);
    request?.abort();
    request = new AbortController();
    const current = ++revision;
    results.setAttribute("aria-busy", "true");
    feedback.textContent = "Updating products…";
    try {
      const response = await fetch(url, {
        signal: request.signal,
        headers: { "X-Requested-With": "XMLHttpRequest" },
      });
      if (!response.ok) throw new Error("Products could not load.");
      const doc = new DOMParser().parseFromString(
        await response.text(),
        "text/html",
      );
      const next = doc.getElementById("catalog-results");
      if (!next) throw new Error("Products could not load.");
      if (current !== revision) return;
      results.replaceChildren(...next.childNodes);
      if (push && url.href !== location.href) history.pushState({}, "", url);
      syncFilters(url);
      feedback.textContent =
        results.querySelector(".catalog-results-heading p")?.textContent +
        " found.";
    } catch (error) {
      if (error.name !== "AbortError" && current === revision) {
        feedback.textContent =
          "Couldn’t update products. Your previous results are still here. ";
        const retry = document.createElement("button");
        retry.type = "button";
        retry.className = "page-reset";
        retry.textContent = "Try again";
        retry.addEventListener("click", () => load(url, push));
        feedback.append(retry);
      }
    } finally {
      if (current === revision) results.setAttribute("aria-busy", "false");
    }
  }
  function syncFilters(url) {
    for (const name of ["search", "category", "sort", "availability"])
      form.elements[name].value =
        url.searchParams.get(name) || (name === "sort" ? "name" : "");
    document.querySelectorAll("[data-availability]").forEach((link) => {
      link.setAttribute(
        "aria-current",
        String(link.dataset.availability === form.elements.availability.value),
      );
      const next = filtersUrl();
      if (link.dataset.availability)
        next.searchParams.set("availability", link.dataset.availability);
      else next.searchParams.delete("availability");
      link.href = next.href;
    });
  }
  window.filterProducts = window.searchProducts = () => load(filtersUrl());
  window.clearSearch = () => {
    form.elements.search.value = "";
    load(filtersUrl());
  };
  window.clearAllFilters = () => {
    form.reset();
    for (const name of ["search", "category", "availability"])
      form.elements[name].value = "";
    form.elements.sort.value = "name";
    load(filtersUrl());
  };
  form.addEventListener("submit", (event) => {
    event.preventDefault();
    load(filtersUrl());
  });
  form.elements.search.addEventListener("input", () => {
    clearTimeout(timer);
    request?.abort();
    revision++;
    results.setAttribute("aria-busy", "false");
    timer = setTimeout(() => load(filtersUrl()), 300);
  });
  for (const name of ["category", "sort"])
    form.elements[name].addEventListener("change", () => load(filtersUrl()));
  document.addEventListener("click", (event) => {
    const link = event.target.closest(
      "[data-availability], [data-catalog-page]",
    );
    if (
      !link ||
      event.ctrlKey ||
      event.metaKey ||
      event.shiftKey ||
      event.altKey ||
      event.button !== 0
    )
      return;
    event.preventDefault();
    if (link.hasAttribute("data-availability")) {
      form.elements.availability.value = link.dataset.availability;
      load(filtersUrl());
    } else load(new URL(link.href));
  });
  window.addEventListener("popstate", () =>
    load(new URL(location.href), false),
  );
})();
