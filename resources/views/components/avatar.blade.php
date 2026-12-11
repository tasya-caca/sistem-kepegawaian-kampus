@props([
    'pegawai' => null,
    'name' => null,
    'sub' => null,
    'size' => 'md',
    'lightbox' => true,
    'border' => false,
])

@php
    $sizeClasses = match ($size) {
        'sm' => 'w-8 h-8 text-[11px]',
        'md' => 'w-10 h-10 text-xs',
        'lg' => 'w-14 h-14 text-base',
        'xl' => 'w-20 h-20 text-2xl',
        default => 'w-10 h-10 text-xs',
    };

    $rawName = $pegawai?->nama_lengkap ?? $name ?? 'US';
    $displayName = $pegawai?->nama_bergelar ?? $rawName;
    $subText = $sub ?? ($pegawai ? trim(($pegawai->nip ?? '') . ($pegawai->ringkasan_jabatan && $pegawai->ringkasan_jabatan !== '-' ? ' · ' . $pegawai->ringkasan_jabatan : '')) : '');

    $photoUrl = \App\Support\AvatarHelper::photoUrl($pegawai);
    $initials = \App\Support\AvatarHelper::initials($rawName);
    $colors = \App\Support\AvatarHelper::colors($pegawai, $rawName);

    $borderClass = $border ? 'ring-2 ring-[#43125F]' : 'border border-black/10';
    $interactiveClass = $lightbox ? 'cursor-pointer hover:ring-2 hover:ring-[#43125F] transition' : '';

    $lightboxPayload = json_encode([
        'src' => $photoUrl,
        'initials' => $initials,
        'bg' => $colors['bg'],
        'text' => $colors['text'],
        'name' => $displayName,
        'sub' => $subText,
    ]);
@endphp

@if($photoUrl)
    <img src="{{ $photoUrl }}"
         alt="{{ $displayName }}"
         @if($lightbox)
             role="button"
             tabindex="0"
             title="Klik untuk memperbesar foto {{ $displayName }}"
             @click.stop.prevent="$dispatch('open-avatar-lightbox', {{ $lightboxPayload }})"
             @keydown.enter.stop.prevent="$dispatch('open-avatar-lightbox', {{ $lightboxPayload }})"
         @endif
         {{ $attributes->merge(['class' => "{$sizeClasses} rounded-full object-cover shrink-0 {$borderClass} {$interactiveClass}"]) }}>
@else
    <span style="background-color: {{ $colors['bg'] }}; color: {{ $colors['text'] }};"
          @if($lightbox)
              role="button"
              tabindex="0"
              title="Klik untuk memperbesar avatar {{ $displayName }}"
              @click.stop.prevent="$dispatch('open-avatar-lightbox', {{ $lightboxPayload }})"
              @keydown.enter.stop.prevent="$dispatch('open-avatar-lightbox', {{ $lightboxPayload }})"
          @endif
          {{ $attributes->merge(['class' => "{$sizeClasses} rounded-full font-bold inline-flex items-center justify-center shrink-0 select-none tracking-tight {$borderClass} {$interactiveClass}"]) }}>
        {{ $initials }}
    </span>
@endif
