(function () {
    'use strict';

    var loader = document.getElementById('page-loader');
    if (!loader) return;

    var message = document.getElementById('page-loader-message');
    var retry = document.getElementById('page-loader-retry');
    var slowTimer = null;
    var stallTimer = null;
    var minShowTimer = null;
    var shownAt = 0;

    function clearTimers() {
        if (slowTimer) window.clearTimeout(slowTimer);
        if (stallTimer) window.clearTimeout(stallTimer);
        if (minShowTimer) window.clearTimeout(minShowTimer);
        slowTimer = null; stallTimer = null; minShowTimer = null;
    }

    function showPageLoader(text) {
        shownAt = Date.now();
        loader.classList.add('is-visible');
        loader.classList.remove('is-slow', 'is-stalled');
        if (message) message.textContent = text || 'Preparing your page…';
        clearTimers();
        slowTimer = window.setTimeout(function () { loader.classList.add('is-slow'); }, 8000);
        stallTimer = window.setTimeout(function () { loader.classList.add('is-stalled', 'is-slow'); }, 20000);
    }

    function hidePageLoader() {
        clearTimers();
        var elapsed = Date.now() - shownAt;
        var delay = shownAt && elapsed < 180 ? 180 - elapsed : 0;
        minShowTimer = window.setTimeout(function () {
            loader.classList.remove('is-visible', 'is-slow', 'is-stalled');
            if (message) message.textContent = 'Preparing your page…';
        }, delay);
    }

    retry?.addEventListener('click', function () { window.location.reload(); });
    window.showPageLoader = showPageLoader;
    window.hidePageLoader = hidePageLoader;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', hidePageLoader);
    } else {
        hidePageLoader();
    }
    window.addEventListener('load', hidePageLoader);
    window.addEventListener('pageshow', hidePageLoader);
    window.addEventListener('pagehide', hidePageLoader);

    function shouldSkipLink(anchor, event) {
        if (!anchor) return true;
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return true;
        if (anchor.target === '_blank' || anchor.download || anchor.hasAttribute('data-no-page-loader')) return true;
        var rawHref = anchor.getAttribute('href') || '';
        if (!rawHref || rawHref.charAt(0) === '#') return true;
        if (/^(javascript|mailto|tel|data|blob):/i.test(rawHref)) return true;
        try {
            var url = new URL(anchor.href, window.location.href);
            if (url.origin !== window.location.origin) return true;
            if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return true;
            if (url.href === window.location.href) return true;
        } catch (e) { return true; }
        return false;
    }

    document.addEventListener('click', function (event) {
        var anchor = event.target.closest('a[href]');
        if (shouldSkipLink(anchor, event)) return;
        showPageLoader();
    }, true);

    document.addEventListener('submit', function (event) {
        if (event.defaultPrevented || event.target.hasAttribute('data-no-page-loader')) return;
        if (event.target.target === '_blank') return;
        // Avoid covering in-page async handlers. Full-page forms can opt in,
        // while ordinary links and explicit window.showPageLoader() always work.
        if (event.target.hasAttribute('data-page-loader')) showPageLoader('Sending your request…');
    });

    window.addEventListener('unhandledrejection', hidePageLoader);
})();
