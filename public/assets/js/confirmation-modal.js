(() => {
    const backdrop = document.getElementById('appActionConfirmModal');
    const dialog = document.getElementById('appActionConfirmDialog');
    const eyebrow = document.getElementById('appActionConfirmEyebrow');
    const icon = document.getElementById('appActionConfirmIcon');
    const title = document.getElementById('appActionConfirmTitle');
    const description = document.getElementById('appActionConfirmDescription');
    const cancelButton = document.getElementById('appActionConfirmCancel');
    const acceptButton = document.getElementById('appActionConfirmAccept');

    if (!backdrop || !dialog || !eyebrow || !icon || !title || !description || !cancelButton || !acceptButton) return;

    let pendingForm = null;
    let pendingSubmitter = null;
    let approvedForm = null;
    let previouslyFocused = null;

    const closeModal = (restoreFocus = true) => {
        backdrop.hidden = true;
        document.body.classList.remove('confirm-modal-open');
        dialog.classList.remove('is-danger');

        if (restoreFocus && previouslyFocused instanceof HTMLElement) previouslyFocused.focus();

        pendingForm = null;
        pendingSubmitter = null;
        previouslyFocused = null;
    };

    const openModal = (form, submitter) => {
        pendingForm = form;
        pendingSubmitter = submitter;
        previouslyFocused = submitter instanceof HTMLElement ? submitter : document.activeElement;
        title.textContent = form.dataset.confirmTitle || 'Confirm this action';
        description.textContent = form.dataset.confirmMessage || 'Are you sure you want to continue?';
        acceptButton.textContent = form.dataset.confirmAccept || 'Continue';
        cancelButton.textContent = form.dataset.confirmCancel || 'Cancel';
        eyebrow.textContent = form.dataset.confirmEyebrow || 'Confirmation required';

        const isDanger = form.dataset.confirmVariant === 'danger';
        dialog.classList.toggle('is-danger', isDanger);
        icon.innerHTML = `<i class="bi ${isDanger ? 'bi-trash3' : 'bi-exclamation-circle'}" aria-hidden="true"></i>`;
        backdrop.hidden = false;
        document.body.classList.add('confirm-modal-open');
        cancelButton.focus();
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirmMessage) return;

        if (approvedForm === form) {
            approvedForm = null;
            return;
        }

        event.preventDefault();
        openModal(form, event.submitter);
    }, true);

    cancelButton.addEventListener('click', () => closeModal());
    backdrop.addEventListener('click', (event) => {
        if (event.target === backdrop) closeModal();
    });
    acceptButton.addEventListener('click', () => {
        if (!pendingForm) return;

        const form = pendingForm;
        const submitter = pendingSubmitter;
        closeModal(false);
        approvedForm = form;

        if (submitter instanceof HTMLElement) {
            form.requestSubmit(submitter);
        } else {
            form.requestSubmit();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (backdrop.hidden) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            closeModal();
            return;
        }

        if (event.key === 'Tab') {
            const first = cancelButton;
            const last = acceptButton;

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
})();
