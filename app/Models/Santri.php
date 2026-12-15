<?php

namespace App\Models;

use Database\Factories\SantriFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'nis', 'kelas', 'tanggal_masuk', 'aktif'])]
class Santri extends Model
{
    /** @use HasFactory<SantriFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Tagihan, $this>
     */
    public function tagihans(): HasMany
    {
        return $this->hasMany(Tagihan::class);
    }

    /**
     * @return HasMany<TransaksiPembayaran, $this>
     */
    public function transaksiPembayarans(): HasMany
    {
        return $this->hasMany(TransaksiPembayaran::class);
    }

    /**
     * @return HasMany<UserSantri, $this>
     */
    public function userSantri(): HasMany
    {
        return $this->hasMany(UserSantri::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_santri')
            ->using(UserSantri::class)
            ->withPivot('jenis_hubungan')
            ->withTimestamps();
    }
}
