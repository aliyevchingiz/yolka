<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Yeni il yolkası')</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;background:#0b1633;color:#fff}
        a{color:#ffd37a}
        button,input{font:inherit}
        .btn{display:inline-block;border:0;border-radius:12px;padding:14px 22px;font-weight:600;background:#ffd37a;color:#1a1200;cursor:pointer;text-decoration:none}
        .btn.sec{background:#243155;color:#fff}
        .btn.bad{background:#ff6b6b;color:#fff}
        .btn.ok{background:#5fd48a;color:#04230f}
        .error{color:#ff9b9b;margin:8px 0}
    </style>
    @stack('head')
</head>
<body>
@yield('content')
@stack('scripts')
</body>
</html>
