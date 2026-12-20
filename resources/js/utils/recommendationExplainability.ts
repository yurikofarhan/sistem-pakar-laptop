import { buildSpecAssessment, statusFromDetails, type AssessmentSpec, type MatchDetails } from './resultTabs.ts';

export interface RecommendationExplanation {
    status: string;
    summary: string;
    evaluatedCount: number;
    passedCount: number;
    failedCount: number;
    unknownCount: number;
}

export function recommendationExplanation(
    details: MatchDetails | null | undefined,
    spec?: AssessmentSpec | null,
): RecommendationExplanation {
    const status = statusFromDetails(details);
    const requirements = details?.requirements ?? [];
    const assessmentByKey = new Map(
        buildSpecAssessment(details, spec).map((row) => [row.key, row]),
    );
    const statusForRequirement = (requirement: (typeof requirements)[number]) => {
        const row = assessmentByKey.get(requirement.key ?? '');
        if (row?.status === 'unknown') {
            return 'unknown';
        }

        if (row) {
            return row.status;
        }

        if (requirement.evaluated === false) {
            return 'unknown';
        }

        return requirement.passed === true ? 'passed' : 'failed';
    };
    const evaluated = requirements.filter((requirement) => statusForRequirement(requirement) !== 'unknown');
    const passed = evaluated.filter((requirement) => statusForRequirement(requirement) === 'passed').length;
    const failed = evaluated.filter((requirement) => statusForRequirement(requirement) === 'failed').length;
    const unknown = requirements.length - evaluated.length;

    let summary: string;
    if (unknown > 0 && evaluated.length === 0) {
        summary = `Ditampilkan sebagai ${status}; tidak ada persyaratan yang dapat dievaluasi dari data katalog.`;
    } else if (status === 'sesuai') {
        summary = `Sesuai: ${passed} persyaratan dievaluasi dan terpenuhi.`;
    } else if (unknown > 0) {
        summary = `Alternatif: ${failed} persyaratan tidak terpenuhi dan ${unknown} belum dapat dievaluasi.`;
    } else {
        summary = `Alternatif: ${failed} dari ${evaluated.length} persyaratan yang dievaluasi belum terpenuhi.`;
    }

    return {
        status,
        summary,
        evaluatedCount: evaluated.length,
        passedCount: passed,
        failedCount: failed,
        unknownCount: unknown,
    };
}
