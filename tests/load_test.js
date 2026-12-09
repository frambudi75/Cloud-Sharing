import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Trend } from 'k6/metrics';

const baseUrl = __ENV.BASE_URL || 'https://cloud.frambudi.my.id';

const http403Errors = new Counter('http_403_errors');
const http5xxErrors = new Counter('http_5xx_errors');
const loginLatency = new Trend('login_latency_ms');
const chunkLatency = new Trend('chunk_upload_latency_ms');

// Payload biner 256 KB yang menyertakan pola pemicu OWASP CRS 921110
const triggerHeader = 'PK\x03\x04test get\x0bsi\x1f\x95\x86\xf9/\x19mc"\x0e\x01\xe6\xe6,\x0a';
const binaryChunk = triggerHeader + 'A'.repeat(256 * 1024);

export const options = {
  insecureSkipTLSVerify: true,
  scenarios: {
    // Skenario 1: Stress test bertahap untuk mengetahui batas kapasitas server & proxy
    capacity_ramp: {
      executor: 'ramping-vus',
      startVUs: 5,
      stages: [
        { duration: '15s', target: 15 },  // Beban normal
        { duration: '20s', target: 35 },  // Beban menengah
        { duration: '20s', target: 60 },  // Beban tinggi (stress)
        { duration: '10s', target: 0 },   // Cool down
      ],
      gracefulRampDown: '5s',
    },
  },
  thresholds: {
    http_403_errors: ['count==0'],
    http_5xx_errors: ['count==0'],
    http_req_failed: ['rate<0.05'],
  },
};

function trackErrors(res) {
  if (res.status === 403) http403Errors.add(1);
  if (res.status >= 500 || res.status === 0) http5xxErrors.add(1);
}

export default function () {
  // 1. Halaman Login (PHP-FPM + Session)
  const resLogin = http.get(`${baseUrl}/login`, {
    tags: { name: 'GET /login' },
    timeout: '20s',
  });
  loginLatency.add(resLogin.timings.duration);
  trackErrors(resLogin);
  check(resLogin, {
    'login status 200': (r) => r.status === 200,
    'login not 403': (r) => r.status !== 403,
  });

  // 2. Upload Chunk Biner (ModSecurity + Nginx Proxy + WireGuard + PHP)
  const resChunk = http.post(
    `${baseUrl}/?action=upload_chunk`,
    {
      csrf_token: 'k6_stress_token',
      upload_id: `up_k6_${__VU}_${__ITER}`,
      chunk_index: '0',
      total_chunks: '2',
      filename: 'k6_chunk.bin',
      file: http.file(binaryChunk, 'k6_chunk.bin', 'application/octet-stream'),
    },
    {
      tags: { name: 'POST /?action=upload_chunk' },
      redirects: 0, // Jangan ikuti 302 ke /login agar murni mengukur endpoint upload_chunk
      timeout: '30s',
    }
  );
  chunkLatency.add(resChunk.timings.duration);
  trackErrors(resChunk);
  check(resChunk, {
    'chunk bypassed WAF (not 403)': (r) => r.status !== 403,
    'chunk reached PHP (302/200)': (r) => r.status === 302 || r.status === 200,
  });

  sleep(0.3);
}
