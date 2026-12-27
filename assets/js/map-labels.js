(function () {

        const namespace = 'http://www.w3.org/2000/svg';

        window.plot31aFitMapLabel = function (
            label, x, y, width, height
        ) {

            const title =
                label.getAttribute('data-title') || '';

            const secondary =
                label.getAttribute('data-secondary') || '';

            const availableWidth = Math.max(1, width - 10);
            const availableHeight = Math.max(1, height - 10);

            const centreX = x + width / 2;
            const centreY = y + height / 2;

            function measure(text) {

                label.textContent = text;

                return label.getComputedTextLength();
            }

            function wrap(text) {

                if (!text.trim()) {
                    return [];
                }

                const words = text.trim().split(/\s+/);

                const lines = [];

                let line = '';

                for (const word of words) {

                    if (measure(word) > availableWidth) {
                        return null;
                    }

                    const candidate = line
                        ? line + ' ' + word
                        : word;

                    if (
                        line &&
                        measure(candidate) > availableWidth
                    ) {
                        lines.push(line);
                        line = word;
                    } else {
                        line = candidate;
                    }
                }

                if (line) {
                    lines.push(line);
                }

                return lines;
            }

            function findFit(includeSecondary) {

                const maximumSize = width < 127 ? 20 : 28;

                for (
                    let size = maximumSize;
                    size >= 10;
                    size -= 1.25
                ) {

                    label.setAttribute('font-size', size);

                    const titleLines = wrap(title);

                    if (!titleLines) {
                        continue;
                    }

                    let lines = titleLines;

                    if (includeSecondary && secondary) {

                        const extraLines = wrap(secondary);

                        if (!extraLines) {
                            continue;
                        }

                        lines = lines.concat(extraLines);
                    }

                    const lineHeight = size * 1.15;

                    if (
                        lines.length * lineHeight <=
                        availableHeight
                    ) {

                        return {
                            lines: lines,
                            size: size,
                            lineHeight: lineHeight
                        };
                    }
                }

                return null;
            }

            let result = secondary
                ? findFit(true)
                : findFit(false);

            if (secondary && (!result || result.size < 18)) {
                result = findFit(false);
            }

            if (!result) {

                label.setAttribute('font-size', 10);

                const characters = Array.from(title);

                let shortened = title;

                while (
                    characters.length &&
                    measure(shortened) > availableWidth
                ) {
                    characters.pop();
                    shortened = characters.join('') + '…';
                }

                if (
                    measure(shortened) > availableWidth ||
                    availableHeight < 11.5
                ) {
                    shortened = '';
                }

                result = {
                    lines: [shortened],
                    size: 10,
                    lineHeight: 11.5
                };
            }

            label.textContent = '';

            label.setAttribute('font-size', result.size);

            label.setAttribute('x', centreX);
            label.setAttribute('y', centreY);

            const startY =
                centreY -
                (result.lines.length - 1) *
                result.lineHeight / 2;

            result.lines.forEach(function (line, index) {

                const tspan = document.createElementNS(
                    namespace,
                    'tspan'
                );

                tspan.setAttribute('x', centreX);

                tspan.setAttribute(
                    'y',
                    startY + index * result.lineHeight
                );

                tspan.textContent = line;

                label.appendChild(tspan);
            });
        };
function fitAllLabels() {

    document.querySelectorAll(
        '.plot31a-fitted-label'
    ).forEach(function (label) {

        window.plot31aFitMapLabel(
            label,
            Number(label.getAttribute('data-x')),
            Number(label.getAttribute('data-y')),
            Number(label.getAttribute('data-width')),
            Number(label.getAttribute('data-height'))
        );
    });
}

function initPublicGrids() {
    const storageKey = 'plot31a-public-grid-visible';
    let enabled = false;
    try { enabled = window.sessionStorage.getItem(storageKey) === '1'; } catch (error) {}
    const controls = [];
    document.querySelectorAll('.plot31a-public-map').forEach(function (map) {
        const checkbox = map.querySelector('.plot31a-public-grid-toggle');
        const grid = map.querySelector('.plot31a-public-grid');
        if (checkbox && grid) controls.push({checkbox, grid});
    });
    function update(visible) {
        controls.forEach(function (control) {
            control.checkbox.checked = visible;
            control.grid.style.display = visible ? '' : 'none';
        });
    }
    update(enabled);
    controls.forEach(function (control) {
        control.checkbox.addEventListener('change', function () {
            update(control.checkbox.checked);
            try { window.sessionStorage.setItem(storageKey, control.checkbox.checked ? '1' : '0'); } catch (error) {}
        });
    });
}
function initMap() {
    fitAllLabels();
    initPublicGrids();
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMap);
} else {
    initMap();
}

if (document.fonts && document.fonts.ready) {

    document.fonts.ready.then(fitAllLabels);
}
})();
