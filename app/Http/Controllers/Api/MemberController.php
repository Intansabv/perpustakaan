<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    /**
     * GET /api/members  -> setara "members" di mockData.ts (role = anggota)
     * Query: search, status, per_page
     */
    public function index(Request $request)
    {
        $query = User::query()->where('role', User::ROLE_ANGGOTA);

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nim', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $members = $query->orderBy('name')->paginate($request->integer('per_page', 15));

        // Sisipkan borrow_count & total_fine (computed attribute) ke setiap item
        $members->getCollection()->transform(function (User $member) {
            $member->append(['borrow_count', 'total_fine']);
            return $member;
        });

        return response()->json($members);
    }

    public function show(User $member)
    {
        abort_unless($member->role === User::ROLE_ANGGOTA, 404);

        $member->append(['borrow_count', 'total_fine']);
        $member->load(['borrowings' => fn ($q) => $q->with('book')->latest('request_date')]);

        return response()->json($member);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        $member = User::create([
            ...$data,
            'password' => Hash::make($data['password'] ?? 'anggota123'),
            'role' => User::ROLE_ANGGOTA,
            'status' => $data['status'] ?? 'aktif',
            'join_date' => $data['join_date'] ?? now()->toDateString(),
        ]);

        return response()->json($member, 201);
    }

    public function update(Request $request, User $member)
    {
        abort_unless($member->role === User::ROLE_ANGGOTA, 404);

        $data = $this->validateData($request, $member->id);
        unset($data['password']);

        $member->update($data);

        return response()->json($member);
    }

    public function destroy(User $member)
    {
        abort_unless($member->role === User::ROLE_ANGGOTA, 404);

        if ($member->borrowings()->whereIn('status', ['dipinjam', 'terlambat'])->exists()) {
            return response()->json([
                'message' => 'Anggota tidak dapat dihapus karena masih memiliki peminjaman aktif.',
            ], 422);
        }

        $member->delete();

        return response()->json(['message' => 'Anggota berhasil dihapus.']);
    }

    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($ignoreId)],
            'nim' => ['required', 'string', Rule::unique('users', 'nim')->ignore($ignoreId)],
            'phone' => ['nullable', 'string', 'max:20'],
            'status' => ['sometimes', Rule::in(['aktif', 'nonaktif'])],
            'join_date' => ['sometimes', 'date'],
            'password' => ['sometimes', 'string', 'min:6'],
        ]);
    }
}
