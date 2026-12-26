<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventSeat extends Model
{
    public const STATUS_AVAILABLE = 'available';

    public const STATUS_RESERVED = 'reserved';

    public const STATUS_SOLD = 'sold';

    public const STATUS_DISABLED = 'disabled';

    protected $fillable = [
        'event_uid',
        'harga_id',
        'section',
        'row_label',
        'seat_number',
        'seat_code',
        'pos_x',
        'pos_y',
        'status',
        'cart_uid',
        'reserved_until',
    ];

    protected $casts = [
        'harga_id' => 'integer',
        'seat_number' => 'integer',
        'pos_x' => 'integer',
        'pos_y' => 'integer',
        'reserved_until' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_uid', 'uid');
    }

    public function harga()
    {
        return $this->belongsTo(Harga::class, 'harga_id');
    }

    public function cart()
    {
        return $this->belongsTo(Cart::class, 'cart_uid', 'uid');
    }
}
