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
        img.style.display='none'; ph.style.display='none'; live.style.display='block';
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

    // Уменьшаем фото до 900 px. Камеры Xiaomi дают файлы по 10-30 МБ, поэтому декодируем сразу в маленький размер.
    async function shrink(f){
        const max=900;
        if(window.createImageBitmap){
            try{
                const probe=await createImageBitmap(f);           // узнаём размер
                const k=Math.min(1,max/Math.max(probe.width,probe.height));
                const w=Math.round(probe.width*k), h=Math.round(probe.height*k);
                probe.close&&probe.close();
                const bmp=await createImageBitmap(f,{resizeWidth:w,resizeHeight:h,resizeQuality:'medium'});
                return await toBlob(bmp,w,h);
            }catch(e){}
        }
        const url=URL.createObjectURL(f);
        try{
            const im=await new Promise((res,rej)=>{const i=new Image();i.onload=()=>res(i);i.onerror=rej;i.src=url;});
            const k=Math.min(1,max/Math.max(im.naturalWidth,im.naturalHeight));
            return await toBlob(im,Math.round(im.naturalWidth*k),Math.round(im.naturalHeight*k));
        }finally{URL.revokeObjectURL(url);}
    }
    function toBlob(src,w,h){
        const c=document.createElement('canvas'); c.width=w; c.height=h;
        c.getContext('2d').drawImage(src,0,0,w,h);
        return new Promise((res,rej)=>c.toBlob(b=>b?res(b):rej(new Error('toBlob')),'image/jpeg',0.85));
    }

    const onPick=async(input)=>{
        const f=input.files&&input.files[0]; if(!f) return;
        sessionStorage.removeItem('yolka_wait'); status.style.color='';
        original=f; resized=null; send.disabled=true;
        status.textContent='';
        try{
            resized=await shrink(f);
            if(img.dataset.url) URL.revokeObjectURL(img.dataset.url);
            img.dataset.url=URL.createObjectURL(resized);
            img.onload=()=>{img.style.display='block'; ph.style.display='none';};
            img.onerror=()=>{ph.textContent='Фото готово к отправке';};
            img.src=img.dataset.url;
            status.textContent='';
            send.disabled=false; send.style.opacity=''; take.textContent='📸 Переснять';
        }catch(err){
            resized=null;
            ph.textContent='Фото выбрано';
            status.textContent='Не удалось обработать фото ('+(err&&err.message?err.message:'ошибка')+'). Попробуйте «Выбрать из галереи».';
            // Отправить оригинал можно, если он небольшой (лимит сервера 2 МБ)
            send.disabled=f.size>2*1024*1024;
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
