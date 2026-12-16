<?php
/**
 * Storefront helpers: customer session, shopping cart (kept in the PHP session), product queries.
 * Admin pages use includes/functions.php only.
 */
require_once __DIR__ . '/order_functions.php';
start_session();

/* ---------- Customer account ---------- */
function customer_current(): ?array
{
    static $c = false;
    if ($c !== false) return $c;
    $c = null;
    if (!empty($_SESSION['customer_id'])) {
        $c = fetch_one('SELECT id, name, email, phone, city, address FROM customers WHERE id = ?', [$_SESSION['customer_id']]);
        if (!$c) unset($_SESSION['customer_id']);
    }
    return $c;
}

/** Only allow redirects to our own pages (prevents open-redirect tricks). */
function safe_next(?string $next, string $default = 'index.php'): string
{
    $next = (string)$next;
    return preg_match('/^[a-z_]+\.php(\?[\w=&%.+\-]*)?$/', $next) ? $next : $default;
}

function require_customer(string $next = ''): array
{
    $c = customer_current();
    if (!$c) {
        flash('warning', 'Please log in to continue.');
        redirect(url('login.php') . ($next !== '' ? '?next=' . urlencode($next) : ''));
    }
    return $c;
}

/* ---------- Cart: $_SESSION['cart'] = ["id~size~color" => quantity] ---------- */
function cart_raw(): array
{
    return isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
}

function cart_count(): int
{
    return array_sum(cart_raw());
}

function options_list(?string $csv): array
{
    return array_values(array_filter(array_map('trim', explode(',', (string)$csv)), 'strlen'));
}

/** Units of one product already in the cart, across all its variations. */
function cart_units(array $cart, int $pid, string $except = ''): int
{
    $n = 0;
    foreach ($cart as $k => $q) if ((int)$k === $pid && (string)$k !== $except) $n += $q;
    return $n;
}

/** @return string|null error message */
function cart_add(int $pid, int $qty, string $size = '', string $color = ''): ?string
{
    $p = fetch_one("SELECT id, name, stock, sizes, colors FROM products WHERE id = ? AND status = 'active'", [$pid]);
    if (!$p) return 'That product is not available.';
    $sizes = options_list($p['sizes']); $colors = options_list($p['colors']);
    if (!in_array($size, $sizes, true))  $size  = $sizes[0] ?? '';    // listing page adds the first option
    if (!in_array($color, $colors, true)) $color = $colors[0] ?? '';
    $cart = cart_raw();
    $key  = "$pid~$size~$color";
    $room = (int)$p['stock'] - cart_units($cart, $pid, $key);
    if ($room <= 0) return '"' . $p['name'] . '" has no more units in stock.';
    $cart[$key] = min(MAX_QTY_PER_ITEM, $room, ($cart[$key] ?? 0) + max(1, $qty));
    $_SESSION['cart'] = $cart;
    return null;
}

function cart_set(string $key, int $qty): void
{
    $cart = cart_raw();
    if ($qty <= 0) { unset($cart[$key]); }
    elseif (isset($cart[$key])) {
        $stock = (int)scalar('SELECT stock FROM products WHERE id = ?', [(int)$key]);
        $cart[$key] = max(1, min($qty, MAX_QTY_PER_ITEM, $stock - cart_units($cart, (int)$key, $key)));
    }
    $_SESSION['cart'] = $cart;
}

/** Cart lines with live product data. Unavailable products are dropped from the cart. */
function cart_lines(): array
{
    $cart = cart_raw();
    if (!$cart) return [];
    $ids = array_values(array_unique(array_map('intval', array_keys($cart))));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $rows = [];
    foreach (fetch_all("SELECT id, name, price, stock, image, art FROM products WHERE id IN ($in) AND status = 'active'", $ids) as $r) {
        $rows[(int)$r['id']] = $r;
    }
    $lines = []; $clean = [];
    foreach ($cart as $key => $qty) {
        $parts = explode('~', (string)$key) + [1 => '', 2 => ''];
        $pid = (int)$parts[0];
        if (!isset($rows[$pid])) continue;
        $p = $rows[$pid];
        $qty = max(1, min((int)$qty, MAX_QTY_PER_ITEM));
        $clean[$key] = $qty;
        $lines[] = ['key' => (string)$key, 'id' => $pid, 'name' => $p['name'], 'variant' => implode(' / ', array_filter([$parts[1], $parts[2]], 'strlen')),
                    'price' => (float)$p['price'], 'qty' => $qty, 'stock' => (int)$p['stock'],
                    'subtotal' => (float)$p['price'] * $qty, 'img' => product_img($p['image'], $p['art'])];
    }
    $_SESSION['cart'] = $clean;
    return $lines;
}

