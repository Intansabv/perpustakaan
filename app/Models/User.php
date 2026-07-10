<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // Konstanta role, dipakai di seluruh aplikasi (samakan dgn mockData.ts: Role)
    public const ROLE_ADMIN = 'admin';
    public const ROLE_ANGGOTA = 'anggota';
    public const ROLE_PEMIMPIN = 'pemimpin';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'nim',
        'phone',
        'status',
        'join_date',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'join_date' => 'date',
        ];
    }

    // ==== Relations ====

    public function borrowings()
    {
        return $this->hasMany(Borrowing::class, 'member_id');
    }

    public function processedBorrowings()
    {
        return $this->hasMany(Borrowing::class, 'processed_by');
    }

    public function finePayments()
    {
        return $this->hasMany(FinePayment::class, 'member_id');
    }

    // ==== Role helpers ====

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isAnggota(): bool
    {
        return $this->role === self::ROLE_ANGGOTA;
    }

    public function isPemimpin(): bool
    {
        return $this->role === self::ROLE_PEMIMPIN;
    }

    // ==== Computed attributes (setara "borrowCount" & "totalFine" di mockData Member) ====

    public function getBorrowCountAttribute(): int
    {
        return $this->borrowings()->count();
    }

    public function getTotalFineAttribute(): float
    {
        return (float) $this->borrowings()
            ->whereIn('status', ['dipinjam', 'terlambat'])
            ->sum('fine');
    }
}
