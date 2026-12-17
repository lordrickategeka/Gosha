<style>
    [data-app-loading-indicator] {
        position: fixed;
        inset: 0 0 auto;
        z-index: 2147483647;
        height: 3px;
        opacity: 0;
        pointer-events: none;
        transition: opacity 160ms ease;
    }

    [data-app-loading-indicator].is-visible { opacity: 1; }

    [data-app-loading-indicator]::before {
        content: '';
        display: block;
        width: 42%;
        height: 100%;
        background: #c8754d;
        box-shadow: 0 0 10px rgba(200, 117, 77, .65);
        animation: garagehq-loading 1.1s ease-in-out infinite;
    }

    [data-app-loading-indicator]::after {
        content: '';
        position: fixed;
        top: 18px;
        right: 20px;
        width: 18px;
        height: 18px;
        border: 2px solid rgba(200, 117, 77, .25);
        border-top-color: #c8754d;
        border-radius: 50%;
        animation: garagehq-spinner .75s linear infinite;
    }

    @keyframes garagehq-loading {
        0% { transform: translateX(-120%); }
        100% { transform: translateX(340%); }
    }

    @keyframes garagehq-spinner {
        to { transform: rotate(360deg); }
    }
</style>

<script>
    (() => {
        if (window.__garagehqLoadingIndicatorInitialized) return;
        window.__garagehqLoadingIndicatorInitialized = true;

        let pending = 0;
        let hideTimer;
        let safetyTimer;
        const maxVisibleMs = 30000;
        const getIndicator = () => {
            let indicator = document.querySelector('[data-app-loading-indicator]');
            if (!indicator) {
                indicator = document.createElement('div');
                indicator.dataset.appLoadingIndicator = '';
                indicator.setAttribute('role', 'status');
                indicator.setAttribute('aria-label', 'Processing');
                indicator.innerHTML = '<span class="sr-only">Processing…</span>';
                document.body.appendChild(indicator);
            }
            return indicator;
        };
        const reset = () => {
            pending = 0;
            clearTimeout(hideTimer);
            clearTimeout(safetyTimer);
            const indicator = document.querySelector('[data-app-loading-indicator]');
            if (indicator) indicator.classList.remove('is-visible');
        };
        const scheduleSafetyReset = () => {
            clearTimeout(safetyTimer);
            safetyTimer = setTimeout(reset, maxVisibleMs);
        };
        const show = () => {
            clearTimeout(hideTimer);
            pending++;
            scheduleSafetyReset();
            requestAnimationFrame(() => getIndicator().classList.add('is-visible'));
        };
        const hide = () => {
            pending = Math.max(0, pending - 1);
            if (pending) {
                scheduleSafetyReset();
                return;
            }
            clearTimeout(safetyTimer);
            hideTimer = setTimeout(() => getIndicator().classList.remove('is-visible'), 180);
        };

        document.addEventListener('click', (event) => {
            const target = event.target.closest('button, a, [role="button"], [data-href]');
            if (!target || target.disabled || target.matches('[aria-haspopup], [data-no-loading]')) return;
            // Livewire requests are tracked by the request hook below. Counting
            // the click as well leaves the indicator visible after the request
            // completes because only one of the two counters is decremented.
            if (target.closest('[wire\\:click], [wire\\:click\\.prevent], [wire\\:submit], [wire\\:submit\\.prevent], [wire\\:navigate]')) return;
            if (target.matches('a[href]:not([href^="#"])') || target.matches('[data-href]')) show();
        }, true);
        document.addEventListener('submit', (event) => {
            if (event.defaultPrevented || event.target.closest('[wire\\:submit], [wire\\:submit\\.prevent]')) return;
            show();
        }, true);
        document.addEventListener('livewire:init', () => {
            Livewire.hook('request', ({ succeed, fail }) => {
                show();
                succeed(hide);
                fail(hide);
            });
        });
        // Livewire navigation replaces the page without unloading the document.
        document.addEventListener('livewire:navigate', show);
        document.addEventListener('livewire:navigated', reset);
        document.addEventListener('livewire:navigate-error', reset);
        window.addEventListener('pageshow', reset);
        window.addEventListener('beforeunload', reset);
        window.addEventListener('load', reset);
        window.addEventListener('error', reset);
        window.addEventListener('unhandledrejection', reset);
    })();
</script>
