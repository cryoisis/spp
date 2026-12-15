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
            <div class="flex flex-col items-center gap-3 text-center">
                <span class="inline-flex size-12 items-center justify-center rounded-lg bg-mic-950 text-sm font-bold text-white">SPP</span>
                <div>
                    <h1 class="text-lg font-semibold text-slate-900">{{ config('spp.nama_lembaga') }}</h1>
                    <p class="text-sm text-slate-500">Sistem Informasi Pembayaran SPP</p>
                </div>
            </div>

            <x-card>
                <div class="mt-5 space-y-5">
                    @include('partials.pesan')

                    <form id="form-masuk" method="POST" action="{{ route('login') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="identifier" id="label-identifier" class="mb-1 block text-sm font-medium text-slate-700">Username staf</label>
                            <x-input id="identifier" name="identifier" :value="old('identifier')" autocomplete="username" required autofocus aria-describedby="bantuan-identifier" />
                            <p id="bantuan-identifier" class="mt-1 text-xs text-slate-500">Masukkan username yang diberikan Bendahara.</p>
                        </div>

                        <x-field label="Kata sandi" for="password">
                            <x-input id="password" name="password" type="password" autocomplete="current-password" required />
                        </x-field>

                        <x-button type="submit" icon="shield" class="w-full">Masuk</x-button>
                    </form>
                </div>
            </x-card>

        </div>
    </main>

    <script>
        (function () {
            const tabs = document.querySelectorAll('.tab-masuk');
            const label = document.getElementById('label-identifier');
            const bantuan = document.getElementById('bantuan-identifier');

            const aktif = (tombol) => {
                tabs.forEach((tab) => tab.setAttribute('aria-selected', tab === tombol ? 'true' : 'false'));

                if (tombol.dataset.jenis === 'portal') {
                    label.textContent = 'NIS santri atau NIK wali';
                    bantuan.textContent = 'Gunakan NIS santri atau NIK wali yang telah dihubungkan Bendahara.';
                } else {
                    label.textContent = 'Username staf';
                    bantuan.textContent = 'Masukkan username yang diberikan Bendahara.';
                }
            };

            tabs.forEach((tab) => tab.addEventListener('click', () => aktif(tab)));
            aktif(tabs[0]);
        })();
    </script>
</body>
</html>
