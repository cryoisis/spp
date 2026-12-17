<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'aktif'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Santri, $this>
     */
    public function santri(): BelongsToMany
    {
        return $this->belongsToMany(Santri::class, 'user_santri')
            ->using(UserSantri::class)
            ->withPivot('jenis_hubungan')
            ->withTimestamps();
    }

    /**
     * @return HasMany<LoginIdentifier, $this>
     */
    public function loginIdentifiers(): HasMany
    {
        return $this->hasMany(LoginIdentifier::class);
    }

    /**
     * @return HasMany<Notifikasi, $this>
     */
    public function notifikasis(): HasMany
    {
        return $this->hasMany(Notifikasi::class)->latest();
    }

    public function isBendahara(): bool
    {
        return $this->role === Role::Bendahara;
    }

    public function isPimpinan(): bool
    {
        return $this->role === Role::Pimpinan;
    }

    public function isSantriWali(): bool
    {
        return $this->role === Role::SantriWali;
    }

    public function bisaMelihatSantri(Santri $santri): bool
    {
        if ($this->isBendahara() || $this->isPimpinan()) {
            return true;
        }

        return $this->santri()->whereKey($santri->getKey())->exists();
    }

    public function berandaRoute(): string
    {
        return $this->role->berandaRoute();
    }
}
