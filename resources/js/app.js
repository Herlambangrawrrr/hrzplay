import { initSmoothScroll } from './animations/smooth-scroll.js';
import { initCardMotion } from './animations/card-motion.js';
import { initSearchMotion } from './animations/search-motion.js';
import './animations/footer-matrix.js';
/* =========================================================
   1. DESKTOP OFF-CANVAS SIDEBAR
   Desktop: drawer + backdrop, opened from topbar toggle.
   Mobile : keep the existing five-item bottom navigation.
========================================================= */

const initStorefrontSidebar = () => {
    const sidebar = document.getElementById('storefrontSidebar');
    const overlay = document.getElementById('storefrontSidebarOverlay');
    const toggle = document.getElementById('storefrontDesktopSidebarToggle');
    const closeButton = document.getElementById('storefrontSidebarClose');

    if (!sidebar || !overlay || !toggle) return;

    const desktopQuery = window.matchMedia('(min-width: 961px)');
    let isOpen = false;

    toggle.type = 'button';

    const getFocusableElements = () => Array.from(
        sidebar.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), ' +
            'select:not([disabled]), textarea:not([disabled]), ' +
            '[tabindex]:not([tabindex="-1"])'
        )
    ).filter((element) => element.getClientRects().length > 0);

    const setDesktopDrawer = (open, options = {}) => {
        if (!desktopQuery.matches) {
            isOpen = false;
            sidebar.classList.remove('is-open');
            overlay.classList.remove('is-visible');
            document.body.classList.remove('storefront-sidebar-open');
            sidebar.inert = false;
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Buka menu navigasi');
            return;
        }

        isOpen = Boolean(open);

        sidebar.classList.toggle('is-open', isOpen);
        overlay.classList.toggle('is-visible', isOpen);
        document.body.classList.toggle('storefront-sidebar-open', isOpen);

        sidebar.inert = !isOpen;
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute(
            'aria-label',
            isOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'
        );

        if (isOpen) {
            sidebar.setAttribute('role', 'dialog');
            sidebar.setAttribute('aria-modal', 'true');

            if (options.moveFocus) {
                const focusable = getFocusableElements();
                const target = closeButton?.getClientRects().length
                    ? closeButton
                    : focusable[0];

                target?.focus({ preventScroll: true });
            }
        } else {
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');

            if (options.restoreFocus) {
                toggle.focus({ preventScroll: true });
            }
        }
    };

    toggle.addEventListener('click', () => {
        setDesktopDrawer(!isOpen, {
            moveFocus: !isOpen,
            restoreFocus: isOpen
        });
    });

    closeButton?.addEventListener('click', () => {
        setDesktopDrawer(false, { restoreFocus: true });
    });

    overlay.addEventListener('click', () => {
        setDesktopDrawer(false, { restoreFocus: true });
    });

    sidebar.querySelectorAll('a[href]').forEach((link) => {
        link.addEventListener('click', () => {
            if (desktopQuery.matches && isOpen) {
                setDesktopDrawer(false);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (!desktopQuery.matches || !isOpen) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            setDesktopDrawer(false, { restoreFocus: true });
            return;
        }

        if (event.key === 'Tab') {
            const focusable = getFocusableElements();

            if (!focusable.length) {
                event.preventDefault();
                sidebar.focus({ preventScroll: true });
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (
                event.shiftKey &&
                (document.activeElement === first || !sidebar.contains(document.activeElement))
            ) {
                event.preventDefault();
                last.focus();
            } else if (
                !event.shiftKey &&
                (document.activeElement === last || !sidebar.contains(document.activeElement))
            ) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    const syncViewport = () => {
        if (desktopQuery.matches) {
            // Preserve the current desktop experience: sidebar starts open.
            // The existing sidebar CSS renders the five links as mobile bottom nav.
            setDesktopDrawer(false);
        }
    };

    if (typeof desktopQuery.addEventListener === 'function') {
        desktopQuery.addEventListener('change', syncViewport);
    } else {
        desktopQuery.addListener(syncViewport);
    }

    syncViewport();
};


/* =========================================================
   2. HOMEPAGE GAME SEARCH
========================================================= */

const initHomepageGameSearch = () => {
    const gameSearch = document.getElementById('gameSearch');
    const gameCards = document.querySelectorAll('.game-card');
    const emptySearch = document.getElementById('emptySearch');

    if (!gameSearch || !gameCards.length) return;

    const filterGames = () => {
        const keyword = gameSearch.value.trim().toLowerCase();

        let visibleCount = 0;

        gameCards.forEach((card) => {
            const gameName = (card.dataset.game || '').toLowerCase();

            const isVisible = gameName.includes(keyword);

            card.hidden = !isVisible;

            if (isVisible) {
                visibleCount++;
            }
        });

        if (emptySearch) {
            emptySearch.hidden = visibleCount > 0;
        }
    };

    gameSearch.addEventListener('input', filterGames);

    filterGames();
};


/* =========================================================
   3. CATALOG SEARCH AND CATEGORY FILTERS
========================================================= */

const initCatalogFilters = () => {
    const search = document.getElementById('catalogSearch');
    const cards = document.querySelectorAll('#catalogGrid .catalog-card');
    const filters = document.querySelectorAll('#catalogFilters .filter-chip');
    const empty = document.getElementById('catalogEmpty');

    if (!search || !cards.length) return;

    const activeFilter = Array.from(filters).find((button) => {
        return button.classList.contains('active');
    });

    let selectedCategory = activeFilter?.dataset.category || 'all';

    const updateCatalog = () => {
        const keyword = search.value.trim().toLocaleLowerCase('id-ID');
        let visibleCount = 0;

        cards.forEach((card) => {
            const name = (card.dataset.name || '').toLocaleLowerCase('id-ID');
            const category = card.dataset.category || '';
            const matchesName = name.includes(keyword);
            const matchesCategory = selectedCategory === 'all' || category === selectedCategory;
            const isVisible = matchesName && matchesCategory;

            card.hidden = !isVisible;
            if (isVisible) visibleCount += 1;
        });

        if (empty) empty.hidden = visibleCount > 0;
    };

    search.addEventListener('input', updateCatalog);

    filters.forEach((button) => {
        button.type = 'button';
        button.addEventListener('click', () => {
            selectedCategory = button.dataset.category || 'all';

            filters.forEach((item) => {
                const isActive = item === button;
                item.classList.toggle('active', isActive);
                item.setAttribute('aria-pressed', String(isActive));
            });

            updateCatalog();
        });

        button.setAttribute(
            'aria-pressed',
            String(button === activeFilter)
        );
    });

    updateCatalog();
};


/* =========================================================
   4. GAME DETAIL PACKAGE SELECTION
========================================================= */

const initGamePackageSelection = () => {
    const packageOptions = document.querySelectorAll('.package-option');

    if (!packageOptions.length) return;

    const productInput = document.querySelector('#product_id');

    const summaryPackage = document.querySelector('#summaryPackage');
    const summaryPrice = document.querySelector('#summaryPrice');

    const checkoutButton = document.querySelector('#demoCheckout');

    const userInput = document.querySelector('#user_id');
    const zoneInput = document.querySelector('#zone_id');
    const serverInput = document.querySelector('#server');

    const summaryUser = document.querySelector('#summaryUser');
    const summaryZone = document.querySelector('#summaryZone');
    const summaryServer = document.querySelector('#summaryServer');

    let selectedProduct = null;

    /* Format harga ke Rupiah */
    const formatRupiah = (price) => {
        return 'Rp ' + price.toLocaleString('id-ID');
    };

    /* Validasi form checkout */
    const updateCheckout = () => {
        const userValid = Boolean(userInput?.value.trim());

        const zoneValid = !zoneInput || Boolean(zoneInput.value.trim());

        const serverValid = !serverInput || Boolean(serverInput.value.trim());

        const canCheckout = Boolean(
            selectedProduct &&
            userValid &&
            zoneValid &&
            serverValid
        );

        if (checkoutButton) {
            checkoutButton.disabled = !canCheckout;
        }
    };

    /* Update ringkasan data pembeli */
    const updateCustomerSummary = () => {
        if (summaryUser) {
            summaryUser.textContent = userInput?.value.trim() || '-';
        }

        if (summaryZone) {
            summaryZone.textContent = zoneInput?.value.trim() || '-';
        }

        if (summaryServer) {
            summaryServer.textContent = serverInput?.value.trim() || '-';
        }

        updateCheckout();
    };

    /* Memilih paket produk */
    const selectPackage = (button) => {
        const productId = button.dataset.id;
        const productName = button.dataset.name || button.textContent.trim();

        const rawPrice = button.dataset.price;

        const productPrice =
            rawPrice !== undefined && rawPrice.trim() !== ''
                ? Number(rawPrice)
                : NaN;

        if (
            !productId ||
            !productName ||
            !Number.isFinite(productPrice) ||
            productPrice < 0
        ) {
            console.warn(
                'Data paket HRZPLAY tidak valid:',
                button
            );

            return;
        }

        packageOptions.forEach((item) => {
            item.classList.remove('selected');
            item.setAttribute('aria-pressed', 'false');
        });

        button.classList.add('selected');
        button.setAttribute('aria-pressed', 'true');

        selectedProduct = {
            id: productId,
            name: productName,
            price: productPrice
        };

        if (productInput) {
            productInput.value = selectedProduct.id;
        }

        if (summaryPackage) {
            summaryPackage.textContent = selectedProduct.name;
        }

        if (summaryPrice) {
            summaryPrice.textContent = formatRupiah(selectedProduct.price);
        }

        updateCheckout();
    };

    /* Event listener pilihan paket */
    packageOptions.forEach((button) => {
        button.type = 'button';

        button.setAttribute(
            'aria-pressed',
            String(button.classList.contains('selected'))
        );

        button.addEventListener('click', () => {
            selectPackage(button);
        });
    });

    /* Event listener input pembeli */
    userInput?.addEventListener('input', updateCustomerSummary);

    zoneInput?.addEventListener('input', updateCustomerSummary);

    serverInput?.addEventListener('input', updateCustomerSummary);

    /* Inisialisasi ringkasan awal */
    updateCustomerSummary();

    /* Pertahankan paket yang sudah dipilih dari HTML */
    const initialSelectedPackage = Array.from(packageOptions).find((button) => {
        return (
            button.classList.contains('selected') ||
            button.getAttribute('aria-pressed') === 'true'
        );
    });

    if (initialSelectedPackage) {
        selectPackage(initialSelectedPackage);
    } else {
        if (productInput) {
            productInput.value = '';
        }

        if (summaryPackage) {
            summaryPackage.textContent = '-';
        }

        if (summaryPrice) {
            summaryPrice.textContent = '-';
        }

        updateCheckout();
    }
};


/* =========================================================
   5. HOMEPAGE GSAP ANIMATIONS
========================================================= */

const loadHomepageAnimations = () => {
    const homepage = document.querySelector('#homepage');

    if (!homepage) return;

    import('./animations/storefront.js')
        .catch((error) => {
            console.error(
                'Gagal memuat animasi HRZPLAY:',
                error
            );
        });
};

/* =========================================================
   6. INITIALIZE STOREFRONT
========================================================= */

let storefrontInitialized = false;

const initStorefront = () => {
    if (storefrontInitialized) return;

    storefrontInitialized = true;

    /* Core storefront functionality */

    initStorefrontSidebar();
    initHomepageGameSearch();
    initCatalogFilters();
    initGamePackageSelection();

    /* =========================================================
   PAGE-AWARE ANIMATION ENGINES
========================================================= */

const isNewsPage = Boolean(
    document.querySelector('#hrzNewsroom, #hrzNewsDetail')
);

document.documentElement.classList.toggle(
    'hrz-native-scroll',
    isNewsPage
);

if (!isNewsPage) {
    try {
        initSmoothScroll();
    } catch (error) {
        console.error(
            '[HRZPLAY] Lenis initialization failed:',
            error
        );
    }

    try {
        initCardMotion();
    } catch (error) {
        console.error(
            '[HRZPLAY] Motion initialization failed:',
            error
        );
    }
}

try {
    initSearchMotion();
} catch (error) {
    console.error(
        '[HRZPLAY] Search motion initialization failed:',
        error
    );
}

    /* Homepage GSAP animations */

    loadHomepageAnimations();

    console.info('[HRZPLAY] Storefront initialized.');
};

if (document.readyState === 'loading') {
    document.addEventListener(
        'DOMContentLoaded',
        initStorefront,
        { once: true }
    );
} else {
    initStorefront();
}


/* =========================================================
   HRZPLAY — ARTICLE SHARE / COPY LINK
========================================================= */

document.addEventListener('click', async (event) => {
    const button = event.target.closest?.('[data-copy-article-url]');

    if (!button) return;

    const articleUrl = button.dataset.copyArticleUrl;

    if (!articleUrl) return;

    const container = button.closest('.hrz-article-engagement');
    const status = container?.querySelector('[data-copy-status]');

    let copied = false;

    try {
        // Modern Clipboard API.
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(articleUrl);
            copied = true;
        } else {
            throw new Error('Clipboard API unavailable');
        }
    } catch (error) {
        // Fallback for browsers without Clipboard API.
        const textarea = document.createElement('textarea');

        textarea.value = articleUrl;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';

        document.body.appendChild(textarea);
        textarea.select();

        try {
            copied = document.execCommand('copy');
        } catch {
            copied = false;
        }

        textarea.remove();
    }

    if (copied) {
        button.classList.add('is-copied');
        button.setAttribute('aria-label', button.dataset.copySuccess || 'Tautan berhasil disalin');

        if (status) {
            status.textContent = button.dataset.copySuccess || 'Tautan berhasil disalin!';
        }
    } else {
        if (status) {
            status.textContent = button.dataset.copyFailure || 'Gagal menyalin. Silakan salin URL dari browser.';
        }
    }

    window.setTimeout(() => {
        button.classList.remove('is-copied');
        button.setAttribute('aria-label', button.dataset.copyLabel || 'Salin tautan artikel');

        if (status) {
            status.textContent = '';
        }
    }, 2500);
});
