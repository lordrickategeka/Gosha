import './bootstrap';

/* The shared processing indicator is defined in components/processing-indicator.
 * Keeping one implementation prevents click and Livewire request counters from
 * getting out of sync. */
/*
// It is deliberately lightweight so it also works on pages without Alpine.
(() => {
    let pending = 0;
    let finishTimer;

    const indicator = document.createElement('div');
    indicator.className = 'app-loading-indicator';
    indicator.setAttribute('role', 'status');
    indicator.setAttribute('aria-label', 'Processing');
    indicator.innerHTML = '<span class="app-loading-indicator__bar"></span><span class="app-loading-indicator__label">Processing…</span>';

    const show = () => {
        clearTimeout(finishTimer);
        pending += 1;
        if (!indicator.isConnected) document.body.appendChild(indicator);
        requestAnimationFrame(() => indicator.classList.add('is-visible'));
    };

    const hide = () => {
        pending = Math.max(0, pending - 1);
        if (pending > 0) return;
        finishTimer = setTimeout(() => indicator.classList.remove('is-visible'), 180);
    };

    document.addEventListener('click', (event) => {
        const target = event.target.closest('button, a, [role="button"], [data-href]');
        if (!target || target.disabled || target.matches('[aria-haspopup], [data-no-loading]')) return;
        if (target.closest('[wire\\:click], [wire\\:submit]') || target.matches('a[href]:not([href^="#"])') || target.matches('[data-href]')) show();
    }, true);

    document.addEventListener('submit', (event) => {
        if (!event.defaultPrevented) show();
    }, true);

    document.addEventListener('livewire:init', () => {
        Livewire.hook('request', ({ succeed, fail }) => {
            show();
            succeed(() => hide());
            fail(() => hide());
        });
    });

    window.addEventListener('pageshow', () => { pending = 0; hide(); });
})();
*/

// Guarded Alpine initialization: only initialize if not already present.
// if (!window.Alpine) {
// 	import('alpinejs').then(({ default: Alpine }) => {
// 		window.Alpine = Alpine;
// 		if (!window.Alpine.__started && typeof window.Alpine.start === 'function') {
// 			Alpine.start();
// 			window.Alpine.__started = true;
// 		}
// 	}).catch(err => {
// 		console.warn('Failed to load Alpine:', err);
// 	});
// } else {
// 	if (!window.Alpine.__started && typeof window.Alpine.start === 'function') {
// 		window.Alpine.start();
// 		window.Alpine.__started = true;
// 	}
// }


// import './bootstrap';

// Alpine.js (if not using Livewire's built-in Alpine)
// import Alpine from 'alpinejs';
// window.Alpine = Alpine;
// Alpine.start();

// Global helpers
window.formatCurrency = function(amount, currency = 'UGX') {
    return new Intl.NumberFormat('en-UG', {
        style: 'currency',
        currency: currency,
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(amount);
};

window.formatDate = function(date) {
    return new Intl.DateTimeFormat('en-UG', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(date));
};

window.formatTime = function(time) {
    return new Intl.DateTimeFormat('en-UG', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(new Date(`2000-01-01T${time}`));
};

// Toast notifications via Livewire events
document.addEventListener('livewire:initialized', () => {
    Livewire.on('toast', (event) => {
        // You can integrate with a toast library here
        console.log('Toast:', event);
    });

    Livewire.on('confirm', (event) => {
        if (confirm(event.message)) {
            Livewire.dispatch(event.onConfirmed);
        }
    });
});

// Close dropdowns when clicking outside
document.addEventListener('click', (e) => {
    const dropdowns = document.querySelectorAll('.dropdown.dropdown-open');
    dropdowns.forEach((dropdown) => {
        if (!dropdown.contains(e.target)) {
            dropdown.classList.remove('dropdown-open');
            dropdown.querySelector('details')?.removeAttribute('open');
        }
    });
});

// Clickable table rows: <tr data-href="/work-orders/1042"> (ported from detheme/garagehq.js)
document.addEventListener('click', (e) => {
    const row = e.target.closest('[data-href]');
    if (!row) return;
    if (e.target.closest('button, a, input, select')) return;
    window.location.href = row.getAttribute('data-href');
});

// Keyboard shortcuts
document.addEventListener('keydown', (e) => {
    // Ctrl/Cmd + K for search
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        document.querySelector('[data-search-input]')?.focus();
    }

    // Escape to close modals
    if (e.key === 'Escape') {
        const modals = document.querySelectorAll('.modal.modal-open');
        modals.forEach((modal) => {
            modal.classList.remove('modal-open');
        });
    }
});
