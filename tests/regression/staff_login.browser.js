// Run on staff/login or the isolated login fixture. No login POST is sent.
(() => {
  const checks = [],
    check = (ok, label) => {
      if (!ok) throw new Error(label);
      checks.push(label);
    };
  const form = document.getElementById("loginForm"),
    password = document.getElementById("password"),
    toggle = document.getElementById("toggle-password"),
    submit = form.querySelector('[type="submit"]');
  check(
    form.method === "post" && new URL(form.action).pathname === "/staff/login",
    "Staff login keeps the normal server POST route",
  );
  check(
    form.querySelector('[type="hidden"]'),
    "Login includes its server CSRF field",
  );
  check(
    document.getElementById("username").autocomplete === "username" &&
      password.autocomplete === "current-password",
    "Password-manager autocomplete is available",
  );
  toggle.click();
  check(
    password.type === "text" &&
      toggle.getAttribute("aria-pressed") === "true" &&
      toggle.textContent === "Hide",
    "Show-password control exposes its current state",
  );
  toggle.click();
  check(password.type === "password", "Password can be hidden again");
  form.addEventListener("submit", (event) => event.preventDefault(), {
    once: true,
  });
  form.dispatchEvent(new Event("submit", { bubbles: true, cancelable: true }));
  check(
    submit.disabled &&
      document.getElementById("login-status").textContent.includes("Opening"),
    "Submission has a clear busy state",
  );
  window.dispatchEvent(new Event("pageshow"));
  check(
    !submit.disabled,
    "Returning through browser history restores login controls",
  );
  check(
    !document.documentElement.scrollWidth ||
      document.documentElement.scrollWidth <= innerWidth,
    "Login has no horizontal overflow",
  );
  return JSON.stringify({ passed: checks.length, checks });
})();
