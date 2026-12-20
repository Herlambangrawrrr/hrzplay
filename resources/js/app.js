document.addEventListener('DOMContentLoaded', () => {
    // Mobile navigation
    const menuToggle = document.getElementById('menuToggle');
    const navLinks = document.getElementById('navLinks');

    if (menuToggle && navLinks) {
        menuToggle.addEventListener('click', () => {
            navLinks.classList.toggle('is-open');

            const isOpen = navLinks.classList.contains('is-open');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
        });

        navLinks.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                navLinks.classList.remove('is-open');
                menuToggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // Game search
    const gameSearch = document.getElementById('gameSearch');
    const gameCards = document.querySelectorAll('.game-card');
    const emptySearch = document.getElementById('emptySearch');

    if (gameSearch && gameCards.length) {
        const filterGames = () => {
            const keyword = gameSearch.value.trim().toLowerCase();
            let visibleCount = 0;

            gameCards.forEach((card) => {
                const gameName = card.dataset.game || '';
                const isVisible = gameName.includes(keyword);

                card.hidden = !isVisible;

                if (isVisible) {
                    visibleCount++;
                }
            });

            if (emptySearch) {
                emptySearch.hidden = visibleCount !== 0;
            }
        };

        gameSearch.addEventListener('input', filterGames);
    }
});


document.addEventListener('DOMContentLoaded', () => {
    const search = document.getElementById('catalogSearch');
    const cards = document.querySelectorAll('.catalog-card');
    const filters = document.querySelectorAll('.filter-chip');
    const empty = document.getElementById('catalogEmpty');

    if (!search || !cards.length) return;

    let selectedCategory = 'all';

    function updateCatalog() {
        const keyword = search.value.trim().toLowerCase();
        let visibleCount = 0;

        cards.forEach((card) => {
            const name = card.dataset.name || '';
            const category = card.dataset.category || '';

            const matchesName = name.includes(keyword);
            const matchesCategory =
                selectedCategory === 'all' ||
                category === selectedCategory;

            const visible = matchesName && matchesCategory;

            card.hidden = !visible;

            if (visible) visibleCount++;
        });

        if (empty) {
            empty.hidden = visibleCount > 0;
        }
    }

    search.addEventListener('input', updateCatalog);

    filters.forEach((button) => {
        button.addEventListener('click', () => {
            selectedCategory = button.dataset.category;

            filters.forEach((item) => {
                item.classList.remove('active');
            });

            button.classList.add('active');
            updateCatalog();
        });
    });
});
