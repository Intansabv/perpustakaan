<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ==== Users (samakan dgn authUsers di mockData.ts) ====
        $admin = User::create([
            'name' => 'Ahmad Rifai',
            'email' => 'admin@perpustakaan.id',
            'password' => Hash::make('admin123'),
            'role' => User::ROLE_ADMIN,
            'phone' => '081234567890',
            'status' => 'aktif',
            'join_date' => '2020-01-01',
        ]);

        User::create([
            'name' => 'Dr. Wijaya Kusuma',
            'email' => 'pemimpin@perpustakaan.id',
            'password' => Hash::make('pemimpin123'),
            'role' => User::ROLE_PEMIMPIN,
            'phone' => '081234567891',
            'status' => 'aktif',
            'join_date' => '2019-01-01',
        ]);

        $memberData = [
            ['name' => 'Budi Santoso', 'nim' => '2021001234', 'email' => 'budi@mahasiswa.id', 'phone' => '081234567892', 'status' => 'aktif', 'join_date' => '2021-09-01'],
            ['name' => 'Dewi Putri', 'nim' => '2020002345', 'email' => 'dewi@mahasiswa.id', 'phone' => '081234567893', 'status' => 'aktif', 'join_date' => '2020-09-01'],
            ['name' => 'Eko Prabowo', 'nim' => '2022003456', 'email' => 'eko@mahasiswa.id', 'phone' => '081234567894', 'status' => 'aktif', 'join_date' => '2022-09-01'],
            ['name' => 'Fitri Handayani', 'nim' => '2021004567', 'email' => 'fitri@mahasiswa.id', 'phone' => '081234567895', 'status' => 'aktif', 'join_date' => '2021-09-01'],
            ['name' => 'Gunawan Saputra', 'nim' => '2019005678', 'email' => 'gunawan@mahasiswa.id', 'phone' => '081234567896', 'status' => 'nonaktif', 'join_date' => '2019-09-01'],
            ['name' => 'Hani Maharani', 'nim' => '2022006789', 'email' => 'hani@mahasiswa.id', 'phone' => '081234567897', 'status' => 'aktif', 'join_date' => '2022-09-01'],
            ['name' => 'Irfan Maulana', 'nim' => '2021007890', 'email' => 'irfan@mahasiswa.id', 'phone' => '081234567898', 'status' => 'aktif', 'join_date' => '2021-09-01'],
            ['name' => 'Juwita Sari', 'nim' => '2020008901', 'email' => 'juwita@mahasiswa.id', 'phone' => '081234567899', 'status' => 'aktif', 'join_date' => '2020-09-01'],
        ];

        $members = collect($memberData)->map(function ($m) {
            return User::create([
                ...$m,
                'password' => Hash::make('anggota123'),
                'role' => User::ROLE_ANGGOTA,
            ]);
        });

        // ==== Books (samakan dgn books di mockData.ts) ====
        $bookData = [
            ['title' => 'Pemrograman Web Modern', 'author' => 'Budi Pekerti', 'category' => 'Teknologi', 'year' => 2022, 'isbn' => '978-602-111-001-1', 'stock' => 5, 'available' => 3, 'description' => 'Panduan lengkap pemrograman web dengan teknologi terkini.'],
            ['title' => 'Kalkulus Dasar', 'author' => 'Dr. Susanto', 'category' => 'Matematika', 'year' => 2020, 'isbn' => '978-602-111-002-2', 'stock' => 4, 'available' => 4, 'description' => 'Buku teks kalkulus untuk mahasiswa semester awal.'],
            ['title' => 'Pengantar Ekonomi Mikro', 'author' => 'Prof. Hartono', 'category' => 'Ekonomi', 'year' => 2021, 'isbn' => '978-602-111-003-3', 'stock' => 6, 'available' => 2, 'description' => 'Dasar-dasar ekonomi mikro untuk pemula.'],
            ['title' => 'Fisika Modern', 'author' => 'Dr. Wibowo', 'category' => 'Sains', 'year' => 2019, 'isbn' => '978-602-111-004-4', 'stock' => 3, 'available' => 0, 'description' => 'Fisika modern meliputi relativitas dan mekanika kuantum.'],
            ['title' => 'Sejarah Indonesia', 'author' => 'Prof. Kartini', 'category' => 'Sejarah', 'year' => 2023, 'isbn' => '978-602-111-005-5', 'stock' => 7, 'available' => 5, 'description' => 'Sejarah lengkap Indonesia dari era prasejarah hingga modern.'],
            ['title' => 'Algoritma dan Struktur Data', 'author' => 'Ir. Hendra', 'category' => 'Teknologi', 'year' => 2022, 'isbn' => '978-602-111-006-6', 'stock' => 4, 'available' => 1, 'description' => 'Algoritma dan struktur data untuk mahasiswa ilmu komputer.'],
            ['title' => 'Psikologi Sosial', 'author' => 'Dr. Ratna', 'category' => 'Psikologi', 'year' => 2021, 'isbn' => '978-602-111-007-7', 'stock' => 5, 'available' => 3, 'description' => 'Interaksi manusia dalam konteks sosial dan budaya.'],
            ['title' => 'Hukum Pidana Indonesia', 'author' => 'Prof. Sukarno', 'category' => 'Hukum', 'year' => 2020, 'isbn' => '978-602-111-008-8', 'stock' => 3, 'available' => 2, 'description' => 'Panduan hukum pidana positif Indonesia.'],
            ['title' => 'Kimia Organik', 'author' => 'Dr. Aminah', 'category' => 'Sains', 'year' => 2023, 'isbn' => '978-602-111-009-9', 'stock' => 4, 'available' => 4, 'description' => 'Kimia organik untuk mahasiswa sains dan teknik.'],
            ['title' => 'Manajemen Strategi', 'author' => 'Dr. Prasetyo', 'category' => 'Manajemen', 'year' => 2022, 'isbn' => '978-602-111-010-0', 'stock' => 6, 'available' => 3, 'description' => 'Strategi manajemen bisnis modern untuk manajer.'],
        ];

        $books = collect($bookData)->map(fn ($b) => Book::create($b));

        // ==== Borrowings (samakan dgn borrowings di mockData.ts) ====
        $byNim = fn (string $nim) => $members->firstWhere('nim', $nim);
        $byTitle = fn (string $title) => $books->firstWhere('title', $title);

        $borrowingData = [
            ['nim' => '2021001234', 'title' => 'Pemrograman Web Modern', 'request_date' => '2025-05-01', 'borrow_date' => '2025-05-01', 'due_date' => '2025-05-15', 'approved_date' => '2025-05-01', 'status' => 'dipinjam', 'fine' => 0],
            ['nim' => '2020002345', 'title' => 'Fisika Modern', 'request_date' => '2025-04-20', 'borrow_date' => '2025-04-20', 'due_date' => '2025-05-04', 'approved_date' => '2025-04-20', 'status' => 'terlambat', 'fine' => 5000],
            ['nim' => '2022003456', 'title' => 'Algoritma dan Struktur Data', 'request_date' => '2025-05-05', 'borrow_date' => '2025-05-05', 'due_date' => '2025-05-19', 'approved_date' => '2025-05-05', 'status' => 'dipinjam', 'fine' => 0],
            ['nim' => '2021004567', 'title' => 'Pengantar Ekonomi Mikro', 'request_date' => '2025-04-10', 'borrow_date' => '2025-04-10', 'due_date' => '2025-04-24', 'approved_date' => '2025-04-10', 'status' => 'terlambat', 'fine' => 10000],
            ['nim' => '2021007890', 'title' => 'Kalkulus Dasar', 'request_date' => '2025-05-08', 'borrow_date' => '2025-05-08', 'due_date' => '2025-05-22', 'approved_date' => '2025-05-08', 'status' => 'dipinjam', 'fine' => 0],
            ['nim' => '2020008901', 'title' => 'Sejarah Indonesia', 'request_date' => '2025-04-15', 'borrow_date' => '2025-04-15', 'due_date' => '2025-04-29', 'approved_date' => '2025-04-15', 'return_date' => '2025-04-28', 'status' => 'dikembalikan', 'fine' => 0],
            ['nim' => '2022006789', 'title' => 'Psikologi Sosial', 'request_date' => '2025-05-10', 'borrow_date' => '2025-05-10', 'due_date' => '2025-05-24', 'approved_date' => '2025-05-10', 'status' => 'dipinjam', 'fine' => 0],
            ['nim' => '2021001234', 'title' => 'Manajemen Strategi', 'request_date' => '2025-04-01', 'borrow_date' => '2025-04-01', 'due_date' => '2025-04-15', 'approved_date' => '2025-04-01', 'return_date' => '2025-04-14', 'status' => 'dikembalikan', 'fine' => 0],
            ['nim' => '2020002345', 'title' => 'Kimia Organik', 'request_date' => '2025-06-20', 'due_date' => '2025-07-04', 'status' => 'menunggu', 'fine' => 0, 'notes' => 'Untuk keperluan tugas akhir'],
            ['nim' => '2022003456', 'title' => 'Sejarah Indonesia', 'request_date' => '2025-06-22', 'due_date' => '2025-07-06', 'status' => 'menunggu', 'fine' => 0],
            ['nim' => '2021001234', 'title' => 'Psikologi Sosial', 'request_date' => '2025-06-15', 'due_date' => '2025-06-29', 'status' => 'ditolak', 'fine' => 0, 'rejection_reason' => 'Anggota masih memiliki pinjaman aktif yang belum dikembalikan.'],
        ];

        foreach ($borrowingData as $b) {
            $member = $byNim($b['nim']);
            $book = $byTitle($b['title']);

            Borrowing::create([
                'member_id' => $member->id,
                'book_id' => $book->id,
                'request_date' => $b['request_date'],
                'borrow_date' => $b['borrow_date'] ?? null,
                'due_date' => $b['due_date'],
                'approved_date' => $b['approved_date'] ?? null,
                'return_date' => $b['return_date'] ?? null,
                'status' => $b['status'],
                'fine' => $b['fine'],
                'rejection_reason' => $b['rejection_reason'] ?? null,
                'notes' => $b['notes'] ?? null,
                'processed_by' => in_array($b['status'], ['menunggu']) ? null : $admin->id,
            ]);
        }
    }
}
