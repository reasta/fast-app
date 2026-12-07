async function loadPartial(elementId, path) {

    const response = await fetch(path);

    if (!response.ok) {
        throw new Error(`Could not load ${path}`);
    }

    document.getElementById(elementId).innerHTML =
        await response.text();
}

async function loadLayout() {

    await Promise.all([
        loadPartial('header', '/partials/header'),
        loadPartial('footer', '/partials/footer')
    ]);
}

async function getCurrentUser() {

    try {
        const response = await API.request('/api/auth/me');

        return response.data.authenticated
            ? response.data.user
            : null;

    } catch (error) {

        if (error.status === 401) {
            return null;
        }

        throw error;
    }
}

function updateNavigation(user) {

    document.querySelectorAll('[data-guest-only]')
        .forEach(element => {
            element.hidden = !!user;
        });

    document.querySelectorAll('[data-auth-only]')
        .forEach(element => {
            element.hidden = !user;
        });

    document.querySelectorAll('[data-admin-only]')
        .forEach(element => {
            element.hidden = !user || user.role !== 'admin';
        });

    const emailElement = document.querySelector('[data-user-email]');

    if (emailElement && user) {
        emailElement.textContent = user.email;
    }
}

function initializeLogout() {

    const logoutButton = document.querySelector('[data-action="logout"]');

    if (!logoutButton) {
        return;
    }

    logoutButton.addEventListener('click', async () => {

        logoutButton.disabled = true;

        try {
            await API.logout();

            window.location.replace('/');

        } catch (error) {

            alert(error.message);

            logoutButton.disabled = false;
        }
    });
}

function checkPageAccess(user) {

    const page = document.body.dataset.page;
    const requiresAuth = document.body.dataset.auth === 'required';
    const requiredRole = document.body.dataset.role;

    const pageNames = {
        'page-a': 'Page A',
        'page-b': 'Page B',
        'statistics': 'Statistics',
        'reports': 'Reports',
        'users': 'Users'
    };

    const pageName = pageNames[page] || page;

    if (user && ['login', 'register'].includes(page)) {
        window.location.replace('/a');
        return false;
    }

    if (requiresAuth && !user) {
        setFlashMessage(
            `You need to be logged in to access ${pageName}. Please login first.`,
            'warning'
        );

        window.location.replace('/');
        return false;
    }

    if (requiredRole === 'admin' && user?.role !== 'admin') {
        setFlashMessage(
            `You do not have permission to access ${pageName}.`,
            'danger'
        );

        window.location.replace('/a');
        return false;
    }

    return true;
}

function initializeLogin() {
    const form = document.getElementById('login-form');

    if (!form) {
        return;
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();

        clearFormErrors(form);

        const email = form.elements.email.value;
        const password = form.elements.password.value;

        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;

        try {
            await API.request('/api/auth/login', {
                method: 'POST',
                body: {
                    email,
                    password
                }
            });

            window.location.replace('/a');

        } catch (error) {
            displayFormErrors(form, error);
            button.disabled = false;
        }
    });

    form.addEventListener('input', () => {
        clearFormErrors(form);
    });
}

function initializeRegistration() {
    const form = document.getElementById('register-form');
    const successElement = document.getElementById('register-success');

    if (!form) {
        return;
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();

        clearFormErrors(form);
        successElement.classList.add('d-none');

        const email = form.elements.email.value;
        const password = form.elements.password.value;

        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;

        try {
            await API.request('/api/auth/register', {
                method: 'POST',
                body: {
                    email,
                    password
                }
            });

            form.classList.add('d-none');

            successElement.innerHTML = `
                Successfully registered!
                You can now <a href="/">login here</a>.
            `;

            successElement.classList.remove('d-none');

        } catch (error) {
            displayFormErrors(form, error);
            button.disabled = false;
        }
    });

    form.addEventListener('input', () => {
        clearFormErrors(form);
    });
}

