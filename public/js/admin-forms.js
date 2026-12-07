document.addEventListener("DOMContentLoaded", () => {
  const lines = document.querySelector("#orderLines");
  const template = document.querySelector("#orderLineTemplate");
  const addButton = document.querySelector("#addOrderLine");

  if (lines && template && addButton) {
    let lineNumber = lines.querySelectorAll(".order-line").length;
    addButton.addEventListener("click", () => {
      const newLine = template.content.cloneNode(true);
      const productId = `orderProduct${lineNumber}`;
      const quantityId = `orderQuantity${lineNumber}`;
      newLine.querySelector("select").id = productId;
      newLine.querySelector("label[for='orderProductTemplate']").htmlFor = productId;
      newLine.querySelector("input").id = quantityId;
      newLine.querySelector("label[for='orderQuantityTemplate']").htmlFor = quantityId;
      lines.append(newLine);
      lineNumber += 1;
    });

    lines.addEventListener("click", (event) => {
      const removeButton = event.target.closest(".remove-order-line");
      if (!removeButton) return;
      const row = removeButton.closest(".order-line");
      if (lines.querySelectorAll(".order-line").length > 1) {
        row.remove();
        return;
      }
      row.querySelector("select").value = "";
      row.querySelector("input").value = "1";
    });
  }

  document.querySelectorAll("form[data-admin-form]").forEach((form) => {
    form.addEventListener("submit", () => {
      const submit = form.querySelector("button[type='submit']");
      if (!submit || submit.disabled) return;
      submit.disabled = true;
      submit.textContent = "Enregistrement...";
    });
  });
});