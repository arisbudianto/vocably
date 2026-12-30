(() => {
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
    const element = (tag, props = {}, ...children) => {
        const node = Object.assign(document.createElement(tag), props);
        node.append(...children);
        return node;
    };
    const post = (url, data = {}) => fetch(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': $('meta[name=csrf-token]').content },
        body: JSON.stringify(data),
    });

    // ---------- Formulir yang menunggu server ----------
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.dataset.tunggu) return;
        const button = event.submitter ?? $('button:not([type=button])', form);
        // Ditunda supaya nilai tombol yang ditekan tetap ikut terkirim.
        setTimeout(() => {
            button.dataset.label = button.textContent;
            button.textContent = form.dataset.tunggu;
            $$('button', form).forEach((item) => { item.disabled = true; });
        });
    });
    // Tombol "kembali" di browser bisa menampilkan halaman lama dengan tombol yang masih mati.
    window.addEventListener('pageshow', (event) => { if (event.persisted) location.reload(); });

    const teacherToggle = $('[data-toggle]');
    teacherToggle?.addEventListener('change', () => { 
        document.getElementById(teacherToggle.dataset.toggle).hidden = !teacherToggle.checked;
        // Isian siswa ikut dimatikan supaya tidak wajib diisi oleh guru.
        const student = document.getElementById('data-siswa');
        student.hidden = student.disabled = teacherToggle.checked;
    });

    // ---------- Keranjang ----------
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.matches('[data-keranjang]')) return;
        event.preventDefault();
        const button = $('button', form);
        button.disabled = true;
        try {
            const response = await post(form.action);
            if (!response.ok) throw new Error();
            const { added, count } = await response.json();
            $$('[data-keranjang]').filter((other) => other.action === form.action)
                .forEach((other) => $('button', other).setAttribute('aria-pressed', added));
            const bar = document.getElementById('bar-keranjang');
            if (bar) {
                bar.hidden = count === 0;
                $('[data-jumlah]', bar).textContent = count;
            }
        } catch {
            location.reload();
        } finally {
            button.disabled = false;
        }
    });

    // ---------- Kamus ----------
    const dialog = document.getElementById('kamus');
    document.addEventListener('click', async (event) => {
        const link = event.target.closest('a[data-kamus]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        const body = $('.dialog-body', dialog);
        body.textContent = 'Memuat...';
        dialog.showModal();
        try {
            const response = await fetch(`${link.href}?ringkas=1`);
            if (!response.ok || response.redirected) throw new Error();
            body.innerHTML = await response.text();
            loadEntry(body);
        } catch {
            location.href = link.href;
        }
    });
    dialog?.addEventListener('click', (event) => { if (event.target === dialog || event.target.closest('.close')) dialog.close(); });
    dialog?.addEventListener('close', () => window.speechSynthesis?.cancel());

    async function loadEntry(root) {
        const entry = $('[data-kamus-kata]', root);
        if (!entry) return;
        const word = entry.dataset.kamusKata;

        const speak = $('[data-ucapkan]', entry);
        if (window.speechSynthesis) {
            speak.addEventListener('click', () => {
                const utterance = new SpeechSynthesisUtterance(word);
                utterance.lang = 'en-US';
                speechSynthesis.cancel();
                speechSynthesis.speak(utterance);
            });
        } else {
            speak.hidden = true;
        }

        $$('[data-terjemahkan]', entry).forEach(async (target) => {
            try {
                const response = await post(target.dataset.terjemahkan);
                target.textContent = response.ok ? (await response.json()).translation : 'Terjemahan belum tersedia';
            } catch {
                target.textContent = 'Terjemahan belum tersedia';
            }
        });

        // Layanan kamus gratis: sering tidak punya entri dan tidak selalu hidup, jadi gagal itu wajar.
        const status = $('[data-status-kamus]', entry);
        let found = false;
        try {
            const response = await fetch(`https://api.dictionaryapi.dev/api/v2/entries/en/${encodeURIComponent(word)}`, { signal: AbortSignal.timeout(8000) });
            const results = response.ok ? await response.json() : [];
            $('[data-fonetik]', entry).textContent = results.flatMap((item) => [item.phonetic, ...(item.phonetics ?? []).map((p) => p.text)]).find(Boolean) ?? '';
            $$('[data-pos]', entry).forEach((section) => {
                const definitions = results.flatMap((item) => item.meanings ?? [])
                    .filter((meaning) => meaning.partOfSpeech === section.dataset.pos)
                    .flatMap((meaning) => meaning.definitions ?? [])
                    .sort((a, b) => Boolean(b.example) - Boolean(a.example)).slice(0, 2);
                if (!definitions.length) return;
                found = true;
                $('[data-definisi]', section).append(element('ul', {}, ...definitions.map((item) =>
                    element('li', {}, item.definition, ...(item.example ? [element('em', { textContent: item.example })] : [])))));
            });
        } catch { /* ditangani pesan di bawah */ }
        if (found) status.remove();
        else status.textContent = 'Definisi bahasa Inggris tidak tersedia untuk kata ini.';
    }
    const page = $('main');
    if (page) loadEntry(page);

    // ---------- Co-Write ----------
    const chat = document.getElementById('chat');
    const scrollToLatest = () => $('.chat', chat)?.lastElementChild?.scrollIntoView({ block: 'center' });
    async function chatRequest(url, data, busyLabel, button) {
        const form = $('[data-chat]', chat);
        const field = $('textarea', form);
        const error = $('[data-error]', form);
        const draft = field.value;
        const label = button.textContent;
        error.hidden = true;
        field.readOnly = true;
        $$('button', form).forEach((item) => { item.disabled = true; });
        button.textContent = busyLabel;

        let bubble;
        if (data.teks) {
            bubble = element('div', { className: 'turn siswa pending' }, element('p', { className: 'bubble', textContent: data.teks }));
            $('.chat', chat).append(bubble);
            scrollToLatest();
        }
        try {
            const response = await post(url, data);
            const result = await response.json().catch(() => ({}));
            if (response.status === 401 || response.status === 419) return location.reload();
            if (!response.ok) throw new Error(response.status === 500 ? '' : result.message);
            chat.innerHTML = result.html;
            const nextField = $('textarea', chat);
            if (nextField) {
                if (!data.teks) nextField.value = draft;
                nextField.focus({ preventScroll: true });
            }
            if (data.teks) scrollToLatest();
        } catch (problem) {
            // Kalimat siswa tidak hilang kalau pengiriman gagal.
            bubble?.remove();
            error.textContent = (problem instanceof TypeError ? '' : problem.message) || 'Gagal terhubung. Periksa koneksi lalu coba lagi.';
            error.hidden = false;
            field.readOnly = false;
            $$('button', form).forEach((item) => { item.disabled = false; });
            button.textContent = label;
            field.focus();
        }
    }
    chat?.addEventListener('submit', (event) => {
        if (!event.target.matches('[data-chat]')) return;
        event.preventDefault();
        const text = $('textarea', chat).value.trim();
        const button = $('button.primary', event.target);
        if (text && !button.disabled) chatRequest(event.target.action, { teks: text }, 'Mengirim...', button);
    });
    chat?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-minta-saran]');
        if (button) chatRequest(button.form.dataset.saran, {}, 'Memuat saran...', button);
    });
    chat?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && event.target.matches('textarea')) {
            event.preventDefault();
            event.target.form.requestSubmit();
        }
    });
    if (chat) scrollToLatest();

    // ---------- Pilih kata difficult ----------
    const picker = $('form[data-pilih]');
    if (picker) {
        const boxes = $$('input[type=checkbox]', picker);
        const start = $('[data-mulai]', picker);
        const update = () => {
            const count = boxes.filter((box) => box.checked).length;
            $('[data-terpilih]', picker).textContent = count;
            start.disabled = count === 0;
            start.textContent = count ? `Pelajari Kembali (${count} kata)` : 'Pelajari Kembali';
        };
        const setAll = (checked) => { boxes.forEach((box) => { box.checked = checked; }); update(); };
        picker.addEventListener('change', update);
        $('[data-semua]', picker).addEventListener('click', () => setAll(true));
        $('[data-kosongkan]', picker).addEventListener('click', () => setAll(false));
        update();
    }

    // ---------- Guru: target kata ----------
    const target = $('form[data-target]');
    if (target) {
        const level = $('#level', target);
        const search = $('#cari', target);
        const results = $('[data-hasil]', target);
        const picked = $('[data-pilihan]', target);
        const isPicked = (id) => $$('input', picked).some((input) => input.value === String(id));
        const count = () => { $('[data-jumlah]', target).textContent = picked.children.length; };
        let latest = 0;
        let timer;
        const load = async () => {
            const request = ++latest;
            try {
                const response = await fetch(`${target.dataset.target}?${new URLSearchParams({ level: level.value, cari: search.value })}`, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error();
                const words = await response.json();
                if (request !== latest) return;
                results.replaceChildren(...words.map((word) => {
                    const button = element('button', { type: 'button', textContent: isPicked(word.id) ? '✓' : '+', disabled: isPicked(word.id) });
                    button.setAttribute('aria-label', `Tambah ${word.word}`);
                    button.addEventListener('click', () => {
                        const remove = element('button', { type: 'button', textContent: '×' });
                        remove.setAttribute('aria-label', `Hapus ${word.word}`);
                        picked.append(element('li', {}, element('input', { type: 'hidden', name: 'kata[]', value: word.id }), element('span', { textContent: word.word }), remove));
                        button.disabled = true;
                        button.textContent = '✓';
                        count();
                    });
                    return element('li', {}, element('span', {}, element('strong', { textContent: word.word }), element('small', { textContent: word.translation ?? '' })), button);
                }));
                if (!words.length) results.append(element('li', { textContent: search.value ? 'Tidak ada kata yang cocok.' : 'Belum ada kata di level ini.' }));
            } catch {
                if (request === latest) results.replaceChildren(element('li', { textContent: 'Gagal memuat kosakata. Coba lagi.' }));
            }
        };
        level.addEventListener('change', load);
        search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(load, 250); });
        search.addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
        picked.addEventListener('click', (event) => {
            if (!event.target.matches('button')) return;
            event.target.closest('li').remove();
            count();
            load();
        });
        const endless = $('[name=tanpa_akhir]', target);
        const end = $('[name=selesai]', target);
        const toggleEnd = () => { end.disabled = endless.checked; end.required = !endless.checked; };
        endless.addEventListener('change', toggleEnd);
        toggleEnd();
        load();
    }

    // ---------- Guru: baris makna ----------
    const meanings = $('[data-makna]');
    if (meanings) {
        const refresh = () => {
            const rows = $$('[data-baris]', meanings);
            rows.forEach((row, index) => {
                $$('[name]', row).forEach((field) => { field.name = field.name.replace(/\[\d+\]/, `[${index}]`); });
                $('[data-hapus]', row).hidden = rows.length === 1;
            });
            $('[data-tambah]', meanings).hidden = rows.length >= 8;
        };
        meanings.addEventListener('click', (event) => {
            if (event.target.matches('[data-hapus]')) event.target.closest('[data-baris]').remove();
            else if (event.target.matches('[data-tambah]')) {
                const row = $('[data-baris]', meanings).cloneNode(true);
                $('input', row).value = '';
                event.target.before(row);
            } else return;
            refresh();
        });
        refresh();
    }
})();
