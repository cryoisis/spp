<?php

namespace App\Models;

use Database\Factories\TarifSppFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tahun_ajaran', 'semester', 'nominal_semester'])]
class TarifSpp extends Model
{
    /** @use HasFactory<TarifSppFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal_semester' => 'integer',
        ];
    }

    /**
     * @return HasMany<LogPerubahanTarif, $this>
     */
    public function logPerubahan(): HasMany
    {
        return $this->hasMany(LogPerubahanTarif::class);
    }
}
