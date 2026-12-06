(() => {
  const form = document.getElementById("loginForm"),
    input = document.getElementById("password"),
    toggle = document.getElementById("toggle-password"),
    submit = form.querySelector('[type="submit"]');
  toggle.addEventListener("click", () => {
    const show = input.type === "password";
    input.type = show ? "text" : "password";
    toggle.textContent = show ? "Hide" : "Show";
    toggle.setAttribute("aria-pressed", String(show));
  });
  form.addEventListener("submit", (event) => {
    if (submit.disabled) {
      event.preventDefault();
      return;
    }
    submit.disabled = true;
    submit.textContent = "Signing in…";
    document.getElementById("login-status").textContent =
      "Opening your workspace. Please wait.";
  });
  window.addEventListener("pageshow", () => {
    submit.disabled = false;
    submit.innerHTML = 'Sign in to workspace <span aria-hidden="true">→</span>';
    document.getElementById("login-status").textContent = "";
  });
})();
