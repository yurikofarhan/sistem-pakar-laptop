<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * Helper sorting server-side berbasis whitelist dan paginasi per-page aman.
 *
 * Format parameter `sort`: 'kolom' (ascending) atau '-kolom' (descending).
 * Nama kolom di-whitelist per halaman — tidak pernah diteruskan mentah ke orderBy().
 */
trait SortsRequests
{
    /**
     * @param  array<int, string>  $allowed  Kolom yang boleh diurutkan.
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    private function resolveSort(Request $request, array $allowed, string $defaultColumn, string $defaultDirection = 'asc'): array
    {
        $raw = (string) $request->query('sort', '');
        $column = ltrim($raw, '-');

        if (! in_array($column, $allowed, true)) {
            return [$defaultColumn, $defaultDirection];
        }

        $direction = str_starts_with($raw, '-') ? 'desc' : 'asc';

        return [$column, $direction];
    }

    /** Nilai per_page dibatasi whitelist; selain itu kembali ke default 15. */
    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', 15);

        return in_array($perPage, [10, 15, 25, 50], true) ? $perPage : 15;
    }
}
