<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Config.php';
require_once dirname(__DIR__) . '/src/Security.php';
require_once dirname(__DIR__) . '/src/CurriculumRegistry.php';
require_once dirname(__DIR__) . '/src/HintService.php';

use MediaBelajar\Config;
use MediaBelajar\CurriculumRegistry;
use MediaBelajar\HintService;
use MediaBelajar\Security;

Config::load(dirname(__DIR__));
Security::startSession();
Security::applyApiHeaders();

function jsonOut(int $statusCode, array $data): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonOut(405, [
        'ok' => false,
        'error' => 'Metode tidak diizinkan. Gunakan POST.',
    ]);
}

$rawBody = file_get_contents('php://input');
if ($rawBody === false || strlen($rawBody) > 16384) {
    jsonOut(413, [
        'ok' => false,
        'error' => 'Ukuran data terlalu besar (maksimal 16 KB).',
    ]);
}

$input = json_decode($rawBody, true);
if (!is_array($input)) {
    jsonOut(400, [
        'ok' => false,
        'error' => 'Format JSON tidak valid.',
    ]);
}

$csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
$csrfBody = isset($input['csrf_token']) && is_string($input['csrf_token']) ? $input['csrf_token'] : null;
if (!Security::verifyCsrfToken($csrfHeader ?? $csrfBody)) {
    jsonOut(403, [
        'ok' => false,
        'error' => 'Token keamanan (CSRF) tidak valid atau kedaluwarsa. Muat ulang halaman.',
    ]);
}

$maxReq = Config::getInt('HINT_RATE_LIMIT_MAX', 8);
$windowSec = Config::getInt('HINT_RATE_LIMIT_WINDOW', 60);
$rate = Security::checkRateLimit('ai_hint', $maxReq, $windowSec);
if (!$rate['allowed']) {
    header('Retry-After: ' . $rate['retry_after']);
    jsonOut(429, [
        'ok' => false,
        'error' => "Permintaan petunjuk AI terlalu cepat. Tunggu {$rate['retry_after']} detik sebelum mencoba lagi.",
        'retry_after' => $rate['retry_after'],
    ]);
}

$trackId = isset($input['track_id']) && is_string($input['track_id']) ? trim($input['track_id']) : 'python';
$lessonId = isset($input['lesson_id']) && is_string($input['lesson_id']) ? trim($input['lesson_id']) : '';
$studentCode = isset($input['code']) && is_string($input['code']) ? $input['code'] : '';
$errorText = isset($input['error']) && is_string($input['error']) ? $input['error'] : '';
$attemptLevel = isset($input['level']) && is_numeric($input['level']) ? (int) $input['level'] : 1;

if ($lessonId === '' || !preg_match('/^[a-z0-9_-]{2,48}$/', $lessonId)) {
    jsonOut(400, [
        'ok' => false,
        'error' => 'ID pelajaran tidak valid.',
    ]);
}

if (mb_strlen($studentCode, 'UTF-8') > 6000) {
    jsonOut(400, [
        'ok' => false,
        'error' => 'Kode terlalu panjang (maksimal 6.000 karakter).',
    ]);
}

if (mb_strlen($errorText, 'UTF-8') > 2000) {
    $errorText = mb_substr($errorText, 0, 2000, 'UTF-8');
}

$registry = new CurriculumRegistry();
$lessonContext = $registry->findLesson($trackId, $lessonId);
if ($lessonContext === null) {
    jsonOut(404, [
        'ok' => false,
        'error' => 'Pelajaran tidak ditemukan di kurikulum.',
    ]);
}

$service = new HintService();
$result = $service->requestHint($lessonContext, $studentCode, $errorText, $attemptLevel);

if (!$result['ok']) {
    jsonOut((int) ($result['status'] ?? 502), [
        'ok' => false,
        'error' => $result['error'],
    ]);
}

jsonOut(200, [
    'ok' => true,
    'hint' => $result['hint'],
    'model' => $result['model'],
    'level' => $result['level'],
    'remaining_quota' => $rate['remaining'],
]);
