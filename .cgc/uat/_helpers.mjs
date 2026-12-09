/**
 * Shared helpers for Sky CGC Business-Flow UAT scripts in Diego Music Store ERP.
 */

import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { pathToFileURL } from 'node:url';

export const PROJECT_PATH = process.env.UAT_PROJECT_PATH || '/home/skylantern/Projects/diego-music-store-project';
export const BASE_URL = process.env.UAT_BASE_URL || 'http://diego.localhost';
export const UAT_EMAIL = process.env.UAT_EMAIL || 'uat-tester@diego.localhost';
export const UAT_PASSWORD = process.env.UAT_PASSWORD || 'UatTester123!';

let _dockerTarget = null;
export function resolveDockerTarget() {
    if (_dockerTarget) return _dockerTarget;
    if (process.env.UAT_DOCKER_CONTAINER) {
        _dockerTarget = {
            container: process.env.UAT_DOCKER_CONTAINER,
            workdir: process.env.UAT_DOCKER_WORKDIR || '/var/www/projects/diego-music-store-project/public/diego-music-store',
        };
        return _dockerTarget;
    }
    const running = execFileSync('docker', ['ps', '--format', '{{.Names}}'], { encoding: 'utf-8' })
        .split('\n')
        .map((s) => s.trim())
        .filter(Boolean);
    if (running.includes('lemp-shared-php')) {
        _dockerTarget = {
            container: 'lemp-shared-php',
            workdir: '/var/www/projects/diego-music-store-project/public/diego-music-store',
        };
    } else {
        _dockerTarget = {
            container: 'lemp-app-diego-music-store',
            workdir: '/var/www/public/diego-music-store',
        };
    }
    return _dockerTarget;
}

let _activeReporter = null;

function patchReportVideos(reporter) {
    if (!reporter || !reporter.reportPath || !fs.existsSync(reporter.reportPath)) return;
    try {
        const parsed = JSON.parse(fs.readFileSync(reporter.reportPath, 'utf-8'));
        const existing = Array.isArray(parsed.videos) ? parsed.videos : [];
        const seen = new Set(existing.map((v) => v?.filename));
        const merged = [...existing];
        for (const v of reporter.videos || []) {
            if (v?.filename && !seen.has(v.filename)) {
                seen.add(v.filename);
                merged.push(v);
            }
        }
        parsed.videos = merged;
        fs.writeFileSync(reporter.reportPath, JSON.stringify(parsed, null, 2), 'utf-8');
    } catch {
        // ignore patch errors
    }
}

