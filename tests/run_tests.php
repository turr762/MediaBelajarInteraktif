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

function assertTrue(bool $cond, string $message): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function assertSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL: {$message}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

// 1. Curriculum integrity checks (Parts I - VIII)
$registry = new CurriculumRegistry(dirname(__DIR__) . '/data');
$tracks = $registry->getTracks();
assertTrue(count($tracks) >= 2, 'Tracks registry should include python and extensible future tracks');

$py = $registry->getTrackCurriculum('python');
assertTrue($py !== null && count($py['parts']) === 8, 'Python curriculum must cover Parts I to VIII');
assertTrue($registry->getTrackCurriculum('../etc/passwd') === null, 'Path traversal track ID must be rejected');

$foundLesson = $registry->findLesson('python', 'p4-args-gotchas');
assertTrue($foundLesson !== null, 'Lesson p4-args-gotchas should exist');
assertTrue(!empty($foundLesson['lesson']['gotcha']['body']), 'Lesson must include gotcha');
assertTrue(count($foundLesson['lesson']['exercise']['tests']) >= 2, 'Lesson must include executable tests');

// 2. Security helpers: XSS escaping, CSRF, Rate Limit
$escaped = Security::esc('<script>alert("xss")</script>');
assertTrue(!str_contains($escaped, '<script>'), 'XSS escaping must encode script tags');

$_SESSION = [];
$token = Security::getCsrfToken();
assertTrue(strlen($token) === 64, 'CSRF token must be 64 hex chars');
assertTrue(Security::verifyCsrfToken($token), 'Valid CSRF token should pass');
assertTrue(!Security::verifyCsrfToken('invalid-token'), 'Invalid CSRF token should fail');

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$r1 = Security::checkRateLimit('hint_test', 2, 60, 1000);
$r2 = Security::checkRateLimit('hint_test', 2, 60, 1010);
$r3 = Security::checkRateLimit('hint_test', 2, 60, 1020);
$r4 = Security::checkRateLimit('hint_test', 2, 60, 1065);
assertTrue($r1['allowed'] === true && $r1['remaining'] === 1, 'First request allowed');
assertTrue($r2['allowed'] === true && $r2['remaining'] === 0, 'Second request allowed');
assertTrue($r3['allowed'] === false && $r3['retry_after'] === 40, 'Third request within window blocked with retry_after=40');
assertTrue($r4['allowed'] === true, 'Request after window slides forward should be allowed');

// 3. HintService with mocked HTTP transport targeting gemini-3.5-flash-lite
$serviceNoKey = new HintService('', 'gemini-3.5-flash-lite');
$resNoKey = $serviceNoKey->requestHint($foundLesson, 'def f(): pass', '', 1);
assertSame(false, $resNoKey['ok'], 'Missing API key must return ok=false');
assertSame(503, $resNoKey['status'], 'Missing API key must return 503');

$capturedEndpoint = '';
$capturedPayload = [];
$mockTransport = static function (string $url, array $payload, string $apiKey) use (&$capturedEndpoint, &$capturedPayload): array {
    $capturedEndpoint = $url;
    $capturedPayload = $payload;
    assertSame('secret-test-key', $apiKey, 'API key passed via header transport');
    return [
        'status' => 200,
        'error' => null,
        'body' => json_encode([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Coba periksa nilai default parameter kedua pada baris 1.'],
                        ],
                    ],
                ],
            ],
        ]),
    ];
};

$serviceMocked = new HintService('secret-test-key', 'gemini-3.5-flash-lite', $mockTransport);
$resMocked = $serviceMocked->requestHint($foundLesson, "def masukkan_antrean(nama, antrean=[]):\n    return antrean", 'AssertionError', 2);
assertSame(true, $resMocked['ok'], 'Mocked Gemini hint should succeed');
assertTrue(str_contains($capturedEndpoint, 'gemini-3.5-flash-lite:generateContent'), 'Endpoint must target gemini-3.5-flash-lite');
assertSame(2, $resMocked['level'], 'Attempt level should be returned');
assertTrue(str_contains($capturedPayload['systemInstruction']['parts'][0]['text'], 'JANGAN PERNAH memberikan solusi kode lengkap'), 'System prompt must forbid full solution');

echo "ALL_PHP_TESTS_PASSED\n";
