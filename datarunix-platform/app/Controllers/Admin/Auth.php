<?php

namespace App\Controllers\Admin;

use App\Libraries\LoginGuard;
use App\Libraries\Totp;
use App\Models\Admin\Auth_model;

class Auth extends App_Controller
{

    protected $authModel;
    function __construct()
    {
        parent::__construct();
        $this->authModel = model(Auth_model::class);
    }

    private function load_header()
    {
        $data = [];

        $data['custom_css'] = [
            'assets/admin/css/page-login-alt.css'
        ];

        $data['custom_js'] = [
            'assets/admin/js/vendor/qrcode-generator-1.4.4.js',
            'assets/admin/js/modules/login.js'
        ];

        $data['langs'] = $this->langs;

        echo view('admin/layout/login/login_head', $data);
    }

    private function load_footer()
    {
        echo view('admin/layout/login/login_footer');
    }

    function index()
    {
        $data = [];
        $this->checkisloggedin();
        $this->load_header(); #load header view;
        echo view('admin/auth/login', $data);
        $this->load_footer(); #load footer view;
    }

    /**
     * Step 1: e-mail + password. A correct password does not log in yet: it opens the 2FA step (a code from an
     * authenticator app), or, the first time, the setup of that app. Login cookies are set only after the code.
     */
    function authenticate()
    {

        $email      = post_sanitize('user[email]', true);
        $password   = post_sanitize('user[password]', true);

        if (empty($email) || empty($password)) {
            return $this->respond(['status' => 'error', 'message' => l('a-required-fields')]);
        }

        $guard = new LoginGuard('admin');
        $wait = $guard->waitSeconds($email);
        if ($wait > 0) {
            return $this->respond(['status' => 'error', 'message' => $this->lockedMessage($wait)]);
        }

        $res_login = $this->authModel->Login($email, $password);

        if ($res_login == 0) { // unknown user or wrong password: the same answer, counted
            $guard->failed($email);
            return $this->respond(['status' => 'error', 'message' => l('a-alert-error')]);
        }
        if ($res_login['record_status_code'] == 'delete') {
            return $this->respond(['status' => 'error', 'message' => l('a-alert-user-inactive')]);
        }

        $user_id = (int)$res_login['user_id'];
        if ((int)($res_login['totp_enabled'] ?? 0) === 1 && !empty($res_login['totp_secret'])) {
            $this->setPending($user_id, $email, 'totp');
            return $this->respond(['status' => 'totp', 'message' => l('a-2fa-enter-code')]);
        }

        // first login since 2FA exists: a new secret, shown once, confirmed by the first code
        $secret = Totp::newSecret();
        $this->authModel->saveTotpSecret($user_id, $this->encryptSecret($secret));
        $this->setPending($user_id, $email, 'setup');
        return $this->respond([
            'status'  => 'totp_setup',
            'message' => l('a-2fa-setup-help'),
            'secret'  => trim(chunk_split($secret, 4, ' ')),
            'uri'     => Totp::uri($secret, (string)$res_login['email'], 'DataRunix Admin'),
        ]);
    }

    /** Step 2: the 6-digit code. Same limits as the password; a used code cannot be used again. */
    function verify_totp()
    {

        $pending = $this->getPending();
        if ($pending === null) {
            return $this->respond(['status' => 'error', 'restart' => 1, 'message' => l('a-2fa-expired')]);
        }

        $guard = new LoginGuard('admin');
        $wait = $guard->waitSeconds($pending['email']);
        if ($wait > 0) {
            $this->clearPending();
            return $this->respond(['status' => 'error', 'restart' => 1, 'message' => $this->lockedMessage($wait)]);
        }

        $user = $this->authModel->userForTotp((int)$pending['uid']);
        $secret = $user ? $this->decryptSecret((string)($user['totp_secret'] ?? '')) : '';
        if ($user === null || $secret === '') {
            $this->clearPending();
            return $this->respond(['status' => 'error', 'restart' => 1, 'message' => l('a-2fa-expired')]);
        }
        if ($pending['mode'] === 'totp' && (int)$user['totp_enabled'] !== 1) {
            $this->clearPending();
            return $this->respond(['status' => 'error', 'restart' => 1, 'message' => l('a-2fa-expired')]);
        }

        $code = (string)$this->request->getPost('totp_code');
        $last = $user['totp_last_step'] !== null ? (int)$user['totp_last_step'] : null;
        $step = Totp::verify($secret, $code, $last);
        if ($step === null) {
            $guard->failed($pending['email']);
            return $this->respond(['status' => 'error', 'message' => l('a-2fa-invalid')]);
        }

        $this->authModel->confirmTotp((int)$user['user_id'], $step);
        $guard->succeeded($pending['email']);
        $this->clearPending();

        $res_login = $this->authModel->userForLogin((int)$user['user_id']);
        if (!$res_login) {
            return $this->respond(['status' => 'error', 'restart' => 1, 'message' => l('a-alert-error')]);
        }
        $this->authModel->user_last_login($res_login['user_id']);

        createCookie("user_id", $res_login['user_id']);
        createCookie("username", $res_login['email']);
        createCookie("displayname", $res_login['displayname']);
        createCookie("role_id", $res_login['role_id']);
        createCookie("language", $res_login['language']);
        $user_image = ($res_login['img']) ? cdn_url(get_setting("img_path_users") . $res_login['img']) : cdn_url(get_setting("img_path_users_default"));
        createCookie("user_image", $user_image);

        return $this->respond([
            'status'       => 'success',
            'message'      => l('a-login-success'),
            'redirect_url' => $this->safeRedirect((string)$this->request->getPost('redirect')),
        ]);
    }

