import test from 'node:test';
import assert from 'node:assert/strict';
import { recommendationExplanation } from '../../resources/js/utils/recommendationExplainability.ts';
import { buildSpecAssessment } from '../../resources/js/utils/resultTabs.ts';

test('explains matching recommendation using evaluated requirements', () => {
    const explanation = recommendationExplanation({
        status: 'sesuai',
        requirements: [
            { key: 'ram_gb', passed: true, evaluated: true, required: '16 GB', actual: '16 GB' },
            { key: 'storage_gb', passed: true, evaluated: true, required: '512 GB', actual: '512 GB' },
        ],
    });

    assert.equal(explanation.status, 'sesuai');
    assert.equal(explanation.summary, 'Sesuai: 2 persyaratan dievaluasi dan terpenuhi.');
    assert.equal(explanation.evaluatedCount, 2);
    assert.equal(explanation.passedCount, 2);
});

test('explains alternative and does not count unavailable values as passed', () => {
    const details = {
        status: 'alternatif',
        requirements: [
            { key: 'ram_gb', passed: false, evaluated: true, required: '16 GB', actual: '8 GB' },
            { key: 'battery_wh', passed: false, evaluated: false, required: '60 Wh', actual: null },
        ],
    };
    const explanation = recommendationExplanation(details, { ram_gb: 8, battery_wh: null });
    const assessment = buildSpecAssessment(details, { ram_gb: 8, battery_wh: null });

    assert.equal(explanation.status, 'alternatif');
    assert.equal(explanation.evaluatedCount, assessment.filter((row) => ['passed', 'failed'].includes(row.status)).length);
    assert.equal(explanation.unknownCount, assessment.filter((row) => row.status === 'unknown').length);
    assert.equal(explanation.summary, 'Alternatif: 1 persyaratan tidak terpenuhi dan 1 belum dapat dievaluasi.');
    assert.equal(explanation.evaluatedCount, 1);
    assert.equal(explanation.failedCount, 1);
    assert.equal(explanation.unknownCount, 1);
});

test('does not claim requirements passed when all requirement data is unavailable', () => {
    const details = {
        status: 'alternatif',
        requirements: [{ key: 'processor', passed: true, evaluated: false, actual: null }],
    };
    const explanation = recommendationExplanation(details, { processor: null });
    const assessment = buildSpecAssessment(details, { processor: null });
    assert.equal(assessment.find((row) => row.key === 'processor')?.status, 'unknown');

    assert.equal(explanation.summary, 'Ditampilkan sebagai alternatif; tidak ada persyaratan yang dapat dievaluasi dari data katalog.');
});
