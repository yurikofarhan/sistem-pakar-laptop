/**
 * Tipe bersama untuk link pagination paginator Laravel
 * (LengthAwarePaginator: url, label, active).
 */
export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

/**
 * Ringkasan rentang data paginator Laravel untuk ditampilkan di Pagination.vue.
 */
export interface PaginationMeta {
    /** Nomor item pertama di halaman ini (null bila halaman kosong). */
    from: number | null;
    /** Nomor item terakhir di halaman ini (null bila halaman kosong). */
    to: number | null;
    /** Total seluruh hasil (setelah filter). */
    total: number;
    /** Jumlah baris per halaman yang sedang dipakai. */
    perPage: number;
}
