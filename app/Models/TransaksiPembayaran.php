<?php

namespace App\Models;

use App\Enums\JenisDokumen;
use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use Database\Factories\TransaksiPembayaranFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable([
    'nomor_transaksi',
    'santri_id',
    'tanggal_pembayaran',
    'metode',
    'total',
    'dicatat_oleh',
    'status',
    'dicatat_pada',
    'dibatalkan_oleh',
    'dibatalkan_pada',
    'alasan_pembatalan',
])]
class TransaksiPembayaran extends Model
{
    /** @use HasFactory<TransaksiPembayaranFactory> */
    use HasFactory;

    public const KELENGKAPAN_LENGKAP = 'lengkap';

    public const KELENGKAPAN_MENUNGGU = 'menunggu_dokumen';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pembayaran' => 'date',
            'metode' => MetodePembayaran::class,
            'total' => 'integer',
            'status' => StatusTransaksi::class,
            'dicatat_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    /**
     * @return HasMany<DetailTransaksiPembayaran, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(DetailTransaksiPembayaran::class, 'transaksi_id');
    }

    /**
     * @return HasMany<DokumenPembayaran, $this>
     */
    public function dokumens(): HasMany
    {
        return $this->hasMany(DokumenPembayaran::class, 'transaksi_id')->orderByDesc('versi');
    }

    /**
     * @return HasMany<LogAktivitasPembayaran, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(LogAktivitasPembayaran::class, 'transaksi_id')->latest();
    }

    public function aktif(): bool
    {
        return $this->status === StatusTransaksi::Aktif;
    }

    /**
     * Dokumen versi terbaru untuk setiap jenis.
     *
     * @return Collection<string, DokumenPembayaran>
     */
    public function dokumenTerkini(): Collection
    {
        $dokumen = $this->relationLoaded('dokumens')
            ? $this->dokumens
            : $this->dokumens()->get();

        return $dokumen
            ->sortByDesc('versi')
            ->groupBy(fn (DokumenPembayaran $item) => $item->jenis->value)
            ->map(fn (Collection $items) => $items->first());
    }

    public function kelengkapan(): string
    {
        return $this->dokumenTerkini()->has($this->jenisDokumenWajib()->value)
            ? self::KELENGKAPAN_LENGKAP
            : self::KELENGKAPAN_MENUNGGU;
    }

    /**
     * Dokumen yang wajib untuk metode pembayaran transaksi ini.
     */
    public function jenisDokumenWajib(): JenisDokumen
    {
        return $this->metode === MetodePembayaran::Tunai
            ? JenisDokumen::KuitansiTtdPimpinan
            : JenisDokumen::BuktiTransfer;
    }

    public function menungguDokumen(): bool
    {
        return $this->kelengkapan() === self::KELENGKAPAN_MENUNGGU;
    }
}