function cart_subtotal(array $lines): float
{
    return array_sum(array_column($lines, 'subtotal'));
}

/** The applied promo code, if it is still valid for this subtotal. */
function cart_coupon(float $subtotal): ?array
{
    return empty($_SESSION['promo']) ? null : find_coupon($_SESSION['promo'], $subtotal);
}

/* ---------- Products / reviews ---------- */
function sale_tag(array $p): bool
{
    return !empty($p['old_price']) && (float)$p['old_price'] > (float)$p['price'];
}

/** Average rating and number of approved reviews per product id. */
function rating_map(array $ids): array
{
    if (!$ids) return [];
    $in = implode(',', array_fill(0, count($ids), '?'));
    $map = [];
    foreach (fetch_all("SELECT product_id, AVG(rating) avg_r, COUNT(*) n FROM reviews WHERE type = 'review' AND status = 'approved' AND product_id IN ($in) GROUP BY product_id", array_map('intval', $ids)) as $r) {
        $map[(int)$r['product_id']] = ['avg' => round((float)$r['avg_r'], 1), 'n' => (int)$r['n']];
    }
    return $map;
}

function rating_stars(float $avg): string
{
    $r = (int)round($avg);
    return str_repeat('&#9733;', $r) . str_repeat('&#9734;', 5 - $r);
}

/** One product card (used on home, shop and "you may also like"). $ratings is the result of rating_map(). */
function product_card(array $p, array $ratings = []): string
{
    $id   = (int)$p['id'];
    $img  = product_img($p['image'], $p['art']);
    $out  = (int)$p['stock'] <= 0;
    $h  = '<div class="card">';
    if ($out) $h .= '<span class="tag out">Sold out</span>'; elseif (sale_tag($p)) $h .= '<span class="tag">Sale</span>';
    $h .= '<button type="button" class="fav" data-fav="' . $id . '" title="Add to favourites" aria-label="Add to favourites">&#9829;</button>';
    $h .= '<a href="product.php?id=' . $id . '"><img src="' . e($img) . '" alt="' . e($p['name']) . '" loading="lazy"></a>';
    $h .= '<div class="cb"><small>' . e($p['category'] ?? 'Gear') . '</small><h3><a href="product.php?id=' . $id . '">' . e($p['name']) . '</a></h3>';
    if (isset($ratings[$id])) $h .= '<div class="rate" title="' . $ratings[$id]['avg'] . ' / 5"><span class="stars">' . rating_stars($ratings[$id]['avg']) . '</span> <small>(' . $ratings[$id]['n'] . ')</small></div>';
    $h .= '<div class="price">' . e(money($p['price'])) . (sale_tag($p) ? '<s>' . e(money($p['old_price'])) . '</s>' : '') . '</div>';
    $h .= '<div class="btns">';
    if ($out) {
        $h .= '<button class="btn" disabled>Out of stock</button>';
    } else {
        $h .= '<form method="post" action="cart.php" class="addform">' . csrf_field() . '<input type="hidden" name="action" value="add"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="back" value="' . e(basename($_SERVER['SCRIPT_NAME']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')) . '"><button class="btn">Add to Cart</button></form>';
    }
    $h .= '<a class="btn ghost" href="product.php?id=' . $id . '">View Details</a></div></div></div>';
    return $h;
}

/** Base SELECT for storefront product listings. */
const PRODUCT_SELECT = "SELECT p.*, c.name AS category FROM products p LEFT JOIN categories c ON c.id = p.category_id";

/** Products are visible in the shop when they are active and their category is not switched off. */
const PRODUCT_VISIBLE = "p.status = 'active' AND (c.id IS NULL OR c.status = 'active')";

/* ---------- Small form helpers ---------- */
function fbad(array $err, string $k): string
{
    return isset($err[$k]) ? ' bad' : '';
}

function ferr(array $err, string $k): string
{
    return '<span class="err">' . e($err[$k] ?? '') . '</span>';
}

/** Old value of a form field (from the last POST) or a default. */
function old(string $k, $default = ''): string
{
    return e($_POST[$k] ?? $default);
}
