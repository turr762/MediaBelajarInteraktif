<?php
declare(strict_types=1);

require_once __DIR__ . '/src/Config.php';
require_once __DIR__ . '/src/Security.php';
require_once __DIR__ . '/src/CurriculumRegistry.php';

use MediaBelajar\Config;
use MediaBelajar\CurriculumRegistry;
use MediaBelajar\Security;

Config::load(__DIR__);
Security::startSession();
Security::applyPageHeaders();

$csrfToken = Security::getCsrfToken();
$registry = new CurriculumRegistry(__DIR__ . '/data');
$tracks = $registry->getTracks();

$requestedTrack = isset($_GET['track']) && is_string($_GET['track']) ? $_GET['track'] : 'python';
$curriculum = $registry->getTrackCurriculum($requestedTrack) ?? $registry->getTrackCurriculum('python');
$activeTrackId = $curriculum['track_id'] ?? 'python';
$aiConfigured = Config::get('API_GEMINI_KEY', '') !== '';
$aiModel = Config::get('GEMINI_MODEL', 'gemini-3.5-flash-lite');

$bootstrapData = [
    'csrfToken' => $csrfToken,
    'activeTrackId' => $activeTrackId,
    'tracks' => $tracks,
    'curriculum' => $curriculum,
    'aiConfigured' => $aiConfigured,
    'aiModel' => $aiModel,
];

$bootstrapJson = json_encode(
    $bootstrapData,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KodeRasa | Laboratorium Python SMK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('koderasa_theme');
                if (saved === 'light' || saved === 'dark') {
                    document.documentElement.setAttribute('data-theme', saved);
                }
            } catch (e) {}
        })();
    </script>
