(function () {
    var body = document.body;
    var KEY = 'providenceSidebarCollapsed';

    function isDesktop() {
        return window.innerWidth > 768;
    }

    function getSidebar() {
        return document.querySelector('.sidebar');
    }

    function persist(state) {
        try { localStorage.setItem(KEY, state ? '1' : '0'); } catch (e) {}
    }

    function expandRail() {
        var s = getSidebar();
        if (s) s.classList.add('rail-open');
    }

    function collapseRail() {
        var s = getSidebar();
        if (s) s.classList.remove('rail-open');
    }

    window.toggleSidebar = function (e) {
        if (e) { try { e.preventDefault(); e.stopPropagation(); } catch (ex) {} }
        if (!isDesktop()) {
            body.classList.toggle('sidebar-open');
            collapseRail();
            return false;
        }
        body.classList.toggle('sidebar-collapsed');
        collapseRail();
        try { persist(body.classList.contains('sidebar-collapsed')); } catch (ex) {}
        return false;
    };

    // Keep sidebar steady on load
    try {
        // ensure no auto-collapse on nav clicks
    } catch (e) {}

    // Submenu toggle - steady, no sidebar movement
    document.addEventListener('click', function (e) {
        var sub = e.target && e.target.closest ? e.target.closest('.sidebar .submenu li[onclick]') : null;
        if (sub) {
            return;
        }
        var li = e.target && e.target.closest ? e.target.closest('.sidebar nav ul li.has-submenu') : null;
        if (!li) return;
        if (e.target && e.target.closest && e.target.closest('.sidebar .submenu')) {
            return;
        }
        var wasOpen = li.classList.contains('open');
        var all = document.querySelectorAll('.sidebar nav ul li.has-submenu.open');
        for (var i = 0; i < all.length; i++) {
            if (all[i] !== li) all[i].classList.remove('open');
        }
        if (wasOpen) {
            li.classList.remove('open');
        } else {
            li.classList.add('open');
        }
        e.preventDefault();
        e.stopPropagation();
    }, true);

    // Navigable items - let them navigate
    document.addEventListener('click', function (e) {
        var li = e.target && e.target.closest ? e.target.closest('.sidebar nav ul li[onclick]:not(.has-submenu)') : null;
        if (!li) return;
    }, true);

    window.addEventListener('resize', function () {
        // Keep sidebar steady on resize
        if (!isDesktop()) {
            collapseRail();
        }
    });
})();

(function () {
    function resetMenu(menu) {
        menu.classList.remove('open');
        var btn = menu.querySelector('.actions-toggle');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        var dd = menu.querySelector('.actions-dropdown');
        if (dd) {
            dd.style.position = '';
            dd.style.top = '';
            dd.style.left = '';
            dd.style.right = '';
            dd.style.visibility = '';
        }
    }

    function closeAll(except) {
        var menus = document.querySelectorAll('.actions-menu.open');
        for (var i = 0; i < menus.length; i++) {
            if (except && menus[i] === except) continue;
            resetMenu(menus[i]);
        }
    }

    function positionMenu(dd, btn) {
        var r = btn.getBoundingClientRect();
        dd.style.position = 'fixed';
        dd.style.right = 'auto';
        dd.style.visibility = 'hidden';
        dd.style.display = 'block';
        var dw = dd.offsetWidth;
        var dh = dd.offsetHeight;
        var left = r.right - dw;
        if (left < 8) left = 8;
        if (left + dw > window.innerWidth - 8) left = window.innerWidth - dw - 8;
        var top = r.bottom + 6;
        if (top + dh > window.innerHeight - 8) {
            top = r.top - dh - 6;
            if (top < 8) top = 8;
        }
        dd.style.left = left + 'px';
        dd.style.top = top + 'px';
        dd.style.display = '';
        dd.style.visibility = '';
    }

    window.toggleActionsMenu = function (btn, ev) {
        if (ev) { ev.stopPropagation(); }
        var menu = btn.closest ? btn.closest('.actions-menu') : null;
        if (!menu) return;
        var wasOpen = menu.classList.contains('open');
        closeAll(menu);
        if (wasOpen) {
            resetMenu(menu);
            return;
        }
        menu.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
        var dd = menu.querySelector('.actions-dropdown');
        if (dd) positionMenu(dd, btn);
    };

    document.addEventListener('click', function (ev) {
        var t = ev.target;
        if (t && t.closest && t.closest('.actions-menu')) return;
        closeAll(null);
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') closeAll(null);
    });

    window.addEventListener('resize', function () { closeAll(null); });
})();
