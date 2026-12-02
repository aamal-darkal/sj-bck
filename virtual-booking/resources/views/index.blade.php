<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Virtual Booking Provider</title>
    <style>
        :root { --text: #1f2933; --muted: #616e7c; --line: #d9dee3; --bg: #f7f8fa; --gap: 12px; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 16px; font-family: system-ui, sans-serif; color: var(--text); background: var(--bg); overflow-wrap: anywhere; }
        main { max-width: 60rem; margin: 0 auto; }
        h1 { font-size: 1.4rem; margin: 0 0 var(--gap); }
        p { color: var(--muted); margin: 0 0 var(--gap); }
        ul { display: grid; grid-template-columns: repeat(auto-fill, minmax(14rem, 1fr)); gap: var(--gap); margin: 0; padding: 0; list-style: none; }
        a { display: flex; align-items: center; gap: var(--gap); padding: 12px; color: var(--text); text-decoration: none; background: #fff; border: 1px solid var(--line); border-inline-start: 6px solid var(--accent); border-radius: 8px; }
        img, .logo { width: 48px; height: 48px; flex: none; border-radius: 10px; }
        .logo { display: grid; place-items: center; font-size: 1.4rem; font-weight: 700; color: #fff; background: var(--accent); }
    </style>
</head>
<body>
    <main>
        <h1>Virtual Booking Provider</h1>
        <p>اختر المزوّد لتسجيل الدخول وإدارة طلبات الحجز الخاصة به.</p>

        <ul>
            @foreach ($providers as $provider)
                <li>
                    <a href="{{ route('provider.show', $provider) }}" style="--accent: {{ $provider->accent_color }}">
                        @if ($provider->image)
                            <img src="{{ asset($provider->image) }}" alt="">
                        @else
                            <span class="logo" aria-hidden="true">{{ mb_substr($provider->name, 0, 1) }}</span>
                        @endif
                        <span>{{ $provider->name }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </main>
</body>
</html>
