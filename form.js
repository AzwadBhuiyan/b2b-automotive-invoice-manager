const products = document.getElementById('products');
const problem = document.getElementById('problem');

document.getElementById('add').addEventListener('click', () => {
  const row = products.rows[0].cloneNode(true);
  row.querySelectorAll('input').forEach((input) => { input.value = ''; });
  products.append(row);
  row.querySelector('input').focus();
});

products.addEventListener('click', (event) => {
  if (event.target.matches('.remove') && products.rows.length > 1) {
    event.target.closest('tr').remove();
  }
});

// The server repeats the sums. This only catches a line without a usable price before it is sent.
document.querySelector('form').addEventListener('submit', (event) => {
  problem.textContent = '';
  [...products.rows].forEach((row, index) => {
    const value = (name) => Number(row.querySelector(`[name="${name}[]"]`).value);
    const priced = value('price_jpy') > 0 || (value('price_usd') > 0 && value('exchange_rate') > 0);
    if (!priced && !problem.textContent) {
      event.preventDefault();
      problem.textContent = `Product ${index + 1} needs a price in yen, or a price in US dollars with an exchange rate.`;
    }
  });
});
