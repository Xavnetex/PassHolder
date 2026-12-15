'use strict';
const $ = selector => document.querySelector(selector);
const root = document.documentElement;
try { root.dataset.theme = localStorage.getItem('theme') === 'light' ? 'light' : 'dark'; } catch {}
$('.theme').onclick = () => {
    root.dataset.theme = root.dataset.theme === 'light' ? 'dark' : 'light';
    try { localStorage.setItem('theme', root.dataset.theme); } catch {}
};

let timer;
function notify(message) {
    $('#toast').textContent = message;
    clearTimeout(timer);
    timer = setTimeout(() => $('#toast').textContent = '', 2500);
}

// Eşit olasılıkla karakter seçmek için aralık dışındaki baytları tekrar çek.
function randomIndex(n) {
    let byte;
    do { byte = crypto.getRandomValues(new Uint8Array(1))[0]; } while (byte >= 256 - 256 % n);
    return byte % n;
}
function generate() {
    const groups = ['ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz','0123456789','!@#$%&*-_+?'];
    const pick = s => s[randomIndex(s.length)];
    const result = groups.map(pick);
    while (result.length < 24) result.push(pick(groups.join('')));
    for (let i = result.length - 1; i > 0; i--) {
        const j = randomIndex(i + 1);
        [result[i],result[j]] = [result[j],result[i]];
    }
    return result.join('');
}

document.querySelectorAll('.pw').forEach(box => {
    const input = box.querySelector('input');
    const eye = box.querySelector('.eye');
    eye.onclick = () => {
        input.type = input.type === 'password' ? 'text' : 'password';
        eye.setAttribute('aria-label', input.type === 'text' ? 'Parolayı gizle' : 'Parolayı göster');
        eye.setAttribute('aria-pressed',input.type === 'text');
    };
    const button = box.querySelector('.generate');
    if (!button) return;
    input.oninput = () => {
        const v = input.value;
        const score = v.length < 16 ? Number(!!v) : 1 + [/[A-Z]/,/[a-z]/,/\d/,/[^\w]|_/].filter(re => re.test(v)).length;
        box.querySelector('meter').value = score;
        box.querySelector('.strength').textContent = ['', 'Çok kısa', 'Zayıf', 'Orta', 'İyi', 'Güçlü'][score];
        input.setCustomValidity(new TextEncoder().encode(v).length > 72 ? 'En fazla 72 bayt girin.' : '');
    };
    button.onclick = () => {
        input.value = generate();
        input.oninput();
        if (input.type === 'password') eye.click();
        notify('Parola üretildi. Güvenli bir yere kaydet.');
    };
    if (box.closest('#generator')) button.click();
});
document.querySelectorAll('.copy').forEach(button => button.onclick = async () => {
    const container = button.closest('.pw, article, form');
    const value = container.querySelector('code')?.textContent ?? container.querySelector('textarea,input:not([type=hidden])').value;
    if (!value) return notify('Kopyalanacak değer yok.');
    try { await navigator.clipboard.writeText(value); notify('Kopyalandı'); }
    catch { notify('Panoya erişilemiyor. Elle kopyalayın.'); }
});

if ($('#drop')) {
    let selected, seq = 0;
    const drop = $('#drop');
    const status = $('#status');
    async function calculate(file) {
        const id = ++seq;
        selected = file;
        $('#save').disabled = true;
        $('#digest').value = $('#filename').value = '';
        if (!file) return status.textContent = 'Dosya bekleniyor';
        if (file.size > 50 * 1024 ** 2) return status.textContent = 'Dosya 50 MB sınırını aşıyor.';
        status.textContent = 'Hesaplanıyor…';
        try {
            const buffer = await file.arrayBuffer();
            if (id !== seq) return;
            const hash = await crypto.subtle.digest($('#algorithm').value, buffer);
            if (id !== seq) return;
            $('#digest').value = Array.from(new Uint8Array(hash), b => b.toString(16).padStart(2,'0')).join('');
            $('#filename').value = file.name;
            $('#save').disabled = false;
            status.textContent = file.name + ' · ' + file.size.toLocaleString('tr-TR') + ' bayt · Hazır';
        } catch { if (id === seq) status.textContent = 'Hesaplanamadı. HTTPS veya localhost kullanın.'; }
    }
    $('#file').onchange = event => calculate(event.target.files[0]);
    $('#algorithm').onchange = () => calculate(selected);
    drop.ondragover = event => { event.preventDefault(); drop.classList.add('over'); };
    drop.ondragleave = () => drop.classList.remove('over');
    drop.ondrop = event => {
        event.preventDefault();
        drop.classList.remove('over');
        $('#file').value = '';
        calculate(event.dataTransfer.files[0]);
    };
}
if ($('#compare')) $('#compare').onclick = () => {
    const values = [$('#expected'),$('#actual')].map(el => el.value.trim().toLowerCase());
    $('output').textContent = !values.every(v => [64,96,128].includes(v.length) && /^[a-f0-9]+$/.test(v))
        ? 'İki geçerli SHA-256, SHA-384 veya SHA-512 değeri girin.'
        : values[0] === values[1] ? 'Hash değerleri eşleşiyor.' : 'Hash değerleri farklı.';
};
if ($('#search')) {
    $('#search').oninput = $('#filter').onchange = () => {
        let count = 0;
        const query = $('#search').value.trim().toLocaleLowerCase('tr');
        document.querySelectorAll('[data-algo]').forEach(row => {
            const text = row.textContent + row.querySelector('[name=label]').value;
            row.hidden = ($('#filter').value && $('#filter').value !== row.dataset.algo) || !text.toLocaleLowerCase('tr').includes(query);
            if (!row.hidden) count++;
        });
        $('#empty').hidden = !!count;
    };
    document.querySelectorAll('[value=delete]').forEach(el => el.form.onsubmit = () => confirm('Bu kayıt silinsin mi?'));
}
