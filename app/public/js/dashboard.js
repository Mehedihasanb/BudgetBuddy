import { api, categoryBadge, element, formatDate, formatMonth, money } from './api.js';

// blue and orange are easy to tell apart for people who are colour blind
const INCOME_COLOR = '#2a78d6';
const EXPENSE_COLOR = '#eb6834';

const BUDGET_STYLES = {
    ok: { label: 'On track', badge: 'text-bg-success', bar: 'bg-success' },
    warning: { label: 'Almost reached', badge: 'text-bg-warning', bar: 'bg-warning' },
    over: { label: 'Over budget', badge: 'text-bg-danger', bar: 'bg-danger' },
};

const dashboard = document.getElementById('dashboard');
const errorBox = document.getElementById('dashboard-error');
const nextButton = document.getElementById('next-month');
const currentMonth = dashboard.dataset.month;

let month = currentMonth;
let controller = null;
let categoryChart = null;
let monthlyChart = null;

if (window.Chart) {
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#495057';
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        Chart.defaults.animation = false;
    }
}

async function load() {
    // stop the previous request when the month is changed quickly
    controller?.abort();
    controller = new AbortController();
    const signal = controller.signal;

    dashboard.style.opacity = 0.5;
    dashboard.setAttribute('aria-busy', 'true');
    nextButton.disabled = month >= currentMonth;

    const [year, number] = month.split('-').map(Number);
    const lastDay = new Date(year, number, 0).getDate();

    try {
        const [list, categories, monthly, budgets] = await Promise.all([
            api(`/api/transactions?from=${month}-01&to=${month}-${lastDay}`, { signal }),
            api(`/api/stats/categories?month=${month}`, { signal }),
            api(`/api/stats/monthly?month=${month}`, { signal }),
            api(`/api/budgets?month=${month}`, { signal }),
        ]);

        document.getElementById('month-name').textContent = formatMonth(month);
        showTotals(list.totals);
        showLatest(list.transactions.slice(0, 5));
        showBudgets(budgets.budgets);
        showCategories(categories.categories);
        showMonthly(monthly.months);
        errorBox.classList.add('d-none');
    } catch (error) {
        if (error.name === 'AbortError') {
            return;
        }
        errorBox.textContent = 'The dashboard could not be loaded. Please try again.';
        errorBox.classList.remove('d-none');
    }

    dashboard.style.opacity = 1;
    dashboard.setAttribute('aria-busy', 'false');
}

function showTotals(totals) {
    for (const key of ['income', 'expense', 'balance']) {
        document.getElementById(`total-${key}`).textContent = money(totals[key]);
    }
}

function showLatest(transactions) {
    const list = document.getElementById('latest');
    list.replaceChildren();

    if (transactions.length === 0) {
        list.append(element('li', 'list-group-item px-0 text-muted', 'No transactions in this month.'));
    }

    for (const transaction of transactions) {
        const income = transaction.type === 'income';
        const item = element('li', 'list-group-item px-0 d-flex justify-content-between align-items-center gap-2');

        const info = element('div');
        info.append(element('div', '', transaction.description));
        const details = element('div', 'small text-muted', `${formatDate(transaction.date)} `);
        details.append(categoryBadge(transaction.category));
        info.append(details);

        item.append(info, element(
            'span',
            `fw-semibold text-nowrap ${income ? 'text-success' : 'text-danger'}`,
            `${income ? '+' : '-'} ${money(transaction.amount)}`
        ));
        list.append(item);
    }
}

function showBudgets(budgets) {
    const container = document.getElementById('budget-list');
    container.replaceChildren();

    if (budgets.length === 0) {
        container.append(element('p', 'text-muted mb-0', 'You have not set any budgets yet.'));
    }

    // the budgets that need attention first
    budgets.sort((a, b) => b.percentage - a.percentage);

    for (const budget of budgets) {
        const style = BUDGET_STYLES[budget.status];
        const width = Math.min(budget.percentage, 100);
        const row = element('div', 'mb-3');

        const top = element('div', 'd-flex justify-content-between align-items-center small mb-1');
        const name = element('span', 'fw-semibold', `${budget.category.name} `);
        name.append(element('span', `badge ${style.badge}`, style.label));
        top.append(name, element('span', '', `${money(budget.spent)} of ${money(budget.amount)} (${budget.percentage}%)`));

        const progress = element('div', 'progress');
        progress.setAttribute('role', 'progressbar');
        progress.setAttribute('aria-label', `${budget.category.name} budget used`);
        progress.setAttribute('aria-valuemin', 0);
        progress.setAttribute('aria-valuemax', 100);
        progress.setAttribute('aria-valuenow', width);
        const bar = element('div', `progress-bar ${style.bar}`);
        bar.style.width = `${width}%`;
        progress.append(bar);

        row.append(top, progress);
        container.append(row);
    }
}

