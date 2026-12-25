// Public interface. Only display fields cross the iframe boundary.
(() => {
    const base = document.currentScript.src;
    // This viewer receives display strings only. It cannot mutate cart or quote state.
    function open(parts) {
        const {snapshot, platform} = describe(parts);
        const viewer = document.createElement('dialog');
        const close = document.createElement('button');
        const frame = document.createElement('iframe');
        const status = document.createElement('span');
        viewer.style.cssText = 'width:96vw;height:92vh;padding:8px;background:#161719;color:white;border:0;margin:auto';
        close.type = 'button';
        close.textContent = 'Close preview';
        close.onclick = () => viewer.close();
        status.textContent = ' Loading 3D…';
        frame.title = 'Illustrative PC assembly';
        frame.style.cssText = 'display:block;width:100%;height:calc(100% - 50px);border:0';
        frame.src = new URL('studio.html?' + platform, base);
        const timeout = setTimeout(() => { status.textContent = ' Preview unavailable. Close to continue building.'; }, 12000);
        function ready(event) {
            if (event.source !== frame.contentWindow || event.origin !== location.origin || event.data !== 'genzpc-scene-ready') return;
            clearTimeout(timeout);
            status.textContent = '';
            frame.contentWindow.postMessage(snapshot, location.protocol === 'file:' ? '*' : location.origin);
        }
        window.addEventListener('message', ready);
        viewer.onclose = () => {
            clearTimeout(timeout);
            window.removeEventListener('message', ready);
            viewer.remove();
        };
        viewer.append(close, status, frame);
        document.body.append(viewer);
        viewer.showModal();
    }

    function describe(parts) {
        const snapshot = Array.from(parts, p => p ? [p.brand, p.name, p.option].filter(Boolean).join(' ') : '');
        const platform = /intel|core i|lga|z790|b760/i.test(snapshot[0] || snapshot[1]) ? 'intel' : 'amd';
        return {snapshot, platform};
    }

    function mount(host, fallback) {
        const controls = [...document.querySelectorAll('[data-camera]')];
        const state = {motion: !matchMedia('(prefers-reduced-motion: reduce)').matches, xray: false};
        const origin = location.protocol === 'file:' ? '*' : location.origin;
        let frame, platform, latest, timer, ready = false;
        function send(data) {
            if (ready) frame.contentWindow.postMessage(data, origin);
        }
        function receive(event) {
            if (event.source !== frame?.contentWindow || event.origin !== location.origin) return;
            if (event.data === 'genzpc-scene-failed') return fail();
            if (event.data !== 'genzpc-scene-ready') return;
            clearTimeout(timer);
            ready = true;
            send({settings: state});
            send(latest);
        }
        function destroy() {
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
            if (latest && next.snapshot.every((name,i) => name === latest[i])) return;
            latest = next.snapshot;
            if (platform === next.platform) return send(latest);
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
