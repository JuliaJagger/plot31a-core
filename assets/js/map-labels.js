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

            // Growing labels give the crop names priority over the bed name.
            // Keep the old fitting behaviour for construction/development labels.
            let cropNames = [];
            try {
                const names = JSON.parse(label.getAttribute('data-crop-names') || '[]');
                if (Array.isArray(names)) cropNames = names;
            } catch (error) {}
            const cropCount = Number(label.getAttribute('data-crop-count')) || 0;
            const compactTitle = label.getAttribute('data-compact-title') === '1';

            if (compactTitle || cropCount > 0) {
                const maximumSize = width < 127 ? 20 : 28;
                const titleMaximum = compactTitle ? Math.floor(maximumSize * 0.72) : maximumSize;

                // Keep multi-word names together whenever they fit on a line.
                function wrapCropNames(names) {
                    const lines = [];
                    let line = '';
                    for (const name of names) {
                        const candidate = line ? line + ', ' + name : name;
                        if (measure(candidate) <= availableWidth) {
                            line = candidate;
                            continue;
                        }
                        if (line) lines.push(line);
                        line = '';
                        if (measure(name) <= availableWidth) {
                            line = name;
                        } else {
                            const parts = wrap(name);
                            if (!parts) return null;
                            lines.push(...parts);
                        }
                    }
                    if (line) lines.push(line);
                    return lines;
                }

                function fitGrowing(text, minimumSize) {
                    for (let titleSize = titleMaximum; titleSize >= 10; titleSize--) {
                        label.setAttribute('font-size', titleSize);
                        const titleLines = wrap(title);
                        if (!titleLines) continue;
                        const headingHeight = titleSize * 1.15 * titleLines.length;
                        if (headingHeight > availableHeight) continue;

                        for (let size = maximumSize; size >= minimumSize; size--) {
                            if (compactTitle && (Array.isArray(text) ? text.length : text) && titleSize >= size) continue;
                            label.setAttribute('font-size', size);
                            const cropLines = Array.isArray(text) ? wrapCropNames(text) : wrap(text);
                            if (!cropLines) continue;
                            const lines = titleLines.map(line => ({text: line, size: titleSize}));
                            lines.push(...cropLines.map(line => ({text: line, size})));
                            if (headingHeight + cropLines.length * size * 1.15 <= availableHeight) {
                                return lines;
                            }
                        }
                    }
                    return null;
                }

                // Prefer all names, but never shrink several crop names below
                // the previous minimum readable secondary label size.
                let lines = cropCount
                    ? fitGrowing(cropNames, cropCount > 1 ? 18 : 15)
                    : fitGrowing(secondary, 14);

                if (!lines && cropCount) {
                    const countLabel = cropCount + (cropCount === 1 ? ' crop' : ' crops');
                    lines = fitGrowing(countLabel, 12);
                }

                if (lines) {
                    label.textContent = '';
                    label.setAttribute('font-size', maximumSize);
                    label.setAttribute('x', centreX);
                    label.setAttribute('y', centreY);

                    const totalHeight = lines.reduce((sum, line) => sum + line.size * 1.15, 0);
                    let top = centreY - totalHeight / 2;
                    lines.forEach(function (line) {
                        const lineHeight = line.size * 1.15;
                        const tspan = document.createElementNS(namespace, 'tspan');
                        tspan.setAttribute('x', centreX);
                        tspan.setAttribute('y', top + lineHeight / 2);
                        tspan.setAttribute('font-size', line.size);
                        tspan.textContent = line.text;
                        label.appendChild(tspan);
                        top += lineHeight;
                    });
                    return;
                }
                // A severely undersized footprint may not even fit the count.
                // Preserve the existing title-only fallback for that case.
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
