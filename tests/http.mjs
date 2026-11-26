import assert from 'node:assert/strict';
import { writeFileSync } from 'node:fs';

const base = new URL(process.argv[2] || 'http://localhost/velocek/');
const records = [];
let failures = 0;

function client() {
    let cookie = '';
    let csrf = '';
    return {
        get token() { return csrf; },
        async request(path = '', fields = null) {
            const response = await fetch(new URL(path, base), {
                redirect: 'manual',
                method: fields === null ? 'GET' : 'POST',
                headers: cookie ? { Cookie: cookie } : {},
                body: fields === null ? undefined : new URLSearchParams(fields),
            });
            const setCookie = response.headers.get('set-cookie');
            if (setCookie) cookie = setCookie.split(';')[0];
            const html = await response.text();
            csrf = html.match(/name="csrf" value="([^"]+)"/)?.[1] || csrf;
            assert(!/Fatal error:|Warning:|Parse error:/.test(html), 'Respons memuat galat PHP');
            return { status: response.status, html };
        },
    };
}

function field(html, name) {
    const match = html.match(new RegExp('name="' + name + '" value="([^"]*)"'));
    assert(match, 'Field tidak ditemukan: ' + name);
    return match[1];
}

function answerFields(user, html, answer) {
    return [
        ['csrf', user.token], ['action', 'answer'],
        ['case_id', field(html, 'case_id')], ['version', field(html, 'version')],
        ['question', field(html, 'question')], ['answer', answer],
    ];
}

async function start(user, goal, facts = []) {
    await user.request('konsultasi.php');
    const result = await user.request('konsultasi.php', [
        ['csrf', user.token], ['action', 'start'], ['goal', goal],
        ...facts.map(code => ['facts[]', code]),
    ]);
    assert.equal(result.status, 303);
    return user.request('konsultasi.php');
}

async function answer(user, page, value) {
    const response = await user.request('konsultasi.php', answerFields(user, page.html, value));
    assert.equal(response.status, 303);
    return user.request('konsultasi.php');
}

async function check(name, operation) {
    try {
        const detail = await operation();
        records.push({ name, passed: true, actual: detail || 'Sesuai harapan' });
        console.log('LULUS ' + name);
    } catch (error) {
        failures++;
        records.push({ name, passed: false, actual: String(error) });
        console.error('GAGAL ' + name + ': ' + error.message);
    }
}

const user = client();
await check('Beranda Velo Cek dan token formulir', async () => {
    const page = await user.request();
    assert.equal(page.status, 200);
    assert(page.html.includes('<title>Inspeksi sepeda · Velo Cek</title>'));
    assert(page.html.includes('Mulai inspeksi'));
    assert(user.token.length > 20);
});
await check('Buku aturan dua metode', async () => {
    const page = await user.request('aturan.php');
    assert.equal(page.status, 200);
    assert(page.html.includes('Backward Chaining'));
    assert(page.html.includes('S08'));
    assert.equal((page.html.match(/<details class="rule">/g) || []).length, 14);
});
await check('Forward Chaining menghasilkan dua indikasi', async () => {
    const response = await user.request('', [
        ['csrf', user.token], ...['G05', 'G06', 'G08', 'G09'].map(code => ['symptoms[]', code]),
    ]);
    assert.equal(response.status, 200);
    assert(response.html.includes('data-conclusion="K02"'));
    assert(response.html.includes('data-conclusion="K03"'));
    assert(response.html.includes('name="facts[]" value="G05"'));
});
await check('Input FC kosong ditolak', async () => {
    const response = await user.request('', [['csrf', user.token]]);
    assert.equal(response.status, 422);
    assert(response.html.includes('Pilih minimal satu gejala'));
});
await check('Konflik FC ditolak', async () => {
    const response = await user.request('', [['csrf', user.token], ['symptoms[]', 'G06'], ['symptoms[]', 'G07']]);
    assert.equal(response.status, 422);
    assert(response.html.includes('bertentangan'));
});
await check('POST BC tanpa token ditolak', async () => {
    const response = await user.request('konsultasi.php', [['action', 'start'], ['goal', 'K02']]);
    assert.equal(response.status, 403);
});
await check('Kode tujuan palsu ditolak', async () => {
    const response = await user.request('konsultasi.php', [['csrf', user.token], ['action', 'start'], ['goal', 'K99']]);
    assert.equal(response.status, 422);
});

