'use strict';
const qr=document.getElementById('qr');
document.addEventListener('visibilitychange',()=>{
    if(document.hidden) document.querySelectorAll('.private-setup details,.private-setup').forEach(el=>el.open=false);
});
if(qr && typeof qrcode==='function'){
    const matrix=qrcode(0,'M');
    matrix.addData(qr.dataset.uri);
    matrix.make();
    const n=matrix.getModuleCount();
    qr.width=qr.height=(n+8)*5;
    const ctx=qr.getContext('2d');
    ctx.fillStyle='white';
    ctx.fillRect(0,0,qr.width,qr.height);
    ctx.fillStyle='black';
    for(let y=0;y<n;y++) for(let x=0;x<n;x++){
        if(matrix.isDark(y,x)) ctx.fillRect((x+4)*5,(y+4)*5,5,5);
    }
    qr.removeAttribute('data-uri');
}
const recover=document.getElementById('recover');
if(recover) recover.onclick=()=>{
    const field=document.getElementById('otp');
    const backup=field.inputMode==='numeric';
    field.inputMode=backup?'text':'numeric';
    field.value='';
    field.maxLength=backup?23:6;
    field.pattern=backup?'[0-9a-fA-F]{5}(-[0-9a-fA-F]{5}){3}':'[0-9]{6}';
    field.placeholder=backup?'XXXXX-XXXXX-XXXXX-XXXXX':'000000';
    document.getElementById('code-label').textContent=backup?'Recovery code · Pair a new device next':'Authenticator code';
    recover.textContent=backup?'Use an authenticator code':'Use a recovery code';
    field.focus();
};
const cancel=document.querySelector('[data-expires]');
if(cancel){
    const deadline=Number(cancel.dataset.expires)*1000;
    const expire=()=>{if(Date.now()>=deadline) location.replace('?page=login');};
    setTimeout(expire,Math.max(0,deadline-Date.now())+100);
    addEventListener('pageshow',event=>{if(event.persisted) location.reload();else expire();});
    addEventListener('pagehide',()=>document.querySelector('.box').hidden=true);
}
