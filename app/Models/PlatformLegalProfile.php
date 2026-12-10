<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PlatformLegalProfile extends Model
{
    use HasFactory;

    public const DEFAULT_KEY = 'default';

    protected $fillable = [
        'profile_key',
        'company_name',
        'legal_id',
        'address',
        'representative_name',
        'representative_position',
        'email',
        'phone',
        'website',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
    ];

    /**
     * Snapshot the active owner bank account columns for the penarikans table.
     */
    public static function ownerBankSnapshotForPenarikan(): array
    {
        if (! Schema::hasTable('platform_legal_profiles') || ! Schema::hasColumn('penarikans', 'owner_bank_name')) {
            return [];
        }

        $profile = static::query()
            ->where('profile_key', self::DEFAULT_KEY)
            ->first();

        if (! $profile) {
            return [];
        }

        return [
            'owner_bank_name' => $profile->bank_name,
            'owner_bank_account_number' => $profile->bank_account_number,
            'owner_bank_account_holder' => $profile->bank_account_holder,
        ];
    }
}
