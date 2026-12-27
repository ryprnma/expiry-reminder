// Small progressive enhancements. Every page also works without JavaScript.

const navToggle = document.querySelector('[data-nav-toggle]');

if (navToggle) {
    const root = document.documentElement;
    const showState = () => navToggle.setAttribute('aria-expanded', String(!root.classList.contains('nav-closed')));

    navToggle.hidden = false;
    showState();

    navToggle.addEventListener('click', () => {
        const closed = root.classList.toggle('nav-closed');
        showState();

        try {
            localStorage.setItem('nav', closed ? 'closed' : 'open');
        } catch {
            // Storage can be blocked; the button still works on this page.
        }
    });
}

const dialog = document.querySelector('[data-confirm-dialog]');

if (dialog?.showModal) {
    let pending = null;

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            pending = form;
            dialog.returnValue = '';
            dialog.querySelector('[data-confirm-name]').textContent = form.dataset.confirm;
            dialog.showModal();
        });
    });

    dialog.addEventListener('close', () => {
        if (dialog.returnValue === 'delete') {
            pending?.submit();
        }
    });

    // A click on the backdrop closes the dialog.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
}

document.querySelectorAll('form[data-busy]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button');
        button.disabled = true;
        button.classList.add('busy');
        button.querySelector('span').textContent = form.dataset.busy;
    });
});

document.querySelectorAll('form[data-filters]').forEach((form) => {
    form.addEventListener('change', (event) => {
        if (event.target.type !== 'search') {
            form.requestSubmit();
        }
    });
});

const assetForm = document.querySelector('[data-asset-form]');

if (assetForm) {
    const matches = (list) => list.split(' ').includes(assetForm.elements.type.value);

    const update = () => {
        assetForm.querySelectorAll('[data-only-for]').forEach((element) => {
            const visible = matches(element.dataset.onlyFor);
            element.hidden = !visible;
            element.querySelectorAll('input').forEach((input) => {
                input.disabled = !visible;
            });
        });
        assetForm.querySelectorAll('[data-hide-for]').forEach((element) => {
            element.hidden = matches(element.dataset.hideFor);
        });
        assetForm.querySelectorAll('[data-required-for]').forEach((input) => {
            input.required = matches(input.dataset.requiredFor);
        });
    };

    assetForm.querySelectorAll('[name="type"]').forEach((radio) => radio.addEventListener('change', update));
    update();
}
