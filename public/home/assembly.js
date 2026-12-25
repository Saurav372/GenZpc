// Local Three.js assembly. Each socket owns a separate group and transform.
function assembly(host) {
    const T = THREE,
        scene = new T.Scene(),
        camera = new T.OrthographicCamera(-4, 4, 4, -4, 0.1, 80);
    const renderer = new T.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    host.append(renderer.domElement);
    scene.add(new T.HemisphereLight(0xf2f6ff, 0x858995, 1.75));
    for (const [x, y, z, power] of [
        [3, 6, 4, 2.7],
        [-4, 1, 1, 1.3],
        [0, 4, -5, 3],
    ]) {
        const lamp = new T.DirectionalLight(0xffffff, power);
        lamp.position.set(x, y, z);
        scene.add(lamp);
    }
    const dark = 0x22252a,
        steel = 0x545962,
        light = 0xd7dbe0,
        gold = 0xffdb22;
    const groups = {};
    let angle = -0.48,
        tilt = 0.18,
        zoom = 1,
        ray = false,
        motion = !matchMedia('(prefers-reduced-motion: reduce)').matches,
        focus = -1;
    function mesh(g, geo, c, x, y, z) {
        const m = new T.Mesh(
            geo,
            new T.MeshStandardMaterial({ color: c, metalness: 0.35, roughness: 0.46 }),
        );
        m.position.set(x, y, z);
        g.add(m);
        return m;
    }
    function box(g, c, x, y, z, w, h, d) {
        return mesh(g, new T.BoxGeometry(w, h, d), c, x, y, z);
    }
    function disc(g, c, x, y, z, r, h = 0.04) {
        let m = mesh(g, new T.CylinderGeometry(r, r, h, 40), c, x, y, z);
        m.rotation.x = Math.PI / 2;
        return m;
    }
    function text(g, value, x, y, z, w, h) {
        const a = document.createElement('canvas');
        a.width = 512;
        a.height = 96;
        const ctx = a.getContext('2d');
        ctx.fillStyle = '#151619';
        ctx.fillRect(0, 0, 512, 96);
        ctx.fillStyle = 'white';
        ctx.font = 'bold 55px Arial';
        ctx.textAlign = 'center';
        ctx.fillText(value, 256, 67, 485);
        const map = new T.CanvasTexture(a);
        map.colorSpace = T.SRGBColorSpace;
        const m = new T.Mesh(new T.PlaneGeometry(w, h), new T.MeshBasicMaterial({ map }));
        m.position.set(x, y, z);
        g.add(m);
    }
    function fan(g, x, y, z, r, c) {
        disc(g, 0x101114, x, y, z, r);
        for (let j = 0; j < 11; j++) {
            const a = (j * 2 * Math.PI) / 11;
            const b = box(
                g,
                steel,
                x + Math.cos(a) * r * 0.54,
                y + Math.sin(a) * r * 0.54,
                z + 0.04,
                r * 0.73,
                r * 0.23,
                0.04,
            );
            b.rotation.z = a + 0.35;
        }
        disc(g, c, x, y, z + 0.08, r * 0.25);
        mesh(g, new T.TorusGeometry(r * 0.96, 0.018, 6, 48), c, x, y, z + 0.04);
    }
    function part(i, p) {
        const g = new T.Group(),
            white = /White|Aero|Frost|Corsair/i.test(p.brand + p.name + p.option);
        const c = white ? light : dark;
        if (i === 7) {
            // Chassis, motherboard tray, slots, rails, glass and front intake.
            for (const y of [-2.47, 2.47]) box(g, c, 0, y, 0, 4.6, 0.12, 2.32);
            for (const x of [-2.24, 2.24]) {
                for (const z of [-1.09, 1.09]) box(g, c, x, 0, z, 0.12, 4.95, 0.13);
                for (const z of [-0.81, 0.81]) box(g, 0x141516, x * 0.86, -2.59, z, 0.4, 0.18, 0.38);
            }
            box(g, c, 0, 0, -1.1, 4.5, 4.85, 0.1);
            for (let j = 0; j < 28; j++)
                box(g, 0x111316, -1.82 + j * 0.113, 2.533, -0.1, 0.059, 0.012, 1.56);
            for (let j = 0; j < 2; j++)
                box(g, 0x070708, 1.86, 2.54, 0.12 + j * 0.31, 0.19, 0.014, 0.085);
            const power = disc(g, gold, 1.86, 2.54, 0.82, 0.095, 0.022);
            power.rotation.x = 0;
            for (let j = 0; j < 18; j++)
                box(g, 0x101114, -2.2, 0.67 + j * 0.084, -0.23, 0.1, 0.035, 1.28);
            for (let j = 0; j < 16; j++)
                box(g, 0x111316, 0.38 + j * 0.068, -1.96, 1.078, 0.029, 0.49, 0.012);
            box(g, c, 2.22, 0, 0, 0.11, 4.94, 2.25);
            for (let j = 0; j < 32; j++)
                box(g, white ? steel : 0x111316, 2.285, 0, -0.97 + j * 0.062, 0.025, 4.54, 0.031);
            for (let j = 0; j < 7; j++) box(g, steel, -2.21, -1.32 + j * 0.17, -0.18, 0.1, 0.12, 1.75);
            for (let j = 0; j < 3; j++)
                box(g, 0x111215, 1.05, -0.84 + j * 1.28, -1.02, 0.37, 0.88, 0.06);
            for (const x of [-2, -0.62, 0.68])
                for (const y of [-1, 0.55, 2]) disc(g, steel, x, y, -1, 0.055);
            box(g, c, 0, -1.42, 0, 4.55, 0.09, 2.24);
            box(g, c, 1.09, -1.94, 0.99, 2.18, 0.94, 0.15);
            text(g, 'GENZPC.', 1.33, -1.94, 1.08, 1, 0.19);
            const glass = box(g, 0xa3c7ef, 0, 0.54, 1.11, 4.44, 3.72, 0.015);
            glass.userData.glass = true;
            for (const x of [-2.1, 2.1]) for (const y of [-1.22, 2.3]) disc(g, steel, x, y, 1.14, 0.044);
            box(g, gold, 2.295, 2.16, 0.55, 0.02, 0.045, 0.44);
        }
        if (i === 1) {
            box(g, 0x202429, -0.67, 0.47, -0.94, 2.91, 3.42, 0.09);
            for (let j = 0; j < 28; j++)
                box(g, steel, -1.98 + j * 0.096, 0.2, -0.878, 0.014, 2.88, 0.014);
            for (const y of [-0.95, -0.29, 0.04]) box(g, light, -0.86, y, -0.8, 1.95, 0.085, 0.13);
            for (const x of [0.02, 0.19, 0.36, 0.53]) box(g, steel, x, 1.32, -0.8, 0.09, 1.48, 0.13);
            box(g, steel, -0.87, 1.28, -0.79, 0.85, 0.83, 0.12);
            box(g, 0x141517, -0.87, 1.28, -0.71, 0.71, 0.69, 0.04);
            for (let j = 0; j < 14; j++)
                box(g, steel, -1.91 + j * 0.035, 1.29, -0.72, 0.018, 1.64, 0.26);
            box(g, dark, -0.88, 1.99, -0.72, 1.02, 0.26, 0.25);
            text(g, p.brand, -0.88, 1.99, -0.58, 0.83, 0.16);
            box(g, steel, 0.34, -0.63, -0.77, 0.59, 0.68, 0.22);
        }
        if (i === 0) {
            box(g, 0x345442, -0.87, 1.28, -0.65, 0.7, 0.69, 0.08);
            box(g, light, -0.87, 1.28, -0.58, 0.61, 0.6, 0.08);
            text(g, p.name, -0.87, 1.28, -0.53, 0.57, 0.12);
        }
        if (i === 2)
            for (const x of [0.18, 0.52]) {
                box(g, c, x, 1.32, -0.56, 0.11, 1.43, 0.48);
                box(g, white ? 0x76dfff : gold, x, 1.32, -0.295, 0.09, 1.38, 0.05);
            }
        if (i === 3) {
            box(g, dark, -0.91, 0.28, -0.77, 1.35, 0.23, 0.07);
            text(g, p.brand + ' ' + p.option, -0.91, 0.28, -0.72, 1.1, 0.18);
        }
        if (i === 4) {
            const length = white ? 2.85 : 3.66,
                x = length / 2 - 2.09;
            box(g, c, x, -0.27, -0.02, length, 0.62, 1.62);
            for (let j = 0; j < 36; j++)
                box(g, steel, x - length * 0.47 + j * length * 0.026, -0.27, 0.8, 0.024, 0.42, 0.04);
            text(g, p.name, x, -0.25, 0.84, 1.82, 0.29);
            for (let n = 0; n < (white ? 2 : 3); n++) {
                const blower = new T.Group();
                g.add(blower);
                blower.position.set(-2.09 + (length * (n + 0.5)) / (white ? 2 : 3), -0.59, 0.06);
                blower.rotation.x = Math.PI / 2;
                fan(blower, 0, 0, 0, 0.529, steel);
            }
            box(g, white ? 0x60e8ff : gold, x, 0.025, 0.82, length, 0.033, 0.04);
        }
        if (i === 5) {
            for (let j = 0; j < 18; j++) box(g, c, -0.87, 0.66 + j * 0.073, 0.02, 1.21, 0.044, 1.06);
            fan(g, -0.87, 1.28, 0.6, 0.61, white ? light : gold);
        }
        if (i === 6) {
            box(g, dark, -1.07, -1.96, 0.08, 1.98, 0.84, 1.87);
            text(g, p.name + ' W', -1.07, -1.96, 1.025, 1.57, 0.32);
        }
        g.userData.id = p.id;
        scene.add(g);
        return g;
    }
    function draw() {
        const w = host.clientWidth,
            h = host.clientHeight;
        if (!w || !h) return;
        const r = Math.max(3.34, (3.25 * h) / w) / zoom;
        Object.assign(camera, { left: (-r * w) / h, right: (r * w) / h, top: r, bottom: -r });
        camera.position.set(-Math.sin(angle) * 14, tilt * 14, Math.cos(angle) * 14);
        camera.lookAt(0, 0, 0);
        camera.updateProjectionMatrix();
        renderer.render(scene, camera);
    }
    function resize() {
        renderer.setSize(host.clientWidth, host.clientHeight, false);
        draw();
    }
    new ResizeObserver(resize).observe(host);
    function style() {
        Object.entries(groups).forEach(([i, g]) =>
            g.traverse((m) => {
                if (!m.isMesh) return;
                const shell = i === '7',
                    opacity = m.userData.glass
                        ? ray
                            ? 0
                            : 0.09
                        : shell && ray
                          ? 0.14
                          : ray && focus >= 0 && groups[focus] && +i !== focus
                            ? 0.24
                            : 1;
                m.material.transparent = opacity < 1;
                m.material.depthWrite = opacity === 1;
                m.material.opacity = opacity;
                if (m.material.emissive)
                    m.material.emissive.setHex(+i === focus ? (shell ? 0x070704 : 0x302300) : 0);
            }),
        );
        draw();
    }
    function move(g, exit) {
        const start = performance.now(),
            token = {};
        g.userData.move = token;
        function frame(t) {
            if (g.userData.move !== token) return;
            const f = motion ? Math.min(1, (t - start) / 310) : 1;
            g.position.z = exit ? 4 * f * f : 4 * (1 - f) ** 3;
            if (f < 1) requestAnimationFrame(frame);
            else if (exit) {
                scene.remove(g);
                g.traverse((m) => {
                    if (!m.isMesh) return;
                    m.geometry.dispose();
                    m.material.map?.dispose();
                    m.material.dispose();
                });
            }
            draw();
        }
        frame(start);
    }
    let drag;
    host.onpointerdown = (e) => {
        drag = [e.clientX, e.clientY, angle, tilt];
        host.setPointerCapture(e.pointerId);
    };
    host.onpointermove = (e) => {
        if (drag) {
            angle = drag[2] + (e.clientX - drag[0]) * 0.009;
            tilt = Math.max(-0.7, Math.min(0.7, drag[3] + (e.clientY - drag[1]) * 0.005));
            draw();
        }
    };
    host.onlostpointercapture = () => (drag = null);
    for (const b of document.querySelectorAll('[data-camera]')) {
        if (b.dataset.camera === 'motion') b.setAttribute('aria-pressed', motion);
        b.onclick = () => {
            const k = b.dataset.camera;
            if (k === 'motion') b.setAttribute('aria-pressed', (motion = !motion));
            if (k === 'xray') b.setAttribute('aria-pressed', (ray = !ray));
            if (['side', 'front', 'orbit'].includes(k)) {
                angle = { side: 0, front: -Math.PI / 2, orbit: -0.48 }[k];
                tilt = k === 'orbit' ? 0.18 : 0;
                zoom = 1;
            }
            if (k === 'plus' || k === 'minus')
                zoom = Math.max(0.7, Math.min(2, zoom + (k === 'plus' ? 0.2 : -0.2)));
            style();
        };
    }
    return (parts, slot) => {
        focus = slot;
        parts.forEach((item, i) => {
            const p = item || (i === 7 ? { id: 0, name: 'Frame', brand: '', option: '' } : null);
            if (groups[i]?.userData.id === p?.id) return;
            if (groups[i]) {
                move(groups[i], true);
                delete groups[i];
            }
            if (p) {
                groups[i] = part(i, p);
                if (i !== 7) move(groups[i], false);
            }
        });
        style();
    };
}
