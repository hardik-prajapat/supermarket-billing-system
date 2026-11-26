(() => {
  const items = document.getElementById('items');
  if (!items) return;
  const template = document.getElementById('invoice-row-template');
  const money = value => '₹' + value.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const refresh = () => {
    let subtotal = 0;
    items.querySelectorAll('.item-row').forEach(row => {
      const option = row.querySelector('.product-select').selectedOptions[0];
      const price = Number(option?.dataset.price || 0);
      const stock = Number(option?.dataset.stock || 0);
      const qtyInput = row.querySelector('.qty');
      qtyInput.max = stock || '';
      const qty = Math.max(0, Number(qtyInput.value || 0));
      row.querySelector('.price').value = price ? money(price) : '';
      const line = price * qty;
      row.querySelector('.line-total').value = price ? money(line) : '';
      subtotal += line;
    });
    const cust = document.getElementById('customer_id')?.selectedOptions[0];
    const memberDiscount = subtotal * Number(cust?.dataset.discount || 0) / 100;
    const points = Math.min(Number(document.getElementById('points_redeemed')?.value || 0), Number(cust?.dataset.points || 0));
    const discount = Math.min(subtotal, memberDiscount + points / 10);
    const rate = Math.min(100, Math.max(0, Number(document.getElementById('tax_rate').value || 0)));
    const tax = Math.round((subtotal - discount) * rate) / 100;
    document.getElementById('subtotal').textContent = money(subtotal);
    document.getElementById('discount_amount').textContent = money(discount);
    document.getElementById('tax_amount').textContent = money(tax);
    document.getElementById('grand_total').textContent = money(subtotal - discount + tax);
  };
  document.getElementById('add-item').addEventListener('click', () => {
    items.append(template.content.cloneNode(true));
    refresh();
  });
  items.addEventListener('change', refresh);
  items.addEventListener('input', refresh);
  items.addEventListener('click', event => {
    const button = event.target.closest('.remove-row');
    if (!button) return;
    if (items.querySelectorAll('.item-row').length > 1) button.closest('.item-row').remove();
    else {
      const row = button.closest('.item-row');
      row.querySelector('.product-select').value = '';
      row.querySelector('.qty').value = 1;
    }
    refresh();
  });
  document.getElementById('tax_rate').addEventListener('input', refresh);
  document.getElementById('customer_id').addEventListener('change', refresh);
  document.getElementById('points_redeemed').addEventListener('input', refresh);
  refresh();
})();
