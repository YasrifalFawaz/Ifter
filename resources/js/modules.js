const openDialog = (dialog) => {
    dialog.showModal();
    dialog.querySelector('[aria-invalid="true"]')?.focus();
};

document.querySelectorAll('[data-open-dialog]').forEach((trigger) => {
    const dialog = document.getElementById(trigger.dataset.openDialog);
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-controls', dialog.id);
    trigger.addEventListener('click', () => openDialog(dialog));
    dialog.addEventListener('close', () => {
        dialog.querySelector('form')?.reset();
        if (dialog.id === 'buat-tugas') updateRecipientWarning();
        trigger.focus();
    });
});

document.querySelectorAll('[data-close-dialog]').forEach((button) => {
    button.addEventListener('click', () => button.closest('dialog').close());
});

const assignmentForm = document.querySelector('#buat-tugas form');
function updateRecipientWarning() {
    const teacher = assignmentForm.elements.penerima_id.selectedOptions[0]?.dataset.role === 'guru';
    const routine = assignmentForm.elements.jenis.value === 'Tugas Rutin SOP';
    assignmentForm.querySelector('[data-sop-warning]').hidden = !(teacher && routine);
}

if (assignmentForm) {
    updateRecipientWarning();
    assignmentForm.addEventListener('change', updateRecipientWarning);
}

const confirmation = document.getElementById('delete-dialog');
if (confirmation) {
    let pendingForm;
    document.querySelectorAll('form[data-confirm-delete]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            pendingForm = form;
            confirmation.querySelector('[data-delete-subject]').textContent = form.dataset.confirmDelete;
            openDialog(confirmation);
        });
    });
    confirmation.querySelector('[data-accept-delete]').addEventListener('click', () => {
        confirmation.close();
        pendingForm.submit();
    });
}

const uploadDialog = document.querySelector('dialog#unggah');
if (uploadDialog && location.hash === '#unggah') {
    openDialog(uploadDialog);
    history.replaceState(history.state, '', location.pathname + location.search);
}

const invalid = document.querySelector('.if-field [aria-invalid="true"]');
if (invalid) {
    const dialog = invalid.closest('dialog');
    if (dialog && !dialog.open) {
        openDialog(dialog);
    } else {
        invalid.focus();
    }
}

document.querySelectorAll('.if-file').forEach((field) => {
    const input = field.querySelector('input');
    const output = field.querySelector('output');
    const showFilename = () => {
        output.textContent = input.files[0]?.name || 'Belum ada berkas';
    };
    field.classList.add('is-ready');
    field.querySelector('span').hidden = false;
    output.hidden = false;
    input.addEventListener('change', showFilename);
    input.form?.addEventListener('reset', () => queueMicrotask(showFilename));
    window.addEventListener('pageshow', showFilename);
});

document.querySelectorAll('form[data-save]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }
        const button = event.submitter;
        if (!button || button.formNoValidate) return;
        form.setAttribute('aria-busy', 'true');
        const content = Array.from(button.childNodes);
        button.disabled = true;
        button.textContent = form.dataset.save || 'Menyimpan…';
        window.addEventListener('pageshow', () => {
            button.disabled = false;
            button.replaceChildren(...content);
            form.removeAttribute('aria-busy');
        }, { once: true });
    });
});
