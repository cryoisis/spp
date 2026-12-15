<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tarif_spp_id', 'nominal_lama', 'nominal_baru', 'user_id'])]
class LogPerubahanTarif extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal_lama' => 'integer',
            'nominal_baru' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TarifSpp, $this>
     */
    public function tarifSpp(): BelongsTo
    {
        return $this->belongsTo(TarifSpp::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
