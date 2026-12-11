@props(['type' => 'neutral'])

@php
    $classes = match ($type) {
        'hadir', 'disetujui', 'success', 'aktif', 'released' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'terlambat', 'pulang_cepat' => 'bg-orange-50 text-orange-700 border-orange-200',
        'izin', 'menunggu', 'warning', 'locked' => 'bg-amber-50 text-amber-800 border-amber-200',
        'sakit', 'info' => 'bg-sky-50 text-sky-700 border-sky-200',
        'alpa', 'ditolak', 'danger', 'nonaktif' => 'bg-rose-50 text-rose-700 border-rose-200',
        'unika', 'lembur' => 'bg-[#F3E8FA] text-[#43125F] border-[#E2CCF0]',
        default => 'bg-purple-50/70 text-[#1F082E] border-purple-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {$classes}"]) }}>
    {{ $slot }}
</span>