let page;
let oldPost;
await check('BC mulai tanpa fakta dan menanyakan G05', async () => {
    page = await start(user, 'K02');
    assert(page.html.includes('data-question="G05"'));
    assert(page.html.includes('data-proof-fact="F03"'));
});
await check('Jawaban Ya meneruskan ke G06', async () => {
    page = await answer(user, page, 'yes');
    assert(page.html.includes('data-question="G06"'));
    oldPost = answerFields(user, page.html, 'yes');
});
await check('BC membuktikan rantai dan menyelaraskan FC', async () => {
    page = await answer(user, page, 'yes');
    assert(page.html.includes('data-status="supported"'));
    assert(page.html.includes('Dugaan didukung aturan.'));
    assert(page.html.includes('Aturan aktif R05, R06'));
});
await check('Form lama tidak mengubah hasil baru', async () => {
    const response = await user.request('konsultasi.php', oldPost);
    assert.equal(response.status, 409);
    assert(response.html.includes('data-status="supported"'));
});
await check('Koreksi jawaban menggugurkan hasil lama', async () => {
    const response = await user.request('konsultasi.php', [
        ['csrf', user.token], ['action', 'edit'],
        ['case_id', field(page.html, 'case_id')], ['version', field(page.html, 'version')],
        ['answers[G05]', 'no'], ['answers[G06]', 'yes'],
    ]);
    assert.equal(response.status, 303);
    page = await user.request('konsultasi.php');
    assert(page.html.includes('data-status="rejected"'));
    assert(!page.html.includes('Aturan aktif R05, R06'));
});
await check('Belum tahu tetap pending dan tidak ditanyakan ulang', async () => {
    page = await start(user, 'K02');
    page = await answer(user, page, 'unknown');
    assert(page.html.includes('data-question="G06"'));
    page = await answer(user, page, 'yes');
    assert(page.html.includes('data-status="pending"'));
    assert(!page.html.includes('data-question='));
    assert(page.html.includes('Masih membutuhkan pengamatan.'));
});
await check('BC berpindah ke jalur kabel setelah jawaban belum tahu', async () => {
    page = await start(user, 'K04', ['G07', 'G11']);
    assert(page.html.includes('data-question="G12"'));
    page = await answer(user, page, 'unknown');
    assert(page.html.includes('data-question="G13"'));
    page = await answer(user, page, 'yes');
    assert(page.html.includes('data-status="supported"'));
    assert(page.html.includes('Aturan aktif R11, R12'));
});
await check('Pengamatan bertentangan ditolak tanpa menyimpan jawaban', async () => {
    page = await start(user, 'K04', ['G06']);
    assert(page.html.includes('data-status="rejected"'));
    assert(!page.html.includes('data-question='));
    assert(page.html.includes('Jalur tertutup karena bertentangan'));
    const revised = await user.request('konsultasi.php', [
        ['csrf', user.token], ['action', 'edit'],
        ['case_id', field(page.html, 'case_id')], ['version', field(page.html, 'version')],
        ['answers[G06]', 'no'],
    ]);
    assert.equal(revised.status, 303);
    page = await user.request('konsultasi.php');
    assert(page.html.includes('data-question="G07"'));
    page = await answer(user, page, 'yes');
    const response = await user.request('konsultasi.php', [
        ['csrf', user.token], ['action', 'edit'],
        ['case_id', field(page.html, 'case_id')], ['version', field(page.html, 'version')],
        ['answers[G06]', 'yes'], ['answers[G07]', 'yes'],
    ]);
    assert.equal(response.status, 422);
    assert(response.html.includes('data-question="G11"'));
    assert(response.html.includes('bertentangan'));
});
await check('Pertanyaan yang dimanipulasi ditolak', async () => {
    const fields = answerFields(user, page.html, 'no').map(([key, value]) => [key, key === 'question' ? 'G15' : value]);
    const response = await user.request('konsultasi.php', fields);
    assert.equal(response.status, 409);
});
await check('Sesi pengunjung terpisah', async () => {
    const visitor = client();
    const visitorPage = await start(visitor, 'K03');
    assert(visitorPage.html.includes('data-question="G08"'));
    const original = await user.request('konsultasi.php');
    assert(original.html.includes('data-question="G11"'));
});
await check('Mulai ulang konsultasi', async () => {
    page = await user.request('konsultasi.php');
    const response = await user.request('konsultasi.php', [
        ['csrf', user.token], ['action', 'reset'],
        ['case_id', field(page.html, 'case_id')], ['version', field(page.html, 'version')],
    ]);
    assert.equal(response.status, 303);
    const fresh = await user.request('konsultasi.php');
    assert(fresh.html.includes('Dugaan apa yang ingin kamu periksa?'));
});
for (const asset of ['assets/velo.css', 'assets/uas.css', 'assets/cek.js', 'assets/sepeda.svg']) {
    await check('Aset lokal ' + asset, async () => assert.equal((await user.request(asset)).status, 200));
}
await check('Runner logika menolak eksekusi web', async () => assert.equal((await user.request('tests/uas.php')).status, 404));

