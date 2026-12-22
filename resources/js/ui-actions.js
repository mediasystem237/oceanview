/**
 * Small page behaviours declared with data-* attributes instead of inline on*
 * handlers, which the Content-Security-Policy blocks in production.
 *
 *   <form data-confirm="Supprimer ?">          asks before submitting
 *   <button data-open-dialog="cancel-modal">   opens <dialog id="cancel-modal">
 *   <button data-close-dialog>                 closes the surrounding <dialog>
 *   <select data-autosubmit>                   submits its form on change
 *   <button data-print>                        prints the page
 *   <button data-toggle-password>              shows / hides the password field before it
 */
export default function registerUiActions() {
    document.addEventListener('submit', (event) => {
        const message = event.target.dataset?.confirm;
        if (message && !window.confirm(message)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-open-dialog]');
        if (opener) {
            document.getElementById(opener.dataset.openDialog)?.showModal();
            return;
        }

        const eye = event.target.closest('[data-toggle-password]');
        if (eye) {
            const input = eye.parentElement.querySelector('input');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            eye.setAttribute('aria-pressed', String(show));
            eye.querySelector('[data-eye]').classList.toggle('hidden', show);
            eye.querySelector('[data-eye-off]').classList.toggle('hidden', !show);
            return;
        }

        if (event.target.closest('[data-print]')) {
            window.print();
            return;
        }

        const closer = event.target.closest('[data-close-dialog]');
        if (closer) {
            closer.closest('dialog')?.close();
        }
    });

    document.addEventListener('change', (event) => {
        if (event.target.matches('[data-autosubmit]')) {
            event.target.form?.requestSubmit();
        }
    });
}
