(function () {
    'use strict';
    if (!window.fetch || !window.DOMParser || !window.AbortController || !window.URL) return;

    const panelSelector = '.plot31a-timeline-year-panel';
    const pending = new WeakMap();

    function validYear(url) {
        const year = url.searchParams.get('timeline_year') || '';
        return /^\d{4}$/.test(year) && Number(year) >= 1900 && Number(year) <= 2200;
    }

    async function loadYear(panel, url, focusSelector) {
        const previous = pending.get(panel);
        if (previous) previous.abort();
        const request = new AbortController();
        pending.set(panel, request);

        panel.setAttribute('aria-busy', 'true');
        const status = panel.querySelector('.plot31a-timeline-status');
        if (status) status.textContent = 'Loading calendar…';

        try {
            // Use the existing same-origin page and permission checks; only insert
            // the requested feature's year panel from the returned HTML.
            const response = await fetch(url.href, {
                credentials: 'same-origin',
                signal: request.signal,
                headers: { 'Accept': 'text/html' }
            });
            if (!response.ok || new URL(response.url, url.href).origin !== window.location.origin) throw new Error('Unable to load year');
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (pending.get(panel) !== request || !panel.isConnected) return;
            const updated = Array.from(doc.querySelectorAll(panelSelector)).find(candidate =>
                candidate.dataset.featureId === panel.dataset.featureId &&
                candidate.dataset.timelineView === panel.dataset.timelineView &&
                candidate.dataset.year === url.searchParams.get('timeline_year')
            );
            if (!updated) throw new Error('Calendar not found');
            const next = document.importNode(updated, true);
            // A keyboard user can keep activating the same year navigation link.
            const retainFocus = panel.contains(document.activeElement);
            const scrollX = window.scrollX, scrollY = window.scrollY;
            panel.replaceWith(next);
            pending.delete(panel);
            try { window.history.replaceState(window.history.state, '', url.href); } catch (error) {}
            if (retainFocus) {
                const target = next.querySelector(focusSelector);
                if (target) target.focus({preventScroll:true});
            }
            if (window.scrollX !== scrollX || window.scrollY !== scrollY) {
                window.scrollTo({left:scrollX, top:scrollY, behavior:'instant'});
            }
        } catch (error) {
            if (request.signal.aborted || pending.get(panel) !== request || !panel.isConnected) return;
            pending.delete(panel);
            panel.removeAttribute('aria-busy');
            // Same link works normally if JavaScript enhancement cannot load it.
            if (status) status.textContent = 'Opening calendar…';
            window.location.assign(url.href);
        }
    }

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest?.('a[data-plot31a-year-link]');
        if (!link || link.target && link.target !== '_self' || link.hasAttribute('download')) return;
        const panel = link.closest(panelSelector);
        if (!panel) return;
        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin || !validYear(url)) return;
        event.preventDefault();
        const direction = link.dataset.plot31aYearLink === 'previous' ? 'previous' : 'next';
        loadYear(panel, url, 'a[data-plot31a-year-link="' + direction + '"]');
    });

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (event.defaultPrevented || !form.matches?.('form[data-plot31a-year-form]')) return;
        const panel = form.closest(panelSelector);
        if (!panel) return;
        const url = new URL(form.action, window.location.href);
        if (url.origin !== window.location.origin) return;
        url.search = new URLSearchParams(new FormData(form)).toString();
        if (!validYear(url)) return;
        event.preventDefault();
        loadYear(panel, url, 'input[name="timeline_year"]');
    });
})();
