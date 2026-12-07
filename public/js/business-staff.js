document.addEventListener('DOMContentLoaded', () => {
    function openModal(modal) {
        if (modal) modal.classList.add('k-modal--open');
    }
    function closeModal(modal) {
        if (modal) modal.classList.remove('k-modal--open');
    }

    const modalCreate = document.getElementById('modalCreateStaff');
    const modalEdit = document.getElementById('modalEditStaff');

    document.querySelectorAll('.js-close-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            [modalCreate, modalEdit].forEach(closeModal);
        });
    });

    const openCreateBtn = document.getElementById('btnOpenCreateStaff');
    if (openCreateBtn && modalCreate) {
        openCreateBtn.addEventListener('click', () => openModal(modalCreate));
    }

    // ----- Editar mesero -----
    const editButtons = document.querySelectorAll('.js-edit-staff');
    const formEdit = document.getElementById('formEditStaff');

    editButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            if (!formEdit) return;

            const id = btn.dataset.id;
            formEdit.action = `/staff/${id}`;

            formEdit.querySelector('[name="name"]').value = btn.dataset.name || '';
            formEdit.querySelector('[name="email"]').value = btn.dataset.email || '';
            formEdit.querySelector('[name="phone"]').value = btn.dataset.phone || '';
            formEdit.querySelector('[name="password"]').value = '';

            openModal(modalEdit);
        });
    });

    // ----- Toasts -----
    const stack = document.getElementById('kToastStack');
    if (stack) {
        stack.addEventListener('click', e => {
            if (e.target.classList.contains('k-toast__close')) {
                const toast = e.target.closest('.k-toast');
                if (toast) toast.classList.add('k-toast--hide');
            }
        });

        setTimeout(() => {
            stack.querySelectorAll('.k-toast').forEach(t => {
                t.classList.add('k-toast--hide');
            });
        }, 4000);
    }
});
