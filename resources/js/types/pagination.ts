/**
 * Tipe bersama untuk link pagination paginator Laravel
 * (LengthAwarePaginator: url, label, active).
 */
export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}
