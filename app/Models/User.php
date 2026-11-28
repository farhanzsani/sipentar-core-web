<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $fillable = [
        'nama',
        'username',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the is_active attribute with safeguard for missing column.
     * Returns true if column doesn't exist (fail-safe behavior).
     */
    public function getIsActiveAttribute($value): bool
    {
        // If the attribute is not set (column missing), default to true
        if (!array_key_exists('is_active', $this->attributes)) {
            return true;
        }

        // Cast the value to boolean (null becomes false, 1 becomes true, etc.)
        return (bool) $value;
    }

    public function budidayas(): HasMany
    {
        return $this->hasMany(Budidaya::class);
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(Diagnosis::class);
    }

    public function penggunaanOperasionals(): HasMany
    {
        return $this->hasMany(PenggunaanOperasional::class);
    }

    public function transaksiKeuangans(): HasMany
    {
        return $this->hasMany(TransaksiKeuangan::class);
    }
}
