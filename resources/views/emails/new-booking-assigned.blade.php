<p>Halo {{ $staff->full_name }},</p>
<p>Ada permintaan booking baru yang perlu dikonfirmasi melalui sistem <strong>Book Studio UKM Band BINUS</strong>:</p>
<ul>
    <li><strong>Kode:</strong> {{ $booking->booking_code }}</li>
    <li><strong>Pemesan:</strong> {{ $booking->user_name }} (NIM: {{ $booking->nim ?? 'Tamu Khusus' }})</li>
    <li><strong>Tanggal:</strong> {{ $booking->booking_date->format('d M Y') }}</li>
    <li><strong>Jam:</strong> {{ $booking->timeRangeLabel() }}</li>
    <li><strong>Keperluan:</strong> {{ $booking->booking_purpose === 'Other' ? $booking->custom_purpose_description : $booking->booking_purpose }}</li>
</ul>
<p>Silakan konfirmasi atau tolak melalui Staff Dashboard (tanpa komunikasi langsung dengan klien).</p>
