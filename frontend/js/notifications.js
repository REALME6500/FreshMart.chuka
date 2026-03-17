/**
 * Toast Notification System — FreshMart
 * Replaces browser alert() with beautiful, stackable toast notifications.
 * Exported as ES module AND exposed on window for non-module scripts (admin.js).
 */

const TOAST_GAP = 12; // px between toasts
const TOAST_MARGIN_TOP = 24; // px from top of viewport

function createToastContainer() {
    let container = document.getElementById('fm-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'fm-toast-container';
        document.body.appendChild(container);
    }
    return container;
}

/**
 * Show a toast notification.
 * @param {string} message   - The text to display.
 * @param {'success'|'error'|'warning'|'info'} type - Notification type.
 * @param {number} duration  - Auto-dismiss time in ms (0 = no auto-dismiss).
 */
export function showNotification(message, type = 'info', duration = 4500) {
    const container = createToastContainer();

    const toast = document.createElement('div');
    toast.className = `fm-toast fm-toast--${type}`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'polite');

    const icons = {
        success: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`,
        error:   `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>`,
        warning: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>`,
        info:    `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 16v-4m0-4h.01"/></svg>`
    };

    toast.innerHTML = `
        <div class="fm-toast__icon">${icons[type] || icons.info}</div>
        <div class="fm-toast__body">
            <span class="fm-toast__message">${message}</span>
        </div>
        <button class="fm-toast__close" aria-label="Dismiss notification">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
        <div class="fm-toast__progress"></div>
    `;

    container.appendChild(toast);

    // Trigger entrance animation
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            toast.classList.add('fm-toast--visible');
        });
    });

    // Progress bar animation
    const progressBar = toast.querySelector('.fm-toast__progress');
    if (duration > 0 && progressBar) {
        progressBar.style.transitionDuration = `${duration}ms`;
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                progressBar.classList.add('fm-toast__progress--running');
            });
        });
    }

    // Auto-dismiss
    let autoTimer = null;
    if (duration > 0) {
        autoTimer = setTimeout(() => dismiss(toast), duration);
    }

    // Close button
    toast.querySelector('.fm-toast__close').addEventListener('click', () => {
        if (autoTimer) clearTimeout(autoTimer);
        dismiss(toast);
    });

    // Pause progress on hover
    toast.addEventListener('mouseenter', () => {
        if (autoTimer) clearTimeout(autoTimer);
        progressBar && progressBar.classList.add('fm-toast__progress--paused');
    });
    toast.addEventListener('mouseleave', () => {
        progressBar && progressBar.classList.remove('fm-toast__progress--paused');
        if (duration > 0) {
            autoTimer = setTimeout(() => dismiss(toast), 1500);
        }
    });

    return toast;
}

function dismiss(toast) {
    toast.classList.remove('fm-toast--visible');
    toast.classList.add('fm-toast--hiding');
    toast.addEventListener('transitionend', () => toast.remove(), { once: true });
    // Fallback removal
    setTimeout(() => { if (toast.parentNode) toast.remove(); }, 600);
}

// Expose globally for non-module scripts (admin.js)
window.showNotification = showNotification;
