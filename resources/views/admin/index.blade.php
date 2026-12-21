@extends('layouts-app')
@section('title', 'Оператор — Ёлка в лицах')
@push('head')
<style>
    .top{display:flex;justify-content:space-between;align-items:center;padding:16px 24px;background:#101b3d;position:sticky;top:0;z-index:2}
    h2{margin:24px 24px 8px}
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;padding:0 24px 24px}
    .card{background:#16224a;border-radius:16px;padding:12px;text-align:center}
    .card img{width:100%;aspect-ratio:1;object-fit:cover;border-radius:50%;border:3px solid #ffd37a}
    .row{display:flex;gap:8px;margin-top:10px}
    .row form{flex:1}.row .btn{width:100%;padding:10px}
    .empty{padding:0 24px;color:#7f8bb0}
    input[type=range]{width:100%}
</style>
@endpush
@section('content')
<div class="top">
    <strong>Оператор: Ёлка в лицах</strong>
    <span>
        <a href="{{ route('tree', [], false) }}" target="_blank">Открыть экран ёлки</a> ·
        <form method="post" action="{{ route('admin.logout', [], false) }}" style="display:inline">@csrf<button class="btn sec" style="padding:8px 14px">Выйти</button></form>
    </span>
</div>
<div id="live">
@unless (config('yolka.auto_approve'))
<h2>Ожидают проверки ({{ $pending->count() }})</h2>
@if ($pending->isEmpty())<div class="empty">Новых фото нет. Страница обновляется сама.</div>@endif
<div class="grid">
@foreach ($pending as $p)
    <div class="card">
        <img src="{{ $p->url() }}" alt="">
        <div class="row">
            <form method="post" action="{{ route('admin.approve', $p, false) }}">@csrf<button class="btn ok">Принять</button></form>
            <form method="post" action="{{ route('admin.reject', $p, false) }}">@csrf<button class="btn bad">Удалить</button></form>
        </div>
    </div>
@endforeach
</div>
@endunless

<h2>На ёлке ({{ $approved->whereNotNull('slot')->count() }} из {{ $slots }})</h2>
@if ($approved->isEmpty())<div class="empty">Фото пока нет. Страница обновляется сама.</div>@endif
<div class="grid">
@foreach ($approved as $p)
    <div class="card" style="{{ $p->slot===null ? 'opacity:.45' : '' }}">
        <img src="{{ $p->url() }}" alt="">
        <form method="post" action="{{ route('admin.resize', $p, false) }}" style="margin-top:8px">@csrf
            <input type="range" name="size" min="50" max="160" value="{{ $p->size }}" onchange="this.form.submit()">
        </form>
        <div class="row">
            <form method="post" action="{{ route('admin.reject', $p, false) }}">@csrf<button class="btn bad">Убрать</button></form>
        </div>
    </div>
@endforeach
</div>
</div>

<div style="padding:0 24px 40px">
    <form method="post" action="{{ route('admin.clear', [], false) }}" onsubmit="return confirm('Удалить ВСЕ фото гостей с сервера? Это нельзя отменить.')">
        @csrf<button class="btn bad">Очистить событие: удалить все фото</button>
    </form>
</div>
@endsection
@push('scripts')
<script>
// Список обновляется сам, пока оператор не двигает ползунок
setInterval(async()=>{
    if(document.activeElement && document.activeElement.type==='range') return;
    const html=await (await fetch(location.href,{cache:'no-store'})).text();
    const doc=new DOMParser().parseFromString(html,'text/html');
    const n=doc.getElementById('live'); if(n) document.getElementById('live').innerHTML=n.innerHTML;
},4000);
</script>
@endpush