    // ---------------------------------------------------------------- helpers

    private const PENDING_COOKIE = 'admin_2fa';
    private const PENDING_SECONDS = 300;

    private function respond(array $data)
    {
        return $this->response->setJSON($data);
    }

    private function lockedMessage(int $seconds): string
    {
        return str_replace('{minutes}', (string)max(1, (int)ceil($seconds / 60)), l('a-login-locked'));
    }

    /** Between the password and the code: who, which step, until when. Encrypted and authenticated. */
    private function setPending(int $user_id, string $email, string $mode): void
    {
        $value = base64_encode(service('encrypter')->encrypt(json_encode([
            'uid' => $user_id,
            'email' => $email,
            'mode' => $mode,
            'exp' => time() + self::PENDING_SECONDS,
        ])));
        $cfg = config('Cookie');
        set_cookie(
            self::PENDING_COOKIE,
            $value,
            self::PENDING_SECONDS,
            $cfg->domain,
            $cfg->path,
            $cfg->prefix,
            $cfg->secure,
            true,
            'Strict'
        );
    }

    private function getPending(): ?array
    {
        $raw = (string)get_cookie(self::PENDING_COOKIE);
        if ($raw === '') {
            return null;
        }
        try {
            $data = json_decode(service('encrypter')->decrypt(base64_decode($raw, true) ?: ''), true);
        } catch (\Throwable $e) {
            return null;   // altered or from another key
        }
        if (
            !is_array($data) || empty($data['uid']) || empty($data['email'])
            || !in_array($data['mode'] ?? '', ['totp', 'setup'], true) || (int)($data['exp'] ?? 0) < time()
        ) {
            return null;
        }
        return $data;
    }

    private function clearPending(): void
    {
        $cfg = config('Cookie');
        delete_cookie(self::PENDING_COOKIE, $cfg->domain, $cfg->path, $cfg->prefix);
    }

    private function encryptSecret(string $secret): string
    {
        return base64_encode(service('encrypter')->encrypt($secret));
    }

    private function decryptSecret(string $stored): string
    {
        if ($stored === '') {
            return '';
        }
        try {
            return (string)service('encrypter')->decrypt(base64_decode($stored, true) ?: '');
        } catch (\Throwable $e) {
            return '';
        }
    }

    /** Back to the admin page the login interrupted; never to another site */
    private function safeRedirect(string $target): string
    {
        $target = trim($target);
        $base = rtrim(base_url(), '/') . '/';
        if (strpos($target, $base) === 0) {
            $target = substr($target, strlen($base));   // Security_Controller sends the full URL of this site
        }
        if ($target !== '' && preg_match('#^admin/[A-Za-z0-9/_-]*$#', ltrim($target, '/'))) {
            return site_url(ltrim($target, '/'));
        }
        return site_url('admin/dashboard');
    }

    function logout()
    {
        $this->authModel->Logout();
        app_redirect('admin');
    }
    function checkisloggedin()
    {
        if ($this->authModel->loggedIn())
            app_redirect('admin/dashboard');
    }
}

/* End of file dashboard.php */
/* Location: ./app/controllers/admin/auth.php */