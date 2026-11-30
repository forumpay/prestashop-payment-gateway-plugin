(function (window, $) {
    const MODAL_ID = 'forumpay-admin-dialog';

    function ensureModal() {
        let modal = document.getElementById(MODAL_ID);
        if (modal) {
            return modal;
        }

        modal = document.createElement('div');
        modal.id = MODAL_ID;
        modal.className = 'modal';
        modal.tabIndex = -1;
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-labelledby', MODAL_ID + '-title');
        modal.setAttribute('aria-hidden', 'true');
        modal.innerHTML =
            '<div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 600px;">' +
                '<div class="modal-content">' +
                    '<div class="modal-header">' +
                        '<h5 class="modal-title" id="' + MODAL_ID + '-title">ForumPay</h5>' +
                        '<button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">' +
                            '<span aria-hidden="true">&times;</span>' +
                        '</button>' +
                    '</div>' +
                    '<div class="modal-body">' +
                        '<div class="forumpay-admin-dialog-content"></div>' +
                    '</div>' +
                    '<div class="modal-footer">' +
                        '<button type="button" class="btn btn-primary" data-dismiss="modal" data-bs-dismiss="modal">OK</button>' +
                    '</div>' +
                '</div>' +
            '</div>';

        document.body.appendChild(modal);
        return modal;
    }

    function onHiddenOnce(modal, callback) {
        let done = false;
        const finish = function () {
            if (done) {
                return;
            }
            done = true;
            modal.removeEventListener('hidden.bs.modal', finish);
            if ($) {
                $(modal).off('hidden.bs.modal', finish);
            }
            if (typeof callback === 'function') {
                callback();
            }
        };

        modal.addEventListener('hidden.bs.modal', finish);
        if ($) {
            $(modal).on('hidden.bs.modal', finish);
        }

        return finish;
    }

    function showModal(modal) {
        if (window.bootstrap && window.bootstrap.Modal) {
            const Modal = window.bootstrap.Modal;
            const instance = typeof Modal.getOrCreateInstance === 'function'
                ? Modal.getOrCreateInstance(modal)
                : new Modal(modal);
            instance.show();
            return true;
        }

        if ($ && typeof $(modal).modal === 'function') {
            $(modal).modal('show');
            return true;
        }

        return false;
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function textToHtml(value) {
        return escapeHtml(value).replace(/\n/g, '<br>');
    }

    window.ForumPayAdminDialog = {
        show: function (message, onClose) {
            const modal = ensureModal();
            const titleEl = modal.querySelector('.modal-title');
            let body = modal.querySelector('.forumpay-admin-dialog-content');
            if (!body) {
                const modalBody = modal.querySelector('.modal-body');
                modalBody.innerHTML = '<div class="forumpay-admin-dialog-content"></div>';
                body = modal.querySelector('.forumpay-admin-dialog-content');
            }

            let title = 'ForumPay';
            let html = '';
            let closeCb = onClose;

            if (message && typeof message === 'object') {
                title = message.title || title;
                closeCb = message.onClose || onClose;
                html = message.html
                    ? String(message.html)
                    : textToHtml(message.text || message.message || '');
            } else {
                html = textToHtml(message);
            }

            titleEl.textContent = title;
            body.innerHTML = html;

            const finish = onHiddenOnce(modal, closeCb);
            if (!showModal(modal)) {
                finish();
            }
        }
    };
})(window, window.jQuery);
