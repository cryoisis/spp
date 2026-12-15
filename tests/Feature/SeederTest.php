<?php

use App\Enums\Role;
use App\Models\Santri;
use App\Models\User;

it('hanya menyemai akun staf awal tanpa data contoh', function () {
    $this->seed();

    expect(User::query()->count())->toBe(2)
        ->and(User::query()->where('role', Role::Bendahara)->exists())->toBeTrue()
        ->and(User::query()->where('role', Role::Pimpinan)->exists())->toBeTrue()
        ->and(Santri::query()->count())->toBe(0);
});
