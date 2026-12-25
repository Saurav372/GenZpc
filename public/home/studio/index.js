// Public interface. Only display fields and model hints cross the iframe boundary.
(() => {
    const previews = new Set();
    let inspections = 0;
    function changeInspections(delta) {
        inspections += delta;
        previews.forEach(sync => sync());
    }
    const base = document.currentScript.src;
    const allowedOrigin = event => event.origin === location.origin || (location.protocol === 'file:' && event.origin === 'null');
    // This viewer receives display strings and visual settings. It cannot mutate cart or quote state.
    function open(parts) {
        const {snapshot, platform, model} = describe(parts);
        const viewer = document.createElement('dialog');
        const close = document.createElement('button');
        const frame = document.createElement('iframe');
        const status = document.createElement('span');
        viewer.style.cssText = 'width:96vw;height:92vh;padding:10px;background:#161719;color:white;border:0;margin:auto;box-sizing:border-box';
        close.type = 'button';
        close.textContent = 'Close preview ✕';
        close.style.cssText = 'display:inline-flex;align-items:center;gap:6px;background:#ffdb22;color:#101114;border:0;padding:10px 16px;font:700 12px/1 Arial,sans-serif;text-transform:uppercase;letter-spacing:.05em;cursor:pointer;margin:0 8px 10px 0';
        close.onclick = () => viewer.close();
        status.textContent = ' Loading 3D…';
        frame.title = 'Illustrative PC assembly';
        frame.style.cssText = 'display:block;width:100%;height:calc(100% - 46px);border:0';
        frame.src = new URL('studio.html?' + platform, base);
        const timeout = setTimeout(() => { status.textContent = ' Preview unavailable. Close to continue building.'; }, 12000);
        function ready(event) {
            if (event.source !== frame.contentWindow || !allowedOrigin(event) || event.data !== 'genzpc-scene-ready') return;
            clearTimeout(timeout);
            status.textContent = '';
            frame.contentWindow.postMessage({model}, location.protocol === 'file:' ? '*' : location.origin);
            frame.contentWindow.postMessage(snapshot, location.protocol === 'file:' ? '*' : location.origin);
        }
        window.addEventListener('message', ready);
        viewer.onclose = () => {
            clearTimeout(timeout);
            window.removeEventListener('message', ready);
            viewer.remove();
            changeInspections(-1);
        };
        viewer.append(close, status, frame);
        document.body.append(viewer);
        viewer.showModal();
        changeInspections(1);
    }

    function describe(parts) {
        const snapshot = Array.from(parts, p => p ? [p.brand, p.name, p.option].filter(Boolean).join(' ') : '');
        const read = (slot, ...keys) => {
            const specs = parts[slot]?.specs || {};
            for (const key of keys) {
                const value = String(specs[key] ?? '').trim();
                if (value && value !== 'Not provided') return value;
            }
            return '';
        };
        const cpu = read(0, 'Socket') || snapshot[0];
        const board = read(1, 'Socket') || snapshot[1];
        const platform = /intel|core (i|ultra)|lga|z[678]90|b[678]60/i.test(
            /intel|core (i|ultra)|lga|amd|ryzen|\bam[45]\b/i.test(cpu) ? cpu : board
        ) ? 'intel' : 'amd';
        const ram = read(2, 'Modules', 'Kit configuration') || snapshot[2];
        const video = read(4, 'Fan count', 'Fans') || snapshot[4];
        const coolingType = read(5, 'Type', 'Cooler type');
        const radiator = read(5, 'Radiator size (mm)', 'Radiator size');
        const fanCount = read(5, 'Fan count', 'Fans');
        const cooler = radiator || (fanCount && /aio|liquid/i.test(coolingType)
            ? (Number(fanCount) === 3 ? '360' : '240') : snapshot[5]);
        const gb = read(3, 'Capacity (GB)');
        const storage = gb ? (/^[0-9.]+$/.test(gb) ? gb + ' GB' : gb) : read(3, 'Capacity') || snapshot[3];
        const output = read(6, 'Output (W)', 'Wattage', 'Power') || snapshot[6];
        function rgb(slot) {
            const value = read(slot, 'RGB', 'Lighting', 'ARGB');
            if (/^(no|off|none|false|0|non[- ]?rgb)$/i.test(value)) return false;
            return value ? /rgb|^(yes|true|on|1)$/i.test(value) : /rgb/i.test(snapshot[slot]);
        }
        const model = {
            modules: Number(ram.match(/^\s*([124])$|\b([124])\s*(?:[x×]|modules?|sticks?)/i)?.[0]?.trim()[0] || 2),
            fans: /triple|three.fan|^3\b|3.fan/i.test(video) ? 3 :
                /dual|two.fan|^2\b|2.fan/i.test(video) ? 2 : 3,
            ramRGB: rgb(2), gpuRGB: rgb(4),
            cooler: /\bair\b/i.test(coolingType || cooler) ? 1 : /360|420|triple/i.test(cooler) ? 3 :
                /aio|liquid|240|280/i.test(coolingType + ' ' + cooler) ? 2 : 1,
            capacity: storage.match(/\d+(?:\.\d+)?\s*(?:TB|GB)/i)?.[0] || 'SSD',
            watts: output.match(/\b\d{3,4}(?=\s*W\b)/i)?.[0] ||
                output.match(/\b\d{3,4}\b/)?.[0] || 'PSU'
        };
        return {snapshot, platform, model};
    }

    function mount(host, fallback) {
        const controls = [...document.querySelectorAll('[data-camera]')];
        const state = {motion: !matchMedia('(prefers-reduced-motion: reduce)').matches, xray: false};
        const origin = location.protocol === 'file:' ? '*' : location.origin;
        let frame, platform, model, latest, timer, ready = false;
        let visible = true;
        function syncVisibility() {
            send({paused: !visible || inspections > 0});
        }
        const observer = typeof IntersectionObserver === 'function'
            ? new IntersectionObserver(entries => {
                const next = entries[entries.length - 1].isIntersecting;
                if (visible === next) return;
                visible = next;
                syncVisibility();
            }) : null;
        observer?.observe(host);
        previews.add(syncVisibility);
        function send(data) {
            if (ready) frame.contentWindow.postMessage(data, origin);
        }
        function receive(event) {
            if (event.source !== frame?.contentWindow || !allowedOrigin(event)) return;
            if (event.data === 'genzpc-scene-failed') return fail();
            if (event.data !== 'genzpc-scene-ready') return;
            clearTimeout(timer);
            ready = true;
            if (!visible || inspections) syncVisibility();
            send({settings: state});
            send({model});
            send(latest);
        }
        function destroy() {
            ready = false;
            observer?.disconnect();
            previews.delete(syncVisibility);
            clearTimeout(timer);
            window.removeEventListener('message', receive);
            frame?.remove();
            controls.forEach(button => { button.onclick = null; });
        }
        function fail() {
            destroy();
            fallback();
        }
        window.addEventListener('message', receive);
        controls.forEach(button => {
            const key = button.dataset.camera;
            if (Object.hasOwn(state, key)) button.setAttribute('aria-pressed', state[key]);
            button.onclick = () => {
                if (Object.hasOwn(state, key)) {
                    state[key] = !state[key];
                    button.setAttribute('aria-pressed', state[key]);
                    send({settings: state});
                } else send({camera: key});
            };
        });
        function update(parts) {
            const next = describe(parts);
            if (latest && JSON.stringify(next.model) === JSON.stringify(model) && next.snapshot.every((name,i) => name === latest[i])) return;
            latest = next.snapshot;
            model = next.model;
            if (platform === next.platform) {
                send({model});
                return send(latest);
            }
            platform = next.platform;
            ready = false;
            clearTimeout(timer);
            frame = document.createElement('iframe');
            frame.title = 'Illustrative PC assembly. Drag to rotate.';
            frame.style.cssText = 'display:block;width:100%;height:100%;border:0';
            frame.src = new URL('studio.html?' + platform + '#inline', base);
            host.replaceChildren(frame);
            timer = setTimeout(fail, 12000);
        }
        update.destroy = destroy;
        return update;
    }

    window.GenZPCStudio = Object.freeze({ open, mount });
})();

