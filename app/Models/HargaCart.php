<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HargaCart extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uid',
        'harga_id',
        'orderBy',
        'event_uid',
        'quantity',
        'harga_ticket',
        'voucher',
        'disc',
        'kategori_harga',
        'pricing_tier',
        'bundle_size',
    ];

    protected $casts = [
        'harga_id' => 'integer',
        'quantity' => 'integer',
        'harga_ticket' => 'integer',
        'disc' => 'integer',
        'bundle_size' => 'integer',
    ];

    public function totalTicketEntries(): int
    {
        return max(1, (int) ($this->bundle_size ?? 1)) * max(0, (int) $this->quantity);
    }

    public function cart()
    {
        // Berasumsi 'uid' di tabel ini adalah foreign key ke 'uid' milik Cart
        return $this->belongsTo(Cart::class, 'uid', 'uid');
    }

    public function event() // Tambahan relasi langsung ke Event jika diperlukan
    {
        return $this->belongsTo(Event::class, 'event_uid', 'uid');
    }

    public function masterHarga()
    {
        return $this->belongsTo(Harga::class, 'harga_id', 'id');
    }
}
