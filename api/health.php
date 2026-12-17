<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Security.php';

\MediaBelajar\Security::applyApiHeaders();
http_response_code(200);
echo json_encode(['ok' => true, 'status' => 'healthy'], JSON_UNESCAPED_UNICODE);
