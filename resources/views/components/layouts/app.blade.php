@props(['title' => 'Dashboard', 'breadcrumbs' => []])

@php
    $user = auth()->user();
    $role = $user?->getRoleNames()->first() ?? 'pegawai';
    $unreadCount = $user ? \App\Models\Notifikasi::where('user_id', $user->id)->whereNull('dibaca_pada')->count() : 0;
    $pegawaiUser = $user?->pegawai;
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — SIMPEG Unika Soegijapranata</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F5F6F8] text-[#1A1A1A] antialiased"
      x-data="{
          sidebarOpen: window.innerWidth >= 1024,
          mobileMenu: false,
          toast: { show: {{ session('success') || session('error') || session('warning') ? 'true' : 'false' }}, message: @js(session('success') ?? session('error') ?? session('warning') ?? ''), type: @js(session('error') ? 'error' : (session('warning') ? 'warning' : 'success')) },
          lightbox: { open: false, src: null, initials: '', bg: '#1A1A1A', text: '#FFD500', name: '', sub: '' }
      }"
      x-init="if(toast.show){ setTimeout(() => toast.show = false, 4500) }"
      @open-avatar-lightbox.window="lightbox = { open: true, ...$event.detail }"
      @keydown.escape.window="lightbox.open = false">

    <!-- Modal Lightbox Foto Profil -->
    <div x-show="lightbox.open" x-cloak x-transition
         @click="lightbox.open = false"
         class="fixed inset-0 z-[60] bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.stop class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl border border-gray-200 relative text-center">
            <button type="button" @click="lightbox.open = false"
                    aria-label="Tutup pratinjau foto"
                    class="absolute top-3 right-3 w-8 h-8 rounded-full bg-[#F5F6F8] hover:bg-[#FFD500] text-[#1A1A1A] font-bold flex items-center justify-center cursor-pointer">
                &times;
            </button>
            <div class="flex flex-col items-center pt-2">
                <template x-if="lightbox.src">
                    <img :src="lightbox.src" :alt="lightbox.name"
                         class="w-64 h-64 sm:w-72 sm:h-72 rounded-2xl object-cover border-2 border-[#FFD500] shadow-md">
                </template>
                <template x-if="!lightbox.src">
                    <div class="w-48 h-48 rounded-full flex items-center justify-center font-bold text-5xl border-4 border-[#FFD500] shadow-md select-none"
                         :style="`background-color: ${lightbox.bg}; color: ${lightbox.text};`"
                         x-text="lightbox.initials">
                    </div>
                </template>
                <h3 class="mt-4 text-base font-bold text-[#1A1A1A]" x-text="lightbox.name"></h3>
                <p class="text-xs text-gray-500 mt-1" x-show="lightbox.sub" x-text="lightbox.sub"></p>
                <button type="button" @click="lightbox.open = false"
                        class="mt-4 rounded-xl bg-[#1A1A1A] hover:bg-black text-[#FFD500] font-semibold px-5 py-2 text-xs cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div x-show="toast.show" x-cloak
         x-transition
         class="fixed bottom-5 right-5 z-50 max-w-sm rounded-xl border px-4 py-3 shadow-lg flex items-center gap-3"
         :class="{
             'bg-emerald-50 border-emerald-200 text-emerald-900': toast.type === 'success',
             'bg-rose-50 border-rose-200 text-rose-900': toast.type === 'error',
             'bg-amber-50 border-amber-200 text-amber-900': toast.type === 'warning'
         }">
        <span class="text-sm font-medium" x-text="toast.message"></span>
        <button @click="toast.show = false" class="text-xs opacity-60 hover:opacity-100">&times;</button>
    </div>

    <div class="min-h-screen flex">
        <!-- Mobile Backdrop -->
        <div x-show="mobileMenu" x-cloak @click="mobileMenu = false"
             class="fixed inset-0 z-30 bg-black/50 lg:hidden"></div>

        <!-- Sidebar Kiri -->
        <aside class="fixed inset-y-0 left-0 z-40 flex flex-col bg-[#1A1A1A] text-white transition-all duration-200 lg:static lg:translate-x-0"
               :class="[
                   mobileMenu ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                   sidebarOpen ? 'w-64' : 'w-20'
               ]">
            <!-- Brand Header -->
            <div class="h-16 flex items-center justify-between px-4 border-b border-white/10">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 overflow-hidden">
                    <div class="w-9 h-9 rounded-lg bg-[#FFD500] text-[#1A1A1A] font-bold flex items-center justify-center shrink-0 text-sm">
                        US
                    </div>
                    <div x-show="sidebarOpen" class="leading-tight truncate">
                        <div class="font-bold text-sm tracking-tight text-white">SIMPEG UNIKA</div>
                        <div class="text-[11px] text-gray-400">Soegijapranata</div>
                    </div>
                </a>
                <button @click="sidebarOpen = !sidebarOpen" class="hidden lg:inline-flex p-1.5 rounded-lg text-gray-400 hover:text-white hover:bg-white/10" title="Lipat Sidebar">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                </button>
            </div>

            <!-- Navigation Menu per Role -->
            <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1 text-sm">
                @php
                    $navItem = fn($route, $label, $activePattern) => [
                        'url' => \Illuminate\Support\Facades\Route::has($route) ? route($route) : null,
                        'label' => $label,
                        'active' => request()->routeIs($activePattern),
                    ];
                @endphp

                <!-- Menu Utama (Semua Role) -->
                <div x-show="sidebarOpen" class="px-3 pt-1 pb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Utama</div>
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('dashboard') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span x-show="sidebarOpen" class="truncate">Dashboard</span>
                </a>

                <a href="{{ route('pencarian.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('pencarian.*') || request()->routeIs('pegawai.kartu') || request()->routeIs('pegawai.publik') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span x-show="sidebarOpen" class="truncate">Direktori Pegawai</span>
                </a>

                @if($pegawaiUser)
                    <!-- Layanan Mandiri Pegawai -->
                    <div x-show="sidebarOpen" class="px-3 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Layanan Pegawai</div>

                    @if(\Illuminate\Support\Facades\Route::has('presensi.index'))
                    <a href="{{ route('presensi.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('presensi.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Presensi Harian</span>
                    </a>
                    @endif

                    @if(\Illuminate\Support\Facades\Route::has('cuti.index'))
                    <a href="{{ route('cuti.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('cuti.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Cuti & Izin</span>
                    </a>
                    @endif

                    @if($pegawaiUser->tipe_pegawai === 'dosen' && \Illuminate\Support\Facades\Route::has('sks.index'))
                    <a href="{{ route('sks.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('sks.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Beban Mengajar (SKS)</span>
                    </a>
                    @endif

                    @if(\Illuminate\Support\Facades\Route::has('slip-gaji.index'))
                    <a href="{{ route('slip-gaji.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('slip-gaji.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Slip Gaji</span>
                    </a>
                    @endif

                    @if(\Illuminate\Support\Facades\Route::has('struktur.saya'))
                    <a href="{{ route('struktur.saya') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('struktur.saya') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Struktur Organisasi</span>
                    </a>
                    @endif
                @endif

                <!-- Menu Atasan -->
                @if($user->hasAnyRole(['atasan', 'admin_sdm', 'pimpinan']))
                    @if(\Illuminate\Support\Facades\Route::has('atasan.cuti.index'))
                    <div x-show="sidebarOpen" class="px-3 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Persetujuan Atasan</div>
                    <a href="{{ route('atasan.cuti.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('atasan.cuti.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Permohonan Cuti</span>
                    </a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('atasan.sks.index'))
                    <a href="{{ route('atasan.sks.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('atasan.sks.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Verifikasi SKS Tim</span>
                    </a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('atasan.tim.index'))
                    <a href="{{ route('atasan.tim.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('atasan.tim.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Presensi & Tim Unit</span>
                    </a>
                    @endif
                @endif

                <!-- Menu Admin SDM (LPSDM) -->
                @if($user->hasRole('admin_sdm'))
                    <div x-show="sidebarOpen" class="px-3 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Admin SDM (LPSDM)</div>
                    <a href="{{ route('admin.pegawai.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('admin.pegawai.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Master Pegawai</span>
                    </a>
                    <a href="{{ route('admin.unit-kerja.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('admin.unit-kerja.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Unit Kerja (Tree)</span>
                    </a>
                    <a href="{{ route('admin.jabatan.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('admin.jabatan.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Master Jabatan</span>
                    </a>
                    @if(\Illuminate\Support\Facades\Route::has('admin.cuti.master'))
                    <a href="{{ route('admin.cuti.master') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('admin.cuti.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Manajemen Cuti & Libur</span>
                    </a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('pengumuman.index'))
                    <a href="{{ route('pengumuman.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('pengumuman.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Pengumuman</span>
                    </a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('admin.shift.index'))
                    <a href="{{ route('admin.shift.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('admin.shift.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Shift Satpam</span>
                    </a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('admin.presensi.koreksi.index'))
                    <a href="{{ route('admin.presensi.koreksi.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('admin.presensi.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Koreksi Presensi</span>
                    </a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('organisasi.chart'))
                    <a href="{{ route('organisasi.chart') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('organisasi.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Bagan Organisasi</span>
                    </a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('laporan.index'))
                    <a href="{{ route('laporan.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('laporan.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Laporan SDM</span>
                    </a>
                    @endif
                @endif

                <!-- Menu Admin Payroll (BAK) -->
                @if($user->hasRole('admin_payroll'))
                    <div x-show="sidebarOpen" class="px-3 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Admin Payroll (BAK)</div>
                    @if(\Illuminate\Support\Facades\Route::has('payroll.komponen.index'))
                    <a href="{{ route('payroll.komponen.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('payroll.komponen.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Komponen Gaji</span>
                    </a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('payroll.proses.index'))
                    <a href="{{ route('payroll.proses.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('payroll.proses.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Proses Penggajian</span>
                    </a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('laporan.index'))
                    <a href="{{ route('laporan.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('laporan.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Laporan Keuangan & SDM</span>
                    </a>
                    @endif
                @endif

                <!-- Menu Pimpinan -->
                @if($user->hasRole('pimpinan'))
                    <div x-show="sidebarOpen" class="px-3 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Pimpinan Eksekutif</div>
                    @if(\Illuminate\Support\Facades\Route::has('organisasi.chart'))
                    <a href="{{ route('organisasi.chart') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('organisasi.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Bagan Organisasi</span>
                    </a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('laporan.index'))
                    <a href="{{ route('laporan.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('laporan.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Laporan Eksekutif</span>
                    </a>
                    @endif
                @endif

                <!-- Menu Sistem (Super Admin BMSI & Admin SDM untuk Kelola Akun) -->
                @if($user->hasAnyRole(['super_admin', 'admin_sdm']))
                    <div x-show="sidebarOpen" class="px-3 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Sistem & Keamanan</div>
                    <a href="{{ route('admin.users.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Kelola User & Role</span>
                    </a>
                @endif

                @if($user->hasRole('super_admin'))
                    @if(\Illuminate\Support\Facades\Route::has('superadmin.audit.index'))
                    <a href="{{ route('superadmin.audit.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('superadmin.audit.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Audit Log</span>
                    </a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('superadmin.pengaturan.index'))
                    <a href="{{ route('superadmin.pengaturan.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('superadmin.pengaturan.*') ? 'bg-[#FFD500] text-[#1A1A1A] font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span x-show="sidebarOpen" class="truncate">Pengaturan & Backup</span>
                    </a>
                    @endif
                @endif
            </nav>

            <!-- User Role Footer -->
            <div class="p-3 border-t border-white/10" x-show="sidebarOpen">
                <div class="rounded-xl bg-white/5 p-2.5 text-xs">
                    <div class="text-gray-400">Masuk sebagai</div>
                    <div class="font-semibold text-[#FFD500] truncate">{{ $user->roleLabel() }}</div>
                </div>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Topbar -->
            <header class="h-16 bg-white border-b border-gray-200 px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-20">
                <div class="flex items-center gap-3 flex-1">
                    <button @click="mobileMenu = true" class="lg:hidden p-2 rounded-lg text-gray-600 hover:bg-gray-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>

                    @unless($user->hasAnyRole(['pimpinan', 'admin_payroll']))
                    <!-- Pencarian Global Autocomplete -->
                    <div class="relative w-full max-w-md"
                         x-data="{
                             q: '',
                             results: [],
                             open: false,
                             loading: false,
                             async search() {
                                 if (this.q.trim().length < 2) { this.results = []; this.open = false; return; }
                                 this.loading = true;
                                 try {
                                     const res = await fetch(`{{ route('api.pencarian') }}?q=${encodeURIComponent(this.q)}`);
                                     const json = await res.json();
                                     this.results = json.data || [];
                                     this.open = true;
                                 } finally {
                                     this.loading = false;
                                 }
                             }
                         }"
                         @click.outside="open = false">
                        <form action="{{ route('pencarian.index') }}" method="GET" class="relative">
                            <input type="text" name="q" x-model="q" @input.debounce.250ms="search()"
                                   placeholder="Cari Direktori: Nama / NIP / Unit / Jabatan..."
                                   class="w-full rounded-xl border border-gray-200 bg-[#F5F6F8] pl-9 pr-4 py-2 text-sm focus:bg-white focus:border-[#FFD500] focus:outline-none">
                            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </form>

                        <!-- Autocomplete Dropdown -->
                        <div x-show="open" x-cloak
                             class="absolute left-0 right-0 mt-1.5 bg-white rounded-xl border border-gray-200 shadow-xl overflow-hidden z-50">
                            <template x-if="loading">
                                <div class="p-3 text-xs text-gray-500">Mencari pegawai...</div>
                            </template>
                            <template x-if="!loading && results.length === 0">
                                <div class="p-3 text-xs text-gray-500">Tidak ada pegawai yang cocok.</div>
                            </template>
                            <template x-for="item in results" :key="item.id">
                                <a :href="item.url" class="flex items-center gap-3 px-4 py-2.5 hover:bg-amber-50 border-b border-gray-100 last:border-0">
                                    <template x-if="item.foto_url">
                                        <img :src="item.foto_url" :alt="item.nama"
                                             @click.stop.prevent="$dispatch('open-avatar-lightbox', { src: item.foto_url, initials: item.initials, bg: item.avatar_bg, text: item.avatar_text, name: item.nama, sub: (item.nip ? item.nip + ' · ' : '') + item.unit })"
                                             class="w-8 h-8 rounded-full object-cover shrink-0 border border-black/10 hover:ring-2 hover:ring-[#FFD500]">
                                    </template>
                                    <template x-if="!item.foto_url">
                                        <span @click.stop.prevent="$dispatch('open-avatar-lightbox', { src: null, initials: item.initials, bg: item.avatar_bg, text: item.avatar_text, name: item.nama, sub: (item.nip ? item.nip + ' · ' : '') + item.unit })"
                                              :style="`background-color: ${item.avatar_bg}; color: ${item.avatar_text};`"
                                              class="w-8 h-8 rounded-full font-bold text-[11px] inline-flex items-center justify-center shrink-0 hover:ring-2 hover:ring-[#FFD500]"
                                              x-text="item.initials"></span>
                                    </template>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold text-sm text-[#1A1A1A] truncate" x-text="item.nama"></span>
                                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-gray-100 text-gray-700 font-medium shrink-0" x-text="item.tipe"></span>
                                        </div>
                                        <div class="text-xs text-gray-500 mt-0.5 truncate">
                                            <template x-if="item.nip">
                                                <span><span x-text="item.nip"></span> &middot; </span>
                                            </template>
                                            <span x-text="item.unit"></span> &middot; <span x-text="item.jabatan"></span>
                                        </div>
                                    </div>
                                </a>
                            </template>
                            <a :href="`{{ route('pencarian.index') }}?q=${encodeURIComponent(q)}`"
                               class="block bg-[#F5F6F8] px-4 py-2 text-xs font-semibold text-center text-[#1A1A1A] hover:bg-[#FFD500]">
                                Lihat Semua Hasil & Filter Lanjutan &rarr;
                            </a>
                        </div>
                    </div>
                    @endunless
                </div>

                <!-- Notifikasi & Profil -->
                <div class="flex items-center gap-3">
                    <a href="{{ route('notifikasi.index') }}" class="relative p-2 rounded-xl text-gray-600 hover:bg-gray-100" title="Notifikasi">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-5-5.917V5a2 2 0 10-4 0v.083A6.002 6.002 0 004 11v3.159c0 .538-.214 1.055-.595 1.436L2 17h5m5 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        @if($unreadCount > 0)
                            <span class="absolute top-1 right-1 w-4 h-4 rounded-full bg-[#FFD500] text-[#1A1A1A] text-[10px] font-bold flex items-center justify-center">{{ $unreadCount }}</span>
                        @endif
                    </a>

                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button @click="open = !open" class="flex items-center gap-2.5 rounded-xl px-2.5 py-1.5 hover:bg-gray-100 cursor-pointer">
                            <x-avatar :pegawai="$pegawaiUser" :name="$user->name" size="sm" :lightbox="false" />
                            <div class="hidden sm:block text-left leading-tight">
                                <div class="text-xs font-semibold text-[#1A1A1A] max-w-[140px] truncate">{{ $user->name }}</div>
                                <div class="text-[11px] text-gray-500">{{ $user->nip_nidn }}</div>
                            </div>
                        </button>
                        <div x-show="open" x-cloak class="absolute right-0 mt-2 w-60 bg-white rounded-xl border border-gray-200 shadow-lg py-1.5 z-50">
                            <div class="px-4 py-2.5 border-b border-gray-100 flex items-center gap-2.5">
                                <x-avatar :pegawai="$pegawaiUser" :name="$user->name" size="sm" />
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold truncate">{{ $user->name }}</div>
                                    <div class="text-[11px] text-gray-500">{{ $user->roleLabel() }}</div>
                                </div>
                            </div>
                            <a href="{{ route('profil.show') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Profil & Ganti Sandi</a>
                            @if($pegawaiUser)
                                <a href="{{ route('pegawai.kartu', $pegawaiUser->id) }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Kartu Profil Pegawai</a>
                            @endif
                            <form action="{{ route('logout') }}" method="POST" class="border-t border-gray-100 mt-1 pt-1">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-rose-600 hover:bg-rose-50 font-medium">Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Breadcrumb & Main Content -->
            <main class="flex-1 p-4 sm:p-6">
                @if(!empty($breadcrumbs))
                    <nav class="mb-4 flex items-center gap-2 text-xs text-gray-500" aria-label="Breadcrumb">
                        <a href="{{ route('dashboard') }}" class="hover:text-[#1A1A1A]">Beranda</a>
                        @foreach($breadcrumbs as $crumb)
                            <span>/</span>
                            @if(!empty($crumb['url']))
                                <a href="{{ $crumb['url'] }}" class="hover:text-[#1A1A1A]">{{ $crumb['label'] }}</a>
                            @else
                                <span class="text-[#1A1A1A] font-semibold">{{ $crumb['label'] }}</span>
                            @endif
                        @endforeach
                    </nav>
                @endif

                {{ $slot }}
            </main>

            <footer class="bg-white border-t border-gray-200 px-6 py-3 text-xs text-gray-500 flex flex-col sm:flex-row justify-between gap-2">
                <span>&copy; {{ date('Y') }} Universitas Katolik Soegijapranata Semarang</span>
                <span>Sistem Informasi Kepegawaian Terpadu</span>
            </footer>
        </div>
    </div>
</body>
</html>
