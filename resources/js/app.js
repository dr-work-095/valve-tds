import {
    BarChart3,
    Box,
    Building2,
    ChevronDown,
    CircleHelp,
    CreditCard,
    Eye,
    FileSpreadsheet,
    FileText,
    GitCompareArrows,
    Globe,
    LayoutDashboard,
    Minus,
    Pencil,
    Percent,
    Plus,
    ReceiptText,
    Settings,
    ShoppingCart,
    SlidersHorizontal,
    Trash2,
    TrendingUp,
    Truck,
    Users,
    X,
    createIcons,
} from 'lucide';
import TomSelect from 'tom-select';

createIcons({
    icons: {
        BarChart3,
        Box,
        Building2,
        ChevronDown,
        CircleHelp,
        CreditCard,
        Eye,
        FileSpreadsheet,
        FileText,
        GitCompareArrows,
        Globe,
        LayoutDashboard,
        Minus,
        Pencil,
        Percent,
        Plus,
        ReceiptText,
        Settings,
        ShoppingCart,
        SlidersHorizontal,
        Trash2,
        TrendingUp,
        Truck,
        Users,
        X,
    },
    inTemplates: true,
});

export function initializeTomSelectElements(root = document) {
    const elements = root.matches?.('select.tom-select')
        ? [root]
        : Array.from(root.querySelectorAll('select.tom-select'));

    elements.forEach((select) => {
        if (select.tomselect) {
            select.dataset.tomSelectInitialized = 'true';
            return;
        }

        delete select.dataset.tomSelectInitialized;

        const searchable = select.dataset.searchable === 'true';
        const allowClear = select.dataset.allowClear === 'true';
        const emptyOption = Array.from(select.options).find((option) => option.value === '');
        const emptyOptionText = emptyOption?.textContent?.trim() || null;
        const placeholder = select.dataset.placeholder || emptyOptionText || (allowClear ? 'Select an option' : null);

        if ((placeholder || allowClear) && !select.multiple && !emptyOption) {
            select.insertBefore(new Option('', ''), select.firstChild);
        }

        const plugins = [];

        if (searchable) {
            plugins.push('dropdown_input');
        }

        if (allowClear) {
            plugins.push('clear_button');
        }

        const loadUrl = select.dataset.loadUrl;
        const loadMinLength = Number.parseInt(select.dataset.loadMinLength || '0', 10);
        const dropdownParent = select.dataset.dropdownParent;
        const options = {
            plugins,
            create: false,
            persist: false,
            allowEmptyOption: Boolean(placeholder || allowClear),
            hideSelected: false,
            maxOptions: null,
            preload: loadUrl ? 'focus' : false,
            loadThrottle: 300,
            ...(dropdownParent ? { dropdownParent } : {}),
            placeholder,
            controlInput: searchable
                ? '<input type="text" autocomplete="off" size="1" />'
                : '<input type="text" tabindex="-1" aria-hidden="true" autocomplete="off" class="ts-no-search" />',
            searchField: searchable ? ['text'] : [],
            shouldLoad(query) {
                return Boolean(loadUrl) && query.length >= loadMinLength;
            },
            onInitialize() {
                select.dataset.tomSelectInitialized = 'true';
            },
        };

        if (loadUrl) {
            options.load = (query, callback) => {
                if (query.length < loadMinLength) {
                    callback();
                    return;
                }

                const url = new URL(loadUrl, window.location.origin);
                url.searchParams.set('q', query);
                url.searchParams.set('limit', '20');

                fetch(url.toString(), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                })
                    .then((response) => {
                        if (!response.ok) throw new Error('Contact lookup failed');
                        return response.json();
                    })
                    .then((payload) => callback(payload.results || []))
                    .catch(() => callback());
            };
        }

        new TomSelect(select, options);
    });
}

window.initializeTomSelectElements = initializeTomSelectElements;

function startTomSelect() {
    initializeTomSelectElements();

    if (window.tomSelectMutationObserver) {
        return;
    }

    window.tomSelectMutationObserver = new MutationObserver((mutations) => {
        const hasAddedNodes = mutations.some((mutation) => mutation.addedNodes.length > 0);

        if (hasAddedNodes) {
            initializeTomSelectElements();
        }
    });

    window.tomSelectMutationObserver.observe(document.documentElement, {
        childList: true,
        subtree: true,
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startTomSelect, { once: true });
} else {
    startTomSelect();
}

/* Sidebar: mobile drawer, Escape key, collapsible nav groups */
const sidebar = document.getElementById('sidebar');
const mobileBackdrop = document.getElementById('mobileBackdrop');
const mobileMenuButton = document.getElementById('mobileMenuBtn');
const mobileCloseButton = document.getElementById('mobileCloseBtn');

function openMobileDrawer() {
    sidebar?.classList.add('mobile-open');
    mobileBackdrop?.classList.remove('hidden');
    mobileMenuButton?.setAttribute('aria-expanded', 'true');
    mobileCloseButton?.focus();
}

function closeMobileDrawer({ returnFocus = false } = {}) {
    if (!sidebar?.classList.contains('mobile-open')) return;
    sidebar.classList.remove('mobile-open');
    mobileBackdrop?.classList.add('hidden');
    mobileMenuButton?.setAttribute('aria-expanded', 'false');
    if (returnFocus) {
        mobileMenuButton?.focus();
    }
}

mobileMenuButton?.addEventListener('click', openMobileDrawer);
mobileCloseButton?.addEventListener('click', () => closeMobileDrawer({ returnFocus: true }));
mobileBackdrop?.addEventListener('click', () => closeMobileDrawer({ returnFocus: true }));

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && sidebar?.classList.contains('mobile-open')) {
        closeMobileDrawer({ returnFocus: true });
    }
});

