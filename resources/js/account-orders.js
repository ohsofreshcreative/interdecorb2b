// "Załaduj więcej" na liście zamówień w Moim koncie
const accountOrders = {
  init() {
    this.button = document.querySelector('#account-orders-load-more');
    this.tbody = document.querySelector('#account-orders-rows');
    if (!this.button || !this.tbody) return;

    this.button.addEventListener('click', () => this.loadMore());
  },

  loadMore() {
    const page = parseInt(this.button.dataset.page, 10) + 1;
    const max = parseInt(this.button.dataset.max, 10);
    const label = this.button.textContent;

    this.button.disabled = true;
    this.button.textContent = 'Ładowanie…';

    const data = new FormData();
    data.append('action', 'load_more_orders');
    data.append('nonce', this.button.dataset.nonce);
    data.append('page', page);

    fetch(this.button.dataset.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
      .then((r) => r.json())
      .then((res) => {
        if (!res.success) throw new Error();

        this.tbody.insertAdjacentHTML('beforeend', res.data.html);
        this.button.dataset.page = page;
        this.button.textContent = label;
        this.button.disabled = false;

        if (page >= max || !res.data.has_more) {
          this.button.remove();
        }
      })
      .catch(() => {
        this.button.textContent = 'Wystąpił błąd. Spróbuj ponownie';
        this.button.disabled = false;
      });
  },
};

document.addEventListener('DOMContentLoaded', () => accountOrders.init());
export default accountOrders;
