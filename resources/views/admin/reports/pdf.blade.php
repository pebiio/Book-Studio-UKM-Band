<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111; font-size: 12px; }
        .header { border-bottom: 3px solid #E31B23; padding-bottom: 12px; margin-bottom: 24px; }
        .title { font-size: 20px; font-weight: bold; }
        .sub { color: #555; font-size: 11px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #ddd; padding: 10px 12px; text-align: left; }
        th { background: #0A0A0A; color: #fff; font-size: 11px; text-transform: uppercase; }
        .num { text-align: right; font-weight: bold; }
        .footer { margin-top: 32px; font-size: 10px; color: #666; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">Ringkasan Eksekutif — Book Studio UKM Band BINUS</div>
        <div class="sub">Periode: {{ $summary['month_label'] }} | BINUS @Kemanggisan - Syahdan Campus</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Metrik Operasional</th>
                <th style="text-align:right;">Nilai</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Total Permintaan Booking</td><td class="num">{{ $summary['total_bookings'] }}</td></tr>
            <tr><td>Booking Confirmed</td><td class="num">{{ $summary['confirmed'] }}</td></tr>
            <tr><td>Booking Completed</td><td class="num">{{ $summary['completed'] }}</td></tr>
            <tr><td>Booking Pending</td><td class="num">{{ $summary['pending'] }}</td></tr>
            <tr><td>Booking Cancelled</td><td class="num">{{ $summary['cancelled'] }}</td></tr>
            <tr><td>Booking Rejected</td><td class="num">{{ $summary['rejected'] }}</td></tr>
            <tr><td>Total Jam Penggunaan Aktif</td><td class="num">{{ $summary['total_hours'] }} jam</td></tr>
            <tr><td>Sumber: Anggota (MEMBER)</td><td class="num">{{ $summary['member_bookings'] }}</td></tr>
            <tr><td>Sumber: Tamu Khusus (ADMIN_MANUAL)</td><td class="num">{{ $summary['admin_manual_bookings'] }}</td></tr>
        </tbody>
    </table>

    <div class="footer">
        Dicetak otomatis oleh sistem Book Studio UKM Band BINUS pada {{ now('Asia/Jakarta')->format('d M Y H:i') }} WIB.
    </div>
</body>
</html>
