'use strict';

document.addEventListener('DOMContentLoaded', () => {
  // Inventory count edit modal dialog (replaces legacy window.prompt)
  const editDialog = document.getElementById('editCountDialog');
  if (editDialog instanceof HTMLDialogElement) {
    const isbnInput = document.getElementById('edit-isbn');
    const countInput = document.getElementById('edit-count');
    const titleEl = document.getElementById('edit-book-label');
    const cancelBtn = document.getElementById('cancelEditCountBtn');

    document.querySelectorAll('[data-edit-count-isbn]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const isbn = btn.getAttribute('data-edit-count-isbn') || '';
        const count = btn.getAttribute('data-edit-count-value') || '0';
        const title = btn.getAttribute('data-edit-count-title') || isbn;

        if (isbnInput instanceof HTMLInputElement) isbnInput.value = isbn;
        if (countInput instanceof HTMLInputElement) countInput.value = count;
        if (titleEl) titleEl.textContent = `${title} (${isbn})`;

        editDialog.showModal();
        if (countInput instanceof HTMLInputElement) {
          countInput.focus();
          countInput.select();
        }
      });
    });

    if (cancelBtn) {
      cancelBtn.addEventListener('click', () => {
        editDialog.close('cancel');
      });
    }

    // Light-dismiss fallback for browsers without <dialog closedby="any">
    if (!('closedBy' in HTMLDialogElement.prototype)) {
      const isOutside = (e, dialog) => {
        const r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
      };
      let pressedOutside = false;
      editDialog.addEventListener('pointerdown', (e) => {
        pressedOutside = isOutside(e, editDialog);
      });
      editDialog.addEventListener('pointerup', (e) => {
        if (pressedOutside && isOutside(e, editDialog)) {
          editDialog.close('dismiss');
        }
      });
    }
  }
});
