import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  stages: [
    { duration: '10s', target: 15 },
    { duration: '20s', target: 30 },
    { duration: '10s', target: 0 },
  ],
  thresholds: {
    http_req_duration: ['p(95)<500'],
    http_req_failed: ['rate<0.01'],
  },
};

const BASE_URL = __ENV.APP_URL || 'http://localhost:8080';

export default function () {
  const home = http.get(`${BASE_URL}/index.html`);
  check(home, {
    'Tienda status 200': (r) => r.status === 200,
    'Contiene marca EDCIN Mobile': (r) => r.body.includes('EDCIN Mobile'),
  });

  const login = http.get(`${BASE_URL}/login.php`);
  check(login, {
    'Login status 200': (r) => r.status === 200,
    'Formulario de acceso presente': (r) => r.body.includes('Ingresar'),
  });

  const catalogo = http.get(`${BASE_URL}/api/productos.php?accion=destacados`);
  check(catalogo, {
    'Catálogo público status 200': (r) => r.status === 200,
    'Devuelve productos': (r) => Array.isArray(JSON.parse(r.body)) && r.json().length > 0,
  });

  sleep(1);
}
