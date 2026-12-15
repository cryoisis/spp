@if (session('sukses'))
    <div role="status" class="flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-emerald-600" />
        <p>{{ session('sukses') }}</p>
    </div>
@endif

@if (session('error'))
    <div role="alert" class="flex items-start gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <x-icon name="alert" class="mt-0.5 size-5 shrink-0 text-rose-600" />
        <p>{{ session('error') }}</p>
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="flex items-start gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <x-icon name="alert" class="mt-0.5 size-5 shrink-0 text-rose-600" />
        <div>
            <p class="font-medium">Periksa kembali data berikut:</p>
            <ul class="mt-1 list-inside list-disc space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
