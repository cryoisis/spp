@props(['kartu' => true])

@php
    // Layar >= md: tabel biasa. Layar kecil: tiap baris menjadi kartu dan label kolom
    // diambil dari atribut data-label pada <td>. Gaya md dan max-md dipisah supaya tidak bertabrakan.
    $dasar = 'w-full text-left text-sm text-slate-700 '
        .'[&_th]:whitespace-nowrap [&_th]:px-4 [&_th]:py-3 [&_th]:text-xs [&_th]:font-medium [&_th]:text-slate-500 '
        .'[&_td]:px-4 '
        .'[&_thead]:border-b [&_thead]:border-slate-200 [&_thead]:bg-slate-50 '
        .'md:[&_td]:py-3 md:[&_tbody]:divide-y md:[&_tbody]:divide-slate-100 '
        .'md:[&_tfoot]:border-t md:[&_tfoot]:border-slate-200 md:[&_tfoot]:bg-slate-50 '
        .'[&_tfoot_td]:font-semibold [&_tfoot_td]:text-slate-900';

    $kartuKelas = 'max-md:block max-md:[&_thead]:hidden '
        .'max-md:[&_tbody]:block max-md:[&_tbody]:space-y-3 '
        .'max-md:[&_tfoot]:mt-3 max-md:[&_tfoot]:block '
        .'max-md:[&_tr]:block max-md:[&_tr]:overflow-hidden max-md:[&_tr]:rounded-lg max-md:[&_tr]:border max-md:[&_tr]:border-slate-200 max-md:[&_tr]:bg-white '
        .'max-md:[&_tfoot_tr]:bg-slate-50 '
        .'max-md:[&_td]:flex max-md:[&_td]:items-center max-md:[&_td]:justify-between max-md:[&_td]:gap-4 max-md:[&_td]:py-2.5 max-md:[&_td]:text-right '
        .'max-md:[&_td]:before:shrink-0 max-md:[&_td]:before:text-left max-md:[&_td]:before:text-xs max-md:[&_td]:before:font-medium max-md:[&_td]:before:text-slate-500 '
        .'max-md:[&_td]:before:content-[attr(data-label)]';
@endphp

<div @class(['overflow-x-auto', 'max-md:p-4' => $kartu])>
    <table {{ $attributes->merge(['class' => $dasar.($kartu ? ' '.$kartuKelas : '')]) }}>
        {{ $slot }}
    </table>
</div>
