<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** GET /api/dashboard/admin -> AdminDashboard.tsx */
    public function admin()
    {
        return response()->json([
            'total_books' => Book::count(),
            'books_borrowed' => Borrowing::whereIn('status', ['dipinjam', 'terlambat'])->count(),
            'active_members' => User::where('role', 'anggota')->where('status', 'aktif')->count(),
            'overdue_today' => Borrowing::where('status', 'terlambat')->count(),
            'pending_requests' => Borrowing::where('status', 'menunggu')->count(),
            'monthly_borrowings' => $this->monthlyBorrowings(),
        ]);
    }

    /** GET /api/dashboard/member -> MemberDashboard.tsx */
    public function member(Request $request)
    {
        $user = $request->user();
        $base = Borrowing::where('member_id', $user->id);

        return response()->json([
            'currently_borrowed' => (clone $base)->whereIn('status', ['dipinjam', 'terlambat'])->count(),
            'pending_requests' => (clone $base)->where('status', 'menunggu')->count(),
            'total_history' => (clone $base)->count(),
            'active_fine' => (clone $base)->whereIn('status', ['dipinjam', 'terlambat'])->sum('fine'),
            'due_soon' => (clone $base)->where('status', 'dipinjam')
                ->whereDate('due_date', '<=', Carbon::today()->addDays(3))
                ->with('book')->get(),
            'recommended_books' => Book::where('available', '>', 0)->latest()->limit(5)->get(),
        ]);
    }

    /** GET /api/dashboard/pemimpin -> PemimpinDashboard.tsx (read-only) */
    public function pemimpin()
    {
        return response()->json([
            'total_books' => Book::count(),
            'total_members' => User::where('role', 'anggota')->count(),
            'books_borrowed' => Borrowing::whereIn('status', ['dipinjam', 'terlambat'])->count(),
            'books_available' => Book::sum('available'),
            'pending_requests' => Borrowing::where('status', 'menunggu')->count(),
            'total_fine' => Borrowing::sum('fine'),
            'total_overdue' => Borrowing::where('status', 'terlambat')->count(),
            'total_borrowing_transactions' => Borrowing::count(),
            'total_returns' => Borrowing::where('status', 'dikembalikan')->count(),
            'monthly_borrowings' => $this->monthlyBorrowings(),
            'monthly_returns' => $this->monthlyReturns(),
            'monthly_fines' => $this->monthlyFines(),
            'category_stats' => $this->categoryStats(),
            'popular_books' => $this->popularBooks(),
            'active_members' => $this->mostActiveMembers(),
        ]);
    }

    private function monthlyBorrowings(int $months = 7)
    {
        return $this->monthlySeries($months, function ($start, $end) {
            return Borrowing::whereBetween('request_date', [$start, $end])->count();
        });
    }

    private function monthlyReturns(int $months = 7)
    {
        return $this->monthlySeries($months, function ($start, $end) {
            return Borrowing::where('status', 'dikembalikan')->whereBetween('return_date', [$start, $end])->count();
        });
    }

    private function monthlyFines(int $months = 7)
    {
        return $this->monthlySeries($months, function ($start, $end) {
            return (float) Borrowing::whereBetween('updated_at', [$start, $end])->sum('fine');
        });
    }

    private function monthlySeries(int $months, callable $valueResolver): array
    {
        $result = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $result[] = [
                'month' => $month->translatedFormat('M'),
                'value' => $valueResolver($start, $end),
            ];
        }

        return $result;
    }

    private function categoryStats()
    {
        return Book::select('category', DB::raw('count(*) as count'))
            ->groupBy('category')
            ->orderByDesc('count')
            ->get();
    }

    private function popularBooks(int $limit = 5)
    {
        return Borrowing::select('book_id', DB::raw('count(*) as count'))
            ->groupBy('book_id')
            ->orderByDesc('count')
            ->with('book:id,title')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => ['title' => $row->book?->title, 'count' => $row->count]);
    }

    private function mostActiveMembers(int $limit = 5)
    {
        return Borrowing::select('member_id', DB::raw('count(*) as count'))
            ->groupBy('member_id')
            ->orderByDesc('count')
            ->with('member:id,name')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => ['name' => $row->member?->name, 'count' => $row->count]);
    }
}
