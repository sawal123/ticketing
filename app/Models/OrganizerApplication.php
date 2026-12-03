<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrganizerApplication extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONTACTED,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
    ];

    protected $fillable = [
        'uid',
        'organizer_name',
        'pic_name',
        'email',
        'phone',
        'event_name',
        'event_category',
        'event_date',
        'city',
        'estimated_tickets',
        'notes',
        'status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
        'created_user_uid',
    ];

    protected $casts = [
        'event_date' => 'date',
        'estimated_tickets' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function createdUser()
    {
        return $this->belongsTo(User::class, 'created_user_uid', 'uid');
    }

    public function whatsappUrl(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        $text = urlencode("Halo {$this->pic_name} dari {$this->organizer_name}, kami dari tim GoTik menindaklanjuti pengajuan kerja sama event \"{$this->event_name}\".");

        return "https://wa.me/{$digits}?text={$text}";
    }
}
