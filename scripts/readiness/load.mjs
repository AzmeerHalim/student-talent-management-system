import { performance } from 'node:perf_hooks';
import { setTimeout as wait } from 'node:timers/promises';

const mode = process.argv[2];
const seatTest = ['seats', 'seats-smoke'].includes(mode);
const target = process.env.TALENTSYS_TEST_URL;
const password = process.env.TALENTSYS_LOAD_PASSWORD;
if (!['smoke', 'peak', 'seats', 'seats-smoke'].includes(mode) || !target || !password || process.env.TALENTSYS_TEST_ISOLATED !== 'yes') {
    throw new Error('Select smoke, peak, seats, or seats-smoke and set TALENTSYS_TEST_URL, TALENTSYS_LOAD_PASSWORD, and TALENTSYS_TEST_ISOLATED=yes for your isolated test server.');
}
const url = new URL(target);
if (!['http:', 'https:'].includes(url.protocol) || url.username || url.password || url.search || url.hash || url.pathname !== '/') {
    throw new Error('TALENTSYS_TEST_URL must be the root origin of the isolated TalentSys server.');
}
const origin = url.origin;
const seatActivity = process.env.TALENTSYS_SEAT_ACTIVITY_ID;
if (seatTest && !/^[1-9]\d*$/.test(seatActivity ?? '')) {
    throw new Error('Set TALENTSYS_SEAT_ACTIVITY_ID to the activity ID printed by ReadinessSeeder.');
}

const routes = ['/student/dashboard', '/student/activities', '/student/participations', '/leaderboard'];
const metrics = new Map();
let peakStartedAt = Infinity;

async function request(session, path, options = {}) {
    const response = await fetch(origin + path, {
        ...options,
        headers: {
            ...options.headers,
            cookie: [...session].map(([name, value]) => name + '=' + value).join('; '),
        },
        redirect: 'manual',
        signal: AbortSignal.timeout(15000),
    });
    for (const cookie of response.headers.getSetCookie()) {
        const [pair] = cookie.split(';');
        const split = pair.indexOf('=');
        session.set(pair.slice(0, split), pair.slice(split + 1));
    }
    return { status: response.status, location: response.headers.get('location') ?? '', body: await response.text() };
}

function csrf(response) {
    const token = response.body.match(/name="_token" value="([^"]+)"/)?.[1];
    if (response.status !== 200 || !token) throw new Error('Expected a TalentSys form with a CSRF token.');
    return token;
}

function post(session, path, fields, headers = {}) {
    return request(session, path, { method: 'POST', body: new URLSearchParams(fields), headers });
}

async function login(number) {
    const session = new Map();
    const token = csrf(await request(session, '/login'));
    const response = await post(session, '/login', {
        _token: token,
        email: 'LT' + String(240000 + number) + '@student.talentsys',
        password,
        role: 'student',
    });
    if (response.status !== 302 || !response.location.endsWith('/student/dashboard')) throw new Error('Synthetic student sign-in failed.');
    return session;
}

async function measure(route, action, passes) {
    const result = metrics.get(route) ?? { times: [], peakTimes: [], errors: 0 };
    metrics.set(route, result);
    const duringPeak = Date.now() >= peakStartedAt;
    const start = performance.now();
    try {
        const response = await action();
        if (!passes(response)) result.errors++;
        return response;
    } catch {
        result.errors++;
    } finally {
        const duration = performance.now() - start;
        result.times.push(duration);
        if (duringPeak) result.peakTimes.push(duration);
    }
}

async function browse(number, end) {
    const session = await measure('sign-in', () => login(number), Boolean);
    if (!session) return;
    let step = number;
    do {
        const route = routes[step++ % routes.length];
        await measure(route, () => request(session, route), response => response.status === 200);
        await wait(1000 + (number % 5) * 250);
    } while (Date.now() < end);
}

async function traffic() {
    const minutes = 60000;
    const schedule = mode === 'smoke'
        ? [{ count: 5, warmup: 0 }]
        : [{ count: 50, warmup: 0 }, { count: 100, warmup: 2 }, { count: 250, warmup: 4 }, { count: 500, warmup: 7 }];
    const end = Date.now() + (mode === 'smoke' ? 12000 : 38 * minutes);
    let count = 0;
    const jobs = [];
    const start = Date.now();
    for (const phase of schedule) {
        await wait(Math.max(0, start + phase.warmup * minutes - Date.now()));
        while (count < phase.count) {
            jobs.push(browse(++count, end));
            if (mode === 'peak') await wait(25);
        }
        if (count === 500) peakStartedAt = Date.now();
        console.log('Started ' + count + ' virtual users.');
    }
    await Promise.all(jobs);
}

async function seats() {
    const contenders = mode === 'seats-smoke' ? 2 : 100;
    const availablePlaces = contenders / 2;
    const sessions = [];
    const path = '/student/activities/' + seatActivity + '/join';
    for (let number = 1; number <= contenders; number++) {
        const session = await login(number);
        const token = csrf(await request(session, path));
        sessions.push({ session, token });
    }
    const results = await Promise.all(sessions.map(async ({ session, token }) => {
        const signup = await post(session, path, { _token: token }, {
            referer: origin + '/student/activities/' + seatActivity,
        });
        if (signup.status !== 302) return 'unexpected';
        const next = new URL(signup.location, origin);
        if (next.origin !== origin) return 'unexpected';
        const outcome = await request(session, next.pathname + next.search);
        if (outcome.body.includes('You have joined the activity.')) return 'registered';
        if (outcome.body.includes('No spots remaining.')) return 'full';
        return 'unexpected';
    }));
    const registered = results.filter(result => result === 'registered').length;
    const full = results.filter(result => result === 'full').length;
    console.log({ registered, full, unexpected: results.length - registered - full });
    if (registered !== availablePlaces || full !== contenders - availablePlaces) process.exitCode = 1;
}

if (seatTest) {
    await seats();
} else {
    await traffic();
    for (const [route, { times, peakTimes, errors }] of metrics) {
        times.sort((a, b) => a - b);
        const p95 = times[Math.ceil(times.length * 0.95) - 1];
        peakTimes.sort((a, b) => a - b);
        const peakP95 = peakTimes[Math.ceil(peakTimes.length * 0.95) - 1];
        const errorRate = errors / times.length;
        console.log(JSON.stringify({ route, requests: times.length, p95ms: Math.round(p95), peakP95ms: peakP95 === undefined ? null : Math.round(peakP95), errors }));
        if (errorRate >= 0.01 || (mode === 'peak' && route !== 'sign-in' && !(peakP95 <= 1000))) process.exitCode = 1;
    }
    if (routes.some(route => !metrics.has(route))) process.exitCode = 1;
}
