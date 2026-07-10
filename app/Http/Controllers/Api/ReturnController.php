<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Borrowing;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReturnController extends Controller
{
    /** Denda per hari keterlambatan (Rupiah). Ubah sesuai kebijakan kampus. */
    public const FINE_PER_DAY = 2500;

    /**
     * POST /api/returns  (Admin) -> ReturnSystem.tsx "Form pengembalian"
     * body: borrowing_id
     * Menghitung denda otomatis & mengembalikan stok buku.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'borrowing_id' => ['required', 'exists:borrowings,id'],
        ]);

        return DB::transaction(function () use ($request, $data) {
            $borrowing = Borrowing::with('book')->lockForUpdate()->findOrFail($data['borrowing_id']);

            if (! in_array($borrowing->status, [Borrowing::STATUS_DIPINJAM, Borrowing::STATUS_TERLAMBAT], true)) {
                return response()->json(['message' => 'Transaksi ini tidak dalam status dipinjam/terlambat.'], 422);
            }

            $today = Carbon::today();
            $dueDate = Carbon::parse($borrowing->due_date);
            $lateDays = $today->greaterThan($dueDate) ? $today->diffInDays($dueDate) : 0;
            $fine = $lateDays * self::FINE_PER_DAY;

            $borrowing->update([
                'return_date' => $today->toDateString(),
                'status' => Borrowing::STATUS_DIKEMBALIKAN,
                'fine' => $fine,
                'processed_by' => $request->user()->id,
            ]);

            $borrowing->book()->increment('available');

            return response()->json([
                'borrowing' => $borrowing->fresh(['member', 'book']),
                'late_days' => $lateDays,
                'fine' => $fine,
            ]);
        });
    }

    /**
     * Utility dipanggil terjadwal (lihat routes/console.php) untuk menandai
     * peminjaman yang lewat jatuh tempo sebagai "terlambat" secara otomatis.
     */
    public static function markOverdue(): int
    {
        return Borrowing::query()
            ->where('status', Borrowing::STATUS_DIPINJAM)
            ->whereDate('due_date', '<', Carbon::today())
            ->update(['status' => Borrowing::STATUS_TERLAMBAT]);
    }
}
