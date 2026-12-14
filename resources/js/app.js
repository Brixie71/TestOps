import Swal from 'sweetalert2';
import './dialogs';
import './notifications';
import { isDarkMode } from './theme';

/**
 * The server flashes a confirmation (session 'status') or a failure
 * (session 'error') for the redirect that follows a mutation. The layout
 * exposes them as body data attributes; this shows the matching SweetAlert
 * so every action ends in a success or failure modal instead of an inline
 * paragraph.
 */
const flashStatus = document.body.dataset.flashStatus;
const flashError = document.body.dataset.flashError;

/**
 * The active accent is the remapped --color-indigo-600 ramp from app.css, so
 * modal buttons follow the chosen colour theme instead of a fixed indigo.
 */
const accentColor = () => {
    const value = getComputedStyle(document.documentElement)
        .getPropertyValue('--color-indigo-600')
        .trim();

    return value || '#4f46e5';
};

if (flashStatus || flashError) {
    const failed = Boolean(flashError);

    Swal.fire({
        icon: failed ? 'error' : 'success',
        title: failed ? 'Action failed' : 'Success',
        text: flashError || flashStatus,
        confirmButtonText: 'OK',
        confirmButtonColor: failed ? '#e11d48' : accentColor(),
        background: isDarkMode() ? '#0f172a' : '#ffffff',
        color: isDarkMode() ? '#e2e8f0' : '#0f172a',
    });
}

/**
 * Confirmation guard for destructive forms: any form marked with
 * data-confirm-delete shows a SweetAlert dialog before it submits.
 *
 * The form still carries its own CSRF token and method spoofing, and the
 * server enforces authorization; this only prevents accidental clicks.
 */
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.matches('[data-confirm-delete]')) {
        return;
    }

    if (form.dataset.confirmDelete === 'confirmed') {
        return;
    }

    event.preventDefault();

    const isDark = isDarkMode();

    Swal.fire({
        title: form.dataset.confirmTitle || 'Are you sure?',
        text: form.dataset.confirmText || 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: form.dataset.confirmButton || 'Delete',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#e11d48',
        cancelButtonColor: isDark ? '#334155' : '#e2e8f0',
        focusCancel: true,
        background: isDark ? '#0f172a' : '#ffffff',
        color: isDark ? '#e2e8f0' : '#0f172a',
    }).then((result) => {
        if (!result.isConfirmed) {
            return;
        }

        form.dataset.confirmDelete = 'confirmed';
        form.requestSubmit();
    });
});

/**
 * File inputs that carry data-max-bytes (server-side upload cap) are checked
 * before submit: PHP otherwise discards an oversized upload and the user only
 * sees a generic failure. The input is cleared so the required rule stops the
 * submit and the message names the limit.
 */
const formatBytes = (bytes) =>
    bytes >= 1048576
        ? `${(bytes / 1048576).toFixed(1)} MB`
        : `${Math.max(1, Math.round(bytes / 1024))} KB`;

document.addEventListener('change', (event) => {
    const input = event.target;

    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.dataset.maxBytes) {
        return;
    }

    const max = Number(input.dataset.maxBytes);
    const file = input.files?.[0];

    if (!file || !Number.isFinite(max) || file.size <= max) {
        return;
    }

    input.value = '';

    const isDark = isDarkMode();

    Swal.fire({
        icon: 'error',
        title: 'File too large',
        text: `${file.name} is ${formatBytes(file.size)}. The limit is ${formatBytes(max)}.`,
        confirmButtonText: 'OK',
        confirmButtonColor: '#e11d48',
        background: isDark ? '#0f172a' : '#ffffff',
        color: isDark ? '#e2e8f0' : '#0f172a',
    });
});

// D3 is only needed where the server rendered the dashboard chart payload,
// so keep it out of the bundle every other page loads.
if (document.getElementById('dashboard-chart-data')) {
    import('./dashboard-charts').catch((error) => {
        console.error('Dashboard charts could not be loaded.', error);
    });
}

// The project page renders its own payload; load the results donut only there.
if (document.getElementById('project-chart-data')) {
    import('./project-charts').catch((error) => {
        console.error('Project charts could not be loaded.', error);
    });
}
