<?php

namespace App\Models;

use App\Enums\JenisDokumen;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'transaksi_id',
    'jenis',
    'path',
    'nama_asli',
    'mime_type',
    'ukuran',
    'diunggah_oleh',
    'versi',
])]
class DokumenPembayaran extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisDokumen::class,
            'ukuran' => 'integer',
            'versi' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TransaksiPembayaran, $this>
     */
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiPembayaran::class, 'transaksi_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function diunggahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    public function urlUnduh(): string
    {
        return route('dokumen.unduh', $this);
    }

    public function ukuranTampil(): string
    {
        return number_format($this->ukuran / 1024, 0, ',', '.').' KB';
    }
}
