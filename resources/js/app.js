import 'bootstrap-icons/font/bootstrap-icons.css';
import { Collapse, Dropdown, Modal, Offcanvas } from 'bootstrap';

// Confirmation for destructive actions: <form data-confirm="Cancel this appointment?">
const confirmModalEl = document.getElementById('confirm-modal');
if (confirmModalEl) {
    const modal = new Modal(confirmModalEl);
    const messageEl = confirmModalEl.querySelector('[data-confirm-message]');
    const acceptBtn = confirmModalEl.querySelector('[data-confirm-accept]');
    let pendingForm = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed) {
            return;
        }
        event.preventDefault();
        pendingForm = form;
        messageEl.textContent = form.dataset.confirm;
        acceptBtn.textContent = form.dataset.confirmButton || 'Confirm';
        modal.show();
    }, true);

    acceptBtn.addEventListener('click', () => {
        if (!pendingForm) return;
        pendingForm.dataset.confirmed = '1';
        modal.hide();
        pendingForm.requestSubmit();
    });

    confirmModalEl.addEventListener('hidden.bs.modal', () => {
        if (pendingForm && !pendingForm.dataset.confirmed) pendingForm = null;
    });
}

// Prevent double submission and show progress on the submit button.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form.method.toLowerCase() === 'get') {
        return;
    }
    const button = event.submitter || form.querySelector('[type="submit"]');
    if (button && !button.disabled) {
        // Keep the submitter's name/value in the request after disabling it.
        if (button.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = button.name;
            hidden.value = button.value;
            form.appendChild(hidden);
        }
        button.disabled = true;
        button.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>');
    }
});

// Auto-submit filter selects marked with data-autosubmit.
document.querySelectorAll('[data-autosubmit]').forEach((el) => {
    el.addEventListener('change', () => el.form?.requestSubmit());
});

// Charts are only loaded on pages that contain one.
const charts = document.querySelectorAll('canvas[data-chart]');
if (charts.length) {
    import('chart.js/auto').then(({ default: Chart }) => {
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#5f6f78';
        Chart.defaults.borderColor = '#edf1f3';
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.legend.labels.pointStyle = 'rectRounded';
        Chart.defaults.plugins.legend.labels.boxWidth = 10;
        Chart.defaults.plugins.legend.labels.boxHeight = 10;
        Chart.defaults.plugins.legend.labels.padding = 16;
        Object.assign(Chart.defaults.plugins.tooltip, {
            backgroundColor: '#15232b',
            padding: 10,
            cornerRadius: 8,
            boxPadding: 4,
            usePointStyle: true,
            titleFont: { weight: '600' },
        });

        charts.forEach((canvas) => {
            const box = canvas.parentElement;
            if (box?.dataset.chartHeight) {
                box.style.height = `${box.dataset.chartHeight}px`;
            }
            new Chart(canvas, JSON.parse(canvas.dataset.chart));
        });
    });
}

export { Collapse, Dropdown, Offcanvas };
