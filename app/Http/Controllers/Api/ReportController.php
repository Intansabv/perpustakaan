<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\FinePayment;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Semua endpoint di sini read-only, dipakai oleh PemimpinReports.tsx.
 * Filter umum: date_from, date_to, category, member_id.
 */
class ReportController extends Controller
{
    public function books(Request $request)
    {
        return response()->json([
            'total_books' => Book::count(),
            'available' => Book::sum('available'),
            'borrowed' => Borrowing::whereIn('status', ['dipinjam', 'terlambat'])->count(),
            'most_popular' => Borrowing::selectRaw('book_id, count(*) as total')
                ->groupBy('book_id')->orderByDesc('total')->with('book')->limit(10)->get(),
            'by_category' => Book::selectRaw('category, count(*) as total')->groupBy('category')->get(),
        ]);
    }

    public function borrowings(Request $request)
    {
        $query = Borrowing::query()->with(['member', 'book']);
        $this->applyDateFilter($query, $request);

        if ($memberId = $request->query('member_id')) {
            $query->where('member_id', $memberId);
        }
        if ($category = $request->query('category')) {
            $query->whereHas('book', fn ($b) => $b->where('category', $category));
        }

        $data = $query->latest('request_date')->paginate($request->integer('per_page', 20));

        return response()->json($data);
    }

    public function returns(Request $request)
    {
        $query = Borrowing::query()->where('status', 'dikembalikan')->with(['member', 'book']);
        $this->applyDateFilter($query, $request, 'return_date');

        $onTime = (clone $query)->whereColumn('return_date', '<=', 'due_date')->count();
        $late = (clone $query)->whereColumn('return_date', '>', 'due_date')->count();

        return response()->json([
            'data' => $query->latest('return_date')->paginate($request->integer('per_page', 20)),
            'on_time_count' => $onTime,
            'late_count' => $late,
        ]);
    }

    public function fines(Request $request)
    {
        $query = Borrowing::query()->where('fine', '>', 0)->with(['member', 'book']);
        $this->applyDateFilter($query, $request);

        return response()->json([
            'total_collected' => FinePayment::sum('amount'),
            'total_unpaid' => Borrowing::whereIn('status', ['dipinjam', 'terlambat'])->sum('fine'),
            'per_member' => Borrowing::selectRaw('member_id, sum(fine) as total_fine')
                ->groupBy('member_id')->with('member:id,name')->having('total_fine', '>', 0)->get(),
            'payment_history' => FinePayment::with(['member', 'borrowing.book'])->latest('paid_at')->limit(50)->get(),
        ]);
    }

    public function members(Request $request)
    {
        $members = User::where('role', 'anggota')->withCount('borrowings')->get();

        return response()->json([
            'active_count' => $members->where('status', 'aktif')->count(),
            'most_active' => $members->sortByDesc('borrowings_count')->take(10)->values(),
            'most_overdue' => User::where('role', 'anggota')
                ->withCount(['borrowings as overdue_count' => fn ($q) => $q->where('status', 'terlambat')])
                ->orderByDesc('overdue_count')->take(10)->get(),
        ]);
    }

    private function applyDateFilter($query, Request $request, string $column = 'request_date'): void
    {
        if ($from = $request->query('date_from')) {
            $query->whereDate($column, '>=', $from);
        }
        if ($to = $request->query('date_to')) {
            $query->whereDate($column, '<=', $to);
        }
    }
}
