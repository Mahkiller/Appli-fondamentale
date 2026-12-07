document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll("tr[data-detail-url]").forEach((row) => {
    row.addEventListener("click", (event) => {
      if (event.target.closest("a, button, input, select, textarea")) return;
      window.location.assign(row.dataset.detailUrl);
    });
  });
});