const malformedCases = [
    ['Tujuan array', [['action', 'start'], ['goal[]', 'K02']], 422],
    ['Fakta bersarang', [['action', 'start'], ['goal', 'K02'], ['facts[0][]', 'G05']], 422],
    ['Tindakan array', [['action[]', 'start'], ['goal', 'K02']], 422],
    ['Jawaban array', [['answer[]', 'yes']], 422],
    ['Versi array', [['version[]', '0']], 409],
    ['ID lembar asing', [['case_id', 'lembar-palsu']], 409],
    ['Gejala dengan HTML', [['action', 'start'], ['goal', 'K02'], ['facts[]', '<script>alert(1)</script>']], 422],
];
for (const [label, replacements, expectedStatus] of malformedCases) {
    await check('Masukan tidak valid ' + label, async () => {
        const visitor = client();
        const initial = await start(visitor, 'K02');
        let fields = answerFields(visitor, initial.html, 'yes');
        const roots = new Set(replacements.map(([key]) => key.split('[')[0]));
        fields = fields.filter(([key]) => !roots.has(key.split('[')[0]));
        fields.push(...replacements);
        const response = await visitor.request('konsultasi.php', fields);
        assert.equal(response.status, expectedStatus);
        assert(!response.html.includes('<script>alert(1)</script>'));
        const after = await visitor.request('konsultasi.php');
        assert(after.html.includes('data-question="G05"'), 'Jawaban gagal harus mempertahankan pertanyaan pertama');
    });
}
await check('Dua kiriman serentak diproses satu kali', async () => {
    const visitor = client();
    const initial = await start(visitor, 'K02', ['G05']);
    const fields = answerFields(visitor, initial.html, 'yes');
    const results = await Promise.all([
        visitor.request('konsultasi.php', fields),
        visitor.request('konsultasi.php', fields),
    ]);
    assert.deepEqual(results.map(result => result.status).sort(), [303, 409]);
    const after = await visitor.request('konsultasi.php');
    assert(after.html.includes('data-status="supported"'));
    assert.equal(field(after.html, 'version'), '1');
});
writeFileSync(new URL('hasil-http.json', import.meta.url), JSON.stringify({
    executed_at: new Date().toISOString(), base: base.href, scenarios: records.length, failed: failures, cases: records,
}, null, 2));
console.log(records.length + ' pemeriksaan HTTP. ' + failures + ' gagal.');
process.exitCode = failures ? 1 : 0;
