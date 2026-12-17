try {
  document.documentElement.dataset.theme =
    localStorage.getItem("hotelpetmix.panel.theme") === "dark" ? "dark" : "light";
} catch {
  document.documentElement.dataset.theme = "light";
}
