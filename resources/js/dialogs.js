/**
 * Shared modal behaviour for <x-dialog>. A trigger marked
 * data-dialog-target="<id>" opens that dialog; [data-dialog-close] or Escape
 * closes it. Focus moves into the dialog and returns to the trigger.
 *
 * Server-side URL template forms (change-role/remove-member) post to a
 * {member} route: the template (including the literal __MEMBER__ placeholder)
 * is generated in Blade, and the trigger's data attributes fill the values.
 * After a validation failure the dialog reopens server-side and the key is
 * restored from old('dialog_member').
 */
const MEMBER_PLACEHOLDER = '__MEMBER__';

let lastTrigger = null;

function rewriteAction(root, memberKey) {
    root.querySelectorAll('form[data-action-template]').forEach((form) => {
        const field = root.querySelector('[data-fill="member-key"]');
        const key =
            memberKey !== undefined && memberKey !== null && memberKey !== ''
                ? memberKey
                : field
                  ? field.value
                  : '';

        form.setAttribute(
            'action',
            form.getAttribute('data-action-template').replace(MEMBER_PLACEHOLDER, key),
        );
    });
}

function openDialog(root, trigger) {
    lastTrigger = trigger || null;
    root.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    // Populate per-member context from trigger data attributes.
    if (trigger) {
        root.querySelectorAll('[data-fill="member-key"]').forEach((el) => {
            el.value = trigger.dataset.memberKey || '';
        });
        root.querySelectorAll('[data-fill="member-name"]').forEach((el) => {
            el.textContent = trigger.dataset.memberName || '';
        });
        rewriteAction(root, trigger.dataset.memberKey);
    }

    const focusable = root.querySelector(
        'input:not([type=hidden]), select, textarea, button:not([data-dialog-close])',
    );

    (focusable || root.querySelector('button'))?.focus();
}

function closeDialog(root) {
    root.classList.add('hidden');
    document.body.style.overflow = '';

    if (lastTrigger) {
        lastTrigger.focus();
        lastTrigger = null;
    }
}

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-dialog-target]');

    if (trigger) {
        const root = document.getElementById(trigger.getAttribute('data-dialog-target'));

        if (root) {
            openDialog(root, trigger);
        }

        return;
    }

    if (event.target.closest('[data-dialog-close]')) {
        const open = event.target.closest('[role="dialog"]');

        if (open) {
            closeDialog(open);
        }
    }
});

document.addEventListener('keydown', (event) => {
    const open = document.querySelector('[role="dialog"]:not(.hidden)');

    if (!open) {
        return;
    }

    if (event.key === 'Escape') {
        closeDialog(open);

        return;
    }

    if (event.key === 'Tab') {
        const focusables = Array.prototype.filter.call(
            open.querySelectorAll('button, input, select, textarea, a[href]'),
            (el) => !el.disabled,
        );

        if (focusables.length === 0) {
            return;
        }

        const first = focusables[0];
        const last = focusables[focusables.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }
});

// Server-rendered reopen after validation failure: lock scroll immediately
// and restore the member-key action template.
const rendered = document.querySelector('[role="dialog"]:not(.hidden)');

if (rendered) {
    rewriteAction(rendered);
    document.body.style.overflow = 'hidden';
}
