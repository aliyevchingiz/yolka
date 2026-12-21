@extends('layouts-app')
@section('title', 'Yeni il yolkası — şəkliniz')
@push('head')
<style>
    .wrap{max-width:420px;margin:0 auto;padding:28px 20px 40px;text-align:center}
    h1{font-size:30px;margin:12px 0 4px}
    p.lead{color:#b9c3e0;margin:0 0 20px}
    .circle{width:200px;height:200px;margin:12px auto;border-radius:50%;background:#16224a;border:4px solid #ffd37a;overflow:hidden;display:flex;align-items:center;justify-content:center;color:#7f8bb0;font-size:14px}
    .circle img,.circle video{width:100%;height:100%;object-fit:cover;display:none}
    .circle video{transform:scaleX(-1)}
    .consent{display:flex;gap:10px;text-align:left;font-size:14px;color:#b9c3e0;margin:18px 0;align-items:flex-start}
    .consent input{margin-top:3px;width:20px;height:20px;flex:none}
    .done{font-size:64px}
    #file,#gallery{position:absolute;left:-9999px;width:1px;height:1px;opacity:0}
    .hint{font-size:12px;color:#7f8bb0;margin-top:14px}
    /* Редактор фото из галереи: кадрирование по кругу, масштаб, поворот */
    .editor{position:fixed;inset:0;z-index:50;background:#0b1633;display:none;flex-direction:column;align-items:center;justify-content:center;gap:16px;padding:16px}
    .editor.open{display:flex}
    .editor h2{margin:0;font-size:20px}
    .ed-stage{position:relative;width:min(88vw,380px);height:min(88vw,380px);overflow:hidden;border-radius:14px;background:#000;touch-action:none;cursor:grab;user-select:none}
    .ed-stage:active{cursor:grabbing}
    .ed-stage canvas{width:100%;height:100%;display:block}
    .ed-mask{position:absolute;inset:0;border-radius:50%;border:3px solid #ffd37a;box-shadow:0 0 0 999px rgba(11,22,51,.62);pointer-events:none}
    .ed-tools,.ed-actions{display:flex;gap:12px;align-items:center;width:min(88vw,380px)}
    .ed-tools input[type=range]{flex:1;accent-color:#ffd37a}
    .ed-tools .btn{padding:10px 16px}
    .ed-actions .btn{flex:1}
    .ed-tip{font-size:13px;color:#b9c3e0;margin:0}
    body.ed-lock{overflow:hidden}
    /* Украшения: рамка шара, стикер, пожелание */
    .opts{margin:18px 0 0;text-align:left}
    .opts h3{font-size:14px;font-weight:600;color:#b9c3e0;margin:14px 0 8px}
    .stickers{display:flex;gap:10px;flex-wrap:wrap}
    .stickers button{width:52px;height:52px;border-radius:14px;border:2px solid #243155;background:#16224a;font-size:24px;cursor:pointer;color:#fff}
    .stickers button[aria-pressed=true]{border-color:#ffd37a;background:#2b3a6b}
    .wish{width:100%;padding:12px 14px;border-radius:12px;border:2px solid #243155;background:#16224a;color:#fff}
    .wish:focus{outline:none;border-color:#ffd37a}
    /* «Göndərildi» səhifəsi bir ekrana sığır: kiçik story önizləməsi düymələrin yanında */
    .sent h1{font-size:24px;margin:0 0 4px}
    .sent p.lead{font-size:14px;margin:0 0 14px}
    .story{display:flex;gap:12px;align-items:center;text-align:left;padding:10px;border-radius:16px;background:#16224a}
    .story[hidden]{display:none}
    .story img{width:72px;aspect-ratio:9/16;object-fit:cover;border-radius:8px;box-shadow:0 4px 14px rgba(0,0,0,.4);flex:none}
    .story-actions{flex:1;display:flex;flex-direction:column;gap:8px}
    .story-actions .btn{width:100%;padding:11px 12px;font-size:15px;text-align:center}
    .sent .again{display:inline-block;margin-top:14px;font-size:15px}
    .to-tree{display:block;width:100%;margin:0 0 14px;padding:16px;font-size:19px;text-align:center}
</style>
@endpush
@section('content')
<div class="wrap">
    @if (session('sent') || request('sent'))
        <div class="sent">
        <h1>🎄 Şəkil göndərildi!</h1>
        <p class="lead">Böyük ekrana baxın: {{ config('yolka.auto_approve') ? 'bir neçə saniyəyə' : 'yoxlamadan sonra' }} siz yolkada görünəcəksiniz.</p>
        <a class="btn to-tree" href="{{ route('tree', [], false) }}">🎄 Yolkaya bax</a>
        <div class="story" id="story" hidden>
            <img id="storyImg" alt="Story üçün şəkliniz">
            <div class="story-actions">
                <a class="btn" id="storyDownload" download="yolka.jpg">📥 Story üçün yüklə</a>
                <button type="button" class="btn sec" id="storyShare" hidden>📤 Paylaş</button>
            </div>
        </div>
        <a class="again" href="{{ route('join', [], false) }}">↺ Daha bir şəkil göndər</a>
        </div>
    @else
        <h1>Yeni il yolkası</h1>
        <p class="lead">Selfi çəkin — yolkada oyuncaq şar olaraq görünəcəksiniz.</p>

        <form method="post" action="{{ route('join.store', [], false) }}" enctype="multipart/form-data" id="form">
            @csrf
            <div class="circle" id="circle"><span id="ph">Şəkliniz burada olacaq</span><video id="live" playsinline muted autoplay></video><img id="preview" alt=""></div>
            <input type="file" id="file" accept="image/*" capture="user">
            <input type="file" id="gallery" accept="image/*">
            <button type="button" class="btn" id="take">📸 Şəkil çək</button>
            <div style="margin-top:10px"><button type="button" class="btn sec" id="pick">🖼 Qalereyadan seç</button></div>
            <div style="margin-top:10px"><button type="button" class="btn sec" id="edit" style="display:none">✏️ Şəkli düzəlt</button></div>
            <div class="hint" id="status"></div>

            <div class="opts">
                <h3>Şəkli bəzə</h3>
                <div class="stickers" id="stickers">
                    <button type="button" data-sticker="none" aria-pressed="true" title="Bəzəksiz">🚫</button>
                    <button type="button" data-sticker="hat" aria-pressed="false" title="Şaxta baba papağı">🎅</button>
                    <button type="button" data-sticker="antlers" aria-pressed="false" title="Maral buynuzları">🦌</button>
                    <button type="button" data-sticker="snow" aria-pressed="false" title="Qar dənələri">❄️</button>
                    <button type="button" data-sticker="year" aria-pressed="false" title="Yeni il">✨</button>
                </div>
                <h3>Təbrikiniz <span style="font-weight:400">(istəyə bağlı, ekranın aşağısında görünəcək)</span></h3>
                <input class="wish" type="text" name="wish" maxlength="80" placeholder="Məsələn: Yeni iliniz mübarək, komanda!" autocomplete="off">
            </div>

            <label class="consent">
                <input type="checkbox" name="consent" value="1" required>
                <span>Şəklimin tədbir zamanı ekranda göstərilməsinə razıyam. Şəkil tədbirdən sonra silinəcək.</span>
            </label>

            @foreach ($errors->all() as $e)
                <div class="error">{{ $e }}</div>
            @endforeach

            <button type="submit" class="btn" id="send" disabled style="opacity:.5">Yolkaya göndər</button>
        </form>

        <div class="editor" id="editor" role="dialog" aria-modal="true" aria-label="Şəkil redaktoru">
            <h2>Şəkli tənzimləyin</h2>
            <p class="ed-tip">Şəkli barmaqla sürüşdürün, iki barmaqla və ya sürgü ilə böyüdün</p>
            <div class="ed-stage" id="edStage"><canvas id="edCanvas"></canvas><div class="ed-mask"></div></div>
            <div class="ed-tools">
                <span aria-hidden="true">🔍</span>
                <input type="range" id="edZoom" min="1" max="4" step="0.01" value="1" aria-label="Böyütmə">
                <button type="button" class="btn sec" id="edRotate" aria-label="Fırlat">↻ 90°</button>
            </div>
            <div class="ed-actions">
                <button type="button" class="btn sec" id="edCancel">Ləğv et</button>
                <button type="button" class="btn" id="edDone">Hazırdır</button>
            </div>
        </div>
        <div class="hint">{{ config('yolka.auto_approve') ? 'Şəkil dərhal böyük ekranda görünəcək.' : 'Şəkil operator yoxladıqdan sonra ekranda görünəcək.' }}</div>
    @endif
</div>
@endsection
@push('scripts')
<script>
(function(){
    const file=document.getElementById('file'); if(!file) return;
    const gallery=document.getElementById('gallery'), pick=document.getElementById('pick'), status=document.getElementById('status');
    const form=document.getElementById('form');
    const take=document.getElementById('take'), send=document.getElementById('send');
    const img=document.getElementById('preview'), ph=document.getElementById('ph');
    let original=null, resized=null;

    // На iPhone capture="user" жёстко включает фронтальную камеру. Убираем, чтобы iOS предложил выбор (снять фото / галерея).
    if(/iPhone|iPad|iPod/.test(navigator.userAgent)) file.removeAttribute('capture');
    if(sessionStorage.getItem('yolka_wait')){
        sessionStorage.removeItem('yolka_wait');
        status.textContent='Kamera açılarkən səhifə yeniləndi və şəkil itdi. «Qalereyadan seç» düyməsini basın.';
        status.style.color='#ffb86b';
    }
    // Камера прямо на странице (работает по HTTPS). Если недоступна, открываем приложение камеры телефона.
    const live=document.getElementById('live'); let stream=null;
    function stopCamera(){ if(stream){ stream.getTracks().forEach(t=>t.stop()); stream=null; } live.style.display='none'; }
    function useFileCamera(){ sessionStorage.setItem('yolka_wait','1'); file.click(); }
    async function startCamera(){
        stopCamera();
        stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'user',width:{ideal:1280},height:{ideal:1280}},audio:false});
        live.srcObject=stream; await live.play();
        img.style.display='none'; ph.style.display='none'; live.style.display='block'; edit.style.display='none'; base=null;
        take.textContent='📸 Çək'; take.dataset.mode='snap'; send.disabled=true; send.style.opacity='.5';
        status.textContent='Kameranı üzünüzə tutun və «Çək» düyməsini basın';
    }
    async function snap(){
        const w=live.videoWidth, h=live.videoHeight, side=Math.min(w,h);
        const out=Math.min(900,side), c=document.createElement('canvas'); c.width=out; c.height=out;
        // Превью камеры зеркальное (как зеркало) — снимок сохраняем таким же, чтобы он не «переворачивался»
        const ctx=c.getContext('2d'); ctx.translate(out,0); ctx.scale(-1,1);
        ctx.drawImage(live,(w-side)/2,(h-side)/2,side,side,0,0,out,out);
        const blob=await new Promise(r=>c.toBlob(r,'image/jpeg',0.88));
        stopCamera();
        await setPhoto(blob);
        take.textContent='📸 Yenidən çək'; take.dataset.mode='';
    }
    take.onclick=async()=>{
        if(take.dataset.mode==='snap'){ return snap(); }
        if(!(navigator.mediaDevices&&navigator.mediaDevices.getUserMedia&&window.isSecureContext)) return useFileCamera();
        try{ await startCamera(); }
        catch(e){ status.textContent='Səhifədə kamera açılmadı ('+(e&&e.name?e.name:'xəta')+'), telefonun kamerasını açıram…'; stopCamera(); setTimeout(useFileCamera,600); }
    };
    pick.onclick=()=>{ stopCamera(); take.dataset.mode=''; take.textContent='📸 Şəkil çək'; sessionStorage.setItem('yolka_wait','1'); gallery.click(); };

    // Декодируем фото сразу в уменьшенном виде (не больше max px): камеры Xiaomi дают файлы по 10-30 МБ.
    async function decode(f,max){
        if(window.createImageBitmap){
            try{
                const probe=await createImageBitmap(f);           // узнаём размер
                const k=Math.min(1,max/Math.max(probe.width,probe.height));
                const w=Math.round(probe.width*k), h=Math.round(probe.height*k);
                probe.close&&probe.close();
                const bmp=await createImageBitmap(f,{resizeWidth:w,resizeHeight:h,resizeQuality:'medium'});
                const c=draw2canvas(bmp,w,h); bmp.close&&bmp.close(); return c;
            }catch(e){}
        }
        const url=URL.createObjectURL(f);
        try{
            const im=await new Promise((res,rej)=>{const i=new Image();i.onload=()=>res(i);i.onerror=rej;i.src=url;});
            const k=Math.min(1,max/Math.max(im.naturalWidth,im.naturalHeight));
            return draw2canvas(im,Math.round(im.naturalWidth*k),Math.round(im.naturalHeight*k));
        }finally{URL.revokeObjectURL(url);}
    }
    function draw2canvas(src,w,h){
        const c=document.createElement('canvas'); c.width=w; c.height=h;
        c.getContext('2d').drawImage(src,0,0,w,h);
        return c;
    }
    function jpeg(c){ return new Promise((res,rej)=>c.toBlob(b=>b?res(b):rej(new Error('toBlob')),'image/jpeg',0.88)); }

    function showResult(blob){
        original=new File([blob],'selfie.jpg',{type:'image/jpeg'}); resized=blob;
        if(img.dataset.url) URL.revokeObjectURL(img.dataset.url);
        img.dataset.url=URL.createObjectURL(blob);
        img.onload=()=>{img.style.display='block'; ph.style.display='none';};
        img.onerror=()=>{ph.textContent='Şəkil göndərilməyə hazırdır';};
        img.src=img.dataset.url;
        status.textContent='';
        send.disabled=false; send.style.opacity='';
    }

    // ===== Украшения: стикер рисуется прямо на фото =====
    let plain=null, sticker='none';
    const nextYear=(()=>{ const d=new Date(); return d.getMonth()===0?d.getFullYear():d.getFullYear()+1; })();
    function drawSticker(ctx,N,kind){
        ctx.save();
        if(kind==='hat'){
            ctx.translate(N*0.48,N*0.22); ctx.rotate(-0.12); ctx.scale(0.92,0.92);
            ctx.fillStyle='#d62839';
            ctx.beginPath(); ctx.moveTo(-N*0.27,N*0.04); ctx.quadraticCurveTo(-N*0.12,-N*0.26,N*0.2,-N*0.2); ctx.quadraticCurveTo(N*0.3,-N*0.17,N*0.32,-N*0.06); ctx.quadraticCurveTo(N*0.2,-N*0.1,N*0.27,N*0.04); ctx.closePath(); ctx.fill();
            ctx.fillStyle='#ffffff'; ctx.shadowColor='rgba(0,0,0,.25)'; ctx.shadowBlur=N*0.01;
            ctx.beginPath(); ctx.roundRect(-N*0.3,-N*0.005,N*0.6,N*0.085,N*0.04); ctx.fill();
            ctx.beginPath(); ctx.arc(N*0.33,-N*0.05,N*0.055,0,Math.PI*2); ctx.fill();
        }else if(kind==='antlers'){
            ctx.strokeStyle='#8a5a2b'; ctx.lineCap='round'; ctx.lineJoin='round'; ctx.lineWidth=N*0.05;
            ctx.shadowColor='rgba(0,0,0,.35)'; ctx.shadowBlur=N*0.012;
            [-1,1].forEach(s=>{
                const bx=N*(0.5+s*0.17), by=N*0.27;
                ctx.beginPath(); ctx.moveTo(bx,by); ctx.quadraticCurveTo(bx+s*N*0.05,by-N*0.13,bx+s*N*0.19,by-N*0.22); ctx.stroke();
                ctx.beginPath(); ctx.moveTo(bx+s*N*0.035,by-N*0.09); ctx.lineTo(bx-s*N*0.05,by-N*0.19); ctx.stroke();
                ctx.beginPath(); ctx.moveTo(bx+s*N*0.11,by-N*0.17); ctx.lineTo(bx+s*N*0.1,by-N*0.26); ctx.stroke();
            });
        }else if(kind==='snow'){
            ctx.fillStyle='#ffffff'; ctx.textAlign='center'; ctx.textBaseline='middle';
            ctx.shadowColor='rgba(120,190,255,.9)'; ctx.shadowBlur=N*0.02;
            for(let i=0;i<12;i++){ const a=i/12*Math.PI*2-Math.PI/2, rr=N*0.4, size=N*(i%2?0.06:0.085);
                ctx.font=`${size}px sans-serif`; ctx.fillText('❄',N/2+Math.cos(a)*rr,N/2+Math.sin(a)*rr); }
        }else if(kind==='year'){
            const w=N*0.34, h=N*0.11, x=N*0.5-w/2, y=N*0.76;
            ctx.shadowColor='rgba(0,0,0,.35)'; ctx.shadowBlur=N*0.015;
            const g=ctx.createLinearGradient(0,y,0,y+h); g.addColorStop(0,'#ffe7a3'); g.addColorStop(1,'#e0a93a');
            ctx.fillStyle=g; ctx.beginPath(); ctx.roundRect(x,y,w,h,h/2); ctx.fill();
            ctx.shadowBlur=0; ctx.fillStyle='#3a2600'; ctx.textAlign='center'; ctx.textBaseline='middle';
            ctx.font=`800 ${N*0.07}px -apple-system,Segoe UI,Roboto,Arial,sans-serif`; ctx.fillText('✨ '+nextYear,N*0.5,y+h*0.54);
        }
        ctx.restore();
    }
    async function recompose(){
        if(!plain) return;
        if(sticker==='none'){ showResult(plain); return; }
        const url=URL.createObjectURL(plain);
        try{
            const im=await new Promise((res,rej)=>{const i=new Image();i.onload=()=>res(i);i.onerror=rej;i.src=url;});
            const N=im.naturalWidth, c=document.createElement('canvas'); c.width=N; c.height=N;
            const ctx=c.getContext('2d'); ctx.drawImage(im,0,0,N,N); drawSticker(ctx,N,sticker);
            showResult(await jpeg(c));
        }finally{ URL.revokeObjectURL(url); }
    }
    async function setPhoto(blob){ plain=blob; await recompose(); }
    document.querySelectorAll('#stickers button').forEach(b=>b.addEventListener('click',()=>{
        sticker=b.dataset.sticker;
        document.querySelectorAll('#stickers button').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));
        recompose();
    }));

    // ===== Редактор: кадрирование по кругу (как шар на ёлке), масштаб, поворот =====
    const editor=document.getElementById('editor'), stage=document.getElementById('edStage'), cv=document.getElementById('edCanvas');
    const zoom=document.getElementById('edZoom'), edit=document.getElementById('edit');
    let base=null, src=null, rotation=0, S=0, dpr=1, s=1, minS=1, maxS=1, ox=0, oy=0, saved=null;
    // Сервер сохраняет 500×500: не даём увеличить так, чтобы вырезанный кусок был меньше 500 px (будет мыльно)
    const MIN_CROP=500;

    function buildRotated(){
        const swap=rotation%180!==0, c=document.createElement('canvas');
        c.width=swap?base.height:base.width; c.height=swap?base.width:base.height;
        const ctx=c.getContext('2d'); ctx.translate(c.width/2,c.height/2); ctx.rotate(rotation*Math.PI/180);
        ctx.drawImage(base,-base.width/2,-base.height/2);
        src=c;
    }
    function layout(){
        S=stage.clientWidth; dpr=window.devicePixelRatio||1;
        cv.width=Math.round(S*dpr); cv.height=Math.round(S*dpr);
    }
    function limits(){
        minS=S/Math.min(src.width,src.height);
        maxS=Math.max(minS,Math.min(minS*4,S/MIN_CROP));
        zoom.max=String(maxS/minS); zoom.disabled=maxS<=minS*1.01;
    }
    function fit(){
        limits(); s=minS;
        ox=(S-src.width*s)/2; oy=(S-src.height*s)/2; zoom.value=1;
    }
    function clamp(){
        ox=Math.min(0,Math.max(S-src.width*s,ox));
        oy=Math.min(0,Math.max(S-src.height*s,oy));
    }
    function render(){
        const ctx=cv.getContext('2d');
        ctx.setTransform(dpr,0,0,dpr,0,0); ctx.fillStyle='#000'; ctx.fillRect(0,0,S,S);
        ctx.imageSmoothingQuality='high';
        ctx.drawImage(src,ox,oy,src.width*s,src.height*s);
    }
    function zoomAt(next,cx,cy){
        next=Math.max(minS,Math.min(maxS,next));
        ox=cx-(cx-ox)*next/s; oy=cy-(cy-oy)*next/s; s=next;
        clamp(); zoom.value=s/minS; render();
    }
    // fresh — новое фото: по центру. Иначе продолжаем с прошлого кадра (кнопка «Изменить»).
    function openEditor(fresh){
        editor.classList.add('open'); document.body.classList.add('ed-lock');
        const prevS=S, rel=prevS?{x:ox/prevS,y:oy/prevS,k:s/minS}:null;
        buildRotated(); layout();
        if(fresh||!rel){ fit(); }
        else { limits(); s=Math.min(maxS,minS*rel.k); ox=rel.x*S; oy=rel.y*S; clamp(); zoom.value=s/minS; }
        saved={rotation,ox,oy,s,S};
        render();
    }
    function closeEditor(){ editor.classList.remove('open'); document.body.classList.remove('ed-lock'); }

    const pts=new Map();
    stage.addEventListener('pointerdown',e=>{ stage.setPointerCapture(e.pointerId); pts.set(e.pointerId,{x:e.clientX,y:e.clientY}); });
    stage.addEventListener('pointermove',e=>{
        const prev=pts.get(e.pointerId); if(!prev) return;
        const cur={x:e.clientX,y:e.clientY};
        if(pts.size===1){
            ox+=cur.x-prev.x; oy+=cur.y-prev.y; clamp(); render();
        }else if(pts.size===2){
            const other=[...pts].find(([id])=>id!==e.pointerId)[1], r=stage.getBoundingClientRect();
            const before=Math.hypot(prev.x-other.x,prev.y-other.y), after=Math.hypot(cur.x-other.x,cur.y-other.y);
            ox+=(cur.x-prev.x)/2; oy+=(cur.y-prev.y)/2;
            if(before>0) zoomAt(s*after/before,(cur.x+other.x)/2-r.left,(cur.y+other.y)/2-r.top); else { clamp(); render(); }
        }
        pts.set(e.pointerId,cur);
    });
    ['pointerup','pointercancel','lostpointercapture'].forEach(t=>stage.addEventListener(t,e=>pts.delete(e.pointerId)));
    stage.addEventListener('wheel',e=>{ e.preventDefault(); const r=stage.getBoundingClientRect(); zoomAt(s*(e.deltaY<0?1.1:1/1.1),e.clientX-r.left,e.clientY-r.top); },{passive:false});
    zoom.addEventListener('input',()=>zoomAt(minS*parseFloat(zoom.value),S/2,S/2));
    document.getElementById('edRotate').onclick=()=>{ rotation=(rotation+90)%360; buildRotated(); fit(); render(); };
    window.addEventListener('resize',()=>{ if(editor.classList.contains('open')){ layout(); fit(); render(); } });
    document.getElementById('edCancel').onclick=()=>{
        closeEditor();
        if(saved){ rotation=saved.rotation; ox=saved.ox; oy=saved.oy; s=saved.s; S=saved.S; buildRotated(); limits(); }
        if(!resized){ img.style.display='none'; ph.style.display=''; ph.textContent='Şəkliniz burada olacaq'; edit.style.display='none'; }
    };
    document.getElementById('edDone').onclick=async()=>{
        const side=S/s, out=Math.max(1,Math.min(900,Math.round(side))), c=document.createElement('canvas');
        c.width=out; c.height=out;
        const ctx=c.getContext('2d'); ctx.imageSmoothingQuality='high';
        ctx.drawImage(src,-ox/s,-oy/s,side,side,0,0,out,out);
        closeEditor();
        try{ await setPhoto(await jpeg(c)); edit.style.display=''; take.textContent='📸 Yenidən çək'; }
        catch(err){ status.textContent='Şəkli emal etmək alınmadı. Başqa şəkil seçin.'; }
    };
    edit.onclick=()=>{ if(base) openEditor(false); };

    const onPick=async(input)=>{
        const f=input.files&&input.files[0]; input.value=''; if(!f) return;
        sessionStorage.removeItem('yolka_wait'); status.style.color='';
        original=null; resized=null; plain=null; send.disabled=true; send.style.opacity='.5';
        status.textContent='Şəkil açılır…';
        try{
            base=await decode(f,2000); rotation=0;
            status.textContent='';
            openEditor(true);
        }catch(err){
            base=null; original=f;
            ph.textContent='Şəkil seçildi';
            status.textContent='Şəkli emal etmək alınmadı ('+(err&&err.message?err.message:'xəta')+'). «Qalereyadan seç» ilə yenidən cəhd edin.';
            // Отправить оригинал можно, если он небольшой (лимит сервера 2 МБ)
            send.disabled=f.size>2*1024*1024; if(!send.disabled) send.style.opacity='';
        }
    };
    file.onchange=()=>onPick(file);
    gallery.onchange=()=>onPick(gallery);

    form.addEventListener('submit',async e=>{
        e.preventDefault();
        if(!original) return;
        send.disabled=true; const label=send.textContent; send.textContent='Göndərilir…';
        form.querySelectorAll('.error').forEach(n=>n.remove());
        const data=new FormData(form);
        data.delete('photo');
        data.append('photo',resized?new File([resized],'selfie.jpg',{type:'image/jpeg'}):original);
        try{
            const r=await fetch(form.action,{method:'POST',body:data,headers:{'Accept':'application/json'}});
            if(r.ok){
                try{
                    const shot=await new Promise(res=>{ const fr=new FileReader(); fr.onload=()=>res(fr.result); fr.readAsDataURL(resized||original); });
                    sessionStorage.setItem('yolka_last',shot);
                }catch(e){}
                location.href='{{ route('join', [], false) }}?sent=1'; return;
            }
            let msg='Göndərmək alınmadı. Yenidən cəhd edin.';
            if(r.status===422){ const j=await r.json(); msg=Object.values(j.errors).flat().join(' '); }
            if(r.status===413){ msg='Şəkil çox böyükdür.'; }
            const d=document.createElement('div'); d.className='error'; d.textContent=msg; send.before(d);
        }catch(err){
            const d=document.createElement('div'); d.className='error'; d.textContent='Serverlə əlaqə yoxdur. Wi-Fi-ı yoxlayın.'; send.before(d);
        }
        send.disabled=false; send.textContent=label;
    });
})();

// ===== Страница «Отправлено»: картинка 1080×1920 для сторис =====
(async function(){
    const box=document.getElementById('story'); if(!box) return;
    const shot=sessionStorage.getItem('yolka_last'); if(!shot) return;
    const frame='#ffd37a';
    const load=src=>new Promise((res,rej)=>{const i=new Image();i.onload=()=>res(i);i.onerror=rej;i.src=src;});
    try{
        const W=1080, H=1920, c=document.createElement('canvas'); c.width=W; c.height=H;
        const ctx=c.getContext('2d');
        const bg=ctx.createRadialGradient(W/2,H*0.4,50,W/2,H*0.45,H*0.75); bg.addColorStop(0,'#1f3a85'); bg.addColorStop(1,'#0b1633');
        ctx.fillStyle=bg; ctx.fillRect(0,0,W,H);
        ctx.fillStyle='rgba(255,255,255,.75)';
        for(let i=0;i<140;i++){ ctx.globalAlpha=.3+Math.random()*.6; ctx.beginPath(); ctx.arc(Math.random()*W,Math.random()*H,1.5+Math.random()*4,0,Math.PI*2); ctx.fill(); }
        ctx.globalAlpha=1; ctx.textAlign='center'; ctx.fillStyle='#fff';
        ctx.font='800 92px -apple-system,Segoe UI,Roboto,Arial,sans-serif'; ctx.fillText('Mən yolkadayam! 🎄',W/2,330);
        ctx.fillStyle='#b9c3e0'; ctx.font='500 46px -apple-system,Segoe UI,Roboto,Arial,sans-serif'; ctx.fillText('Yeni il yolkası',W/2,410);
        const photo=await load(shot), R=340, cx=W/2, cy=H*0.5;
        ctx.save(); ctx.shadowColor=frame; ctx.shadowBlur=90; ctx.fillStyle=frame; ctx.beginPath(); ctx.arc(cx,cy,R+26,0,Math.PI*2); ctx.fill(); ctx.restore();
        ctx.save(); ctx.beginPath(); ctx.arc(cx,cy,R,0,Math.PI*2); ctx.clip(); ctx.drawImage(photo,cx-R,cy-R,R*2,R*2); ctx.restore();
        ctx.fillStyle='#ffd37a'; ctx.font='700 64px -apple-system,Segoe UI,Roboto,Arial,sans-serif'; ctx.fillText('Yeni iliniz mübarək! ✨',W/2,H*0.5+R+150);
        try{ const logo=await load('/images/safaroff-logo-white.svg'), lw=460, lh=lw*(logo.naturalHeight||1)/(logo.naturalWidth||1); ctx.globalAlpha=.9; ctx.drawImage(logo,W/2-lw/2,H-200-lh/2,lw,lh); ctx.globalAlpha=1; }catch(e){}
        const blob=await new Promise(r=>c.toBlob(r,'image/jpeg',0.9)), url=URL.createObjectURL(blob);
        document.getElementById('storyImg').src=url;
        document.getElementById('storyDownload').href=url;
        const file=new File([blob],'yolka.jpg',{type:'image/jpeg'}), share=document.getElementById('storyShare');
        if(navigator.canShare && navigator.canShare({files:[file]})){
            share.hidden=false;
            share.onclick=()=>navigator.share({files:[file],title:'Yeni il yolkası'}).catch(()=>{});
        }
        box.hidden=false;
    }catch(e){}
})();
</script>
@endpush
