const csrfToken = () => {
    const cookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
};

const refreshCsrfCookie = async () => {
    const response = await fetch('/api/auth/csrf-cookie', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });

    if (!response.ok) {
        throw new Error('Could not prepare a secure request. Please try again.');
    }
};

const initializeLogin = () => {
    const form = document.querySelector('#login-form');

    if (!form) return;

    const feedback = document.querySelector('#login-feedback');
    const submit = document.querySelector('#login-submit');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        feedback.hidden = true;
        submit.disabled = true;
        submit.textContent = 'Signing in…';

        try {
            await refreshCsrfCookie();
            const response = await fetch('/api/auth/login', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({
                    email: form.elements.email.value,
                    password: form.elements.password.value,
                }),
            });

            if (!response.ok) {
                const result = await response.json().catch(() => ({}));
                throw new Error(result.message || 'Sign-in failed. Please try again.');
            }

            window.location.assign('/equipments');
        } catch (error) {
            feedback.textContent = error.message || 'A network error occurred. Please try again.';
            feedback.hidden = false;
        } finally {
            submit.disabled = false;
            submit.textContent = 'Sign in';
        }
    });
};

const createEquipmentCard = (equipment) => {
    const item = document.createElement('li');
    item.className = 'equipment-card';

    const details = document.createElement('dl');
    const fields = [
        ['Code', equipment.code],
        ['Name', equipment.name],
        ['Category', equipment.category?.name ?? 'Uncategorized'],
        ['Status', equipment.status],
    ];

    fields.forEach(([label, value]) => {
        const group = document.createElement('div');
        const term = document.createElement('dt');
        const description = document.createElement('dd');
        term.textContent = label;
        description.textContent = value;
        if (label === 'Status') description.className = `status status-${value}`;
        group.append(term, description);
        details.append(group);
    });

    item.append(details);

    return item;
};

const initializeEquipmentList = () => {
    const list = document.querySelector('#equipment-list');

    if (!list) return;

    const loading = document.querySelector('#list-loading');
    const empty = document.querySelector('#list-empty');
    const error = document.querySelector('#list-error');
    const retry = document.querySelector('#retry-button');

    const load = async () => {
        loading.hidden = false;
        empty.hidden = true;
        error.hidden = true;
        retry.hidden = true;
        list.hidden = true;
        list.replaceChildren();

        try {
            const response = await fetch('/api/equipments', {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error(response.status === 401
                    ? 'Your session has expired. Sign in again to view the catalog.'
                    : 'The catalog could not be loaded. Please retry.');
            }

            const result = await response.json();
            const equipments = Array.isArray(result.data) ? result.data : [];
            loading.hidden = true;

            if (equipments.length === 0) {
                empty.hidden = false;
                return;
            }

            equipments.forEach((equipment) => list.append(createEquipmentCard(equipment)));
            list.hidden = false;
        } catch (loadError) {
            loading.hidden = true;
            error.textContent = loadError.message || 'A network error occurred. Please retry.';
            error.hidden = false;
            retry.hidden = false;
        }
    };

    retry.addEventListener('click', load);
    document.querySelector('#logout-button')?.addEventListener('click', async (event) => {
        const button = event.currentTarget;
        button.disabled = true;

        try {
            await refreshCsrfCookie();
            await fetch('/api/auth/logout', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-XSRF-TOKEN': csrfToken() },
            });
        } finally {
            window.location.assign('/login');
        }
    });

    load();
};

initializeLogin();
initializeEquipmentList();
