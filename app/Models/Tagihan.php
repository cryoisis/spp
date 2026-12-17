<?php

namespace App\Models;

use App\Enums\StatusTransaksi;
use App\Services\Semester;
use Database\Factories\TagihanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'santri_id',
    'tahun_ajaran',
    'semester',
    'bulan',
    'tahun',
    'nominal',
    'jatuh_tempo',
    'diterbitkan_pada',
])]
class Tagihan extends Model
{
    /** @use HasFactory<TagihanFactory> */
    use HasFactory;

    public const STATUS_BELUM_BAYAR = 'belum_bayar';

    public const STATUS_LUNAS = 'lunas';

    public const STATUS_TERLEWATKAN = 'terlewatkan';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'nominal' => 'integer',
            'jatuh_tempo' => 'date',
            'diterbitkan_pada' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Santri, $this>
     */
    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    /**
     * @return HasMany<DetailTransaksiPembayaran, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(DetailTransaksiPembayaran::class);
    }

    /**
     * @return HasOne<DetailTransaksiPembayaran, $this>
     */
    public function alokasiAktif(): HasOne
    {
        return $this->hasOne(DetailTransaksiPembayaran::class)
            ->whereHas('transaksi', fn ($query) => $query->where('status', StatusTransaksi::Aktif->value));
    }

    public function sudahLunas(): bool
    {
        if ($this->relationLoaded('alokasiAktif')) {
            return $this->alokasiAktif !== null;
        }

        return $this->alokasiAktif()->exists();
    }

    public function statusTampilan(): string
    {
        if ($this->sudahLunas()) {
            return self::STATUS_LUNAS;
        }

        if ($this->jatuh_tempo->lt(today())) {
            return self::STATUS_TERLEWATKAN;
        }

        return self::STATUS_BELUM_BAYAR;
    }

    public function segeraBayar(): bool
    {
        return ! $this->sudahLunas() && Semester::bulanTerakhir($this->semester) === $this->bulan;
    }
}
