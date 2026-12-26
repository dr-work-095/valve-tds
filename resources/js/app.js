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

/* Collapsible sidebar groups (e.g. Reports) */
document.querySelectorAll('[data-nav-group-toggle]').forEach((toggle) => {
    const groupId = toggle.dataset.navGroupToggle;
    const panel = document.getElementById(groupId);
    const storageKey = `valvetds-nav-group-${groupId}`;
    const hasActiveChild = toggle.dataset.hasActive === 'true';

    if (!panel) return;

    const setGroupOpen = (open, persist = false) => {
        toggle.setAttribute('aria-expanded', String(open));
        panel.classList.toggle('is-collapsed', !open);
        if (persist) {
            try {
                localStorage.setItem(storageKey, open ? '1' : '0');
            } catch (e) { /* storage unavailable */ }
        }
    };

    if (hasActiveChild) {
        setGroupOpen(true);
    } else {
        try {
            const saved = localStorage.getItem(storageKey);
            if (saved === '0') setGroupOpen(false);
            if (saved === '1') setGroupOpen(true);
        } catch (e) { /* storage unavailable */ }
    }

    toggle.addEventListener('click', () => {
        const isOpen = toggle.getAttribute('aria-expanded') === 'true';
        setGroupOpen(!isOpen, true);
    });
});

/* Collapsible item submenus (e.g. Materials -> All materials / Add material) */
document.querySelectorAll('[data-nav-sub-toggle]').forEach((toggle) => {
    const subId = toggle.dataset.navSubToggle;
    const panel = document.getElementById(subId);
    const defaultUrl = toggle.dataset.defaultUrl;
    const storageKey = `valvetds-nav-sub-${subId}`;
    const hasActiveChild = toggle.dataset.hasActive === 'true';

    if (!panel) return;

    const setSubOpen = (open, persist = false) => {
        toggle.setAttribute('aria-expanded', String(open));
        panel.classList.toggle('is-collapsed', !open);
        if (persist) {
            try {
                localStorage.setItem(storageKey, open ? '1' : '0');
            } catch (e) { /* storage unavailable */ }
        }
    };

    if (hasActiveChild) {
        setSubOpen(true);
    } else {
        try {
            if (localStorage.getItem(storageKey) === '1') {
                setSubOpen(true);
            }
        } catch (e) { /* storage unavailable */ }
    }

    toggle.addEventListener('click', () => {
        const isOpen = toggle.getAttribute('aria-expanded') === 'true';
        setSubOpen(!isOpen, true);
    });
});

/* Keyboard shortcut: press "/" on list pages to focus the search input */
document.addEventListener('keydown', (event) => {
    if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
        return;
    }
    const target = event.target;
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
