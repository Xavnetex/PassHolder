import * as T from './three.js';

const canvas=document.getElementById('movie');
const stage=canvas.closest('.cinema');
const caption=document.getElementById('caption');
const controls=document.getElementById('motion');
const reduced=matchMedia('(prefers-reduced-motion: reduce)');
const copy=['One unique password for every account','A second layer of protection','Two-step verification','AES-256-GCM encryption for saved passwords'];
let adjust=null;
let paused=reduced.matches,elapsed=0,chapter=-1,visible=true,render=null;
function update(){
    const index=Math.floor(elapsed/5)%4;
    if(index!==chapter){
        chapter=index;
        caption.textContent=copy[index];
        stage.querySelectorAll('.progress i').forEach((item,i)=>item.classList.toggle('active',i===index));
        if(!reduced.matches) caption.animate([{opacity:.15},{opacity:1}],{duration:650});
    }
    if(render) render(elapsed%20);
}
function label(){
    controls.textContent=paused?'▶':'Ⅱ';
    controls.setAttribute('aria-label',paused?'Play animation':'Pause animation');
}
controls.onclick=()=>{paused=!paused;label();};
reduced.onchange=()=>{paused=reduced.matches;label();};
new IntersectionObserver(([e])=>{visible=e.isIntersecting;}).observe(canvas);
try { render=buildMovie(); } catch { stage.classList.add('fallback'); }
label();
update();
let last=0,frames=0,windowMs=0;
function frame(now){
    requestAnimationFrame(frame);
    if(!visible || paused || document.hidden){
        last=frames=windowMs=0;return;
    }
    const dt=last?now-last:0;
    last=now;
    elapsed+=Math.min(.08,dt/1000);
    update();
    if(!adjust || dt<=0 || dt>160) return;
    windowMs+=dt;frames++;
    if(windowMs>=2000){
        const ms=windowMs/frames;
        if(ms>21 || ms<17.6) adjust(ms>21);
        windowMs=frames=0;
    }
}
requestAnimationFrame(frame);

