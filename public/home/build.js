(() => {
    const cats = [
            'Processors',
            'Motherboards',
            'Memory',
            'Storage',
            'Graphics cards',
            'Cooling',
            'Power supplies',
            'Cases',
        ],
        labels = ['CPU', 'Board', 'RAM', 'SSD', 'GPU', 'Cooler', 'PSU', 'Case'];
    const uuid = () => crypto.randomUUID(),
        action = (name, label, id = '', extra = '') =>
            '<button type="button" data-do="' +
            name +
            '" data-id="' +
            esc(id) +
            '" ' +
            extra +
            '>' +
            label +
            '</button>',
        yellow = 'class="accent"';
    let state = { cart: [], wish: [], rigs: [], records: [], version: 0 },
        saved = [],
        parts = cats.map(() => null),
        slot = 0,
        view = 'cart',
        scene,
        prior = null,
        busy = false,
        ready = demo;
    const go = (route) => document.dispatchEvent(new CustomEvent('shop-route', { detail: route }));
    const total = (list) => list.reduce((v, p) => v + (p?.price || 0), 0),
        ids = () => parts.filter(Boolean).map((p) => p.id);
    const thumb = (p) => '<img loading="lazy" src="' + esc(p.image) + '" alt="' + esc(p.name) + '">';
    const info = (p) =>
        '<div class="info"><b>' +
        esc(p.name) +
        '</b><small>' +
        esc(p.brand) +
        ' · ' +
        esc(p.option) +
        '</small><small>' +
        esc(p.label) +
        '</small></div>';
    async function api(path, body) {
        const response = await fetch('/' + path, {
            method: body ? 'POST' : 'GET',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': $('meta[name=csrf-token]').content,
            },
            body: body ? JSON.stringify(body) : undefined,
        });
        if (!response.ok)
            throw Error(
                {
                    401: 'Sign in to continue.',
                    404: 'This link is unavailable or expired.',
                    409: 'Stock, price or status changed. Review your selection.',
                    422: 'Check the selected parts and compatibility.',
                }[response.status] || 'Unable to save. Try again.',
            );
        return response.json();
    }
    function local(mode, record) {
        return new Promise((resolve, reject) => {
            const req = indexedDB.open('genzpc-builds', 1);
            req.onupgradeneeded = () => req.result.createObjectStore('builds', { keyPath: 'reference' });
            req.onerror = () => reject(Error('Device storage unavailable.'));
            req.onsuccess = () => {
                const db = req.result,
                    tx = db.transaction('builds', 'readwrite'),
                    store = tx.objectStore('builds');
                if (mode === 'save') store.put(record);
                if (mode === 'delete') store.delete(record);
                const all = store.getAll();
                tx.oncomplete = () => {
                    saved = all.result;
                    db.close();
                    resolve();
                };
                tx.onabort = () => reject(Error('Could not access saved builds.'));
            };
        });
    }
    function validate(list) {
        const errors = [];
        const check = (a, k, b, l) => {
            if (list[a] && list[b]) {
                const x = list[a].specs[k],
                    y = list[b].specs[l];
                if (!x || !y || x === 'Not provided' || x !== y)
                    errors.push(labels[a] + ' / ' + labels[b] + ' · ' + k + ' mismatch or missing');
            }
        };
        check(1, 'Socket', 0, 'Socket');
        check(1, 'Memory type', 2, 'Type');
        check(1, 'Form factor', 7, 'Form factor');
        list.forEach((p) => {
            if (p && !p.purchasable) errors.push(p.name + ' is unavailable');
        });
        return errors;
    }
    function nav() {
        document
            .querySelectorAll('.shopNav')
            .forEach(
                (el) =>
                    (el.innerHTML =
                        action('catalog', 'Shop') +
                        action('builder', 'Builder') +
                        action(
                            'cart',
                            'Cart · ' + (state.cart.reduce((a, x) => a + x.qty, 0) + state.rigs.length),
                        ) +
                        action('wish', 'Wishlist · ' + state.wish.length) +
                        action('saved', 'Saved') +
                        action('account', state.account ? 'Account' : 'Sign in')),
            );
        buys();
    }
    function buys() {
        document.querySelectorAll('.buy').forEach((el) => {
            const p = find(el.dataset.buy);
            if (!p) return;
            const wished = state.wish.includes(p.id);
            el.innerHTML =
                action(
                    'add',
                    p.purchasable ? 'Add to cart' : 'Sold out',
                    p.id,
                    p.purchasable ? '' : 'disabled',
                ) +
                action(
                    'heart',
                    wished ? '♥' : '♡',
                    p.id,
                    'aria-label="Toggle wishlist" aria-pressed="' + wished + '"',
                );
        });
    }
    new MutationObserver(buysIfNeeded).observe($('#cards'), { childList: true });
    new MutationObserver(buysIfNeeded).observe($('#content'), { childList: true });
    function buysIfNeeded() {
        buys();
    }
    // This viewer receives display strings only. It cannot mutate cart or quote state.
    function inspectBuild() {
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
        frame.src = new URL('studio/' + platform + '.html', document.querySelector('script[src$="/home/build.js"]').src);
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

    function paint() {
        if (!$('#view-builder').classList.contains('active')) return;
        if (!scene) {
            try {
                scene = assembly($('#machine'));
            } catch {
                scene = (selection) => {
                    $('#machine').innerHTML =
                        '<p>Enable WebGL for 3D assembly.</p>' +
                        selection
                            .filter(Boolean)
                            .map((p) => thumb(p))
                            .join('');
                };
            }
        }
        scene(parts, slot);
        $('#installed').textContent = ids().length + ' / 8 SELECTED';
        $('#total').textContent = money(total(parts));
        $('#slots').innerHTML = labels
            .map((name, i) =>
                action(
                    'slot',
                    '<small>0' + (i + 1) + (parts[i] ? ' ✓' : '') + '</small>' + name,
                    i,
                    'aria-current="' + (i === slot) + '" class="' + (parts[i] ? 'done' : '') + '"',
                ),
            )
            .join('');
        const list = items.filter((p) => p.category === cats[slot]);
        $('#choices').innerHTML =
            '<h2>' +
            cats[slot] +
            '</h2>' +
            list
                .map((p) => {
                    const chosen = parts[slot]?.id === p.id,
                        trial = parts.slice();
                    trial[slot] = p;
                    const msg = validate(trial)
                        .filter((t) => t.includes('mismatch') && t.includes(labels[slot]))
                        .join(', ');
                    return (
                        '<div class="choice">' +
                        action('details', thumb(p), p.id, 'class="thumb" aria-label="View details"') +
                        info(p) +
                        '<div class="price">' +
                        money(p.price) +
                        '</div>' +
                        action(
                            'select',
                            chosen ? 'Remove' : 'Install',
                            p.id,
                            chosen ? '' : p.purchasable ? yellow : 'disabled',
                        ) +
                        action(
                            'pin',
                            selectedItems.includes(p.id) ? '✓' : '⇄',
                            p.id,
                            'aria-label="Compare"',
                        ) +
                        (msg ? '<small class="warn">' + esc(msg) + '</small>' : '') +
                        '</div>'
                    );
                })
                .join('') +
            (!list.length ? '<p>No published options in this category.</p>' : '');
        const errors = validate(parts),
            missing = parts.indexOf(null);
        $('#checks').innerHTML =
            (errors.length
                ? '<b class="warn">' + esc(errors.join(' · ')) + '</b>'
                : missing >= 0
                  ? 'Next up · ' + cats[missing]
                  : 'Socket, memory and case format match.') +
            '<br>Illustrative models. Power, connectors and physical clearance need verification.';
        const inspect = document.createElement('button');
        inspect.type = 'button';
        inspect.textContent = 'Inspect build in 3D';
        inspect.onclick = inspectBuild;
        $('#checks').append(document.createElement('br'), inspect);
        $('#buildActions').innerHTML =
            (missing >= 0
                ? action(
                      'slot',
                      missing === slot ? 'Choose a part' : 'Next →',
                      missing,
                      missing === slot ? 'disabled' : yellow,
                  )
                : action('rig', 'Add PC to cart', '', errors.length ? 'disabled' : yellow)) +
            action('save', 'Save build') +
            action('compare', 'Compare · ' + selectedItems.length) +
            action(
                'quote',
                prior ? 'Submit revision' : 'Get quote',
                '',
                errors.length || missing >= 0 ? 'disabled' : '',
            ) +
            action('reset', 'Clear');
    }
    function row(p, actions = '') {
        return (
            '<div class="line">' +
            (p ? thumb(p) + info(p) + money(p.price) : 'No longer available') +
            actions +
            '</div>'
        );
    }
    function names(list) {
        return list.map((p) => esc(p?.name || 'Unavailable')).join(' + ');
    }
    function bag() {
        const el = $('#bagContents');
        let html = '';
        if (view === 'wish')
            html = state.wish
                .map((id) =>
                    row(
                        find(id),
                        action('heart', 'Remove', id) +
                            (find(id)?.purchasable ? action('add', 'Add to cart', id, yellow) : ''),
                    ),
                )
                .join('');
        if (view === 'cart') {
            let sum = 0;
            html = state.cart
                .map(({ id, qty }) => {
                    const p = find(id);
                    if (p?.purchasable) sum += p.price * qty;
                    return row(
                        p,
                        action('minus', '−', id) +
                            qty +
                            action('plus', '+', id) +
                            action('drop', 'Remove', id),
                    );
                })
                .join('');
            html += state.rigs
                .map(({ ids, key }) => {
                    const list = ids.map(find),
                        bad = list.some((p) => !p) || validate(ordered(list)).length;
                    if (!bad) sum += total(list);
                    return (
                        '<div class="line"><div class="info"><b>Custom PC · ' +
                        (bad ? 'Unavailable' : money(total(list))) +
                        '</b><small>' +
                        names(list) +
                        '</small></div>' +
                        action('editRig', 'Edit', key) +
                        action('dropRig', 'Remove', key) +
                        '</div>'
                    );
                })
                .join('');
            if (html) html += '<h2>Available subtotal · ' + money(sum) + '</h2>';
        }
        if (view === 'saved') {
            html = saved
                .map(
                    (b) =>
                        '<div class="line"><div class="info"><b>On this device</b><small>' +
                        names(b.ids.map(find)) +
                        '</small></div>' +
                        action('load', 'Open', b.reference) +
                        action('delete', 'Delete', b.reference) +
                        (state.account ? action('import', 'Import to account', b.reference) : '') +
                        '</div>',
                )
                .join('');
            html += state.records
                .map(
                    (b) =>
                        '<div class="line"><div class="info"><b>' +
                        esc(b.kind) +
                        ' #' +
                        b.id +
                        ' · ' +
                        esc(b.status) +
                        ' · ' +
                        money(b.total) +
                        '</b><small>' +
                        names(b.parts) +
                        '</small></div>' +
                        action('record', 'Open', b.id) +
                        (b.kind === 'quote' ? action('paper', 'Quote', b.id) : '') +
                        '</div>',
                )
                .join('');
        }
        el.innerHTML =
            '<h1>' +
            { cart: 'YOUR CART.', wish: 'WISHLIST.', saved: 'SAVED BUILDS & QUOTES.' }[view] +
            '</h1>' +
            (html || '<p>Nothing here yet.</p>') +
            '<div class="bagActions">' +
            action('catalog', 'Shop parts', '', yellow) +
            action('builder', 'Build a PC') +
            '</div>';
    }
    function ordered(list) {
        return cats.map((c) => list.find((p) => p?.category === c) || null);
    }
    let editing = null;
    function openBuild(list, prev = null, key = null) {
        parts = ordered(list);
        prior = prev;
        editing = key;
        slot = Math.max(0, parts.indexOf(null));
        go('builder');
        if (ids().length !== list.length) notify('Some parts are no longer available.');
    }
    function paper(b, own = true) {
        const expired = Date.parse(b.valid_until) <= Date.now();
        const link = location.origin + '/#quote-' + b.share;
        show(
            '<div id="printBuild"><h2>GENZPC / ' +
                (demo ? 'Build estimate' : 'Quotation') +
                '</h2><p>' +
                esc(b.status) +
                (expired ? ' · Expired' : '') +
                '</p>' +
                b.parts
                    .map(
                        (p) =>
                            '<div class="line">' +
                            esc(p.name) +
                            ' · ' +
                            esc(p.option) +
                            '<strong>' +
                            money(p.price) +
                            '</strong></div>',
                    )
                    .join('') +
                '<h3>' +
                money(b.total) +
                '</h3><p>Indicative pricing through ' +
                esc(new Date(b.valid_until).toLocaleString('en-IN', { timeZone: 'Asia/Kolkata' })) +
                ' IST. Stock is not reserved.</p></div><div class="bagActions">' +
                (demo ? action('print', 'Print / Save PDF') : action('pdf', 'Download PDF', b.share)) +
                (!demo && own ? action('share', 'Copy 24h link', link) : '') +
                (own && b.status === 'verified' && !expired && state.account
                    ? action('approve', 'Approve', b.id) + action('revise', 'Request revision', b.id)
                    : '') +
                '</div>',
        );
    }
    async function commit(next) {
        if (!ready) throw Error('Shopping session unavailable. Refresh to retry.');
        if (demo) {
            localStorage.setItem('preview-bag', JSON.stringify(next));
            state = next;
        } else {
            const { cart, wish, rigs, version } = next;
            state = await api('shopping', { cart, wish, rigs, version });
        }
    }

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-do]');
        if (!btn || busy) return;
        const { do: k, id } = btn.dataset,
            n = Number(id),
            p = find(n);
        const next = structuredClone(state),
            line = next.cart.find((x) => x.id === n),
            b = state.records.find((r) => r.id === n),
            localBuild = saved.find((x) => x.reference === id);
        busy = true;
        try {
            if (['cart', 'wish', 'saved'].includes(k)) {
                view = k;
                go('bag');
            }
            if (['builder', 'catalog'].includes(k)) go(k);
            if (k === 'account') {
                if (demo) notify('Account access requires the Laravel app.');
                else location.href = '/account';
            }
            if (k === 'details') detail(n);
            if (k === 'compare') compare();
            if (k === 'pin') toggle(n);
            if (k === 'slot') slot = n;
            if (k === 'select') {
                parts[slot] = parts[slot]?.id === n ? null : p;
                if (innerWidth <= 800)
                    $('#view-builder').scrollIntoView({
                        behavior: matchMedia('(prefers-reduced-motion: reduce)').matches
                            ? 'instant'
                            : 'smooth',
                    });
            }
            if (k === 'reset') {
                parts.fill(null);
                slot = 0;
                prior = null;
                editing = null;
            }
            if (k === 'save' && ids().length) {
                const reference = uuid();
                if (state.account) {
                    await api('builds', { reference, ids: ids(), kind: 'build' });
                    state = await api('shopping');
                } else await local('save', { reference, ids: ids() });
                notify('Build saved.');
            }
            if (k === 'save' && !ids().length) notify('Select a part first.');
            if (k === 'load') openBuild(localBuild.ids.map(find));
            if (k === 'delete') await local('delete', localBuild);
            if (k === 'import') {
                await api('builds', { ...localBuild, kind: 'build' });
                state = await api('shopping');
                await local('delete', localBuild);
            }
            if (k === 'record')
                openBuild(
                    b.parts.map((p) => find(p.id)),
                    b.kind === 'quote' && !['approved', 'revised'].includes(b.status) ? b.id : null,
                );
            if (k === 'rig' || k === 'quote') {
                if (ids().length !== 8 || validate(parts).length) throw Error('Check your parts first.');
                if (k === 'rig') {
                    next.rigs = next.rigs.filter((r) => r.key !== editing);
                    next.rigs.push({ key: editing || uuid(), ids: ids() });
                    await commit(next);
                    editing = null;
                    view = 'cart';
                    go('bag');
                } else {
                    const q = demo
                        ? {
                              status: 'Offline estimate',
                              parts,
                              total: total(parts),
                              valid_until: new Date().toISOString().slice(0, 10) + 'T18:29:59Z',
                          }
                        : await api('builds', {
                              kind: 'quote',
                              ids: ids(),
                              reference: uuid(),
                              previous_id: prior,
                          });
                    prior = null;
                    if (!demo) state = await api('shopping');
                    paper(q);
                }
            }
            if (k === 'paper') paper(b);
            if (k === 'share') {
                await navigator.clipboard.writeText(id);
                btn.textContent = 'Copied';
            }
            if (k === 'pdf') location.href = '/quotes/' + id + '/pdf';
            if (k === 'print') window.print();
            if (k === 'approve' || k === 'revise') {
                await api('builds/' + n + '/decision', {
                    status: k === 'approve' ? 'approved' : 'revision requested',
                });
                state = await api('shopping');
                modal.close();
                if (k === 'revise')
                    openBuild(
                        b.parts.map((p) => find(p.id)),
                        b.id,
                    );
            }
            if (k === 'editRig') openBuild(next.rigs.find((r) => r.key === id).ids.map(find), null, id);
            if (k === 'dropRig') {
                next.rigs = next.rigs.filter((r) => r.key !== id);
                await commit(next);
            }
            if (k === 'heart') {
                next.wish = next.wish.includes(n) ? next.wish.filter((v) => v !== n) : [...next.wish, n];
                await commit(next);
            }
            if (['add', 'plus', 'minus', 'drop'].includes(k)) {
                if (k === 'drop' || (k === 'minus' && line.qty === 1))
                    next.cart = next.cart.filter((x) => x.id !== n);
                else if (k === 'minus') line.qty--;
                else if (p?.purchasable) {
                    if (line) line.qty = Math.min(99, line.qty + 1);
                    else next.cart.push({ id: n, qty: 1 });
                } else throw Error('Unavailable.');
                await commit(next);
                if (k === 'add') {
                    modal.close();
                    notify('Added to cart');
                }
            }
        } catch (error) {
            notify(error.message);
            if (!demo && ready) state = await api('shopping').catch(() => state);
        } finally {
            busy = false;
            nav();
            paint();
            bag();
        }
    });
    function refresh() {
        if ($('#view-builder').classList.contains('active') && !window.THREE) {
            if (!$('#threeLib')) {
                const lib = document.createElement('script');
                lib.id = 'threeLib';
                lib.src = new URL(
                    'three.min.js',
                    document.querySelector('script[src$="/home/build.js"]').src,
                );
                lib.onload = paint;
                lib.onerror = paint;
                document.head.append(lib);
            }
        } else paint();
        nav();
        bag();
    }
    document.addEventListener('page-change', refresh);
    if (demo) {
        try {
            state = JSON.parse(localStorage.getItem('preview-bag')) || state;
        } catch {}
    } else
        api('shopping')
            .then((data) => {
                state = data;
                ready = true;
                refresh();
            })
            .catch(() => notify('Shopping session unavailable.'));
    local('read')
        .then(bag)
        .catch(() => notify('Device storage unavailable.'));
    if (!demo && /^#quote-[a-f0-9-]{36}$/.test(location.hash))
        api('quotes/' + location.hash.slice(7))
            .then((q) => paper(q, false))
            .catch((e) => notify(e.message));
    refresh();
})();
