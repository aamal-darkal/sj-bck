<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $provider->name }}</title>
    <style>
        :root { --accent: {{ $provider->accent_color }}; --on-accent: #fff; --text: #1f2933; --muted: #616e7c; --line: #d9dee3; --bg: #f7f8fa; --bad: #b42318; --gap: 12px; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, sans-serif; color: var(--text); background: var(--bg); overflow-wrap: anywhere; }
        header { display: flex; align-items: center; gap: var(--gap); padding: 16px; background: var(--accent); color: var(--on-accent); }
        header img, .logo { width: 56px; height: 56px; flex: none; border-radius: 12px; }
        .logo { display: grid; place-items: center; font-size: 1.6rem; font-weight: 700; color: var(--accent); background: var(--on-accent); }
        h1 { font-size: 1.3rem; margin: 0; }
        main { max-width: 60rem; margin: 0 auto; padding: 16px; }
        .panel { padding: 16px; background: #fff; border: 1px solid var(--line); border-radius: 8px; }
        label { display: block; margin-bottom: 6px; font-weight: 600; }
        input { width: 100%; padding: 8px; border: 1px solid var(--line); border-radius: 6px; font: inherit; }
        button { cursor: pointer; padding: 8px 16px; border: 1px solid var(--accent); border-radius: 6px; font: inherit; color: var(--on-accent); background: var(--accent); }
        button.plain { color: var(--accent); background: #fff; }
        .error { margin: 6px 0 0; color: var(--bad); }
        form { margin: 0; }
        .actions { margin-top: var(--gap); }
    </style>
</head>
<body>
    <header>
        @if ($provider->image)
            <img src="{{ asset($provider->image) }}" alt="">
        @else
            <span class="logo" aria-hidden="true">{{ mb_substr($provider->name, 0, 1) }}</span>
        @endif
        <h1>{{ $provider->name }}</h1>
    </header>

    <main>
        @if ($loggedIn)
            <div class="panel">
                <p>تم تسجيل الدخول.</p>
                <form method="post" action="{{ route('provider.logout', $provider) }}">
                    @csrf
                    <button class="plain">تسجيل الخروج</button>
                </form>
            </div>
        @else
            <form class="panel" method="post" action="{{ route('provider.login', $provider) }}">
                @csrf
                <label for="password">كلمة المرور</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>
                @error('password')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
                <p class="actions"><button>تسجيل الدخول</button></p>
            </form>
        @endif
    </main>
</body>
</html>
