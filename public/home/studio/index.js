// Public interface. Only display fields cross the iframe boundary.
(() => {
    const base = document.currentScript.src;
    // This viewer receives display strings only. It cannot mutate cart or quote state.
    function open(parts) {
        const snapshot = parts.map(p => p ? [p.brand, p.name, p.option].filter(Boolean).join(' ') : '');
        const platform = /intel|core i|lga|z790|b760/i.test(snapshot[0] || snapshot[1]) ? 'intel' : 'amd';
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

    window.GenZPCStudio = Object.freeze({ open });
})();
