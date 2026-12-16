<?php
require_once __DIR__ . '/db.php';

const ORDER_STATUSES = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

/* ---------- Session ---------- */
function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }
}

/* ---------- Output / helpers ---------- */
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function money($n): string
{
    $n = (float)$n;
    return 'Rs. ' . number_format($n, fmod($n, 1.0) == 0.0 ? 0 : 2);
}

/** URL of a file inside the project, e.g. url('assets/css/store.css') -> /IronForge/assets/css/store.css */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function fmt_date($d, bool $time = false): string
{
    if (!$d) return '-';
    return date($time ? 'd M Y, h:i A' : 'd M Y', strtotime($d));
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_render(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $out .= '<div class="alert alert-' . e($f['type']) . '" role="alert">' . e($f['msg'])
              . '<button type="button" class="alert-close" aria-label="Close">&times;</button></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) {
        http_response_code(419);
        die('Invalid or expired form token. Go back, refresh the page and try again.');
    }
}

/* ---------- Authentication / authorization ---------- */
function require_login(): array
{
    start_session();
    if (empty($_SESSION['admin_id'])) {
        redirect(url('admin/login.php'));
    }
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        start_session();
        flash('warning', 'Your session expired. Please log in again.');
        redirect(url('admin/login.php'));
    }
    $_SESSION['last_activity'] = time();

    $admin = fetch_one('SELECT id, name, username, email, mobile, role, last_login FROM admins WHERE id = ? AND is_active = 1', [$_SESSION['admin_id']]);
    if (!$admin) { // account removed or disabled
        session_unset();
        session_destroy();
        start_session();
        redirect(url('admin/login.php'));
    }
    return $admin;
}

/* ---------- Pagination ---------- */
function paginate(int $total, int $perPage = PER_PAGE): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per' => $perPage, 'total' => $total];
}

/** Build a URL to the current page, overriding some query params. */
function url_with(array $over = []): string
{
    $q = array_merge($_GET, $over);
    foreach ($q as $k => $v) {
        if ($v === '' || $v === null) unset($q[$k]);
    }
    return strtok($_SERVER['REQUEST_URI'], '?') . ($q ? '?' . http_build_query($q) : '');
}

function pagination_html(array $p): string
{
    if ($p['pages'] <= 1) return '';
    $h = '<nav class="pagination" aria-label="Pagination">';
    $h .= $p['page'] > 1 ? '<a href="' . e(url_with(['page' => $p['page'] - 1])) . '">&laquo; Prev</a>' : '<span class="disabled">&laquo; Prev</span>';
    $start = max(1, $p['page'] - 2);
    $end   = min($p['pages'], $p['page'] + 2);
    if ($start > 1) $h .= '<a href="' . e(url_with(['page' => 1])) . '">1</a>' . ($start > 2 ? '<span class="dots">&hellip;</span>' : '');
    for ($i = $start; $i <= $end; $i++) {
        $h .= $i === $p['page'] ? '<span class="current">' . $i . '</span>' : '<a href="' . e(url_with(['page' => $i])) . '">' . $i . '</a>';
    }
    if ($end < $p['pages']) $h .= ($end < $p['pages'] - 1 ? '<span class="dots">&hellip;</span>' : '') . '<a href="' . e(url_with(['page' => $p['pages']])) . '">' . $p['pages'] . '</a>';
    $h .= $p['page'] < $p['pages'] ? '<a href="' . e(url_with(['page' => $p['page'] + 1])) . '">Next &raquo;</a>' : '<span class="disabled">Next &raquo;</span>';
    $h .= '</nav>';
    $from = $p['total'] ? $p['offset'] + 1 : 0;
    $to   = min($p['total'], $p['offset'] + $p['per']);
    return $h . '<p class="muted small center">Showing ' . $from . '-' . $to . ' of ' . $p['total'] . '</p>';
}

/** Sortable table header link. */
function sort_link(string $label, string $col, string $curSort, string $curDir): string
{
    $dir   = ($curSort === $col && $curDir === 'asc') ? 'desc' : 'asc';
    $arrow = $curSort === $col ? ($curDir === 'asc' ? ' &#9650;' : ' &#9660;') : '';
    return '<a class="sort" href="' . e(url_with(['sort' => $col, 'dir' => $dir, 'page' => 1])) . '">' . e($label) . $arrow . '</a>';
}

