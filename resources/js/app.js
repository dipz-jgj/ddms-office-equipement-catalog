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

const showToast = (message) => {
    const region = document.querySelector('#toast-region');

    if (!region) return;

    const toast = document.createElement('div');
    toast.className = 'toast toast-success';
    toast.setAttribute('role', 'status');

    const mark = document.createElement('span');
    mark.className = 'toast-mark';
    mark.setAttribute('aria-hidden', 'true');
    mark.textContent = '✓';

    const content = document.createElement('div');
    content.className = 'toast-content';
    const title = document.createElement('strong');
    title.textContent = 'All set';
    const detail = document.createElement('span');
    detail.textContent = message;
    content.append(title, detail);

    const dismiss = document.createElement('button');
    dismiss.className = 'toast-dismiss';
    dismiss.type = 'button';
    dismiss.setAttribute('aria-label', 'Dismiss notification');
    dismiss.textContent = '×';

    toast.append(mark, content, dismiss);
    region.replaceChildren(toast);

    const timeout = window.setTimeout(() => toast.remove(), 5000);
    dismiss.addEventListener('click', () => {
        window.clearTimeout(timeout);
        toast.remove();
    });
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

const createEquipmentCard = (equipment, isAdmin, onDelete) => {
    const item = document.createElement('li');
    item.className = 'equipment-card';

    const details = document.createElement('dl');
    const statusText = equipment.status === true
        ? 'Active'
        : equipment.status === false ? 'Inactive' : 'Not specified';
    const fields = [
        ['Code', equipment.code],
        ['Name', equipment.name],
        ['Category', equipment.category?.name ?? 'Uncategorized'],
        ['Status', statusText],
    ];

    fields.forEach(([label, value]) => {
        const group = document.createElement('div');
        const term = document.createElement('dt');
        const description = document.createElement('dd');
        term.textContent = label;
        description.textContent = value;
        if (label === 'Status') {
            description.className = equipment.status === true
                ? 'status status-active'
                : equipment.status === false ? 'status status-inactive' : 'status status-unspecified';
        }
        group.append(term, description);
        details.append(group);
    });

    item.append(details);

    if (isAdmin) {
        const actions = document.createElement('div');
        actions.className = 'equipment-actions';
        actions.setAttribute('aria-label', `Actions for ${equipment.name}`);

        const edit = document.createElement('a');
        edit.className = 'button button-secondary';
        edit.href = `/equipments/${encodeURIComponent(equipment.id)}/edit`;
        edit.textContent = 'Edit';
        edit.setAttribute('aria-label', `Edit ${equipment.name}`);

        const remove = document.createElement('button');
        remove.className = 'button button-danger';
        remove.type = 'button';
        remove.textContent = 'Delete';
        remove.setAttribute('aria-label', `Delete ${equipment.name}`);
        remove.addEventListener('click', () => onDelete(equipment, item, remove));

        actions.append(edit, remove);
        item.append(actions);
    }

    return item;
};

const initializeEquipmentList = () => {
    const list = document.querySelector('#equipment-list');

    if (!list) return;

    const loading = document.querySelector('#list-loading');
    const empty = document.querySelector('#list-empty');
    const error = document.querySelector('#list-error');
    const retry = document.querySelector('#retry-button');
    const isAdmin = list.dataset.role === 'admin';
    const deleteDialog = document.querySelector('#delete-dialog');
    const deleteName = document.querySelector('#delete-equipment-name');
    const deleteError = document.querySelector('#delete-dialog-error');
    const confirmDelete = document.querySelector('#delete-confirm');
    const cancelDelete = document.querySelector('#delete-cancel');
    let pendingDelete = null;

    const savedMessage = window.sessionStorage.getItem('equipment-success-toast');
    if (savedMessage) {
        window.sessionStorage.removeItem('equipment-success-toast');
        showToast(savedMessage);
    }

    const removeEquipment = async () => {
        if (!pendingDelete || confirmDelete.disabled) return;

        const target = pendingDelete;
        confirmDelete.disabled = true;
        cancelDelete.disabled = true;
        target.button.disabled = true;
        deleteError.hidden = true;

        try {
            await refreshCsrfCookie();
            const response = await fetch(`/api/equipments/${encodeURIComponent(target.equipment.id)}`, {
                method: 'DELETE',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-XSRF-TOKEN': csrfToken() },
            });

            if (!response.ok) {
                const result = await response.json().catch(() => ({}));
                throw new Error(result.message || 'The equipment could not be deleted. Please retry.');
            }

            target.item.remove();
            pendingDelete = null;
            deleteDialog.close();
            showToast(`${target.equipment.name} was deleted.`);
            if (list.children.length === 0) {
                list.hidden = true;
                empty.hidden = false;
            }
        } catch (requestError) {
            deleteError.textContent = requestError.message || 'A network error occurred. Please retry.';
            deleteError.hidden = false;
            confirmDelete.disabled = false;
            cancelDelete.disabled = false;
            target.button.disabled = false;
        }
    };

    confirmDelete.addEventListener('click', removeEquipment);
    cancelDelete.addEventListener('click', () => deleteDialog.close());
    deleteDialog.addEventListener('cancel', (event) => {
        if (confirmDelete.disabled) event.preventDefault();
    });
    deleteDialog.addEventListener('close', () => {
        pendingDelete = null;
        confirmDelete.disabled = false;
        cancelDelete.disabled = false;
    });
    deleteDialog.addEventListener('click', (event) => {
        if (event.target === deleteDialog && !confirmDelete.disabled) deleteDialog.close();
    });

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

            equipments.forEach((equipment) => list.append(createEquipmentCard(equipment, isAdmin, requestDelete)));
            list.hidden = false;
        } catch (loadError) {
            loading.hidden = true;
            error.textContent = loadError.message || 'A network error occurred. Please retry.';
            error.hidden = false;
            retry.hidden = false;
        }
    };

    const requestDelete = (equipment, item, button) => {
        pendingDelete = { equipment, item, button };
        deleteName.textContent = equipment.name;
        deleteError.hidden = true;
        deleteError.textContent = '';
        deleteDialog.showModal();
        cancelDelete.focus();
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

const initializeEquipmentForm = () => {
    const form = document.querySelector('#equipment-form');

    if (!form) return;

    const feedback = document.querySelector('#form-feedback');
    const submit = document.querySelector('#form-submit');
    const fieldNames = ['code', 'name', 'category_id', 'status'];
    let succeeded = false;

    const clearFieldErrors = () => {
        fieldNames.forEach((name) => {
            const error = document.querySelector(`#${name}-error`);
            error.textContent = '';
            error.hidden = true;
            form.elements[name].removeAttribute('aria-invalid');
        });
    };

    form.addEventListener('input', clearFieldErrors);
    form.addEventListener('change', clearFieldErrors);
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFieldErrors();
        feedback.hidden = true;
        submit.disabled = true;
        submit.textContent = 'Saving…';

        const equipmentId = form.dataset.equipmentId;
        const method = equipmentId ? 'PUT' : 'POST';
        const url = equipmentId ? `/api/equipments/${encodeURIComponent(equipmentId)}` : '/api/equipments';

        try {
            await refreshCsrfCookie();
            const response = await fetch(url, {
                method,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify(Object.fromEntries(new FormData(form).entries())),
            });
            const result = response.status === 204 ? {} : await response.json().catch(() => ({}));

            if (response.status === 422 && result.errors) {
                Object.entries(result.errors).forEach(([name, messages]) => {
                    const fieldError = document.querySelector(`#${name}-error`);
                    const field = form.elements[name];
                    if (fieldError && field) {
                        fieldError.textContent = messages.join(' ');
                        fieldError.hidden = false;
                        field.setAttribute('aria-invalid', 'true');
                    }
                });
                feedback.textContent = result.message || 'Please correct the highlighted fields.';
                feedback.className = 'feedback';
                feedback.hidden = false;
                return;
            }

            if (!response.ok) {
                throw new Error(result.message || 'The equipment could not be saved. Please try again.');
            }

            succeeded = true;
            const successMessage = equipmentId
                ? 'Equipment changes saved successfully.'
                : 'Equipment added successfully.';

            window.sessionStorage.setItem('equipment-success-toast', successMessage);
            window.location.assign('/equipments');
        } catch (requestError) {
            feedback.textContent = requestError.message || 'A network error occurred. Please try again.';
            feedback.className = 'feedback';
            feedback.hidden = false;
        } finally {
            if (!succeeded) {
                submit.disabled = false;
                submit.textContent = equipmentId ? 'Save changes' : 'Create equipment';
            }
        }
    });
};

initializeLogin();
initializeEquipmentList();
initializeEquipmentForm();
