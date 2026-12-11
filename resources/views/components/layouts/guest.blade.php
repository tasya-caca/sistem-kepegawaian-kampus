<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk Sistem' }} — SIMPEG Unika Soegijapranata</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7FC] text-[#1F082E] antialiased flex flex-col justify-center py-8 px-4">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="flex flex-col items-center text-center mb-6">
            <div class="w-14 h-14 rounded-2xl bg-[#29093C] flex items-center justify-center shadow-md border-2 border-[#FFCD00] mb-3">
                <span class="text-[#FDE047] font-bold text-xl tracking-tight">US</span>
            </div>
            <h1 class="text-xl font-bold tracking-tight text-[#1F082E]">SIMPEG Unika Soegijapranata</h1>
            <p class="text-xs text-gray-500 mt-1">Jl. Pawiyatan Luhur IV/1, Bendan Duwur, Semarang 50234</p>
        </div>

        @if(session('success'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if(session('warning'))
            <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                {{ session('warning') }}
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8">
            {{ $slot }}
        </div>

        <p class="mt-6 text-center text-xs text-gray-500">
            &copy; {{ date('Y') }} Universitas Katolik Soegijapranata &middot; Yayasan Sandjojo
        </p>
    </div>
</body>
</html>
