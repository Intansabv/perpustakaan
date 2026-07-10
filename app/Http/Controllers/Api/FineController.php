<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Borrowing;
use App\Models\FinePayment;
use Illuminate\Http\Request;

class FineController extends Controller
{
    /**
     * GET /api/fines -> FineManagement.tsx
     * Admin: semua denda aktif (belum lunas) dari seluruh anggota.
     * Anggota: hanya miliknya sendiri -> "Informasi Denda".
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Borrowing::query()
            ->with(['member', 'book'])
            ->where('fine', '>', 0);

        if ($user->isAnggota()) {
            $query->where('member_id', $user->id);
        }

        $active = (clone $query)->whereIn('status', ['dipinjam', 'terlambat', 'dikembalikan'])->get();

        return response()->json([
            'fines' => $active,
            'total_active_fine' => $active->where('status', '!=', 'dikembalikan')->sum('fine'),
            'total_collected' => FinePayment::query()
                ->when($user->isAnggota(), fn ($q) => $q->where('member_id', $user->id))
                ->sum('amount'),
        ]);
    }

    /**
     * POST /api/fines/pay (Admin) -> menandai denda pada satu transaksi peminjaman sebagai dibayar.
     * body: borrowing_id, amount, notes?
     */
    public function pay(Request $request)
    {
        $data = $request->validate([
            'borrowing_id' => ['required', 'exists:borrowings,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        $borrowing = Borrowing::findOrFail($data['borrowing_id']);

        $payment = FinePayment::create([
            'borrowing_id' => $borrowing->id,
            'member_id' => $borrowing->member_id,
            'amount' => $data['amount'],
            'paid_at' => now(),
            'notes' => $data['notes'] ?? null,
        ]);

        // Kurangi sisa denda pada transaksi terkait.
        $borrowing->decrement('fine', $data['amount']);
        if ($borrowing->fine < 0) {
            $borrowing->update(['fine' => 0]);
        }

        return response()->json($payment->load('borrowing', 'member'), 201);
    }

    /** Riwayat pembayaran denda. */
    public function history(Request $request)
    {
        $user = $request->user();

        $query = FinePayment::query()->with(['borrowing.book', 'member']);

        if ($user->isAnggota()) {
            $query->where('member_id', $user->id);
        }

        return response()->json($query->latest('paid_at')->paginate($request->integer('per_page', 15)));
    }
}
