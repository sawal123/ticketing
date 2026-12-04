<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Landing extends Model
{
    use HasFactory;

    protected $fillable = [
        'description',
        'keyword',
        'logo',
        'icon',
        'nodata_image',
        'nodata_title',
        'nodata_subtitle',
        'default_cash_fee_fixed',
        'default_cash_fee_percent',
        'cash_payment_active',
        'lite_mou_enabled',
        'lite_mou_max_tickets',
    ];

    protected $casts = [
        'default_cash_fee_fixed' => 'integer',
        'default_cash_fee_percent' => 'decimal:2',
        'cash_payment_active' => 'boolean',
        'lite_mou_enabled' => 'boolean',
        'lite_mou_max_tickets' => 'integer',
    ];

    public function emptyStateImageUrl(): string
    {
        if (filled($this->nodata_image)) {
            return asset('storage/setting/'.$this->nodata_image);
        }

        return asset('/storage/setting/nodata.svg');
    }
}