function clearFormErrors(form) {
    form.querySelectorAll('.is-invalid').forEach(input => {
        input.classList.remove('is-invalid');
    });

    form.querySelectorAll('.invalid-feedback').forEach(element => {
        element.textContent = '';
    });

    const errorElement = form.querySelector('[data-form-error]');

    if (errorElement) {
        errorElement.textContent = '';
        errorElement.classList.add('d-none');
    }
}

function displayFormErrors(form, error) {
    clearFormErrors(form);

    const fieldErrors = error.data?.errors;

    if (fieldErrors && typeof fieldErrors === 'object') {
        Object.entries(fieldErrors).forEach(([field, message]) => {
            const input = form.elements.namedItem(field);

            if (!input || !input.classList) {
                return;
            }

            input.classList.add('is-invalid');

            const feedback = input.parentElement.querySelector('.invalid-feedback');

            if (feedback) {
                feedback.textContent = message;
            }
        });
    }

    const errorElement = form.querySelector('[data-form-error]');

    if (errorElement) {
        errorElement.textContent = error.message;
        errorElement.classList.remove('d-none');
    }
}

async function initializePageA() {

    await API.request('/api/pages/a/view');

    const button = document.getElementById('buy-cow');
    const message = document.getElementById('thank-you');

    if (!button) {
        return;
    }

    button.addEventListener('click', async () => {

        button.disabled = true;

        try {

            const response = await API.request('/api/pages/a/buy-cow', {
                method: 'POST'
            });

            button.hidden = true;

            message.textContent = response.message;
            message.classList.remove('d-none');

        } catch (error) {

            alert(error.message);

            button.disabled = false;
        }
    });
}

async function initializePageB() {

    await API.request('/api/pages/b/view');

    const button = document.getElementById('download');

    if (!button) {
        return;
    }
    button.addEventListener('click', downloadFile);
}

