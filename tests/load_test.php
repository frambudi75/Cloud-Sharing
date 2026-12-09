<?php
declare(strict_types=1);

/**
 * Load Test & WAF Stress Test — Cloud Sharing
 * Menggunakan curl_multi bawaan PHP (tanpa dependensi eksternal) untuk menguji:
 *   1. Beban konkuren halaman /login
 *   2. Beban konkuren upload chunk biner berisi pola raw binary (memastikan tidak ada 403 ModSecurity)
 *   3. Beban konkuren aset statis (drive.js)
 *
 * Pemakaian:
 *   php tests/load_test.php [base_url] [concurrency]
 */

$baseUrl = rtrim($argv[1] ?? 'https://cloud.frambudi.my.id', '/');
$concurrency = max(1, min(50, (int) ($argv[2] ?? 15)));

if (!function_exists('curl_multi_init')) {
    fwrite(STDERR, "Ekstensi PHP curl diperlukan untuk menjalankan load test.\n");
    exit(1);
}

function runBatch(string $label, int $totalRequests, int $concurrency, callable $handleFactory): array
{
    echo "\n--- {$label} ({$totalRequests} req, concurrency {$concurrency}) ---\n";
    $mh = curl_multi_init();
    $activeHandles = [];
    $latenciesMs = [];
    $statusCounts = [];
    $curlErrors = 0;

    $sent = 0;
    $completed = 0;
    $tStart = microtime(true);

    $enqueue = function () use (&$sent, $totalRequests, $mh, &$activeHandles, $handleFactory) {
        if ($sent >= $totalRequests) {
            return;
        }
        $ch = $handleFactory($sent);
        $sent++;
        curl_multi_add_handle($mh, $ch);
        $activeHandles[(int) $ch] = ['ch' => $ch, 'start' => microtime(true)];
    };

    for ($i = 0; $i < min($concurrency, $totalRequests); $i++) {
        $enqueue();
    }

    do {
        do {
            $mrc = curl_multi_exec($mh, $running);
        } while ($mrc === CURLM_CALL_MULTI_PERFORM);

        while ($info = curl_multi_info_read($mh)) {
            $ch = $info['handle'];
            $key = (int) $ch;
            $elapsed = (microtime(true) - ($activeHandles[$key]['start'] ?? microtime(true))) * 1000.0;
            $latenciesMs[] = $elapsed;

            if ($info['result'] !== CURLE_OK) {
                $curlErrors++;
            } else {
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $statusCounts[$code] = ($statusCounts[$code] ?? 0) + 1;
            }

            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
            unset($activeHandles[$key]);
            $completed++;
            $enqueue();
        }

        if ($running > 0) {
            curl_multi_select($mh, 0.2);
        }
    } while ($running > 0 || $completed < $totalRequests);

    curl_multi_close($mh);
    $totalSec = max(0.001, microtime(true) - $tStart);

    sort($latenciesMs);
    $count = count($latenciesMs);
    $avg = $count > 0 ? array_sum($latenciesMs) / $count : 0;
    $p95 = $count > 0 ? $latenciesMs[(int) floor(0.95 * ($count - 1))] : 0;
    $max = $count > 0 ? end($latenciesMs) : 0;
    $rps = $totalRequests / $totalSec;

    ksort($statusCounts);
    $statusSummary = [];
    foreach ($statusCounts as $code => $cnt) {
        $statusSummary[] = "HTTP {$code}: {$cnt}";
    }

    echo sprintf(
        "Waktu: %.2fs | RPS: %.1f req/s | Latency avg: %.0fms | p95: %.0fms | max: %.0fms\n",
        $totalSec,
        $rps,
        $avg,
        $p95,
        $max
    );
    echo "Status: " . implode(', ', $statusSummary) . " | cURL errors: {$curlErrors}\n";

    return [
        'statuses'    => $statusCounts,
        'curl_errors' => $curlErrors,
        'forbidden'   => $statusCounts[403] ?? 0,
        'server_err'  => array_sum(array_filter($statusCounts, fn($k) => $k >= 500, ARRAY_FILTER_USE_KEY)),
    ];
}

// Payload biner uji 512 KB yang sengaja menyertakan pola pemicu OWASP CRS 921110
$binaryPayloadFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cs_load_chunk_' . bin2hex(random_bytes(4)) . '.bin';
$triggerBytes = "PK\x03\x04test get\x0bsi\x1f\x95\x86\xf9/\x19mc\x22\x0e\x01\xe6\xe6,\x0a" . random_bytes(512 * 1024);
file_put_contents($binaryPayloadFile, $triggerBytes);

echo "=== Cloud Sharing Load Test ({$baseUrl}) ===";

$resLogin = runBatch('1. Login Page Concurrent Load', $concurrency * 3, $concurrency, function () use ($baseUrl) {
    $ch = curl_init("{$baseUrl}/login");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
    ]);
    return $ch;
});

$resChunk = runBatch('2. Binary Upload Chunk Concurrent Stress (Anti-403 Check)', max(10, $concurrency), min(10, $concurrency), function ($i) use ($baseUrl, $binaryPayloadFile) {
    $ch = curl_init("{$baseUrl}/?action=upload_chunk");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_POSTFIELDS     => [
            'csrf_token'   => 'load_test_token',
            'upload_id'    => 'up_loadtest_' . $i,
            'chunk_index'  => '0',
            'total_chunks' => '2',
            'filename'     => 'load_test.bin',
            'file'         => new CURLFile($binaryPayloadFile, 'application/octet-stream', 'load_test.bin'),
        ],
    ]);
    return $ch;
});

$resAsset = runBatch('3. Static JS Bundle Concurrent Load', $concurrency * 2, $concurrency, function () use ($baseUrl) {
    $ch = curl_init("{$baseUrl}/assets/js/drive.js?v=" . time());
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
    ]);
    return $ch;
});

@unlink($binaryPayloadFile);

$total403 = $resLogin['forbidden'] + $resChunk['forbidden'] + $resAsset['forbidden'];
$total5xx = $resLogin['server_err'] + $resChunk['server_err'] + $resAsset['server_err'];
$totalErr = $resLogin['curl_errors'] + $resChunk['curl_errors'] + $resAsset['curl_errors'];

echo "\n=== Kesimpulan Load Test ===\n";
echo "Total HTTP 403: {$total403} | Total HTTP 5xx: {$total5xx} | Total cURL Error: {$totalErr}\n";

exit(($total403 > 0 || $total5xx > 0 || $totalErr > 0) ? 1 : 0);
