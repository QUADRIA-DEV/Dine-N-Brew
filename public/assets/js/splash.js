(() => {
    const introKey = 'dine-n-brew-homepage-intro';
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const svgNumber = /[-+]?(?:\d*\.\d+|\d+\.?\d*)(?:e[-+]?\d+)?/gi;

    function shouldPlay() {
        const navigation = performance.getEntriesByType('navigation')[0];
        const linkedSection = location.hash && location.hash !== '#top';
        const internalNavigation = document.referrer && new URL(document.referrer).origin === location.origin;

        if (reducedMotion.matches || linkedSection || internalNavigation || navigation?.type === 'back_forward') {
            return false;
        }

        try {
            if (sessionStorage.getItem(introKey)) return false;
            sessionStorage.setItem(introKey, 'seen');
        } catch {
            return navigation?.type !== 'reload';
        }

        return true;
    }

    async function loadScene(directory, signal) {
        const [illustration, animation] = await Promise.all(['scene.svg', 'motion.json'].map(async (file) => {
            const response = await fetch(new URL(file, directory), { signal });
            if (!response.ok) throw new Error(`Unable to load ${file}`);
            return file.endsWith('.svg') ? response.text() : response.json();
        }));

        const svg = new DOMParser().parseFromString(illustration, 'image/svg+xml').documentElement;
        if (svg.localName !== 'svg' || svg.querySelector('parsererror')) throw new Error('Invalid splash illustration');
        return { svg: document.importNode(svg, true), ...animation };
    }

    function bezier([x1, y1, x2, y2], progress) {
        if (progress === 0 || progress === 1) return progress;

        function sample(p1, p2, t) {
            const inverse = 1 - t;
            return 3 * inverse * inverse * t * p1 + 3 * inverse * t * t * p2 + t * t * t;
        }

        let lower = 0;
        let upper = 1;
        for (let iteration = 0; iteration < 15; iteration += 1) {
            const t = (lower + upper) / 2;
            if (sample(x1, x2, t) < progress) lower = t;
            else upper = t;
        }
        return sample(y1, y2, (lower + upper) / 2);
    }

    function lerp(from, to, progress) {
        return from + (to - from) * progress;
    }

    function unitInterval(value) {
        return Math.max(0, Math.min(1, value));
    }

    function interpolateAttribute(attribute, from, to) {
        if (attribute === 'transform') {
            return (progress) => {
                const [x, y, angle, scale] = from.map((value, index) => lerp(value, to[index], progress));
                return `translate(${x} ${y}) rotate(${angle}) scale(${scale})`;
            };
        }

        if (attribute === 'd') {
            const start = from.match(svgNumber).map(Number);
            const end = to.match(svgNumber).map(Number);
            const parts = to.split(svgNumber);

            // These endpoints come from the same Figma vector and share its path commands.
            if (start.length !== end.length) throw new Error('Incompatible splash vector keyframes');

            return (progress) => {
                if (progress === 1) return to;
                let path = parts[0];
                for (let index = 0; index < start.length; index += 1) {
                    path += `${lerp(start[index], end[index], progress).toFixed(3)} ${parts[index + 1]}`;
                }
                return path;
            };
        }

        if (attribute === 'opacity') return (progress) => unitInterval(lerp(from, to, progress));
        return (progress) => lerp(from, to, progress);
    }

    function makeTimeline(dialog, { svg, scenes, tracks }) {
        let elapsed = 0;
        const timeline = scenes.map(({ hold, transition, easing }) => {
            const start = elapsed + hold;
            elapsed = start + transition;
            return { start, end: elapsed, easing, updates: [] };
        });

        for (const [id, attributes] of Object.entries(tracks)) {
            const layer = svg.getElementById(id);
            if (!layer) throw new Error(`Missing splash layer ${id}`);

            for (const [attribute, keyframes] of Object.entries(attributes)) {
                let previous = keyframes[1];
                for (let index = 0; index < timeline.length - 1; index += 1) {
                    const next = keyframes[index + 2];
                    if (next === undefined) continue;

                    const interpolate = interpolateAttribute(attribute, previous, next);
                    timeline[index].updates.push((progress) => layer.setAttribute(attribute, interpolate(progress)));
                    previous = next;
                }
            }
        }

        timeline.at(-1).updates.push((progress) => { dialog.style.opacity = 1 - progress; });
        return timeline;
    }

    function runTimeline(timeline, signal, finish) {
        let startTime;
        let index = 0;
        let request = window.requestAnimationFrame(tick);
        signal.addEventListener('abort', () => window.cancelAnimationFrame(request), { once: true });

        function tick(timestamp) {
            startTime ??= timestamp;
            const elapsed = timestamp - startTime;
            let step = timeline[index];

            while (step && elapsed >= step.end) {
                for (const update of step.updates) update(1);
                step = timeline[++index];
            }

            if (!step) {
                finish();
                return;
            }

            if (elapsed >= step.start) {
                const progress = bezier(step.easing, (elapsed - step.start) / (step.end - step.start));
                for (const update of step.updates) update(progress);
            }

            request = window.requestAnimationFrame(tick);
        }
    }

    async function play(dialog, directory) {
        const controller = new AbortController();
        const { signal } = controller;
        let timeout;

        function dismiss() {
            window.clearTimeout(timeout);
            controller.abort();
            if (dialog.open) dialog.close();
            dialog.remove();
        }

        try {
            dialog.addEventListener('close', dismiss, { signal });
            reducedMotion.addEventListener('change', dismiss, { signal });
            window.addEventListener('pagehide', dismiss, { signal });
            dialog.showModal();

            timeout = window.setTimeout(dismiss, 1500);
            const scene = await loadScene(directory, signal);
            if (signal.aborted) return;
            window.clearTimeout(timeout);

            const timeline = makeTimeline(dialog, scene);
            dialog.prepend(scene.svg);
            runTimeline(timeline, signal, dismiss);
        } catch {
            dismiss();
        }
    }

    const dialog = document.getElementById('homepage-splash');
    if (typeof dialog?.showModal === 'function' && shouldPlay()) {
        play(dialog, new URL('../img/splash/', document.currentScript.src));
    }
})();
