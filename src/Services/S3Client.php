<?php
declare(strict_types=1);

namespace App\Services;

use App\Config\Env;
use RuntimeException;

/**
 * Lightweight Zero-Dependency S3-Compatible REST Client
 * Implements AWS Signature Version 4 (AWS4-HMAC-SHA256)
 */
class S3Client
{
    private string $endpoint;
    private string $region;
    private string $bucket;
    private string $accessKey;
    private string $secretKey;
    private bool $usePathStyle;

    public function __construct(
        ?string $endpoint = null,
        ?string $region = null,
        ?string $bucket = null,
        ?string $accessKey = null,
        ?string $secretKey = null,
        ?bool $usePathStyle = null
    ) {
        $this->endpoint = rtrim($endpoint ?? Env::get('S3_ENDPOINT', 'https://s3.cloudra.work'), '/');
        $this->region = $region ?? Env::get('S3_REGION', 'default');
        $this->bucket = $bucket ?? Env::get('S3_BUCKET', 'overheat');
        $this->accessKey = $accessKey ?? Env::get('S3_ACCESS_KEY', '');
        $this->secretKey = $secretKey ?? Env::get('S3_SECRET_KEY', '');
        $this->usePathStyle = $usePathStyle ?? (filter_var(Env::get('S3_USE_PATH_STYLE', 'false'), FILTER_VALIDATE_BOOLEAN));
    }

    public static function isConfigured(): bool
    {
        $accessKey = Env::get('S3_ACCESS_KEY', '');
        $secretKey = Env::get('S3_SECRET_KEY', '');
        $bucket = Env::get('S3_BUCKET', '');
        return !empty($accessKey) && !empty($secretKey) && !empty($bucket);
    }

    public function getBucket(): string
    {
        return $this->bucket;
    }

    public function getEndpoint(): string
    {
        return $this->endpoint;
    }

    /**
     * Upload berkas fisik ke Object Storage S3
     */
    public function putObject(string $key, string $sourceFilePath, string $mimeType = 'application/octet-stream'): array
    {
        if (!file_exists($sourceFilePath)) {
            return ['success' => false, 'error' => "Berkas sumber tidak ditemukan: {$sourceFilePath}"];
        }

        $fileSize = filesize($sourceFilePath);
        $payloadHash = hash_file('sha256', $sourceFilePath);

        $headers = [
            'content-type' => $mimeType,
            'content-length' => (string) $fileSize,
            'x-amz-content-sha256' => $payloadHash,
        ];

        $fh = fopen($sourceFilePath, 'rb');
        if (!$fh) {
            return ['success' => false, 'error' => "Gagal membuka berkas sumber untuk streaming S3."];
        }

        $res = $this->sendRequest('PUT', $key, [], $headers, $payloadHash, $fh, $fileSize);
        if (is_resource($fh)) {
            fclose($fh);
        }

        if ($res['http_code'] >= 200 && $res['http_code'] < 300) {
            return [
                'success' => true,
                'key' => $key,
                'etag' => $res['headers']['etag'] ?? null,
                'url' => $this->getObjectUrl($key)
            ];
        }

        return [
            'success' => false,
            'error' => "S3 Upload Error ({$res['http_code']}): " . ($res['body'] ?: 'Unknown error')
        ];
    }

    /**
     * Cek metadata objek (HEAD Object)
     */
    public function headObject(string $key): ?array
    {
        $res = $this->sendRequest('HEAD', $key);
        if ($res['http_code'] === 200) {
            return $res['headers'];
        }
        return null;
    }

    /**
     * Hapus objek dari S3
     */
    public function deleteObject(string $key): bool
    {
        $res = $this->sendRequest('DELETE', $key);
        return ($res['http_code'] === 204 || $res['http_code'] === 200);
    }

    /**
     * Unduh isi objek dari S3 ke memori (string)
     */
    public function getObject(string $key): ?string
    {
        $res = $this->sendRequest('GET', $key);
        if ($res['http_code'] === 200) {
            return $res['body'];
        }
        return null;
    }

