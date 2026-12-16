<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $provider->name }}</title>
    <style>
        :root { --accent: {{ $provider->accent_color }}; --on-accent: #fff; --text: #1f2933; --muted: #616e7c; --line: #d9dee3; --bg: #f7f8fa; --ok: #1b7a43; --bad: #b42318; --gap: 12px; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, sans-serif; color: var(--text); background: var(--bg); overflow-wrap: anywhere; }
        header { display: flex; align-items: center; gap: var(--gap); padding: 16px; background: var(--accent); color: var(--on-accent); }
        header img, .logo { width: 56px; height: 56px; flex: none; border-radius: 12px; }
        header img { border: 2px solid var(--on-accent); }
        .logo { display: grid; place-items: center; font-size: 1.6rem; font-weight: 700; color: var(--accent); background: var(--on-accent); }
        h1 { flex: 1; min-width: 0; font-size: 1.3rem; margin: 0; }
        main { max-width: 70rem; margin: 0 auto; padding: 16px; }
        .panel { padding: 16px; background: #fff; border: 1px solid var(--line); border-radius: 8px; }
        label { display: block; margin-bottom: 6px; font-weight: 600; }
        input { width: 100%; padding: 8px; border: 1px solid var(--line); border-radius: 6px; font: inherit; }
        button { cursor: pointer; padding: 6px 12px; border: 1px solid var(--accent); border-radius: 6px; font: inherit; color: var(--on-accent); background: var(--accent); }
        button.plain { color: var(--accent); background: #fff; }
        button.confirm { color: var(--ok); background: #fff; border-color: var(--ok); }
        button.reject { color: var(--bad); background: #fff; border-color: var(--bad); }
        header button { border-color: var(--on-accent); color: var(--on-accent); background: transparent; }
        .error { margin: 6px 0 0; color: var(--bad); }
        .flash { padding: 8px; margin: 0 0 var(--gap); background: #fff; border: 1px solid var(--line); border-radius: 6px; }
        form { margin: 0; display: inline; }
        form.panel { display: block; }
        .actions { margin-top: var(--gap); }
        .table { width: 100%; overflow-x: auto; background: #fff; border: 1px solid var(--line); }
        table { border-collapse: collapse; width: 100%; min-width: 720px; }
        th, td { padding: 8px; border-bottom: 1px solid var(--line); text-align: start; vertical-align: top; overflow-wrap: normal; }
        small { color: var(--muted); }
        .pager { display: flex; justify-content: space-between; margin-top: var(--gap); }
        .pager a { color: var(--accent); }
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
        @if ($loggedIn)
            <form method="post" action="{{ route('provider.logout', $provider) }}">
                @csrf
                <button>تسجيل الخروج</button>
            </form>
        @endif
    </header>

    <main>
        @if ($loggedIn)
            @if (session('status'))
                <p class="flash" role="status">{{ session('status') }}</p>
            @endif
            @error('decision')
                <p class="flash error" role="alert">{{ $message }}</p>
            @enderror

            <div class="table">
                <table>
                    <thead>
                        <tr>
                            <th>المرجع</th>
                            <th>الخدمة</th>
                            <th>العميل</th>
                            <th>التاريخ</th>
                            <th>الأشخاص</th>
                            <th>الحالة</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($bookings as $booking)
                            <tr>
                                <td>{{ $booking->reference }}<br><small>{{ $booking->created_at->format('Y-m-d H:i') }}</small></td>
                                <td>{{ $booking->service_code }}</td>
                                <td>{{ $booking->customer_name }}<br><small>{{ $booking->customer_email }}</small>@if ($booking->customer_phone)<br><small dir="ltr">{{ $booking->customer_phone }}</small>@endif @foreach ($booking->extra ?? [] as $key => $value)<br><small>{{ $key }}: {{ is_bool($value) ? ($value ? 'yes' : 'no') : $value }}</small>@endforeach</td>
                                <td>{{ $booking->start_date->toDateString() }} → {{ $booking->end_date->toDateString() }}</td>
                                <td>{{ $booking->persons }}</td>
                                <td>{{ $booking->status }}</td>
                                <td>
                                    @if ($booking->status === 'pending')
                                        <form method="post" action="{{ route('provider.decide', [$provider, $booking->reference]) }}">
                                            @csrf
                                            <button class="confirm" name="decision" value="confirmed">تأكيد</button>
                                            <button class="reject" name="decision" value="rejected">رفض</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7">لا توجد طلبات بعد.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($bookings->hasPages())
                <nav class="pager" aria-label="الصفحات">
                    @if ($bookings->previousPageUrl())
                        <a href="{{ $bookings->previousPageUrl() }}">السابق</a>
                    @else
                        <span></span>
                    @endif
                    @if ($bookings->nextPageUrl())
                        <a href="{{ $bookings->nextPageUrl() }}">التالي</a>
                    @endif
                </nav>
            @endif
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
