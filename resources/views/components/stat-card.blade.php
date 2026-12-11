@props(['label', 'value', 'sub' => null, 'accent' => false])

<div class="bg-white rounded-2xl border {{ $accent ? 'border-[#43125F] ring-1 ring-[#43125F]/15' : 'border-gray-200' }} p-5 shadow-xs">
    <div class="text-xs font-medium text-gray-500">{{ $label }}</div>
    <div class="mt-2 text-2xl font-bold text-[#1F082E]">{{ $value }}</div>
    @if($sub)
        <div class="mt-1 text-xs text-gray-500">{{ $sub }}</div>
    @endif
</div>
