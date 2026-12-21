@extends('layouts-app')
@section('title', 'Ёлка в лицах — ваше фото')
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
</style>
@endpush
@section('content')
<div class="wrap">
    @if (session('sent') || request('sent'))
        <div class="done">🎄</div>
        <h1>Фото отправлено!</h1>
        <p class="lead">Смотрите на большой экран: после проверки ваше лицо появится на ёлке.</p>
        <a class="btn sec" href="{{ route('join', [], false) }}">Отправить ещё одно</a>
    @else
        <h1>Ёлка в лицах</h1>
        <p class="lead">Сделайте селфи, и вы окажетесь на ёлке в виде шара.</p>

        <form method="post" action="{{ route('join.store', [], false) }}" enctype="multipart/form-data" id="form">
            @csrf
            <div class="circle" id="circle"><span id="ph">Здесь будет ваше фото</span><video id="live" playsinline muted autoplay></video><img id="preview" alt=""></div>
            <input type="file" id="file" accept="image/*" capture="user">
            <input type="file" id="gallery" accept="image/*">
            <button type="button" class="btn" id="take">📸 Сфотографироваться</button>
            <div style="margin-top:10px"><button type="button" class="btn sec" id="pick">🖼 Выбрать из галереи</button></div>
            <div style="margin-top:10px"><button type="button" class="btn sec" id="edit" style="display:none">✏️ Изменить фото</button></div>
            <div class="hint" id="status"></div>

            <label class="consent">
                <input type="checkbox" name="consent" value="1" required>
                <span>Я согласен(на) на обработку моего фотоизображения для показа на экране в ходе мероприятия. Фото будет удалено после окончания мероприятия.</span>
            </label>

            @foreach ($errors->all() as $e)
                <div class="error">{{ $e }}</div>
            @endforeach

            <button type="submit" class="btn" id="send" disabled style="opacity:.5">Отправить на ёлку</button>
        </form>

        <div class="editor" id="editor" role="dialog" aria-modal="true" aria-label="Редактор фото">
            <h2>Настройте фото</h2>
            <p class="ed-tip">Двигайте фото пальцем, увеличивайте двумя пальцами или ползунком</p>
            <div class="ed-stage" id="edStage"><canvas id="edCanvas"></canvas><div class="ed-mask"></div></div>
            <div class="ed-tools">
                <span aria-hidden="true">🔍</span>
                <input type="range" id="edZoom" min="1" max="4" step="0.01" value="1" aria-label="Масштаб">
                <button type="button" class="btn sec" id="edRotate" aria-label="Повернуть">↻ 90°</button>
            </div>
            <div class="ed-actions">
                <button type="button" class="btn sec" id="edCancel">Отмена</button>
                <button type="button" class="btn" id="edDone">Готово</button>
            </div>
        </div>
        <div class="hint">Фото попадёт на экран после проверки оператором.</div>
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
        status.textContent='Страница перезагрузилась, пока открывалась камера, и фото потерялось. Нажмите «Выбрать из галереи».';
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
        take.textContent='📸 Снять'; take.dataset.mode='snap'; send.disabled=true; send.style.opacity='.5';
        status.textContent='Наведите камеру на лицо и нажмите «Снять»';
    }
    async function snap(){
        const w=live.videoWidth, h=live.videoHeight, side=Math.min(w,h);
        const out=Math.min(900,side), c=document.createElement('canvas'); c.width=out; c.height=out;
        // Превью камеры зеркальное (как зеркало) — снимок сохраняем таким же, чтобы он не «переворачивался»
        const ctx=c.getContext('2d'); ctx.translate(out,0); ctx.scale(-1,1);
        ctx.drawImage(live,(w-side)/2,(h-side)/2,side,side,0,0,out,out);
        const blob=await new Promise(r=>c.toBlob(r,'image/jpeg',0.88));
        stopCamera();
        original=new File([blob],'selfie.jpg',{type:'image/jpeg'}); resized=blob;
        if(img.dataset.url) URL.revokeObjectURL(img.dataset.url);
        img.dataset.url=URL.createObjectURL(blob); img.src=img.dataset.url; img.style.display='block'; ph.style.display='none';
        status.textContent='';
        send.disabled=false; send.style.opacity=''; take.textContent='📸 Переснять'; take.dataset.mode='';
    }
    take.onclick=async()=>{
        if(take.dataset.mode==='snap'){ return snap(); }
        if(!(navigator.mediaDevices&&navigator.mediaDevices.getUserMedia&&window.isSecureContext)) return useFileCamera();
        try{ await startCamera(); }
        catch(e){ status.textContent='Камера недоступна на странице ('+(e&&e.name?e.name:'ошибка')+'), открываю камеру телефона…'; stopCamera(); setTimeout(useFileCamera,600); }
    };
    pick.onclick=()=>{ stopCamera(); take.dataset.mode=''; take.textContent='📸 Сфотографироваться'; sessionStorage.setItem('yolka_wait','1'); gallery.click(); };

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
        img.onerror=()=>{ph.textContent='Фото готово к отправке';};
        img.src=img.dataset.url;
        status.textContent='';
        send.disabled=false; send.style.opacity='';
    }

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
        if(!resized){ img.style.display='none'; ph.style.display=''; ph.textContent='Здесь будет ваше фото'; edit.style.display='none'; }
    };
    document.getElementById('edDone').onclick=async()=>{
        const side=S/s, out=Math.max(1,Math.min(900,Math.round(side))), c=document.createElement('canvas');
        c.width=out; c.height=out;
        const ctx=c.getContext('2d'); ctx.imageSmoothingQuality='high';
        ctx.drawImage(src,-ox/s,-oy/s,side,side,0,0,out,out);
        closeEditor();
        try{ showResult(await jpeg(c)); edit.style.display=''; take.textContent='📸 Переснять'; }
        catch(err){ status.textContent='Не удалось обработать фото. Попробуйте другое.'; }
    };
    edit.onclick=()=>{ if(base) openEditor(false); };

    const onPick=async(input)=>{
        const f=input.files&&input.files[0]; input.value=''; if(!f) return;
        sessionStorage.removeItem('yolka_wait'); status.style.color='';
        original=null; resized=null; send.disabled=true; send.style.opacity='.5';
        status.textContent='Открываю фото…';
        try{
            base=await decode(f,2000); rotation=0;
            status.textContent='';
            openEditor(true);
        }catch(err){
            base=null; original=f;
            ph.textContent='Фото выбрано';
            status.textContent='Не удалось обработать фото ('+(err&&err.message?err.message:'ошибка')+'). Попробуйте «Выбрать из галереи».';
            // Отправить оригинал можно, если он небольшой (лимит сервера 2 МБ)
            send.disabled=f.size>2*1024*1024; if(!send.disabled) send.style.opacity='';
        }
    };
    file.onchange=()=>onPick(file);
    gallery.onchange=()=>onPick(gallery);

    form.addEventListener('submit',async e=>{
        e.preventDefault();
        if(!original) return;
        send.disabled=true; const label=send.textContent; send.textContent='Отправляю…';
        form.querySelectorAll('.error').forEach(n=>n.remove());
        const data=new FormData(form);
        data.delete('photo');
        data.append('photo',resized?new File([resized],'selfie.jpg',{type:'image/jpeg'}):original);
        try{
            const r=await fetch(form.action,{method:'POST',body:data,headers:{'Accept':'application/json'}});
            if(r.ok){ location.href='{{ route('join', [], false) }}?sent=1'; return; }
            let msg='Не удалось отправить. Попробуйте ещё раз.';
            if(r.status===422){ const j=await r.json(); msg=Object.values(j.errors).flat().join(' '); }
            if(r.status===413){ msg='Фото слишком большое.'; }
            const d=document.createElement('div'); d.className='error'; d.textContent=msg; send.before(d);
        }catch(err){
            const d=document.createElement('div'); d.className='error'; d.textContent='Нет связи с сервером. Проверьте Wi-Fi.'; send.before(d);
        }
        send.disabled=false; send.textContent=label;
    });
})();
</script>
@endpush
