<?php
// php probe.php <port>: опрос без внешних утилит
$b = 'http://127.0.0.1:' . ($argv[1] ?? 8080);
foreach (['/health', '/hello/ann', '/events', '/nope'] as $p) {
    $body = @file_get_contents($b . $p, false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 3]]));
    echo $http_response_header[0] ?? 'NO RESPONSE', ' ', $p, ' ', str_replace("\n", '\n', (string) $body), "\n";
}