function wrapPlaywrightWithAutoVideo(pw) {
    if (process.env.UAT_RECORD_VIDEO === '0' || !pw?.chromium?.launch) {
        return pw;
    }

    const origLaunch = pw.chromium.launch.bind(pw.chromium);
    const wrappedChromium = new Proxy(pw.chromium, {
        get(target, prop, receiver) {
            if (prop !== 'launch') {
                const val = Reflect.get(target, prop, receiver);
                return typeof val === 'function' ? val.bind(target) : val;
            }
            return async function launchWithVideo(...launchArgs) {
                const browser = await origLaunch(...launchArgs);
                const reporter = _activeReporter;
                const taskId = reporter?.taskId || process.env.UAT_TASK_ID || 'UAT';
                const evidenceDir = reporter?.evidenceDir || process.env.UAT_EVIDENCE_DIR || path.join(PROJECT_PATH, '.cgc', 'uat-evidence');
                const tmpVideoDir = path.join(evidenceDir, `.tmp-video-${taskId}-${process.pid}`);
                fs.mkdirSync(evidenceDir, { recursive: true });

                // Bersihkan rekaman lama task ini sebelum sesi baru
                try {
                    for (const f of fs.readdirSync(evidenceDir)) {
                        if (f.startsWith(`${taskId}-recording`) && f.endsWith('.webm')) {
                            fs.unlinkSync(path.join(evidenceDir, f));
                        }
                    }
                } catch {}

                const trackedContexts = new Set();
                const capturedVideos = [];
                let savedIndex = 0;

                const flushVideoHandles = async (handles) => {
                    for (const h of handles) {
                        if (!h || h.flushed) continue;
                        h.flushed = true;
                        try {
                            const srcPath = await h.video.path();
                            if (srcPath && fs.existsSync(srcPath) && fs.statSync(srcPath).size > 0) {
                                savedIndex += 1;
                                const fname = savedIndex === 1
                                    ? `${taskId}-recording.webm`
                                    : `${taskId}-recording-${savedIndex}.webm`;
                                const dstPath = path.join(evidenceDir, fname);
                                fs.copyFileSync(srcPath, dstPath);
                                try { fs.unlinkSync(srcPath); } catch {}
                                const label = savedIndex === 1
                                    ? `Rekaman Video UAT ${taskId}`
                                    : `Rekaman Video UAT ${taskId} (Sesi #${savedIndex})`;
                                if (reporter) {
                                    reporter.videos.push({ filename: fname, label });
                                }
                            }
                        } catch {
                            // video might not exist for blank/aborted page
                        }
                    }
                    if (reporter) {
                        patchReportVideos(reporter);
                    }
                };

                const origNewContext = browser.newContext.bind(browser);
                const origBrowserClose = browser.close.bind(browser);

                browser.newContext = async function newContextWithVideo(options = {}) {
                    const nextOpts = { ...options };
                    if (nextOpts.recordVideo !== false && !nextOpts.recordVideo) {
                        fs.mkdirSync(tmpVideoDir, { recursive: true });
                        nextOpts.recordVideo = {
                            dir: tmpVideoDir,
                            size: { width: 1280, height: 720 },
                        };
                    }
                    const context = await origNewContext(nextOpts);
                    const ctxHandles = [];
                    trackedContexts.add({ context, ctxHandles, closed: false });

                    const origNewPage = context.newPage.bind(context);
                    context.newPage = async function newPageTracked(...pageArgs) {
                        const page = await origNewPage(...pageArgs);
                        const video = typeof page.video === 'function' ? page.video() : null;
                        if (video) {
                            const handle = { video, flushed: false };
                            ctxHandles.push(handle);
                            capturedVideos.push(handle);
                        }
                        return page;
                    };

                    const origCtxClose = context.close.bind(context);
                    context.close = async function closeTrackedContext(...closeArgs) {
                        for (const entry of trackedContexts) {
                            if (entry.context === context) entry.closed = true;
                        }
                        const res = await origCtxClose(...closeArgs);
                        await flushVideoHandles(ctxHandles);
                        return res;
                    };

                    return context;
                };

                browser.close = async function closeTrackedBrowser(...closeArgs) {
                    for (const entry of trackedContexts) {
                        if (!entry.closed) {
                            entry.closed = true;
                            try {
                                await entry.context.close();
                            } catch {}
                        }
                    }
                    await flushVideoHandles(capturedVideos);
                    const res = await origBrowserClose(...closeArgs);
                    try {
                        fs.rmSync(tmpVideoDir, { recursive: true, force: true });
                    } catch {}
                    return res;
                };

                return browser;
            };
        },
    });

    return { ...pw, chromium: wrappedChromium };
}

export async function loadPlaywright() {
    const candidates = [
        process.env.UAT_PLAYWRIGHT_PATH,
        path.join(PROJECT_PATH, 'public/diego-music-store/node_modules/playwright/index.mjs'),
        path.join(process.cwd(), 'node_modules/playwright/index.mjs'),
    ].filter(Boolean);

    for (const cand of candidates) {
        if (fs.existsSync(cand)) {
            const pw = await import(pathToFileURL(cand).href);
            return wrapPlaywrightWithAutoVideo(pw);
        }
    }
    const pw = await import('playwright');
    return wrapPlaywrightWithAutoVideo(pw);
}

export function runLaravelPhp(phpCode) {
    const { container, workdir } = resolveDockerTarget();
    const wrapped = `
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
${phpCode}
`;
    const out = execFileSync(
        'docker',
        ['exec', '-i', '-w', workdir, container, 'php'],
        {
            input: `<?php\n${wrapped}\n`,
            encoding: 'utf-8',
            maxBuffer: 8 * 1024 * 1024,
        }
    );
    const lines = out.trim().split('\n').filter(Boolean);
    const lastLine = lines[lines.length - 1] || '{}';
    try {
        return JSON.parse(lastLine);
    } catch {
        throw new Error(`Laravel PHP non-JSON output:\n${out.slice(0, 800)}`);
    }
}

