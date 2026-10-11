/**
 * Utilitas pemformatan angka & harga Rupiah.
 * Satu-satunya tempat format Rupiah supaya konsisten di seluruh halaman.
 *
 * Format mengikuti pola yang sudah dipakai aplikasi:
 * - formatRupiah(15000000) === 'Rp15000000' (dipakai sebagai teks mandiri)
 * - formatNumberId(15000000) === '15.000.000' (tanpa prefiks, untuk template `Rp{{ }}`)
 */

export type PriceLike = string | number | null | undefined;

/**
 * Format angka gaya Indonesia. Nilai kosong/tidak valid menghasilkan `fallback`.
 */
export function formatNumberId(value: PriceLike, fallback = ''): string {
    if (value === null || value === undefined || value === '') {
        return fallback;
    }

    const num = typeof value === 'string' ? parseFloat(value) : value;

    if (Number.isNaN(num)) {
        return fallback;
    }

    return num.toLocaleString('id-ID');
}

/**
 * Format harga Rupiah lengkap dengan prefiks (Rp15000000).
 * Nilai kosong/tidak valid menghasilkan `fallback`.
 */
export function formatRupiah(value: PriceLike, fallback = 'Tidak tersedia'): string {
    const number = formatNumberId(value, '');

    if (number === '') {
        return fallback;
    }

    return `Rp${number}`;
}
