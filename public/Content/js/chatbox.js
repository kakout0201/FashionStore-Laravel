(function () {
    const panel = document.getElementById('chatPanel');
    if (!panel) return;

    const $ = (id) => document.getElementById(id);
    const toggle = $('chatToggle'), log = $('chatLog'), status = $('chatStatus'), form = $('chatForm'), input = $('chatInput'), send = $('chatSend');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const KEY = 'chat:' + panel.dataset.owner;
    const WELCOME = 'Chào bạn! Mình có thể tìm sản phẩm, xem đánh giá, kiểm tra mã giảm giá và tra đơn hàng của bạn.';
    const DOWN = 'Trợ lý đang tạm nghỉ. Bạn vẫn có thể xem và mua hàng như bình thường.';
    let turns = [], request = null;

    // Lịch sử nằm trong tab này, tách theo tài khoản để người đăng nhập sau không thấy đơn của người trước.
    Object.keys(sessionStorage).filter((k) => k.startsWith('chat:') && k !== KEY).forEach((k) => sessionStorage.removeItem(k));
    try { turns = JSON.parse(sessionStorage.getItem(KEY)) || []; } catch (e) { turns = []; }

    const save = () => sessionStorage.setItem(KEY, JSON.stringify(turns.slice(-20)));

    // Lời của AI luôn hiện bằng textContent, không bao giờ là HTML.
    function bubble(role, text) {
        const el = document.createElement('div');
        el.className = 'chat-msg chat-msg--' + role;
        el.textContent = text;
        log.append(el);
        log.scrollTop = log.scrollHeight;
        return el;
    }

    function link(url, text) {
        const a = document.createElement('a');
        a.className = 'chat-link chat-link--block';
        a.href = url;
        a.textContent = text;
        log.append(a);
        log.scrollTop = log.scrollHeight;
    }

    async function cards(ids) {
        const box = document.createElement('div');
        const answer = log.lastElementChild;
        log.append(box);
        const res = await fetch(panel.dataset.productsUrl + '?ids=' + ids.join(','));
        if (res.ok) box.innerHTML = await res.text(); // HTML do Blade dựng từ DB
        // Giữ câu trả lời trong tầm nhìn thay vì cuộn hết xuống cuối thẻ.
        log.scrollTop = answer.offsetTop - log.offsetTop - 16;
    }

    function render() {
        log.replaceChildren();
        bubble('assistant', WELCOME);
        turns.forEach((t) => { bubble(t.role, t.text); if (t.ids) cards(t.ids); });
    }

    function open(show) {
        panel.hidden = !show;
        toggle.setAttribute('aria-expanded', String(show));
        if (show) { if (!log.childElementCount) render(); input.focus(); } else { toggle.focus(); }
    }

    async function ask(message) {
        const history = turns.slice(-6).map(({ role, text }) => ({ role, text: text.slice(0, 1000) }));
        const answer = { role: 'assistant', text: '' };
        let el = null, failed = false, finished = false;
        bubble('user', message);
        status.textContent = 'Đang trả lời...';
        request = new AbortController();

        const on = {
            status: (d) => { status.textContent = d.text; },
            delta: (d) => { el = el || bubble('assistant', ''); answer.text += d.text; el.textContent = answer.text; log.scrollTop = log.scrollHeight; },
            products: (d) => { answer.ids = d.ids; cards(d.ids); },
            login: () => link(panel.dataset.loginUrl, 'Đăng nhập'),
            error: (d) => { failed = true; bubble('assistant', d.text); link(panel.dataset.shopUrl, 'Xem tất cả sản phẩm'); },
            done: () => { finished = true; },
        };

        try {
            const res = await fetch(panel.dataset.streamUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ message, history }),
                signal: request.signal,
            });
            if (!res.ok) {
                const data = await res.json().catch(() => ({}));
                on.error({ text: res.status === 419 ? 'Phiên đã hết hạn. Vui lòng tải lại trang.' : (res.status === 429 && data.message) || DOWN });
                return;
            }
            const reader = res.body.pipeThrough(new TextDecoderStream()).getReader();
            for (let buffer = '', part; !(part = await reader.read()).done;) {
                buffer += part.value;
                const events = buffer.split('\n\n');
                buffer = events.pop();
                for (const raw of events) {
                    const name = /^event: (.*)$/m.exec(raw), data = /^data: (.*)$/m.exec(raw);
                    if (name && data && on[name[1]]) on[name[1]](JSON.parse(data[1]));
                }
            }
            if (!finished && !failed) on.error({ text: 'Câu trả lời bị ngắt giữa chừng. Bạn thử gửi lại nhé.' });
        } catch (e) {
            if (e.name !== 'AbortError') on.error({ text: DOWN });
        } finally {
            status.textContent = '';
            // Lượt lỗi không vào lịch sử, để câu sau không dựa trên câu trả lời dở.
            if (!failed && finished && answer.text) { turns.push({ role: 'user', text: message }, answer); save(); }
        }
    }

    toggle.addEventListener('click', () => open(panel.hidden));
    $('chatClose').addEventListener('click', () => open(false));
    panel.addEventListener('keydown', (e) => { if (e.key === 'Escape') open(false); });
    $('chatClear').addEventListener('click', () => { if (request) request.abort(); turns = []; save(); render(); input.focus(); });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const message = input.value.trim();
        if (!message || send.disabled) return;
        input.value = '';
        send.disabled = true;
        await ask(message);
        send.disabled = false;
        input.focus();
    });

    log.addEventListener('submit', async (e) => {
        e.preventDefault();
        const button = e.target.querySelector('button');
        const data = new FormData(e.target);
        const [color, size] = data.get('Variant').split('-');
        data.set('ColorId', color);
        data.set('SizeId', size);
        button.disabled = true;
        try {
            const res = await fetch(panel.dataset.cartUrl, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: data });
            const body = await res.json();
            status.textContent = body.message;
            if (res.ok) updateBadge(body.cartCount);
        } catch (err) {
            status.textContent = 'Chưa thêm được vào giỏ. Vui lòng thử lại.';
        }
        button.disabled = false;
    });

    function updateBadge(count) {
        const icon = document.querySelector('.cart-icon');
        let badge = icon.querySelector('.badge');
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger';
            badge.style.fontSize = '10px';
            icon.append(badge);
        }
        badge.textContent = count;
    }
})();
