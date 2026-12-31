{{-- Shared error page. Uses no database and no layout composers, so it works even when the site is broken. --}}
@php
    $appName = config('app.name');
    $brandName = ($appName && $appName !== 'Laravel') ? $appName : 'AI Powered E-commerce';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | {{ $brandName }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f1f5f9; font-family: Arial, Helvetica, sans-serif; color: #1f2937; padding: 24px; }
        .card { background: #fff; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,.08); padding: 40px 32px; max-width: 480px; width: 100%; text-align: center; }
        .brand { color: #075985; font-weight: bold; font-size: 15px; margin-bottom: 24px; }
        .code { font-size: 72px; font-weight: bold; color: #075985; line-height: 1; margin: 0; }
        h1 { font-size: 22px; margin: 12px 0 8px; }
        p { color: #6b7280; line-height: 1.6; margin: 0 0 24px; }
        .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        a, button { display: inline-block; padding: 10px 22px; border-radius: 6px; font-size: 14px; text-decoration: none; cursor: pointer; border: 1px solid #075985; }
        .primary { background: #075985; color: #fff; }
        .secondary { background: #fff; color: #075985; }
    </style>
</head>
<body>
    <div class="card">
        <div class="brand">{{ $brandName }}</div>
        <p class="code">{{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <div class="actions">
            <a href="{{ url('/') }}" class="primary">Back to Home</a>
            @if (! empty($showBack))
                <button type="button" class="secondary" onclick="history.back()">Go Back</button>
            @endif
        </div>
    </div>
</body>
</html>