export function setupTempOwner(branchIndex = 0) {
    return runLaravelPhp(`
$email = ${JSON.stringify(UAT_EMAIL)};
$password = ${JSON.stringify(UAT_PASSWORD)};
$branches = \\App\\Models\\Branch::orderBy('id')->get();
if ($branches->isEmpty()) throw new \\RuntimeException('No branches found');
$branch = $branches->get(${Number(branchIndex)}) ?? $branches->first();

$user = \\App\\Models\\User::updateOrCreate(
    ['email' => $email],
    [
        'name' => 'UAT Runner Tester',
        'password' => \\Illuminate\\Support\\Facades\\Hash::make($password),
        'branch_id' => $branch->id,
    ]
);
if (method_exists($user, 'syncRoles')) {
    $ownerRole = \\Spatie\\Permission\\Models\\Role::where('name', 'owner')->first();
    if ($ownerRole) $user->syncRoles([$ownerRole->name]);
}
if (method_exists($user, 'branches')) {
    $user->branches()->sync($branches->pluck('id')->all());
}

echo json_encode([
    'user_id' => (int) $user->id,
    'branch_id' => (int) $branch->id,
    'branch_name' => (string) $branch->name,
    'branches' => $branches->map(fn ($b) => ['id' => (int) $b->id, 'name' => (string) $b->name])->values()->all(),
]);
`);
}

export function removeTempOwner() {
    return runLaravelPhp(`
$email = ${JSON.stringify(UAT_EMAIL)};
$u = \\App\\Models\\User::where('email', $email)->first();
if ($u) {
    $fallback = \\App\\Models\\User::where('id', '!=', $u->id)->orderBy('id')->first();
    if ($fallback) {
        $tables = [
            ['cash_sessions', ['user_id', 'closed_by']],
            ['cash_transactions', ['created_by', 'posted_by']],
            ['journal_entries', ['created_by', 'posted_by']],
            ['purchase_transactions', ['created_by', 'updated_by']],
            ['sales', ['user_id', 'created_by', 'sales_employee_id']],
            ['sales_quotations', ['user_id', 'created_by']],
            ['stock_transfers', ['created_by', 'sent_by', 'received_by', 'approved_by']],
            ['employee_tasks', ['owner_id', 'created_by', 'assigned_by']],
        ];
        foreach ($tables as [$tbl, $cols]) {
            if (!\\Illuminate\\Support\\Facades\\Schema::hasTable($tbl)) continue;
            foreach ($cols as $col) {
                if (\\Illuminate\\Support\\Facades\\Schema::hasColumn($tbl, $col)) {
                    \\Illuminate\\Support\\Facades\\DB::table($tbl)->where($col, $u->id)->update([$col => $fallback->id]);
                }
            }
        }
    }
    if (method_exists($u, 'branches')) $u->branches()->detach();
    \\Illuminate\\Support\\Facades\\DB::table('notifications')->where('notifiable_id', $u->id)->delete();
    $u->delete();
}
echo json_encode(['removed' => (bool) $u]);
`);
}

export async function loginFrontOffice(page, baseUrl = BASE_URL) {
    await page.goto(`${baseUrl}/pos/login`, { waitUntil: 'networkidle' });
    await page.locator('input[wire\\:model\\.defer="email"], input[type="email"], input[type="text"]').first().fill(UAT_EMAIL);
    await page.locator('input[wire\\:model\\.defer="password"], input[type="password"]').first().fill(UAT_PASSWORD);
    await page.locator('button[type="submit"]').first().click();
    await page.waitForTimeout(1200);
    if (page.url().includes('/pos/login')) {
        const branchSubmit = page.locator('button[type="submit"]').first();
        if (await branchSubmit.isVisible().catch(() => false)) {
            await Promise.all([
                page.waitForURL((url) => !url.pathname.includes('/pos/login'), { timeout: 15000 }),
                branchSubmit.click(),
            ]);
        }
    }
    if (page.url().includes('/pos/login')) {
        throw new Error(`FO login failed, still at ${page.url()}`);
    }
    await page.keyboard.press('Escape');
    await page.waitForTimeout(250);
    return page.url();
}

