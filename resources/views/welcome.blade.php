<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('spp.nama_lembaga', config('app.name')) }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-slate-800 antialiased">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-sm space-y-6 text-center">
            <img
                src="{{ asset('images/logo-spp.png') }}"
                alt="Logo {{ config('spp.nama_lembaga', config('app.name')) }}"
                class="mx-auto size-12 rounded-lg object-contain"
                width="48"
                height="48"
            >
            <div>
                <h1 class="text-lg font-semibold text-slate-900">{{ config('spp.nama_lembaga', config('app.name')) }}</h1>
                <p class="mt-1 text-sm text-slate-500">Sistem Informasi Pembayaran SPP</p>
            </div>
            <x-button :href="route('login')" icon="shield" class="w-full">Masuk</x-button>
        </div>
    </main>
</body>
</html>
