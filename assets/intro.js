'use strict';
(() => {
    const get = id => document.getElementById(id);
    const tracks = [...document.querySelectorAll('.track')];
    const scenes = [...document.querySelectorAll('.scene')];
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const duration = 6 * scenes.length;
    const play = get('play');
    const clamp = x => Math.max(0, Math.min(x, 1));
    const smooth = x => (x=clamp(x), x*x*(3-2*x));
    const set = (id,key,value) => get(id).setAttribute(key,value);
    const transform = (id,value) => set(id,'transform',value);
    const opacity = (id,value) => set(id,'opacity',clamp(value));
    let seconds = 0, index = -1, running = false, last = 0, frame;
    function draw(t) {
        const part = Math.min(scenes.length-1,Math.floor(t/6));
        const local = t-6*part;
        if (part !== index) {
            index=part;
            scenes.forEach((scene,i)=>{
                scene.hidden=i!==part;
                tracks[i].setAttribute('aria-current',String(i===part));
            });
            get('film').dataset.chapter=part;
        }
        tracks.forEach((track,i)=>track.querySelector('i').style.transform='scaleX('+clamp(t/6-i)+')');
        get('time').textContent='0:'+String(Math.floor(t)).padStart(2,'0')+' / 0:'+duration;
        // The same timeline drives playback, pausing and chapter jumps.
        const at=(start,len)=>smooth((t-start)/len);
        const broken=at(6.6,.52)-at(18.1,1.1);
        const sad=at(6.5,.6)-at(15.1,1.3);
        const typing=(1-at(3,.3))+at(18,.4)-at(21,.4);
        const safe=at(19.1,.4);
        const motion=reduced.matches?0:1;
        const float=motion*Math.sin(t*1.75);
        const shake=motion*broken*Math.sin(t*59)*(1-at(7.1,.55));
        const color=broken>.4?'#ff638a':safe?'#61efce':'#6ba7ff';
        set('world','color',color);
        set('aura','color',broken>.4?'#ff204a':safe?'#06bfbc':'#2875ff');
        set('halves','fill',broken>.4?'url(#danger)':'url(#body)');
        transform('orbit','rotate('+float*3+' 344 278)');
        opacity('stars',.72+float*.25);
        transform('lock','translate('+(458+shake*8)+' '+(131+float*5)+') scale('+(1+.055*motion*Math.sin(t*3)*safe)+')');
        transform('shackle','translate(0 '+(-13*broken)+') rotate('+(-28*broken)+' -41 -20)');
        transform('left','translate('+(-13*broken)+' '+(10*broken)+') rotate('+(-16*broken)+')');
        transform('right','translate('+(14*broken)+' '+(17*broken)+') rotate('+(14*broken)+')');
        const burst = Math.max(1-Math.abs(t-7.1)*1.6,1-Math.abs(t-19.3)*1.4,1-Math.abs(t-30.5)*1.25,0);
        opacity('sparks',burst*motion);
        transform('sparks','scale('+(1.2-burst*.3)+')');
        transform('head','translate(0 '+(sad*12+float*2)+') rotate('+(sad*12+typing*Math.sin(t*6)*motion)+' 217 271)');
        const blink=motion*clamp(1-Math.abs(t%3.8-2.05)*11);
        transform('eyes','translate(0 220) scale(1 '+(1-blink*.96)+') translate(0 -220)');
        set('mouth','d','M244 258 Q256 '+(271-sad*29)+' 269 256');
        transform('brow1','rotate('+(-27*sad)+' 239 201)');
        transform('brow2','rotate('+(27*sad)+' 276 201)');
        opacity('tear',sad*(at(7.5,.4)-at(12,1)));
        transform('tear','translate(0 '+(motion*18*at(8,3))+')');
        transform('hands','rotate('+(-typing*motion*4*Math.abs(Math.sin(t*10)))+' 157 351)');
        const travel=at(5.9,1.65);
        transform('cookie','translate('+(343+travel*242)+' '+(220-110*Math.sin(travel*Math.PI)+travel*9)+') scale('+(at(3.4,.55)*(1-.6*travel))+') rotate('+(travel*240)+')');
        opacity('cookie',at(3.4,.55)-at(7.25,.36));
        const stranger=at(5.9,.6)-at(13.5,.8);
        transform('intruder','translate(601 '+(206+float*4)+') scale('+stranger+')');
        opacity('intruder',stranger);
        transform('check','translate(524 178) scale('+safe+')');
        const panel=at(30,.55);
        opacity('check',safe-panel);
        opacity('lock',1-panel);
        opacity('panel',panel);
        transform('panel','translate(458 '+(134+motion*(1-panel)*22+float*3)+')');
        opacity('services',at(19.3,.4)-at(23.6,.4));
        for(let i=0;i<3;i++){
            const angle=3.4+i*1.26+motion*(t-21)*.16;
            const scale=at(19.3+i*.3,.42);
            transform('app'+i,'translate('+(458+136*Math.cos(angle))+' '+(141+111*Math.sin(angle))+') scale('+scale+')');
        }
        opacity('cipher',at(24,.6)-at(29.4,.6));
        if(part===4){
            for(let i=0;i<6;i++){
                const n=(Math.floor(local*motion*6)+i*11)%32;
                get('code'+i).textContent=n.toString(2).padStart(5,'0');
            }
        }
        const labels=[
            local<3.4?'•'.repeat(Math.min(12,1+Math.floor(local*4))):'Oturum açıldı',
            'Tanımadığın cihaz',
            local<3.6?'Oturumlar kapatıldı':'PassHolder’a giriş',
            ['PassHolder','E-posta  ••••••••','Sosyal  ••••••••'][Math.floor(local/2)],
            local<2.5?'••••••••••••':'AES-256-GCM',
            'Parolalar görünmez'
        ];
        if(get('readout').textContent!==labels[part]) get('readout').textContent=labels[part];
    }
    function tick(now) {
        if(!running) return;
        seconds=Math.min(duration,seconds+(now-last)/1000);
        last=now;
        draw(seconds);
        if(seconds>=duration) return run(false);
        frame=requestAnimationFrame(tick);
    }
    function run(on) {
        cancelAnimationFrame(frame);
        running=on;
        if(on && seconds>=duration) seconds=0;
        last=performance.now();
        play.title=on?'Duraklat':seconds>=duration?'Tekrar oynat':'Oynat';
        play.setAttribute('aria-label',play.title);
        get('glyph').textContent=on?'Ⅱ':'▶';
        draw(seconds);
        if(on) frame=requestAnimationFrame(tick);
    }
    play.onclick=()=>run(!running);
    tracks.forEach((track,i)=>track.onclick=()=>{
        seconds=i*6+(running?0:4);
        run(running);
    });
    get('again').onclick=get('replay').onclick=()=>{seconds=0;run(true);};
    document.querySelector('.down').onclick=()=>run(false);
    document.addEventListener('visibilitychange',()=>{if(document.hidden) run(false);});
    reduced.addEventListener('change',()=>run(false));
    if(reduced.matches) seconds=4;
    run(!reduced.matches && !document.hidden);
})();
