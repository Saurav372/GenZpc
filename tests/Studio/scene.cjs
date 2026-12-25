// Exercise the shipped scripts and Three.js geometry without a GPU or network.
const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '../../public/home/studio');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const page = read('studio.html');
const scripts = [...page.matchAll(/<script src="([^"]+)"/g)].map(m => m[1]);

function load(platform, mobile, reduced) {
    const elements = new Map();
    const events = {};
    const parent = { postMessage() {} };
    const origin = 'https://example.org';
    for (const m of page.matchAll(/<[^>]+\bid=["']?([\w-]+)[^>]*>/g)) {
        elements.set(m[1], {
            value: m[1] === 'tone' ? '#ffda21' : '0',
            checked: m[0].includes('checked'), options: [],
            add(option) { this.options.push(option); },
            setAttribute() {}, addEventListener() {}
        });
    }
    const ctx = vm.createContext({
        console, parent, devicePixelRatio: 1, performance: { now: () => 0 },
        location: { search: '?' + platform, hash: mobile ? '#inline' : '', origin },
        innerWidth: mobile ? 360 : 1280, innerHeight: mobile ? 320 : 800,
        matchMedia: () => ({matches: reduced}),
        requestAnimationFrame() {return 1;}, cancelAnimationFrame() {}, addEventListener(name, fn) { events[name] = fn; },
        Option: class { constructor(label, value) { this.value = value; } },
        document: {
            body: { style: {}, append() {}, classList: { add() {} } },
            getElementById: id => elements.get(id),
            createElement: () => ({getContext: () => ({
                createLinearGradient: () => ({addColorStop() {}}), fillText() {}, fillRect() {}
            })})
        }
    });
    ctx.window = ctx;
    const run = code => vm.runInContext(code, ctx);
    for (const file of scripts) {
        vm.runInContext(read(file), ctx, {filename:file});
        if (file === '../three.min.js') {
            run(`THREE.TextureLoader = class { load(){return new THREE.Texture()} };
                THREE.WebGLRenderer = class {
                    shadowMap = {}; domElement = {};
                    setSize(){} setPixelRatio(){} render(scene){scene.updateMatrixWorld(true)}
                }`);
        }
    }
    return {run, send: data => events.message({source:parent, origin, data: structuredClone(data)})};
}

for (const platform of ['amd','intel']) {
    for (const mobile of [false,true]) {
        test(platform + (mobile ? ' inline 360px reduced motion' : ' desktop dialog'), () => {
            const {run,send} = load(platform, mobile, mobile);
            const empty = Array(8).fill('');
            const rows = ['CPU','Board','2x16 GB','1 TB','Dual fan','AIO 360','850 W','Case'];
            const ray = value => mobile ? send({settings:{motion:false,xray:value}}) :
                run("$('xrayToggle').onclick()");
            let time = 2000;
            function step(count = 1) {
                while (count--) run('frame(' + (time += 50) + ')');
            }
            send({paused:true});
            assert.equal(run('paused'),mobile);
            send({paused:false});
            assert.equal(run('paused'),false);
            send(empty);
            step();
            assert.ok(run('!installed && !pcb.visible && !psu.visible && !drive.visible && !gpu.visible'));
            send(rows);
            step();
            assert.ok(run('installed && board.visible && drive.visible && psu.visible && gpu.visible && cards[2].visible'));
            assert.equal(run('modules.filter(m=>m.visible).length'), 2);
            assert.equal(run('checkAt === 0'),mobile);
            assert.ok(run('cam.aspect > 0 && Number.isFinite(cam.aspect)'));
            for (const n of [2,3]) {
                rows[4] = n + ' fan RGB';
                rows[5] = 'AIO ' + n*120;
                send([...rows]);
                step();
                assert.ok(run('cards[' + n + '].visible && glow && !covers.visible'));
                assert.equal(run('cooling'), n);
                assert.equal(run('rotors.filter(([p])=>p===coolers[cooling-1]).length'), n);
                const box = run('new T.Box3().setFromObject(finPacks[cooling-2].parent)');
                assert.ok(box.min.x >= -2.06 && box.max.x <= 1.74, 'radiator length');
                assert.ok(box.min.z >= -.85 && box.max.z <= .85 && box.max.y < 2.4275, 'rail clearance');
                run("$('roof').onclick()");
                step(30);
                assert.ok(run('!roofMesh.visible && finPacks[cooling-2].visible && frontMesh.visible'));
                ray(true);
                step();
                assert.ok(run('!panel.visible && !sideCover.visible && !frontMesh.visible && !roofMesh.visible'));
                assert.ok(run('!finPacks[cooling-2].visible && coolers[cooling-1].visible && rear.visible'));
                ray(false);
                run("$('side').onclick()");
                step(30);
                assert.ok(run('sideCover.visible && frontMesh.visible && roofMesh.visible && finPacks[cooling-2].visible'));
            }
            rows[5] = 'Tower air cooler';
            rows[4] = '';
            send([...rows]);
            step();
            assert.ok(run('coolers[0].visible && !coolers[1].visible && !coolers[2].visible'));
            assert.ok(run('covers.visible && !gpu.visible'));
            send(empty);
            step();
            assert.ok(run('!installed && !board.visible && !psu.visible && !drive.visible && !gpu.visible'));
        });
    }
}
