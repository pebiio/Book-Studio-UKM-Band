<div class="flex flex-wrap gap-2 pb-6 border-b line text-xs">
    <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 border {{ request()->routeIs('admin.dashboard') ? 'border-brand text-white bg-brand/10' : 'line text-neutral-400 hover:text-white' }}">Overview</a>
    <a href="{{ route('admin.bookings.index') }}" class="px-3 py-1.5 border {{ request()->routeIs('admin.bookings.*') ? 'border-brand text-white bg-brand/10' : 'line text-neutral-400 hover:text-white' }}">Booking</a>
    <a href="{{ route('admin.shifts.index') }}" class="px-3 py-1.5 border {{ request()->routeIs('admin.shifts.*') ? 'border-brand text-white bg-brand/10' : 'line text-neutral-400 hover:text-white' }}">Shift Harian</a>
    <a href="{{ route('admin.inventory.index') }}" class="px-3 py-1.5 border {{ request()->routeIs('admin.inventory.*') ? 'border-brand text-white bg-brand/10' : 'line text-neutral-400 hover:text-white' }}">Inventaris</a>
    <a href="{{ route('admin.users.index') }}" class="px-3 py-1.5 border {{ request()->routeIs('admin.users.*') ? 'border-brand text-white bg-brand/10' : 'line text-neutral-400 hover:text-white' }}">User & CSV</a>
    <a href="{{ route('admin.reports.index') }}" class="px-3 py-1.5 border {{ request()->routeIs('admin.reports.*') ? 'border-brand text-white bg-brand/10' : 'line text-neutral-400 hover:text-white' }}">Laporan PDF/CSV</a>
    <a href="{{ route('admin.settings.index') }}" class="px-3 py-1.5 border {{ request()->routeIs('admin.settings.*') ? 'border-brand text-white bg-brand/10' : 'line text-neutral-400 hover:text-white' }}">Pengaturan</a>
</div>