async function initializeStatistics() {
    const form = document.getElementById('statistics-filter-form');
    const tableBody = document.getElementById('statistics-table-body');
    const errorElement = document.getElementById('statistics-error');
    const loadingElement = document.getElementById('statistics-loading');
    const totalElement = document.getElementById('statistics-total');
    const pageInfo = document.getElementById('statistics-page-info');

    const previousButton = document.getElementById('statistics-previous');
    const nextButton = document.getElementById('statistics-next');
    const clearButton = document.getElementById('clear-statistics-filters');

    const dateFromInput = document.getElementById('date-from');
    const dateToInput = document.getElementById('date-to');

    let currentPage = 1;
    const pageLimit = 20;

    const today = new Date();
    const thirtyDaysAgo = new Date(today);

    thirtyDaysAgo.setDate(today.getDate() - 29);

    dateFromInput.value = getDateString(thirtyDaysAgo);
    dateToInput.value = getDateString(today);

    async function loadActivities(page = 1, trackView = false) {
        currentPage = page;

        errorElement.classList.add('d-none');
        loadingElement.classList.remove('d-none');

        previousButton.disabled = true;
        nextButton.disabled = true;

        const params = new URLSearchParams();

        const formData = new FormData(form);

        for (const [key, value] of formData.entries()) {
            if (value.trim() !== '') {
                params.append(key, value.trim());
            }
        }

        if (trackView) {
            params.append('track_view', '1');
        }

        params.append('page', currentPage);
        params.append('limit', pageLimit);

        try {
            const response = await API.request(
                `/api/admin/statistics?${params.toString()}`
            );

            renderActivities(response.data.items);

            const pagination = response.data.pagination;

            totalElement.textContent = `Total: ${pagination.total}`;

            pageInfo.textContent =
                `Page ${pagination.current_page} of ${pagination.total_pages}`;

            previousButton.disabled = pagination.current_page <= 1;
            nextButton.disabled =
                pagination.current_page >= pagination.total_pages;

        } catch (error) {
            errorElement.textContent = error.message;
            errorElement.classList.remove('d-none');

            tableBody.innerHTML = `
                <tr>
                    <td colspan="4" class="text-center text-danger py-4">
                        Could not load activities.
                    </td>
                </tr>
            `;

            totalElement.textContent = '';
            pageInfo.textContent = '';
        } finally {
            loadingElement.classList.add('d-none');
        }
    }

    function renderActivities(items) {
        tableBody.innerHTML = '';

        if (items.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">
                        No activities found.
                    </td>
                </tr>
            `;
            return;
        }

        items.forEach(item => {
            const row = document.createElement('tr');

            const dateCell = document.createElement('td');
            dateCell.textContent = formatDateTime(item.created_at);

            const userCell = document.createElement('td');
            userCell.textContent = item.email || 'Unknown';

            const actionCell = document.createElement('td');
            actionCell.textContent = item.action;

            const detailsCell = document.createElement('td');
            detailsCell.textContent = formatMetadata(item.metadata);

            row.append(dateCell, userCell, actionCell, detailsCell);

            tableBody.appendChild(row);
        });
    }

    function formatMetadata(metadata) {
        if (!metadata) return '-';

        if (metadata.page && metadata.button) {
            return `Button: ${metadata.button} (Page ${metadata.page})`;
        }

        if (metadata.page) {
            return `Page: ${metadata.page}`;
        }

        if (metadata.button) {
            return `Button: ${metadata.button}`;
        }

        if (metadata.success === false) {
            return `Failed login: ${metadata.reason || 'Unknown reason'}`;
        }

        if (metadata.success === true) {
            return 'Successful login';
        }

        return JSON.stringify(metadata);
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        loadActivities(1);
    });

    clearButton.addEventListener('click', () => {
        form.reset();
        loadActivities(1);
    });

    previousButton.addEventListener('click', () => {
        if (currentPage > 1) {
            loadActivities(currentPage - 1);
        }
    });

    nextButton.addEventListener('click', () => {
        loadActivities(currentPage + 1);
    });

    await loadActivities(1, true);
}

document.addEventListener('DOMContentLoaded', async () => {
    try {

        await loadLayout();

        const user = await getCurrentUser();

        updateNavigation(user);

        initializeLogout();

        if (!checkPageAccess(user)) {
            return;
        }

        showFlashMessage();

        const page = document.body.dataset.page;

        switch (page) {

            case 'login':
                initializeLogin();
                break;

            case 'register':
                initializeRegistration();
                break;

            case 'page-a':
                await initializePageA();
                break;

            case 'page-b':
                await initializePageB();
                break;

            case 'statistics':
                initializeStatistics();
                break;

            case 'reports':
                initializeReports();
                break;

            case 'users':
                initializeUsers();
                break;
        }

    } catch (error) {

        console.error('Application initialization failed:', error);

        alert('Application could not be initialized. Please try again.');
    }
});

async function downloadFile() {
    try {
        const response = await fetch('/api/pages/b/download', {
            method: 'GET',
            credentials: 'same-origin'
        });

        if (!response.ok) {
            const result = await response.json();
            throw new Error(result.message || 'Download failed.');
        }

        const disposition = response.headers.get('Content-Disposition');
        const filename = disposition?.match(/filename="?([^"]+)"?/)?.[1] || 'download';

        const blob = await response.blob();
        const url = URL.createObjectURL(blob);

        const link = document.createElement('a');
        link.href = url;
        link.download = filename;

        document.body.appendChild(link);
        link.click();
        link.remove();

        URL.revokeObjectURL(url);
    } catch (error) {
        alert(error.message);
    }
}

function getDateString(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

async function initializeReports() {
    const form = document.getElementById('reports-filter-form');
    const clearButton = document.getElementById('reports-clear-filters');
    const dateFromInput = document.getElementById('date-from');
    const dateToInput = document.getElementById('date-to');
    const errorElement = document.getElementById('reports-error');
    const loadingElement = document.getElementById('reports-loading');
    const chartCanvas = document.getElementById('reports-chart');
    const tableBody = document.getElementById('reports-table-body');

    let chart = null;

    const today = new Date();
    const thirtyDaysAgo = new Date(today);

    thirtyDaysAgo.setDate(today.getDate() - 29);

    dateFromInput.value = getDateString(thirtyDaysAgo);
    dateToInput.value = getDateString(today);

    function renderReportsTable(items) {
        tableBody.innerHTML = '';

        const totals = {
            page_views_a: 0,
            page_views_b: 0,
            buy_cow_clicks: 0,
            download_clicks: 0
        };

        items.forEach(item => {
            totals.page_views_a += Number(item.page_views_a);
            totals.page_views_b += Number(item.page_views_b);
            totals.buy_cow_clicks += Number(item.buy_cow_clicks);
            totals.download_clicks += Number(item.download_clicks);

            const row = document.createElement('tr');

            const values = [
                formatDate(item.date),
                item.page_views_a,
                item.page_views_b,
                item.buy_cow_clicks,
                item.download_clicks
            ];

            values.forEach(value => {
                const cell = document.createElement('td');
                cell.textContent = value;
                row.appendChild(cell);
            });

            tableBody.appendChild(row);
        });

        document.getElementById('total-page-views-a').textContent = totals.page_views_a;
        document.getElementById('total-page-views-b').textContent = totals.page_views_b;
        document.getElementById('total-buy-cow').textContent = totals.buy_cow_clicks;
        document.getElementById('total-downloads').textContent = totals.download_clicks;
    }

    async function loadReport(filters = {}) {
        errorElement.classList.add('d-none');
        loadingElement.classList.remove('d-none');

        try {
            const params = new URLSearchParams();

            if (filters.date_from) {
                params.set('date_from', filters.date_from);
            }

            if (filters.date_to) {
                params.set('date_to', filters.date_to);
            }

            const query = params.toString();

            const url = query
                ? `/api/admin/reports?${query}`
                : '/api/admin/reports';

            const response = await API.request(url);
            const items = response.data.items;

            const labels = items.map(item => formatDate(item.date));

            const datasets = [
                {
                    label: 'Page view A',
                    data: items.map(item => item.page_views_a),
                    tension: 0.3
                },
                {
                    label: 'Page view B',
                    data: items.map(item => item.page_views_b),
                    tension: 0.3
                },
                {
                    label: 'Buy a cow',
                    data: items.map(item => item.buy_cow_clicks),
                    tension: 0.3
                },
                {
                    label: 'Download',
                    data: items.map(item => item.download_clicks),
                    tension: 0.3
                }
            ];

            if (chart) {
                chart.destroy();
            }

            chart = new Chart(chartCanvas, {
                type: 'line',
                data: {
                    labels,
                    datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Date'
                            }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            },
                            title: {
                                display: true,
                                text: 'Number of events'
                            }
                        }
                    }
                }
            });

            renderReportsTable(items);

        } catch (error) {
            errorElement.textContent = error.message || 'Failed to load report.';
            errorElement.classList.remove('d-none');
        } finally {
            loadingElement.classList.add('d-none');
        }
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();

        await loadReport({
            date_from: dateFromInput.value,
            date_to: dateToInput.value
        });
    });

    clearButton.addEventListener('click', async () => {
        form.reset();
        await loadReport();
    });

    await loadReport();
}

async function initializeUsers() {
    const tableBody = document.getElementById('users-table-body');
    const loadingElement = document.getElementById('users-loading');
    const cardElement = document.getElementById('users-card');
    const errorElement = document.getElementById('users-error');
    const successElement = document.getElementById('users-success');

    let currentUser = null;

    function showError(message) {
        errorElement.textContent = message;
        errorElement.classList.remove('d-none');
        successElement.classList.add('d-none');
    }

    function showSuccess(message) {
        successElement.textContent = message;
        successElement.classList.remove('d-none');
        errorElement.classList.add('d-none');
    }

    async function loadUsers() {
        loadingElement.classList.remove('d-none');
        cardElement.classList.add('d-none');
        errorElement.classList.add('d-none');

        try {
            const response = await API.request('/api/admin/users');
            const users = response.data.items;

            tableBody.innerHTML = '';

            users.forEach(user => {
                const isCurrentUser =
                    user.external_id === currentUser.external_id;

                const newRole = user.role === 'admin' ? 'user' : 'admin';

                const actionLabel =
                    user.role === 'admin' ? 'Remove admin' : 'Add admin';

                const row = document.createElement('tr');

                const emailCell = document.createElement('td');
                emailCell.textContent = user.email;

                const roleCell = document.createElement('td');
                roleCell.textContent = user.role;

                const dateCell = document.createElement('td');
                dateCell.textContent = formatDateTime(user.created_at);

                const actionCell = document.createElement('td');
                actionCell.className = 'text-end';

                if (!isCurrentUser) {
                    const button = document.createElement('button');

                    button.type = 'button';
                    button.className = user.role === 'admin'
                        ? 'btn btn-sm btn-outline-danger'
                        : 'btn btn-sm btn-outline-primary';

                    button.textContent = actionLabel;

                    button.addEventListener('click', () => {
                        changeRole(user.external_id, newRole, button);
                    });

                    actionCell.appendChild(button);
                }

                row.append(
                    emailCell,
                    roleCell,
                    dateCell,
                    actionCell
                );

                tableBody.appendChild(row);
            });

            cardElement.classList.remove('d-none');

        } catch (error) {
            showError(error.message || 'Failed to load users.');
        } finally {
            loadingElement.classList.add('d-none');
        }
    }

    async function changeRole(externalId, role, button) {
        const previousText = button.textContent;

        button.disabled = true;
        button.textContent = 'Updating...';

        errorElement.classList.add('d-none');
        successElement.classList.add('d-none');

        try {
            await API.request(
                `/api/admin/users/${encodeURIComponent(externalId)}/role`,
                {
                    method: 'PATCH',
                    body: {
                        role: role
                    }
                }
            );

            showSuccess('User role updated successfully.');

            await loadUsers();

        } catch (error) {
            showError(error.message || 'Failed to update user role.');

            button.disabled = false;
            button.textContent = previousText;
        }
    }

    try {
        const response = await API.request('/api/auth/me');

        currentUser = response.data.user;

        if (!currentUser) {
            throw new Error('Unable to retrieve current user.');
        }

        await loadUsers();

    } catch (error) {
        showError(error.message || 'Failed to initialize users page.');
    } finally {
        loadingElement.classList.add('d-none');
    }
}

function setFlashMessage(message, type = 'info') {
    sessionStorage.setItem('flash_message', JSON.stringify({
        message,
        type
    }));
}

function showFlashMessage() {
    const storedMessage = sessionStorage.getItem('flash_message');

    if (!storedMessage) {
        return;
    }

    sessionStorage.removeItem('flash_message');

    try {
        const { message, type } = JSON.parse(storedMessage);

        const container = document.createElement('div');

        container.className = `alert alert-${type} alert-dismissible fade show mt-4`;
        container.setAttribute('role', 'alert');
        container.textContent = message;

        const closeButton = document.createElement('button');

        closeButton.type = 'button';
        closeButton.className = 'btn-close';
        closeButton.setAttribute('data-bs-dismiss', 'alert');

        container.appendChild(closeButton);

        const main = document.querySelector('main');

        if (main) {
            main.prepend(container);
        }

    } catch (error) {
        console.error('Failed to display flash message:', error);
    }
}

function formatDate(value) {
    if (!value) return '';

    const date = new Date(`${value.substring(0, 10)}T00:00:00`);

    return new Intl.DateTimeFormat('en-GB', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    }).format(date);
}

function formatDateTime(value) {
    if (!value) return '';

    const date = new Date(value);

    return new Intl.DateTimeFormat('en-GB', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
    }).format(date);
}