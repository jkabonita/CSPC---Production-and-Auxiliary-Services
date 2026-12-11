const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { readFileSync, existsSync } = require('node:fs');
const { resolve, extname, sep } = require('node:path');
const root = resolve(__dirname, '../..');
function renderLogin(welcome = null) {
const result = spawnSync('php', ['-r', String.raw`
    define('ENVIRONMENT', 'testing'); define('FCPATH', getcwd() . '/public/');
    require 'app/Config/Paths.php'; $paths = new \Config\Paths(); require $paths->systemDirectory . '/Boot.php';
    class LoginBrowserBoot extends \CodeIgniter\Boot {
        public static function initialize($paths): void { static::definePathConstants($paths); static::bootTest($paths); }
    }
    LoginBrowserBoot::initialize($paths); config('App')->baseURL = 'http://login.test/';
    foreach (['FIREBASE_API_KEY', 'FIREBASE_AUTH_DOMAIN', 'FIREBASE_PROJECT_ID'] as $key) $_ENV[$key] = 'fixture';
    \Config\Services::injectMock('security', new class {
        public function getHash() { return 'fixture-csrf'; }
        public function getTokenName() { return 'csrf_fixture'; }
        public function getHeaderName() { return 'X-CSRF-TOKEN'; }
    });
    \Config\Services::injectMock('session', new class { public function getFlashdata($key = null) { return null; } });
    helper(['url', 'dynamic_url', 'form']); echo view('auth/login_optimized', ['loginWelcome' => json_decode(getenv('LOGIN_WELCOME_FIXTURE') ?: 'null', true)]);
`], { cwd: root, encoding: 'utf8', env: { ...process.env, LOGIN_WELCOME_FIXTURE: JSON.stringify(welcome) } });
assert.equal(result.status, 0, result.stderr || result.stdout);
return result;
}
const rendered = renderLogin();
const firebaseAuth = `
    export const getAuth = () => ({});
    export class GoogleAuthProvider { addScope() {} setCustomParameters() {} }
    export const signInWithPopup = async () => {
        window.popupCount = (window.popupCount || 0) + 1;
        if (window.popupError) throw Object.assign(new Error('Fixture error'), { code: window.popupError });
        return { user: {
            uid: 'fixture', email: 'fixture@my.cspc.edu.ph', displayName: 'Fixture Student',
            photoURL: 'https://lh3.googleusercontent.com/fixture', emailVerified: true,
            metadata: { lastSignInTime: 'now' },
            getIdToken: async (...args) => { window.tokenArguments = args; return 'fixture-token'; }
        } };
    };
`;
function serveAsset(route) {
    const path = resolve(root, 'public', '.' + new URL(route.request().url()).pathname);
    assert.ok(path.startsWith(resolve(root, 'public') + sep), 'Fixture asset must stay inside public');
    if (!existsSync(path)) return route.fulfill({ status: 404, body: 'Fixture asset missing' });
    const types = { '.css': 'text/css', '.js': 'text/javascript', '.png': 'image/png', '.woff2': 'font/woff2' };
    return route.fulfill({ contentType: types[extname(path)] || 'application/octet-stream', body: readFileSync(path) });
}
module.exports = { root, rendered, renderLogin, firebaseAuth, serveAsset };
