import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import * as fs from 'node:fs/promises';
import path from 'node:path';
import os from 'node:os';

const base = new URL(process.argv[2] || 'http://localhost/velocek/');
const chromePath = process.env.CHROME_BIN || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const pause = ms => new Promise(resolve => setTimeout(resolve, ms));
const observations = [];
const errors = [];
const externalRequests = new Set();

async function waitFor(read, label) {
    for (let attempt = 0; attempt < 100; attempt++) {
        try {
            const value = await read();
            if (value) return value;
        } catch {}
        await pause(150);
    }
    throw new Error('Timeout saat memeriksa ' + label);
}

async function main() {
    const directory = await fs.mkdtemp(path.join(os.tmpdir(), 'velo-audit-final-'));
    const browser = spawn(chromePath, [
        '--headless', '--no-first-run', '--no-default-browser-check',
        '--disable-background-networking',
        '--user-data-dir=' + path.join(directory, 'profile'),
        '--remote-debugging-port=0', 'about:blank',
    ], { windowsHide: true, stdio: 'ignore' });
    let socket;
    try {
        const active = await waitFor(
            () => fs.readFile(path.join(directory, 'profile', 'DevToolsActivePort'), 'utf8'),
            'Chrome',
        );
        const port = active.split(/\r?\n/)[0];
        const tabs = await (await fetch('http://127.0.0.1:' + port + '/json/list')).json();
        socket = new WebSocket(tabs.find(tab => tab.type === 'page').webSocketDebuggerUrl);
        await new Promise((resolve, reject) => {
            socket.addEventListener('open', resolve, { once: true });
            socket.addEventListener('error', reject, { once: true });
        });
        let sequence = 0;
        const pending = new Map();
        socket.addEventListener('message', event => {
            const message = JSON.parse(event.data);
            if (message.method === 'Runtime.exceptionThrown') errors.push(message.params.exceptionDetails.text);
            if (message.method === 'Network.requestWillBeSent') {
                const url = new URL(message.params.request.url);
                if (['http:', 'https:'].includes(url.protocol) && url.origin !== base.origin) {
                    externalRequests.add(url.href);
                }
            }
            const operation = pending.get(message.id);
            if (!operation) return;
            pending.delete(message.id);
            if (message.error) operation.reject(message.error);
            else operation.resolve(message.result);
        });
        function send(method, params = {}) {
            return new Promise((resolve, reject) => {
                const id = ++sequence;
                pending.set(id, { resolve, reject });
                socket.send(JSON.stringify({ id, method, params }));
            });
        }
        async function run(expression) {
            const result = await send('Runtime.evaluate', { expression, returnByValue: true });
            if (result.exceptionDetails) throw new Error(result.exceptionDetails.text);
            return result.result.value;
        }
        async function navigate(file) {
            const url = new URL(file, base).href;
            await send('Page.navigate', { url });
            await waitFor(() => run('location.href === ' + JSON.stringify(url) + ' && document.readyState === "complete"'), file || 'beranda');
        }
        async function viewport(width) {
            await send('Emulation.setDeviceMetricsOverride', {
                width, height: 1000, deviceScaleFactor: 1, mobile: width < 600,
            });
        }
        async function recordLayout(name, width) {
            const actual = await run('({ width: innerWidth, document: document.documentElement.scrollWidth, brokenImages: [...document.images].filter(image => !image.complete || image.naturalWidth === 0).length })');
            assert.equal(actual.width, width);
            assert(actual.document <= width, name + ' bergulir horizontal');
            assert.equal(actual.brokenImages, 0);
            observations.push({ name, passed: true, actual });
        }
        async function capture(name) {
            const image = await send('Page.captureScreenshot', { format: 'png', fromSurface: true });
            const target = path.join(directory, name + '.png');
            await fs.writeFile(target, Buffer.from(image.data, 'base64'));
            console.log(target);
        }
        async function key(name, code) {
            const virtualKey = { Space: 32, Enter: 13, ArrowDown: 40 }[code];
            const fields = { key: name, code, windowsVirtualKeyCode: virtualKey, nativeVirtualKeyCode: virtualKey };
            const text = code === 'Space' ? ' ' : (code === 'Enter' ? '\r' : undefined);
            await send('Input.dispatchKeyEvent', { type: 'keyDown', ...fields, text });
            await send('Input.dispatchKeyEvent', { type: 'keyUp', ...fields });
        }
        async function keyboardSubmit(selector) {
            await run('document.querySelector(' + JSON.stringify(selector) + ').focus()');
            await key('Enter', 'Enter');
        }
        await send('Runtime.enable');
        await send('Network.enable');

        for (const width of [320, 360, 390, 768, 1024, 1440]) {
            await viewport(width);
            for (const file of ['', 'konsultasi.php', 'aturan.php']) {
                await navigate(file);
                await recordLayout((file || 'index.php') + ' pada ' + width + 'px', width);
                if ((width === 320 || width === 1440) && file === '') await capture('beranda-' + width);
            }
        }

        await viewport(390);
        await navigate('konsultasi.php');
        await run('document.querySelector(\'input[name="goal"][value="K02"]\').focus()');
        await key(' ', 'Space');
        assert(await run('document.querySelector(\'input[name="goal"][value="K02"]\').checked'), 'Pemilihan dugaan dengan tombol Space gagal');
        await keyboardSubmit('.goal-picker button');
        await waitFor(() => run('Boolean(document.querySelector(\'[data-question="G05"]\'))'), 'G05');
        await capture('pertanyaan-390');
        for (const next of ['G06', null]) {
            await run('document.querySelector(\'input[name="answer"][value="yes"]\').focus()');
            await key(' ', 'Space');
            await keyboardSubmit('.question-panel button');
            await waitFor(
                () => run(next ? 'Boolean(document.querySelector(\'[data-question="' + next + '"]\'))' : 'Boolean(document.querySelector(\'[data-status="supported"]\'))'),
                next || 'hasil rantai',
            );
        }
        observations.push({ name: 'Konsultasi rantai dapat diselesaikan dengan keyboard', passed: true });
        await recordLayout('Hasil dan pohon pembuktian pada 390px', 390);
        await run('document.querySelector(\'select[name="answers[G05]"]\').focus()');
        await key('ArrowDown', 'ArrowDown');
        assert.equal(await run('document.querySelector(\'select[name="answers[G05]"]\').value'), 'no');
        await keyboardSubmit('.answer-editor button');
        await waitFor(() => run('Boolean(document.querySelector(\'[data-status="rejected"]\'))'), 'hasil koreksi');
        observations.push({ name: 'Koreksi pengamatan dengan keyboard menghitung ulang hasil', passed: true });

        await navigate('');
        await run('document.querySelector(\'.diagram-caption a[href="#zona-rantai"]\').click()');
        assert(await run('document.getElementById("zona-rantai").open'));
        await run('document.querySelector(\'input[name="symptoms[]"][value="G05"]\').click()');
        assert.equal(await run('document.getElementById("pilihan-count").textContent'), '01');
        await run('document.querySelector("#form-cek button").click()');
        await waitFor(() => run('Boolean(document.getElementById("result-title")?.textContent.includes("Informasi belum cukup"))'), 'hasil inspeksi');
        await run('document.getElementById("goal-from-fc").value = "K02"; document.querySelector(".follow-up button").click()');
        await waitFor(() => run('Boolean(document.querySelector(\'[data-question="G06"]\'))'), 'transfer fakta');
        observations.push({ name: 'Peta zona, penghitung, dan transfer fakta antar mode berjalan', passed: true });
        await run('document.querySelector(\'input[name="answer"][value="unknown"]\').click(); document.querySelector(".question-panel button").click()');
        await waitFor(() => run('Boolean(document.querySelector(\'[data-status="pending"]\')) && !document.querySelector("[data-question]")'), 'jawaban belum tahu');
        assert(await run('document.querySelector(\'select[name="answers[G06]"]\').value === "unknown"'));
        observations.push({ name: 'Belum tahu tetap terbuka tanpa pengulangan pertanyaan', passed: true });

        await navigate('');
        await run('document.querySelector(\'.diagram-caption a[href="#zona-rantai"]\').click(); document.querySelector(\'input[name="symptoms[]"][value="G06"]\').click(); document.querySelector("#form-cek button").click()');
        await waitFor(() => run('Boolean(document.getElementById("goal-from-fc"))'), 'hasil pengamatan rantai');
        await run('document.getElementById("goal-from-fc").value = "K04"; document.querySelector(".follow-up button").click()');
        await waitFor(() => run('Boolean(document.querySelector(\'[data-status="rejected"]\'))'), 'jalur yang bertentangan');
        assert(!await run('Boolean(document.querySelector("[data-question]"))'));
        assert(await run('document.body.innerText.includes("Jalur tertutup karena bertentangan")'));
        observations.push({ name: 'Jalur bertentangan ditutup dengan alasan yang terlihat', passed: true });
        await viewport(320);
        await recordLayout('Pohon jalur bertentangan pada 320px', 320);
        await run('document.querySelector(".proof-section").scrollIntoView()');
        await capture('alur-konflik-320');
        assert.equal(errors.length, 0, 'Ada exception JavaScript');
        assert.equal(externalRequests.size, 0, 'Ada aset eksternal yang dimuat halaman');
        observations.push({ name: 'Halaman berjalan tanpa exception JavaScript dan aset eksternal', passed: true });
        await fs.writeFile(new URL('hasil-browser.json', import.meta.url), JSON.stringify({
            executed_at: new Date().toISOString(), browser: 'Chrome headless lokal',
            scenarios: observations.length, failed: 0, checks: observations,
        }, null, 2));
        console.log(JSON.stringify({ checks: observations.length, directory }));
    } finally {
        socket?.close();
        browser.kill();
    }
}

main().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
