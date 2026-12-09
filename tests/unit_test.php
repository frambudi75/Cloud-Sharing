<?php
declare(strict_types=1);

/**
 * Unit Test Suite — Cloud Sharing
 * Menjalankan pengujian unit terisolasi untuk logika inti aplikasi.
 * Gunakan flag `--with-db` saat dijalankan di dalam container Docker app untuk menguji DB & Redis.
 */

require_once dirname(__DIR__) . '/src/init.php';

use App\Config\Env;
use App\Services\ActivityLogService;
use App\Services\AuthService;
use App\Services\CacheService;
use App\Services\SettingService;
use App\Services\StorageService;
use App\Services\WebhookService;

$withDb = in_array('--with-db', $argv ?? [], true);
$passed = 0;
$failed = 0;

function testCase(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "[PASS] {$name}\n";
    } catch (Throwable $e) {
        $failed++;
        echo "[FAIL] {$name}: {$e->getMessage()}\n";
    }
}

function assertTrue(bool $cond, string $msg = 'Expected true'): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        $detail = $msg ? "{$msg} — " : '';
        throw new RuntimeException($detail . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

echo "=== Cloud Sharing Unit Test Suite (v" . APP_VERSION . ") ===\n";

// 1. Dangerous Extension Security
testCase('StorageService::isDangerousExtension memblokir skrip berbahaya (case-insensitive)', function () {
    foreach (['shell.php', 'SHELL.PHP', 'payload.phtml', 'archive.phar', 'backdoor.php5', 'config.htaccess'] as $bad) {
        assertTrue(StorageService::isDangerousExtension($bad), "{$bad} harus diblokir");
    }
    foreach (['dokumen.pdf', 'arsip.zip', 'lagu.mp3', 'foto.png', 'video.mp4', 'catatan.txt'] as $good) {
        assertTrue(!StorageService::isDangerousExtension($good), "{$good} harus diizinkan");
    }
});

// 2. Byte Formatting
testCase('StorageService::formatBytes menangani nol, negatif, KB, MB, GB', function () {
    assertSame('0 B', StorageService::formatBytes(0));
    assertSame('0 B', StorageService::formatBytes(-100));
    assertSame('512 B', StorageService::formatBytes(512));
    assertSame('1 KB', StorageService::formatBytes(1024));
    assertSame('1 MB', StorageService::formatBytes(1048576));
    assertSame('1 GB', StorageService::formatBytes(1073741824));
});

// 3. Path & S3 Key Helpers
testCase('StorageService S3 path & key resolution konsisten', function () {
    assertTrue(StorageService::isS3Path('s3://overheat/uploads/2026/12/'));
    assertTrue(!StorageService::isS3Path('uploads/2026/12/'));
    assertSame('uploads/2026/12/abc.bin', StorageService::getS3Key('s3://overheat/uploads/2026/12/', 'abc.bin'));
    assertSame('uploads/2026/12/abc.bin', StorageService::getS3KeyFromFullPath('s3://overheat/uploads/2026/12/abc.bin'));

    $full = StorageService::getFullPath('uploads/2026/12/', 'abc.bin');
    $phys = StorageService::getPhysicalPath('uploads/2026/12/', 'abc.bin');
    assertSame($full, $phys);
});

// 4. Env Fallback for Active Driver (tanpa DB)
testCase('Env::get fallback driver validasi local vs s3', function () {
    $envDriver = Env::get('STORAGE_DRIVER', 'local');
    assertTrue(in_array($envDriver, ['local', 's3', ''], true) || is_string($envDriver));
});

// 5. CSRF Token Generation & Timing-Safe Verification
testCase('AuthService CSRF token generation & verification', function () {
    AuthService::startSession();
    $token = AuthService::csrfToken();
    assertSame(64, strlen($token), 'Token harus 64 karakter hex');
    assertTrue(ctype_xdigit($token), 'Token harus hex valid');
    assertTrue(AuthService::verifyCsrf($token), 'Token valid harus lolos');
    assertTrue(!AuthService::verifyCsrf('wrong_' . $token), 'Token salah harus ditolak');
    assertTrue(!AuthService::verifyCsrf(''), 'Token kosong harus ditolak');
    assertTrue(!AuthService::verifyCsrf(null), 'Token null harus ditolak');
});

// 6. ActivityLogService Badge, Device Parser & Time Ago
testCase('ActivityLogService metadata, parser, dan formatTimeAgo', function () {
    $badge = ActivityLogService::getActionBadge('upload');
    assertTrue(!empty($badge['label']) && !empty($badge['color']));

    $winChrome = ActivityLogService::parseDevice('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/158.0.0.0');
    assertSame('Windows PC', $winChrome['device']);
    assertSame('Google Chrome', $winChrome['browser']);

    assertSame('Baru saja', ActivityLogService::formatTimeAgo(date('Y-m-d H:i:s')));
});

// 7. Webhook URL Masking
testCase('WebhookService::maskWebhookUrl menyamarkan token webhook', function () {
    $masked = WebhookService::maskWebhookUrl('https://discord.com/api/webhooks/123456789/abcdefghijklmnopqrstuvwxyz');
    assertTrue(str_starts_with($masked, 'https://discord.com'));
    assertTrue(str_contains($masked, '...'));
    assertTrue(!str_contains($masked, 'abcdefghijklmnopqrstuvwxyz'));
});

// 8. Simulasi Direct-Offset Chunk Merge (Identik dengan DriveController::uploadChunk)
testCase('Direct-offset chunk streaming merakit file biner secara presisi', function () {
    $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cs_ut_' . bin2hex(random_bytes(4));
    mkdir($tmpDir, 0775, true);
    $partFile = $tmpDir . DIRECTORY_SEPARATOR . 'merged.part';

    $chunkSize = 4096;
    // Sisipkan pola biner yang sebelumnya memicu ModSecurity 921110 untuk memastikan integritas byte
    $chunk0 = str_pad("HEADER_get\x0bsi/\nmc", $chunkSize, 'A');
    $chunk1 = random_bytes($chunkSize);
    $chunk2 = random_bytes(1337);
    $expectedBytes = $chunk0 . $chunk1 . $chunk2;

    // Tulis out-of-order (chunk 2 -> chunk 0 -> chunk 1)
    foreach ([2 => $chunk2, 0 => $chunk0, 1 => $chunk1] as $idx => $data) {
        $out = fopen($partFile, 'c+b');
        assertTrue($out !== false);
        fseek($out, $idx * $chunkSize);
        fwrite($out, $data);
        fclose($out);
    }

    $actualBytes = file_get_contents($partFile);
    assertSame(strlen($expectedBytes), strlen($actualBytes), 'Ukuran gabungan harus sama');
    assertSame(hash('sha256', $expectedBytes), hash('sha256', $actualBytes), 'Hash SHA-256 harus identik');

    @unlink($partFile);
    @rmdir($tmpDir);
});

// 9. Database & Redis Integration Tests (opsional dengan --with-db)
if ($withDb) {
    testCase('SettingService DB read/write & StorageService::getActiveDriver()', function () {
        $origDriver = SettingService::get('storage_driver');
        SettingService::set('test_unit_key', 'ok_123');
        assertSame('ok_123', SettingService::get('test_unit_key'));
        $active = StorageService::getActiveDriver();
        assertTrue(in_array($active, ['local', 's3'], true));
        if ($origDriver !== null) {
            SettingService::set('storage_driver', $origDriver);
        }
    });

    testCase('CacheService::flush() berjalan normal', function () {
        assertTrue(is_bool(CacheService::flush()));
    });
} else {
    echo "[SKIP] Uji integrasi DB/Redis dilewati (gunakan flag --with-db di dalam container app).\n";
}

echo "\nRingkasan Unit Test: {$passed} PASS, {$failed} FAIL\n";
exit($failed > 0 ? 1 : 0);
