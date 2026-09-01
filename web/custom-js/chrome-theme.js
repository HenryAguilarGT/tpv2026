(function () {
    'use strict';

    var storageKey = 'tpv20-chrome-theme';

    function selectedTheme() {
        try {
            return localStorage.getItem(storageKey) === 'light' ? 'light' : 'dark';
        } catch (error) {
            return 'dark';
        }
    }

    function render(theme) {
        var root = document.documentElement;
        var button = document.getElementById('chrome-theme-toggle');
        var isLight = theme === 'light';

        root.classList.toggle('chrome-theme-light', isLight);
        root.classList.toggle('chrome-theme-dark', !isLight);

        if (button) {
            button.setAttribute('aria-pressed', isLight ? 'true' : 'false');
            button.setAttribute('title', isLight ? 'Usar tema oscuro' : 'Usar tema claro');
            button.innerHTML = '<i class="' + (isLight ? 'icon-contrast' : 'icon-sun3') + '"></i>' +
                '<span class="theme-label hidden-sm hidden-md hidden-lg">' +
                (isLight ? 'Oscuro' : 'Claro') + '</span>';
        }
    }

    render(selectedTheme());

    document.addEventListener('DOMContentLoaded', function () {
        var button = document.getElementById('chrome-theme-toggle');
        render(selectedTheme());

        if (!button) {
            return;
        }

        button.addEventListener('click', function (event) {
            event.preventDefault();
            var theme = document.documentElement.classList.contains('chrome-theme-light') ? 'dark' : 'light';

            try {
                localStorage.setItem(storageKey, theme);
            } catch (error) {
                // The theme still applies for this page when storage is unavailable.
            }

            render(theme);
        });
    });
}());