function buildMovie(){
    const renderer=new T.WebGLRenderer({canvas,antialias:true,alpha:true,powerPreference:'high-performance'});
    renderer.toneMapping=T.ACESFilmicToneMapping;
    renderer.toneMappingExposure=1.05;
    const scene=new T.Scene(),camera=new T.PerspectiveCamera(32,1,.1,80);
    const pi=Math.PI;
    const group=(parent,x=0,y=0,z=0)=>{
        const g=new T.Group();g.position.set(x,y,z);parent.add(g);return g;
    };
    function mesh(parent,geometry,material,x,y,z){
        const m=new T.Mesh(geometry,material);m.position.set(x,y,z);parent.add(m);return m;
    }
    function paint(w,h,draw){
        const c=document.createElement('canvas');c.width=w;c.height=h;
        draw(c.getContext('2d'),w,h);
        const tex=new T.CanvasTexture(c);tex.colorSpace=T.SRGBColorSpace;
        return tex;
    }
    // A studio panorama with warm, narrow strip lights reflected by polished metal.
    const env=paint(1024,512,(ctx,w,h)=>{
        ctx.fillStyle='#101113';ctx.fillRect(0,0,w,h);
        for(const [x,y,a,b,color] of [[15,40,145,245,'#fff3d4'],[180,0,42,340,'#eee2cc'],[305,50,130,154,'#ffefc7'],[510,90,27,375,'#fff3dc'],[574,60,103,210,'#dbc6a0'],[719,86,42,340,'#fffffc'],[818,0,138,173,'#fff9ec'],[0,352,1024,29,'#906442']]){
            ctx.fillStyle=color;ctx.fillRect(x,y,a,b);
        }
    });
    env.mapping=T.EquirectangularReflectionMapping;scene.environment=env;
    const metal=(color,metalness=.85,roughness=.24)=>new T.MeshStandardMaterial({color,metalness,roughness});
    const gold=metal(0xc9a46b,.94,.265), champagne=metal(0xf4dfb7,.96,.2);
    const dark=metal(0x232324,.78,.35),black=metal(0x080808,.5,.4),bronze=metal(0x70563b,.88,.32);
    const cloth=metal(0x1e1b20,.06,.8);
    const diamond=new T.MeshStandardMaterial({color:0xf5f5f5,metalness:.9,roughness:.06,flatShading:true,envMapIntensity:1.65,vertexColors:true,side:T.DoubleSide});
    const gem=metal(0x16483c,.48,.12);
    const solid=color=>new T.MeshBasicMaterial({color});
    const satin=paint(512,512,(ctx,w,h)=>{
        for(let y=0;y<h;y++){
            const v=120+Math.floor(Math.random()*30);
            ctx.fillStyle='rgb('+v+','+v+','+v+')';ctx.fillRect(0,y,w,1);
        }
    });
    satin.colorSpace=T.NoColorSpace;
    satin.wrapS=satin.wrapT=T.RepeatWrapping;satin.repeat.set(1,2);
    dark.bumpMap=satin;dark.bumpScale=.002;
    gold.bumpMap=satin;gold.bumpScale=.001;
    const ball=new T.SphereGeometry(1,24,16),cube=new T.BoxGeometry(1,1,1);
    const sphere=(p,m,x,y,z,a,b=a,c=b)=>{const s=mesh(p,ball,m,x,y,z);s.scale.set(a,b,c);return s;};
    const box=(p,m,x,y,z,a,b,c)=>{const s=mesh(p,cube,m,x,y,z);s.scale.set(a,b,c);return s;};
    const disc=(p,m,z,r,d,x=0,y=0)=>{
        const o=mesh(p,new T.CylinderGeometry(r,r,d,72),m,x,y,z);o.rotation.x=pi/2;return o;
    };
    const ring=(p,m,z,r,t)=>mesh(p,new T.TorusGeometry(r,t,12,80),m,0,0,z);
    function bevel(parent,m,w,h,d,r,x,y,z){
        const a=w/2-r,b=h/2-r,s=new T.Shape();
        s.moveTo(-a,-b-r);s.lineTo(a,-b-r);s.absarc(a,-b,r,-pi/2,0);
        s.lineTo(a+r,b);s.absarc(a,b,r,0,pi/2);s.lineTo(-a,b+r);s.absarc(-a,b,r,pi/2,pi);
        s.lineTo(-a-r,-b);s.absarc(-a,-b,r,pi,1.5*pi);
        const v=Math.min(.036,r*.48,d*.3);
        return mesh(parent,new T.ExtrudeGeometry(s,{depth:d,bevelSegments:4,bevelSize:v,bevelThickness:v,curveSegments:6}),m,x,y,z-d/2);
    }
    function rod(parent,m,a,b,r){
        const p=new T.Vector3(...a),q=new T.Vector3(...b),mid=p.clone().lerp(q,.5);
        const obj=mesh(parent,new T.CylinderGeometry(r,r,p.distanceTo(q),18),m,...mid.toArray());
        obj.quaternion.setFromUnitVectors(new T.Vector3(0,1,0),q.sub(p).normalize());
        return obj;
    }
    const key=new T.DirectionalLight(0xffefd1,2.5);key.position.set(-4,7,5);
    scene.add(key,new T.HemisphereLight(0xffedd6,0x56422b,1));
    const rim=new T.PointLight(0xffe5bd,36);rim.position.set(2.5,4.2,-2);scene.add(rim);
    const sweep=new T.PointLight(0xfff2db,10);scene.add(sweep);
    const vault=group(scene,0,1.77,0);
    vault.rotation.y=-.28;
    bevel(vault,dark,3.47,3.35,2.28,.2,0,0,0);
    for(const [w,h,d,r,z,m] of [[3.49,3.37,.09,.18,1.11,gold],[3.39,3.27,.1,.17,1.17,black],[3.21,3.09,.07,.13,1.24,champagne],[3.15,3.03,.1,.12,1.29,bronze],[3.06,2.94,.09,.1,1.34,black],[2.94,2.82,.06,.1,1.4,gold],[2.89,2.77,.06,.09,1.44,dark]]){
        bevel(vault,m,w,h,d,r,0,0,z);
    }
    for(const z of [-1.02,-.91,.94]) bevel(vault,gold,3.5,3.38,.025,.21,0,0,z);
    for(const x of [-1.32,1.32]) for(const y of [-1.25,1.25]) disc(vault,champagne,1.49,.046,.036,x,y);
    for(const y of [-.93,.93]){
        for(const [dy,h,m] of [[0,.42,gold],[-.23,.07,champagne],[.23,.07,champagne],[0,.025,black]])
            mesh(vault,new T.CylinderGeometry(.102,.102,h,28),m,1.54,y+dy,1.4);
    }
    const labelMap=paint(1024,170,(ctx,w,h)=>{
        ctx.font='87px Georgia';ctx.fillStyle='#e1c79b';ctx.textAlign='center';ctx.fillText('P A S S H O L D E R',w/2,122);
    });
    mesh(vault,new T.PlaneGeometry(2.48,.412),new T.MeshBasicMaterial({map:labelMap,transparent:true,toneMapped:false}),0,1.092,1.497);
    const dial=group(vault,0,-.18,1.5);
    disc(dial,gold,0,1.007,.1);disc(dial,black,.063,.97,.075);
    ring(dial,champagne,.12,.913,.025);
    disc(dial,bronze,.13,.746,.083);disc(dial,dark,.18,.696,.038);
    for(let n=0;n<60;n++){
        const a=pi*n/30;
        const tick=box(dial,champagne,.855*Math.sin(a),.855*Math.cos(a),.12,n%5?.009:.018,n%5?.036:.066,.026);
        tick.rotation.z=-a;
    }
    // Turned edges and laser markings on the chapter ring.
    for(const r of [.713,.732,.943,.99]) ring(dial,champagne,.146,r,.005);
    const engraving=paint(1024,1024,ctx=>{
        ctx.translate(512,512);ctx.textAlign='center';ctx.font='24px Georgia';ctx.fillStyle='#ecd9b9';
        for(let i=0;i<12;i++){
            ctx.fillText(String(i*5).padStart(2,'0'),0,-376);ctx.rotate(pi/6);
        }
    });
    mesh(dial,new T.PlaneGeometry(2,2),new T.MeshBasicMaterial({map:engraving,transparent:true}),0,0,.18);
    const wheel=group(dial,0,0,.31);
    ring(wheel,gold,.025,.555,.07);
    ring(wheel,champagne,.045,.614,.009);
    for(let i=0;i<5;i++){
        const a=2*pi*i/5;
        const x=.549*Math.sin(a),y=.549*Math.cos(a);
        rod(wheel,gold,[0,0,.1],[x,y,.025],.044);
        sphere(wheel,champagne,x,y,.025,.077);
    }
    disc(wheel,bronze,.1,.268,.18);disc(wheel,champagne,.2,.239,.05);disc(wheel,black,.234,.202,.03);
    const monogram=paint(160,160,ctx=>{ctx.fillStyle='#ffdf96';ctx.font='bold 140px Georgia';ctx.fillText('P',37,130);});
    mesh(wheel,new T.PlaneGeometry(.34,.34),new T.MeshBasicMaterial({map:monogram,transparent:true}),0,0,.26);
    const led=solid(0xf0dab3);
    sphere(vault,led,0,-1.28,1.5,.035);
    // Faceted gems with a flat table, crown, girdle and pointed pavilion.
    const cut=[];
    for(let i=0;i<12;i++){
        const v=(j,r,h)=>[r*Math.sin(j*pi/6),h,r*Math.cos(j*pi/6)];
        const a=v(i,1,0),b=v(i+1,1,0),c=v(i+.5,.56,.42),d=v(i+1.5,.56,.42);
        cut.push(...a,...b,...c,...c,...b,...d,...c,...d,0,.42,0,...b,...a,0,-.92,0);
    }
    const crystal=new T.BufferGeometry();
    crystal.setAttribute('position',new T.Float32BufferAttribute(cut,3));crystal.computeVertexNormals();
    const facets=[];
    for(let i=0;i<cut.length/9;i++){
        const shade=[0xffffff,0x9ebbd7,0x577090,0xffffff,0xe6faff,0x7594ae,0xd6f4ff][(i*13)%7];
        const color=new T.Color(shade);
        for(let j=0;j<3;j++) facets.push(...color.toArray());
    }
    crystal.setAttribute('color',new T.Float32BufferAttribute(facets,3));
    const jewel=(p,x,y,z,s,m=diamond)=>{
        const j=mesh(p,crystal,m,x,y,z);j.scale.setScalar(s);j.rotation.set(.24,x*8,-.19);return j;
    };
    const barGeo=new T.CylinderGeometry(.55,.69,.28,4,1);
    barGeo.rotateY(pi/4);barGeo.scale(1.36,1,.64);
    const bars=group(scene,1.93,0,1.46);bars.rotation.y=-.43;
    for(const [x,y,z] of [[-.53,.16,.16],[.57,.16,0],[0,.45,0],[.42,.16,-.7],[.1,.735,-.12]]){
        mesh(bars,barGeo,gold,x,y,z);
        box(bars,bronze,x,y+.142,z,.36,.008,.13);
        box(bars,champagne,x,y+.146,z,.32,.008,.105);
    }
    const gems=[jewel(scene,-1.9,.45,1.78,.54),jewel(scene,-2.64,.24,1.42,.29),jewel(scene,1.19,.23,2.39,.28),jewel(scene,2.64,.22,1.91,.21),jewel(scene,-1.25,.16,2.32,.18,gem),jewel(scene,2.02,1.05,1.28,.26)];
    const coinGeo=new T.CylinderGeometry(.18,.18,.045,28);
    for(let i=0;i<33;i++){
        const x=i<14?-2.43:i<24?2.68:-.74+Math.sin(i*72)*.64;
        const y=i<14?i:i<24?i-14:0;
        mesh(scene,coinGeo,i%3?gold:champagne,x,.03+y*.051,i<24?.65:2.12+.23*Math.cos(i*4));
    }
    // Necklace draped over the upper corner and a pendant on the velvet below.
    function chain(points,count,scale){
        const path=new T.CatmullRomCurve3(points.map(p=>new T.Vector3(...p)));
        const link=new T.TorusGeometry(.043*scale,.012*scale,6,12);
        for(let i=0;i<=count;i++){
            const t=i/count;
            const o=mesh(scene,link,i%2?gold:champagne,...path.getPointAt(t).toArray());
            o.quaternion.setFromUnitVectors(new T.Vector3(0,1,0),path.getTangentAt(t));
            o.rotateY(i%2?1.02:.1);o.scale.y=1.35;
        }
    }
    chain([[.55,3.53,.44],[1.08,3.56,1.1],[1.37,3.4,1.62],[1.56,2.5,1.7],[1.91,2.06,1.2],[2.05,2.48,.86],[1.84,3.45,.48],[1.5,3.53,.14]],79,.88);
    jewel(scene,1.88,1.9,1.25,.17,gem);
    chain([[-2.55,.095,1.87],[-1.55,.085,2.53],[.05,.095,2.86],[1.32,.1,2.58],[2.55,.12,2.21]],69,1.02);
    jewel(scene,.02,.18,2.92,.23);
    // A gloved hand reaches in from outside the frame. The dial resists each pull.
    const grip=group(dial);
    const leather=metal(0x101114,.12,.58);
    const seam=metal(0x282827,.12,.64);
    function sweepTube(parent,material,points,r){
        const path=new T.CatmullRomCurve3(points.map(p=>new T.Vector3(...p)));
        return mesh(parent,new T.TubeGeometry(path,20,r,10,false),material,0,0,0);
    }
    const palm=sphere(grip,leather,-.19,0,.13,.29,.235,.115);
    palm.rotation.y=.2;
    for(let i=0;i<4;i++){
        const y=.144-i*.099,x=.084-.018*Math.abs(i-1);
        const path=[[-.235,y,.178],[-.055,y,.21],[x,y,.156],[x+.023,y,.055],[x-.01,y,-.017]];
        sweepTube(grip,leather,path,i===3?.047:.053);
        sphere(grip,leather,x-.01,y,-.017,.048);
        sweepTube(grip,seam,[[-.31,y*.76,.204],[-.17,y,.244],[-.05,y,.26]],.003);
    }
    sweepTube(grip,leather,[[-.28,.08,.13],[-.19,.21,.088],[-.089,.193,.018],[-.06,.125,-.039]],.068);
    sphere(grip,leather,-.06,.125,-.039,.066);
    rod(grip,leather,[-.27,-.01,.124],[-.78,-.18,.31],.18);
    rod(grip,cloth,[-.48,-.08,.235],[-4,-1.33,1.68],.25);
    rod(grip,seam,[-.47,-.078,.232],[-.495,-.087,.241],.251);
    // Soft contact shadows keep the product grounded without a per-frame shadow pass.
    const occlusion=paint(256,256,ctx=>{
        const gradient=ctx.createRadialGradient(128,128,0,128,128,128);
        gradient.addColorStop(0,'#000');gradient.addColorStop(.42,'#000c');gradient.addColorStop(1,'#0000');
        ctx.fillStyle=gradient;ctx.fillRect(0,0,256,256);
    });
    const shade=new T.MeshBasicMaterial({map:occlusion,transparent:true,depthWrite:false});
    const plane=new T.PlaneGeometry(1,1);
    function contact(x,z,w,h){
        const m=mesh(scene,plane,shade,x,.002,z);
        m.rotation.x=-pi/2;m.scale.set(w,h,1);
    }
    contact(0,.18,6.35,4.8);contact(1.95,1.4,3.3,2.1);
    for(const j of gems) contact(j.position.x,j.position.z,j.scale.x*3.2,j.scale.x*2);
    contact(-2.43,.65,.85,.7);contact(0,2.89,1.2,.45);
    // Batch identical parts in their parent's coordinate system.
    for(const parent of [scene,dial,bars,wheel,vault]){
        const batches=new Map();
        for(const item of parent.children){
            if(!item.isMesh || item.material.transparent) continue;
            const key=item.material.uuid+item.geometry.uuid;
            if(!batches.has(key)) batches.set(key,[]);
            batches.get(key).push(item);
        }
        for(const parts of batches.values()){
            if(parts.length<2) continue;
            const batch=new T.InstancedMesh(parts[0].geometry,parts[0].material,parts.length);
            parts.forEach((part,i)=>{
                part.updateMatrix();batch.setMatrixAt(i,part.matrix);parent.remove(part);
            });
            parent.add(batch);
        }
    }
    const ease=(t,a,b)=>T.MathUtils.smoothstep(t,a,b);
    let width=0,height=0;
    const maxRatio=Math.min(devicePixelRatio,2);
    let ratio=maxRatio;
    function resize(){
        width=canvas.clientWidth;height=canvas.clientHeight;
        if(!width || !height) return;
        const cap=Math.sqrt(1750000/(width*height));
        renderer.setDrawingBufferSize(width,height,Math.min(ratio,cap));
        camera.aspect=width/height;
        camera.updateProjectionMatrix();
        draw(elapsed%20);
    }
    adjust=slow=>{
        const next=T.MathUtils.clamp(ratio+(slow?-.2:.1),Math.min(.8,maxRatio),maxRatio);
        if(next!==ratio){ratio=next;resize();}
    };
    const focus=new T.Vector3(),hero=new T.Vector3(),macro=new T.Vector3();
    function draw(t){
        if(!width || !height) return;
        const phase=t*pi/10;
        const detail=ease(t,1.9,5.85)-ease(t,10.1,15.2);
        const reach=ease(t,5.05,6.85)-ease(t,8.66,10.04);
        const pull=ease(t,6.85,7.25)-ease(t,7.25,7.54)+ease(t,7.68,8.12)-ease(t,8.12,8.53);
        const distance=Math.max(9.95,12.68/camera.aspect);
        hero.set(1.8*Math.sin(phase)+.24,1.5+distance*.23,distance+.24*Math.cos(phase));
        macro.set(-1.65+.135*(t-5),2.04+.26*Math.sin(phase),1.95+Math.max(4.72,5.05/camera.aspect));
        camera.position.copy(hero).lerp(macro,detail);
        focus.set(-.51*detail,1.55+.21*detail,.62+1.05*detail);
        camera.lookAt(focus);
        sweep.position.set(5.4*Math.sin(phase*2-.8),3.2+.9*Math.cos(phase),4.1);
        key.intensity=2.1-reach*.85;
        wheel.rotation.z=pull*.078;
        led.color.setHex(reach>.94?0xe89563:0xf0dab3);
        grip.visible=reach>0;
        grip.position.set(-.556-3.6*(1-reach),-.044*pull-.55*(1-reach),.334+.85*(1-reach));
        grip.rotation.z=.078*pull;
        renderer.render(scene,camera);
    }
    new ResizeObserver(resize).observe(canvas);
    resize();
    stage.classList.add('ready');
    return draw;
}
