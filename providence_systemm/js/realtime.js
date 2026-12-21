// Real-time dashboard updater: polls a JSON feed and refreshes stat cards
// and the pending-approvals table without reloading the page.
(function () {
    var cfg = window.providenceFeed;
    if (!cfg || !cfg.url) return;

    var features = cfg.features || { stats: true, pending: true };
    var interval = cfg.interval || 5000;
    var year = cfg.year || '';
    var url = cfg.url + (cfg.url.indexOf('?') === -1 ? '?' : '&') + 'year=' + encodeURIComponent(year);
    var timer = null;
    var lastPending = null;
    var lastStats = null;

    function escText(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function escAttr(s) {
        return escText(s)
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function flash(el) {
        if (!el || !el.classList) return;
        el.classList.remove('stat-updated');
        /* reflow to restart the animation */
        void el.offsetWidth;
        el.classList.add('stat-updated');
        setTimeout(function () { el.classList.remove('stat-updated'); }, 1400);
    }

    function applyStats(stats) {
        var json = JSON.stringify(stats);
        if (json === lastStats) return;
        lastStats = json;
        for (var key in stats) {
            if (!Object.prototype.hasOwnProperty.call(stats, key)) continue;
            var els = document.querySelectorAll('[data-stat="' + key + '"]');
            for (var i = 0; i < els.length; i++) {
                var next = String(stats[key]);
                if (els[i].textContent.trim() !== next) {
                    els[i].textContent = next;
                    flash(els[i]);
                }
            }
        }
    }

    function applyTrends(trends) {
        if (!trends) return;
        for (var key in trends) {
            if (!Object.prototype.hasOwnProperty.call(trends, key)) continue;
            var el = document.querySelector('[data-trend="' + key + '"]');
            if (!el) continue;
            var t = trends[key] || {};
            if (t.show) {
                el.textContent = t.text;
                el.classList.toggle('trend-up', !!t.up);
                el.classList.toggle('trend-down', !t.up);
                el.style.display = '';
            } else {
                el.style.display = 'none';
            }
        }
    }

    function pendingRowHtml(p) {
        var actionLabel = p.action ? p.action.charAt(0).toUpperCase() + p.action.slice(1) : '';
        var formAction = (cfg.formAction || 'dashboard.php') + '?year=' + encodeURIComponent(year);
        var h = '';
        h += '<tr class="clickable-row" tabindex="0" role="button" aria-label="View change details" data-pending="' + escAttr(p.payload) + '">';
        h += '<td>' + escText(p.id) + '</td>';
        h += '<td>' + escText(p.parish) + '</td>';
        h += '<td><span class="status-badge">' + escText(actionLabel) + '</span></td>';
        h += '<td>' + escText(p.summary) + '</td>';
        h += '<td>' + escText(p.created) + '</td>';
        h += '<td class="actions" onclick="event.stopPropagation()">';
        h += '<div class="actions-menu">';
        h += '<button type="button" class="actions-toggle" aria-haspopup="true" aria-expanded="false" aria-label="Actions" onclick="toggleActionsMenu(this, event)"><i class="fa fa-ellipsis-vertical"></i></button>';
        h += '<div class="actions-dropdown">';
        h += '<form method="POST" action="' + escAttr(formAction) + '" onsubmit="return confirm(\'Apply this change to the scholars list?\');">';
        h += '<input type="hidden" name="year" value="' + escAttr(year) + '">';
        h += '<input type="hidden" name="approve_change" value="' + escAttr(p.id) + '">';
        h += '<button type="submit" class="actions-item"><i class="fa fa-check"></i> Approve</button>';
        h += '</form>';
        h += '<form method="POST" action="' + escAttr(formAction) + '" onsubmit="return confirm(\'Reject this change?\');">';
        h += '<input type="hidden" name="year" value="' + escAttr(year) + '">';
        h += '<input type="hidden" name="reject_change" value="' + escAttr(p.id) + '">';
        h += '<button type="submit" class="actions-item actions-item-danger"><i class="fa fa-xmark"></i> Reject</button>';
        h += '</form>';
        h += '</div></div></td>';
        h += '</tr>';
        return h;
    }

    function renderPending(list, count) {
        var section = document.getElementById('pendingApprovalsSection');
        var body = document.getElementById('pendingApprovalsBody');
        var countEl = document.getElementById('pendingCount');
        if (!section || !body) return;

        if (countEl) {
            countEl.textContent = count + ' change' + (count === 1 ? '' : 's') + ' awaiting review';
        }

        if (count === 0) {
            if (lastPending !== '[]') { body.innerHTML = ''; lastPending = '[]'; }
            section.hidden = true;
            return;
        }

        var json = JSON.stringify(list);
        if (json !== lastPending) {
            lastPending = json;
            var html = '';
            for (var i = 0; i < list.length; i++) html += pendingRowHtml(list[i]);
            body.innerHTML = html;
        }
        section.hidden = false;
    }

    function poll() {
        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
            credentials: 'same-origin'
        })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data || !data.ok) return;
                if (features.stats) {
                    if (data.stats) applyStats(data.stats);
                    if (data.trends) applyTrends(data.trends);
                }
                if (features.pending && data.pending) {
                    renderPending(data.pending, data.pending_count || 0);
                }
            })
            .catch(function () { /* ignore transient network errors */ });
    }

    function start() {
        poll();
        timer = setInterval(poll, interval);
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            clearInterval(timer);
        } else {
            poll();
            clearInterval(timer);
            timer = setInterval(poll, interval);
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
