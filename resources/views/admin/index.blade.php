@extends('layouts-app')
@section('title', 'Operator — Yeni il yolkası')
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
    .wish{font-size:13px;color:#d6dcf0;margin-top:8px;word-break:break-word}
</style>
@endpush
@section('content')
<div class="top">
    <strong>Operator: Yeni il yolkası</strong>
    <span>
        <a href="{{ route('tree', [], false) }}" target="_blank">Yolka ekranını aç</a> ·
        <a href="{{ route('tree', ['poster' => 1], false) }}" target="_blank">🖼 Yolka posteri</a> ·
        <form method="post" action="{{ route('admin.logout', [], false) }}" style="display:inline">@csrf<button class="btn sec" style="padding:8px 14px">Çıxış</button></form>
    </span>
</div>
<div id="live">
@unless (config('yolka.auto_approve'))
<h2>Yoxlama gözləyənlər ({{ $pending->count() }})</h2>
@if ($pending->isEmpty())<div class="empty">Yeni şəkil yoxdur. Səhifə özü yenilənir.</div>@endif
<div class="grid">
@foreach ($pending as $p)
    <div class="card">
        <img src="{{ $p->url() }}" alt="">
        <div class="row">
            <form method="post" action="{{ route('admin.approve', $p, false) }}">@csrf<button class="btn ok">Qəbul et</button></form>
            <form method="post" action="{{ route('admin.reject', $p, false) }}">@csrf<button class="btn bad">Sil</button></form>
        </div>
    </div>
@endforeach
</div>
@endunless

<h2>Yolkada ({{ $approved->whereNotNull('slot')->count() }} / {{ $slots }})</h2>
@if ($approved->isEmpty())<div class="empty">Hələ şəkil yoxdur. Səhifə özü yenilənir.</div>@endif
<div class="grid">
@foreach ($approved as $p)
    <div class="card" style="{{ $p->slot===null ? 'opacity:.45' : '' }}">
        <img src="{{ $p->url() }}" alt="">
        @if ($p->wish)<div class="wish">💬 {{ $p->wish }}</div>@endif
        <form method="post" action="{{ route('admin.resize', $p, false) }}" style="margin-top:8px">@csrf
            <input type="range" name="size" min="50" max="160" value="{{ $p->size }}" onchange="this.form.submit()">
        </form>
        <div class="row">
            <form method="post" action="{{ route('admin.reject', $p, false) }}">@csrf<button class="btn bad">Yığışdır</button></form>
        </div>
    </div>
@endforeach
</div>
</div>

<div style="padding:0 24px 40px">
    <form method="post" action="{{ route('admin.clear', [], false) }}" onsubmit="return confirm('Qonaqların BÜTÜN şəkilləri serverdən silinsin? Bunu geri qaytarmaq olmaz.')">
        @csrf<button class="btn bad">Tədbiri təmizlə: bütün şəkilləri sil</button>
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
