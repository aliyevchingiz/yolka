@extends('layouts-app')
@section('title', 'Yeni il yolkası')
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
    .fs-btn{position:fixed;right:2vw;top:2vw;width:clamp(44px,4vw,72px);height:clamp(44px,4vw,72px);display:flex;align-items:center;justify-content:center;border:0;border-radius:50%;background:rgba(255,255,255,.14);color:#fff;cursor:pointer;z-index:5;transition:background .2s,transform .2s}
    .fs-btn:hover,.fs-btn:focus-visible{background:rgba(255,255,255,.28);transform:scale(1.08);outline:none}
    .fs-btn svg{width:55%;height:55%}
    .is-fullscreen .fs-btn{display:none}
    .is-fullscreen.idle{cursor:none}

    /* Шар под курсором: чуть крупнее, рядом всплывает пожелание */
    #ornaments>g{cursor:pointer}
    #ornaments>g>g{transition:transform .25s cubic-bezier(.3,1.5,.5,1);transform-box:fill-box;transform-origin:center}
    #ornaments>g.hover>g{transform:scale(1.18)}
    .tip{position:fixed;left:0;top:0;z-index:7;pointer-events:none;opacity:0;visibility:hidden;transform:translate(-50%,-100%);transition:opacity .2s,visibility .2s}
    .tip.below{transform:translate(-50%,0)}
    .tip.on{opacity:1;visibility:visible}
    .tip-card{position:relative;display:flex;gap:1.4vh;align-items:center;max-width:min(46vh,30vw);padding:1.3vh 1.8vh;border-radius:2vh;background:rgba(16,27,61,.94);border:.25vh solid #ffd37a;box-shadow:0 1vh 4vh rgba(0,0,0,.45),0 0 3vh rgba(255,211,122,.25)}
    .tip.on .tip-card{animation:tipIn .3s cubic-bezier(.2,1.4,.4,1)}
    @keyframes tipIn{from{transform:scale(.7) translateY(1vh);opacity:0}to{transform:none;opacity:1}}
    .tip-card::after{content:"";position:absolute;left:calc(50% + var(--arrow,0px));bottom:-1.1vh;width:1.8vh;height:1.8vh;background:inherit;border:inherit;border-top:0;border-left:0;transform:translateX(-50%) rotate(45deg)}
    .tip.below .tip-card::after{bottom:auto;top:-1.1vh;transform:translateX(-50%) rotate(225deg)}
    .tip img{width:7vh;height:7vh;border-radius:50%;object-fit:cover;flex:none;border:.3vh solid #ffd37a}
    .tip-title{font-size:1.7vh;font-weight:700;color:#ffd37a;margin-bottom:.4vh}
    .tip-text{font-size:2.3vh;line-height:1.3;color:#fff;word-break:break-word}
    .tip-text.muted{color:#b9c3e0}

    /* Санта на санях: пролетает над ёлкой и роняет подарок на случайный шар */
    .sleigh{position:fixed;left:0;top:0;z-index:4;width:clamp(240px,24vw,520px);display:none;pointer-events:none;filter:drop-shadow(0 0 1.2vh rgba(255,211,122,.55));will-change:transform}
    .sleigh svg{width:100%;height:auto;display:block}
    .leg{transform-box:fill-box;animation:gallop .5s ease-in-out infinite alternate}
    .leg.f{transform-origin:0 0}.leg.b{transform-origin:100% 0;animation-delay:-.25s}
    @keyframes gallop{from{transform:rotate(-14deg)}to{transform:rotate(16deg)}}
    .trail{position:fixed;left:0;top:0;z-index:4;width:.8vh;height:.8vh;border-radius:50%;pointer-events:none;background:#fff3c4;box-shadow:0 0 1vh #ffd37a;animation:trail 1.3s ease-out forwards}
    @keyframes trail{to{opacity:0;transform:translate(var(--tx),var(--ty)) scale(.2)}}
    .gift{position:fixed;left:0;top:0;z-index:5;pointer-events:none}
    .gift svg{width:100%;height:auto;display:block;overflow:visible}
    .confetti{position:fixed;left:0;top:0;z-index:5;width:.9vh;height:.5vh;pointer-events:none}

    /* Обратный отсчёт под QR */
    .count{margin-top:2.4vw;line-height:1.2}
    .count-label{font-size:1.1vw;letter-spacing:.15em;text-transform:uppercase;color:#b9c3e0}
    .count-time{font-size:3.4vw;font-weight:700;font-variant-numeric:tabular-nums;color:#ffd37a;text-shadow:0 0 1.2vw rgba(255,211,122,.35)}
    .count-days{display:block;font-size:.5em;letter-spacing:.05em}
    @media (max-aspect-ratio: 4/3){ .count{margin-top:0} .count-label{font-size:1.8vh} .count-time{font-size:5vh} }

    /* Новый год: финальные секунды, салют, поздравление */
    .final{position:fixed;inset:0;z-index:5;display:none;align-items:center;justify-content:center;pointer-events:none;font-size:40vh;font-weight:800;color:rgba(255,255,255,.88);text-shadow:0 0 6vh rgba(255,211,122,.7)}
    .final.tick{animation:finalTick 1s ease-out}
    @keyframes finalTick{from{transform:scale(1.5);opacity:0}30%{opacity:1}to{transform:scale(1);opacity:.85}}
    .hny{position:fixed;inset:0;z-index:5;display:none;align-items:center;justify-content:center;pointer-events:none;text-align:center;white-space:pre-line;font-size:9vh;font-weight:800;line-height:1.1;color:#fff;text-shadow:0 0 4vh #ffd37a,0 .6vh 2vh rgba(0,0,0,.6);animation:hnyIn 1.6s cubic-bezier(.2,1.4,.4,1) both}
    @keyframes hnyIn{from{transform:scale(.3);opacity:0}to{transform:scale(1);opacity:1}}
    #fireworks{position:fixed;inset:0;z-index:4;pointer-events:none;width:100vw;height:100vh}

    /* Бегущая строка с пожеланиями */
    .ticker{position:fixed;left:0;right:0;bottom:0;height:6vh;z-index:3;display:none;align-items:center;overflow:hidden;background:linear-gradient(90deg,rgba(58,42,0,.75),rgba(16,27,61,.75));border-top:.25vh solid rgba(255,211,122,.5)}
    .ticker-track{display:flex;white-space:nowrap;font-size:2.8vh;color:#fff;will-change:transform}
    .ticker-track span{padding-right:6vh}
    @keyframes tickerMove{from{transform:translateX(0)}to{transform:translateX(-50%)}}
</style>
@endpush
@section('content')
<div class="stage">
    <div class="snow" id="snow"></div>
    <div class="side">
        <img class="logo" src="/images/safaroff-logo-white.svg" alt="SAFAROFF">
        <div class="qr">{!! $qr !!}</div>
        <div class="count">
            <div class="count-label" id="countLabel">Yeni ilə qədər</div>
            <div class="count-time" id="countTime">—</div>
        </div>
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
<div class="tip" id="tip"><div class="tip-card"><img alt=""><div><div class="tip-title"></div><div class="tip-text"></div></div></div></div>
<div class="sleigh" id="sleigh" aria-hidden="true">
    <svg viewBox="0 0 360 120" xmlns="http://www.w3.org/2000/svg">
        <path d="M118 66 C150 52 170 50 196 48 M196 48 C230 44 250 44 284 42" fill="none" stroke="#ffd37a" stroke-width="1.6"/>
        <g transform="translate(212 66)">
            <g class="leg b"><path d="M-14 4 L-28 14 L-36 11" fill="none" stroke="#7a4a26" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g>
            <g class="leg f"><path d="M14 4 L28 14 L34 10" fill="none" stroke="#7a4a26" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g>
            <ellipse rx="22" ry="9.5" fill="#9a6232"/><ellipse cx="-23" cy="-4" rx="4" ry="3" fill="#f4e6d0"/>
            <path d="M12 -4 L20 -22 L29 -20 L23 2 Z" fill="#9a6232"/>
            <ellipse cx="29" cy="-24" rx="9" ry="5.8" fill="#9a6232" transform="rotate(14 29 -24)"/>
            <path d="M26 -28 L21 -41 L14 -45 M21 -41 L25 -48 M31 -28 L33 -42 L29 -49 M33 -42 L38 -46" fill="none" stroke="#ffd37a" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="31" cy="-26" r="1.4" fill="#1a1200"/><path d="M14 -6 L24 -3" stroke="#d62839" stroke-width="3.5" stroke-linecap="round"/>
        </g>
        <g transform="translate(300 60)">
            <g class="leg b"><path d="M-14 4 L-28 14 L-36 11" fill="none" stroke="#7a4a26" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g>
            <g class="leg f"><path d="M14 4 L28 14 L34 10" fill="none" stroke="#7a4a26" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g>
            <ellipse rx="22" ry="9.5" fill="#9a6232"/><ellipse cx="-23" cy="-4" rx="4" ry="3" fill="#f4e6d0"/>
            <path d="M12 -4 L20 -22 L29 -20 L23 2 Z" fill="#9a6232"/>
            <ellipse cx="29" cy="-24" rx="9" ry="5.8" fill="#9a6232" transform="rotate(14 29 -24)"/>
            <path d="M26 -28 L21 -41 L14 -45 M21 -41 L25 -48 M31 -28 L33 -42 L29 -49 M33 -42 L38 -46" fill="none" stroke="#ffd37a" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="31" cy="-26" r="1.4" fill="#1a1200"/><circle cx="38" cy="-21" r="3" fill="#ff3b3b"/><path d="M14 -6 L24 -3" stroke="#d62839" stroke-width="3.5" stroke-linecap="round"/>
        </g>
        <circle cx="38" cy="52" r="15" fill="#7a4a26"/><path d="M34 37 L42 37 L40 42 L36 42 Z" fill="#ffd37a"/>
        <circle cx="66" cy="54" r="14" fill="#d62839"/>
        <circle cx="70" cy="36" r="8" fill="#f2c9a5"/>
        <path d="M62 44 Q70 56 78 44 Q76 38 70 40 Q64 38 62 44 Z" fill="#fff"/>
        <path d="M61 33 Q66 20 82 22 L78 31 Z" fill="#d62839"/><rect x="60" y="31" width="20" height="4.5" rx="2.2" fill="#fff"/><circle cx="84" cy="23" r="3.6" fill="#fff"/>
        <path d="M80 56 L102 66" stroke="#d62839" stroke-width="5" stroke-linecap="round"/><circle cx="103" cy="66" r="3" fill="#fff"/>
        <path d="M14 46 Q8 46 10 54 L18 84 Q20 90 30 90 L96 90 Q110 90 114 70 L104 70 Q100 80 88 80 L34 80 Q28 80 26 72 L22 54 Q20 46 14 46 Z" fill="#c8102e"/>
        <path d="M22 66 L104 66 L104 72 Q100 80 88 80 L34 80 Q28 80 26 72 Z" fill="#c8102e"/>
        <path d="M24 70 L102 70" stroke="#ffd37a" stroke-width="2.2"/>
        <path d="M26 90 L26 100 M86 90 L86 100 M4 100 L112 100 Q126 100 126 88" fill="none" stroke="#ffd37a" stroke-width="3.6" stroke-linecap="round"/>
    </svg>
</div>
<canvas id="fireworks"></canvas>
<div class="final" id="final"></div>
<div class="hny" id="hny"></div>
<div class="ticker" id="ticker"><div class="ticker-track" id="tickerTrack"></div></div>
<button type="button" class="fs-btn" id="fsBtn" title="Tam ekran" aria-label="Tam ekran" autofocus>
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
        const g=document.createElementNS(NS,'g'); g.setAttribute('class','orn'); g.dataset.id=p.id; g.dataset.r=r; g.style.setProperty('--x',x+'px'); g.style.setProperty('--y',y+'px'); g.style.transform=`translate(${x}px,${y}px)`;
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
        if(gifted.has(p.id)) addBow(g,false);
        return g;
    }

    async function tick(){
        try{
            const list=await (await fetch('{{ route('tree.feed', [], false) }}',{cache:'no-store'})).json();
            for(const [id,e] of shown){ const p=list.find(x=>x.id===id); if(!p||p.slot+':'+p.size!==e.key){ if(tipFor===id) hideTip(); e.el.remove(); shown.delete(id);} else { e.p=p; } }
            list.forEach(p=>{ if(!shown.has(p.id)){ const el=make(p); layer.appendChild(el); shown.set(p.id,{el,p,key:p.slot+':'+p.size}); }});
        }catch(e){}
    }
    // ===== Всплывающее пожелание над шаром (наведение курсора или касание) =====
    const tip=document.getElementById('tip'), tipImg=tip.querySelector('img'), tipTitle=tip.querySelector('.tip-title'), tipText=tip.querySelector('.tip-text');
    let tipFor=null, tipTimer=0;
    function showTip(id,title,ms){
        const e=shown.get(id); if(!e) return;
        clearTimeout(tipTimer);
        if(tipFor!==null && shown.has(tipFor)) shown.get(tipFor).el.classList.remove('hover');
        tipFor=id; e.el.classList.add('hover');
        tipImg.src=e.p.url;
        tipTitle.textContent=title||''; tipTitle.hidden=!title;
        tipText.textContent=e.p.wish||'Yeni iliniz mübarək! 🎄'; tipText.classList.toggle('muted',!e.p.wish);
        tip.classList.remove('on'); void tip.offsetWidth;
        placeTip(e.el); tip.classList.add('on');
        if(ms) tipTimer=setTimeout(hideTip,ms);
    }
    function placeTip(el){
        const b=el.getBoundingClientRect(), w=tip.offsetWidth, h=tip.offsetHeight, gap=innerHeight*0.02, cx=b.left+b.width/2;
        const below=b.top-h-gap<8, x=Math.max(w/2+8,Math.min(innerWidth-w/2-8,cx));
        tip.classList.toggle('below',below);
        tip.style.left=x+'px'; tip.style.top=(below?b.bottom+gap:b.top-gap)+'px';
        tip.style.setProperty('--arrow',(cx-x)+'px');
    }
    function hideTip(){
        clearTimeout(tipTimer);
        if(tipFor!==null && shown.has(tipFor)) shown.get(tipFor).el.classList.remove('hover');
        tipFor=null; tip.classList.remove('on');
    }
    const ballId=target=>{ const g=target.closest&&target.closest('#ornaments > g'); return g?Number(g.dataset.id):null; };
    layer.addEventListener('pointerover',ev=>{ if(ev.pointerType!=='mouse') return; const id=ballId(ev.target); if(id!==null && id!==tipFor) showTip(id); });
    layer.addEventListener('pointerout',ev=>{ if(ev.pointerType!=='mouse') return; const id=ballId(ev.target); if(id!==null && ballId(ev.relatedTarget||document.body)!==id && tipFor===id) hideTip(); });
    layer.addEventListener('click',ev=>{ const id=ballId(ev.target); if(id===null) return; if(ev.pointerType!=='mouse' && tipFor===id){ hideTip(); } else { showTip(id,'',ev.pointerType==='mouse'?0:6000); } });

    // ===== Санта на санях: раз в несколько минут пролетает и дарит подарок случайному шару =====
    // Для проверки: /tree?santa=5 — первый полёт через 5 секунд, потом каждые 25 секунд.
    const gifted=new Set((()=>{ try{ return JSON.parse(localStorage.getItem('yolka_gifted')||'[]'); }catch(e){ return []; } })());
    function addBow(g,animate){
        if(g.querySelector('.bow')) return;
        const r=Number(g.dataset.r), s=r/13, inner=g.firstElementChild;
        const bow=document.createElementNS(NS,'g'); bow.setAttribute('class','bow');
        bow.setAttribute('transform',`translate(${(r*0.62).toFixed(1)} ${(-r*0.72).toFixed(1)}) scale(${s.toFixed(2)}) rotate(18)`);
        bow.innerHTML='<path d="M-1 1 L-5 9 L-2 8 L0 11 Z M1 1 L5 9 L2 8 L0 11 Z" fill="#b81d2c"/><ellipse cx="-5" cy="-1" rx="5.5" ry="3.4" transform="rotate(-22 -5 -1)" fill="#e0283a" stroke="#8f1422" stroke-width=".8"/><ellipse cx="5" cy="-1" rx="5.5" ry="3.4" transform="rotate(22 5 -1)" fill="#e0283a" stroke="#8f1422" stroke-width=".8"/><circle r="2.3" fill="#ffd37a"/>';
        inner.appendChild(bow);
        if(animate) bow.animate([{opacity:0},{opacity:1}],{duration:400});
    }
    function confetti(x,y,size){
        const colors=['#ffd37a','#ff4d5e','#6bc7ff','#7dff9b','#ffffff','#ff9bf0'];
        for(let i=0;i<34;i++){
            const c=document.createElement('div'); c.className='confetti'; c.style.background=colors[i%colors.length];
            document.body.appendChild(c);
            const a=-Math.PI/2+(Math.random()-.5)*Math.PI*1.3, v=size*(1+Math.random()*1.6), dx=Math.cos(a)*v, dy=Math.sin(a)*v, rot=(Math.random()-.5)*900;
            c.animate([
                {transform:`translate(${x}px,${y}px) rotate(0deg)`,opacity:1},
                {transform:`translate(${x+dx}px,${y+dy}px) rotate(${rot/2}deg)`,opacity:1,offset:.45},
                {transform:`translate(${x+dx*1.3}px,${y+dy+size*2.4}px) rotate(${rot}deg)`,opacity:0}
            ],{duration:1600+Math.random()*600,easing:'cubic-bezier(.2,.7,.4,1)'}).finished.then(()=>c.remove(),()=>c.remove());
        }
    }
    const GIFT_SVG='<svg viewBox="0 0 40 46"><g class="box"><rect x="4" y="18" width="32" height="26" rx="2" fill="#d62839"/><rect x="17" y="18" width="6" height="26" fill="#ffd37a"/></g><g class="lid"><rect x="2" y="11" width="36" height="9" rx="2" fill="#ff4054"/><rect x="17" y="11" width="6" height="9" fill="#ffd37a"/><ellipse cx="14" cy="8" rx="6" ry="3.6" transform="rotate(-20 14 8)" fill="none" stroke="#ffd37a" stroke-width="2.6"/><ellipse cx="26" cy="8" rx="6" ry="3.6" transform="rotate(20 26 8)" fill="none" stroke="#ffd37a" stroke-width="2.6"/></g></svg>';
    async function dropGift(x0,y0,id){
        const e=shown.get(id); if(!e) return;
        const b=e.el.getBoundingClientRect(), size=Math.max(34,b.width*0.85), tx=b.left+b.width/2-size/2, ty=b.top+b.height*0.35-size;
        const gift=document.createElement('div'); gift.className='gift'; gift.style.width=size+'px'; gift.innerHTML=GIFT_SVG;
        document.body.appendChild(gift);
        const sx=x0-size/2, sy=y0;
        await gift.animate([
            {transform:`translate(${sx}px,${sy}px) rotate(-25deg) scale(.6)`},
            {transform:`translate(${(sx+tx)/2}px,${sy+(ty-sy)*0.35}px) rotate(10deg) scale(.9)`,offset:.45},
            {transform:`translate(${tx}px,${ty}px) rotate(0deg) scale(1)`}
        ],{duration:1700,easing:'cubic-bezier(.45,0,.75,1)',fill:'forwards'}).finished;
        if(!e.el.isConnected){ gift.remove(); return; }
        // Подарок открывается: крышка отлетает, конфетти, на шаре появляется бант
        gift.animate([{transform:`translate(${tx}px,${ty}px) scale(1)`},{transform:`translate(${tx}px,${ty+size*0.06}px) scale(1.12,.86)`},{transform:`translate(${tx}px,${ty}px) scale(1)`}],{duration:260,fill:'forwards'});
        await new Promise(r=>setTimeout(r,260));
        gift.querySelector('.lid').animate([{transform:'translate(0,0) rotate(0)'},{transform:'translate(14px,-26px) rotate(40deg)',opacity:0}],{duration:600,easing:'ease-out',fill:'forwards'});
        confetti(b.left+b.width/2,b.top+b.height*0.2,Math.max(40,b.width*1.4));
        addBow(e.el,true); gifted.add(id);
        try{ localStorage.setItem('yolka_gifted',JSON.stringify([...gifted])); }catch(err){}
        showTip(id,'🎁 Şaxta babadan hədiyyə!',6000);
        await gift.animate([{opacity:1},{opacity:0}],{duration:500,delay:350,fill:'forwards'}).finished;
        gift.remove();
    }
    const sleigh=document.getElementById('sleigh'); let flying=false;
    function trail(x,y){
        const d=document.createElement('div'); d.className='trail';
        d.style.left=x+'px'; d.style.top=y+'px';
        d.style.setProperty('--tx',(-20-Math.random()*40)+'px'); d.style.setProperty('--ty',(10+Math.random()*40)+'px');
        document.body.appendChild(d); d.addEventListener('animationend',()=>d.remove());
    }
    function santaFlight(){
        const balls=[...shown.entries()].filter(([,e])=>e.el.isConnected);
        if(flying || !balls.length || document.hidden) return;
        flying=true;
        let pool=balls.filter(([id])=>!gifted.has(id)); if(!pool.length) pool=balls;
        const targetId=pool[Math.floor(Math.random()*pool.length)][0];
        sleigh.style.display='block';
        const sw=sleigh.offsetWidth, sh=sleigh.offsetHeight, W=innerWidth, H=innerHeight;
        const y0=H*(0.05+Math.random()*0.07), dur=11000, start=performance.now();
        let dropped=false, lastTrail=0;
        function frame(now){
            const q=(now-start)/dur;
            if(q>=1){ sleigh.style.display='none'; flying=false; return; }
            const x=-sw+(W+sw*2)*q, y=y0+Math.sin(q*Math.PI*4)*H*0.025, tilt=-Math.cos(q*Math.PI*4)*4;
            sleigh.style.transform=`translate(${x}px,${y}px) rotate(${tilt}deg)`;
            const rx=x+sw*0.04, ry=y+sh*0.75;                 // задок саней — отсюда сыплются искры
            if(now-lastTrail>40){ trail(rx,ry); lastTrail=now; }
            const target=shown.get(targetId);
            if(!dropped && target){
                const b=target.el.getBoundingClientRect(), dropX=x+sw*0.2;
                if(dropX>=b.left+b.width/2-W*0.06){ dropped=true; dropGift(dropX,y+sh*0.55,targetId); }
            }
            requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }
    (function(){
        const test=parseInt(new URLSearchParams(location.search).get('santa'),10);
        const first=test>0?test*1000:60000, every=()=>test>0?25000:150000+Math.random()*60000;
        const loop=()=>{ santaFlight(); setTimeout(loop,every()); };
        setTimeout(loop,first);
    })();

    tick(); setInterval(tick,2000);

    // ===== Салют (canvas) =====
    const fireworks=(function(){
        const cv=document.getElementById('fireworks'), ctx=cv.getContext('2d'), colors=['#ffd37a','#ff6b6b','#6bc7ff','#7dff9b','#ff9bf0','#ffffff'];
        let parts=[], rockets=[], until=0, raf=0, lastLaunch=0;
        function resize(){ const k=window.devicePixelRatio||1; cv.width=innerWidth*k; cv.height=innerHeight*k; ctx.setTransform(k,0,0,k,0,0); }
        function launch(){ rockets.push({x:innerWidth*(0.12+Math.random()*0.76),y:innerHeight,vx:(Math.random()-.5)*2,vy:-(innerHeight*(0.011+Math.random()*0.006)),color:colors[Math.random()*colors.length|0]}); }
        function explode(r){ const n=50+(Math.random()*30|0), sp=innerHeight*0.004; for(let i=0;i<n;i++){ const a=Math.random()*Math.PI*2, v=sp*(0.4+Math.random()); parts.push({x:r.x,y:r.y,vx:Math.cos(a)*v,vy:Math.sin(a)*v,life:1,color:r.color}); } }
        function frame(ts){
            ctx.globalCompositeOperation='destination-out'; ctx.fillStyle='rgba(0,0,0,.22)'; ctx.fillRect(0,0,innerWidth,innerHeight);
            ctx.globalCompositeOperation='lighter';
            if(Date.now()<until && ts-lastLaunch>380){ launch(); if(Math.random()<.4) launch(); lastLaunch=ts; }
            rockets=rockets.filter(r=>{ r.x+=r.vx; r.y+=r.vy; r.vy+=innerHeight*0.00012; ctx.fillStyle=r.color; ctx.beginPath(); ctx.arc(r.x,r.y,2.2,0,7); ctx.fill(); if(r.vy>=-innerHeight*0.002){ explode(r); return false; } return true; });
            parts=parts.filter(q=>{ q.x+=q.vx; q.y+=q.vy; q.vy+=innerHeight*0.00005; q.vx*=.985; q.vy*=.985; q.life-=.012; if(q.life<=0) return false; ctx.globalAlpha=q.life; ctx.fillStyle=q.color; ctx.beginPath(); ctx.arc(q.x,q.y,2,0,7); ctx.fill(); ctx.globalAlpha=1; return true; });
            if(Date.now()<until||rockets.length||parts.length){ raf=requestAnimationFrame(frame); } else { ctx.clearRect(0,0,innerWidth,innerHeight); raf=0; }
        }
        window.addEventListener('resize',resize); resize();
        return { start(ms){ until=Math.max(until,Date.now()+ms); if(!raf) raf=requestAnimationFrame(frame); } };
    })();

    // ===== Обратный отсчёт до Нового года. Для проверки: /tree?newyear=15 — Новый год через 15 секунд =====
    (function(){
        const test=parseInt(new URLSearchParams(location.search).get('newyear'),10), now=new Date();
        const target=test>0?new Date(Date.now()+test*1000):new Date(now.getFullYear()+1,0,1), year=now.getFullYear()+1;
        const label=document.getElementById('countLabel'), time=document.getElementById('countTime'), finalEl=document.getElementById('final'), hny=document.getElementById('hny');
        const pad=n=>String(n).padStart(2,'0');
        if(!(test>0) && now.getMonth()===0 && now.getDate()===1){ label.textContent='Yeni iliniz mübarək!'; time.textContent='🎉 '+now.getFullYear(); return; }
        let lastSec=null;
        function celebrate(){
            finalEl.style.display='none';
            label.textContent='Yeni iliniz mübarək!'; time.textContent='🎉 '+year;
            hny.textContent=`${year}\nYeni iliniz mübarək!`; hny.style.display='flex';
            fireworks.start(45000);
            setTimeout(()=>{ hny.style.display='none'; },20000);
        }
        function step(){
            const left=Math.max(0,Math.ceil((target-Date.now())/1000));
            if(left===0){ celebrate(); return; }
            const d=Math.floor(left/86400), h=Math.floor(left%86400/3600), m=Math.floor(left%3600/60), s=left%60;
            time.innerHTML=(d?`<span class="count-days">${d} gün</span>`:'')+pad(h)+':'+pad(m)+':'+pad(s);
            if(left<=10 && left!==lastSec){ finalEl.style.display='flex'; finalEl.textContent=left; finalEl.classList.remove('tick'); void finalEl.offsetWidth; finalEl.classList.add('tick'); }
            lastSec=left;
            setTimeout(step,250);
        }
        step();
    })();

    // ===== Бегущая строка с пожеланиями гостей: опрос /tree/state =====
    function setTicker(list){
        const box=document.getElementById('ticker'), track=document.getElementById('tickerTrack');
        track.style.animation='none'; track.innerHTML='';
        if(!list.length){ box.style.display='none'; return; }
        box.style.display='flex';
        const probe=document.createElement('span'); probe.textContent=list.map(w=>'✦ '+w).join('     '); track.appendChild(probe);
        // Строка короче экрана — повторяем, чтобы лента шла без пустот
        const reps=Math.max(1,Math.ceil(innerWidth/Math.max(1,probe.offsetWidth)));
        const unit=Array(reps).fill(probe.textContent).join('     ');
        track.innerHTML='';
        for(let i=0;i<2;i++){ const s=document.createElement('span'); s.textContent=unit; track.appendChild(s); }
        requestAnimationFrame(()=>{ const halfWidth=track.scrollWidth/2; track.style.animation=`tickerMove ${Math.max(12,halfWidth/(innerWidth/10)).toFixed(1)}s linear infinite`; });
    }
    let lastWishes='';
    async function pollState(){
        try{
            const s=await (await fetch('{{ route('tree.state', [], false) }}',{cache:'no-store'})).json();
            const w=JSON.stringify(s.wishes);
            if(w!==lastWishes){ lastWishes=w; setTicker(s.wishes); }
        }catch(e){}
    }
    pollState(); setInterval(pollState,3000);

    // Полный экран по кнопке: браузер разрешает его только после действия пользователя. Кнопка в фокусе — на пульте ТВ хватит OK.
    const root=document.documentElement, fsBtn=document.getElementById('fsBtn');
    const isFullscreen=()=>!!(document.fullscreenElement||document.webkitFullscreenElement);
    function enterFullscreen(){
        if(isFullscreen()) return;
        const request=root.requestFullscreen||root.webkitRequestFullscreen;
        if(request){ try{ const r=request.call(root); if(r&&r.catch) r.catch(()=>{}); }catch(e){} }
    }
    function syncFullscreen(){ document.body.classList.toggle('is-fullscreen',isFullscreen()); }
    // На весь экран курсор прячется, но появляется при движении мыши — чтобы можно было навести на шар
    let idleTimer=0;
    document.addEventListener('mousemove',()=>{ document.body.classList.remove('idle'); clearTimeout(idleTimer); idleTimer=setTimeout(()=>document.body.classList.add('idle'),3000); });
    fsBtn.addEventListener('click',enterFullscreen);
    document.addEventListener('fullscreenchange',syncFullscreen);
    document.addEventListener('webkitfullscreenchange',syncFullscreen);
    if(!(root.requestFullscreen||root.webkitRequestFullscreen)) fsBtn.remove(); else fsBtn.focus();

    const snow=document.getElementById('snow');
    for(let i=0;i<40;i++){const f=document.createElement('div');f.className='flake';f.style.left=Math.random()*100+'%';f.style.animationDuration=(6+Math.random()*8)+'s';f.style.animationDelay=(-Math.random()*10)+'s';f.style.width=f.style.height=(3+Math.random()*5)+'px';snow.appendChild(f);}
})();
</script>
@endpush
