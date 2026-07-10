<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    /**
     * GET /api/books
     * Query: search, category, availability(tersedia|habis), per_page
     * Dipakai oleh BookManagement.tsx (admin) & MemberBookList.tsx (anggota).
     */
    public function index(Request $request)
    {
        $query = Book::query();

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
            });
        }

        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        if ($availability = $request->query('availability')) {
            if ($availability === 'tersedia') {
                $query->where('available', '>', 0);
            } elseif ($availability === 'habis') {
                $query->where('available', 0);
            }
        }

        $books = $query->orderBy('title')->paginate($request->integer('per_page', 15));

        return response()->json($books);
    }

    public function show(Book $book)
    {
        return response()->json($book);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        if ($request->hasFile('cover')) {
            $data['cover'] = $request->file('cover')->store('covers', 'public');
        }

        $data['available'] = $data['stock'];

        $book = Book::create($data);

        return response()->json($book, 201);
    }

    public function update(Request $request, Book $book)
    {
        $data = $this->validateData($request, $book->id);

        if ($request->hasFile('cover')) {
            if ($book->cover) {
                Storage::disk('public')->delete($book->cover);
            }
            $data['cover'] = $request->file('cover')->store('covers', 'public');
        }

        // Jika stok bertambah, tambahkan selisihnya ke jumlah tersedia juga.
        if (isset($data['stock']) && $data['stock'] != $book->stock) {
            $diff = $data['stock'] - $book->stock;
            $data['available'] = max(0, $book->available + $diff);
        }

        $book->update($data);

        return response()->json($book);
    }

    public function destroy(Book $book)
    {
        if ($book->borrowings()->whereIn('status', ['dipinjam', 'menunggu', 'terlambat'])->exists()) {
            return response()->json([
                'message' => 'Buku tidak dapat dihapus karena masih ada peminjaman aktif/pending.',
            ], 422);
        }

        if ($book->cover) {
            Storage::disk('public')->delete($book->cover);
        }

        $book->delete();

        return response()->json(['message' => 'Buku berhasil dihapus.']);
    }

    /** Daftar kategori unik (dipakai untuk dropdown filter). */
    public function categories()
    {
        return response()->json(
            Book::query()->distinct()->orderBy('category')->pluck('category')
        );
    }

    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'min:1900', 'max:'.(date('Y') + 1)],
            'isbn' => ['required', 'string', 'max:50', 'unique:books,isbn,'.$ignoreId],
            'stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'cover' => ['nullable', 'image', 'max:2048'],
        ]);
    }
}
