export type InputFactValue = string | number | boolean;

export interface DiagnosticSession {
    id: number;
    user_id: number;
    input_facts: Record<string, InputFactValue> | null;
    inference_result: Record<string, any> | null;
    status: 'pending' | 'completed' | 'failed';
    /** Skor lama (diagnosis pra-Forward-Chaining). Diagnosis baru: null. */
    score?: number | null;
    laptop_spec_id?: number | null;
    created_at: string;
    updated_at: string;
    recommendations?: Recommendation[];
    user?: {
        id: number;
        name: string;
        email: string;
    };
}

export interface RecommendationMatchDetails {
    status?: string;
    full_match?: boolean;
    requirements?: Array<Record<string, any>>;
    met?: string[];
    unmet?: string[];
    matches?: string[];
    limitations?: string[];
    fired_rules?: string[];
    usage?: string | null;
    price?: number;
    brand?: string;
    model?: string;
}

export interface Recommendation {
    id: number;
    diagnostic_session_id: number;
    laptop_spec_id: number;
    rank: number;
    /** Skor lama (decimal string, mis. "80.00"). Diagnosis baru: null. */
    match_score?: number | string | null;
    match_reason: string;
    match_details?: RecommendationMatchDetails | null;
    laptop_spec?: LaptopSpec;
    laptopSpec?: LaptopSpec;
}

export interface LaptopSpec {
    id: number;
    brand: string;
    model: string;
    price: string;
    processor: string;
    ram_gb: number;
    storage_gb: number;
    graphics?: string;
    battery_wh?: number;
    weight_kg: number;
    is_active: boolean;
    created_at: string;
    updated_at: string;
}