    /**
     * Unduh objek dari S3 langsung ke file temporary lokal
     */
    public function getObjectToTempFile(string $key): ?string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 's3_tmp_');
        if (!$tempFile) {
            return null;
        }

        $url = $this->buildUrl($key);
        $parsedUrl = parse_url($url);
        $host = $parsedUrl['host'];
        if (!empty($parsedUrl['port'])) {
            $host .= ':' . $parsedUrl['port'];
        }

        $dateTime = gmdate('Ymd\THis\Z');
        $date = substr($dateTime, 0, 8);

        $headers = [
            'host' => $host,
            'x-amz-date' => $dateTime,
            'x-amz-content-sha256' => hash('sha256', ''),
        ];

        $path = $parsedUrl['path'] ?? '/';
        $authHeader = $this->generateAuthorizationHeader('GET', $path, [], $headers, hash('sha256', ''), $dateTime, $date);
        $headers['authorization'] = $authHeader;

        $curlHeaders = [];
        foreach ($headers as $k => $v) {
            $curlHeaders[] = "{$k}: {$v}";
        }

        $fp = fopen($tempFile, 'wb');
        if (!$fp) {
            return null;
        }

        $sslVerify = Env::get('S3_SSL_VERIFY', 'true') === 'true';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);
        curl_setopt($ch, CURLOPT_FILE, $fp);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3600);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $sslVerify);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $sslVerify ? 2 : 0);
        $success = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        fclose($fp);

        if ($success && $httpCode === 200) {
            return $tempFile;
        }

        @unlink($tempFile);
        return null;
    }

    /**
     * Download / Stream objek langsung ke output buffer browser (mendukung HTTP Range)
     */
    public function streamObject(
        string $key, 
        ?string $rangeHeader = null, 
        ?callable $responseHeadersCallback = null
    ): void {
        $extraHeaders = [];
        if (!empty($rangeHeader)) {
            $extraHeaders['range'] = $rangeHeader;
        }

        $url = $this->buildUrl($key);
        $parsedUrl = parse_url($url);
        $host = $parsedUrl['host'];
        if (!empty($parsedUrl['port'])) {
            $host .= ':' . $parsedUrl['port'];
        }

        $dateTime = gmdate('Ymd\THis\Z');
        $date = substr($dateTime, 0, 8);

        $headers = [
            'host' => $host,
            'x-amz-date' => $dateTime,
            'x-amz-content-sha256' => hash('sha256', ''),
        ];

        foreach ($extraHeaders as $k => $v) {
            $headers[strtolower($k)] = $v;
        }

        $path = $parsedUrl['path'] ?? '/';
        $authHeader = $this->generateAuthorizationHeader('GET', $path, [], $headers, hash('sha256', ''), $dateTime, $date);
        $headers['authorization'] = $authHeader;

        $curlHeaders = [];
        foreach ($headers as $k => $v) {
            $curlHeaders[] = "{$k}: {$v}";
        }

        $sslVerify = Env::get('S3_SSL_VERIFY', 'true') === 'true';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3600);
        curl_setopt($ch, CURLOPT_BUFFERSIZE, 128 * 1024);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $sslVerify);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $sslVerify ? 2 : 0);

        // Teruskan header respons dari S3 (Content-Type, Content-Length, Content-Range, Accept-Ranges, dll)
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $headerLine) use ($responseHeadersCallback) {
            $len = strlen($headerLine);
            $trimmed = trim($headerLine);
            if (empty($trimmed)) {
                return $len;
            }

            if (str_starts_with(strtoupper($trimmed), 'HTTP/')) {
                if ($responseHeadersCallback) {
                    $responseHeadersCallback('status', $trimmed);
                }
                return $len;
            }

            $parts = explode(':', $trimmed, 2);
            if (count($parts) === 2 && $responseHeadersCallback) {
                $responseHeadersCallback(strtolower(trim($parts[0])), trim($parts[1]));
            }
            return $len;
        });

        // Tulis stream data secara langsung ke output browser
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $data) {
            echo $data;
            if (ob_get_level() > 0) {
                ob_flush();
            }
            flush();
            return strlen($data);
        });

        curl_exec($ch);

    }

    /**
     * Dapatkan Presigned URL untuk akses unduh langsung
     */
    public function getPresignedUrl(string $key, int $expiresInSeconds = 3600): string
    {
        $url = $this->buildUrl($key);
        $parsedUrl = parse_url($url);
        $host = $parsedUrl['host'];
        if (!empty($parsedUrl['port'])) {
            $host .= ':' . $parsedUrl['port'];
        }

        $dateTime = gmdate('Ymd\THis\Z');
        $date = substr($dateTime, 0, 8);
        $scope = "{$date}/{$this->region}/s3/aws4_request";

        $queryParams = [
            'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential' => "{$this->accessKey}/{$scope}",
            'X-Amz-Date' => $dateTime,
            'X-Amz-Expires' => (string) $expiresInSeconds,
            'X-Amz-SignedHeaders' => 'host',
        ];

        ksort($queryParams);
        $canonicalQueryParts = [];
        foreach ($queryParams as $k => $v) {
            $canonicalQueryParts[] = rawurlencode($k) . '=' . rawurlencode($v);
        }
        $canonicalQueryString = implode('&', $canonicalQueryParts);

        $canonicalUri = $this->encodeUri($parsedUrl['path'] ?? '/');
        $canonicalHeaders = "host:{$host}\n";
        $signedHeaders = "host";

        $canonicalRequest = implode("\n", [
            'GET',
            $canonicalUri,
            $canonicalQueryString,
            $canonicalHeaders,
            $signedHeaders,
            'UNSIGNED-PAYLOAD'
        ]);

        $stringToSign = implode("\n", [
            'AWS4-HMAC-SHA256',
            $dateTime,
            $scope,
            hash('sha256', $canonicalRequest)
        ]);

        $signingKey = $this->getSigningKey($date, $this->region, 's3');
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);

        $separator = str_contains($url, '?') ? '&' : '?';
        return "{$url}{$separator}{$canonicalQueryString}&X-Amz-Signature={$signature}";
    }

    /**
     * Uji koneksi ke bucket S3 (HEAD Bucket / List Objects)
     */
    public function testConnection(): array
    {
        if (empty($this->accessKey) || empty($this->secretKey)) {
            return [
                'success' => false,
                'error' => 'Access Key atau Secret Key belum dikonfigurasi di file .env.'
            ];
        }

        // Cek keberadaan bucket dengan HEAD request
        $res = $this->sendRequest('HEAD', '');
        if ($res['http_code'] === 200) {
            return [
                'success' => true,
                'message' => "Koneksi ke Object Storage dan bucket '{$this->bucket}' berhasil terhubung!"
            ];
        }

        if ($res['http_code'] === 403) {
            return [
                'success' => false,
                'error' => "HTTP 403 Forbidden: Kredensial Access Key atau Secret Key tidak valid untuk bucket '{$this->bucket}'."
            ];
        }

        if ($res['http_code'] === 404) {
            return [
                'success' => false,
                'error' => "HTTP 404 Not Found: Bucket '{$this->bucket}' tidak ditemukan pada endpoint {$this->endpoint}."
            ];
        }

        return [
            'success' => false,
            'error' => "Koneksi gagal dengan status HTTP {$res['http_code']}: " . ($res['body'] ?: 'Periksa endpoint dan kredensial S3.')
        ];
    }

    public function getObjectUrl(string $key): string
    {
        return $this->buildUrl($key);
    }

    // =========================================================================
    // Internal AWS SigV4 Helper Functions
    // =========================================================================

    private function buildUrl(string $key): string
    {
        $key = ltrim($key, '/');
        $parsed = parse_url($this->endpoint);
        $scheme = $parsed['scheme'] ?? 'https';
        $host = $parsed['host'] ?? '';
        $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
        $basePath = isset($parsed['path']) ? rtrim($parsed['path'], '/') : '';

        if ($this->usePathStyle) {
            // Path style: https://s3.cloudra.work/overheat/key
            $path = $basePath . '/' . rawurlencode($this->bucket) . ($key !== '' ? '/' . $this->encodeUri($key) : '');
            return "{$scheme}://{$host}{$port}{$path}";
        }

        // Virtual hosted style: https://overheat.s3.cloudra.work/key
        // Khusus jika host belum memuat nama bucket
        if (!str_starts_with($host, $this->bucket . '.')) {
            $host = $this->bucket . '.' . $host;
        }

        $path = $basePath . ($key !== '' ? '/' . $this->encodeUri($key) : '');
        return "{$scheme}://{$host}{$port}{$path}";
    }

    private function encodeUri(string $uri): string
    {
        $parts = explode('/', $uri);
        $encoded = [];
        foreach ($parts as $p) {
            $encoded[] = rawurlencode($p);
        }
        return implode('/', $encoded);
    }

    private function sendRequest(
        string $method,
        string $key,
        array $queryParams = [],
        array $headers = [],
        ?string $payloadHash = null,
        $bodyStream = null,
        int $bodySize = 0
    ): array {
        $url = $this->buildUrl($key);
        $parsedUrl = parse_url($url);
        $host = $parsedUrl['host'];
        if (!empty($parsedUrl['port'])) {
            $host .= ':' . $parsedUrl['port'];
        }

        $dateTime = gmdate('Ymd\THis\Z');
        $date = substr($dateTime, 0, 8);

        if ($payloadHash === null) {
            $payloadHash = hash('sha256', '');
        }

        $canonicalHeaders = array_change_key_case($headers, CASE_LOWER);
        $canonicalHeaders['host'] = $host;
        $canonicalHeaders['x-amz-date'] = $dateTime;
        $canonicalHeaders['x-amz-content-sha256'] = $payloadHash;

        $path = $parsedUrl['path'] ?? '/';
        $authHeader = $this->generateAuthorizationHeader($method, $path, $queryParams, $canonicalHeaders, $payloadHash, $dateTime, $date);
        $canonicalHeaders['authorization'] = $authHeader;

        $curlHeaders = [];
        foreach ($canonicalHeaders as $k => $v) {
            $curlHeaders[] = "{$k}: {$v}";
        }

        $fullUrl = $url;
        if (!empty($queryParams)) {
            $fullUrl .= (str_contains($fullUrl, '?') ? '&' : '?') . http_build_query($queryParams);
        }

        $sslVerify = Env::get('S3_SSL_VERIFY', 'true') === 'true';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $fullUrl);
        if ($method === 'HEAD') {
            curl_setopt($ch, CURLOPT_NOBODY, true);
        } else {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
        $timeout = ($method === 'PUT' && $bodySize > 0)
            ? min(1800, max(300, (int) ceil($bodySize / 262144)))
            : 60;
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $sslVerify);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $sslVerify ? 2 : 0);

        if ($method === 'PUT' && is_resource($bodyStream)) {
            curl_setopt($ch, CURLOPT_UPLOAD, true);
            curl_setopt($ch, CURLOPT_INFILE, $bodyStream);
            curl_setopt($ch, CURLOPT_INFILESIZE, $bodySize);
        }

        $rawResponse = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        if ($rawResponse === false) {
            return [
                'http_code' => 0,
                'headers'   => [],
                'body'      => $curlError ?: 'cURL request failed',
            ];
        }

        $resHeadersRaw = substr($rawResponse, 0, $headerSize);
        $resBody = substr($rawResponse, $headerSize);

        $parsedResHeaders = [];
        foreach (explode("\r\n", $resHeadersRaw) as $line) {
            $p = explode(':', $line, 2);
            if (count($p) === 2) {
                $parsedResHeaders[strtolower(trim($p[0]))] = trim($p[1]);
            }
        }

        return [
            'http_code' => $httpCode,
            'headers' => $parsedResHeaders,
            'body' => $resBody,
        ];
    }

    private function generateAuthorizationHeader(
        string $method,
        string $canonicalUri,
        array $queryParams,
        array $headers,
        string $payloadHash,
        string $dateTime,
        string $date
    ): string {
        ksort($queryParams);
        $canonicalQueryParts = [];
        foreach ($queryParams as $k => $v) {
            $canonicalQueryParts[] = rawurlencode((string)$k) . '=' . rawurlencode((string)$v);
        }
        $canonicalQueryString = implode('&', $canonicalQueryParts);

        ksort($headers);
        $canonicalHeaderStrings = [];
        $signedHeaderNames = [];
        foreach ($headers as $k => $v) {
            $lower = strtolower(trim((string)$k));
            $canonicalHeaderStrings[] = $lower . ':' . trim((string)$v);
            $signedHeaderNames[] = $lower;
        }

        $canonicalHeaders = implode("\n", $canonicalHeaderStrings) . "\n";
        $signedHeaders = implode(';', $signedHeaderNames);

        $canonicalRequest = implode("\n", [
            strtoupper($method),
            $canonicalUri,
            $canonicalQueryString,
            $canonicalHeaders,
            $signedHeaders,
            $payloadHash
        ]);

        $scope = "{$date}/{$this->region}/s3/aws4_request";
        $stringToSign = implode("\n", [
            'AWS4-HMAC-SHA256',
            $dateTime,
            $scope,
            hash('sha256', $canonicalRequest)
        ]);

        $signingKey = $this->getSigningKey($date, $this->region, 's3');
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);

        return "AWS4-HMAC-SHA256 Credential={$this->accessKey}/{$scope}, SignedHeaders={$signedHeaders}, Signature={$signature}";
    }

    private function getSigningKey(string $date, string $region, string $service): string
    {
        $kDate = hash_hmac('sha256', $date, 'AWS4' . $this->secretKey, true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', $service, $kRegion, true);
        return hash_hmac('sha256', 'aws4_request', $kService, true);
    }
}
