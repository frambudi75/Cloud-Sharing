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
     * Upload berkas fisik ke Object Storage S3 (otomatis Multipart Upload untuk berkas > 32 MB)
     */
    public function putObject(string $key, string $sourceFilePath, string $mimeType = 'application/octet-stream'): array
    {
        if (!file_exists($sourceFilePath)) {
            return ['success' => false, 'error' => "Berkas sumber tidak ditemukan: {$sourceFilePath}"];
        }

        $fileSize = filesize($sourceFilePath);
        if ($fileSize > 33554432) { // > 32 MB -> S3 Multipart Upload (16 MB/part)
            return $this->putObjectMultipart($key, $sourceFilePath, $mimeType);
        }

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
     * S3 Multipart Upload untuk berkas besar (> 32 MB), dipecah per 16 MB per part dengan retry & abort aman.
     */
    public function putObjectMultipart(
        string $key,
        string $sourceFilePath,
        string $mimeType = 'application/octet-stream',
        int $partSize = 16777216
    ): array {
        $initRes = $this->sendRequest('POST', $key, ['uploads' => ''], ['content-type' => $mimeType]);
        if ($initRes['http_code'] < 200 || $initRes['http_code'] >= 300) {
            return [
                'success' => false,
                'error'   => "S3 Multipart Init Error ({$initRes['http_code']}): " . ($initRes['body'] ?: 'Unknown error')
            ];
        }

        if (!preg_match('/<UploadId>([^<]+)<\/UploadId>/', $initRes['body'], $m)) {
            return ['success' => false, 'error' => 'S3 Multipart Init gagal: UploadId tidak ditemukan dalam respons.'];
        }
        $uploadId = trim($m[1]);

        $fh = fopen($sourceFilePath, 'rb');
        if (!$fh) {
            $this->abortMultipartUpload($key, $uploadId);
            return ['success' => false, 'error' => 'Gagal membuka berkas sumber untuk S3 Multipart Upload.'];
        }

        $parts = [];
        $partNumber = 1;
        while (!feof($fh)) {
            $chunkData = '';
            $remaining = $partSize;
            while ($remaining > 0 && !feof($fh)) {
                $buf = fread($fh, min(1048576, $remaining));
                if ($buf === false || $buf === '') {
                    break;
                }
                $chunkData .= $buf;
                $remaining -= strlen($buf);
            }
            $chunkLen = strlen($chunkData);
            if ($chunkLen === 0) {
                break;
            }

            $partHash = hash('sha256', $chunkData);
            $partOk = false;
            $lastErr = 'Unknown error';
            $etag = '';

            for ($try = 0; $try < 3; $try++) {
                $partStream = fopen('php://temp', 'r+b');
                fwrite($partStream, $chunkData);
                rewind($partStream);

                $partRes = $this->sendRequest(
                    'PUT',
                    $key,
                    ['partNumber' => (string) $partNumber, 'uploadId' => $uploadId],
                    ['content-length' => (string) $chunkLen, 'x-amz-content-sha256' => $partHash],
                    $partHash,
                    $partStream,
                    $chunkLen
                );
                fclose($partStream);

                if ($partRes['http_code'] >= 200 && $partRes['http_code'] < 300 && !empty($partRes['headers']['etag'])) {
                    $etag = $partRes['headers']['etag'];
                    $partOk = true;
                    break;
                }
                $lastErr = "HTTP {$partRes['http_code']}: " . ($partRes['body'] ?: 'Part upload failed');
                usleep(300000);
            }

            if (!$partOk) {
                fclose($fh);
                $this->abortMultipartUpload($key, $uploadId);
                return ['success' => false, 'error' => "S3 Multipart Part #{$partNumber} gagal: {$lastErr}"];
            }

            $parts[] = ['partNumber' => $partNumber, 'etag' => $etag];
            $partNumber++;
        }
        fclose($fh);

        $xml = '<CompleteMultipartUpload>';
        foreach ($parts as $p) {
            $cleanEtag = htmlspecialchars($p['etag'], ENT_XML1);
            $xml .= "<Part><PartNumber>{$p['partNumber']}</PartNumber><ETag>{$cleanEtag}</ETag></Part>";
        }
        $xml .= '</CompleteMultipartUpload>';

        $xmlHash = hash('sha256', $xml);
        $compRes = $this->sendRequest(
            'POST',
            $key,
            ['uploadId' => $uploadId],
            [
                'content-type'          => 'application/xml',
                'content-length'        => (string) strlen($xml),
                'x-amz-content-sha256'  => $xmlHash,
            ],
            $xmlHash,
            $xml,
            strlen($xml)
        );

        if ($compRes['http_code'] >= 200 && $compRes['http_code'] < 300 && !str_contains($compRes['body'], '<Error>')) {
            return [
                'success' => true,
                'key'     => $key,
                'etag'    => $compRes['headers']['etag'] ?? null,
                'url'     => $this->getObjectUrl($key),
            ];
        }

        $this->abortMultipartUpload($key, $uploadId);
        return [
            'success' => false,
            'error'   => "S3 Multipart Complete Error ({$compRes['http_code']}): " . ($compRes['body'] ?: 'Unknown error')
        ];
    }

    private function abortMultipartUpload(string $key, string $uploadId): void
    {
        $this->sendRequest('DELETE', $key, ['uploadId' => $uploadId]);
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
        } elseif (is_string($bodyStream) && $bodyStream !== '') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyStream);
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
