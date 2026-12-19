@extends('layouts.app')
@section('title', 'Admin Dashboard')

@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-8">
    @include('admin.nav')

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <div class="p-4 border line bg-surface">
            <div class="text-xs text-neutral-400">Pending</div>
            <div class="mt-2 text-2xl font-mono font-semibold tabular">{{ $kpis['pending_bookings'] }}</div>
        </div>
        <div class="p-4 border line bg-surface">
            <div class="text-xs text-neutral-400">Confirmed hari ini</div>
            <div class="mt-2 text-2xl font-mono font-semibold tabular">{{ $kpis['confirmed_today'] }}</div>
        </div>
        <div class="p-4 border line bg-surface">
            <div class="text-xs text-neutral-400">Jam pakai bulan ini</div>
            <div class="mt-2 text-2xl font-mono font-semibold tabular">{{ $kpis['hours_this_month'] }}j</div>
        </div>
        <div class="p-4 border line bg-surface">
            <div class="text-xs text-neutral-400">Anggota aktif</div>
            <div class="mt-2 text-2xl font-mono font-semibold tabular">{{ $kpis['active_members'] }}</div>
        </div>
        <div class="p-4 border line bg-surface">
            <div class="text-xs text-neutral-400">Alat maintenance</div>
            <div class="mt-2 text-2xl font-mono font-semibold tabular text-warn">{{ $kpis['maintenance_items'] }}</div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 border line bg-surface p-5">
            <h2 class="text-sm font-medium mb-4">Jam penggunaan studio (7 hari terakhir)</h2>
            <canvas id="usageChart" height="120"></canvas>
        </div>
        <div class="border line bg-surface p-5">
            <h2 class="text-sm font-medium mb-3">Aktivitas terbaru</h2>
            <div class="space-y-3 text-xs">
                @forelse($recentLogs as $log)
                    <div class="pb-2 border-b line">
                        <div class="font-mono text-neutral-300">{{ $log->action }}</div>
                        <div class="text-neutral-400 mt-0.5">{{ $log->description }}</div>
                    </div>
                @empty
                    <div class="text-neutral-500">Belum ada aktivitas.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
new Chart(document.getElementById('usageChart'), {
    type: 'bar',
    data: {
        labels: @json($chartLabels),
        datasets: [{
            label: 'Jam Pakai',
            data: @json($chartHours),
            backgroundColor: '#E31B23',
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: {
            x: { ticks: { color: '#999' }, grid: { color: '#222' } },
            y: { beginAtZero: true, ticks: { color: '#999', stepSize: 1 }, grid: { color: '#222' } }
        }
    }
});
</script>
@endpush
