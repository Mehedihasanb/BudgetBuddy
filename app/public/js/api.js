// Shared helpers for talking to the JSON API and formatting values.

export async function api(url, options = {}) {
    const response = await fetch(url, {
        method: options.method ?? 'GET',
        signal: options.signal,
        headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        },
    });

    // the session is over, so go to the login page
    if (response.status === 401) {
        window.location.href = '/login';
        throw new Error('You have to log in first.');
    }

    if (response.status === 204) {
        return null;
    }

    const data = await response.json();
    if (!response.ok) {
        const error = new Error(data.message);
        error.errors = data.errors ?? {};
        throw error;
    }
    return data;
}

const euro = new Intl.NumberFormat('nl-NL', { style: 'currency', currency: 'EUR' });
const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

export function money(amount) {
    return euro.format(amount);
}

// '2026-11-05' becomes '05 Nov 2026'
export function formatDate(date) {
    const [year, month, day] = date.split('-');
    return `${day} ${months[month - 1]} ${year}`;
}

// '2026-11' becomes 'Nov 2026'
export function formatMonth(month) {
    const [year, number] = month.split('-');
    return `${months[number - 1]} ${year}`;
}

// Makes an element. Uses textContent, so user input is never run as HTML.
export function element(tag, className = '', text = '') {
    const el = document.createElement(tag);
    el.className = className;
    el.textContent = text;
    return el;
}

export function categoryBadge(category) {
    if (!category) {
        return element('span', 'text-muted', 'Uncategorised');
    }
    const badge = element('span', 'badge', category.name);
    badge.style.backgroundColor = category.color;
    badge.style.color = category.text_color;
    return badge;
}
