<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BorrowingController extends Controller
{
    /**
     * GET /api/borrowings
     * - Admin: lihat semua (dgn filter status/search/tanggal) -> BorrowingSystem.tsx
     * - Anggota: otomatis dibatasi ke miliknya sendiri -> PeminjamanSaya.tsx
     * Query: status, search, date_from, date_to, per_page
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Borrowing::query()->with(['member', 'book', 'processedBy']);

        if ($user->isAnggota()) {
            $query->where('member_id', $user->id);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('member', fn ($m) => $m->where('name', 'like', "%{$search}%")->orWhere('nim', 'like', "%{$search}%"))
                    ->orWhereHas('book', fn ($b) => $b->where('title', 'like', "%{$search}%"));
            });
        }

        if ($from = $request->query('date_from')) {
            $query->whereDate('request_date', '>=', $from);
        }
        if ($to = $request->query('date_to')) {
            $query->whereDate('request_date', '<=', $to);
        }

        $borrowings = $query->latest('request_date')->paginate($request->integer('per_page', 15));

        return response()->json($borrowings);
    }

    /**
     * POST /api/borrowings
     * Anggota mengajukan peminjaman mandiri (spec: "Ajukan Peminjaman").
     * Admin/petugas juga bisa memakai endpoint ini untuk input peminjaman langsung (form peminjaman admin).
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'book_id' => ['required', 'exists:books,id'],
            'member_id' => ['required_if:role,admin', 'exists:users,id'],
            'due_date' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string'],
        ]);

        $memberId = $user->isAnggota() ? $user->id : $data['member_id'];

        return DB::transaction(function () use ($data, $memberId, $user) {
            $book = Book::lockForUpdate()->findOrFail($data['book_id']);

            if ($book->available < 1) {
                return response()->json(['message' => 'Stok buku tidak tersedia.'], 422);
            }

            // Anggota mengajukan sendiri -> menunggu persetujuan admin.
            // Admin input langsung -> langsung berstatus "dipinjam".
            $isDirectByAdmin = $user->isAdmin();

            $borrowing = Borrowing::create([
                'member_id' => $memberId,
                'book_id' => $book->id,
                'request_date' => now()->toDateString(),
                'borrow_date' => $isDirectByAdmin ? now()->toDateString() : null,
                'due_date' => $data['due_date'],
                'approved_date' => $isDirectByAdmin ? now()->toDateString() : null,
                'status' => $isDirectByAdmin ? Borrowing::STATUS_DIPINJAM : Borrowing::STATUS_MENUNGGU,
                'notes' => $data['notes'] ?? null,
                'processed_by' => $isDirectByAdmin ? $user->id : null,
            ]);

            if ($isDirectByAdmin) {
                $book->decrement('available');
            }

            return response()->json($borrowing->load(['member', 'book']), 201);
        });
    }

    /**
     * PATCH /api/borrowings/{borrowing}/approve  (Admin)
     * Stok otomatis berkurang, status -> dipinjam.
     */
    public function approve(Request $request, Borrowing $borrowing)
    {
        if ($borrowing->status !== Borrowing::STATUS_MENUNGGU) {
            return response()->json(['message' => 'Hanya pengajuan berstatus menunggu yang dapat disetujui.'], 422);
        }

        return DB::transaction(function () use ($request, $borrowing) {
            $book = Book::lockForUpdate()->findOrFail($borrowing->book_id);

            if ($book->available < 1) {
                return response()->json(['message' => 'Stok buku tidak tersedia.'], 422);
            }

            $borrowing->update([
                'status' => Borrowing::STATUS_DIPINJAM,
                'borrow_date' => now()->toDateString(),
                'approved_date' => now()->toDateString(),
                'processed_by' => $request->user()->id,
            ]);

            $book->decrement('available');

            return response()->json($borrowing->fresh(['member', 'book']));
        });
    }

    /**
     * PATCH /api/borrowings/{borrowing}/reject  (Admin, wajib isi alasan)
     */
    public function reject(Request $request, Borrowing $borrowing)
    {
        if ($borrowing->status !== Borrowing::STATUS_MENUNGGU) {
            return response()->json(['message' => 'Hanya pengajuan berstatus menunggu yang dapat ditolak.'], 422);
        }

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $borrowing->update([
            'status' => Borrowing::STATUS_DITOLAK,
            'rejection_reason' => $data['rejection_reason'],
            'processed_by' => $request->user()->id,
        ]);

        return response()->json($borrowing->fresh(['member', 'book']));
    }

    public function show(Borrowing $borrowing)
    {
        return response()->json($borrowing->load(['member', 'book', 'processedBy', 'finePayments']));
    }
}