window.addEventListener('resize', () => {
    if (window.innerWidth >= 768) {
        closeMobileDrawer();
    }
});

/* Collapsible item submenus (only keep the active menu open on page load) */
document.querySelectorAll('[data-nav-sub-toggle]').forEach((toggle) => {
    const subId = toggle.dataset.navSubToggle;
    const panel = document.getElementById(subId);
    const hasActiveChild = toggle.dataset.hasActive === 'true';

    if (!panel) return;

    const setSubOpen = (open) => {
        toggle.setAttribute('aria-expanded', String(open));
        panel.classList.toggle('is-collapsed', !open);
    };

    setSubOpen(hasActiveChild);

    toggle.addEventListener('click', () => {
        const isOpen = toggle.getAttribute('aria-expanded') === 'true';
        setSubOpen(!isOpen);
    });
});

/* Keyboard shortcuts: "/" focuses search, "Escape" clears focused search */
document.addEventListener('keydown', (event) => {
    const target = event.target;
    if (event.key === 'Escape' && target instanceof HTMLInputElement && target.type === 'search') {
        if (target.value !== '') {
            event.preventDefault();
            target.value = '';
            target.dispatchEvent(new Event('input', { bubbles: true }));
        } else {
            target.blur();
        }
        return;
    }

    if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
        return;
    }
    if (target instanceof HTMLElement && (
        target.isContentEditable ||
        ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)
    )) {
        return;
    }
    const searchInput = document.querySelector('input[type="search"]');
    if (searchInput instanceof HTMLInputElement && searchInput.offsetParent !== null) {
        event.preventDefault();
        searchInput.focus();
        searchInput.select();
    }
});

/* Auto-dismissing floating toast alerts for session('status') banners */
document.addEventListener('DOMContentLoaded', () => {
    const statusAlerts = document.querySelectorAll('.app-main .alert-success');
    if (statusAlerts.length === 0) {
        return;
    }

    const container = document.createElement('div');
    container.className = 'toast-container';
    container.setAttribute('aria-live', 'polite');
    document.body.appendChild(container);

    statusAlerts.forEach((alert) => {
        const text = alert.textContent?.trim();
        if (!text) return;

        const toast = document.createElement('div');
        toast.className = 'toast-item';
        toast.setAttribute('role', 'status');

        const msg = document.createElement('span');
        msg.textContent = text;
        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'toast-close';
        closeBtn.setAttribute('aria-label', 'Dismiss notification');
        closeBtn.textContent = '×';

        toast.append(msg, closeBtn);
        container.appendChild(toast);
        alert.classList.add('hidden');

        const dismiss = () => {
            if (toast.classList.contains('is-leaving')) return;
            toast.classList.add('is-leaving');
            setTimeout(() => toast.remove(), 260);
        };

        closeBtn.addEventListener('click', dismiss);
        setTimeout(dismiss, 4500);
    });
});

/* Submit button loading state for mutating forms (prevents double submits) */
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
        return;
    }
    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method === 'GET' || form.target === '_blank' || form.hasAttribute('data-no-loading')) {
        return;
    }

    const submitBtn = event.submitter instanceof HTMLElement
        ? event.submitter
        : form.querySelector('button[type="submit"]:not([disabled])');

    if (!submitBtn || submitBtn.dataset.loadingApplied === 'true') {
        return;
    }

    submitBtn.dataset.loadingApplied = 'true';
    submitBtn.setAttribute('aria-busy', 'true');
    submitBtn.disabled = true;

    const spinner = document.createElement('span');
    spinner.className = 'btn-spinner';
    spinner.setAttribute('aria-hidden', 'true');
    submitBtn.prepend(spinner);
});

/* Close public navigation dropdowns on outside click or Escape */
document.addEventListener('click', (event) => {
    document.querySelectorAll('.mkt-nav-details[open]').forEach((details) => {
        if (!details.contains(event.target)) {
            details.open = false;
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.mkt-nav-details[open]').forEach((details) => {
        details.open = false;
        details.querySelector('summary')?.focus();
    });
});
