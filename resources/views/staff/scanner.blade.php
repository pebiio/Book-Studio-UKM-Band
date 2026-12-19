@extends('layouts.app')
@section('title', 'QR Scanner Check-in')

@push('head')
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
@endpush

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    <div class="pb-5 border-b line">
        <h1 class="text-2xl font-semibold tracking-tight">QR Scanner Check-in</h1>
        <p class="text-sm text-neutral-400 mt-1">Scan QR Code anggota lalu <strong>cocokkan Nama & NIM dengan KTM / Flazz BINUS</strong> sebelum menekan Confirm Check-in.</p>
    </div>

    <div class="border line bg-surface p-4 space-y-3">
        <div class="flex items-center gap-3">
            <button type="button" id="startCamBtn" class="px-4 py-2 btn-primary text-xs font-medium">Aktifkan kamera</button>
            <button type="button" id="stopCamBtn" class="px-4 py-2 btn-ghost text-xs">Hentikan</button>
        </div>
        <video id="video" class="w-full max-h-80 bg-black hidden" playsinline></video>
        <canvas id="canvas" class="hidden"></canvas>
    </div>

    <div class="border line bg-surface p-4">
        <label class="block text-xs text-neutral-400 mb-1.5">Input manual QR Token (fallback)</label>
        <div class="flex gap-2">
            <input type="text" id="manualToken" class="flex-1 px-3 py-2 text-sm font-mono" placeholder="Tempel qr_token di sini">
            <button type="button" id="verifyBtn" class="px-4 py-2 btn-ghost text-sm">Verifikasi</button>
        </div>
    </div>

    <div id="resultBox" class="hidden border p-5"></div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const ctx = canvas.getContext('2d');
    const resultBox = document.getElementById('resultBox');
    const tokenInput = document.getElementById('manualToken');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let stream = null;
    let scanning = false;

    async function verify(token) {
        const res = await fetch(@json(route('staff.scanner.verify')), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ qr_token: token }),
        });
        const data = await res.json();
        resultBox.classList.remove('hidden', 'border-ok/50', 'bg-ok/10', 'border-brand/50', 'bg-brand/10');
        if (res.ok && data.status === 'BOOKING VERIFIED') {
            const b = data.booking;
            resultBox.classList.add('border-ok/50', 'bg-ok/10');
            resultBox.innerHTML = `
                <div class="font-mono text-xs text-ok uppercase">${data.status}</div>
                <div class="mt-2 text-lg font-semibold">${b.user_name}</div>
                <div class="font-mono text-sm text-neutral-200 tabular">NIM: ${b.nim} | ${b.booking_code}</div>
                <div class="mt-1 text-sm text-neutral-300">${b.booking_date} • ${b.time_range} • ${b.purpose}</div>
                <div class="mt-3 text-xs text-warn">Wajib cocokkan Nama & NIM di atas dengan KTM/Flazz BINUS.</div>
                <form method="POST" action="${b.check_in_url}" class="mt-4">
                    <input type="hidden" name="_token" value="${csrf}">
                    <button type="submit" class="px-5 py-2.5 bg-ok text-black text-sm font-medium">CONFIRM CHECK-IN</button>
                </form>
            `;
        } else {
            resultBox.classList.add('border-brand/50', 'bg-brand/10');
            resultBox.innerHTML = `<div class="font-mono text-xs text-brand uppercase">${data.status}</div><div class="mt-1 text-sm">${data.message}</div>`;
        }
    }

    function tick() {
        if (!scanning) return;
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(img.data, img.width, img.height);
            if (code && code.data) {
                scanning = false;
                stopCam();
                tokenInput.value = code.data;
                verify(code.data);
                return;
            }
        }
        requestAnimationFrame(tick);
    }

    function stopCam() {
        scanning = false;
        if (stream) {
            stream.getTracks().forEach(t => t.stop());
            stream = null;
        }
        video.classList.add('hidden');
    }

    document.getElementById('startCamBtn').addEventListener('click', async () => {
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            video.srcObject = stream;
            await video.play();
            video.classList.remove('hidden');
            scanning = true;
            requestAnimationFrame(tick);
        } catch (err) {
            alert('Kamera tidak tersedia. Gunakan input token manual.');
        }
    });
    document.getElementById('stopCamBtn').addEventListener('click', stopCam);
    document.getElementById('verifyBtn').addEventListener('click', () => {
        if (tokenInput.value.trim()) verify(tokenInput.value.trim());
    });
})();
</script>
@endpush
