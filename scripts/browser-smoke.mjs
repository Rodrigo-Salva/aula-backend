import { spawn } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';

const base = 'http://127.0.0.1:8000';
const directory = path.resolve('storage/app/private/qa');
await mkdir(directory, { recursive: true });
const browser = spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', [
  '--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check',
  '--remote-debugging-address=127.0.0.1', '--remote-debugging-port=9223',
  '--user-data-dir=' + path.join(directory, 'edge-profile'), 'about:blank'
], { windowsHide: true, stdio: 'ignore' });
let socket;
const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));
let sequence = 0;
const pending = new Map();
const errors = [];
async function connect() {
  for (let attempt = 0; attempt < 80; attempt++) {
    try {
      const response = await fetch('http://127.0.0.1:9223/json/new?about:blank', { method: 'PUT' });
      const page = await response.json();
      socket = new WebSocket(page.webSocketDebuggerUrl);
      await new Promise((resolve, reject) => { socket.onopen = resolve; socket.onerror = reject; });
      socket.onmessage = event => {
        const message = JSON.parse(event.data);
        if (message.id && pending.has(message.id)) {
          const { resolve, reject, timer } = pending.get(message.id);
          clearTimeout(timer); pending.delete(message.id);
          message.error ? reject(new Error(JSON.stringify(message.error))) : resolve(message.result);
        }
        if (message.method === 'Runtime.exceptionThrown') errors.push(message.params.exceptionDetails.text);
      };
      return;
    } catch { await sleep(150); }
  }
  throw new Error('No se pudo iniciar Edge para la revisión.');
}
function command(method, params = {}) {
  return new Promise((resolve, reject) => {
    const id = ++sequence;
    const timer = setTimeout(() => { pending.delete(id); reject(new Error('Timeout: ' + method)); }, 15000);
    pending.set(id, { resolve, reject, timer });
    socket.send(JSON.stringify({ id, method, params }));
  });
}
async function evaluate(expression) {
  const response = await command('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
  if (response.exceptionDetails) throw new Error(response.exceptionDetails.text);
  return response.result.value;
}
async function hrefContaining(fragment, suffix = '') {
  const href = await evaluate(`Array.from(document.querySelectorAll('a')).map(a => a.href).find(href => href.includes(${JSON.stringify(fragment)}) && href.endsWith(${JSON.stringify(suffix)})) || null`);
  if (!href) throw new Error('No se encontró un enlace que contenga ' + fragment + (suffix ? ' y termine en ' + suffix : ''));
  return href;
}
async function waitFor(expression) {
  for (let i = 0; i < 100; i++) {
    if (await evaluate(expression)) return;
    await sleep(100);
  }
  throw new Error('La página no alcanzó el estado esperado: ' + expression);
}
async function navigate(route) {
  await command('Page.navigate', { url: base + route });
  await waitFor('location.pathname === ' + JSON.stringify(route.split('?')[0]) + ' && document.readyState === "complete"');
  await sleep(120);
  const title = await evaluate('document.title');
  if (/Exception|Error|500/.test(title)) throw new Error('Error en ' + route + ': ' + title);
  return title;
}
async function screenshot(name) {
  const capture = await command('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true });
  await writeFile(path.join(directory, name + '.png'), Buffer.from(capture.data, 'base64'));
}
async function login(email, password) {
  await navigate('/login');
  await evaluate('document.querySelector("[name=email]").value = ' + JSON.stringify(email) + '; document.querySelector("[name=password]").value = ' + JSON.stringify(password) + '; document.querySelector("form").requestSubmit();');
  await waitFor('location.pathname !== "/login" && document.readyState === "complete"');
}
try {
  await connect();
  await command('Page.enable'); await command('Runtime.enable');
  await command('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1000, deviceScaleFactor: 1, mobile: false });
  await login('admin@aula.local', 'Aula2026!Demo');
  for (const [route, name] of [['/billing', 'billing'], ['/billing-report', 'reporte-caja'], ['/promotions', 'promociones'], ['/students-import', 'importar-alumnos'], ['/lessons', 'horarios'], ['/users', 'usuarios'], ['/audit', 'auditoria']]) {
    const title = await navigate(route);
    await screenshot(name);
    process.stdout.write(route + ': ' + title + '\n');
  }
  await navigate('/users');
  const edit = await hrefContaining('/users/', '/edit');
  await navigate(new URL(edit).pathname); await screenshot('editar-usuario');
  await navigate('/billing');
  const account = await hrefContaining('/billing/');
  await navigate(new URL(account).pathname);
  await screenshot('cuenta-alumno');
  await command('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
  await navigate('/billing');
  await screenshot('movil-pagos');
  if (await evaluate('document.documentElement.scrollWidth > innerWidth + 1')) throw new Error('Desborde horizontal en móvil.');
  await evaluate(`document.querySelector('form[action$="/logout"]').requestSubmit()`);
  await waitFor('location.pathname === "/login" && document.readyState === "complete"');
  await login('familia@aula.local', 'Familia2026!Demo');
  await navigate('/portal'); await screenshot('portal-movil');
  const student = await hrefContaining('/portal/students/');
  await navigate(new URL(student).pathname);
  await screenshot('familia-alumno-movil');
  await command('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1000, deviceScaleFactor: 1, mobile: false });
  await screenshot('familia-alumno');
  await evaluate(`document.querySelector('form[action$="/logout"]').requestSubmit()`);
  await waitFor('location.pathname === "/login" && document.readyState === "complete"');
  await navigate('/recuperar-contrasena'); await screenshot('recuperar-contrasena');
  await login('docente@aula.local', 'Docente2026!Demo');
  for (const route of ['/grades', '/attendance', '/lessons']) {
    await navigate(route);
    if (await evaluate(`Boolean(document.querySelector('nav a[href$="/users"]'))`)) throw new Error('El docente ve navegación administrativa.');
  }
  await navigate('/grades');
  await evaluate('const select = document.querySelector("select[name=classroom_id]"); if (select.options.length < 2) throw new Error("Docente sin sección asignada"); select.selectedIndex = 1; select.form.requestSubmit();');
  await waitFor('Boolean(document.querySelector("select[name=course_id]")) && document.readyState === "complete"');
  await screenshot('docente-notas');
  if (errors.length) throw new Error('Errores de JavaScript: ' + errors.join(', '));
  process.stdout.write('Navegación, edición de usuario, recuperación, familia, docente y vista móvil: correctos. Capturas en storage/app/private/qa.\n');
} finally {
  if (socket?.readyState === WebSocket.OPEN) {
    try { await command('Browser.close'); } catch {}
    socket.close();
  }
  browser.kill();
}

