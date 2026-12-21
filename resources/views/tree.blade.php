@extends('layouts-app')
@section('title', 'Ёлка в лицах')
@push('head')
<style>
    html,body{height:100%;overflow:hidden}
    body{background:radial-gradient(ellipse at 50% 30%,#1b2f6b 0%,#0b1633 70%)}
    .stage{height:100vh;display:flex;align-items:center;justify-content:center;position:relative;padding-left:29vw}
    svg#tree{height:96vh;width:auto;max-width:100%}
    .side{position:absolute;left:3vw;top:50%;transform:translateY(-50%);text-align:center;max-width:26vw}
    .side .logo{display:block;width:20vw;max-width:100%;margin:0 auto 3vw}
    .qr{background:#fff;padding:1vw;border-radius:1vw;display:inline-block}
    .qr svg{width:14vw;height:14vw;display:block}
    /* Вертикальный ТВ и экраны 4:3: логотип и QR сверху, ёлка ниже */
    @media (max-aspect-ratio: 4/3){
        .stage{flex-direction:column;justify-content:flex-start;padding:2vh 0 0}
        .side{position:static;transform:none;max-width:none;width:92vw;display:grid;grid-template-columns:1fr;justify-items:center;gap:1.5vh;align-items:center;text-align:center;margin-bottom:1vh}
        .side .logo{width:min(36vw,30vh);margin:0}
        .qr{padding:1.6vw;border-radius:2vw}
        .qr svg{width:min(24vw,17vh);height:min(24vw,17vh)}
        svg#tree{height:64vh;width:auto;max-width:96vw;flex:none}
    }
    .orn{animation:drop 1.2s cubic-bezier(.3,1.4,.5,1) both}
    @keyframes drop{from{transform:translate(var(--x),-700px) scale(.6);opacity:0}to{transform:translate(var(--x),var(--y));opacity:1}}
    .snow{position:absolute;inset:0;pointer-events:none}
    .flake{position:absolute;top:-10px;width:6px;height:6px;border-radius:50%;background:#fff;opacity:.8;animation:fall linear infinite}
    @keyframes fall{to{transform:translateY(105vh)}}
    .fs-btn{position:fixed;right:2vw;bottom:2vw;width:clamp(44px,4vw,72px);height:clamp(44px,4vw,72px);display:flex;align-items:center;justify-content:center;border:0;border-radius:50%;background:rgba(255,255,255,.14);color:#fff;cursor:pointer;z-index:5;transition:background .2s,transform .2s}
    .fs-btn:hover,.fs-btn:focus-visible{background:rgba(255,255,255,.28);transform:scale(1.08);outline:none}
    .fs-btn svg{width:55%;height:55%}
    .is-fullscreen .fs-btn{display:none}
    .is-fullscreen{cursor:none}
</style>
@endpush
@section('content')
<div class="stage">
    <div class="snow" id="snow"></div>
    <div class="side">
        <img class="logo" src="/images/safaroff-logo-white.svg" alt="SAFAROFF">
        <div class="qr">{!! $qr !!}</div>
    </div>
    <svg id="tree" viewBox="0 0 600 736" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="g1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2f9e5b"/><stop offset="1" stop-color="#14603a"/></linearGradient>
            <radialGradient id="shine" cx=".35" cy=".3" r=".6"><stop offset="0" stop-color="#fff" stop-opacity=".4"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient>
            <radialGradient id="ballRim" cx=".5" cy=".5" r=".5"><stop offset=".7" stop-color="#0a1c48" stop-opacity="0"/><stop offset=".92" stop-color="#0a1c48" stop-opacity=".18"/><stop offset="1" stop-color="#06122f" stop-opacity=".45"/></radialGradient>
            <radialGradient id="ballGlow" cx=".27" cy=".23" r=".26"><stop offset="0" stop-color="#f2fdff" stop-opacity=".38"/><stop offset="1" stop-color="#bfeaff" stop-opacity="0"/></radialGradient>
            <linearGradient id="ballBottom" x1="0" y1="0" x2="0" y2="1"><stop offset=".72" stop-color="#cfe6ff" stop-opacity="0"/><stop offset="1" stop-color="#d9ecff" stop-opacity=".16"/></linearGradient>
            <linearGradient id="specular" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".95"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>
            <filter id="orbShadow" x="-30%" y="-30%" width="160%" height="170%"><feDropShadow dx="0" dy="3" stdDeviation="3" flood-color="#000" flood-opacity=".35"/></filter>
        </defs>
        <image href="/images/tree.webp" x="0" y="0" width="600" height="736"/>
        <g id="ornaments"></g>
    </svg>
</div>
<button type="button" class="fs-btn" id="fsBtn" title="На весь экран" aria-label="На весь экран" autofocus>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
</button>
@endsection
@push('scripts')
<script>
(function(){
    // Слоты на ветках: 28 штук, рассчитаны по форме ёлки на картинке. Координаты берутся из config/yolka.php → slot_coords.
    const slots=@json(config('yolka.slot_coords'));

    const NS='http://www.w3.org/2000/svg', layer=document.getElementById('ornaments'), shown=new Map();

    // Фото «натягивается» на шар: центр крупнее, к краям изображение сжимается, как на стеклянной игрушке.
    const wrapCache=new Map();
    function wrapOnSphere(url){
        if(wrapCache.has(url)) return wrapCache.get(url);
        const job=new Promise(resolve=>{
            const im=new Image();
            im.onload=()=>{
                const S=256, A=1.08, H=Math.round(S*A), src=document.createElement('canvas'); src.width=S; src.height=S;
                const sc=src.getContext('2d'); sc.drawImage(im,0,0,S,S);
                const sd=sc.getImageData(0,0,S,S).data;
                const out=document.createElement('canvas'); out.width=S; out.height=H;
                const oc=out.getContext('2d'), od=oc.createImageData(S,H), o=od.data;
                const R=S/2, Ry=H/2;
                for(let y=0;y<H;y++) for(let x=0;x<S;x++){
                    const nx=(x+.5-R)/R, ny=(y+.5-Ry)/Ry, d=Math.hypot(nx,ny), i=(y*S+x)*4;
                    if(d>=1){o[i+3]=0; continue;}
                    // радиус в исходном фото: смесь линейного и сферического отображения
                    const rs=d<1e-6?0:(0.45*d+0.55*(2/Math.PI)*Math.asin(d))/d;
                    const sx=Math.min(S-1.001,Math.max(0,R+nx*rs*R*0.96)), sy=Math.min(S-1.001,Math.max(0,R+ny*A*rs*R*0.96));
                    const x0=sx|0,y0=sy|0,fx=sx-x0,fy=sy-y0;
                    for(let c=0;c<3;c++){
                        const a=sd[(y0*S+x0)*4+c], b=sd[(y0*S+x0+1)*4+c], cc=sd[((y0+1)*S+x0)*4+c], dd=sd[((y0+1)*S+x0+1)*4+c];
                        o[i+c]=(a*(1-fx)+b*fx)*(1-fy)+(cc*(1-fx)+dd*fx)*fy;
                    }
                    o[i+3]=d>0.985?255*(1-d)/0.015:255;
                }
                oc.putImageData(od,0,0);
                // Цвет самого верха фото: им закрашивается шейка, чтобы она сливалась с шаром
                let rr=0,gg=0,bb=0,n=0;
                for(let y=Math.round(H*0.04);y<Math.round(H*0.12);y++) for(let x=Math.round(S*0.35);x<Math.round(S*0.65);x++){const j=(y*S+x)*4; if(o[j+3]>200){rr+=o[j];gg+=o[j+1];bb+=o[j+2];n++;}}
                const color=n?`rgb(${Math.round(rr/n)},${Math.round(gg/n)},${Math.round(bb/n)})`:null;
                resolve({url:out.toDataURL('image/png'),color});
            };
            im.onerror=()=>resolve({url,color:null});
            im.src=url;
        });
        wrapCache.set(url,job);
        return job;
    }

    // Глянцевый шар: фото гостя внутри, объёмный блик, затемнение по краю и настоящий золотой колпачок с петелькой (images/ball-cap.webp).
    function make(p){
        const [x,y]=slots[p.slot]||[300,400], r=p.size*0.33, k=r/793, ry=r*1.08;
        const g=document.createElementNS(NS,'g'); g.setAttribute('class','orn'); g.style.setProperty('--x',x+'px'); g.style.setProperty('--y',y+'px'); g.style.transform=`translate(${x}px,${y}px)`;
        // Контур: вытянутый шар с шейкой наверху
        const f=n=>(n*r).toFixed(2);
        const rim=(a,b,k)=>{const P=t=>[(r*k*Math.cos(t*Math.PI/180)).toFixed(2),(ry*k*Math.sin(t*Math.PI/180)).toFixed(2)];const [x1,y1]=P(a),[x2,y2]=P(b);return `M ${x1} ${y1} A ${(r*k).toFixed(2)} ${(ry*k).toFixed(2)} 0 0 1 ${x2} ${y2}`;};
        const body=`M ${f(-0.2)} ${f(-1.1)} L ${f(0.2)} ${f(-1.1)} L ${f(0.2)} ${f(-0.99)} L ${f(-0.2)} ${f(-0.99)} Z`;
        g.innerHTML=`
            <g filter="url(#orbShadow)">
                <g class="base" fill="#1c3f7a"><ellipse rx="${r*0.975}" ry="${ry*0.975}"/><path d="${body}"/></g>
                <image class="face" x="${-r}" y="${-ry}" width="${2*r}" height="${2*ry}" preserveAspectRatio="none"/>
                <ellipse rx="${r}" ry="${ry}" fill="url(#ballRim)"/>
                <ellipse rx="${r}" ry="${ry}" fill="url(#ballBottom)"/>
                <ellipse rx="${r}" ry="${ry}" fill="url(#ballGlow)"/>
                <path d="M ${f(-0.14)} ${f(-1.12)} C ${f(-0.14)} ${f(-1.0)} ${f(-0.2)} ${f(-0.97)} ${f(-0.3)} ${f(-0.9)}" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="${r*0.05}" stroke-linecap="round"/>
                <path d="${rim(-168,-104,0.93)}" fill="none" stroke="url(#specular)" stroke-width="${r*0.075}" stroke-linecap="round"/>
                <path d="${rim(-96,-80,0.93)}" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="${r*0.05}" stroke-linecap="round"/>
                <ellipse cx="${-r*0.62}" cy="${-ry*0.5}" rx="${r*0.07}" ry="${r*0.035}" transform="rotate(-50 ${-r*0.62} ${-ry*0.5})" fill="#fff" fill-opacity=".9"/>
                <circle cx="${r*0.46}" cy="${ry*0.62}" r="${r*0.05}" fill="#fff" fill-opacity=".5"/>
                <image href="/images/ball-cap.webp" x="${-214*k}" y="${-1164*k-0.115*r}" width="${450*k}" height="${412*k}"/>
            </g>`;
        wrapOnSphere(p.url).then(w=>{ g.querySelector('.face').setAttribute('href',w.url); if(w.color) g.querySelector('.base').setAttribute('fill',w.color); });
        return g;
    }

    async function tick(){
        try{
            const list=await (await fetch('{{ route('tree.feed', [], false) }}',{cache:'no-store'})).json();
            const ids=new Set(list.map(p=>p.id));
            for(const [id,e] of shown){ const p=list.find(x=>x.id===id); if(!p||p.slot+':'+p.size!==e.key){ e.el.remove(); shown.delete(id);} }
            list.forEach(p=>{ if(!shown.has(p.id)){ const el=make(p); layer.appendChild(el); shown.set(p.id,{el,key:p.slot+':'+p.size}); }});
        }catch(e){}
    }
    tick(); setInterval(tick,2000);

    // Полный экран по кнопке: браузер разрешает его только после действия пользователя. Кнопка в фокусе — на пульте ТВ хватит OK.
    const root=document.documentElement, fsBtn=document.getElementById('fsBtn');
    const isFullscreen=()=>!!(document.fullscreenElement||document.webkitFullscreenElement);
    function enterFullscreen(){
        if(isFullscreen()) return;
        const request=root.requestFullscreen||root.webkitRequestFullscreen;
        if(request){ try{ const r=request.call(root); if(r&&r.catch) r.catch(()=>{}); }catch(e){} }
    }
    function syncFullscreen(){ document.body.classList.toggle('is-fullscreen',isFullscreen()); }
    fsBtn.addEventListener('click',enterFullscreen);
    document.addEventListener('fullscreenchange',syncFullscreen);
    document.addEventListener('webkitfullscreenchange',syncFullscreen);
    if(!(root.requestFullscreen||root.webkitRequestFullscreen)) fsBtn.remove(); else fsBtn.focus();

    const snow=document.getElementById('snow');
    for(let i=0;i<40;i++){const f=document.createElement('div');f.className='flake';f.style.left=Math.random()*100+'%';f.style.animationDuration=(6+Math.random()*8)+'s';f.style.animationDelay=(-Math.random()*10)+'s';f.style.width=f.style.height=(3+Math.random()*5)+'px';snow.appendChild(f);}
})();
</script>
@endpush
