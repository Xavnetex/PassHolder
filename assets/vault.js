'use strict';
if ($('#menu')) {
    const menu=$('#menu');
    menu.onclick=()=>menu.setAttribute('aria-expanded', $('aside').classList.toggle('expanded'));
    document.addEventListener('keydown',e=>{
        if(e.key==='Escape' && $('aside').classList.contains('expanded')) menu.click();
    });
}
document.querySelectorAll('[value="vault_purge"]').forEach(field=>{
    field.form.onsubmit=event=>{
        event.preventDefault();
        sessionGuard.confirmAccess('Permanently delete this entry? This cannot be undone.',password=>{
            const current=document.createElement('input');
            current.type='hidden';
            current.name='current';
            current.value=password;
            field.form.append(current);
            field.form.submit();
            current.remove();
        });
    };
});
if ($('#members-search')) {
    $('#members-search').oninput=event=>{
        const term=event.target.value.toLowerCase().trim();
        const rows=[...document.querySelectorAll('.member')];
        rows.forEach(row=>row.hidden=!row.textContent.toLowerCase().includes(term));
        $('#members-empty').hidden=rows.some(row=>!row.hidden);
    };
}
if ($('.editor')) {
    const editor = $('.editor');
    const form = editor.querySelector('form');
    const {service, account, secret} = form.elements;
    const preview = $('.preview');
    const fallback = preview.firstElementChild;
    service.oninput = () => {
        const match = Array.from(service.list.options).find(o => o.value.toLowerCase() === service.value.trim().toLowerCase());
        if (!match) return preview.replaceChildren(fallback);
        const img = new Image();
        img.alt = '';
        img.src = 'assets/apps/' + match.dataset.logo + '.svg';
        preview.replaceChildren(img);
    };
    document.querySelectorAll('.shortcuts button').forEach(btn => btn.onclick = () => {
        service.value = btn.title;
        service.oninput();
        account.focus();
    });
    if (editor instanceof HTMLDialogElement) {
        const openEditor = entry => {
            form.reset();
            form.elements.namedItem('id').value = entry?.dataset.id || '0';
            service.value = entry?.querySelector('h2').textContent || '';
            account.value = entry?.querySelector('small').textContent || '';
            form.elements.folder.value = entry?.dataset.folder ?? $('#folder-filter').value.slice(1);
            service.oninput();
            if (secret.type === 'text') editor.querySelector('.eye').click();
            secret.required = !entry;
            secret.placeholder = entry ? 'Leave blank to keep your password' : 'Enter or generate a password';
            secret.oninput();
            $('#editor-title').textContent = entry ? 'Edit password' : 'Add password';
            editor.showModal();
            service.focus();
        };
        $('#new-item').onclick = () => openEditor();
        if ($('#start')) $('#start').onclick=()=>openEditor();
        document.querySelectorAll('.samples button').forEach(btn=>btn.onclick=()=>{
            openEditor();
            service.value=btn.title;
            service.oninput();
            account.focus();
        });
        $('#close-editor').onclick = () => editor.close();
        editor.onclose = () => {
            form.reset();
            document.body.append($('#toast'));
        };
        editor.addEventListener('beforetoggle',event=>{
            if(event.newState==='open') editor.append($('#toast'));
        });
        const entries = [...document.querySelectorAll('.entry')];
        const search = $('#vault-search');
        const stars = $('#stars');
        const all = $('#all-items');
        const folder=$('#folder-filter');
        const order=$('#order');
        const grid=$('.entries');
        function setMode(list){
            grid.classList.toggle('as-list',list);
            $('#grid').setAttribute('aria-pressed',!list);
            $('#list').setAttribute('aria-pressed',list);
            try { localStorage.setItem('vault-view',list?'list':'grid'); } catch {}
        }
        $('#grid').onclick=()=>setMode(false);
        $('#list').onclick=()=>setMode(true);
        try { setMode(localStorage.getItem('vault-view')==='list'); } catch {}
        document.addEventListener('keydown',e=>{
            if(editor.open) return;
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase()==='k'){
                e.preventDefault();
                search.focus();
                search.select();
            }
        });
        const normalize = text => text.toLowerCase().replace(/ı/g,'i').normalize('NFD').replace(/\p{M}/gu,'');
        function filter(favorites=stars.getAttribute('aria-pressed')==='true') {
            stars.setAttribute('aria-pressed', favorites);
            all.setAttribute('aria-pressed', !favorites);
            const term = normalize(search.value.trim());
            entries.forEach(entry => {
                const group=entry.dataset.folder ? '+'+entry.dataset.folder : '-';
                entry.hidden = (favorites && entry.dataset.star !== '1') ||
                    (folder.value!=='' && group!==folder.value) ||
                    !normalize(entry.querySelector('.identity').textContent+' '+entry.dataset.folder).includes(term);
                if(entry.hidden) entry.dispatchEvent(new Event('conceal'));
            });
            $('.empty').hidden = entries.some(entry => !entry.hidden);
        }
        function sort(){
            entries.sort((a,b)=>{
                const x=a.dataset, y=b.dataset;
                if(order.value==='old') return x.id-y.id;
                if(order.value==='name') return a.querySelector('h2').textContent.localeCompare(b.querySelector('h2').textContent,'en');
                if(order.value==='recent') return y.date.localeCompare(x.date)||y.id-x.id;
                return y.star-x.star||y.id-x.id;
            });
            grid.append(...entries);
        }
        order.onchange=sort;
        folder.onchange=()=>filter();
        if($('#reset-filters')) $('#reset-filters').onclick=()=>{
            folder.value=search.value='';
            filter(false);
        };
        stars.onclick = () => filter(true);
        all.onclick = () => filter(false);
        search.oninput = () => filter(stars.getAttribute('aria-pressed') === 'true');
        entries.forEach(entry => {
            const output = entry.querySelector('output');
            const eye = entry.querySelector('.reveal');
            const mask = output.textContent;
            let timeout, version = 0;
            function hide() {
                version++;
                clearTimeout(timeout);
                output.textContent = mask;
                eye.title = 'Show password';
                eye.setAttribute('aria-pressed', false);
            }
            async function read() {
                const data = new FormData(entry.querySelector('form'));
                data.set('action','vault_open');
                const response = await sessionGuard.send(data);
                if(response.status===428) {
                    return sessionGuard.confirmAccess('Enter your sign-in password to continue. Confirmation lasts 2 minutes.',async password=>{
                        data.set('current',password);
                        const retry=await sessionGuard.send(data);
                        data.delete('current');
                        const result=await retry.json();
                        if(!retry.ok || typeof result!=='string') throw Error(result.error || 'Request failed.');
                        return result;
                    });
                }
                if (!response.ok || !response.headers.get('Content-Type')?.includes('application/json')) throw Error();
                return response.json();
            }
            eye.onclick = async () => {
                if (eye.getAttribute('aria-pressed') === 'true') return hide();
                entries.forEach(other=>{
                    if(other!==entry) other.dispatchEvent(new Event('conceal'));
                });
                const current = ++version;
                try {
                    const value = await read();
                    if (typeof value!=='string' || current !== version || document.hidden) return;
                    output.textContent = value;
                    eye.title = 'Hide password';
                    eye.setAttribute('aria-pressed', true);
                    timeout = setTimeout(hide,15000);
                } catch { notify('Could not open password. Refresh the page.'); }
            };
            document.addEventListener('visibilitychange',hide);
            entry.addEventListener('conceal',hide);
            window.addEventListener('pagehide',hide);
            entry.querySelector('.duplicate').onclick = async () => {
                try {
                    const current=version;
                    const value=await read();
                    if(typeof value!=='string' || current!==version || document.hidden) return;
                    await navigator.clipboard.writeText(value);
                    notify('Password copied.');
                }
                catch { notify('Show the password and copy it manually.'); }
            };
            entry.querySelector('.edit').onclick = () => {hide(); openEditor(entry);};
            entry.querySelector('.account-copy').onclick=async()=>{
                try { await navigator.clipboard.writeText(entry.querySelector('small').textContent); notify('Username copied.'); }
                catch { notify('Clipboard unavailable.'); }
            };
            const star=entry.querySelector('.star');
            star.form.onsubmit=async event=>{
                event.preventDefault();
                star.disabled=true;
                try {
                    const data=new FormData(star.form);
                    data.set('format','json');
                    const response=await sessionGuard.send(data);
                    const active=await response.json();
                    if(typeof active!=='boolean') throw Error();
                    entry.dataset.star=active?'1':'0';
                    star.setAttribute('aria-pressed',active);
                    star.title=active?'Remove from favorites':'Add to favorites';
                    $('#favorite-count').textContent=entries.filter(el=>el.dataset.star==='1').length;
                    filter();
                    sort();
                    if(!entry.hidden) star.focus({preventScroll:true});
                } catch { notify('Could not update favorites. Refresh the page.'); }
                finally { star.disabled=false; }
            };
            entry.querySelector('.remove').form.onsubmit = () => confirm('Move this password to Trash?');
        });
    }
}
