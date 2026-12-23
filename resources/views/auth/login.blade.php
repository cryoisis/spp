<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — {{ config('spp.nama_lembaga') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-slate-800 antialiased">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-sm space-y-6">
            <header class="flex flex-col items-center gap-3 text-center">
                <img
                    src="{{ asset('images/logo-spp.png') }}"
                    alt="Logo {{ config('spp.nama_lembaga') }}"
                    class="size-12 rounded-lg object-contain"
                    width="48"
                    height="48"
                >
                <div>
                    <h1 class="text-lg font-semibold text-slate-900">{{ config('spp.nama_lembaga') }}</h1>
                    <p class="text-sm text-slate-500">Sistem Informasi Pembayaran SPP</p>
                </div>
            </header>

            <x-card>
                <div class="space-y-5">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Masuk ke aplikasi</h2>
                        <p class="mt-1 text-sm text-slate-500">Gunakan akun yang telah didaftarkan.</p>
                    </div>

                    @include('partials.pesan')

                    <form method="POST" action="{{ route('login') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="identifier" class="mb-1 block text-sm font-medium text-slate-700">Username, NIS, atau NIK wali</label>
                            <x-input
                                id="identifier"
                                name="identifier"
                                :value="old('identifier')"
                                autocomplete="username"
                                required
                                autofocus
                                aria-describedby="bantuan-identifier"
                            />
                            <p id="bantuan-identifier" class="mt-1 text-xs text-slate-500">Masukkan identitas akun Anda.</p>
                        </div>

                        <x-field label="Kata sandi" for="password">
                            <x-input id="password" name="password" type="password" autocomplete="current-password" required />
                        </x-field>

                        <x-button type="submit" class="w-full">Masuk</x-button>
                    </form>
                </div>
            </x-card>
        </div>
    </main>
</body>
</html>
