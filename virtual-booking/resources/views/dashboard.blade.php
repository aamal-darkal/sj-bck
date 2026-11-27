<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Virtual Booking Provider</title>
    <style>
        :root { --text: #1f2933; --muted: #616e7c; --line: #d9dee3; --bg: #f7f8fa; --ok: #1b7a43; --bad: #b42318; --gap: 12px; }
        body { margin: 0; padding: 16px; font-family: system-ui, sans-serif; color: var(--text); background: var(--bg); }
        h1 { font-size: 1.4rem; margin: 0 0 var(--gap); }
        nav { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: var(--gap); }
        nav a { color: var(--text); padding: 4px 10px; border: 1px solid var(--line); border-radius: 999px; text-decoration: none; background: #fff; }
        nav a.current { border-color: var(--text); font-weight: 600; }
        .table { width: 100%; overflow-x: auto; background: #fff; border: 1px solid var(--line); }
        table { border-collapse: collapse; width: 100%; min-width: 760px; }
        th, td { padding: 8px; border-bottom: 1px solid var(--line); text-align: start; vertical-align: top; }
        small { color: var(--muted); }
        form { display: inline; }
        button { cursor: pointer; padding: 4px 10px; border: 1px solid var(--line); border-radius: 6px; background: #fff; }
        .confirm { color: var(--ok); border-color: var(--ok); }
        .reject { color: var(--bad); border-color: var(--bad); }
        .flash { padding: 8px; margin-bottom: var(--gap); background: #fff; border: 1px solid var(--line); }
    </style>
</head>
<body>
    <h1>Virtual Booking Provider — طلبات الحجز</h1>

    @if (session('status'))
        <p class="flash">{{ session('status') }}</p>
    @endif

    <nav aria-label="المزوّدون">
        <a href="{{ route('dashboard') }}" @class(['current' => $provider === null])>الكل</a>
        @foreach ($providers as $code => $details)
            <a href="{{ route('dashboard', ['provider' => $code]) }}" @class(['current' => $provider === $code])>{{ $details['name'] }}</a>
        @endforeach
    </nav>

    <div class="table">
        <table>
            <thead>
                <tr>
                    <th>المرجع</th>
                    <th>المزوّد / الخدمة</th>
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
                        <td>{{ $providers[$booking->provider_code]['name'] ?? $booking->provider_code }}<br><small>{{ $booking->service_code }}</small></td>
                        <td>{{ $booking->customer_name }}<br><small>{{ $booking->customer_email }}</small>@if ($booking->customer_phone)<br><small dir="ltr">{{ $booking->customer_phone }}</small>@endif</td>
                        <td>{{ $booking->start_date->toDateString() }} → {{ $booking->end_date->toDateString() }}</td>
                        <td>{{ $booking->persons }}</td>
                        <td>{{ $booking->status }}</td>
                        <td>
                            @if ($booking->status === 'pending')
                                <form method="post" action="{{ route('dashboard.decide', $booking) }}">
                                    @csrf
                                    <button class="confirm" name="decision" value="confirmed">تأكيد</button>
                                </form>
                                <form method="post" action="{{ route('dashboard.decide', $booking) }}">
                                    @csrf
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

    {{ $bookings->links() }}
</body>
</html>
