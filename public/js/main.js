/**
 * main.js - CENADI Gestion des Stages
 * Fix: suppression des call stacks, animations propres
 */

// Inject CSS animations une seule fois
(function() {
    if (document.getElementById('js-animations')) return;
    var style = document.createElement('style');
    style.id = 'js-animations';
    style.textContent = [
        '@keyframes slideIn{from{transform:translateX(110%);opacity:0}to{transform:translateX(0);opacity:1}}',
        '@keyframes fadeOut{from{opacity:1;transform:translateX(0)}to{opacity:0;transform:translateX(20px)}}'
    ].join('');
    document.head.appendChild(style);
})();

document.addEventListener('DOMContentLoaded', function() {

    // 1. Menu mobile — créer bouton seulement si sidebar présente
    var sidebar = document.querySelector('.sidebar');
    if (sidebar && window.innerWidth <= 1024) {
        var toggleBtn = document.createElement('button');
        toggleBtn.className = 'mobile-toggle';
        toggleBtn.setAttribute('aria-label', 'Menu');
        toggleBtn.style.cssText = [
            'position:fixed;bottom:24px;right:24px;width:52px;height:52px',
            'border-radius:50%;background:var(--primary);color:white',
            'border:none;box-shadow:0 4px 20px rgba(34,197,94,0.4)',
            'z-index:200;cursor:pointer;font-size:1.4rem;display:flex',
            'align-items:center;justify-content:center;transition:all 200ms'
        ].join(';');
        toggleBtn.innerHTML = '&#9776;';
        document.body.appendChild(toggleBtn);

        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('open');
            toggleBtn.innerHTML = sidebar.classList.contains('open') ? '&#10005;' : '&#9776;';
        });

        // Fermer sidebar en cliquant en dehors
        document.addEventListener('click', function(e) {
            if (sidebar.classList.contains('open') &&
                !sidebar.contains(e.target) &&
                e.target !== toggleBtn) {
                sidebar.classList.remove('open');
                toggleBtn.innerHTML = '&#9776;';
            }
        });
    }

    // 2. Confirmation de suppression
    document.querySelectorAll('[data-confirm]').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            var msg = btn.getAttribute('data-confirm') || 'Confirmer cette action ?';
            if (!window.confirm(msg)) e.preventDefault();
        });
    });

    // 3. Validation formulaire — sans appel récursif
    document.querySelectorAll('form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            var valid = true;
            form.querySelectorAll('[required]').forEach(function(field) {
                if (!field.value.trim()) {
                    valid = false;
                    field.style.borderColor = 'var(--danger)';
                    field.style.boxShadow   = '0 0 0 3px var(--danger-light)';
                    field.addEventListener('input', function() {
                        field.style.borderColor = '';
                        field.style.boxShadow   = '';
                    }, { once: true });
                }
            });
            if (!valid) {
                e.preventDefault();
                showNotification('Veuillez remplir tous les champs obligatoires.', 'error');
            }
        });
    });

    // 4. Progress bars — animer après chargement
    setTimeout(function() {
        document.querySelectorAll('.progress-fill[data-width]').forEach(function(el) {
            el.style.width = el.getAttribute('data-width') + '%';
        });
    }, 150);

});

/**
 * Toast notification — sans call stack
 * @param {string} message
 * @param {'info'|'success'|'error'|'warning'} type
 */
function showNotification(message, type) {
    type = type || 'info';
    var colors = {
        success: 'var(--success)',
        error:   'var(--danger)',
        warning: 'var(--warning)',
        info:    'var(--info)'
    };
    var icons = { success: '✓', error: '✕', warning: '!', info: 'i' };
    var color = colors[type] || colors.info;

    var toast = document.createElement('div');
    toast.style.cssText = [
        'position:fixed;top:20px;right:20px;padding:.875rem 1.25rem',
        'background:var(--bg-surface);border-radius:var(--radius-md)',
        'box-shadow:var(--shadow-xl);border-left:4px solid ' + color,
        'z-index:10000;display:flex;align-items:center;gap:10px',
        'animation:slideIn 0.3s ease-out;max-width:380px;min-width:260px'
    ].join(';');

    var iconEl = document.createElement('span');
    iconEl.style.cssText = 'width:22px;height:22px;border-radius:50%;background:' + color +
        ';color:#fff;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0';
    iconEl.textContent = icons[type] || 'i';

    var textEl = document.createElement('span');
    textEl.style.cssText = 'font-weight:500;font-size:.875rem;color:var(--text-main);flex:1';
    textEl.textContent = message;

    var closeEl = document.createElement('button');
    closeEl.style.cssText = 'background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:1rem;padding:0;line-height:1;flex-shrink:0';
    closeEl.innerHTML = '&#10005;';
    closeEl.addEventListener('click', function() { removeToast(toast); });

    toast.appendChild(iconEl);
    toast.appendChild(textEl);
    toast.appendChild(closeEl);
    document.body.appendChild(toast);

    setTimeout(function() { removeToast(toast); }, 4500);
}

function removeToast(toast) {
    if (!toast || !toast.parentNode) return;
    toast.style.animation = 'fadeOut 0.3s ease forwards';
    setTimeout(function() {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
    }, 300);
}
