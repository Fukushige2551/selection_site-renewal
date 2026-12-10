import '../scss/archive-recipe.scss';

document.addEventListener('DOMContentLoaded', () => {
    const mobileViewport = window.matchMedia('(max-width: 767px)');
    const freeSearch = document.querySelector('[data-mobile-placeholder]');
    if (freeSearch) {
        const desktopPlaceholder = freeSearch.placeholder;
        const syncPlaceholder = () => {
            freeSearch.placeholder = mobileViewport.matches ? freeSearch.dataset.mobilePlaceholder : desktopPlaceholder;
        };
        syncPlaceholder();
        mobileViewport.addEventListener('change', syncPlaceholder);
    }

    const results = document.querySelector('.p-recipe-archive[data-recipe-page-size]');
    const syncResultPageSize = () => {
        if (!results) return;
        const size = mobileViewport.matches ? 10 : 12;
        const previousSize = Number(results.dataset.recipePageSize);
        if (size === previousSize) return;
        const url = new URL(window.location.href);
        const previousPage = Math.max(1, Number(url.searchParams.get('recipe_page')) || 1);
        // Keep the previous page's first recipe within the new page after resizing.
        const page = Math.floor((previousPage - 1) * previousSize / size) + 1;
        url.searchParams.set('recipe_view', mobileViewport.matches ? 'sp' : 'wide');
        url.searchParams.set('recipe_page', String(page));
        window.location.replace(url.href);
    };
    syncResultPageSize();
    mobileViewport.addEventListener('change', syncResultPageSize);
    document.querySelectorAll('form.p-recipe-archive__search, form.p-recipe-archive__free-search').forEach(form => {
        form.addEventListener('submit', event => {
            const input = form.querySelector('.p-recipe-archive__name-input');
            if (input && !input.value.trim()) {
                event.preventDefault();
                input.focus();
                return;
            }
            let field = form.querySelector('[name="recipe_view"]');
            if (!field) {
                field = document.createElement('input');
                field.type = 'hidden';
                field.name = 'recipe_view';
                form.append(field);
            }
            field.value = mobileViewport.matches ? 'sp' : 'wide';
        });
    });

    const tabs = [...document.querySelectorAll('[data-recipe-search-tab]')];
    const activateTab = selected => {
        tabs.forEach(tab => {
            const active = tab === selected;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            document.getElementById(tab.getAttribute('aria-controls')).hidden = !active;
        });
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activateTab(tab));
        tab.addEventListener('keydown', event => {
            const next = {
                ArrowLeft: tabs[(index + tabs.length - 1) % tabs.length],
                ArrowRight: tabs[(index + 1) % tabs.length],
                Home: tabs[0],
                End: tabs[tabs.length - 1],
            }[event.key];
            if (!next) return;
            event.preventDefault();
            activateTab(next);
            next.focus();
        });
    });
});
