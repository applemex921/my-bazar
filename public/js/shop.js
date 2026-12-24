(() => {
    'use strict';
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
    const token = $('meta[name=csrf-token]').content;
    const base = new URL($('#drawer-cart').dataset.url);
    const words = JSON.parse($('#words').textContent);
    /** A word the admin may have changed. :n and other holders are filled from the values. */
    const t = (word, values = {}) => Object.entries(values).reduce((text, [name, value]) => text.replaceAll(`:${name}`, value), words[word] ?? word);
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const taka = (amount) => '৳' + Number(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    /* ---------- messages ---------- */
    const toasts = $('.toasts');
    const fade = (toast) => setTimeout(() => toast.remove(), toast.textContent.length > 60 ? 12000 : 4000);
    $$('.toast', toasts).forEach(fade);
    function toast(message, good = true) {
        const box = document.createElement('div');
        box.className = 'toast ' + (good ? 'good' : 'bad');
        box.append($('#icons').content.querySelector(`[data-name=${good ? 'good' : 'bad'}]`).firstElementChild.cloneNode(true));
        const text = document.createElement('span');
        text.textContent = message;
        box.append(text);
        $$('.toast', toasts).slice(2).forEach((old) => old.remove());
        toasts.append(box);
        fade(box);
    }

    async function send(url, method = 'GET', data = null) {
        const options = { method, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' } };
        if (data instanceof FormData) options.body = data;
        else if (data) { options.body = JSON.stringify(data); options.headers['Content-Type'] = 'application/json'; }
        try {
            const response = await fetch(url, options);
            const body = response.status === 204 ? {} : await response.json().catch(() => ({}));
            if (response.status === 419) body.message = t('This page is old. Please refresh it and try again.');
            if (response.status === 429) body.message = t('Too many tries. Please wait a minute.');
            if (response.status >= 500) body.message = t('Something went wrong. Please try again.');
            return { ok: response.ok, status: response.status, body };
        } catch {
            return { ok: false, status: 0, body: { message: t('No connection. Please check your internet.') } };
        }
    }

    /* ---------- drawers ---------- */
    const shade = $('.shade');
    let opener = null;
    function openDrawer(name) {
        closeDrawers(false);
        const drawer = $('#drawer-' + name);
        opener = document.activeElement;
        drawer.classList.add('open');
        drawer.inert = false;
        shade.hidden = false;
        document.documentElement.style.overflow = 'hidden';
        document.documentElement.classList.toggle('side-open', name === 'side');
        if (name === 'cart') loadCart();
        setTimeout(() => $('[data-close]', drawer)?.focus({ preventScroll: true }), 50);
    }
    function closeDrawers(focus = true) {
        $$('.drawer.open').forEach((drawer) => { drawer.classList.remove('open'); drawer.inert = true; });
        $('.filters.open')?.classList.remove('open');
        shade.hidden = true;
        document.documentElement.classList.remove('side-open');
        $('.top').classList.remove('finding');
        document.documentElement.style.overflow = '';
        if (focus) opener?.focus({ preventScroll: true });
    }
    shade.addEventListener('click', () => closeDrawers());
    addEventListener('keydown', (event) => event.key === 'Escape' && closeDrawers());

    /* ---------- cart ---------- */
    const cartBody = $('#drawer-cart .drawer-body');
    let queue = Promise.resolve();
    const district = () => $('#checkout [name=district]')?.value || '';
    const withDistrict = (url) => { const u = new URL(url); if (district()) u.searchParams.set('district', district()); return u; };
    function paint(body) {
        if (!body.summary) return;
        $$('[data-cart-count],[data-cart-lines]').forEach((el) => { el.textContent = body.summary.count; });
        $$('[data-cart-total]').forEach((el) => { el.textContent = taka(body.summary.subtotal); });
        const scroll = $('.lines', cartBody)?.scrollTop || 0;
        cartBody.innerHTML = body.drawer;
        $('.lines', cartBody).scrollTop = scroll;
        document.body.dataset.cart = JSON.stringify(body.quantities);
        $$('.buy').forEach(markBuy);
        document.dispatchEvent(new CustomEvent('cart', { detail: body }));
    }
    function markBuy(box) {
        const quantity = JSON.parse(document.body.dataset.cart || '{}')[box.dataset.product];
        box.toggleAttribute('data-has', !!quantity);
        $('input', box).value = quantity || 1;
    }
    function change(product, quantity, mode = 'set', quiet = false) {
        cartBody.classList.add('wait');
        queue = queue.then(async () => {
            const { ok, body } = await send(withDistrict(base), 'POST', { product_id: +product, quantity, mode });
            paint(body);
            cartBody.classList.remove('wait');
            const short = /left in stock|out of stock/i.test(body.message || '');
            if (ok && !short && !quiet && quantity > 0) pop();
            if (!ok || short || !quiet) toast(body.message || t('Please try again'), ok && !short);
            return ok;
        });
        return queue;
    }
    /** On phones a cart shows for a moment in the middle of the screen. */
    const added = $('.cart-pop');
    let popTimer;
    function pop() {
        if (!added) return;
        clearTimeout(popTimer);
        added.hidden = false;
        popTimer = setTimeout(() => { added.hidden = true; }, 1100);
    }
    async function loadCart() {
        const { body } = await send(withDistrict(base));
        paint(body);
    }

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('button,a');
        if (!button) return;
        const data = button.dataset;
        if (data.open) return openDrawer(data.open);
        if ('find' in data) { $('.top').classList.add('finding'); shade.hidden = false; $('.search input').focus(); return; }
        if ('close' in data) return closeDrawers();
        if (data.add) { button.classList.add('busy'); await change(data.add, 1, 'add'); button.classList.remove('busy'); return; }
        if (data.buy) {
            button.classList.add('busy');
            const quantity = +($('#quantity')?.value || 1);
            const has = JSON.parse(document.body.dataset.cart || '{}')[data.buy];
            const ok = data.exact !== undefined ? await change(data.buy, quantity, 'set', true) : (has ? true : await change(data.buy, 1, 'add', true));
            if (ok) location.href = document.body.dataset.checkout || new URL('checkout', base.href.replace(/cart$/, '')).href;
            else button.classList.remove('busy');
            return;
        }
        const buy = button.closest('.buy');
        if (buy && button.classList.contains('add')) { button.classList.add('busy'); await change(buy.dataset.product, 1); button.classList.remove('busy'); return; }
        const line = button.closest('[data-line]');
        if ('remove' in data && line) return change(line.dataset.line, 0);
        if (data.step && line) return change(line.dataset.line, Math.max(0, +$('.mini i', line).textContent + +data.step), 'set', true);
        if (data.step && buy) return change(buy.dataset.product, Math.max(0, +$('input', buy).value + +data.step), 'set', true);
        if (data.also) { const row = $('.also-row', cartBody); return row.scrollBy({ left: data.also * row.clientWidth * 0.85, behavior: 'smooth' }); }
        if (data.more) return loadMore(button);
        if ('read' in data) { button.previousElementSibling.classList.toggle('clamp'); button.textContent = button.textContent === t('Read More') ? t('Read Less') : t('Read More'); return; }
        if (data.wish) return wish(button);
        if (data.copy) return copy(button);
        if (button.classList.contains('eye')) { const input = $('input', button.parentElement); input.type = input.type === 'password' ? 'text' : 'password'; button.classList.toggle('on'); return; }
        if (button.classList.contains('filter-open')) { $('.filters').classList.add('open'); shade.hidden = false; document.documentElement.classList.add('side-open'); document.documentElement.style.overflow = 'hidden'; return; }
        if (button.classList.contains('filter-close')) return closeDrawers(false);
    });
    document.addEventListener('change', (event) => {
        const buy = event.target.closest('.buy');
        if (buy) change(buy.dataset.product, Math.min(99, Math.max(0, parseInt(event.target.value, 10) || 0)), 'set', true);
    });

    async function wish(button) {
        const { ok, status, body } = await send(button.dataset.wish, 'POST');
        if (status === 401) { location.href = button.dataset.login; return; }
        toast(body.message || t('Please try again'), ok);
        if (ok) button.classList.toggle('on', body.added);
    }
    async function copy(button) {
        try { await navigator.clipboard.writeText(button.dataset.copy); }
        catch { const area = document.createElement('textarea'); area.value = button.dataset.copy; document.body.append(area); area.select(); document.execCommand('copy'); area.remove(); }
        toast(t('Copied'));
    }
    async function loadMore(button) {
        const page = +(button.dataset.page || 1) + 1;
        button.disabled = true;
        const { ok, body } = await send(button.dataset.more + '?page=' + page);
        button.disabled = false;
        if (!ok) return toast(body.message || t('Please try again'), false);
        $('#just').insertAdjacentHTML('beforeend', body.html);
        button.dataset.page = page;
        if (!body.more) button.remove();
    }

    /* ---------- search ---------- */
    const search = $('[data-search]');
    if (search) {
        const input = $('input', search), box = $('.suggest', search);
        let timer, last = '';
        const ask = async () => {
            const text = input.value.trim();
            last = text;
            if (text.length < 2) { box.hidden = true; return; }
            const { ok, body } = await send(search.dataset.search + '?q=' + encodeURIComponent(text));
            if (ok && last === text) { box.innerHTML = body.html; box.hidden = false; }
        };
        input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(ask, 220); });
        input.addEventListener('focus', () => { if (box.innerHTML && input.value.trim().length > 1) box.hidden = false; });
        input.addEventListener('keydown', (event) => {
            const links = $$('a', box);
            if (box.hidden || !links.length || !['ArrowDown', 'ArrowUp', 'Enter'].includes(event.key)) return;
            const at = links.findIndex((link) => link.classList.contains('on'));
            if (event.key === 'Enter') { if (at >= 0) { event.preventDefault(); links[at].click(); } return; }
            event.preventDefault();
            links[at]?.classList.remove('on');
            const next = links[(at + (event.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length];
            next.classList.add('on');
            next.scrollIntoView({ block: 'nearest' });
        });
        document.addEventListener('click', (event) => { if (!search.contains(event.target)) box.hidden = true; });
        search.addEventListener('submit', (event) => { if (!input.value.trim()) { event.preventDefault(); input.focus(); } });
    }

    /* ---------- moving parts ---------- */
    function auto(element, time, step) {
        if (calm || !time) return;
        let over = false;
        element.addEventListener('pointerenter', () => { over = true; });
        element.addEventListener('pointerleave', () => { over = false; });
        element.addEventListener('focusin', () => { over = true; });
        element.addEventListener('focusout', () => { over = false; });
        let seen = false;
        new IntersectionObserver((entries) => { seen = entries[0].isIntersecting; }, { threshold: .4 }).observe(element);
        setInterval(() => { if (!over && seen && !document.hidden) step(); }, time);
    }
    $$('[data-slider]').forEach((slider) => {
        const slides = $$('a', slider), dots = $$('.slide-dots button', slider);
        let at = 0;
        const go = (to) => {
            at = (to + slides.length) % slides.length;
            slides.forEach((slide, i) => { slide.classList.toggle('on', i === at); slide.tabIndex = i === at ? 0 : -1; });
            dots.forEach((dot, i) => dot.classList.toggle('on', i === at));
        };
        go(0);
        $('.prev', slider).onclick = () => go(at - 1);
        $('.next', slider).onclick = () => go(at + 1);
        dots.forEach((dot, i) => { dot.onclick = () => go(i); });
        let start = null;
        slider.addEventListener('touchstart', (event) => { start = event.touches[0].clientX; }, { passive: true });
        slider.addEventListener('touchend', (event) => { const move = event.changedTouches[0].clientX - start; if (Math.abs(move) > 40) go(at + (move < 0 ? 1 : -1)); });
        auto(slider, 5000, () => go(at + 1));
    });
    $$('[data-carousel]').forEach((carousel) => {
        const track = $('.track', carousel), items = [...track.children];
        if (!items.length) return;
        const size = () => items[0].offsetWidth + parseFloat(getComputedStyle(track).columnGap || 0);
        const visible = () => Math.max(1, Math.round((track.clientWidth + 1) / size()));
        const at = () => Math.round(track.scrollLeft / size());
        const end = () => track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
        const go = (to) => track.scrollTo({ left: to * size(), behavior: calm ? 'auto' : 'smooth' });
        const step = (by) => (by > 0 && end() ? go(0) : by < 0 && track.scrollLeft < 4 ? go(items.length) : go(at() + by));
        $('.round.prev', carousel)?.addEventListener('click', () => step(-1));
        $('.round.next', carousel)?.addEventListener('click', () => step(1));
        const back = $('.round.prev', carousel);
        if (back) { const edge = () => back.classList.toggle('edge', track.scrollLeft < 4); edge(); track.addEventListener('scroll', edge, { passive: true }); }
        if (carousel.hasAttribute('data-dots')) {
            const dots = document.createElement('div');
            dots.className = 'dots';
            carousel.append(dots);
            const mark = () => { const page = end() ? dots.children.length - 1 : Math.floor((at() + .01) / visible()); [...dots.children].forEach((dot, i) => dot.classList.toggle('on', i === page)); };
            const build = () => {
                const pages = Math.ceil(items.length / visible());
                dots.replaceChildren(...(pages > 1 ? Array.from({ length: pages }, (_, i) => {
                    const dot = document.createElement('button');
                    dot.ariaLabel = t('Show group') + ' ' + (i + 1);
                    dot.onclick = () => go(i * visible());
                    return dot;
                }) : []));
                mark();
            };
            build();
            new ResizeObserver(build).observe(track);
            track.addEventListener('scroll', mark, { passive: true });
        }
        auto(carousel, +carousel.dataset.auto, () => step(1));
    });

    /* ---------- filters ---------- */
    const listing = $('[data-listing]');
    if (listing) {
        const range = $('.range', listing);
        if (range) {
            const [low, high] = $$('input', range), max = +range.dataset.max;
            const draw = () => {
                $('b', range).style.cssText = `left:${low.value / max * 100}%;right:${100 - high.value / max * 100}%`;
                $('[data-low]', range).textContent = (+low.value).toLocaleString('en-US');
                $('[data-high]', range).textContent = (+high.value).toLocaleString('en-US');
            };
            [low, high].forEach((input) => input.addEventListener('input', () => {
                if (+low.value > +high.value) input.value = input === low ? high.value : low.value;
                low.style.zIndex = +low.value > max * .9 ? 2 : '';
                draw();
            }));
            draw();
        }
        const submit = () => {
            const data = new FormData(listing);
            $$('.range input', listing).forEach((input) => {
                data.delete(input.dataset.name);
                if (input.dataset.name === 'min' ? +input.value > 0 : +input.value < +input.max) data.set(input.dataset.name, input.value);
            });
            const query = new URLSearchParams([...data].filter(([key, value]) => value !== '' && !(key === 'show' && value === 'all') && !(key === 'sort' && value === 'default')));
            $('.results', listing).classList.add('wait');
            location.href = listing.action + (query.size ? '?' + query : '');
        };
        listing.addEventListener('change', (event) => { if (!event.target.closest('.buy')) submit(); });
        listing.addEventListener('submit', (event) => { event.preventDefault(); if (!document.activeElement?.closest('.buy')) submit(); });
        $$('.buy button, .card button', listing).forEach((button) => { button.type = 'button'; });
    }

    /* ---------- product page ---------- */
    const big = $('.big-image');
    if (big) {
        const image = $('img', big), thumbs = $$('.thumb'), rail = $('.thumbs>div');
        thumbs.forEach((thumb) => thumb.addEventListener('click', () => { thumbs.forEach((t) => t.classList.toggle('on', t === thumb)); image.src = $('img', thumb).src; }));
        $$('.thumbs>button').forEach((button, i) => button.addEventListener('click', () => {
            const at = thumbs.findIndex((t) => t.classList.contains('on'));
            const next = thumbs[(at + (i ? 1 : -1) + thumbs.length) % thumbs.length];
            next.click();
            rail.scrollTo({ top: next.offsetTop - rail.offsetTop - 90, behavior: 'smooth' });
        }));
        if (matchMedia('(hover: hover)').matches) {
            big.addEventListener('pointermove', (event) => { const box = big.getBoundingClientRect(); image.style.transformOrigin = `${(event.clientX - box.left) / box.width * 100}% ${(event.clientY - box.top) / box.height * 100}%`; image.style.transform = 'scale(2)'; });
            big.addEventListener('pointerleave', () => { image.style.transform = ''; });
        }
        const quantity = $('#quantity');
        $$('.counter button').forEach((button) => button.addEventListener('click', () => { quantity.value = Math.min(+quantity.max, Math.max(1, (+quantity.value || 1) + +button.dataset.by)); }));
        quantity?.addEventListener('change', () => { quantity.value = Math.min(+quantity.max, Math.max(1, parseInt(quantity.value, 10) || 1)); });
        $('[data-put]')?.addEventListener('click', async (event) => { const button = event.currentTarget; button.classList.add('busy'); await change(button.dataset.put, +quantity.value, 'add'); button.classList.remove('busy'); });
        const heads = $$('.tab-heads button');
        heads.forEach((head, i) => head.addEventListener('click', () => { heads.forEach((h, j) => { h.classList.toggle('on', i === j); h.setAttribute('aria-selected', i === j); }); $$('.tab').forEach((tab, j) => { tab.hidden = i !== j; }); }));
        $$('[data-reviews]').forEach((link) => link.addEventListener('click', () => heads[1].click()));
        if (location.hash === '#reviews') heads[1].click();
    }
    $$('.drop').forEach((drop) => {
        const input = $('input', drop), view = $('span', drop), max = +input.dataset.max || 1;
        const show = () => {
            if (input.files.length > max) { toast(max > 1 ? t('Please choose up to :n pictures', { n: max }) : t('Please choose one file'), false); const few = new DataTransfer(); [...input.files].slice(0, max).forEach((file) => few.items.add(file)); input.files = few.files; }
            view.replaceChildren(...[...input.files].map((file) => { if (!file.type.startsWith('image/')) return Object.assign(document.createElement('b'), { textContent: file.name }); const img = new Image(); img.src = URL.createObjectURL(file); return img; }));
        };
        input.addEventListener('change', show);
        ['dragover', 'dragleave', 'drop'].forEach((name) => drop.addEventListener(name, (event) => { event.preventDefault(); drop.classList.toggle('over', name === 'dragover'); if (name === 'drop') { input.files = event.dataTransfer.files; show(); } }));
    });

    /* ---------- district and thana lists ---------- */
    const places = $('#places') ? JSON.parse($('#places').textContent) : null;
    function picker(box) {
        const field = $('input[type=hidden]', box), button = $('.pick-button', box), blank = button.dataset.blank;
        const list = document.createElement('div');
        list.className = 'pick-list';
        list.hidden = true;
        list.innerHTML = '<input type="text" placeholder="Type to search..." aria-label="Search the list" autocomplete="off"><ul role="listbox"></ul>';
        box.append(list);
        const search = $('input', list), ul = $('ul', list);
        let options = [];
        const draw = () => {
            const text = search.value.trim().toLowerCase();
            const rows = options.filter((name) => name.toLowerCase().includes(text));
            ul.replaceChildren(...(rows.length ? rows.map((name) => { const li = document.createElement('li'); li.textContent = name; li.setAttribute('role', 'option'); li.classList.toggle('on', name === field.value); li.onclick = () => set(name); return li; }) : [Object.assign(document.createElement('p'), { textContent: t('Nothing found') })]));
        };
        const close = () => { list.hidden = true; button.setAttribute('aria-expanded', 'false'); };
        const set = (name, tell = true) => {
            field.value = name;
            $('span', button).textContent = name || blank;
            button.classList.toggle('blank', !name);
            close();
            if (tell) { field.dispatchEvent(new Event('change', { bubbles: true })); button.focus(); }
        };
        button.addEventListener('click', () => {
            const open = list.hidden;
            $$('.pick-list').forEach((other) => { other.hidden = true; });
            if (!open) return close();
            if (!options.length) return toast(t('Please select your district first'), false);
            search.value = '';
            draw();
            list.hidden = false;
            button.setAttribute('aria-expanded', 'true');
            search.focus();
            $('.on', ul)?.scrollIntoView({ block: 'nearest' });
        });
        search.addEventListener('input', draw);
        search.addEventListener('keydown', (event) => {
            const rows = $$('li', ul), at = rows.findIndex((row) => row.classList.contains('on'));
            if (event.key === 'Enter') { event.preventDefault(); (rows[at] && search.value === '' ? rows[at] : rows.find((row) => row.classList.contains('on')) || rows[0])?.click(); }
            if (event.key === 'Escape') { event.stopPropagation(); close(); button.focus(); }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); rows[at]?.classList.remove('on'); const next = rows[(at + (event.key === 'ArrowDown' ? 1 : -1) + rows.length) % rows.length]; next?.classList.add('on'); next?.scrollIntoView({ block: 'nearest' }); }
        });
        document.addEventListener('click', (event) => { if (!box.contains(event.target)) close(); });
        set(field.value, false);
        return { set, options: (rows) => { options = rows; } };
    }
    $$('[data-places]').forEach((group) => {
        const [first, second] = $$('.pick', group).map(picker);
        first.options(Object.keys(places));
        const field = $('.pick input[type=hidden]', group);
        const fill = () => second?.options(places[field.value] || []);
        fill();
        field.addEventListener('change', () => { second?.set('', false); fill(); });
    });

    /* ---------- checkout ---------- */
    const checkout = $('#checkout');
    if (checkout) {
        const field = (name) => checkout.elements[name];
        const total = $('[data-sum=total]');
        const money = (amount) => Number(amount).toFixed(2) + 'BDT';
        let summary = JSON.parse(checkout.dataset.summary);
        const method = () => $('[name=payment_method]:checked', checkout)?.value;
        const draw = () => {
            $('[data-sum=subtotal]').textContent = money(summary.subtotal);
            $('[data-sum=shipping]').textContent = money(summary.shipping);
            $('[data-sum=discount]').textContent = '-' + money(summary.discount);
            $('.sums .less').hidden = !summary.discount;
            $('.sums .less span').textContent = t('Discount') + (summary.coupon ? ` (${summary.coupon})` : '');
            total.textContent = money(summary.total);
            $('[data-coupon-on]').hidden = !summary.coupon;
            $('[data-coupon-off]').hidden = !!summary.coupon;
            if (summary.coupon) $('[data-coupon-on] b').textContent = summary.coupon;
            const cod = method() === 'cod';
            $('.plan-box').hidden = cod;
            $$('.plans label').forEach((label) => { $('small', label).textContent = money(summary.total * $('input', label).value / 100); });
        };
        const address = () => {
            const parts = [field('address').value.trim(), field('thana').value, field('district').value].filter(Boolean);
            $('.address-now span').textContent = parts.join(', ') || t('Your address will show here as you write it');
        };
        document.addEventListener('cart', ({ detail }) => {
            summary = detail.summary;
            $('.order-lines').innerHTML = detail.review;
            if (!summary.count) location.reload();
            draw();
        });
        field('district').addEventListener('change', loadCart);
        const fixed = (event) => { const box = event.target.closest('.field.wrong'); if (box) { box.classList.remove('wrong'); $('.problem', box)?.remove(); } };
        checkout.addEventListener('input', (event) => { fixed(event); address(); });
        checkout.addEventListener('change', (event) => { fixed(event); address(); draw(); });
        field('bill_other').addEventListener('change', (event) => { $('.billing').hidden = event.target.checked; });
        // Phones have one round box in place of "Same as shipping address".
        $('.round-check', checkout).addEventListener('change', (event) => { field('bill_other').checked = !event.target.checked; field('bill_other').dispatchEvent(new Event('change', { bubbles: true })); });
        const phone = matchMedia('(max-width:900px)').matches;
        if (phone) $('.coupon', checkout).open = true;
        const notes = field('notes');
        const count = () => { $('.count').textContent = notes.value.length + '/90' + (phone ? ' ' + t('characters') : ''); };
        notes.addEventListener('input', count);
        const coupon = async (methodName) => {
            const { ok, body } = await send(withDistrict(checkout.dataset.coupon), methodName, methodName === 'POST' ? { code: $('#coupon-code').value } : null);
            paint(body);
            toast(body.message, ok);
        };
        $('#coupon-apply').addEventListener('click', () => coupon('POST'));
        $('#coupon-code').addEventListener('keydown', (event) => { if (event.key === 'Enter') { event.preventDefault(); coupon('POST'); } });
        $('#coupon-remove').addEventListener('click', () => coupon('DELETE'));
        const wrong = (name, message) => {
            const input = field(name.replace(/^billing\.(.+)$/, 'billing[$1]'));
            const holder = (input?.[0] || input)?.closest?.('.field');
            if (!holder) return null;
            holder.classList.add('wrong');
            const note = document.createElement('small');
            note.className = 'problem';
            note.textContent = message;
            holder.append(note);
            return holder;
        };
        checkout.addEventListener('submit', async (event) => {
            event.preventDefault();
            $$('.problem', checkout).forEach((note) => note.remove());
            $$('.wrong', checkout).forEach((box) => box.classList.remove('wrong'));
            const button = $('.place');
            const label = button.textContent;
            button.disabled = true;
            button.textContent = t('Placing your order...');
            await queue;
            const data = new FormData(checkout);
            if (field('bill_other').checked) data.delete('bill_other'); else data.set('bill_other', '1');
            const { ok, body } = await send(checkout.action, 'POST', data);
            if (ok && body.redirect) { location.href = body.redirect; return; }
            button.disabled = false;
            button.textContent = label;
            const errors = Object.entries(body.errors || {});
            const holders = errors.map(([name, messages]) => wrong(name, messages[0])).filter(Boolean);
            holders[0]?.scrollIntoView({ block: 'center', behavior: 'smooth' });
            toast(errors[0]?.[1][0] || body.message || t('Please try again'), false);
        });
        address();
        count();
        draw();
    }

    /* ---------- location on the map ---------- */
    // Nothing is asked and nothing is sent until the person presses the button, except where the browser already has a yes.
    const locate = $('[data-locate]');
    if (locate) {
        const place = $('.locate-map', locate), text = $('.locate-text', locate), here = $('[data-here]', locate), forget = $('[data-forget]', locate);
        const fields = ['lat', 'lng', 'location_accuracy'].map((name) => $(`[name=${name}]`, locate));
        const save = $('[data-needs-place]');
        const key = locate.dataset.key, first = 'first' in locate.dataset;
        const say = (message, bad = false) => { text.textContent = message; text.classList.toggle('bad', bad); };
        let library = null, pin = null;
        const maps = () => library ??= new Promise((done, fail) => {
            window.shopMapReady = () => done(window.google.maps);
            window.gm_authFailure = () => { library = Promise.reject(new Error('key')); library.catch(() => {}); pin = null; frame(+fields[0].value || 23.78, +fields[1].value || 90.4); };
            const script = document.createElement('script');
            script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&loading=async&callback=shopMapReady`;
            script.onerror = fail;
            document.head.append(script);
        });
        const frame = (lat, lng) => {
            const map = document.createElement('iframe');
            map.className = 'map';
            map.title = t('Map');
            map.src = `https://maps.google.com/maps?q=${lat},${lng}&z=17&output=embed`;
            place.replaceChildren(map);
        };
        async function show(lat, lng) {
            place.hidden = false;
            if (!key) return frame(lat, lng);
            try {
                const google = await maps();
                if (!pin) {
                    const box = document.createElement('div');
                    place.replaceChildren(box);
                    const map = new google.Map(box, { center: { lat, lng }, zoom: 17, streetViewControl: false, mapTypeControl: false });
                    pin = new google.Marker({ map, draggable: true, position: { lat, lng } });
                    const moved = (at) => { pin.setPosition(at); set(at.lat(), at.lng(), ''); };
                    pin.addListener('dragend', (event) => moved(event.latLng));
                    map.addListener('click', (event) => moved(event.latLng));
                }
                pin.setPosition({ lat, lng });
                pin.getMap().panTo({ lat, lng });
                const { results } = await new google.Geocoder().geocode({ location: { lat, lng } });
                const found = results[0]?.formatted_address, address = $('#checkout [name=address]');
                if (found) say(`${found}. ${t('Move the pin if this is not right.')}`);
                if (found && address && !address.value.trim()) { address.value = found.slice(0, 250); address.dispatchEvent(new Event('input', { bubbles: true })); }
            } catch { if (!pin) frame(lat, lng); }
        }
        function set(lat, lng, accuracy) {
            fields[0].value = lat.toFixed(6);
            fields[1].value = lng.toFixed(6);
            fields[2].value = accuracy === '' ? '' : Math.min(1000000, Math.round(accuracy));
            forget.hidden = false;
            if (save) save.disabled = false;
            say(accuracy > 500 ? t('Your place was found, but only to about :n m. Turn on GPS for a better one.', { n: Math.round(accuracy).toLocaleString('en-US') }) : t('Your location is set.'));
            show(+fields[0].value, +fields[1].value);
        }
        function ask(quiet = false) {
            if (!isSecureContext || !navigator.geolocation) return quiet || say(t('Your browser shares a location only on a safe (https) page. You can go on without it.'), true);
            if (!quiet) { here.classList.add('busy'); say(t('Finding you... please press Allow if your browser asks.')); }
            navigator.geolocation.getCurrentPosition(
                ({ coords }) => { here.classList.remove('busy'); set(coords.latitude, coords.longitude, coords.accuracy); },
                (error) => { here.classList.remove('busy'); if (!quiet) say(error.code === 1 ? t('Location is not allowed in your browser. You can go on without it, or allow it in the address bar and try again.') : t('Your location could not be found. Please turn on GPS and try again, or go on without it.'), true); },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 },
            );
        }
        here.addEventListener('click', () => ask());
        forget.addEventListener('click', () => {
            fields.forEach((field) => { field.value = ''; });
            place.hidden = !first;
            forget.hidden = true;
            if (save) save.disabled = true;
            say(t('Removed. Your location will not be sent.'));
        });
        if (key && fields[0].value) show(+fields[0].value, +fields[1].value);
        if (first || fields[0].value) navigator.permissions?.query({ name: 'geolocation' }).then((answer) => { if (answer.state === 'granted') ask(true); }).catch(() => {});
    }

    /* ---------- chat ---------- */
    const chat = $('.chat');
    $('.chat-button', chat).addEventListener('click', () => { const box = $('.chat-box', chat); box.hidden = !box.hidden; chat.classList.toggle('open', !box.hidden); });
    $('.chat-start', chat).addEventListener('click', (event) => { event.currentTarget.hidden = true; $('.chat-form', chat).hidden = false; $('.chat-form input:not([type=hidden])', chat).focus(); });
    $('.chat-form', chat).addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget, button = $('button', form);
        button.disabled = true;
        const { ok, body } = await send(form.action, 'POST', new FormData(form));
        button.disabled = false;
        toast(Object.values(body.errors || {})[0]?.[0] || body.message, ok);
        if (ok) { form.reset(); $('.chat-button', chat).click(); }
    });

    /* ---------- page extras ---------- */
    const up = $('.to-top'), ring = $('circle', up);
    const scrolled = () => { up.hidden = scrollY < 500; document.body.classList.toggle('down', scrollY > 160); ring.setAttribute('stroke-dasharray', `${scrollY / Math.max(1, document.documentElement.scrollHeight - innerHeight) * 100} 100`); };
    addEventListener('scroll', scrolled, { passive: true });
    scrolled();
    up.addEventListener('click', () => scrollTo({ top: 0 }));
    document.addEventListener('submit', (event) => { const text = event.target.dataset?.confirm; if (text && !confirm(text)) event.preventDefault(); });

    // Pages kept by the back button can show an old cart.
    addEventListener('pageshow', (event) => { if (event.persisted || performance.getEntriesByType('navigation')[0]?.type === 'back_forward') loadCart(); });

    // On a phone the account menu slides sideways: bring the open page into view.
    const open = document.querySelector('.acc-side nav a.on');
    if (open) open.parentElement.scrollLeft = open.offsetLeft - 40;

    const visit = document.body.dataset.visit;
    if (visit) {
        let sent = 0;
        const timer = setInterval(() => {
            if (document.hidden) return;
            if (++sent > 120) return clearInterval(timer);
            send(new URL('visit/' + visit, base.href.replace(/cart$/, '')), 'POST');
        }, 15000);
    }
})();
