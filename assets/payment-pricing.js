document.addEventListener('DOMContentLoaded', async () => {
  const links = [...document.querySelectorAll('a[href*="page=product&id="]')];
  const ids = [...new Set(links.map((link) => new URL(link.href, location.href).searchParams.get('id')).filter(Boolean))];
  const pageUrl = new URL(location.href);
  const ownId = pageUrl.searchParams.get('page') === 'product' ? pageUrl.searchParams.get('id') : null;
  if (ownId && !ids.includes(ownId)) ids.push(ownId);
  if (!ids.length) return;

  const showPrice = (element, amount, note) => {
    const price = document.createElement('span');
    price.textContent = amount;
    const label = document.createElement('small');
    label.textContent = note;
    element.replaceChildren(price, label);
  };

  try {
    const quotes = {};
    for (let offset = 0; offset < ids.length; offset += 30) {
      const batch = ids.slice(offset, offset + 30);
      const response = await fetch(`payment_quote.php?ids=${encodeURIComponent(batch.join(','))}`);
      if (response.ok) Object.assign(quotes, (await response.json()).quotes);
    }

    for (const link of links) {
      const id = new URL(link.href, location.href).searchParams.get('id');
      const quote = quotes[id];
      const price = link.closest('.product-card')?.querySelector('.price');
      if (quote && price) showPrice(price, quote.price, 'incl. payment charges');
    }
    if (ownId && quotes[ownId]) {
      const price = document.querySelector('.product-info .price.large');
      if (price) showPrice(price, quotes[ownId].price, 'incl. payment charges, before delivery and coupons');
    }
  } catch (_) {
    /* Keep the server-rendered price if the optional quote request is unavailable. */
  }
});
