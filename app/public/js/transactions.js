import { api, categoryBadge, element, formatDate, money } from './api.js';

const form = document.getElementById('filters');
const table = document.getElementById('transaction-table');
const rows = document.getElementById('transaction-rows');
const empty = document.getElementById('no-transactions');
const status = document.getElementById('filter-status');
const errorBox = document.getElementById('filter-error');
const template = document.getElementById('transaction-row');
const exportLink = document.getElementById('export-link');

let controller = null;
let timer = null;

// the filters only work with JavaScript, so they are hidden until now
form.classList.remove('d-none');

async function load(message = '') {
    // only the answer of the last search may be shown
    controller?.abort();
    controller = new AbortController();

    form.querySelectorAll('.is-invalid').forEach((input) => input.classList.remove('is-invalid'));

    try {
        const query = new URLSearchParams(new FormData(form));
        // the CSV export downloads exactly what the list shows
        exportLink.href = `/transactions/export?${query}`;
        const data = await api(`/api/transactions?${query}`, { signal: controller.signal });
        showTransactions(data.transactions);
        showTotals(data.totals);
        errorBox.classList.add('d-none');

        const count = data.transactions.length;
        status.textContent = `${message} ${count} ${count === 1 ? 'transaction' : 'transactions'} found.`.trim();
    } catch (error) {
        if (error.name !== 'AbortError') {
            showError(error);
        }
    }
}

function showError(error) {
    const errors = error.errors ?? {};
    for (const field of Object.keys(errors)) {
        form.elements[field]?.classList.add('is-invalid');
    }
    errorBox.textContent = Object.values(errors).join(' ') || 'Something went wrong. Please try again.';
    errorBox.classList.remove('d-none');
    status.textContent = '';
}

function showTotals(totals) {
    for (const key of ['income', 'expense', 'balance']) {
        document.getElementById(`total-${key}`).textContent = money(totals[key]);
    }
}

function showTransactions(transactions) {
    rows.replaceChildren(...transactions.map(createRow));
    table.classList.toggle('d-none', transactions.length === 0);
    empty.classList.toggle('d-none', transactions.length > 0);
}

function createRow(transaction) {
    const row = template.content.cloneNode(true);
    const income = transaction.type === 'income';

    row.querySelector('[data-field="date"]').textContent = formatDate(transaction.date);
    row.querySelector('[data-field="category"]').append(categoryBadge(transaction.category));

    const description = row.querySelector('[data-field="description"]');
    description.textContent = `${transaction.description} `;
    if (transaction.is_recurring) {
        description.append(element('span', 'badge text-bg-light border', 'Recurring'), ' ');
    }
    if (transaction.receipt_url) {
        const link = element('a', 'badge text-bg-light border text-decoration-none', 'Receipt');
        link.href = transaction.receipt_url;
        link.target = '_blank';
        link.rel = 'noopener';
        link.append(element('span', 'visually-hidden', ` of ${transaction.description}`));
        description.append(link);
    }

    const amount = row.querySelector('[data-field="amount"]');
    amount.textContent = `${income ? '+' : '-'} ${money(transaction.amount)}`;
    amount.classList.add(income ? 'text-success' : 'text-danger');

    row.querySelector('a').href = `/transactions/${transaction.id}/edit`;
    row.querySelector('form').action = `/transactions/${transaction.id}/delete`;
    row.querySelector('form').dataset.id = transaction.id;
    row.querySelectorAll('[data-field="name"]').forEach((el) => {
        el.textContent = ` ${transaction.description}`;
    });
    return row;
}

// wait until the user stops typing before searching
form.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(load, 300);
});

form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearTimeout(timer);
    load();
});

// the reset event comes before the fields are changed back
form.addEventListener('reset', () => {
    clearTimeout(timer);
    timer = setTimeout(load, 0);
});

document.getElementById('all-dates').addEventListener('click', () => {
    form.elements.from.value = '';
    form.elements.to.value = '';
    load();
});

// delete with the API, so the filters stay as they are
rows.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!confirm('Delete this transaction?')) {
        return;
    }

    try {
        await api(`/api/transactions/${event.target.dataset.id}`, { method: 'DELETE' });
        await load('Transaction deleted.');
        status.focus();
    } catch (error) {
        showError(error);
    }
});
