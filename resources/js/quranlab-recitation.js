import { TajweedClient } from '@quran-lab/tajweedformer';

const state = {
    client: null,
    model: null,
    session: null,
    text: '',
};

function setStatus(text) {
    const status = document.getElementById('liveStatusText');
    if (status) status.textContent = text;
}

async function initialize() {
    const key = window.ASSIGNMENT_SUBMIT_CONFIG?.quranLabKey;
    if (!key) {
        setStatus('Quran Lab SDK key not configured');
        return false;
    }

    if (!state.client) {
        state.client = await TajweedClient.create({ key });
        await state.client.prefetch();
        state.model = await state.client.model();
    }

    return Boolean(state.model);
}

async function start() {
    if (!(await initialize())) return;

    state.text = '';
    setStatus('Listening...');
    state.session = await state.model.listen({ endOnSilenceMs: 1500 });

    for await (const chunk of state.session.chunks) {
        state.text = chunk.decoded?.text || state.text;
        const live = document.getElementById('liveInterim');
        if (live) {
            live.hidden = false;
            live.textContent = state.text;
        }
    }
}

async function finish() {
    if (!state.session) return null;

    const heads = await state.session.finish();
    let calibrationReady = false;
    try {
        calibrationReady = Boolean(state.model.calibration);
    } catch (_) {
        calibrationReady = false;
    }

    setStatus(calibrationReady
        ? 'Heard; calibrated rule judging is not yet verified'
        : 'Heard; calibration unavailable');

    return {
        heard_text: state.text,
        madd_analysis: {
            detector_status: 'not_verified',
            percentage: null,
            rule_applicable: null,
            issues: [],
            details: [{ status: 'not_verified', note: 'Calibrated engine output is not yet wired.' }],
        },
        idgham_bila_ghunnah_analysis: {
            detector_status: 'not_verified',
            percentage: null,
            rule_applicable: null,
            issues: [],
            details: [{ status: 'not_verified', note: 'Calibrated engine output is not yet wired.' }],
        },
        idgham_bi_ghunnah_analysis: {
            detector_status: 'not_verified',
            percentage: null,
            rule_applicable: null,
            issues: [],
            details: [{ status: 'not_verified', note: 'Calibrated engine output is not yet wired.' }],
        },
        engine: {
            calibration_ready: calibrationReady,
            session_heads_requested: true,
            verdict: 'not_verified',
        },
        heads,
    };
}

window.QuranLabRecitation = { start, finish };
