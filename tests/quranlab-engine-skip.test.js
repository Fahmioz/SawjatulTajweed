import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { judgeTake } from '../resources/js/quranlab-engine.js';

const vectors = JSON.parse(readFileSync(new URL('./fixtures/quranlab-engine-v4.1.5.json', import.meta.url), 'utf8'));
const calibration = JSON.parse(vectors.calibration);
calibration.sha256 = vectors.model.calibration_sha256;
const sourceCase = vectors.cases.find((c) => c.id === 'c16_l128/Husary_112001');
const byId = new Map(vectors.cases.map((c) => [c.id, c]));
const withHeads = sourceCase.heads ? sourceCase : byId.get(sourceCase.heads_from);

function decodeHead(head) {
    const bytes = Buffer.from(head.float32le_base64, 'base64');
    const view = new DataView(bytes.buffer, bytes.byteOffset, bytes.byteLength);
    const values = new Float32Array(bytes.byteLength / 4);
    for (let i = 0; i < values.length; i++) values[i] = view.getFloat32(i * 4, true);
    return { frames: head.frames, classes: head.classes, values };
}

const heads = Object.fromEntries(
    Object.entries(withHeads.heads).map(([name, head]) => [name, decodeHead(head)]),
);

function run(extra = {}) {
    return judgeTake({
        heads,
        calibration,
        contextName: 'c16_l128',
        input: sourceCase.input,
        tokens: { name: (id) => String(id) },
        set: 'strict',
        optIn: ['qalqalah', 'madd'],
        ...extra,
    });
}

test('skipWordReadout and site limiting keep Madd/Qalqalah identical', () => {
    const full = run();
    const fast = run({ skipWordReadout: true, sitesForUnits: [] });
    assert.deepEqual(fast.words, []);
    assert.deepEqual(fast.sites, []);
    assert.deepEqual(fast.madd, full.madd);
    assert.deepEqual(fast.qalqalah, full.qalqalah);
    assert.deepEqual(fast.spans, full.spans);
});

test('sitesForUnits limits site results to the requested units', () => {
    const full = run();
    const qalqalahUnits = full.qalqalah.map((item) => item.i);
    const limited = run({ sitesForUnits: qalqalahUnits });
    assert.ok(limited.sites.every((site) => qalqalahUnits.includes(site.i)));
    assert.deepEqual(limited.qalqalah, full.qalqalah);
});
