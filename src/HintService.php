<?php
declare(strict_types=1);

namespace MediaBelajar;

final class HintService
{
    private string $apiKey;
    private string $model;
    private $httpTransport;

    /**
     * @param callable|null $httpTransport Optional test double: fn(string $url, array $payload): array{status:int, body:string, error:?string}
     */
    public function __construct(?string $apiKey = null, ?string $model = null, ?callable $httpTransport = null)
    {
        $this->apiKey = $apiKey ?? Config::get('API_GEMINI_KEY', '');
        $this->model = $model ?? Config::get('GEMINI_MODEL', 'gemini-3.5-flash-lite');
        $this->httpTransport = $httpTransport;
    }

    public function requestHint(array $lessonContext, string $studentCode, string $errorText, int $attemptLevel = 1): array
    {
        if ($this->apiKey === '') {
            return [
                'ok' => false,
                'status' => 503,
                'error' => 'Layanan Petunjuk AI belum dikonfigurasi oleh admin sekolah (API_GEMINI_KEY kosong). Gunakan petunjuk bertahap dan Penjelas Error otomatis terlebih dahulu.',
            ];
        }

        $lesson = $lessonContext['lesson'] ?? [];
        $title = (string) ($lesson['title'] ?? 'Latihan Python');
        $goal = (string) ($lesson['exercise']['prompt'] ?? '');
        $expectedConcept = (string) ($lesson['concept_summary'] ?? '');
        $level = max(1, min(3, $attemptLevel));

        $systemInstruction = implode("\n", [
            'Kamu adalah guru pembimbing pemrograman Python untuk siswa SMK/SMA di Indonesia.',
            'Gaya bahasa: ramah, ringkas, langsung ke inti, Bahasa Indonesia yang jelas dan alami.',
            'ATURAN KETAT:',
            '1. JANGAN PERNAH memberikan solusi kode lengkap atau jawaban final yang tinggal salin-tempel.',
            '2. Arahkan siswa memeriksa konsep inti atau nomor baris tertentu pada kodenya.',
            '3. Gunakan pendekatan Socratic (pertanyaan pemandu atau potongan sintaks kecil max 1 baris contoh abstrak jika level >= 2).',
            '4. Level petunjuk saat ini adalah ' . $level . ' dari 3 (1 = arah konsep, 2 = fokus bagian/baris yang keliru, 3 = petunjuk teknis spesifik tanpa membocorkan jawaban final).',
            '5. Jangan gunakan karakter em-dash. Gunakan koma, titik, atau titik dua.',
            '6. Maksimal 4 kalimat pendek agar mudah dibaca siswa.',
        ]);

        $userPrompt = implode("\n\n", [
            "Materi: {$title}",
            "Konsep Inti: {$expectedConcept}",
            "Instruksi Soal: {$goal}",
            "Kode Siswa Saat Ini:\n```python\n{$studentCode}\n```",
            "Output/Error Terakhir:\n" . ($errorText !== '' ? $errorText : '(Belum ada error runtime, mungkin logika atau output belum sesuai target uji)'),
            "Berikan petunjuk level {$level} untuk membantu siswa menemukan kesalahannya sendiri.",
        ]);

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $userPrompt]],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.35,
                'maxOutputTokens' => 260,
            ],
        ];

        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            rawurlencode($this->model)
        );

        $response = $this->httpTransport !== null
            ? ($this->httpTransport)($endpoint, $payload, $this->apiKey)
            : $this->sendHttpRequest($endpoint, $payload, $this->apiKey);

        if (!empty($response['error'])) {
            return [
                'ok' => false,
                'status' => 502,
                'error' => 'Gagal menghubungi layanan AI. Periksa koneksi server atau coba lagi sebentar.',
            ];
        }

        $status = (int) ($response['status'] ?? 500);
        $decoded = json_decode((string) ($response['body'] ?? ''), true);

        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            $apiMsg = is_array($decoded) && isset($decoded['error']['message'])
                ? (string) $decoded['error']['message']
                : 'Respons AI tidak valid.';
            return [
                'ok' => false,
                'status' => $status >= 400 ? $status : 502,
                'error' => 'Layanan AI mengembalikan kesalahan: ' . $apiMsg,
            ];
        }

        $hintText = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $hintText = trim((string) $hintText);

        if ($hintText === '') {
            return [
                'ok' => false,
                'status' => 502,
                'error' => 'AI tidak menghasilkan petunjuk. Coba tekan tombol lagi.',
            ];
        }

        return [
            'ok' => true,
            'status' => 200,
            'hint' => $hintText,
            'model' => $this->model,
            'level' => $level,
        ];
    }

    private function sendHttpRequest(string $url, array $payload, string $apiKey): array
    {
        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($jsonBody === false) {
            return ['status' => 500, 'body' => '', 'error' => 'JSON encode error'];
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                return ['status' => 500, 'body' => '', 'error' => 'cURL init failed'];
            }
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $jsonBody,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 18,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'x-goog-api-key: ' . $apiKey,
                ],
            ]);
            $body = curl_exec($ch);
            $err = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return [
                'status' => $status,
                'body' => is_string($body) ? $body : '',
                'error' => $err !== '' ? $err : null,
            ];
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nx-goog-api-key: {$apiKey}\r\n",
                'content' => $jsonBody,
                'timeout' => 18,
                'ignore_errors' => true,
            ],
        ]);

        $body = @file_get_contents($url, false, $context);
        $status = 500;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $hdr) {
                if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $hdr, $m)) {
                    $status = (int) $m[1];
                }
            }
        }

        return [
            'status' => $status,
            'body' => is_string($body) ? $body : '',
            'error' => $body === false ? 'Stream request failed' : null,
        ];
    }
}