</head>
<body>
    <a class="skip-link" href="#main-workspace">Lewati ke ruang kerja</a>

    <header class="topbar" role="banner">
        <div class="topbar-left">
            <button
                type="button"
                id="btn-syllabus-toggle"
                class="btn btn-ghost btn-icon-label"
                aria-expanded="false"
                aria-controls="syllabus-drawer"
            >
                <span class="hamburger-bars" aria-hidden="true"><span></span><span></span></span>
                <span>Daftar Bab</span>
            </button>

            <div class="brand">
                <span class="brand-mark" aria-hidden="true">&gt;_</span>
                <div class="brand-text">
                    <span class="brand-name">KodeRasa</span>
                    <span class="brand-sub">Lab Python SMK</span>
                </div>
            </div>

            <div class="track-picker">
                <label for="track-select" class="sr-only">Pilih Jalur Belajar</label>
                <select id="track-select" class="select-control" aria-label="Jalur pembelajaran">
                    <?php foreach ($tracks as $track): ?>
                        <?php
                            $tid = (string) ($track['id'] ?? '');
                            $tname = (string) ($track['name'] ?? $tid);
                            $isSoon = (($track['status'] ?? '') !== 'active');
                        ?>
                        <option
                            value="<?= Security::esc($tid) ?>"
                            <?= $tid === $activeTrackId ? 'selected' : '' ?>
                            <?= $isSoon ? 'disabled' : '' ?>
                        >
                            <?= Security::esc($tname) ?><?= $isSoon ? ' (Segera Hadir)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="topbar-center">
            <div class="progress-readout" aria-live="polite">
                <span id="progress-label" class="progress-label">0 / 0 materi selesai</span>
                <div class="progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="progress-bar-wrap">
                    <div class="progress-fill" id="progress-fill"></div>
                </div>
            </div>
        </div>

        <div class="topbar-right">
            <div id="pyodide-status" class="runtime-pill" data-state="loading" role="status" aria-live="polite">
                <span class="status-dot" aria-hidden="true"></span>
                <span id="pyodide-status-text">Memuat Pyodide...</span>
            </div>

            <button
                type="button"
                id="btn-theme-toggle"
                class="btn btn-ghost"
                aria-label="Ubah tema terang atau gelap"
                title="Ganti tema tampilan"
            >
                <span id="theme-toggle-text">Mode Terang</span>
            </button>
        </div>
    </header>

    <div id="drawer-backdrop" class="drawer-backdrop" hidden></div>

    <aside id="syllabus-drawer" class="syllabus-drawer" aria-label="Silabus Kurikulum Python" aria-hidden="true">
        <div class="drawer-header">
            <div>
                <p class="drawer-kicker">Kurikulum Bottom-Up</p>
                <h2 class="drawer-title">Learning Python (4th Ed.)</h2>
            </div>
            <button type="button" id="btn-syllabus-close" class="btn btn-ghost" aria-label="Tutup daftar bab">Tutup</button>
        </div>
        <nav class="syllabus-nav" id="syllabus-list" aria-label="Daftar Bab dan Pelajaran"></nav>
    </aside>

    <main id="main-workspace" class="workspace-grid">
        <!-- Panel Kiri: Materi, Gotcha, Kuis, Instruksi Latihan -->
        <section class="pane pane-lesson" aria-label="Materi dan Latihan">
            <div class="lesson-meta-bar">
                <span id="part-badge" class="part-tag">Part I</span>
                <span id="lesson-duration" class="duration-tag">8 menit</span>
                <span id="lesson-pass-badge" class="pass-tag" data-passed="false">Belum Lulus</span>
            </div>

            <div class="lesson-scroll" id="lesson-scroll">
                <article class="lesson-article" id="lesson-article">
                    <h1 id="lesson-title" class="lesson-title">Memuat materi...</h1>
                    <p id="lesson-summary" class="lesson-lead"></p>

                    <div id="lesson-body" class="lesson-body"></div>

                    <div class="code-sample-block">
                        <div class="block-header">
                            <span>Contoh Konsep</span>
                            <button type="button" id="btn-load-example" class="btn-link">Salin ke Editor</button>
                        </div>
                        <pre class="code-sample"><code id="lesson-code-example"></code></pre>
                    </div>

                    <aside class="gotcha-callout" id="gotcha-callout">
                        <h2 id="gotcha-title" class="gotcha-title">Catatan Praktis</h2>
                        <p id="gotcha-body" class="gotcha-body"></p>
                    </aside>

                    <section class="quiz-box" aria-labelledby="quiz-heading">
                        <h2 id="quiz-heading" class="section-subhead">Cek Pemahaman Singkat</h2>
                        <p id="quiz-question" class="quiz-question"></p>
                        <div id="quiz-options" class="quiz-options" role="radiogroup" aria-labelledby="quiz-question"></div>
                        <p id="quiz-feedback" class="quiz-feedback" hidden aria-live="polite"></p>
                    </section>

                    <section class="exercise-box" aria-labelledby="exercise-heading">
                        <div class="exercise-head">
                            <h2 id="exercise-heading" class="section-subhead">Misi Praktik</h2>
                            <span id="exercise-tier-label" class="tier-label">Uji Otomatis</span>
                        </div>
                        <p id="exercise-prompt" class="exercise-prompt"></p>

                        <div class="hint-toolbar">
                            <button type="button" id="btn-local-hint" class="btn btn-secondary">
                                Petunjuk Bertahap (<span id="local-hint-step">0/3</span>)
                            </button>
                            <button type="button" id="btn-ai-hint" class="btn btn-accent">
                                Minta Petunjuk AI
                            </button>
                        </div>

                        <div id="hint-panel" class="hint-panel" hidden aria-live="polite">
                            <div class="hint-panel-head">
                                <span id="hint-source-label">Petunjuk</span>
                                <button type="button" id="btn-hint-close" class="btn-link">Sembunyikan</button>
                            </div>
                            <p id="hint-text" class="hint-text"></p>
                        </div>
                    </section>
                </article>
            </div>

            <footer class="lesson-footer-nav">
                <button type="button" id="btn-prev-lesson" class="btn btn-ghost">Sebelumnya</button>
                <span id="lesson-counter" class="lesson-counter">1 / 1</span>
                <button type="button" id="btn-next-lesson" class="btn btn-primary">Berikutnya</button>
            </footer>
        </section>

        <!-- Panel Kanan: Code Editor, Toolbar, Output Konsol, Penjelas Error, Uji Kasus -->
        <section class="pane pane-editor" aria-label="Editor Kode dan Konsol Eksekusi">
            <div class="editor-toolbar">
                <div class="editor-file-tab">
                    <span class="file-dot" aria-hidden="true"></span>
                    <span>latihan.py</span>
                    <span id="error-line-pill" class="error-line-pill" hidden>Baris bermasalah: -</span>
                </div>
                <div class="editor-actions">
                    <button type="button" id="btn-reset-code" class="btn btn-ghost">Reset Kode</button>
                    <button type="button" id="btn-run-code" class="btn btn-secondary">Jalankan</button>
                    <button type="button" id="btn-test-code" class="btn btn-primary">Uji Jawaban</button>
                </div>
            </div>

            <div class="code-editor-shell" id="code-editor-shell">
                <div class="line-gutter" id="line-gutter" aria-hidden="true"></div>
                <div class="editor-surface">
                    <div class="line-highlight-layer" id="line-highlight-layer" aria-hidden="true"></div>
                    <label for="code-editor" class="sr-only">Editor kode Python</label>
                    <textarea
                        id="code-editor"
                        class="code-textarea"
                        spellcheck="false"
                        autocapitalize="off"
                        autocomplete="off"
                        autocorrect="off"
                        wrap="off"
                    ></textarea>
                </div>
            </div>

            <div class="console-split">
                <div class="console-pane">
                    <div class="console-head">
                        <span>Output Terminal (stdout)</span>
                        <button type="button" id="btn-clear-output" class="btn-link">Bersihkan</button>
                    </div>
                    <pre id="console-output" class="console-output" aria-live="polite" data-state="empty">Tekan "Jalankan" atau Ctrl+Enter untuk mengeksekusi kode di browser via Pyodide.</pre>
                </div>

                <div class="feedback-pane">
                    <div class="console-head">
                        <span>Hasil Uji &amp; Diagnosis Error</span>
                        <span id="test-summary-chip" class="test-summary-chip" data-state="idle">Siap diuji</span>
                    </div>

                    <div id="error-explainer-card" class="error-explainer-card" hidden aria-live="assertive">
                        <div class="error-explainer-top">
                            <strong id="error-type-badge" class="error-type-badge">Error</strong>
                            <span id="error-line-ref" class="error-line-ref"></span>
                        </div>
                        <p id="error-indo-summary" class="error-indo-summary"></p>
                        <p id="error-indo-fix" class="error-indo-fix"></p>
                        <details class="error-raw-details">
                            <summary>Lihat traceback asli Python</summary>
                            <pre id="error-raw-trace" class="error-raw-trace"></pre>
                        </details>
                    </div>

                    <ul id="test-results-list" class="test-results-list" aria-live="polite">
                        <li class="test-item-empty">Belum ada pengujian dijalankan pada materi ini.</li>
                    </ul>
                </div>
            </div>
        </section>
    </main>

    <script id="app-bootstrap" type="application/json"><?= $bootstrapJson ?></script>
    <script src="assets/js/error-explainer.js" defer></script>
    <script src="assets/js/pyodide-runner.js" defer></script>
    <script src="assets/js/app.js" defer></script>
</body>
</html>
