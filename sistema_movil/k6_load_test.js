import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  stages: [
    { duration: '15s', target: 15 },
    { duration: '30s', target: 30 },
    { duration: '15s', target: 0 },
  ],
  thresholds: {
    http_req_duration: ['p(95)<500'],
    http_req_failed: ['rate<0.01'],
  },
};

const BASE_URL = __ENV.APP_URL || 'http://localhost:8080';
const USER = __ENV.TEST_USER || 'admin';
const PASS = __ENV.TEST_PASS || 'admin123';

export default function () {
  // Inicio de sesión: k6 conserva la cookie de sesión para las siguientes peticiones.
  const login = http.post(
    `${BASE_URL}/login.php`,
    { usuario: USER, password: PASS },
    { redirects: 0 }
  );
  check(login, {
    'Login redirige (302)': (r) => r.status === 302,
  });

  const panel = http.get(`${BASE_URL}/sistema_movil/index.php`);
  check(panel, {
    'Panel status 200': (r) => r.status === 200,
    'Panel EDCIN Mobile': (r) => r.body.includes('EDCIN Mobile'),
  });

  const productos = http.get(`${BASE_URL}/api/productos.php?accion=listar`);
  check(productos, {
    'API productos status 200': (r) => r.status === 200,
    'API productos devuelve listado': (r) => Array.isArray(r.json()),
  });

  const reparaciones = http.get(`${BASE_URL}/api/reparaciones.php?accion=listar`);
  check(reparaciones, {
    'API reparaciones status 200': (r) => r.status === 200,
    'API reparaciones devuelve listado': (r) => Array.isArray(r.json()),
  });

  sleep(1);
}
