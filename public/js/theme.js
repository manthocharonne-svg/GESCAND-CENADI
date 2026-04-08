/**
 * theme.js - Gestion du mode sombre / clair CENADI
 * Fix: suppression du conflit DOMContentLoaded / call stack avec navbar.php
 */
(function () {
    var STORAGE_KEY = 'theme';
    var root = document.documentElement;

    function applyTheme(theme) {
        root.setAttribute('data-theme', theme);
        localStorage.setItem(STORAGE_KEY, theme);
        // Sync icônes navbar (IDs utilisés dans navbar.php)
        var iconDark  = document.getElementById('theme-icon-dark');
        var iconLight = document.getElementById('theme-icon-light');
        if (iconDark && iconLight) {
            iconDark.style.display  = (theme === 'dark')  ? '' : 'none';
            iconLight.style.display = (theme === 'light') ? '' : 'none';
        }
    }

    function getPreferred() {
        var stored = localStorage.getItem(STORAGE_KEY);
        if (stored === 'light' || stored === 'dark') return stored;
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
    }

    // Exposer la fonction globale (utilisée par le bouton dans navbar.php)
    window.toggleTheme = function () {
        var current = root.getAttribute('data-theme') || 'dark';
        applyTheme(current === 'dark' ? 'light' : 'dark');
    };

    // Application immédiate SANS double DOMContentLoaded
    applyTheme(getPreferred());
})();
