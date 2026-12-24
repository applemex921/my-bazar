(() => {
    'use strict';
    const pulse = document.currentScript.dataset.pulse;
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
    const token = $('meta[name=csrf-token]').content;

    /* ---------- menu, confirm, ticks ---------- */
    const side = $('.side'), veil = $('.veil');
    const menu = (open) => { side.classList.toggle('open', open); veil.hidden = !open; };
    $('.burger').addEventListener('click', () => menu(true));
    veil.addEventListener('click', () => menu(false));
    const now = $('.side .on');
    if (now && now.offsetTop > side.clientHeight - 80) side.scrollTop = now.offsetTop - 200;
    document.addEventListener('click', (event) => { const me = $('.me'); if (!me.contains(event.target)) me.open = false; });
    document.addEventListener('submit', (event) => {
        const text = event.target.dataset.confirm;
        if (text && !confirm(text)) return event.preventDefault();
        if (event.target.method === 'post') setTimeout(() => $$('button:not([type=button])', event.target).forEach((button) => { button.disabled = true; }));
    });
    addEventListener('pageshow', (event) => { if (event.persisted) $$('button:disabled').forEach((button) => { button.disabled = false; }); });
    $('[data-all]')?.addEventListener('change', (event) => $$('[data-one]').forEach((box) => { box.checked = event.target.checked; }));
    $$('[data-shows]').forEach((box) => box.addEventListener('change', () => { document.getElementById(box.dataset.shows).hidden = !box.checked; }));

    /* ---------- price and stock in the list ---------- */
    $$('[data-quick]').forEach((input) => {
        input.addEventListener('keydown', (event) => { if (event.key === 'Enter') input.blur(); });
        input.addEventListener('change', async () => {
            const response = await fetch(input.dataset.quick, { method: 'PATCH', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ [input.dataset.field]: input.value }) }).catch(() => null);
            if (response?.ok) { input.classList.add('saved'); setTimeout(() => input.classList.remove('saved'), 1500); }
            else { const body = await response?.json().catch(() => null); alert(body?.message || 'Not saved. Please try again.'); }
        });
    });

    /* ---------- pictures, letters, text editor ---------- */
    $$('[data-preview]').forEach((input) => input.addEventListener('change', () => {
        input.parentElement.querySelector('.previews')?.remove();
        const box = document.createElement('div');
        box.className = 'previews';
        [...input.files].forEach((file) => { const img = new Image(); img.src = URL.createObjectURL(file); box.append(img); });
        input.after(box);
    }));
    $$('[data-letters]').forEach((input) => {
        const [min, max] = input.dataset.letters.split('-').map(Number);
        const note = document.createElement('small');
        input.after(note);
        const count = () => { const n = [...input.value].length; note.textContent = `${n} letters (best: ${min} to ${max})`; note.className = 'letters' + (n >= min && n <= max ? ' good' : ''); };
        input.addEventListener('input', count);
        count();
    });
    $$('.editor').forEach((editor) => {
        const write = $('.write', editor), source = $('textarea', editor);
        write.addEventListener('input', () => { source.value = write.innerHTML; });
        write.addEventListener('paste', (event) => {
            event.preventDefault();
            document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
        });
        source.addEventListener('input', () => { write.innerHTML = source.value; });
        $$('[data-do]', editor).forEach((button) => {
            button.addEventListener('mousedown', (event) => event.preventDefault());
            button.addEventListener('click', () => {
                const [command, value] = button.dataset.do.split(':');
                let extra = value;
                if (command === 'createLink') { extra = prompt('Link address', 'https://'); if (!extra) return; }
                write.focus();
                document.execCommand(command, false, extra);
                source.value = write.innerHTML;
            });
        });
        $('[data-html]', editor).addEventListener('click', (event) => { source.hidden = !source.hidden; write.hidden = !source.hidden; event.target.classList.toggle('on', !source.hidden); });
    });

    /* ---------- copy, names of SMS and payment companies ---------- */
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy]');
        if (!button) return;
        event.preventDefault();
        const source = button.dataset.copy.startsWith('#') ? $(button.dataset.copy) : null, text = source ? source.value : button.dataset.copy;
        try { await navigator.clipboard.writeText(text); }
        catch { const area = Object.assign(document.createElement('textarea'), { value: text }); document.body.append(area); area.select(); document.execCommand('copy'); area.remove(); }
        const before = button.innerHTML;
        button.textContent = 'Copied';
        setTimeout(() => { button.innerHTML = before; }, 1600);
    });
    // A wrong box inside a closed part would stop the form without a word.
    document.addEventListener('invalid', (event) => { const part = event.target.closest('details'); if (part) part.open = true; }, true);
    const hostOf = (text) => { try { return new URL(/^https?:/i.test(text) ? text : 'https://' + text).hostname.toLowerCase(); } catch { return ''; } };
    const guess = (host) => { const part = host.split('.').find((word) => !['www', 'api', 'sms', 'portal', 'panel', 'login', 'app', 'com', 'net', 'org', 'bd'].includes(word)) || host; return part.replace(/[-_]/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()); };
    const smsBox = $('[data-sms]');
    if (smsBox) {
        const known = JSON.parse(smsBox.dataset.sms), url = $('[name=sms_url]'), user = $('[name=sms_user]').closest('label'), userTitle = $('span', user).textContent;
        const show = () => {
            const host = hostOf(url.value.trim()), key = Object.keys(known).find((domain) => host === domain || host.endsWith('.' + domain)), found = known[key];
            $('b', smsBox).textContent = found?.name || (host.includes('.') ? guess(host) : 'Paste the API address below');
            smsBox.classList.toggle('good', !!found);
            $('span', user).textContent = found?.user || userTitle;
            user.classList.toggle('faint', !!found && !found.user);
        };
        url.addEventListener('input', show);
        show();
    }
    const finder = $('[data-finder]');
    if (finder) {
        const box = $('[data-url]', finder), name = $('[data-name]', finder), mode = $('[data-mode]', finder), say = $('[data-say]', finder);
        const first = [name.textContent, say.textContent];
        let wait;
        const look = async () => {
            const url = box.value.trim();
            if (!hostOf(url).includes('.')) { name.textContent = first[0]; say.textContent = first[1]; mode.hidden = true; return; }
            const found = await fetch(`${finder.dataset.finder}?url=${encodeURIComponent(url)}`, { headers: { Accept: 'application/json' } }).then((r) => (r.ok ? r.json() : null)).catch(() => null);
            if (!found || url !== box.value.trim()) return;
            name.textContent = found.name;
            mode.hidden = false;
            mode.textContent = found.live ? 'Real money' : 'Sandbox test';
            mode.className = 'pill ' + (found.live ? 'delivered' : 'pending');
            $$('.fold.found').forEach((part) => part.classList.remove('found'));
            if (!found.key) {
                const link = Object.assign(document.createElement('a'), { className: 'b small', textContent: `Set up ${found.name}`, href: `${finder.dataset.custom}?${new URLSearchParams({ api_url: url, name: found.name })}` });
                say.replaceChildren('This shop does not know this company by itself. You can describe it once, with the API document of the company beside you. ', link);
                return;
            }
            const part = $(`#part-${found.key}`);
            part.open = true;
            part.classList.add('found');
            const live = $('[name$=_live]', part), on = $('[name$=_enabled]', part), address = $('[name$=_url]', part);
            if (live) live.checked = found.live;
            if (on) on.checked = true;
            if (address) address.value = url;
            say.textContent = `Write the values from ${found.name} below, then press Save settings.`;
            part.scrollIntoView({ behavior: 'smooth', block: 'center' });
            $('input:not([type=checkbox]):not([name$=_label]):not([name$=_url])', part)?.focus({ preventScroll: true });
        };
        box.addEventListener('input', () => { clearTimeout(wait); wait = setTimeout(look, 350); });
    }

    /* ---------- charts ---------- */
    const COLORS = ['#257de0', '#f47230'];
    const tip = $('.tip');
    function showTip(event, title, rows) {
        tip.replaceChildren(Object.assign(document.createElement('b'), { textContent: title }), ...rows.map(([color, text]) => {
            const row = document.createElement('div');
            if (color) { const dot = document.createElement('i'); dot.style.background = color; row.append(dot); }
            row.append(text);
            return row;
        }));
        tip.hidden = false;
        const left = event.clientX + 16 + tip.offsetWidth > innerWidth ? event.clientX - tip.offsetWidth - 16 : event.clientX + 16;
        tip.style.left = Math.max(6, left) + 'px';
        tip.style.top = Math.max(6, event.clientY - tip.offsetHeight - 12) + 'px';
    }
    $$('[data-tip]').forEach((element) => {
        const [title, value] = element.dataset.tip.split(/: (?=[^:]*$)/);
        element.addEventListener('pointermove', (event) => showTip(event, title, [[COLORS[0], value]]));
        element.addEventListener('pointerleave', () => { tip.hidden = true; });
    });
    const svg = (name, attributes) => { const element = document.createElementNS('http://www.w3.org/2000/svg', name); Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value)); return element; };
    const nice = (max) => { const power = 10 ** Math.floor(Math.log10(max)); return [1.2, 1.6, 2, 2.4, 3.2, 4, 6, 8, 10, 12].map((n) => n * power).find((n) => n >= max && (n >= 100 || n % 4 === 0)); };
    const short = (n) => (n >= 1e7 ? +(n / 1e7).toFixed(1) + 'Cr' : n >= 1e5 ? +(n / 1e5).toFixed(1) + 'L' : n >= 1e3 ? +(n / 1e3).toFixed(1) + 'k' : String(+n.toFixed(1)));
    $$('[data-chart]').forEach((box) => {
        const chart = JSON.parse(box.dataset.chart);
        const money = (n) => (chart.money ? '৳' : '') + n.toLocaleString('en-US');
        const label = (text) => { const date = /^\d{4}-\d\d-\d\d$/.test(text) && new Date(text + 'T00:00'); return date ? date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }) : text; };
        const canvas = document.createElement('div');
        if (chart.series.length > 1) {
            const legend = document.createElement('div');
            legend.className = 'legend';
            chart.series.forEach((series, i) => { const item = document.createElement('span'); const mark = document.createElement('i'); mark.style.background = COLORS[i]; item.append(mark, series.name); legend.append(item); });
            box.append(legend);
        }
        box.append(canvas);
        const all = [...chart.series, ...(chart.extra ? [chart.extra] : [])];
        const table = document.createElement('details');
        table.innerHTML = '<summary>Show as a table</summary><div><table><thead><tr><th></th></tr></thead><tbody></tbody></table></div>';
        all.forEach((series) => $('thead tr', table).append(Object.assign(document.createElement('th'), { className: 'n', textContent: series.name })));
        chart.labels.forEach((text, i) => { const row = $('tbody', table).insertRow(); row.insertCell().textContent = label(text); all.forEach((series) => { const cell = row.insertCell(); cell.className = 'n'; cell.textContent = series === chart.extra ? series.values[i] : money(series.values[i]); }); });
        box.append(table);

        const draw = () => {
            const W = canvas.clientWidth, H = 260, left = 46, right = 12, top = 12, bottom = 28, count = chart.labels.length;
            if (!W) return;
            const top_ = Math.max(...chart.series.flatMap((series) => series.values));
            const max = top_ > 0 ? nice(Math.max(4, top_)) : 4;
            const band = (W - left - right) / count;
            const x = (i) => chart.kind === 'column' ? left + band * (i + .5) : left + (count > 1 ? (W - left - right) * i / (count - 1) : (W - left - right) / 2);
            const y = (n) => top + (H - top - bottom) * (1 - n / max);
            const root = svg('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', 'aria-label': chart.series.map((s) => s.name).join(', ') + ' chart' });
            for (let i = 0; i <= 4; i++) {
                const n = max * i / 4;
                root.append(svg('line', { x1: left, x2: W - right, y1: y(n), y2: y(n), stroke: i ? '#e9edeb' : '#c5cecb' }));
                const text = svg('text', { x: left - 8, y: y(n) + 4, 'text-anchor': 'end' });
                text.textContent = short(n);
                root.append(text);
            }
            const every = Math.ceil(count / Math.max(2, Math.floor((W - left) / 68)));
            chart.labels.forEach((text, i) => {
                if (i % every) return;
                const element = svg('text', { x: x(i), y: H - 8, 'text-anchor': chart.kind === 'line' && i === 0 ? 'start' : (chart.kind === 'line' && i === count - 1 ? 'end' : 'middle') });
                element.textContent = label(text);
                root.append(element);
            });
            const marks = svg('g', {});
            chart.series.forEach((series, s) => {
                if (chart.kind === 'column') {
                    const width = Math.min(24, band - 2);
                    series.values.forEach((value, i) => {
                        if (!value) return;
                        const h = y(0) - y(value), r = Math.min(4, h, width / 2), a = x(i) - width / 2;
                        marks.append(svg('path', { d: `M${a} ${y(0)}V${y(value) + r}q0 ${-r} ${r} ${-r}h${width - 2 * r}q${r} 0 ${r} ${r}V${y(0)}z`, fill: COLORS[s], 'data-i': i }));
                    });
                    return;
                }
                const line = series.values.map((value, i) => `${i ? 'L' : 'M'}${x(i).toFixed(1)} ${y(value).toFixed(1)}`).join('');
                if (chart.series.length === 1) marks.append(svg('path', { d: `${line}L${x(count - 1)} ${y(0)}L${x(0)} ${y(0)}z`, fill: COLORS[s], opacity: .1 }));
                marks.append(svg('path', { d: line, fill: 'none', stroke: COLORS[s], 'stroke-width': 2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }));
                if (count === 1) marks.append(svg('circle', { cx: x(0), cy: y(series.values[0]), r: 4, fill: COLORS[s] }));
            });
            root.append(marks);
            const hover = svg('g', {});
            root.append(hover);
            const area = svg('rect', { x: left, y: top, width: W - left - right, height: H - top - bottom + 8, fill: 'transparent' });
            root.append(area);
            area.addEventListener('pointermove', (event) => {
                const at = event.clientX - root.getBoundingClientRect().left;
                const i = Math.min(count - 1, Math.max(0, chart.kind === 'column' ? Math.floor((at - left) / band) : Math.round((at - left) / (W - left - right) * (count - 1))));
                hover.replaceChildren();
                if (chart.kind === 'line') {
                    hover.append(svg('line', { x1: x(i), x2: x(i), y1: top, y2: y(0), stroke: '#9aa8a3' }));
                    chart.series.forEach((series, s) => hover.append(svg('circle', { cx: x(i), cy: y(series.values[i]), r: 5, fill: COLORS[s], stroke: '#fff', 'stroke-width': 2 })));
                } else $$('path', marks).forEach((bar) => bar.setAttribute('opacity', +bar.dataset.i === i ? 1 : .55));
                showTip(event, label(chart.labels[i]), [...chart.series.map((series, s) => [COLORS[s], `${money(series.values[i])} ${chart.money ? '' : series.name.toLowerCase()}`]), ...(chart.extra ? [[null, `${chart.extra.values[i]} ${chart.extra.name.toLowerCase()}`]] : [])]);
            });
            area.addEventListener('pointerleave', () => { hover.replaceChildren(); $$('path', marks).forEach((bar) => chart.kind === 'column' && bar.setAttribute('opacity', 1)); tip.hidden = true; });
            canvas.replaceChildren(root);
        };
        new ResizeObserver(draw).observe(canvas);
    });

    /* ---------- new orders ---------- */
    let last = null;
    const alertBox = $('.alert-new');
    $('button', alertBox).addEventListener('click', () => { alertBox.hidden = true; });
    const ask = async () => {
        const data = await fetch(pulse, { headers: { Accept: 'application/json' } }).then((r) => (r.ok ? r.json() : null)).catch(() => null);
        if (!data) return;
        $$('[data-count]').forEach((badge) => { badge.textContent = data[badge.dataset.count]; badge.hidden = !data[badge.dataset.count]; });
        if (last !== null && data.last > last) { alertBox.hidden = false; document.title = '(New order) ' + document.title.replace('(New order) ', ''); }
        last = data.last;
    };
    ask();
    setInterval(ask, 45000);
})();
