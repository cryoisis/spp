@props(['action', 'periode', 'opsi'])

<form method="GET" action="{{ $action }}" class="flex flex-wrap items-end gap-4">
    {{ $slot }}
    <x-field label="Tahun Ajaran" for="tahun_ajaran">
        <x-select id="tahun_ajaran" name="tahun_ajaran">
            @foreach ($opsi['tahun_ajaran'] as $tahun)
                <option value="{{ $tahun }}" @selected($tahun === $periode['tahun_ajaran'])>{{ $tahun }}</option>
            @endforeach
        </x-select>
    </x-field>
    <x-field label="Semester" for="semester">
        <x-select id="semester" name="semester">
            @foreach ($opsi['semester'] as $nilai => $label)
                <option value="{{ $nilai }}" @selected($nilai === $periode['semester'])>{{ $label }}</option>
            @endforeach
        </x-select>
    </x-field>
    <x-button type="submit" icon="filter">Tampilkan</x-button>
</form>
