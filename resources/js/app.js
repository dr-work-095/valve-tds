import { createIcons, CircleHelp, Eye, FileText, Minus, Pencil, Plus, Trash2 } from 'lucide';
import TomSelect from 'tom-select';

createIcons({ icons: { CircleHelp, Eye, FileText, Minus, Pencil, Plus, Trash2 }, inTemplates: true });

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
        const placeholder = select.dataset.placeholder || (allowClear ? 'Select an option' : null);

        if ((placeholder || allowClear) && !select.multiple) {
            const hasEmptyOption = Array.from(select.options).some((option) => option.value === '');

            if (!hasEmptyOption) {
                select.insertBefore(new Option('', ''), select.firstChild);
            }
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

const sidebar = document.getElementById('sidebar');
const mobileBackdrop = document.getElementById('mobileBackdrop');
const collapseButton = document.getElementById('collapseBtn');
const mobileMenuButton = document.getElementById('mobileMenuBtn');

collapseButton?.addEventListener('click', () => {
    const collapsed = sidebar.classList.toggle('collapsed');
    collapseButton.setAttribute('aria-expanded', String(!collapsed));
});

mobileMenuButton?.addEventListener('click', () => {
    sidebar.classList.add('mobile-open');
    mobileBackdrop.classList.remove('hidden');
    mobileMenuButton.setAttribute('aria-expanded', 'true');
});

mobileBackdrop?.addEventListener('click', () => {
    sidebar.classList.remove('mobile-open');
    mobileBackdrop.classList.add('hidden');
    mobileMenuButton.setAttribute('aria-expanded', 'false');
});

window.addEventListener('resize', () => {
    if (window.innerWidth >= 768) {
        sidebar?.classList.remove('mobile-open');
        mobileBackdrop?.classList.add('hidden');
        mobileMenuButton?.setAttribute('aria-expanded', 'false');
    }
});