export async function loginBackOffice(page, baseUrl = BASE_URL) {
    await page.goto(`${baseUrl}/backoffice/login`, { waitUntil: 'networkidle' });
    if (!page.url().includes('/backoffice/login')) {
        return page.url();
    }
    const emailInput = page.locator('input[type="email"], input#data\\.email, input[wire\\:model*="email"]').first();
    await emailInput.waitFor({ state: 'visible', timeout: 10000 });
    await emailInput.fill(UAT_EMAIL);
    await page.locator('input[type="password"], input#data\\.password, input[wire\\:model*="password"]').first().fill(UAT_PASSWORD);
    await Promise.all([
        page.waitForURL((url) => !url.pathname.includes('/backoffice/login'), { timeout: 15000 }),
        page.locator('button[type="submit"]').first().click(),
    ]);
    await page.waitForLoadState('networkidle');
    return page.url();
}

export function createUatReporter({ taskId, title, summary, retentionPolicy = 'keep_and_delete' }) {
    const evidenceDir = process.env.UAT_EVIDENCE_DIR || path.join(PROJECT_PATH, '.cgc', 'uat-evidence');
    const reportPath = process.env.UAT_REPORT_PATH || path.join(evidenceDir, `${taskId}.json`);
    const cleanupMode = process.env.UAT_CLEANUP === '1';
    fs.mkdirSync(evidenceDir, { recursive: true });

    const startedAt = Date.now();
    const steps = [];
    const dbCoaChecks = [];
    const keptRecords = [];
    const deletedRecords = [];
    const screenshots = [];
    const videos = [];
    const consoleErrors = [];
    const pageErrors = [];
    const httpErrors = [];

    const reporter = {
        taskId,
        evidenceDir,
        reportPath,
        cleanupMode,
        consoleErrors,
        pageErrors,
        httpErrors,
        keptRecords,
        deletedRecords,
        videos,
        attachPageListeners(page) {
            page.on('console', (msg) => {
                if (msg.type() === 'error') consoleErrors.push(msg.text());
            });
            page.on('pageerror', (err) => pageErrors.push(err.message));
            page.on('response', (res) => {
                if (res.status() >= 500) httpErrors.push(`${res.status()} ${res.url()}`);
            });
        },
        step(phase, name, ok, detail = '', durationMs = 0, screenshot = '') {
            steps.push({
                id: `step-${steps.length + 1}`,
                phase,
                name,
                status: ok ? 'passed' : 'failed',
                detail,
                duration_ms: durationMs,
                ...(screenshot ? { screenshot } : {}),
            });
            console.log(`[${ok ? 'PASS' : 'FAIL'}] (${phase}) ${name}${detail ? ' — ' + detail : ''}`);
            if (!ok) throw new Error(`UAT step failed: ${name} (${detail})`);
        },
        coa(check) {
            dbCoaChecks.push(check);
            console.log(`[${check.status === 'passed' ? 'PASS' : 'FAIL'}] (COA/DB) ${check.label} — ${check.detail || ''}`);
            if (check.status !== 'passed') {
                throw new Error(`COA/DB check failed: ${check.label} (${check.detail || ''})`);
            }
        },
        async shot(page, filename, label) {
            const fullPath = path.join(evidenceDir, filename);
            await page.screenshot({ path: fullPath });
            screenshots.push({ filename, label });
            return filename;
        },
        zeroErrorGate() {
            const ok = consoleErrors.length === 0 && pageErrors.length === 0 && httpErrors.length === 0;
            this.step(
                'coa_verify',
                'Zero console.error, pageerror & HTTP 5xx',
                ok,
                `console=${consoleErrors.length}, page=${pageErrors.length}, http5xx=${httpErrors.length}`
            );
        },
        write(status) {
            const passedCount = steps.filter((s) => s.status === 'passed').length;
            const failedCount = steps.filter((s) => s.status === 'failed').length;
            const report = {
                task_id: taskId,
                title,
                summary,
                status,
                ran_at: new Date().toISOString(),
                duration_ms: Date.now() - startedAt,
                base_url: BASE_URL,
                retention_policy: retentionPolicy,
                cleanup_mode: cleanupMode,
                passed_count: passedCount,
                failed_count: failedCount,
                total_count: steps.length,
                steps,
                db_coa_checks: dbCoaChecks,
                kept_records: keptRecords,
                deleted_records: deletedRecords,
                screenshots,
                videos,
                console_errors: consoleErrors,
                page_errors: pageErrors,
                http_errors: httpErrors,
            };
            fs.writeFileSync(reportPath, JSON.stringify(report, null, 2), 'utf-8');
            return report;
        },
    };
    _activeReporter = reporter;
    return reporter;
}