// The same numbers as the chart, for screen readers and people who prefer a table.
function fillTable(id, rows) {
    const body = document.getElementById(id);
    body.replaceChildren(...rows.map(([name, ...amounts]) => {
        const row = element('tr');
        const heading = element('th', 'fw-normal', name);
        heading.scope = 'row';
        row.append(heading, ...amounts.map((amount) => element('td', 'text-end', money(amount))));
        return row;
    }));
}

// Writes the amount behind each bar of the category chart.
const amountLabels = {
    id: 'amountLabels',
    afterDatasetsDraw(chart) {
        const { ctx } = chart;
        ctx.save();
        ctx.fillStyle = '#212529';
        ctx.textBaseline = 'middle';
        ctx.font = `12px ${Chart.defaults.font.family}`;
        chart.getDatasetMeta(0).data.forEach((bar, index) => {
            ctx.fillText(money(chart.data.datasets[0].data[index]), bar.x + 6, bar.y);
        });
        ctx.restore();
    },
};

function showCategories(categories) {
    fillTable('category-table', categories.map((category) => [category.name, category.total]));

    document.getElementById('category-empty').classList.toggle('d-none', categories.length > 0);
    document.getElementById('category-content').classList.toggle('d-none', categories.length === 0);
    categoryChart?.destroy();
    categoryChart = null;
    if (categories.length === 0 || !window.Chart) {
        return;
    }

    const canvas = document.getElementById('category-chart');
    canvas.parentElement.style.height = `${categories.length * 34 + 10}px`;
    categoryChart = new Chart(canvas, {
        type: 'bar',
        plugins: [amountLabels],
        data: {
            labels: categories.map((category) => category.name),
            datasets: [{
                data: categories.map((category) => category.total),
                backgroundColor: categories.map((category) => category.color),
                borderRadius: 4,
                maxBarThickness: 20,
            }],
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            layout: { padding: { right: 75 } },
            scales: {
                x: { display: false, beginAtZero: true },
                y: { grid: { display: false }, border: { display: false } },
            },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (item) => money(item.raw) } },
            },
        },
    });
}

function showMonthly(data) {
    fillTable('monthly-table', data.map((item) => [formatMonth(item.month), item.income, item.expense]));

    if (!window.Chart) {
        return;
    }
    monthlyChart?.destroy();
    monthlyChart = new Chart(document.getElementById('monthly-chart'), {
        type: 'bar',
        data: {
            labels: data.map((item) => formatMonth(item.month)),
            datasets: [
                { label: 'Income', data: data.map((item) => item.income), backgroundColor: INCOME_COLOR },
                { label: 'Expenses', data: data.map((item) => item.expense), backgroundColor: EXPENSE_COLOR },
            ].map((dataset) => ({ ...dataset, borderRadius: 4, maxBarThickness: 24 })),
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    border: { display: false },
                    ticks: { maxTicksLimit: 5, callback: (value) => `€ ${value.toLocaleString('nl-NL')}` },
                },
            },
            plugins: {
                legend: { position: 'top', align: 'start', labels: { boxWidth: 12, boxHeight: 12 } },
                tooltip: { callbacks: { label: (item) => `${item.dataset.label}: ${money(item.raw)}` } },
            },
        },
    });
}

function changeMonth(step) {
    const [year, number] = month.split('-').map(Number);
    const date = new Date(year, number - 1 + step, 1);
    month = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
    load();
}

document.getElementById('previous-month').addEventListener('click', () => changeMonth(-1));
nextButton.addEventListener('click', () => changeMonth(1));

load();
