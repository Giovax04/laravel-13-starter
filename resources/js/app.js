import Alpine from 'alpinejs';

window.Alpine = Alpine;

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.hasAttribute('data-no-loading')) {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = 'true';

    const submitter = event.submitter instanceof HTMLElement
        ? event.submitter
        : form.querySelector('button[type="submit"], input[type="submit"]');

    if (submitter) {
        submitter.setAttribute('data-loading', 'true');
        submitter.setAttribute('aria-busy', 'true');

        window.setTimeout(() => {
            submitter.setAttribute('disabled', 'disabled');
        }, 0);
    }
});

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }

    document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
        delete form.dataset.submitting;
    });

    document.querySelectorAll('[data-loading="true"]').forEach((button) => {
        button.removeAttribute('data-loading');
        button.removeAttribute('aria-busy');
        button.removeAttribute('disabled');
    });
});

Alpine.start();
