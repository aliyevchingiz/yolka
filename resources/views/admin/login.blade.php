@extends('layouts-app')
@section('title', 'Вход — Ёлка в лицах')
@section('content')
<div style="max-width:340px;margin:12vh auto;padding:0 20px;text-align:center">
    <h1>Панель оператора</h1>
    <form method="post" action="{{ route('admin.login.submit', [], false) }}">
        @csrf
        <input type="password" name="password" placeholder="Пароль" autofocus required style="width:100%;padding:14px;border-radius:12px;border:0;margin:12px 0">
        @error('password')<div class="error">{{ $message }}</div>@enderror
        <button class="btn" type="submit">Войти</button>
    </form>
</div>
@endsection
