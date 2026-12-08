import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  stages: [
    { duration: '15s', target: 10 },   // naik ke 10 virtual user
    { duration: '20s', target: 50 },   // naik ke 50 virtual user
    { duration: '20s', target: 100 },  // naik ke 100 virtual user
    { duration: '10s', target: 0 },    // ramp-down
  ],
  thresholds: {
    http_req_failed: ['rate<0.05'],     // toleransi error maksimal 5%
    http_req_duration: ['p(95)<1000'], // 95% request selesai < 1000ms
  },
};

export default function () {
  // Halaman katalog publik yang mengakses database
  const res = http.get('http://127.0.0.1:8000/katalog');

  check(res, {
    'HTTP 200 (Berhasil)': (r) => r.status === 200,
  });

  sleep(1);
}
