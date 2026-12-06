<?php
/**
 * Utilidades generales: configuración, sesión, seguridad, formato e iconos.
 */

if (!defined('INVENTARIO_APP')) {
    http_response_code(403);
    exit('Acceso restringido.');
}

class ValidationError extends RuntimeException
{
}

class HttpError extends RuntimeException
{
    public int $status;

    public function __construct(int $status, string $message)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = require dirname(__DIR__) . '/config.php';
    }
    return $config;
}

function start_app_session(): void
{
    date_default_timezone_set(app_config()['timezone'] ?? 'UTC');

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_name('inventario_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $secure,
    ]);
    session_start();
}

function security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header(
        "Content-Security-Policy: default-src 'self'; img-src 'self' data:; " .
        "style-src 'self' 'unsafe-inline'; script-src 'self'; base-uri 'none'; " .
        "form-action 'self'; frame-ancestors 'none'"
    );
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function text_cut(string $value, int $maxLength): string
{
    return function_exists('mb_substr')
        ? mb_substr($value, 0, $maxLength, 'UTF-8')
        : substr($value, 0, $maxLength);
}

function text_lower(string $value): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
}

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($value): string
{
    $number = (float) ($value ?? 0);
    $text = number_format(abs($number), 2, ',', '.');
    return ($number < 0 ? '-$ ' : '$ ') . $text;
}

function qty($value): string
{
    $number = (float) ($value ?? 0);
    $text = number_format($number, 3, '.', ',');
    $text = rtrim(rtrim($text, '0'), '.');
    if ($text === '' || $text === '-0') {
        $text = '0';
    }
    return strtr($text, [',' => 'X', '.' => ',', 'X' => '.']);
}

function signed_qty($value): string
{
    $number = (float) ($value ?? 0);
    $sign = $number > 0 ? '+' : ($number < 0 ? '-' : '');
    return $sign . qty(abs($number));
}

function fecha($value, bool $withTime = true): string
{
    if (!$value) {
        return '—';
    }
    $raw = substr((string) $value, 0, 19);
    $moment = null;
    foreach (['Y-m-d H:i:s', 'Y-m-d'] as $format) {
        $parsed = DateTime::createFromFormat('!' . $format, $raw);
        if ($parsed !== false) {
            $moment = $parsed;
            break;
        }
    }
    if ($moment === null) {
        return (string) $value;
    }
    return $moment->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
}

function csv_number($value, int $decimals = 3): string
{
    $text = rtrim(rtrim(number_format((float) ($value ?? 0), $decimals, '.', ''), '0'), '.');
    return str_replace('.', ',', $text !== '' ? $text : '0');
}

function parse_number($value, string $label, float $default = 0.0): float
{
    $text = trim(str_replace(',', '.', (string) ($value ?? '')));
    if ($text === '') {
        return $default;
    }
    if (!is_numeric($text)) {
        throw new ValidationError('«' . $label . '» debe ser un número válido.');
    }
    $number = (float) $text;
    if (!is_finite($number)) {
        throw new ValidationError('«' . $label . '» debe ser un número válido.');
    }
    return $number;
}

function valid_date($value): string
{
    $value = trim((string) ($value ?? ''));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return '';
    }
    [$year, $month, $day] = array_map('intval', explode('-', $value));
    return checkdate($month, $day, $year) ? $value : '';
}

/**
 * Construye una URL con parámetros, omitiendo los vacíos.
 */
function app_link(string $path, array $params = []): string
{
    $clean = [];
    foreach ($params as $key => $value) {
        if ($value === null || $value === '' || $value === false) {
            continue;
        }
        $clean[$key] = $value;
    }
    return $path . ($clean ? '?' . http_build_query($clean, '', '&', PHP_QUERY_RFC3986) : '');
}

function safe_next($value, string $default = '/'): string
{
    $value = (string) ($value ?? '');
    if (preg_match('/[\r\n\x00]/', $value)) {
        return $default;
    }
    if ($value !== '' && $value[0] === '/' && !str_starts_with($value, '//')) {
        return $value;
    }
    return $default;
}

function redirect(string $path, ?string $ok = null, ?string $error = null): never
{
    $params = [];
    if ($ok !== null && $ok !== '') {
        $params['ok'] = $ok;
    }
    if ($error !== null && $error !== '') {
        $params['error'] = $error;
    }
    if ($params) {
        $path .= (str_contains($path, '?') ? '&' : '?') . http_build_query($params);
    }
    header('Location: ' . $path, true, 303);
    exit;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_username(): string
{
    return (string) ($_SESSION['username'] ?? '');
}

function require_login(): void
{
    if (is_logged_in()) {
        return;
    }
    $next = $_SERVER['REQUEST_URI'] ?? '/';
    redirect('/login?next=' . urlencode($next));
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = (string) $user['username'];
    unset($_SESSION['login_attempts']);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = (string) ($_POST['_csrf'] ?? '');
    if ($token === '' || !hash_equals(csrf_token(), $token)) {
        throw new HttpError(403, 'La sesión expiró o el formulario no es válido. Volvé a intentarlo.');
    }
}

function field_value($source, string $key, $default = ''): string
{
    if (!is_array($source) || !array_key_exists($key, $source) || $source[$key] === null) {
        return (string) $default;
    }
    return (string) $source[$key];
}

// ---------------------------------------------------------------------------
// Iconos (SVG en línea, estilo trazo)
// ---------------------------------------------------------------------------

function icon(string $name, int $size = 18, string $cls = ''): string
{
    static $icons = [
        'dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'package' => '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
        'swap' => '<path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/>',
        'tags' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
        'chart' => '<line x1="12" x2="12" y1="20" y2="10"/><line x1="18" x2="18" y1="20" y2="4"/><line x1="6" x2="6" y1="20" y2="16"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'pencil' => '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>',
        'trash' => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
        'alert' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/>',
        'check' => '<path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/>',
        'arrow-down' => '<circle cx="12" cy="12" r="10"/><path d="M12 8v8"/><path d="m8 12 4 4 4-4"/>',
        'arrow-up' => '<circle cx="12" cy="12" r="10"/><path d="M12 16V8"/><path d="m8 12 4-4 4 4"/>',
        'sliders' => '<line x1="4" x2="4" y1="21" y2="14"/><line x1="4" x2="4" y1="10" y2="3"/><line x1="12" x2="12" y1="21" y2="12"/><line x1="12" x2="12" y1="8" y2="3"/><line x1="20" x2="20" y1="21" y2="16"/><line x1="20" x2="20" y1="12" y2="3"/><line x1="2" x2="6" y1="14" y2="14"/><line x1="10" x2="14" y1="8" y2="8"/><line x1="18" x2="22" y1="16" y2="16"/>',
        'left' => '<path d="m15 18-6-6 6-6"/>',
        'right' => '<path d="m9 18 6-6-6-6"/>',
        'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'restore' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
        'filter' => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
        'printer' => '<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3h12v6"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
        'wallet' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'lock' => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    ];

    $body = $icons[$name] ?? '';
    $extra = $cls !== '' ? ' class="' . e($cls) . '"' : '';
    return '<svg' . $extra . ' xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" '
        . 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}
