'use strict';
const $ = selector => document.querySelector(selector);

let timer;
function notify(message) {
    $('#toast').textContent = message;
    clearTimeout(timer);
    timer = setTimeout(() => $('#toast').textContent = '', 2500);
}

// Reject out-of-range bytes to sample uniformly.
function randomIndex(n) {
    let byte;
    do { byte = crypto.getRandomValues(new Uint8Array(1))[0]; } while (byte >= 256 - 256 % n);
    return byte % n;
}
function generate(length=24, enabled=[]) {
    const groups = ['ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz','0123456789','!@#$%&*-_+?']
        .filter((_,i) => !enabled.length || enabled[i]);
    if (!groups.length) throw Error('Choose a character set');
    const pick = s => s[randomIndex(s.length)];
    const result = groups.map(pick);
    while (result.length < length) result.push(pick(groups.join('')));
    for (let i = result.length - 1; i > 0; i--) {
        const j = randomIndex(i + 1);
        [result[i],result[j]] = [result[j],result[i]];
    }
    return result.join('');
}

document.querySelectorAll('.pw').forEach(box => {
    const input = box.querySelector('input');
    const eye = box.querySelector('.eye');
    let concealTimer;
    function conceal() {
        clearTimeout(concealTimer);
        input.type='password';
        eye.setAttribute('aria-label','Show password');
        eye.setAttribute('aria-pressed','false');
    }
    document.addEventListener('visibilitychange',()=>{ if(document.hidden) conceal(); });
    window.addEventListener('pagehide',conceal);
    eye.onclick = () => {
        if(input.type==='text') return conceal();
        input.type='text';
        eye.setAttribute('aria-label','Hide password');
        eye.setAttribute('aria-pressed','true');
        concealTimer=setTimeout(conceal,15000);
    };
    const button = box.querySelector('.generate');
    if (!button) return;
    input.oninput = () => {
        const v = input.value;
        const score = v.length < 16 ? Number(!!v) : 1 + [/[A-Z]/,/[a-z]/,/\d/,/[^\w]|_/].filter(re => re.test(v)).length;
        box.querySelector('meter').value = score;
        box.querySelector('.strength').textContent = ['', 'Too short', 'Weak', 'Fair', 'Good', 'Strong'][score];
        if(input.name !== 'secret') input.setCustomValidity(new TextEncoder().encode(v).length > 72 ?
            'Use no more than 72 bytes.' : v && [...v].length<16 ? 'Enter at least 16 characters.' : '');
    };
    const length = box.querySelector('#length');
    const checks = [...box.querySelectorAll('.options input')];
    function refresh() {
        input.value = generate(Number(length?.value || 24),checks.map(el=>el.checked));
        input.oninput();
        if (input.type === 'password') eye.click();
    }
    button.onclick = refresh;
    if (length) {
        length.oninput = () => { $('#size').value=length.value; refresh(); };
        checks.forEach(check => check.onchange = () => {
            if (!checks.some(el=>el.checked)) {
                check.checked=true;
                return notify('Select at least one character type.');
            }
            refresh();
        });
        refresh();
    }
});
document.querySelectorAll('.copy').forEach(button => button.onclick = async () => {
    const container = button.closest('.pw, article, form');
    const value = container.querySelector('code')?.textContent ?? container.querySelector('textarea,input:not([type=hidden])').value;
    if (!value) return notify('Nothing to copy.');
    try { await navigator.clipboard.writeText(value); notify('Copied'); }
    catch { notify('Clipboard unavailable. Copy manually.'); }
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
        if (!file) return status.textContent = 'Waiting for a file';
        if (file.size > 50 * 1024 ** 2) return status.textContent = 'File exceeds the 50 MB limit.';
        status.textContent = 'Calculating…';
        try {
            const buffer = await file.arrayBuffer();
            if (id !== seq) return;
            const hash = await crypto.subtle.digest($('#algorithm').value, buffer);
            if (id !== seq) return;
            $('#digest').value = Array.from(new Uint8Array(hash), b => b.toString(16).padStart(2,'0')).join('');
            $('#filename').value = file.name;
            $('#save').disabled = false;
            status.textContent = file.name + ' · ' + file.size.toLocaleString('en-US') + ' bytes · Ready';
        } catch { if (id === seq) status.textContent = 'Calculation failed. Use HTTPS or localhost.'; }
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
        ? 'Enter two valid SHA-256, SHA-384 or SHA-512 hashes.'
        : values[0] === values[1] ? 'Hashes match.' : 'Hashes differ.';
};
if ($('#search')) {
    $('#search').oninput = $('#filter').onchange = () => {
        let count = 0;
        const query = $('#search').value.trim().toLocaleLowerCase('en');
        document.querySelectorAll('[data-algo]').forEach(row => {
            const text = row.textContent + row.querySelector('[name=label]').value;
            row.hidden = ($('#filter').value && $('#filter').value !== row.dataset.algo) || !text.toLocaleLowerCase('en').includes(query);
            if (!row.hidden) count++;
        });
        $('#empty').hidden = !!count;
    };
    document.querySelectorAll('[value=delete]').forEach(el => el.form.onsubmit = () => confirm('Delete this entry?'));
}
