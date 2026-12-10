const themeToggle = document.getElementById("theme-toggle");

const systemPreference = window.matchMedia("(prefers-color-scheme: dark)");

function getTheme() {
  return (
    localStorage.getItem("theme") ||
    (systemPreference.matches ? "dark" : "light")
  );
}

function applyTheme(theme) {
  document.documentElement.setAttribute("data-theme", theme);

  themeToggle.textContent = theme === "dark" ? "☀️" : "🌙";

  themeToggle.setAttribute(
    "aria-label",
    theme === "dark" ? "Switch to light mode" : "Switch to dark mode",
  );
}

applyTheme(getTheme());

themeToggle.addEventListener("click", () => {
  const newTheme = getTheme() === "dark" ? "light" : "dark";

  localStorage.setItem("theme", newTheme);

  applyTheme(newTheme);
});

systemPreference.addEventListener("change", () => {
  if (!localStorage.getItem("theme")) {
    applyTheme(getTheme());
  }
});
