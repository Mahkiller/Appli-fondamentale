document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('order-form');
  if (!form) return;

  const lines = document.getElementById('order-lines');
  const template = document.getElementById('order-line-template');
  const addButton = document.getElementById('add-order-line');
  const total = document.getElementById('order-total');
  const indexes = Array.from(lines.querySelectorAll('.order-line select')).map(function (select) {
    const match = select.name.match(/^lines\[(\d+)\]/);
    return match ? Number(match[1]) : -1;
  });
  let nextIndex = Math.max(-1, ...indexes) + 1;

  function updateTotal() {
    let amount = 0;
    let totalIsSafe = true;
    lines.querySelectorAll('.order-line').forEach(function (line) {
      const product = line.querySelector('select');
      const quantity = line.querySelector('input[type="number"]');
      const price = Number(product.selectedOptions[0].dataset.price || 0);
      const count = Number(quantity.value || 0);
      if (Number.isSafeInteger(price) && Number.isSafeInteger(count) && count > 0) {
        const lineTotal = price * count;
        if (!Number.isSafeInteger(lineTotal) || !Number.isSafeInteger(amount + lineTotal)) {
          totalIsSafe = false;
        } else {
          amount += lineTotal;
        }
      }
    });
    total.textContent = totalIsSafe ? new Intl.NumberFormat('fr-FR').format(amount) : '—';
    addButton.disabled = lines.querySelectorAll('.order-line').length >= 50;
  }

  addButton.addEventListener('click', function () {
    if (lines.querySelectorAll('.order-line').length >= 50) return;
    const row = template.content.cloneNode(true);
    row.querySelectorAll('[id], [name], [for]').forEach(function (element) {
      ['id', 'name', 'for'].forEach(function (attribute) {
        if (element.hasAttribute(attribute)) {
          element.setAttribute(attribute, element.getAttribute(attribute).replaceAll('__INDEX__', String(nextIndex)));
        }
      });
    });
    lines.appendChild(row);
    nextIndex += 1;
    updateTotal();
  });

  lines.addEventListener('click', function (event) {
    const button = event.target.closest('.remove-order-line');
    if (!button || lines.querySelectorAll('.order-line').length <= 1) return;
    button.closest('.order-line').remove();
    updateTotal();
  });

  lines.addEventListener('input', updateTotal);
  lines.addEventListener('change', updateTotal);
  updateTotal();
});
