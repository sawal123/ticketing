<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    /** @var User $user * */
    // $user = Auth::user();
    const USER_ROLE = 'user';

    const ADMIN_ROLE = 'admin';

    const STAFF_ROLE = 'staff';

    protected $fillable = [
        'uid',
        'name',
        'email',
        'nomor',
        'birthday',
        'alamat',
        'kota',
        'province_code',
        'province_name',
        'regency_code',
        'regency_name',
        'district_code',
        'district_name',
        'village_code',
        'village_name',
        'gender',
        'gambar',
        'role',
        'password',
        'parent_uid',
        'google_id',
        'google_token',
        'google_refresh_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            foreach ([
                'birthday' => '2000-01-01',
                'gender' => 'pria',
                'kota' => '-',
                'alamat' => '-',
                'nomor' => '-',
                'user_uid' => '-',
            ] as $column => $default) {
                if (static::usersColumnExists($column) && blank($user->{$column})) {
                    $user->{$column} = $default;
                }
            }
        });
    }

    protected static function usersColumnExists(string $column): bool
    {
        return Schema::hasColumn('users', $column);
    }

    public function events()
    {
        return $this->hasMany(Event::class, 'user_uid', 'uid');
    }

    public function carts()
    {
        return $this->hasMany(Cart::class, 'user_uid', 'uid');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'user_uid', 'uid');
    }

    public function agreements()
    {
        return $this->hasMany(Agreement::class, 'tenant_user_uid', 'uid');
    }

    public function tutorialProgress()
    {
        return $this->hasMany(TutorialProgress::class, 'user_uid', 'uid');
    }
}
