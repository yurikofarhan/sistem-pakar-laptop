<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SortsRequests;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Manajemen pengguna (hanya admin lewat middleware `admin`).
 *
 * Kontrak keamanan:
 * - Index hanya memilih kolom aman — password/remember_token tidak pernah
 *   dikirim ke frontend.
 * - Role divalidasi di server (in:user,admin).
 * - Admin tidak dapat mengubah role akun sendiri lewat fitur ini.
 * - Admin terakhir tidak dapat diturunkan; dicegah dengan transaksi +
 *   row lock (PostgreSQL) agar dua request bersamaan tidak menghapus
 *   admin terakhir.
 * - Reset password menyimpan hash (Hash::make); plaintext tidak pernah
 *   dikembalikan atau dicatat.
 */
class UserController extends Controller
{
    use SortsRequests;

    /** Kolom yang boleh diurutkan di halaman daftar (whitelist). */
    private const INDEX_SORTABLE = ['name', 'email', 'created_at'];

    /** Role yang valid — satu-satunya sumber kebenaran daftar role. */
    private const ROLES = ['user', 'mahasiswa', 'teknisi', 'admin'];

    /**
     * Form buat akun baru.
     */
    public function create()
    {
        return inertia('Admin/User/Create', [
            'roles' => self::ROLES,
        ]);
    }

    /**
     * Simpan akun pengguna baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', 'in:'.implode(',', self::ROLES)],
        ]);

        try {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
            ]);

            return redirect()
                ->route('admin.users.index')
                ->with('success', "Akun pengguna {$user->email} berhasil dibuat.");
        } catch (\Throwable) {
            return back()->with('error', 'Gagal membuat akun pengguna. Silakan coba lagi.');
        }
    }

    /**
     * Daftar pengguna dengan pencarian, filter role, dan paginasi server-side.
     */
    public function index(Request $request)
    {
        // Kolom aman saja: tanpa password, remember_token, email_verified_at.
        $query = User::query()->select(['id', 'name', 'email', 'role', 'created_at']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $roleFilter = (string) $request->input('role', '');
        if (in_array($roleFilter, self::ROLES, true)) {
            $query->where('role', $roleFilter);
        }

        [$sortColumn, $sortDirection] = $this->resolveSort($request, self::INDEX_SORTABLE, 'created_at', 'desc');
        $query->orderBy($sortColumn, $sortDirection)
            ->orderBy('id', 'asc'); // tiebreaker deterministik

        return inertia('Admin/User/Index', [
            'users' => $query->paginate($this->resolvePerPage($request))->withQueryString(),
            'filters' => [
                'search' => $request->search,
                'role' => $roleFilter !== '' && in_array($roleFilter, self::ROLES, true) ? $roleFilter : null,
            ],
            'sort' => ($sortDirection === 'desc' ? '-' : '').$sortColumn,
        ]);
    }

    /**
     * Ubah role pengguna antara user dan admin.
     */
    public function updateRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => ['required', 'in:'.implode(',', self::ROLES)],
        ]);

        // Admin tidak boleh mengubah role akunnya sendiri lewat fitur ini.
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun sendiri.');
        }

        $newRole = $validated['role'];

        try {
            return DB::transaction(function () use ($user, $newRole) {
                /** @var User $locked Baris terkunci agar pemeriksaan role aman terhadap request bersamaan. */
                $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

                if ($locked->role === $newRole) {
                    return back()->with('success', 'Role pengguna tidak berubah.');
                }

                // Turunkan admin ke role non-admin: pastikan masih ada admin lain.
                if ($locked->role === 'admin' && $newRole !== 'admin') {
                    // Kunci baris admin via select ... FOR UPDATE (valid di
                    // PostgreSQL); hitung di PHP. `->count()` + lockForUpdate()
                    // menghasilkan `SELECT count(*) ... FOR UPDATE` yang ditolak
                    // PostgreSQL (SQLSTATE 0A000). SQLite mengabaikan FOR UPDATE,
                    // sehingga kesalahan ini tidak terlihat di tes sqlite.
                    $adminCount = User::where('role', 'admin')
                        ->lockForUpdate()
                        ->select('id')
                        ->get()
                        ->count();

                    if ($adminCount <= 1) {
                        return back()->with('error', 'Tidak dapat menurunkan role admin terakhir. Tunjuk admin lain terlebih dahulu.');
                    }
                }

                $locked->role = $newRole;
                $locked->save();

                $label = match ($newRole) {
                    'admin' => 'admin',
                    'teknisi' => 'teknisi',
                    default => 'mahasiswa',
                };

                return back()->with('success', "Role pengguna diubah menjadi {$label}.");
            });
        } catch (\Throwable) {
            return back()->with('error', 'Gagal memperbarui role. Silakan coba lagi.');
        }
    }

    /**
     * Tetapkan password baru untuk pengguna oleh admin.
     */
    public function updatePassword(Request $request, User $user)
    {
        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        try {
            $user->forceFill(['password' => Hash::make($request->input('password'))])->save();
        } catch (\Throwable) {
            return back()->with('error', 'Gagal memperbarui password. Silakan coba lagi.');
        }

        return back()->with('success', 'Password pengguna berhasil diperbarui.');
    }
}
