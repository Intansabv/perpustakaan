<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Borrowing extends Model
{
    use HasFactory;

    // Status transaksi, samakan dgn mockData.ts: Borrowing['status']
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DIPINJAM = 'dipinjam';
    public const STATUS_DIKEMBALIKAN = 'dikembalikan';
    public const STATUS_TERLAMBAT = 'terlambat';
    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'member_id',
        'book_id',
        'request_date',
        'borrow_date',
        'due_date',
        'approved_date',
        'return_date',
        'status',
        'fine',
        'rejection_reason',
        'notes',
        'processed_by',
    ];

    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'borrow_date' => 'date',
            'due_date' => 'date',
            'approved_date' => 'date',
            'return_date' => 'date',
            'fine' => 'decimal:2',
        ];
    }

    public function member()
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function processedBy()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function finePayments()
    {
        return $this->hasMany(FinePayment::class);
    }
}
