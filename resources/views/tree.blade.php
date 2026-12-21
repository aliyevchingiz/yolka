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
    .tip{position:fixed;left:0;top:0;z-index:7;width:max-content;pointer-events:none;opacity:0;visibility:hidden;transform:translate(-50%,-100%);transition:opacity .2s,visibility .2s}
    .tip.below{transform:translate(-50%,0)}
    .tip.on{opacity:1;visibility:visible}
    .tip-card{position:relative;display:flex;gap:1.4vh;align-items:center;max-width:min(46vh,30vw);padding:1.3vh 1.8vh;border-radius:2vh;background:rgba(16,27,61,.94);border:.25vh solid #ffd37a;box-shadow:0 1vh 4vh rgba(0,0,0,.45),0 0 3vh rgba(255,211,122,.25)}
    .tip.on .tip-card{animation:tipIn .3s cubic-bezier(.2,1.4,.4,1)}
    /* Telefon və şaquli ekran: 30vw çox dardır, mətn sütuna çevrilir */
    @media (max-aspect-ratio: 4/3){ .tip-card{max-width:min(46vh,86vw)} }
    @keyframes tipIn{from{transform:scale(.7) translateY(1vh);opacity:0}to{transform:none;opacity:1}}
    .tip-card::after{content:"";position:absolute;left:calc(50% + var(--arrow,0px));bottom:-1.1vh;width:1.8vh;height:1.8vh;background:inherit;border:inherit;border-top:0;border-left:0;transform:translateX(-50%) rotate(45deg)}
    .tip.below .tip-card::after{bottom:auto;top:-1.1vh;transform:translateX(-50%) rotate(225deg)}
    .tip img{width:7vh;height:7vh;border-radius:50%;object-fit:cover;flex:none;border:.3vh solid #ffd37a}
    .tip-title{font-size:1.7vh;font-weight:700;color:#ffd37a;margin-bottom:.4vh}
    .tip-text{font-size:2.3vh;line-height:1.3;color:#fff;word-break:break-word}
    .tip-text.muted{color:#b9c3e0}

    /* Санта на санях: пролетает над ёлкой и роняет подарок на случайный шар */
    .sleigh{position:fixed;left:0;top:0;z-index:4;width:clamp(220px,21vw,460px);display:block;pointer-events:none;filter:drop-shadow(0 0 1.2vh rgba(255,211,122,.55));will-change:transform}
    .sleigh svg{width:100%;height:auto;display:block;transform-origin:50% 50%}
    .sleigh.is3d{width:clamp(300px,30vw,660px);aspect-ratio:3/1;visibility:hidden}
    .fx3d{position:fixed;left:0;top:0;width:100vw;height:100vh;z-index:4;pointer-events:none}
    .gift.is3d svg{visibility:hidden}
    /* Yeni qonağın şarı qatarla gəlir */
    .cargo{position:fixed;left:0;top:0;z-index:5;border-radius:50%;background:#1c3f7a center/cover;border:.3vh solid #ffd37a;box-shadow:0 0 1.5vh rgba(255,211,122,.7);pointer-events:none}
    #ornaments g.waiting{opacity:0}
    #ornaments g.pop{animation:ballPop .6s ease-out both}
    @keyframes ballPop{from{opacity:0}to{opacity:1}}
    /* Siz buradasınız */
    .mine-ring{animation:ringPulse 1.2s ease-in-out infinite}
    @keyframes ringPulse{50%{opacity:.25}}
    .me-pin{position:fixed;left:0;top:0;z-index:6;display:none;pointer-events:none;transform:translate(-50%,-100%);padding:.7vh 1.6vh;border-radius:2vh;background:#ffd37a;color:#1a1200;font-weight:800;font-size:2.2vh;white-space:nowrap;box-shadow:0 .6vh 2vh rgba(0,0,0,.4);animation:pinBob 1.2s ease-in-out infinite}
    .me-pin::after{content:"";position:absolute;left:calc(50% + var(--arrow,0px));bottom:-.9vh;width:1.6vh;height:1.6vh;background:inherit;transform:translateX(-50%) rotate(45deg)}
    .me-pin.on{display:block}
    @keyframes pinBob{50%{margin-top:-1vh}}
    /* 🏆 Qartopu ustaları */
    .top3{margin-top:2vw}
    .top3[hidden]{display:none}
    .top3-title{font-size:1.1vw;letter-spacing:.12em;text-transform:uppercase;color:#b9c3e0;margin-bottom:.9vw}
    .top3-list{display:flex;justify-content:center;gap:1.4vw}
    .top3-item{position:relative;text-align:center;color:#ffd37a;font-weight:700;font-size:1.1vw}
    .top3-item img{width:4.2vw;height:4.2vw;border-radius:50%;object-fit:cover;border:.25vw solid #ffd37a;display:block;margin:0 auto .4vw}
    .top3-medal{position:absolute;top:-.7vw;left:-.5vw;font-size:1.7vw}
    @media (max-aspect-ratio: 4/3){ .top3{margin-top:0} .top3-title{font-size:1.6vh;margin-bottom:1vh} .top3-list{gap:2vh} .top3-item{font-size:1.8vh} .top3-item img{width:6vh;height:6vh;border-width:.3vh} .top3-medal{font-size:2.6vh;top:-1vh;left:-.8vh} }
    @media (max-width: 600px){ .top3{display:none!important} }
    /* Poster (admin paneldən) */
    .poster-view{position:fixed;inset:0;z-index:20;background:rgba(5,10,25,.94);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2vh}
    .poster-view img{max-height:84vh;max-width:92vw;border-radius:1vh;box-shadow:0 2vh 6vh rgba(0,0,0,.6)}
    .poster-dl{background:#ffd37a;color:#1a1200;font-weight:800;padding:1.4vh 3vh;border-radius:2vh;text-decoration:none;font-size:2.4vh}
    .credit{position:fixed;right:1vh;bottom:6.2vh;z-index:3;font-size:1.1vh;color:rgba(255,255,255,.35);pointer-events:none}
    .sball{position:fixed;left:0;top:0;z-index:5;width:2.6vh;height:2.6vh;margin:-1.3vh 0 0 -1.3vh;border-radius:50%;pointer-events:none;background:radial-gradient(circle at 35% 30%,#fff,#e3eeff 55%,#a9c2e6);box-shadow:0 0 1.2vh rgba(255,255,255,.85)}
    .puff{position:fixed;left:0;top:0;z-index:5;width:1vh;height:1vh;border-radius:50%;background:#fff;pointer-events:none;box-shadow:0 0 .8vh #fff}
    .say{position:fixed;left:0;top:0;z-index:6;pointer-events:none;padding:.8vh 1.6vh;border-radius:2vh;background:#fff;color:#0b1633;font-weight:800;font-size:2.4vh;white-space:nowrap;box-shadow:0 .6vh 2vh rgba(0,0,0,.35)}
    /* Ekrandan atmaq: əlcək + nişangah */
    .hand{position:fixed;left:0;top:0;z-index:6;width:14vh;pointer-events:none;display:none;transform-origin:50% 90%;filter:drop-shadow(0 .8vh 1.6vh rgba(0,0,0,.45))}
    .hand svg{width:100%;height:auto;display:block}
    .hand .held{transition:transform .25s cubic-bezier(.2,1.5,.4,1);transform-box:fill-box;transform-origin:center}
    .hand.empty .held{transform:scale(0)}
    .cross{position:fixed;left:0;top:0;z-index:6;width:6vh;height:6vh;margin:-3vh 0 0 -3vh;border:.35vh solid #ffd37a;border-radius:50%;pointer-events:none;display:none;box-shadow:0 0 1.2vh rgba(255,211,122,.6)}
    .cross::before,.cross::after{content:"";position:absolute;background:#ffd37a;left:50%;top:50%}
    .cross::before{width:.35vh;height:8vh;transform:translate(-50%,-50%)}
    .cross::after{width:8vh;height:.35vh;transform:translate(-50%,-50%)}
    body.aiming .hand,body.aiming .cross{display:block}
    body.aiming,body.aiming #ornaments>g{cursor:none}
    .cta{margin-top:1.6vw;font-size:1.15vw;line-height:1.35;color:#dbe6ff}
    .cta b{color:#ffd37a}
    @media (max-aspect-ratio: 4/3){ .cta{margin-top:0;font-size:2vh} }
    /* Telefonda (qonaq «Yolkaya bax» basıb): QR lazım deyil, əvəzinə ipucu */
    .phone-hint{display:none}
    @media (max-width: 600px){ .qr,.cta{display:none} .phone-hint{display:block;font-size:2.2vh;color:#ffd37a;font-weight:700} }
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
        <div class="cta">📸 Şəkil göndər, sonra<br><b>❄️ Şaxta babaya qartopu at!</b></div>
        <div class="phone-hint">👆 Ekrana toxun — Şaxta babaya qartopu at!</div>
        <div class="count">
            <div class="count-label" id="countLabel">Yeni ilə qədər</div>
            <div class="count-time" id="countTime">—</div>
        </div>
        <div class="top3" id="top3" hidden>
            <div class="top3-title">🏆 Qartopu ustaları</div>
            <div class="top3-list" id="top3List"></div>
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
        <circle cx="24" cy="55" r="11" fill="#7a4a26"/><path d="M21 44 L27 44 L26 48 L22 48 Z" fill="#ffd37a"/>
        <g id="snowMaiden">
            <path d="M43 40 Q37 52 41 66" fill="none" stroke="#f2c14e" stroke-width="3.6" stroke-linecap="round" stroke-dasharray="3 1.2"/>
            <circle cx="49" cy="58" r="11.5" fill="#4fa8ff"/><path d="M38 60 Q49 64 60 60" fill="none" stroke="#fff" stroke-width="2.4"/>
            <circle cx="49" cy="41" r="6.6" fill="#f2c9a5"/><circle cx="52" cy="43" r="1.3" fill="#ff9bb0"/>
            <path d="M41.5 38 Q49 26 56.5 38 Z" fill="#4fa8ff" stroke="#fff" stroke-width="1.4"/><circle cx="49" cy="31.5" r="1.8" fill="#fff"/>
            <path d="M58 58 L64 64" stroke="#4fa8ff" stroke-width="4.5" stroke-linecap="round"/><circle cx="65" cy="65" r="2.4" fill="#fff"/>
        </g>
        <g id="santa" transform="translate(12 0)">
            <circle cx="66" cy="54" r="14" fill="#d62839"/>
            <circle cx="70" cy="36" r="8" fill="#f2c9a5"/>
            <path d="M62 44 Q70 56 78 44 Q76 38 70 40 Q64 38 62 44 Z" fill="#fff"/>
            <path d="M61 33 Q66 20 82 22 L78 31 Z" fill="#d62839"/><rect x="60" y="31" width="20" height="4.5" rx="2.2" fill="#fff"/><circle cx="84" cy="23" r="3.6" fill="#fff"/>
            <path d="M80 56 L98 66" stroke="#d62839" stroke-width="5" stroke-linecap="round"/><circle cx="99" cy="66" r="3" fill="#fff"/>
        </g>
        <path d="M14 46 Q8 46 10 54 L18 84 Q20 90 30 90 L96 90 Q110 90 114 70 L104 70 Q100 80 88 80 L34 80 Q28 80 26 72 L22 54 Q20 46 14 46 Z" fill="#c8102e"/>
        <path d="M22 66 L104 66 L104 72 Q100 80 88 80 L34 80 Q28 80 26 72 Z" fill="#c8102e"/>
        <path d="M24 70 L102 70" stroke="#ffd37a" stroke-width="2.2"/>
        <path d="M26 90 L26 100 M86 90 L86 100 M4 100 L112 100 Q126 100 126 88" fill="none" stroke="#ffd37a" stroke-width="3.6" stroke-linecap="round"/>
    </svg>
</div>
<div class="me-pin" id="mePin">📍 Siz buradasınız</div>
<div class="credit">3D: WillowBoxArt · CC BY 4.0</div>
<div class="cross" id="cross"></div>
<div class="hand" id="hand" aria-hidden="true">
    <svg viewBox="0 0 100 150" xmlns="http://www.w3.org/2000/svg">
        <defs><radialGradient id="sbGrad" cx=".35" cy=".3" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".6" stop-color="#e6efff"/><stop offset="1" stop-color="#a9c2e6"/></radialGradient></defs>
        <circle class="held" cx="52" cy="30" r="21" fill="url(#sbGrad)"/>
        <ellipse cx="25" cy="78" rx="10" ry="19" transform="rotate(-28 25 78)" fill="#c41f33"/>
        <path d="M30 118 L30 64 Q30 40 53 40 Q76 40 76 64 L76 118 Z" fill="#d62839"/>
        <path d="M37 52 Q53 44 69 52" fill="none" stroke="#a5162a" stroke-width="2.5" stroke-linecap="round"/>
        <path d="M40 70 l4 4 l4 -4 l4 4 l4 -4 l4 4 l4 -4" fill="none" stroke="#fff" stroke-opacity=".7" stroke-width="2.2" stroke-linejoin="round"/>
        <rect x="24" y="110" width="58" height="28" rx="12" fill="#f4f7ff"/>
        <circle cx="34" cy="118" r="3" fill="#dfe7f5"/><circle cx="48" cy="126" r="3" fill="#dfe7f5"/><circle cx="62" cy="118" r="3" fill="#dfe7f5"/><circle cx="72" cy="128" r="3" fill="#dfe7f5"/>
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
    const myPhotoId=@json($myPhotoId);   // шар гостя, если он сам загрузил фото в этом браузере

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
        if(gifts[p.id]) addGiftMark(g,gifts[p.id],false);
        return g;
    }

    let feedLoaded=false;
    async function tick(){
        try{
            const list=await (await fetch('{{ route('tree.feed', [], false) }}',{cache:'no-store'})).json();
            for(const [id,e] of shown){ const p=list.find(x=>x.id===id); if(!p||p.slot+':'+p.size!==e.key){ if(tipFor===id) hideTip(); e.el.remove(); shown.delete(id);} else { e.p=p; } }
            const added=[];
            list.forEach(p=>{ if(!shown.has(p.id)){ const el=make(p); layer.appendChild(el); shown.set(p.id,{el,p,key:p.slot+':'+p.size}); added.push({p,el}); }});
            // Новый гость: шар привозит поезд (без 3D — обычное падение сверху), эльф и пряник прыгают
            if(added.length && feedLoaded){
                if(fx.deliver) added.forEach(a=>{ a.el.classList.remove('orn'); a.el.classList.add('waiting'); fx.deliver(a.p,a.el); });
                else if(fx.celebrate) fx.celebrate();
            }
            feedLoaded=true;
            renderTop3(); updateMine();
        }catch(e){}
    }
    // Шар, привезённый поездом, появляется на ветке
    function ballArrived(el){
        if(!el.isConnected) return;
        el.classList.remove('waiting'); el.classList.add('pop');
        const b=el.getBoundingClientRect(); confetti(b.left+b.width/2,b.top+b.height/2,Math.max(36,b.width));
        if(fx.celebrate) fx.celebrate();
        updateMine();
    }
    // «Siz buradasınız»: метка над шаром гостя (телефон после «Yolkaya bax»)
    const mePin=document.getElementById('mePin');
    function updateMine(){
        if(!myPhotoId) return;
        const e=shown.get(myPhotoId);
        if(!e || e.el.classList.contains('waiting')){ mePin.classList.remove('on'); return; }
        if(!e.el.querySelector('.mine-ring')){
            const r=Number(e.el.dataset.r), ring=document.createElementNS(NS,'ellipse');
            ring.setAttribute('class','mine-ring'); ring.setAttribute('rx',r*1.2); ring.setAttribute('ry',r*1.3);
            ring.setAttribute('fill','none'); ring.setAttribute('stroke','#ffd37a'); ring.setAttribute('stroke-width',r*0.12);
            e.el.insertBefore(ring,e.el.firstChild);
        }
        const b=e.el.getBoundingClientRect();
        mePin.classList.add('on');
        const cx=b.left+b.width/2, half=mePin.offsetWidth/2, x=Math.max(half+6,Math.min(innerWidth-half-6,cx));
        mePin.style.left=x+'px'; mePin.style.top=(b.top-innerHeight*0.012)+'px';
        mePin.style.setProperty('--arrow',(cx-x)+'px');
    }
    if(myPhotoId){ setInterval(updateMine,400); addEventListener('resize',updateMine); }
    // 🏆 Qartopu ustaları: три шара с наибольшим числом подарков (по данным этого экрана)
    let top3Sig='';
    function renderTop3(){
        const ids=[...shown.keys()].filter(id=>gifts[id]>0).sort((a,b)=>gifts[b]-gifts[a]||a-b).slice(0,3);
        const sig=ids.map(id=>id+':'+gifts[id]).join(','); if(sig===top3Sig) return; top3Sig=sig;
        document.getElementById('top3').hidden=!ids.length;
        document.getElementById('top3List').innerHTML=ids.map((id,i)=>`<div class="top3-item"><span class="top3-medal">${['🥇','🥈','🥉'][i]}</span><img src="${shown.get(id).p.url}" alt="">🎁 ${gifts[id]}</div>`).join('');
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
    // Клик мышью или касание (в Safari у click нет pointerType)
    const isMouse=ev=>ev.pointerType?ev.pointerType==='mouse':matchMedia('(hover: hover)').matches;
    const ballId=target=>{ const g=target.closest&&target.closest('#ornaments > g'); return g?Number(g.dataset.id):null; };
    layer.addEventListener('pointerover',ev=>{ if(ev.pointerType!=='mouse') return; const id=ballId(ev.target); if(id!==null && id!==tipFor) showTip(id); });
    layer.addEventListener('pointerout',ev=>{ if(ev.pointerType!=='mouse') return; const id=ballId(ev.target); if(id!==null && ballId(ev.relatedTarget||document.body)!==id && tipFor===id) hideTip(); });
    layer.addEventListener('click',ev=>{ if(isMouse(ev)) return; const id=ballId(ev.target); if(id===null) return; if(tipFor===id){ hideTip(); } else { showTip(id,'',6000); } });

    // ===== Şaxta baba və Qar qız: kirşə yolkanın üstündə daim dövrə vurur =====
    // Qonaqlar telefondan qartopu atır; dəysə, atanın şarına hədiyyə düşür.
    const gifts=(()=>{ try{
        const raw=JSON.parse(localStorage.getItem('yolka_gifts')||'{}');
        return raw&&typeof raw==='object'&&!Array.isArray(raw)?raw:{};
    }catch(e){ return {}; } })();
    // Кол-во подарков у шара: маленькая коробка в правом нижнем углу шара (и цифра, если подарков больше одного)
    function addGiftMark(g,count,animate){
        const r=Number(g.dataset.r), inner=g.firstElementChild;
        let m=inner.querySelector('.giftmark');
        if(!m){ m=document.createElementNS(NS,'g'); m.setAttribute('class','giftmark'); inner.appendChild(m); }
        m.setAttribute('transform',`translate(${(r*0.68).toFixed(1)} ${(r*0.7).toFixed(1)}) scale(${(r*0.42/20).toFixed(3)})`);
        const icon=fx.giftIcons&&fx.giftIcons[Number(g.dataset.id)%fx.giftIcons.length];
        m.innerHTML=(icon?`<image href="${icon}" x="-18" y="-22" width="36" height="36" filter="url(#orbShadow)"/>`:'<rect x="-10" y="-5" width="20" height="14" rx="1.5" fill="#d62839" stroke="#7d1020" stroke-width=".8"/>'
            +'<rect x="-11" y="-9" width="22" height="5" rx="1.2" fill="#ff4054" stroke="#7d1020" stroke-width=".6"/>'
            +'<rect x="-1.7" y="-9" width="3.4" height="18" fill="#ffd37a"/>'
            +'<ellipse cx="-3.6" cy="-11" rx="3.4" ry="2" transform="rotate(-25 -3.6 -11)" fill="none" stroke="#ffd37a" stroke-width="1.6"/>'
            +'<ellipse cx="3.6" cy="-11" rx="3.4" ry="2" transform="rotate(25 3.6 -11)" fill="none" stroke="#ffd37a" stroke-width="1.6"/>')
            +(count>1?`<circle cx="${icon?14:11}" cy="${icon?-13:-9}" r="6" fill="#ffd37a" stroke="#1a1200" stroke-width=".6"/><text x="${icon?14:11}" y="${icon?-10.6:-6.6}" text-anchor="middle" font-size="7" font-weight="800" fill="#1a1200" font-family="Arial,sans-serif">${count}</text>`:'');
        if(animate) m.animate([{transform:m.getAttribute('transform')+' scale(.2)',opacity:0},{transform:m.getAttribute('transform'),opacity:1}],{duration:450,easing:'cubic-bezier(.2,1.5,.4,1)'});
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
    async function dropGift(x0,y0,id,quiet){
        const e=shown.get(id); if(!e) return;
        const b=e.el.getBoundingClientRect(), size=Math.max(28,b.width*0.6);
        const tx=b.left+b.width*0.84-size/2, ty=b.top+b.height*0.86-size;
        const gift=document.createElement('div'); gift.className='gift'; gift.style.width=size+'px'; gift.innerHTML=GIFT_SVG;
        document.body.appendChild(gift);
        if(fx.gift) fx.gift(gift,id);
        const sx=x0-size/2, sy=y0;
        await gift.animate([
            {transform:`translate(${sx}px,${sy}px) rotate(-25deg) scale(.6)`},
            {transform:`translate(${(sx+tx)/2}px,${sy+(ty-sy)*0.35}px) rotate(10deg) scale(.9)`,offset:.45},
            {transform:`translate(${tx}px,${ty}px) rotate(0deg) scale(1)`}
        ],{duration:1600,easing:'cubic-bezier(.45,0,.75,1)',fill:'forwards'}).finished;
        if(!e.el.isConnected){ gift.remove(); return; }
        // Hədiyyə açılır: qapaq uçur, konfetti, şarın küncündə kiçik qutu qalır
        gift.querySelector('.lid').animate([{transform:'translate(0,0) rotate(0)'},{transform:'translate(14px,-26px) rotate(40deg)',opacity:0}],{duration:600,easing:'ease-out',fill:'forwards'});
        confetti(b.left+b.width*0.8,b.top+b.height*0.7,Math.max(36,b.width*1.2));
        gifts[id]=(gifts[id]||0)+1;
        try{ localStorage.setItem('yolka_gifts',JSON.stringify(gifts)); }catch(err){}
        addGiftMark(e.el,gifts[id],true);
        renderTop3();
        if(!quiet) showTip(id,'🎯 Dəydi! Şaxta babadan hədiyyə 🎁',6000);
        await gift.animate([{opacity:1},{opacity:0}],{duration:400,delay:300,fill:'forwards'}).finished;
        gift.remove();
    }

    const sleigh=document.getElementById('sleigh');
    const PASS=15000;
    let shakeUntil=0;
    // Сани летят слева направо; как только вылетели за край — снова появляются слева, каждый раз на другой высоте.
    function sleighAt(time){
        const W=innerWidth, H=innerHeight, sw=sleigh.offsetWidth, sh=sleigh.offsetHeight;
        const pass=Math.floor(time/PASS), q=time/PASS-pass, rnd=Math.abs(Math.sin(pass*12.9898)*43758.5453)%1;
        const x=-sw+(W+sw)*q, y=H*(0.04+0.14*rnd)+Math.sin(q*Math.PI*6)*H*0.02, tilt=-Math.cos(q*Math.PI*6)*4;
        return {x,y,sw,sh,tilt};
    }
    // Доли от размеров блока саней: куда целятся снежки, зона попадания (сани без оленей), откуда сыплется след.
    // Для 3D-модели пересчитываются по проекции в initSleigh3d().
    const zone={aim:{x:.21,y:.45},hit:{l:0,r:.38,t:.08,b:.9},trail:{x:.03,y:.78}};
    const finaleOn=()=>{ const f=performance.now()-finaleStart; return f>=0&&f<FINALE; };
    function santaPoint(time){
        const s=finaleOn()?{x:sleighPose.x,y:sleighPose.y,sw:sleighPose.w,sh:sleighPose.h}:sleighAt(time);
        return {x:s.x+s.sw*zone.aim.x,y:s.y+s.sh*zone.aim.y};
    }
    function sleighBox(time){
        const s=finaleOn()?{x:sleighPose.x,y:sleighPose.y,sw:sleighPose.w,sh:sleighPose.h}:sleighAt(time);
        return {l:s.x+s.sw*zone.hit.l,r:s.x+s.sw*zone.hit.r,t:s.y+s.sh*zone.hit.t,b:s.y+s.sh*zone.hit.b};
    }
    function trail(x,y){
        const d=document.createElement('div'); d.className='trail';
        d.style.left=x+'px'; d.style.top=y+'px';
        d.style.setProperty('--tx',(-20-Math.random()*40)+'px'); d.style.setProperty('--ty',(10+Math.random()*40)+'px');
        document.body.appendChild(d); d.addEventListener('animationend',()=>d.remove());
    }
    let lastTrail=0;
    // Положение саней на этот кадр (с тряской при попадании) — по нему двигается и SVG, и 3D-модель
    const sleighPose={x:0,y:0,w:0,h:0,rot:0}, FINALE=10000;
    let finaleStart=-1e9;   // 00:00 — большие сани пролетают через центр экрана
    (function fly(now){
        const s=sleighAt(Date.now());
        let dx=0, rot=s.tilt;
        if(Date.now()<shakeUntil){ dx=(Math.random()-.5)*14; rot+=(Math.random()-.5)*16; }
        Object.assign(sleighPose,{x:s.x+dx,y:s.y,w:s.sw,h:s.sh,rot});
        const fin=performance.now()-finaleStart;
        if(fin>=0 && fin<FINALE){
            const q=fin/FINALE, bw=Math.min(innerWidth*0.7,innerHeight*1.6), bh=bw/3;
            Object.assign(sleighPose,{x:-bw+(innerWidth+bw)*q,y:innerHeight*0.3-bh/2+Math.sin(q*Math.PI*4)*innerHeight*0.03,w:bw,h:bh,rot:-Math.cos(q*Math.PI*4)*3});
        }
        sleigh.style.transform=`translate(${s.x+dx}px,${s.y}px) rotate(${rot}deg)`;
        const P=sleighPose;
        if(now-lastTrail>80 && P.x>-P.w*0.9){ trail(P.x+P.w*zone.trail.x,P.y+P.h*zone.trail.y); lastTrail=now; }
        requestAnimationFrame(fly);
    })(0);

    // ===== 3D: WillowBoxArt «Stylized Christmas Pack» (CC BY 4.0) =====
    // Один прозрачный canvas поверх экрана; каждый объект рисуется своей камерой в свой прямоугольник.
    // Если WebGL/модуль недоступны — остаются SVG-сани и SVG-подарок, персонажей и поезда нет.
    const fx={gift:null,celebrate:null,giftIcons:null,hitPal:null,deliver:null,trainNow:null,finale:null};
    const treeSvg=document.getElementById('tree'), tickerEl=document.getElementById('ticker');
    async function init3d(){
        try{
            const T=await import('/vendor/three-sleigh.min.js');
            const gltf=await new T.GLTFLoader().loadAsync('/models/christmas.glb');
            const part=n=>gltf.scene.getObjectByName(n);
            const canvas=document.createElement('canvas'); canvas.className='fx3d';
            const renderer=new T.WebGLRenderer({canvas,alpha:true,antialias:true,powerPreference:'low-power'});
            renderer.outputColorSpace=T.SRGBColorSpace;
            renderer.setPixelRatio(Math.min(devicePixelRatio||1,1.5));
            renderer.setClearColor(0x000000,0); renderer.autoClear=false;
            function stage(){
                const s=new T.Scene();
                s.add(new T.HemisphereLight(0xfff1dc,0x2b3d70,2.3));
                const sun=new T.DirectionalLight(0xffffff,2.1); sun.position.set(-4,5,6); s.add(sun);
                return s;
            }
            const views=[];   // {scene,camera,rect():{x,y,w,h}|null,update(t)}
            const floorY=()=>innerHeight-(tickerEl.offsetHeight||0);

            // --- Kirşə: Şaxta baba + hədiyyə torbası + 2 maral ---
            {
                const scene=stage(), rig=new T.Group(); scene.add(rig);
                const sled=part('sleigh'), santa=part('santa'), sack=part('sack'), deer0=part('reindeer'), deer=[deer0,deer0.clone()];
                rig.add(sled);
                santa.position.set(0.18,0.42,-0.3); rig.add(santa);
                sack.scale.setScalar(1.2); sack.position.set(-0.3,0.85,-0.95); sack.rotation.y=0.6; rig.add(sack);
                deer[0].position.set(0,0.3,2.45); deer[1].position.set(0,0.3,3.85); deer.forEach(d=>rig.add(d));
                const reinPts=[new T.Vector3(0.18,0.95,1.45),new T.Vector3(0.12,1.2,2.6),new T.Vector3(0.12,1.2,4.0)];
                rig.add(new T.Line(new T.BufferGeometry().setFromPoints(reinPts),new T.LineBasicMaterial({color:0xffd37a})));
                rig.rotation.y=Math.PI/2-0.42;            // нос саней (+z) смотрит вправо, чуть повёрнут к зрителю
                const camera=new T.PerspectiveCamera(19,3,0.1,100);
                camera.position.set(0,1.9,8.4); camera.lookAt(0,1.0,0); camera.updateMatrixWorld();
                rig.updateMatrixWorld(true);
                const center=new T.Box3().setFromObject(rig).getCenter(new T.Vector3());
                rig.position.set(-center.x,1.0-center.y,-center.z);
                scene.updateMatrixWorld(true);

                // Проекция частей модели → доли блока: зона попадания (сани + Şaxta baba), точка прицела, след
                const toFrac=v=>{ const p=v.clone().project(camera); return {x:(p.x+1)/2,y:(1-p.y)/2}; };
                function projectBox(objs){
                    let l=1,r=0,t=1,b=0; const v=new T.Vector3();
                    for(const o of objs){
                        const pos=o.geometry.attributes.position;
                        for(let i=0;i<pos.count;i+=6){
                            const f=toFrac(o.localToWorld(v.fromBufferAttribute(pos,i)));
                            l=Math.min(l,f.x); r=Math.max(r,f.x); t=Math.min(t,f.y); b=Math.max(b,f.y);
                        }
                    }
                    return {l,r,t,b};
                }
                zone.hit=projectBox([sled,santa,sack]);
                zone.aim=toFrac(santa.localToWorld(new T.Vector3(0,1.05,0)));
                zone.trail=toFrac(sled.localToWorld(new T.Vector3(0,0.15,-1.45)));

                const camQ=camera.quaternion.clone(), base=deer.map(d=>d.position.y), roll=new T.Quaternion(), zAxis=new T.Vector3(0,0,1);
                views.push({scene,camera,
                    rect:()=>({x:sleighPose.x,y:sleighPose.y,w:sleighPose.w,h:sleighPose.h}),
                    update(t){
                        deer.forEach((d,i)=>{ const ph=t*7+i*1.6; d.position.y=base[i]+Math.abs(Math.sin(ph))*0.16; d.rotation.x=Math.sin(ph)*0.13; });
                        santa.rotation.z=Date.now()<shakeUntil?Math.sin(t*38)*0.22:Math.sin(t*1.8)*0.05;
                        santa.rotation.y=Math.sin(t*1.3)*0.12;
                        sled.rotation.x=Math.sin(t*2.2)*0.025;
                        camera.quaternion.copy(camQ).multiply(roll.setFromAxisAngle(zAxis,-sleighPose.rot*Math.PI/180));
                    }});
            }

            // --- Yolkanın yanında: solda qardan adam, sağda elf və zəncəfil adam. Qartopu ilə vurmaq olar ---
            let partyUntil=0;
            const party=()=>performance.now()<partyUntil;
            function palView(objs,aspect,place){
                const scene=stage(); objs.forEach(o=>scene.add(o));
                const camera=new T.PerspectiveCamera(22,aspect,0.1,100);
                camera.position.set(0,1.0,5.6); camera.lookAt(0,0.95,0);
                return {scene,camera,rect(){
                    const tr=treeSvg.getBoundingClientRect(); if(!tr.height) return null;
                    const h=tr.height*(innerWidth<innerHeight?0.15:0.24), w=h*aspect, bottom=Math.min(tr.bottom-tr.height*0.01,floorY()-innerHeight*0.005);
                    return {x:place(tr,w),y:bottom-h,w,h};
                }};
            }
            // Экранный прямоугольник персонажа — для попадания снежком
            function screenBox(obj,v){
                const r=v.rect(); if(!r) return null;
                v.camera.aspect=r.w/r.h; v.camera.updateProjectionMatrix(); v.camera.updateMatrixWorld(); obj.updateWorldMatrix(true,true);
                const b=new T.Box3().setFromObject(obj); let l=1e9,rr=-1e9,t=1e9,bt=-1e9;
                for(const x of [b.min.x,b.max.x]) for(const y of [b.min.y,b.max.y]) for(const z of [b.min.z,b.max.z]){
                    const p=new T.Vector3(x,y,z).project(v.camera), sx=r.x+(p.x+1)/2*r.w, sy=r.y+(1-p.y)/2*r.h;
                    l=Math.min(l,sx); rr=Math.max(rr,sx); t=Math.min(t,sy); bt=Math.max(bt,sy);
                }
                const pad=(rr-l)*0.12; return {l:l+pad,r:rr-pad,t,b:bt};
            }
            // Шляпа снеговика — отдельная деталь (треугольники выше minY), чтобы она могла слететь
            function splitTop(mesh,minY){
                const g=mesh.geometry; if(!g.index) return [mesh,null];
                const pos=g.attributes.position, idx=g.index.array, top=[], rest=[];
                for(let i=0;i<idx.length;i+=3){
                    const cy=(pos.getY(idx[i])+pos.getY(idx[i+1])+pos.getY(idx[i+2]))/3;
                    (cy>minY?top:rest).push(idx[i],idx[i+1],idx[i+2]);
                }
                const mk=list=>{ const ng=g.clone(); ng.setIndex(list); return new T.Mesh(ng,mesh.material); };
                const hat=mk(top); hat.geometry.computeBoundingBox();
                const c=hat.geometry.boundingBox.getCenter(new T.Vector3()); hat.geometry.translate(-c.x,-c.y,-c.z); hat.position.copy(c);
                return [mk(rest),hat];
            }
            const hitAt={snow:-1e9,elf:-1e9,ginger:-1e9}, targets=[];
            {
                const snowman=new T.Group(), [body,hat]=splitTop(part('snowman'),1.42), hatBase=hat?hat.position.clone():null;
                snowman.add(body); if(hat) snowman.add(hat);
                const v=palView([snowman],1,(tr,w)=>Math.max(0,tr.left-w*0.55));
                v.update=t=>{
                    const k=(performance.now()-hitAt.snow)/1500, hit=k>=0&&k<1;
                    snowman.rotation.y=Math.sin(t*0.7)*0.35+(party()?t*9:0);
                    snowman.rotation.z=hit?Math.sin(k*Math.PI*6)*0.14*(1-k):Math.sin(t*1.5)*0.05;
                    if(hat){
                        if(hit){ hat.position.set(hatBase.x+Math.sin(k*Math.PI)*0.35,hatBase.y+Math.sin(k*Math.PI)*0.42,hatBase.z); hat.rotation.z=k*Math.PI*2; }
                        else { hat.position.copy(hatBase); hat.rotation.z=0; }
                    }
                };
                views.push(v);
                targets.push({obj:snowman,view:v,hit(){ hitAt.snow=performance.now(); return 'Brrr! Şlyapam! 🎩'; }});
            }
            {
                const elf=part('elf'), ginger=part('gingerbread');
                elf.position.x=-0.5; ginger.position.x=0.55; ginger.rotation.y=-0.25; elf.rotation.y=0.3;
                const v=palView([elf,ginger],1.5,(tr,w)=>Math.min(innerWidth-w,tr.right-w*0.45));
                v.update=t=>{
                    const now=performance.now(), p=party(), ke=(now-hitAt.elf)/1300, kg=(now-hitAt.ginger)/1700;
                    if(ke>=0&&ke<1){ elf.position.y=Math.abs(Math.sin(ke*Math.PI*3))*0.35; elf.rotation.z=Math.sin(ke*Math.PI*8)*0.18; }
                    else { elf.position.y=p?Math.abs(Math.sin(t*9))*0.5:Math.abs(Math.sin(t*3))*0.04; elf.rotation.z=0; }
                    elf.rotation.y=0.3+(p?t*12:Math.sin(t*0.9)*0.2);
                    if(kg>=0&&kg<1){   // пряник падает на спину и встаёт
                        ginger.rotation.x=-1.45*(kg<0.2?kg/0.2:kg<0.65?1:1-(kg-0.65)/0.35); ginger.position.y=0; ginger.rotation.z=0;
                    } else {
                        ginger.rotation.x=0; ginger.position.y=p?Math.abs(Math.sin(t*9+1.2))*0.4:0;
                        ginger.rotation.z=Math.sin(t*(p?10:2.4))*0.12;
                    }
                };
                views.push(v);
                targets.push({obj:elf,view:v,hit(){ hitAt.elf=performance.now(); return 'Hi-hi-hi! 😆'; }});
                targets.push({obj:ginger,view:v,hit(){ hitAt.ginger=performance.now(); return 'Ay! 🍪'; }});
            }
            fx.celebrate=()=>{ partyUntil=Math.max(partyUntil,performance.now()+2400); };
            // Снежок долетел до (x,y): попал ли в персонажа? Возвращает реплику или null
            fx.hitPal=(x,y)=>{
                for(const tg of targets){
                    const b=screenBox(tg.obj,tg.view);
                    if(b && x>=b.l && x<=b.r && y>=b.t && y<=b.b) return {text:tg.hit(),y:b.t};
                }
                return null;
            };

            // --- Hədiyyə qatarı: hər 45 saniyədən bir keçir; yeni qonağın şarını vaqonda gətirir ---
            {
                const scene=stage(), train=new T.Group(); scene.add(train);
                const engine=part('engine'), cart=part('cart'), cart2=cart.clone();
                cart.position.x=0.6; cart2.position.x=1.06; train.add(engine,cart,cart2);
                const wheels=[]; train.traverse(o=>{ if(o.name==='wheel') wheels.push(o); });
                train.position.x=-0.53;
                const aspect=5.2, camera=new T.PerspectiveCamera(12,aspect,0.1,100);
                camera.position.set(0,0.45,3.1); camera.lookAt(0,0.16,0); camera.updateMatrixWorld();
                scene.updateMatrixWorld(true);
                const cartFrac=[cart,cart2].map(c=>{ const v=c.getWorldPosition(new T.Vector3()); v.y+=0.27; const p=v.project(camera); return {x:(p.x+1)/2,y:(1-p.y)/2}; });
                const EVERY=45000, PASS=14000, st={start:-1e9,next:performance.now()+8000,cargo:[],queue:[]};
                const passing=()=>performance.now()-st.start<PASS;
                function startPass(){
                    const now=performance.now(); st.start=now; st.next=now+EVERY;
                    st.cargo=st.queue.splice(0).map((c,i)=>{
                        const d=document.createElement('div'); d.className='cargo'; d.style.backgroundImage=`url("${c.p.url}")`;
                        document.body.appendChild(d); return {...c,d,slot:i};
                    });
                }
                function unload(c,x,y,s){
                    const b=c.el.getBoundingClientRect(), tx=b.left+b.width/2, ty=b.top+b.height*0.55;
                    c.d.animate([
                        {transform:`translate(${x-s/2}px,${y-s/2}px) scale(1)`},
                        {transform:`translate(${(x+tx)/2-s/2}px,${Math.min(y,ty)-innerHeight*0.15-s/2}px) scale(1.3)`,offset:.5},
                        {transform:`translate(${tx-s/2}px,${ty-s/2}px) scale(${Math.max(0.3,b.width/s)})`,opacity:.5}
                    ],{duration:900,easing:'ease-in-out',fill:'forwards'}).finished.then(()=>{ c.d.remove(); ballArrived(c.el); });
                }
                fx.trainNow=()=>{ if(passing()) st.next=Math.min(st.next,st.start+PASS); else st.next=performance.now(); };
                fx.deliver=(p,el)=>{ st.queue.push({p,el}); fx.trainNow(); };
                views.push({scene,camera,
                    rect(){
                        const now=performance.now();
                        if(!passing() && now>=st.next) startPass();
                        if(!passing()) return null;
                        const h=Math.max(64,innerHeight*0.13), w=h*aspect, q=(now-st.start)/PASS;
                        return {x:innerWidth-(innerWidth+w)*q,y:floorY()-h*0.92,w,h};
                    },
                    update(t,r){
                        wheels.forEach(wh=>{ wh.rotation.z=t*9; });
                        engine.position.y=Math.abs(Math.sin(t*14))*0.006;
                        const late=(performance.now()-st.start)/PASS>0.92;
                        st.cargo=st.cargo.filter(c=>{
                            if(!c.el.isConnected){ c.d.remove(); return false; }
                            const f=cartFrac[c.slot%2], s=r.h*0.4, x=r.x+f.x*r.w+(((c.slot>>1)%3)-1)*s*0.55, y=r.y+f.y*r.h-s*0.5;
                            c.d.style.width=c.d.style.height=s+'px';
                            c.d.style.transform=`translate(${x-s/2}px,${y-s/2}px)`;
                            const b=c.el.getBoundingClientRect();
                            if(late || x<=b.left+b.width/2){ unload(c,x,y,s); return false; }
                            return true;
                        });
                    }});
            }
            fx.finale=()=>{ finaleStart=performance.now(); partyUntil=performance.now()+20000; fx.trainNow(); };

            // --- Düşən hədiyyə: 3D qutu SVG-nin yerinə, onun animasiyası ilə hərəkət edir ---
            const boxes=['gift1','gift2','gift3'].map(part);

            // Значок подарка на шаре: каждая 3D-коробка один раз снимается в картинку (без нагрузки на каждый кадр)
            {
                const size=160, icr=new T.WebGLRenderer({alpha:true,antialias:true});
                icr.outputColorSpace=T.SRGBColorSpace; icr.setSize(size,size); icr.setClearColor(0x000000,0);
                const camera=new T.PerspectiveCamera(30,1,0.1,100);
                camera.position.set(0.62,0.72,1.05); camera.lookAt(0,0.2,0);
                fx.giftIcons=boxes.map(b=>{ const scene=stage(), c=b.clone(), front=new T.DirectionalLight(0xffffff,1.3); front.position.copy(camera.position); scene.add(front); c.rotation.y=-0.35; scene.add(c); icr.render(scene,camera); return icr.domElement.toDataURL('image/png'); });
                icr.dispose(); icr.forceContextLoss();
                for(const [id,e] of shown){ if(gifts[id]) addGiftMark(e.el,gifts[id],false); }
            }

            fx.gift=(el,id)=>{
                const scene=stage(), box=boxes[Number(id)%boxes.length].clone(), spin=(Math.random()<.5?-1:1)*(4+Math.random()*3);
                scene.add(box); el.classList.add('is3d');
                const camera=new T.PerspectiveCamera(30,1,0.1,100);
                camera.position.set(0,0.55,1.55); camera.lookAt(0,0.24,0);
                const v={scene,camera,
                    rect(){
                        if(!el.isConnected){ views.splice(views.indexOf(v),1); return null; }
                        const b=el.getBoundingClientRect(), s=Math.max(b.width,b.height);
                        return {x:b.left+(b.width-s)/2,y:b.top+(b.height-s)/2,w:s,h:s};
                    },
                    update(t){
                        box.rotation.y=t*spin;
                        box.scale.setScalar(Math.max(0.001,Number(getComputedStyle(el).opacity)));
                    }};
                views.push(v);
            };

            function resize(){ renderer.setSize(innerWidth,innerHeight); }
            document.body.appendChild(canvas); sleigh.classList.add('is3d'); resize();
            addEventListener('resize',resize);
            (function draw(now){
                const t=now/1000, W=innerWidth, H=innerHeight;
                renderer.setScissorTest(false); renderer.clear();
                renderer.setScissorTest(true);
                for(const v of [...views]){
                    const r=v.rect(); if(!r||r.x>W||r.y>H||r.x+r.w<0||r.y+r.h<0) continue;
                    v.update&&v.update(t,r);
                    v.camera.aspect=r.w/r.h; v.camera.updateProjectionMatrix();
                    const sx=Math.max(0,r.x), sy=Math.max(0,H-r.y-r.h);
                    renderer.setViewport(r.x,H-r.y-r.h,r.w,r.h);
                    renderer.setScissor(sx,sy,Math.min(W,r.x+r.w)-sx,Math.min(H,H-r.y)-sy);
                    renderer.clearDepth();
                    renderer.render(v.scene,v.camera);
                }
                requestAnimationFrame(draw);
            })(performance.now());
        }catch(err){
            console.warn('3D yüklənmədi, SVG qalır',err);
        }
    }
    init3d();

    function say(text,x,y){
        const d=document.createElement('div'); d.className='say'; d.textContent=text; document.body.appendChild(d);
        d.animate([{transform:`translate(${x}px,${y}px) translate(-50%,0) scale(.5)`,opacity:0},{transform:`translate(${x}px,${y-30}px) translate(-50%,-100%) scale(1)`,opacity:1,offset:.2},{transform:`translate(${x}px,${y-60}px) translate(-50%,-100%) scale(1)`,opacity:0}],{duration:1800,easing:'ease-out'}).finished.then(()=>d.remove(),()=>d.remove());
    }
    function puff(x,y){
        for(let i=0;i<14;i++){
            const p=document.createElement('div'); p.className='puff'; document.body.appendChild(p);
            const a=Math.random()*Math.PI*2, d=20+Math.random()*45;
            p.animate([{transform:`translate(${x}px,${y}px) scale(1)`,opacity:1},{transform:`translate(${x+Math.cos(a)*d}px,${y+Math.sin(a)*d}px) scale(.3)`,opacity:0}],{duration:600+Math.random()*400,easing:'ease-out'}).finished.then(()=>p.remove(),()=>p.remove());
        }
    }
    // Qartopu: летит по дуге со шара гостя; ~70% — попадание
    async function throwSnowball(photoId){
        const e=shown.get(photoId);
        let x0=innerWidth*0.6, y0=innerHeight;
        if(e){ const b=e.el.getBoundingClientRect(); x0=b.left+b.width/2; y0=b.top+b.height/2; e.el.classList.add('hover'); setTimeout(()=>{ if(tipFor!==photoId) e.el.classList.remove('hover'); },350); }
        const dur=1000, hit=Math.random()<0.7, aim=santaPoint(Date.now()+dur);
        const miss=hit?{x:0,y:0}:{x:(Math.random()<.5?-1:1)*sleigh.offsetWidth*(0.45+Math.random()*0.2),y:-innerHeight*0.06};
        const x1=aim.x+miss.x, y1=aim.y+miss.y, cxp=(x0+x1)/2, cyp=Math.min(y0,y1)-innerHeight*0.18;
        const ball=document.createElement('div'); ball.className='sball'; document.body.appendChild(ball);
        const frames=[]; for(let i=0;i<=16;i++){ const q=i/16, x=(1-q)*(1-q)*x0+2*(1-q)*q*cxp+q*q*x1, y=(1-q)*(1-q)*y0+2*(1-q)*q*cyp+q*q*y1; frames.push({transform:`translate(${x}px,${y}px) scale(${1-q*0.25})`}); }
        await ball.animate(frames,{duration:dur,easing:'linear',fill:'forwards'}).finished;
        if(hit){
            ball.remove(); puff(x1,y1);
            shakeUntil=Date.now()+650;
            say('Ho-ho-ho! 🎁',x1,y1-innerHeight*0.03);
            const from=santaPoint(Date.now());
            if(e && e.el.isConnected) dropGift(from.x,from.y+sleigh.offsetHeight*0.3,photoId);
        }else{
            say(['Az qaldı! 😅','Yayındı! ❄️','Bir də at! 💪'][Math.floor(Math.random()*3)],x1,y1);
            await ball.animate([{opacity:1},{transform:frames[frames.length-1].transform+' translateY(40px)',opacity:0}],{duration:500,fill:'forwards'}).finished;
            ball.remove();
        }
    }

    // ===== Ekrandan atmaq: əlcək aşağıda, nişangah kursorla; dəyib-dəyməməsi nişandan asılıdır =====
    const hand=document.getElementById('hand'), cross=document.getElementById('cross');
    let aimX=innerWidth*0.6, aimY=innerHeight*0.3, aimTimer=0, reloadUntil=0;
    function placeHand(){
        const W=innerWidth, H=innerHeight, hw=hand.offsetWidth||H*0.14, hh=hw*1.5;
        const hx=W*0.5+(aimX-W*0.5)*0.55, hy=H-hh*0.97;
        const ang=Math.max(-55,Math.min(55,Math.atan2(aimX-hx,hy-aimY)*180/Math.PI));
        hand.style.transform=`translate(${hx-hw/2}px,${hy}px) rotate(${ang}deg)`;
        cross.style.transform=`translate(${aimX}px,${aimY}px)`;
        const r=ang*Math.PI/180;                         // снежок в варежке: 0.7 высоты выше точки поворота
        return {x:hx+Math.sin(r)*hh*0.7,y:hy+hh*0.9-Math.cos(r)*hh*0.7};
    }
    function showAim(ms){
        document.body.classList.add('aiming'); placeHand();
        clearTimeout(aimTimer); aimTimer=setTimeout(()=>document.body.classList.remove('aiming'),ms);
    }
    document.addEventListener('pointermove',ev=>{
        if(ev.pointerType!=='mouse') return;
        aimX=ev.clientX; aimY=ev.clientY;
        if(ev.target.closest&&ev.target.closest('.fs-btn')){ document.body.classList.remove('aiming'); return; }
        showAim(3000);
    });
    // Кому подарок при броске с экрана: шар, у которого подарков меньше всего
    function luckyBall(){
        const ids=[...shown.keys()]; if(!ids.length) return null;
        const min=Math.min(...ids.map(id=>gifts[id]||0)), pool=ids.filter(id=>(gifts[id]||0)===min);
        return pool[Math.floor(Math.random()*pool.length)];
    }
    function screenThrow(tx,ty){
        if(Date.now()<reloadUntil) return;
        reloadUntil=Date.now()+600;
        aimX=tx; aimY=ty;
        const from=placeHand();
        hand.classList.add('empty'); setTimeout(()=>hand.classList.remove('empty'),550);
        hand.animate([{translate:'0 0'},{translate:'0 -3vh'},{translate:'0 0'}],{duration:260,easing:'ease-out'});
        const x0=from.x, y0=from.y, dist=Math.hypot(tx-x0,ty-y0), dur=Math.max(420,Math.min(900,dist/innerHeight*900));
        const cxp=(x0+tx)/2, cyp=Math.min(y0,ty)-dist*0.12, start=performance.now();
        const ball=document.createElement('div'); ball.className='sball'; document.body.appendChild(ball);
        (function step(now){
            const q=Math.min(1,(now-start)/dur), x=(1-q)*(1-q)*x0+2*(1-q)*q*cxp+q*q*tx, y=(1-q)*(1-q)*y0+2*(1-q)*q*cyp+q*q*ty;
            ball.style.transform=`translate(${x}px,${y}px) scale(${1.4-q*0.6})`;
            const box=sleighBox(Date.now());
            if(q>0.25 && x>=box.l && x<=box.r && y>=box.t && y<=box.b){
                ball.remove(); puff(x,y); shakeUntil=Date.now()+650;
                say('Ho-ho-ho! 🎁',x,y-innerHeight*0.03);
                const id=luckyBall(), p=santaPoint(Date.now());
                if(id!==null) dropGift(p.x,p.y+sleigh.offsetHeight*0.3,id);
                return;
            }
            const pal=q>0.25 && fx.hitPal ? fx.hitPal(x,y) : null;
            if(pal){ ball.remove(); puff(x,y); say(pal.text,x,pal.y); return; }
            if(q<1){ requestAnimationFrame(step); return; }
            ball.remove(); puff(x,y);
            const s=santaPoint(Date.now());
            if(Math.hypot(x-s.x,y-s.y)<innerHeight*0.2) say(['Az qaldı! 😅','Yayındı! ❄️','Bir də at! 💪'][Math.floor(Math.random()*3)],x,y);
        })(start);
    }
    document.addEventListener('click',ev=>{
        if(ev.target.closest&&ev.target.closest('.fs-btn,.poster-view')) return;
        if(!isMouse(ev) && ballId(ev.target)!==null) return;   // касание шара — показать пожелание
        if(!isMouse(ev)) showAim(1500);
        screenThrow(ev.clientX,ev.clientY);
    });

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

    // ===== Poster: /tree?poster=1 — yolka bütün qonaqların şarları ilə, sosial şəbəkə üçün PNG =====
    async function makePoster(){
        const loadImg=src=>new Promise((res,rej)=>{ const im=new Image(); im.onload=()=>res(im); im.onerror=rej; im.src=src; });
        const toData=async url=>{ const blob=await (await fetch(url)).blob(); return await new Promise(r=>{ const fr=new FileReader(); fr.onload=()=>r(fr.result); fr.readAsDataURL(blob); }); };
        await Promise.all([...shown.values()].map(e=>wrapOnSphere(e.p.url)));
        await new Promise(r=>setTimeout(r,300));
        // Копия SVG ёлки: внешние картинки (ёлка, колпачки) встраиваются, иначе SVG-как-картинка их не покажет
        const svg=treeSvg.cloneNode(true);
        svg.setAttribute('width','1200'); svg.setAttribute('height','1472');
        svg.querySelectorAll('.mine-ring').forEach(n=>n.remove());
        svg.querySelectorAll('#ornaments > g').forEach(g=>{ g.removeAttribute('class'); });
        const inlined=new Map();
        for(const im of svg.querySelectorAll('image')){
            const h=im.getAttribute('href'); if(!h||h.startsWith('data:')) continue;
            if(!inlined.has(h)) inlined.set(h,await toData(h));
            im.setAttribute('href',inlined.get(h));
        }
        const treeImg=await loadImg(URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(svg)],{type:'image/svg+xml'})));
        const W=1600, H=2200, year=new Date().getMonth()===11?new Date().getFullYear()+1:new Date().getFullYear();
        const cv=document.createElement('canvas'); cv.width=W; cv.height=H; const c=cv.getContext('2d');
        const bg=c.createRadialGradient(W/2,H*0.3,50,W/2,H*0.3,H*0.9); bg.addColorStop(0,'#1b2f6b'); bg.addColorStop(1,'#0b1633');
        c.fillStyle=bg; c.fillRect(0,0,W,H);
        c.fillStyle='rgba(255,255,255,.7)'; for(let i=0;i<260;i++){ c.beginPath(); c.arc(Math.random()*W,Math.random()*H,1+Math.random()*2.5,0,7); c.fill(); }
        try{ const logo=await loadImg('/images/safaroff-logo-white.svg'), lw=520, lh=logo.naturalWidth?lw*logo.naturalHeight/logo.naturalWidth:lw*0.12; c.drawImage(logo,(W-lw)/2,90,lw,lh); }catch(e){}
        const font='system-ui,-apple-system,"Segoe UI",Arial,sans-serif';
        c.textAlign='center'; c.fillStyle='#fff'; c.font=`800 96px ${font}`; c.fillText('Yeni iliniz mübarək!',W/2,300);
        c.fillStyle='#ffd37a'; c.font=`700 52px ${font}`; c.fillText(`${year} · yolkada ${shown.size} qonaq 🎄`,W/2,380);
        c.drawImage(treeImg,(W-1300)/2,440,1300,1300*736/600);
        c.fillStyle='rgba(255,255,255,.4)'; c.font=`26px ${font}`; c.fillText('3D: WillowBoxArt · CC BY 4.0',W/2,H-40);
        cv.toBlob(blob=>{
            const url=URL.createObjectURL(blob), box=document.createElement('div'); box.className='poster-view';
            box.innerHTML=`<img src="${url}" alt="Yolka posteri"><a class="poster-dl" href="${url}" download="yolka-${year}.png">📥 Posteri yüklə</a>`;
            document.body.appendChild(box);
        },'image/png');
    }
    if(new URLSearchParams(location.search).has('poster')) (async()=>{
        for(let i=0;i<40 && !(feedLoaded && fx.giftIcons);i++) await new Promise(r=>setTimeout(r,250));
        makePoster();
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
            if(fx.finale) fx.finale();
            // Hər şara Yeni il hədiyyəsi: böyük kirşədən bir-bir düşür
            [...shown.keys()].forEach((id,i)=>setTimeout(()=>{ const p=santaPoint(Date.now()); dropGift(p.x,p.y,id,true); },2500+i*280));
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
    let lastWishes='', lastSnowball=null;
    async function pollState(){
        try{
            const url='{{ route('tree.state', [], false) }}'+(lastSnowball===null?'':'?after='+lastSnowball);
            const s=await (await fetch(url,{cache:'no-store'})).json();
            const w=JSON.stringify(s.wishes);
            if(w!==lastWishes){ lastWishes=w; setTicker(s.wishes); }
            // При открытии экрана старые снежки не проигрываем
            if(lastSnowball!==null){ s.snowballs.forEach((sb,i)=>setTimeout(()=>throwSnowball(sb.photo_id),i*280)); }
            lastSnowball=Math.max(lastSnowball??0,s.last_snowball);
        }catch(e){}
    }
    pollState(); setInterval(pollState,1500);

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
