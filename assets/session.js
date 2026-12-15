'use strict';
const sessionGuard = (() => {
    const ttl = Number(document.body.dataset.ttl);
    if (!ttl || !document.getElementById('confirm-access')) return null;
    let deadline, timer;
    const dialog = document.getElementById('confirm-access');
    const form = dialog.querySelector('form');
    const field = form.querySelector('input');
    const warning = form.querySelector('[role=alert]');
    const channel = typeof BroadcastChannel==='function' ? new BroadcastChannel('passholder-lock') : null;

    function cover() {
        document.body.classList.add('locked');
        document.querySelectorAll('.entry').forEach(row=>row.dispatchEvent(new Event('conceal')));
        document.querySelectorAll('input[type=password], .pw input:not([type=range],[type=checkbox])').forEach(input=>input.value='');
        if(dialog.open) dialog.close();
    }
    function lock() {
        cover();
        location.replace('index.php?page=login');
    }
    function schedule(seconds) {
        clearTimeout(timer);
        deadline=Date.now()+seconds*1000;
        timer=setTimeout(lock,seconds*1000+250);
    }
    schedule(ttl);
    window.addEventListener('pageshow',event=>{ if(event.persisted) lock(); });
    window.addEventListener('pagehide',cover);
    document.addEventListener('visibilitychange',()=>{
        if (Date.now()>=deadline) lock();
        else if (document.hidden) {
            if(dialog.open) dialog.close();
        }
    });
    if(channel) {
        channel.onmessage=event=>{
            if(event.data==='lock'){
                cover();
                setTimeout(lock,600);
            }
        };
        document.querySelectorAll('input[value="logout"]').forEach(input=>{
            input.form.addEventListener('submit',()=>channel.postMessage('lock'));
        });
    }
    async function send(data) {
        const response=await fetch('index.php?page=vault',{
            method:'POST',body:data,headers:{Accept:'application/json'},cache:'no-store'
        });
        if(response.status===401) lock();
        const remaining=Number(response.headers.get('X-Session-TTL'));
        if(remaining>0) schedule(remaining);
        return response;
    }
    function confirmAccess(message,callback) {
        if(dialog.open || document.hidden) return Promise.resolve(null);
        document.getElementById('access-reason').textContent=message;
        warning.textContent='';
        form.reset();
        dialog.showModal();
        field.focus();
        return new Promise(resolve=>{
            const submit=form.querySelector('[type=submit]');
            const controller=new AbortController();
            form.querySelector('[type=button]').onclick=()=>dialog.close();
            dialog.onclose=()=>{
                controller.abort();
                field.value='';
                submit.disabled=false;
                form.onsubmit=null;
                resolve(null);
            };
            form.onsubmit=async event=>{
                event.preventDefault();
                if(submit.disabled) return;
                submit.disabled=true;
                try {
                    const result=callback(field.value);
                    field.value='';
                    const value=await result;
                    if(controller.signal.aborted) return;
                    resolve(value);
                    dialog.close();
                } catch(error) {
                    if(controller.signal.aborted) return;
                    warning.textContent=error.message;
                    submit.disabled=false;
                    field.focus();
                }
            };
        });
    }
    return {send,confirmAccess};
})();
