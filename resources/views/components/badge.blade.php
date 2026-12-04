@props(['type' => 'neutral'])

@php
    $classes = match ($type) {
        'hadir', 'disetujui', 'success', 'aktif', 'released' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'izin', 'terlambat', 'menunggu', 'warning', 'locked' => 'bg-amber-50 text-amber-800 border-amber-200',
        'sakit', 'info' => 'bg-sky-50 text-sky-700 border-sky-200',
        'alpa', 'ditolak', 'danger', 'nonaktif' => 'bg-rose-50 text-rose-700 border-rose-200',
        'unika' => 'bg-[#FFD500] text-[#1A1A1A] border-[#E6C000]',
        default => 'bg-gray-100 text-gray-700 border-gray-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {$classes}"]) }}>
    {{ $slot }}
</span>