/** Validate sort params against a whitelist (column => SQL expression). */
function sort_params(array $allowed, string $defaultCol, string $defaultDir = 'desc'): array
{
    $col = $_GET['sort'] ?? $defaultCol;
    if (!isset($allowed[$col])) $col = $defaultCol;
    $dir = strtolower($_GET['dir'] ?? $defaultDir) === 'asc' ? 'asc' : 'desc';
    return [$col, $dir, $allowed[$col] . ' ' . strtoupper($dir)];
}

function status_badge(string $s): string
{
    return '<span class="badge badge-' . e($s) . '">' . e(ucfirst($s)) . '</span>';
}

function stars(int $n): string
{
    return '<span class="stars" title="' . $n . ' / 5">' . str_repeat('&#9733;', $n) . str_repeat('&#9734;', 5 - $n) . '</span>';
}

function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s ?: 'item';
}

/* ---------- Image upload (validates, resizes with GD, stores) ---------- */
/**
 * @return array [filename|null, error|null]
 */
function handle_image_upload(array $file): array
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK)       return [null, 'Image upload failed. Please try again.'];
    if ($file['size'] > MAX_UPLOAD_BYTES)       return [null, 'Image is too large (maximum 2 MB).'];

    $info = @getimagesize($file['tmp_name']);
    $map  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($map[$info[2]])) return [null, 'Only JPG, PNG, GIF or WEBP images are allowed.'];

    if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
    $ext  = $map[$info[2]];
    $name = 'p_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = UPLOAD_DIR . $name;

    // Resize (keep aspect ratio) when GD is available.
    [$w, $h] = $info;
    $loaders = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_GIF => 'imagecreatefromgif', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    $savers  = ['jpg' => 'imagejpeg', 'png' => 'imagepng', 'gif' => 'imagegif', 'webp' => 'imagewebp'];
    $load = $loaders[$info[2]];

    if (extension_loaded('gd') && function_exists($load) && function_exists($savers[$ext])) {
        $src = @$load($file['tmp_name']);
        if ($src) {
            $scale = min(1, IMG_MAX_SIZE / max($w, $h));
            $nw = max(1, (int)round($w * $scale));
            $nh = max(1, (int)round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            if (in_array($ext, ['png', 'gif', 'webp'], true)) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
            }
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $ok = $ext === 'jpg' ? imagejpeg($dst, $dest, 85) : $savers[$ext]($dst, $dest);
            imagedestroy($src);
            imagedestroy($dst);
            return $ok ? [$name, null] : [null, 'Could not save the image.'];
        }
    }
    return move_uploaded_file($file['tmp_name'], $dest) ? [$name, null] : [null, 'Could not save the image.'];
}

function delete_image(?string $name): void
{
    if ($name && preg_match('/^p_[a-f0-9]+\.(jpg|png|gif|webp)$/', $name)) {
        @unlink(UPLOAD_DIR . $name);
    }
}

/** Product picture: uploaded photo first, then the built-in illustration, then a grey placeholder. */
function product_img(?string $name, ?string $art = null): string
{
    if ($name && is_file(UPLOAD_DIR . $name)) return url(UPLOAD_URL . $name);
    if ($art && preg_match('/^[a-z0-9_-]+$/', $art)) {      // your own photo, e.g. assets/photos/dumbbell.jpg
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $x) {
            if (is_file(ROOT_DIR . "/assets/photos/$art.$x")) return url("assets/photos/$art.$x");
        }
    }
    if ($art && preg_match('/^[a-z0-9_-]+$/', $art) && is_file(ROOT_DIR . '/assets/images/' . $art . '.svg')) return url('assets/images/' . $art . '.svg');
    return url('assets/images/no-image.svg');
}

function low_stock_count(): int
{
    return (int)scalar('SELECT COUNT(*) FROM products WHERE stock <= low_stock_threshold');
}

/** Stops password guessing even if the attacker deletes cookies: max 20 tries per IP in 5 minutes. */
function throttle(string $what): void
{
    $file = sys_get_temp_dir() . '/if_' . md5(__DIR__ . $what . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $hits = array_filter(explode(',', (string)@file_get_contents($file)), fn($t) => (int)$t > time() - 300);
    if (count($hits) >= 20) {
        http_response_code(429);
        die('Too many attempts. Please wait 5 minutes and try again.');
    }
    $hits[] = time();
    @file_put_contents($file, implode(',', $hits), LOCK_EX);
}
