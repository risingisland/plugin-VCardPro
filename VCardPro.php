<?php if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

/*
Plugin Name: VCard Pro
Description: Digital business cards - Add to contacts (VCF), scan QR code, install as "Chrome App" (PWA).
Version: 1.5
Author: risingisland
Author URI: https://ko-fi.com/ericmontgomery
*/

i18n_merge('VCardPro') || i18n_merge('VCardPro', 'en_US');

// ─── Constants ───────────────────────────────────────────────────────────────
define('VCardPro_DB_PATH',    GSDATAOTHERPATH . 'VCardPro.db');
define('VCardPro_SLUG',       basename(__FILE__, '.php'));
define('VCardPro_PLUGIN_DIR', GSPLUGINPATH . VCardPro_SLUG . '/');
define('VCardPro_PLUGIN_URL', $SITEURL . 'plugins/' . VCardPro_SLUG . '/');
define('VCardPro_UPLOAD_DIR', GSDATAUPLOADPATH);
define('VCardPro_UPLOAD_URL', $SITEURL . 'data/uploads/');
define('VCardPro_THUMB_DIR',  GSTHUMBNAILPATH);
define('VCardPro_THUMB_URL',  $SITEURL . 'data/thumbs/');

// ─── Bootstrap ───────────────────────────────────────────────────────────────

register_plugin(
	VCardPro_SLUG,
	'VCard Pro',
	'1.5',
	'risingisland',
	'https://ko-fi.com/ericmontgomery',
	'Digital business cards - Add to contacts (VCF), scan QR code, install as "Chrome App" (PWA).',
	'pages',
	'VCardPro_admin_page'
);

add_action('pages-sidebar', 'createSideMenu', array(
	VCardPro_SLUG,
	i18n_r('VCardPro/lang_Menu_Title') . ' <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="22" height="22" viewBox="0 0 28 28"><path d="M0 0h28v28H0z" fill="none"/><g fill="none"><rect x="2" y="6" width="24" height="17" rx="3" fill="url(#SVGvcpA)"/><circle cx="9" cy="14.5" r="3" fill="#fff" opacity=".9"/><path d="M4.5 20c0-2.5 2-4 4.5-4s4.5 1.5 4.5 4" stroke="#fff" stroke-width="1.4" stroke-linecap="round" opacity=".9" fill="none"/><rect x="16" y="11" width="7" height="1.6" rx=".8" fill="#fff" opacity=".85"/><rect x="16" y="14.5" width="7" height="1.6" rx=".8" fill="#fff" opacity=".85"/><rect x="16" y="18" width="4.5" height="1.6" rx=".8" fill="#fff" opacity=".85"/><defs><linearGradient id="SVGvcpA" x1="2" x2="26" y1="6" y2="23" gradientUnits="userSpaceOnUse"><stop stop-color="#0094f0"/><stop offset="1" stop-color="#2764e7"/></linearGradient></defs></g></svg>',
	'?id=' . VCardPro_SLUG
));

VCardPro_init_db();

// Serve .vcf/manifest/icon/service-worker responses from any front-end page
add_action('index-pretemplate', 'VCardPro_front_end_intercept');

// ── Early AJAX intercept ──────────────────────────────────────────────────────
if (
	!empty($_REQUEST['vc_action']) &&
	isset($_GET['id']) && $_GET['id'] === VCardPro_SLUG
) {
	VCardPro_handle_ajax($_REQUEST['vc_action']);
	exit;
}

// ─────────────────────────────────────────────────────────────────────────────
// DATABASE
// ─────────────────────────────────────────────────────────────────────────────

function VCardPro_db() {
	static $db = null;
	if ($db === null) {
		$db = new SQLite3(VCardPro_DB_PATH);
		$db->busyTimeout(5000);
		$db->exec('PRAGMA journal_mode=WAL;');
	}
	return $db;
}

function VCardPro_init_db() {
	$db = VCardPro_db();
	$db->exec("
		CREATE TABLE IF NOT EXISTS vc_cards (
			id       INTEGER PRIMARY KEY AUTOINCREMENT,
			slug     TEXT    NOT NULL UNIQUE,
			enabled  INTEGER NOT NULL DEFAULT 1,
			settings TEXT    NOT NULL DEFAULT '{}',
			created  INTEGER NOT NULL DEFAULT (strftime('%s','now')),
			updated  INTEGER NOT NULL DEFAULT (strftime('%s','now'))
		);
	");
}

// ─────────────────────────────────────────────────────────────────────────────
// CSRF & AUTH HELPERS
// ─────────────────────────────────────────────────────────────────────────────

function VCardPro_get_token() {
	if (function_exists('get_nonce')) {
		return get_nonce('vcp_action', 'vcardpro');
	}
	if (function_exists('create_nonce')) {
		return create_nonce('vcp_action', 'vcardpro');
	}
	return 'vcp_token';
}

function VCardPro_check_admin_auth_or_die() {
	if (!function_exists('cookie_check') && defined('GSADMININCPATH') && file_exists(GSADMININCPATH . 'inc/cookie_functions.php')) {
		require_once(GSADMININCPATH . 'inc/cookie_functions.php');
	}

	$is_admin = function_exists('cookie_check') ? cookie_check() : false;

	if (!$is_admin) {
		header('Content-Type: application/json; charset=utf-8');
		http_response_code(403);
		echo json_encode(['ok' => false, 'msg' => 'Access denied: please log in to admin.']);
		exit;
	}

	$nonce = $_POST['vcp_nonce'] ?? $_GET['vcp_nonce'] ?? '';
	$valid_nonce = false;

	if (function_exists('check_nonce') && !empty($nonce)) {
		try {
			$valid_nonce = check_nonce($nonce, 'vcp_action', 'vcardpro')
			            || check_nonce($nonce, 'vcp_action')
			            || check_nonce($nonce, 'load.php?id=' . VCardPro_SLUG);
		} catch (\Throwable $e) {}
	}

	if (!$valid_nonce && !$is_admin) {
		header('Content-Type: application/json; charset=utf-8');
		http_response_code(403);
		echo json_encode(['ok' => false, 'msg' => 'Security check failed. Please refresh.']);
		exit;
	}
}

function VCardPro_sanitize_folder($folder) {
	$folder = str_replace('\\', '/', (string)$folder);
	$parts = explode('/', $folder);
	$clean = [];
	foreach ($parts as $p) {
		$p = trim($p);
		if ($p === '' || $p === '.' || $p === '..') continue;
		$p = preg_replace('/[^A-Za-z0-9 _\-\.]/', '-', $p);
		$clean[] = $p;
	}
	return implode('/', $clean);
}

function VCardPro_encode_path($path) {
	return implode('/', array_map('rawurlencode', explode('/', (string)$path)));
}

function VCardPro_image_url($rel) {
	$rel = trim((string)$rel, '/');
	return $rel === '' ? '' : VCardPro_UPLOAD_URL . VCardPro_encode_path($rel);
}

function VCardPro_generate_thumb($dir, $name) {
	static $loaded = false;
	if (!$loaded) {
		$imgmanip = GSADMININCPATH . 'imagemanipulation.php';
		if (!file_exists($imgmanip)) return false;
		require_once($imgmanip);
		$loaded = true;
	}
	if (!function_exists('genStdThumb')) return false;
	try {
		@genStdThumb($dir, $name);
	} catch (\Throwable $e) {
		return false;
	}
	return true;
}

function VCardPro_thumb_url($rel, $generate = false) {
	$rel = trim((string)$rel, '/');
	if ($rel === '' || strpos('/' . $rel . '/', '/../') !== false) return '';

	$dir       = dirname($rel);
	$dir       = ($dir === '.' || $dir === '') ? '' : $dir . '/';
	$name      = basename($rel);
	$thumb_rel = $dir . 'thumbnail.' . $name;

	if (!file_exists(VCardPro_THUMB_DIR . $thumb_rel) && $generate && file_exists(VCardPro_UPLOAD_DIR . $rel)) {
		VCardPro_generate_thumb($dir, $name);
	}

	if (file_exists(VCardPro_THUMB_DIR . $thumb_rel)) {
		return VCardPro_THUMB_URL . VCardPro_encode_path($thumb_rel);
	}
	return VCardPro_image_url($rel);
}

// ─────────────────────────────────────────────────────────────────────────────
// DATA HELPERS
// ─────────────────────────────────────────────────────────────────────────────

function VCardPro_get_cards() {
	$db  = VCardPro_db();
	$res = $db->query("SELECT * FROM vc_cards ORDER BY updated DESC");
	$out = [];
	while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $out[] = $row; }
	return $out;
}

function VCardPro_get_card($id) {
	$db   = VCardPro_db();
	$stmt = $db->prepare("SELECT * FROM vc_cards WHERE id = :id LIMIT 1");
	$stmt->bindValue(':id', (int)$id, SQLITE3_INTEGER);
	$res  = $stmt->execute();
	return $res ? $res->fetchArray(SQLITE3_ASSOC) : null;
}

function VCardPro_get_card_by_slug($slug) {
	$db   = VCardPro_db();
	$stmt = $db->prepare("SELECT * FROM vc_cards WHERE slug = :s LIMIT 1");
	$stmt->bindValue(':s', $slug, SQLITE3_TEXT);
	$res  = $stmt->execute();
	return $res ? $res->fetchArray(SQLITE3_ASSOC) : null;
}

function VCardPro_slugify($str) {
	$str = strtolower(trim($str));
	$str = preg_replace('/[^a-z0-9\-]+/', '-', $str);
	return trim($str, '-');
}

// Default card settings
function VCardPro_default_settings() {
	return [
		'name'                => '',
		'first_name'          => '',
		'last_name'           => '',
		'slogan'              => '',
		'title'               => '',
		'company'             => '',
		'description'         => '',
		'photo'               => '',
		'logo'                => '',
		'header_type'         => 'none',
		'header_image'        => '',
		'header_youtube'      => '',
		'email'               => '',
		'phone'               => '',
		'mobile'              => '',
		'whatsapp'            => '',
		'address'             => '',
		'social_web'          => '',
		'social_fb'           => '',
		'social_insta'        => '',
		'social_linkedin'     => '',
		'social_youtube'      => '',
		'social_x'            => '',
		'show_map'            => false,
		'theme_color'         => '#2764e7',
		'services_carousel'   => false,
		'products_carousel'   => false,
		'gallery_carousel'    => false,
		'services'            => [],
		'products'            => [],
		'gallery'             => [],
		'custom_links_title'  => '',
		'custom_links'        => [],
		'additional_title'    => '',
		'additional_info'     => '',
		'section_order'       => ['custom_links', 'services', 'products', 'gallery', 'additional_info'],
		'hours'               => VCardPro_default_hours_shape(),
	];
}

function VCardPro_default_hours_shape() {
	$day = ['closed' => false, 'ranges' => [['open' => '', 'close' => ''], ['open' => '', 'close' => '']]];
	return ['mon' => $day, 'tue' => $day, 'wed' => $day, 'thu' => $day, 'fri' => $day, 'sat' => $day, 'sun' => $day];
}

function VCardPro_hours_days() {
	return [
		'mon' => 'VCardPro/lang_Day_Mon', 'tue' => 'VCardPro/lang_Day_Tue', 'wed' => 'VCardPro/lang_Day_Wed',
		'thu' => 'VCardPro/lang_Day_Thu', 'fri' => 'VCardPro/lang_Day_Fri', 'sat' => 'VCardPro/lang_Day_Sat',
		'sun' => 'VCardPro/lang_Day_Sun',
	];
}

function VCardPro_sanitize_repeat_items($json) {
	$items = json_decode((string)$json, true);
	if (!is_array($items)) return [];

	$out = [];
	foreach (array_slice($items, 0, 24) as $item) {
		if (!is_array($item)) continue;
		$image = VCardPro_sanitize_folder($item['image'] ?? '');
		$title = trim(strip_tags((string)($item['title'] ?? '')));
		$desc  = trim(strip_tags((string)($item['description'] ?? '')));
		if ($image === '' && $title === '' && $desc === '') continue;
		$out[] = ['image' => $image, 'title' => $title, 'description' => $desc];
	}
	return $out;
}

function VCardPro_sanitize_gallery_items($json) {
	$items = json_decode((string)$json, true);
	if (!is_array($items)) return [];

	$out = [];
	foreach (array_slice($items, 0, 40) as $item) {
		if (!is_array($item)) continue;
		$image = VCardPro_sanitize_folder($item['image'] ?? '');
		if ($image === '') continue;
		$caption = trim(strip_tags((string)($item['caption'] ?? '')));
		$out[] = ['image' => $image, 'caption' => $caption];
	}
	return $out;
}

function VCardPro_sanitize_custom_links($json) {
	$items = json_decode((string)$json, true);
	if (!is_array($items)) return [];

	$out = [];
	foreach (array_slice($items, 0, 20) as $item) {
		if (!is_array($item)) continue;
		$url = trim((string)($item['url'] ?? ''));
		if ($url === '') continue;
		$label = trim(strip_tags((string)($item['label'] ?? '')));
		$icon  = VCardPro_sanitize_folder($item['icon'] ?? '');
		$out[] = ['label' => $label, 'url' => $url, 'icon' => $icon];
	}
	return $out;
}

function VCardPro_sanitize_section_order($raw) {
	$valid = ['custom_links', 'services', 'products', 'gallery', 'additional_info'];
	if (is_string($raw)) {
		$raw = json_decode($raw, true);
	}
	if (!is_array($raw)) return $valid;

	$clean = [];
	foreach ($raw as $sec) {
		if (in_array($sec, $valid, true) && !in_array($sec, $clean, true)) {
			$clean[] = $sec;
		}
	}
	foreach ($valid as $sec) {
		if (!in_array($sec, $clean, true)) {
			$clean[] = $sec;
		}
	}
	return $clean;
}

// Allowed tags for Autumn-Note HTML sanitized content
function VCardPro_sanitize_html($html) {
	$allowed = '<p><br><b><strong><i><em><u><s><a><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><hr><span><div>';
	return trim(strip_tags((string)$html, $allowed));
}

function VCardPro_sanitize_hex_color($color) {
	$color = trim((string)$color);
	if ($color === '') return '#2764e7';
	if ($color[0] !== '#') $color = '#' . $color;
	if (preg_match('/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $color, $m)) {
		$color = '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
	}
	return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? strtolower($color) : '#2764e7';
}

function VCardPro_tint_hex_color($hex, $amount) {
	$hex = ltrim(VCardPro_sanitize_hex_color($hex), '#');
	$r = hexdec(substr($hex, 0, 2));
	$g = hexdec(substr($hex, 2, 2));
	$b = hexdec(substr($hex, 4, 2));
	$mix = function($channel) use ($amount) {
		return (int)round($channel * $amount + 255 * (1 - $amount));
	};
	return sprintf('#%02x%02x%02x', $mix($r), $mix($g), $mix($b));
}

function VCardPro_sanitize_hours($raw) {
	$raw = is_array($raw) ? $raw : [];
	$out = [];
	foreach (array_keys(VCardPro_hours_days()) as $key) {
		$row        = is_array($raw[$key] ?? null) ? $raw[$key] : [];
		$raw_ranges = is_array($row['ranges'] ?? null) ? $row['ranges'] : [];
		$ranges     = [];
		for ($i = 0; $i < 2; $i++) {
			$r     = is_array($raw_ranges[$i] ?? null) ? $raw_ranges[$i] : [];
			$open  = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($r['open']  ?? '')) ? $r['open']  : '';
			$close = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($r['close'] ?? '')) ? $r['close'] : '';
			$ranges[] = ['open' => $open, 'close' => $close];
		}
		$out[$key] = ['closed' => !empty($row['closed']), 'ranges' => $ranges];
	}
	return $out;
}

function VCardPro_hours_today_key() {
	global $TIMEZONE;
	if (!empty($TIMEZONE) && function_exists('date_default_timezone_set')) {
		date_default_timezone_set($TIMEZONE);
	}
	$map = [1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri', 6 => 'sat', 7 => 'sun'];
	return $map[(int)date('N')];
}

function VCardPro_is_open_now($hours) {
	$today = VCardPro_hours_today_key();
	$day   = $hours[$today] ?? null;
	if (!$day || !empty($day['closed'])) return false;
	$now = date('H:i');
	foreach ((array)($day['ranges'] ?? []) as $r) {
		if (!empty($r['open']) && !empty($r['close']) && $now >= $r['open'] && $now <= $r['close']) return true;
	}
	return false;
}

function VCardPro_hours_configured($hours) {
	foreach ((array)$hours as $day) {
		if (!empty($day['closed'])) return true;
		foreach ((array)($day['ranges'] ?? []) as $r) {
			if (!empty($r['open']) && !empty($r['close'])) return true;
		}
	}
	return false;
}

// ─────────────────────────────────────────────────────────────────────────────
// VCF & PWA HELPERS
// ─────────────────────────────────────────────────────────────────────────────

function VCardPro_vcf_escape($text) {
	$text = (string)$text;
	$text = str_replace('\\', '\\\\', $text);
	$text = str_replace(["\r\n", "\n", "\r"], '\\n', $text);
	$text = str_replace(',', '\\,', $text);
	$text = str_replace(';', '\\;', $text);
	return $text;
}

function VCardPro_build_vcf($s, $page_url = '') {
	if (!empty($s['first_name']) || !empty($s['last_name'])) {
		$family = $s['last_name'];
		$given  = $s['first_name'];
	} else {
		$name_parts = array_values(array_filter(preg_split('/\s+/', trim($s['name'])), 'strlen'));
		if (count($name_parts) > 1) {
			$family = array_pop($name_parts);
			$given  = implode(' ', $name_parts);
		} else {
			$family = $name_parts[0] ?? '';
			$given  = '';
		}
	}

	$lines   = [];
	$lines[] = 'BEGIN:VCARD';
	$lines[] = 'VERSION:3.0';
	$lines[] = 'N:' . VCardPro_vcf_escape($family) . ';' . VCardPro_vcf_escape($given) . ';;;';
	$lines[] = 'FN:' . VCardPro_vcf_escape($s['name']);
	if ($s['title'])       $lines[] = 'TITLE:' . VCardPro_vcf_escape($s['title']);
	if ($s['company'])     $lines[] = 'ORG:' . VCardPro_vcf_escape($s['company']);
	if ($s['email'])       $lines[] = 'EMAIL;TYPE=INTERNET:' . VCardPro_vcf_escape($s['email']);
	if ($s['phone'])       $lines[] = 'TEL;TYPE=WORK,VOICE:' . VCardPro_vcf_escape($s['phone']);
	if ($s['mobile'])      $lines[] = 'TEL;TYPE=CELL:' . VCardPro_vcf_escape($s['mobile']);
	if ($s['whatsapp'] && $s['whatsapp'] !== $s['mobile']) {
		$lines[] = 'TEL;TYPE=CELL:' . VCardPro_vcf_escape($s['whatsapp']);
	}
	if ($s['social_web'])  $lines[] = 'URL:' . VCardPro_vcf_escape($s['social_web']);
	if ($page_url)         $lines[] = 'URL:' . VCardPro_vcf_escape($page_url);
	if ($s['address']) {
		$addr = str_replace(["\r\n", "\n"], ', ', $s['address']);
		$lines[] = 'ADR;TYPE=WORK:;;' . VCardPro_vcf_escape($addr) . ';;;;';
	}
	if (!empty($s['description'])) {
		$plain_desc = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $s['description'])));
		$lines[] = 'NOTE:' . VCardPro_vcf_escape($plain_desc);
	}
	$lines[] = 'END:VCARD';

	return implode("\r\n", $lines) . "\r\n";
}

function VCardPro_page_link($params) {
	global $SITEURL;
	return rtrim($SITEURL, '/') . '/index.php?' . http_build_query($params);
}

function VCardPro_current_page_url() {
	global $SITEURL;
	$path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
	$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
	$host   = $_SERVER['HTTP_HOST'] ?? parse_url($SITEURL, PHP_URL_HOST);
	return $host ? ($scheme . $host . $path) : $SITEURL;
}

function VCardPro_same_origin_url($url) {
	$url = (string)$url;
	if ($url === '') return null;
	global $SITEURL;
	$site_host = parse_url($SITEURL, PHP_URL_HOST);
	$url_host  = parse_url($url, PHP_URL_HOST);
	return ($site_host && $url_host === $site_host) ? $url : null;
}

function VCardPro_process_vcf_download() {
	if (empty($_GET['vc_vcf'])) return;

	$slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($_GET['vc_vcf']));
	$card = $slug ? VCardPro_get_card_by_slug($slug) : null;
	if (!$card || !$card['enabled']) return;

	$s        = array_merge(VCardPro_default_settings(), json_decode($card['settings'], true) ?: []);
	$page_url = VCardPro_same_origin_url($_GET['vc_page'] ?? '') ?? '';
	$vcf      = VCardPro_build_vcf($s, $page_url);

	$filename = preg_replace('/[^A-Za-z0-9_\-]/', '_', $s['name'] ?: $slug);
	$filename = trim($filename, '_') ?: $slug;

	while (ob_get_level() > 0) ob_get_clean();
	header('Content-Type: text/vcard; charset=utf-8');
	header('Content-Disposition: attachment; filename="' . $filename . '.vcf"');
	header('Content-Length: ' . strlen($vcf));
	header('Cache-Control: no-store');
	echo $vcf;
	exit;
}

// ─────────────────────────────────────────────────────────────────────────────
// PWA
// ─────────────────────────────────────────────────────────────────────────────

function VCardPro_front_end_intercept() {
	VCardPro_process_vcf_download();
	VCardPro_process_manifest();
	VCardPro_process_icon();
	VCardPro_process_sw();
}

function VCardPro_process_manifest() {
	if (empty($_GET['vc_manifest'])) return;

	$slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($_GET['vc_manifest']));
	$card = $slug ? VCardPro_get_card_by_slug($slug) : null;
	if (!$card || !$card['enabled']) return;

	$s    = array_merge(VCardPro_default_settings(), json_decode($card['settings'], true) ?: []);
	$name = $s['name'] ?: $slug;
	$short_name = function_exists('mb_substr') ? mb_substr($name, 0, 12) : substr($name, 0, 12);

	global $SITEURL;
	$scope = parse_url($SITEURL, PHP_URL_PATH) ?: '/';

	$start_url = VCardPro_same_origin_url($_GET['vc_start'] ?? '') ?? VCardPro_current_page_url();

	$manifest = [
		'name'             => $name,
		'short_name'       => $short_name,
		'start_url'        => $start_url,
		'scope'            => $scope,
		'display'          => 'standalone',
		'background_color' => '#ffffff',
		'theme_color'      => VCardPro_sanitize_hex_color($s['theme_color']),
		'icons' => [
			['src' => VCardPro_page_link(['vc_icon' => $slug, 'size' => 192]), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
			['src' => VCardPro_page_link(['vc_icon' => $slug, 'size' => 512]), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
		],
	];

	while (ob_get_level() > 0) ob_get_clean();
	header('Content-Type: application/manifest+json');
	header('Cache-Control: no-cache');
	echo json_encode($manifest, JSON_UNESCAPED_SLASHES);
	exit;
}

function VCardPro_process_icon() {
	if (empty($_GET['vc_icon'])) return;
	if (!function_exists('imagecreatetruecolor')) return;

	$slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($_GET['vc_icon']));
	$card = $slug ? VCardPro_get_card_by_slug($slug) : null;
	if (!$card || !$card['enabled']) return;

	$s    = array_merge(VCardPro_default_settings(), json_decode($card['settings'], true) ?: []);
	$size = (int)($_GET['size'] ?? 192);
	$size = in_array($size, [180, 192, 512], true) ? $size : 192;

	$img = VCardPro_build_icon($s, $size);

	while (ob_get_level() > 0) ob_get_clean();
	header('Content-Type: image/png');
	header('Cache-Control: public, max-age=86400');
	imagepng($img);
	imagedestroy($img);
	exit;
}

function VCardPro_build_icon($s, $size) {
	$canvas = imagecreatetruecolor($size, $size);
	$hex    = ltrim(VCardPro_sanitize_hex_color($s['theme_color'] ?? ''), '#');
	$bg     = imagecolorallocate($canvas, hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)));
	imagefill($canvas, 0, 0, $bg);

	$source_file = $s['logo'] ?: $s['photo'];
	$source_path = $source_file ? VCardPro_UPLOAD_DIR . VCardPro_sanitize_folder($source_file) : '';
	$source_img  = ($source_path && file_exists($source_path)) ? @imagecreatefromstring((string)file_get_contents($source_path)) : false;

	if ($source_img) {
		$pw    = imagesx($source_img);
		$ph    = imagesy($source_img);
		$crop  = min($pw, $ph);
		$sx    = (int)(($pw - $crop) / 2);
		$sy    = (int)(($ph - $crop) / 2);
		$inset = (int)round($size * 0.09);
		$inner = $size - ($inset * 2);
		imagecopyresampled($canvas, $source_img, $inset, $inset, $sx, $sy, $inner, $inner, $crop, $crop);
		imagedestroy($source_img);
	} else {
		$white   = imagecolorallocate($canvas, 0xff, 0xff, 0xff);
		$cx      = (int)($size / 2);
		$head_d  = (int)($size * 0.28);
		$head_cy = (int)($size * 0.38);
		imagefilledellipse($canvas, $cx, $head_cy, $head_d, $head_d, $white);
		$body_w  = (int)($size * 0.62);
		$body_h  = (int)($size * 0.5);
		$body_cy = (int)($size * 0.86);
		imagefilledellipse($canvas, $cx, $body_cy, $body_w, $body_h, $white);
	}

	return $canvas;
}

function VCardPro_process_sw() {
	if (empty($_GET['vc_sw'])) return;

	while (ob_get_level() > 0) ob_get_clean();
	header('Content-Type: application/javascript; charset=utf-8');
	header('Service-Worker-Allowed: /');
	header('Cache-Control: no-cache');
	echo "self.addEventListener('install',function(e){self.skipWaiting();});\n";
	echo "self.addEventListener('activate',function(e){e.waitUntil(self.clients.claim());});\n";
	echo "self.addEventListener('fetch',function(e){});\n";
	exit;
}

function get_vcard_head($slug) {
	$card = VCardPro_get_card_by_slug($slug);
	if (!$card || !$card['enabled']) return;

	$s    = array_merge(VCardPro_default_settings(), json_decode($card['settings'], true) ?: []);
	$name = htmlspecialchars($s['name'] ?: $slug);

	$manifest_url = htmlspecialchars(VCardPro_page_link(['vc_manifest' => $slug, 'vc_start' => VCardPro_current_page_url()]));
	$icon_url     = htmlspecialchars(VCardPro_page_link(['vc_icon' => $slug, 'size' => 180]));

	echo '<link rel="manifest" href="' . $manifest_url . '">'
		. '<meta name="theme-color" content="' . htmlspecialchars(VCardPro_sanitize_hex_color($s['theme_color'])) . '">'
		. '<meta name="apple-mobile-web-app-capable" content="yes">'
		. '<meta name="apple-mobile-web-app-status-bar-style" content="default">'
		. '<meta name="apple-mobile-web-app-title" content="' . $name . '">'
		. '<link rel="apple-touch-icon" href="' . $icon_url . '">';
}

function VCardPro_register_service_worker() {
	static $registered = false;
	if ($registered) return;
	$registered = true;

	add_action('theme-footer', function() {
		$sw_url = VCardPro_page_link(['vc_sw' => 1]);
		echo '<script>if("serviceWorker" in navigator){navigator.serviceWorker.register(' . json_encode($sw_url) . ').catch(function(err){if(window.console)console.warn("VCardPro: service worker registration failed",err);});}</script>';
	});
}

// ─────────────────────────────────────────────────────────────────────────────
// QR CODE
// ─────────────────────────────────────────────────────────────────────────────

function VCardPro_qr_data_uri($text) {
	static $loaded = false;
	if (!$loaded) {
		require_once VCardPro_PLUGIN_DIR . 'vendor/qrcode/qrcode.php';
		$loaded = true;
	}
	if (!class_exists('QRCode') || !function_exists('imagepng')) return '';

	$qr  = new QRCode($text, ['s' => 'qr-m', 'sf' => 6, 'wq' => 2]);
	$img = $qr->render_image();
	ob_start();
	imagepng($img);
	$bytes = ob_get_clean();
	imagedestroy($img);

	return 'data:image/png;base64,' . base64_encode($bytes);
}

// ─────────────────────────────────────────────────────────────────────────────
// UPLOAD HELPERS
// ─────────────────────────────────────────────────────────────────────────────

function VCardPro_scan_uploads($subfolder = '') {
	$subfolder  = VCardPro_sanitize_folder($subfolder);
	$base_dir   = rtrim(VCardPro_UPLOAD_DIR, '/\\') . '/';
	$target_dir = $base_dir . ($subfolder !== '' ? $subfolder . '/' : '');

	$root_real = realpath(VCardPro_UPLOAD_DIR);
	$target_real = realpath($target_dir);
	if (!$target_real || strpos($target_real, $root_real) !== 0) {
		return ['folders' => [], 'images' => []];
	}

	$base_url   = rtrim(VCardPro_UPLOAD_URL, '/\\') . '/';
	$target_url = $base_url . ($subfolder !== '' ? implode('/', array_map('rawurlencode', explode('/', $subfolder))) . '/' : '');

	$folders = [];
	$images  = [];

	$dirs = glob($target_dir . '*', GLOB_ONLYDIR);
	if ($dirs) {
		foreach ($dirs as $d) {
			$name = basename($d);
			if ($name === '' || $name[0] === '.') continue;
			$folders[] = [
				'name' => $name,
				'path' => ($subfolder !== '' ? $subfolder . '/' : '') . $name,
			];
		}
	}

	$files = glob($target_dir . '*.{jpg,jpeg,png,gif,webp,JPG,JPEG,PNG,GIF,WEBP}', GLOB_BRACE);
	if ($files) {
		foreach ($files as $file) {
			$filename = basename($file);
			$rel_path = ($subfolder !== '' ? $subfolder . '/' : '') . $filename;
			$images[] = [
				'filename' => $rel_path,
				'basename' => $filename,
				'url'      => $target_url . rawurlencode($filename),
				'thumb'    => VCardPro_thumb_url($rel_path, true),
			];
		}
	}

	return ['folders' => $folders, 'images' => $images];
}

function VCardPro_handle_upload() {
	if (empty($_FILES['image']['name'])) return ['ok' => false, 'msg' => 'No file'];

	$file         = $_FILES['image'];
	$allowed_mime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
	$mime         = @mime_content_type($file['tmp_name']);
	if (!in_array($mime, $allowed_mime, true)) return ['ok' => false, 'msg' => 'Unsupported file type'];
	if ($file['size'] > 8 * 1024 * 1024) return ['ok' => false, 'msg' => 'File exceeds 8 MB'];

	$subfolder  = VCardPro_sanitize_folder($_POST['folder'] ?? '');
	$base_dir   = rtrim(VCardPro_UPLOAD_DIR, '/\\') . '/';
	$target_dir = $base_dir . ($subfolder !== '' ? $subfolder . '/' : '');

	if (!is_dir($target_dir)) {
		@mkdir($target_dir, 0755, true);
	}

	$root_real   = realpath(VCardPro_UPLOAD_DIR);
	$target_real = realpath($target_dir);
	if (!$target_real || strpos($target_real, $root_real) !== 0) {
		return ['ok' => false, 'msg' => 'Invalid folder path'];
	}

	$ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
	$safe_ext = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? $ext : 'jpg';
	$base     = strtolower(pathinfo($file['name'], PATHINFO_FILENAME));
	$base     = preg_replace('/[^a-z0-9._\-]/', '-', $base);
	$base     = preg_replace('/-+/', '-', trim($base, '-'));
	$base     = $base ?: 'image';
	$filename = $base . '.' . $safe_ext;

	if (file_exists($target_dir . $filename)) {
		$i = 1;
		while (file_exists($target_dir . $base . '-' . $i . '.' . $safe_ext)) { $i++; }
		$filename = $base . '-' . $i . '.' . $safe_ext;
	}

	$dest = $target_dir . $filename;
	if (!move_uploaded_file($file['tmp_name'], $dest)) {
		return ['ok' => false, 'msg' => 'Upload failed'];
	}

	VCardPro_generate_thumb($subfolder !== '' ? $subfolder . '/' : '', $filename);

	$rel_filename = ($subfolder !== '' ? $subfolder . '/' : '') . $filename;
	$url_path     = ($subfolder !== '' ? implode('/', array_map('rawurlencode', explode('/', $subfolder))) . '/' : '') . rawurlencode($filename);

	return ['ok' => true, 'image' => [
		'filename' => $rel_filename,
		'basename' => $filename,
		'url'      => rtrim(VCardPro_UPLOAD_URL, '/\\') . '/' . $url_path,
		'thumb'    => VCardPro_thumb_url($rel_filename),
	]];
}

// ─────────────────────────────────────────────────────────────────────────────
// ADMIN PAGE
// ─────────────────────────────────────────────────────────────────────────────

function VCardPro_admin_page() {
	$view = $_GET['vc_view'] ?? 'list';

	if ($view === 'edit') {
		$id   = (int)($_GET['vc_id'] ?? 0);
		$card = $id ? VCardPro_get_card($id) : null;
		require VCardPro_PLUGIN_DIR . 'admin/edit-card.php';
	} else {
		require VCardPro_PLUGIN_DIR . 'admin/cards-list.php';
	}
}

// ─────────────────────────────────────────────────────────────────────────────
// ADMIN AJAX ENDPOINTS
// ─────────────────────────────────────────────────────────────────────────────

function VCardPro_handle_ajax($action) {
	header('Content-Type: application/json; charset=utf-8');

	VCardPro_check_admin_auth_or_die();

	$post_actions = ['save_card', 'delete_card', 'duplicate_card', 'upload_image'];
	if (in_array($action, $post_actions, true) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
		http_response_code(405);
		echo json_encode(['ok' => false, 'msg' => 'Method Not Allowed']);
		exit;
	}

	switch ($action) {

		case 'save_card': {
			$id   = (int)($_POST['id'] ?? 0);
			$slug = VCardPro_slugify($_POST['slug'] ?? '');
			if (!$slug) { echo json_encode(['ok' => false, 'msg' => i18n_r('VCardPro/lang_Err_SlugRequired')]); exit; }

			$existing = VCardPro_get_card_by_slug($slug);
			if ($existing && (int)$existing['id'] !== $id) {
				echo json_encode(['ok' => false, 'msg' => i18n_r('VCardPro/lang_Err_SlugTaken')]); exit;
			}

			$defaults = VCardPro_default_settings();
			$settings = [];
			foreach ($defaults as $key => $default) {
				if (in_array($key, ['name', 'services', 'products', 'gallery', 'hours', 'description', 'show_map', 'custom_links', 'custom_links_title', 'additional_title', 'additional_info', 'section_order', 'theme_color', 'services_carousel', 'products_carousel', 'gallery_carousel'], true)) continue;
				$raw = $_POST[$key] ?? $default;
				$settings[$key] = is_string($raw) ? trim($raw) : $default;
			}
			$settings['name']               = trim($settings['first_name'] . ' ' . $settings['last_name']);
			$settings['photo']              = VCardPro_sanitize_folder($settings['photo'] ?? '');
			$settings['logo']               = VCardPro_sanitize_folder($settings['logo'] ?? '');
			$settings['header_image']       = VCardPro_sanitize_folder($settings['header_image'] ?? '');
			$settings['address']            = trim(strip_tags((string)($_POST['address'] ?? '')));
			$settings['description']        = VCardPro_sanitize_html($_POST['description'] ?? '');
			$settings['custom_links_title'] = trim(strip_tags((string)($_POST['custom_links_title'] ?? '')));
			$settings['additional_title']   = trim(strip_tags((string)($_POST['additional_title'] ?? '')));
			$settings['additional_info']    = VCardPro_sanitize_html($_POST['additional_info'] ?? '');
			$settings['section_order']      = VCardPro_sanitize_section_order($_POST['section_order'] ?? []);
			$settings['show_map']           = !empty($_POST['show_map']);
			$settings['theme_color']        = VCardPro_sanitize_hex_color($_POST['theme_color'] ?? '');
			$settings['services_carousel']  = !empty($_POST['services_carousel']);
			$settings['products_carousel']  = !empty($_POST['products_carousel']);
			$settings['gallery_carousel']   = !empty($_POST['gallery_carousel']);
			$settings['services']          = VCardPro_sanitize_repeat_items($_POST['services_json'] ?? '[]');
			$settings['products']          = VCardPro_sanitize_repeat_items($_POST['products_json'] ?? '[]');
			$settings['gallery']           = VCardPro_sanitize_gallery_items($_POST['gallery_json'] ?? '[]');
			$settings['custom_links']      = VCardPro_sanitize_custom_links($_POST['custom_links_json'] ?? '[]');
			$settings['hours']             = VCardPro_sanitize_hours($_POST['hours'] ?? []);

			$db = VCardPro_db();
			if ($id) {
				$stmt = $db->prepare("UPDATE vc_cards SET slug=:s, enabled=:e, settings=:st, updated=strftime('%s','now') WHERE id=:id");
				$stmt->bindValue(':s',  $slug, SQLITE3_TEXT);
				$stmt->bindValue(':e',  !empty($_POST['enabled']) ? 1 : 0, SQLITE3_INTEGER);
				$stmt->bindValue(':st', json_encode($settings), SQLITE3_TEXT);
				$stmt->bindValue(':id', $id, SQLITE3_INTEGER);
				$stmt->execute();
				echo json_encode(['ok' => true, 'id' => $id, 'slug' => $slug]);
			} else {
				$stmt = $db->prepare("INSERT INTO vc_cards (slug, enabled, settings) VALUES (:s, :e, :st)");
				$stmt->bindValue(':s',  $slug, SQLITE3_TEXT);
				$stmt->bindValue(':e',  !empty($_POST['enabled']) ? 1 : 0, SQLITE3_INTEGER);
				$stmt->bindValue(':st', json_encode($settings), SQLITE3_TEXT);
				$stmt->execute();
				echo json_encode(['ok' => true, 'id' => $db->lastInsertRowID(), 'slug' => $slug]);
			}
			exit;
		}

		case 'duplicate_card': {
			$id = (int)($_POST['id'] ?? 0);
			if (!$id) { echo json_encode(['ok' => false, 'msg' => 'Invalid ID']); exit; }

			$card = VCardPro_get_card($id);
			if (!$card) { echo json_encode(['ok' => false, 'msg' => 'Card not found']); exit; }

			$base_slug = $card['slug'] . '-copy';
			$new_slug  = $base_slug;
			$i = 2;
			while (VCardPro_get_card_by_slug($new_slug)) {
				$new_slug = $base_slug . '-' . $i;
				$i++;
			}

			$settings = json_decode($card['settings'], true) ?: [];
			$suffix = function_exists('i18n_r') ? strip_tags(i18n_r('VCardPro/lang_Copy_Suffix')) : 'Copy';
			if (!empty($settings['name'])) {
				$settings['name'] .= ' (' . $suffix . ')';
			}
			if (!empty($settings['first_name'])) {
				$settings['first_name'] .= ' (' . $suffix . ')';
			}

			$db   = VCardPro_db();
			$stmt = $db->prepare("INSERT INTO vc_cards (slug, enabled, settings, created, updated) VALUES (:s, :e, :st, strftime('%s','now'), strftime('%s','now'))");
			$stmt->bindValue(':s',  $new_slug, SQLITE3_TEXT);
			$stmt->bindValue(':e',  0, SQLITE3_INTEGER);
			$stmt->bindValue(':st', json_encode($settings), SQLITE3_TEXT);
			$stmt->execute();

			$new_id = $db->lastInsertRowID();
			echo json_encode(['ok' => true, 'id' => $new_id, 'slug' => $new_slug]);
			exit;
		}

		case 'delete_card': {
			$id   = (int)($_POST['id'] ?? 0);
			if (!$id) { echo json_encode(['ok' => false]); exit; }
			$db   = VCardPro_db();
			$stmt = $db->prepare("DELETE FROM vc_cards WHERE id=:id");
			$stmt->bindValue(':id', $id, SQLITE3_INTEGER);
			$stmt->execute();
			echo json_encode(['ok' => true]);
			exit;
		}

		case 'list_uploads': {
			$folder = $_GET['folder'] ?? '';
			$res = VCardPro_scan_uploads($folder);
			echo json_encode([
				'ok'      => true,
				'folders' => $res['folders'],
				'images'  => $res['images'],
			]);
			exit;
		}

		case 'upload_image': {
			echo json_encode(VCardPro_handle_upload());
			exit;
		}

		default:
			http_response_code(400);
			echo json_encode(['ok' => false, 'msg' => 'Unknown action']);
			exit;
	}
}

// ─────────────────────────────────────────────────────────────────────────────
// FRONT-END RENDERING
// ─────────────────────────────────────────────────────────────────────────────

function get_vcard($slug) {
	$card = VCardPro_get_card_by_slug($slug);
	if (!$card || !$card['enabled']) return;

	$s = array_merge(VCardPro_default_settings(), json_decode($card['settings'], true) ?: []);

	VCardPro_register_service_worker();
	VCardPro_print_frontend_css();

	echo '<div class="vc-card" style="--vc-accent:' . htmlspecialchars(VCardPro_sanitize_hex_color($s['theme_color']))
		. ';--vc-accent-tint:' . htmlspecialchars(VCardPro_tint_hex_color($s['theme_color'], 0.1))
		. ';--vc-accent-tint-light:' . htmlspecialchars(VCardPro_tint_hex_color($s['theme_color'], 0.04))
		. ';--vc-accent-tint-hover:' . htmlspecialchars(VCardPro_tint_hex_color($s['theme_color'], 0.18))
		. ';--vc-accent-tint-border:' . htmlspecialchars(VCardPro_tint_hex_color($s['theme_color'], 0.35))
		. ';">';

	// Header
	if ($s['header_type'] === 'image' && $s['header_image']) {
		$h_img_url = VCardPro_UPLOAD_URL . implode('/', array_map('rawurlencode', explode('/', $s['header_image'])));
		echo '<div class="vc-header vc-header-image" style="background-image:url(\'' . htmlspecialchars($h_img_url) . '\')"></div>';
	} elseif ($s['header_type'] === 'youtube' && $s['header_youtube']) {
		$vid = VCardPro_youtube_id($s['header_youtube']);
		if ($vid) {
			echo '<div class="vc-header vc-header-video"><iframe src="https://www.youtube.com/embed/' . htmlspecialchars($vid) . '" title="' . htmlspecialchars($s['name']) . '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe></div>';
		}
	}

	// Photo + name/title/company
	echo '<div class="vc-identity">';
	$photo_url = $s['photo'] ? (VCardPro_UPLOAD_URL . implode('/', array_map('rawurlencode', explode('/', $s['photo'])))) : '';
	$logo_url  = $s['logo']  ? (VCardPro_UPLOAD_URL . implode('/', array_map('rawurlencode', explode('/', $s['logo']))))  : '';

	if ($s['photo'] && $s['logo']) {
		echo '<div class="vc-avatar-wrap">';
		echo '<img class="vc-photo" src="' . htmlspecialchars($photo_url) . '" alt="' . htmlspecialchars($s['name']) . '">';
		echo '<img class="vc-logo-badge" src="' . htmlspecialchars($logo_url) . '" alt="' . htmlspecialchars(strip_tags(i18n_r('VCardPro/lang_Logo'))) . '">';
		echo '</div>';
	} elseif ($s['photo']) {
		echo '<img class="vc-photo" src="' . htmlspecialchars($photo_url) . '" alt="' . htmlspecialchars($s['name']) . '">';
	} elseif ($s['logo']) {
		echo '<img class="vc-photo" src="' . htmlspecialchars($logo_url) . '" alt="' . htmlspecialchars($s['name']) . '">';
	}
	if ($s['name'])    echo '<h2 class="vc-name">' . htmlspecialchars($s['name']) . '</h2>';
	if ($s['title'])   echo '<p class="vc-title">' . htmlspecialchars($s['title']) . '</p>';
	if ($s['company']) echo '<p class="vc-company">' . htmlspecialchars($s['company']) . '</p>';
	if ($s['slogan'])  echo '<p class="vc-slogan">' . htmlspecialchars($s['slogan']) . '</p>';
	echo '</div>';

	// Social links
	$socials = VCardPro_social_links($s);
	if ($socials) {
		echo '<div class="vc-socials">';
		foreach ($socials as $soc) {
			echo '<a class="vc-social vc-social-' . $soc['key'] . '" href="' . htmlspecialchars($soc['url']) . '" target="_blank" rel="noopener" title="' . htmlspecialchars($soc['label']) . '">' . $soc['icon'] . '</a>';
		}
		echo '</div>';
	}

	// About / Description (Rich Text support)
	if (!empty($s['description'])) {
		echo '<div class="vc-section vc-about"><div class="vc-position-relative"><h3 class="vc-section-title">' . i18n_r('VCardPro/lang_About') . '</h3></div>';
		echo '<div class="vc-about-text vc-rich-content">' . $s['description'] . '</div>';
		echo '</div>';
	}

	// ── Render Sortable Sections ──────────────────────────────────────────────
	$section_order = VCardPro_sanitize_section_order($s['section_order'] ?? []);
	foreach ($section_order as $section_key) {
		switch ($section_key) {
			case 'custom_links':
				if (!empty($s['custom_links'])) {
					$custom_title = !empty(trim($s['custom_links_title']))
						? htmlspecialchars($s['custom_links_title'])
						: i18n_r('VCardPro/lang_Section_CustomLinks_Info');
					echo '<div class="vc-links"><div class="vc-position-relative"><h3 class="vc-section-title">' . $custom_title . '</h3></div><div class="vc-links-grid">';
					foreach ($s['custom_links'] as $link) {
						$icon_url = !empty($link['icon']) ? (VCardPro_UPLOAD_URL . implode('/', array_map('rawurlencode', explode('/', $link['icon'])))) : '';
						$icon = $icon_url
							? '<img class="vc-link-icon" src="' . htmlspecialchars($icon_url) . '" alt="">'
							: VCardPro_icon('link');
						$label = $link['label'] !== '' ? $link['label'] : $link['url'];
						echo '<a class="vc-link-row" href="' . htmlspecialchars($link['url']) . '" target="_blank" rel="noopener">'
							. '<span class="vc-row-icon">' . $icon . '</span>'
							. '<span class="vc-row-text">' . htmlspecialchars($label) . '</span>'
							. '</a>';
					}
					echo '</div></div>';
				}
				break;

			case 'services':
				if (!empty($s['services'])) {
					echo '<div class="vc-section"><div class="vc-position-relative"><h3 class="vc-section-title">' . i18n_r('VCardPro/lang_OurServices') . '</h3></div>';
					$svc_carousel_id = !empty($s['services_carousel']) ? ('vc-' . (int)$card['id'] . '-services-carousel') : null;
					echo VCardPro_render_card_grid($s['services'], 'vc-services', $svc_carousel_id);
					echo '</div>';
				}
				break;

			case 'products':
				if (!empty($s['products'])) {
					echo '<div class="vc-section"><div class="vc-position-relative"><h3 class="vc-section-title">' . i18n_r('VCardPro/lang_OurProducts') . '</h3></div>';
					$prod_carousel_id = !empty($s['products_carousel']) ? ('vc-' . (int)$card['id'] . '-products-carousel') : null;
					echo VCardPro_render_card_grid($s['products'], 'vc-products', $prod_carousel_id);
					echo '</div>';
				}
				break;

			case 'gallery':
				if (!empty($s['gallery'])) {
					VCardPro_render_gallery($s['gallery'], (int)$card['id'], !empty($s['gallery_carousel']));
				}
				break;

			case 'additional_info':
				if (!empty($s['additional_info']) || !empty($s['additional_title'])) {
					$add_title = !empty(trim($s['additional_title']))
						? htmlspecialchars($s['additional_title'])
						: i18n_r('VCardPro/lang_Section_AdditionalInfo');
					echo '<div class="vc-section vc-additional-info"><div class="vc-position-relative"><h3 class="vc-section-title">' . $add_title . '</h3></div>';
					echo '<div class="vc-about-text vc-rich-content">' . $s['additional_info'] . '</div>';
					echo '</div>';
				}
				break;
		}
	}

	// Contact
	if ($s['email'] || $s['phone'] || $s['mobile'] || $s['whatsapp']) {
		echo '<div class="vc-contact"><div class="vc-position-relative"><h3 class="vc-section-title">' . i18n_r('VCardPro/lang_Section_Contact_Us') . '</h3></div><div class="vc-contact-grid">';
		if ($s['email'])    echo '<a class="vc-contact-row" href="mailto:' . htmlspecialchars($s['email']) . '"><span class="vc-row-icon">' . VCardPro_icon('email') . '</span><span class="vc-row-text">' . htmlspecialchars($s['email']) . '</span></a>';
		if ($s['phone'])    echo '<a class="vc-contact-row" href="tel:' . htmlspecialchars(preg_replace('/[^0-9+]/', '', $s['phone'])) . '"><span class="vc-row-icon">' . VCardPro_icon('phone') . '</span><span class="vc-row-text">' . htmlspecialchars($s['phone']) . '</span></a>';
		if ($s['mobile'])   echo '<a class="vc-contact-row" href="tel:' . htmlspecialchars(preg_replace('/[^0-9+]/', '', $s['mobile'])) . '"><span class="vc-row-icon">' . VCardPro_icon('mobile') . '</span><span class="vc-row-text">' . htmlspecialchars($s['mobile']) . '</span></a>';
		if ($s['whatsapp']) echo '<a class="vc-contact-row" href="https://wa.me/' . htmlspecialchars(preg_replace('/[^0-9]/', '', $s['whatsapp'])) . '" target="_blank" rel="noopener"><span class="vc-row-icon">' . VCardPro_icon('whatsapp') . '</span><span class="vc-row-text">' . htmlspecialchars($s['whatsapp']) . '</span></a>';
		echo '</div></div>';
	}

	// Address & Map
	if (!empty($s['address'])) {
		echo '<div class="vc-section vc-location">';
		echo '<div class="vc-position-relative"><h3 class="vc-section-title">' . i18n_r('VCardPro/lang_Location') . '</h3></div>';
		echo '<div class="vc-location-card">';
		echo '<div class="vc-location-address">';
		echo VCardPro_icon('pin') . '<span>' . nl2br(htmlspecialchars($s['address'])) . '</span>';
		echo '</div>';
		if (!empty($s['show_map'])) {
			$map_q = urlencode(str_replace(["\r\n", "\n"], ', ', $s['address']));
			echo '<iframe class="vc-map-frame" src="https://www.google.com/maps?q=' . $map_q . '&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
		}
		echo '</div>';
		echo '</div>';
	}

	// Business Hours
	if (VCardPro_hours_configured($s['hours'])) {
		VCardPro_render_hours($s['hours']);
	}

	// Save Contact & Share
	if ($s['name'] || $s['phone'] || $s['mobile']) {
		global $url, $parent;
		$page_url = (function_exists('find_url') && isset($url)) ? find_url($url, $parent) : VCardPro_UPLOAD_URL;
		$qr_uri   = VCardPro_qr_data_uri($page_url);
		$dom_id   = 'vc-' . (int)$card['id'];
		$share_url = rawurlencode($page_url);
		$share_title = rawurlencode($s['name'] ?: $slug);

		echo '<div class="vc-section vc-save-contact">';
		echo '<div class="vc-position-relative"><h3 class="vc-section-title">' . i18n_r('VCardPro/lang_SaveContact') . '</h3></div>';
		echo '<div class="vc-qr-card">';
		if ($qr_uri) {
			echo '<img class="vc-qr" src="' . htmlspecialchars($qr_uri) . '" alt="' . htmlspecialchars(strip_tags(i18n_r('VCardPro/lang_ScanQR'))) . '" width="140" height="140">';
		}
		echo '<p class="vc-qr-text">' . i18n_r('VCardPro/lang_ScanQR_Text') . '</p>';
		echo '</div>';
		
		echo '<div class="vc-save-actions">';
		echo '<a class="vc-add-contact-btn" href="' . htmlspecialchars(VCardPro_page_link(['vc_vcf' => $slug, 'vc_page' => VCardPro_current_page_url()])) . '">' . VCardPro_icon('contact') . i18n_r('VCardPro/lang_AddToContacts') . '</a>';
		echo '<button type="button" class="vc-share-btn" onclick="VCardPro_openShareModal(\'' . htmlspecialchars($dom_id) . '\')">' . VCardPro_icon('share') . i18n_r('VCardPro/lang_ShareVCard') . '</button>';
		echo '<button type="button" id="' . $dom_id . '-install" class="vc-install-btn" style="display:none;">' . i18n_r('VCardPro/lang_InstallApp') . '</button>';
		echo '</div>';
		
		// Share Modal
		echo '<div id="' . $dom_id . '-share-modal" class="vc-share-modal">';
		echo '<div class="vc-share-modal-content">';
		echo '<div class="vc-share-modal-header">';
		echo '<h4>' . i18n_r('VCardPro/lang_ShareVCard') . '</h4>';
		echo '<button type="button" class="vc-share-modal-close" onclick="VCardPro_closeShareModal(\'' . htmlspecialchars($dom_id) . '\')">&times;</button>';
		echo '</div>';
		echo '<div class="vc-share-modal-body">';
		echo '<p class="vc-share-url">' . htmlspecialchars($page_url) . '</p>';
		echo '<div class="vc-share-grid">';
		
		$share_options = [
			'facebook' => ['icon' => 'facebook', 'url' => 'https://www.facebook.com/sharer/sharer.php?u=' . $share_url, 'label' => 'Facebook'],
			'twitter'  => ['icon' => 'twitter',  'url' => 'https://twitter.com/intent/tweet?text=' . $share_title . '&url=' . $share_url, 'label' => 'Twitter'],
			'linkedin' => ['icon' => 'linkedin', 'url' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $share_url, 'label' => 'LinkedIn'],
			'whatsapp' => ['icon' => 'whatsapp', 'url' => 'https://wa.me/?text=' . $share_title . '%20' . $share_url, 'label' => 'WhatsApp'],
			'email'    => ['icon' => 'email',    'url' => 'mailto:?subject=' . $share_title . '&body=' . $share_url, 'label' => 'Email'],
			'copy'     => ['icon' => 'copy',     'url' => '#', 'label' => i18n_r('VCardPro/lang_Copy_Link'), 'onclick' => 'VCardPro_copyLink(\'' . htmlspecialchars($page_url) . '\', \'' . htmlspecialchars($dom_id) . '\')'],
		];
		
		foreach ($share_options as $key => $option) {
			$onclick = isset($option['onclick']) ? ' onclick="' . $option['onclick'] . '"' : '';
			$href    = $option['url'] !== '#' ? ' href="' . htmlspecialchars($option['url']) . '" target="_blank" rel="noopener"' : ' href="#"';
			echo '<a class="vc-share-item vc-share-' . $key . '"' . $href . $onclick . '>';
			echo '<span class="vc-share-icon">' . VCardPro_icon($option['icon']) . '</span>';
			echo '<span class="vc-share-label">' . $option['label'] . '</span>';
			echo '</a>';
		}
		
		echo '</div>';
		echo '</div>';
		echo '</div>';
		echo '</div>';
		
		// Share Modal JavaScript
		echo '<script>
		function VCardPro_openShareModal(id) {
			var modal = document.getElementById(id + "-share-modal");
			if (modal) modal.style.display = "flex";
		}
		function VCardPro_closeShareModal(id) {
			var modal = document.getElementById(id + "-share-modal");
			if (modal) modal.style.display = "none";
		}
		function VCardPro_copyLink(url, id) {
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(url).then(function() {
					var btn = document.querySelector("#" + id + "-share-modal .vc-share-copy");
					if (btn) {
						var origText = btn.textContent;
						btn.textContent = "Copied!";
						setTimeout(function() { btn.textContent = origText; }, 2000);
					}
				}).catch(function() {
					VCardPro_fallbackCopy(url);
				});
			} else {
				VCardPro_fallbackCopy(url);
			}
		}
		function VCardPro_fallbackCopy(url) {
			var textarea = document.createElement("textarea");
			textarea.value = url;
			document.body.appendChild(textarea);
			textarea.select();
			try {
				document.execCommand("copy");
				var btn = document.querySelector(".vc-share-copy");
				if (btn) {
					var origText = btn.textContent;
					btn.textContent = "Copied!";
					setTimeout(function() { btn.textContent = origText; }, 2000);
				}
			} catch (e) {
				alert("Please copy the URL manually: " + url);
			}
			document.body.removeChild(textarea);
		}
		document.addEventListener("click", function(e) {
			if (e.target.classList && e.target.classList.contains("vc-share-modal")) {
				e.target.style.display = "none";
			}
		});
		</script>';
		
		echo '<p id="' . $dom_id . '-ioshint" class="vc-ios-hint" style="display:none;">' . i18n_r('VCardPro/lang_InstallApp_iOSHint') . '</p>';
		echo '<div id="' . $dom_id . '-bookmarkhint" class="vc-bookmark-hint" style="display:none;">'
			. '<span class="vc-bookmark-text"></span>'
			. '<button type="button" class="vc-bookmark-dismiss" aria-label="' . htmlspecialchars(strip_tags(i18n_r('VCardPro/lang_Dismiss'))) . '">&times;</button>'
			. '</div>';
		echo '</div>';

		echo '<script>(function(){
			var cardId = ' . json_encode($dom_id) . ';
			var btn = document.getElementById(cardId + "-install");
			var iosHint = document.getElementById(cardId + "-ioshint");
			var bmHint = document.getElementById(cardId + "-bookmarkhint");
			var deferredPrompt = null;

			var isStandalone = (window.matchMedia && window.matchMedia("(display-mode: standalone)").matches)
				|| (("standalone" in window.navigator) && window.navigator.standalone);
			if (isStandalone) return;

			window.addEventListener("beforeinstallprompt", function(e){
				e.preventDefault();
				deferredPrompt = e;
				if (btn) btn.style.display = "";
				if (bmHint) bmHint.style.display = "none";
			});
			if (btn) btn.addEventListener("click", function(){
				if (!deferredPrompt) return;
				deferredPrompt.prompt();
				deferredPrompt.userChoice.finally(function(){ deferredPrompt = null; btn.style.display = "none"; });
			});

			var isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.MSStream;
			if (isIOS) {
				if (iosHint) iosHint.style.display = "";
				return;
			}

			setTimeout(function(){
				if (deferredPrompt || !bmHint) return;
				var dismissKey = "vcpro_bm_dismissed_" + cardId;
				var dismissed = false;
				try { dismissed = localStorage.getItem(dismissKey) === "1"; } catch (e) {}
				if (dismissed) return;
				var isMac = /Mac|iPod|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
				var text = bmHint.querySelector(".vc-bookmark-text");
				if (text) text.textContent = isMac ? ' . json_encode(strip_tags(i18n_r('VCardPro/lang_BookmarkHint_Mac'))) . ' : ' . json_encode(strip_tags(i18n_r('VCardPro/lang_BookmarkHint_Win'))) . ';
				bmHint.style.display = "";
				var dismissBtn = bmHint.querySelector(".vc-bookmark-dismiss");
				if (dismissBtn) dismissBtn.addEventListener("click", function(){
					bmHint.style.display = "none";
					try { localStorage.setItem(dismissKey, "1"); } catch (e) {}
				});
			}, 2500);
		})();</script>';
	}

	echo '</div><!-- .vc-card -->';
}

function VCardPro_render_gallery($images, $card_id, $use_carousel = false) {
	$gid = 'vc-gallery-' . $card_id;

	VCardPro_print_gallery_css();
	VCardPro_enqueue_lightbox();

	echo '<div class="vc-section"><div class="vc-position-relative"><h3 class="vc-section-title">' . i18n_r('VCardPro/lang_Gallery') . '</h3></div>';

	if ($use_carousel) {
		$slides = [];
		foreach ($images as $img) {
			$full  = VCardPro_image_url($img['image']);
			$thumb = VCardPro_thumb_url($img['image']);
			$cap   = htmlspecialchars($img['caption']);
			$glb   = ' data-glightbox="' . ($cap !== '' ? 'title: ' . $cap : '') . '"';
			$slides[] = '<a href="' . htmlspecialchars($full) . '"' . $glb . ' class="vc-gallery-item">'
				. '<img src="' . htmlspecialchars($thumb) . '" alt="' . $cap . '" loading="lazy"></a>';
		}
		echo '<div id="' . htmlspecialchars($gid) . '">' . VCardPro_render_carousel($gid . '-carousel', $slides, 3) . '</div>';
		add_action('theme-footer', function() use ($gid) {
			echo '<script>window.addEventListener("load",function(){if(window.GLightbox){GLightbox({selector:"#' . $gid . ' [data-glightbox]"});}});</script>';
		});
	} else {
		echo '<div class="vc-gallery" id="' . htmlspecialchars($gid) . '">';
		foreach ($images as $img) {
			$full  = VCardPro_image_url($img['image']);
			$thumb = VCardPro_thumb_url($img['image']);
			$cap   = htmlspecialchars($img['caption']);
			$glb   = ' data-glightbox="' . ($cap !== '' ? 'title: ' . $cap : '') . '"';
			echo '<a href="' . htmlspecialchars($full) . '"' . $glb . ' class="vc-gallery-item">';
			echo '<img src="' . htmlspecialchars($thumb) . '" alt="' . $cap . '" loading="lazy">';
			echo '</a>';
		}
		echo '</div>';
		add_action('theme-footer', function() use ($gid) {
			echo '<script>window.addEventListener("load",function(){if(window.GLightbox){GLightbox({selector:"#' . $gid . ' [data-glightbox]"});}});</script>';
		});
	}

	echo '</div>';
}

function VCardPro_print_gallery_css() {
	static $printed = false;
	if ($printed) return;
	$printed = true;
	echo '<style>
.vc-gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:8px}
.vc-gallery-item{display:block;border-radius:6px;overflow:hidden;border:var(--vc-accent-tint-border) solid 1px}
.vc-gallery-item img{width:100%;aspect-ratio:1/1;object-fit:cover;display:block}
.vc-carousel .vc-gallery-item img{aspect-ratio:1/1}
</style>';
}

function VCardPro_enqueue_lightbox() {
	static $printed = false;
	if ($printed) return;
	$printed = true;
	echo '<link rel="stylesheet" href="' . VCardPro_PLUGIN_URL . 'assets/glightbox/glightbox.min.css">';
	add_action('theme-footer', function() {
		echo '<script src="' . VCardPro_PLUGIN_URL . 'assets/glightbox/glightbox.min.js"></script>';
	});
}

function VCardPro_enqueue_splide() {
	static $printed = false;
	if ($printed) return;
	$printed = true;
	echo '<link rel="stylesheet" href="' . VCardPro_PLUGIN_URL . 'vendor/splide/splide.min.css">';
	add_action('theme-footer', function() {
		echo '<script src="' . VCardPro_PLUGIN_URL . 'vendor/splide/splide.min.js"></script>';
	});
}

function VCardPro_render_carousel($carousel_id, $slides, $per_page = 2) {
	VCardPro_enqueue_splide();

	$html = '<div class="splide vc-carousel" id="' . htmlspecialchars($carousel_id) . '"><div class="splide__track"><ul class="splide__list">';
	foreach ($slides as $slide) {
		$html .= '<li class="splide__slide">' . $slide . '</li>';
	}
	$html .= '</ul></div></div>';

	add_action('theme-footer', function() use ($carousel_id, $per_page) {
		$opts = json_encode([
			'type'          => 'loop',
			'autoplay'      => true,
			'interval'      => 3000,
			'pauseOnHover'  => true,
			'perPage'       => max(1, (int)$per_page),
			'perMove'       => 1,
			'gap'           => '1rem',
			'arrows'        => false,
			'pagination'    => true,
			'breakpoints'   => ['640' => ['perPage' => 1]],
		]);
		echo '<script>window.addEventListener("load",function(){if(window.Splide){new Splide(' . json_encode('#' . $carousel_id) . ',' . $opts . ').mount();}});</script>';
	});

	return $html;
}

function VCardPro_render_hours($hours) {
	$today_key = VCardPro_hours_today_key();
	$is_open   = VCardPro_is_open_now($hours);

	$rows = [];
	foreach (VCardPro_hours_days() as $key => $lang_key) {
		$day    = $hours[$key] ?? [];
		$closed = !empty($day['closed']);
		$ranges = array_values(array_filter((array)($day['ranges'] ?? []), function($r) {
			return !empty($r['open']) && !empty($r['close']);
		}));
		if (!$closed && empty($ranges)) continue;

		$rows[] = ['label' => i18n_r($lang_key), 'is_today' => ($key === $today_key), 'closed' => $closed, 'ranges' => $ranges];
	}
	if (empty($rows)) return;

	echo '<div class="vc-section vc-hours">';
	echo '<div class="vc-position-relative"><h3 class="vc-section-title">' . i18n_r('VCardPro/lang_BusinessHours')
		. ' <span class="vc-hours-badge ' . ($is_open ? 'vc-open' : 'vc-closed') . '">'
		. ($is_open ? i18n_r('VCardPro/lang_OpenNow') : i18n_r('VCardPro/lang_ClosedNow')) . '</span></h3></div>';
	echo '<table class="vc-hours-table">';
	foreach ($rows as $row) {
		echo '<tr' . ($row['is_today'] ? ' class="vc-today"' : '') . '>';
		echo '<td>' . $row['label'] . '</td>';
		if ($row['closed']) {
			echo '<td>' . i18n_r('VCardPro/lang_Closed') . '</td>';
		} else {
			$parts = array_map(function($r) {
				return htmlspecialchars($r['open']) . ' - ' . htmlspecialchars($r['close']);
			}, $row['ranges']);
			echo '<td>' . implode(', ', $parts) . '</td>';
		}
		echo '</tr>';
	}
	echo '</table></div>';
}

function VCardPro_render_single_card_item($item) {
	$html = '<div class="vc-card-item">';
	if (!empty($item['image'])) {
		$img_url = VCardPro_UPLOAD_URL . implode('/', array_map('rawurlencode', explode('/', $item['image'])));
		$html .= '<img class="vc-card-item-img" src="' . htmlspecialchars($img_url) . '" alt="' . htmlspecialchars($item['title']) . '">';
	}
	if (!empty($item['title']) || !empty($item['description'])) {
		$html .= '<div class="vc-card-item-body">';
		if (!empty($item['title']))       $html .= '<h4 class="vc-card-item-title">' . htmlspecialchars($item['title']) . '</h4>';
		if (!empty($item['description'])) $html .= '<p class="vc-card-item-desc">' . nl2br(htmlspecialchars($item['description'])) . '</p>';
		$html .= '</div>';
	}
	$html .= '</div>';
	return $html;
}

function VCardPro_render_card_grid($items, $css_class, $carousel_id = null) {
	if ($carousel_id) {
		$slides = array_map('VCardPro_render_single_card_item', $items);
		return '<div class="' . htmlspecialchars($css_class) . '">' . VCardPro_render_carousel($carousel_id, $slides, 2) . '</div>';
	}

	$html = '<div class="vc-card-grid ' . htmlspecialchars($css_class) . '">';
	foreach ($items as $item) {
		$html .= VCardPro_render_single_card_item($item);
	}
	$html .= '</div>';
	return $html;
}

function VCardPro_youtube_id($input) {
	$input = trim($input);
	if (preg_match('/^[A-Za-z0-9_\-]{11}$/', $input)) return $input;
	if (preg_match('#(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_\-]{11})#', $input, $m)) {
		return $m[1];
	}
	return '';
}

function VCardPro_icon($name) {
	$icons = [
		'phone'    => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
		'email'    => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 6 12 13 2 6"/></svg>',
		'link'     => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>',
		'mobile'   => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="11" y1="18" x2="13" y2="18"/></svg>',
		'whatsapp' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.28-1.39a9.9 9.9 0 0 0 4.76 1.21h.01c5.46 0 9.91-4.45 9.91-9.91C21.96 6.45 17.5 2 12.04 2zm5.8 14.02c-.24.68-1.4 1.3-1.94 1.35-.5.05-1.02.27-3.42-.72-2.9-1.2-4.76-4.16-4.9-4.35-.14-.19-1.17-1.56-1.17-2.98 0-1.42.74-2.11 1-2.4.27-.29.58-.36.78-.36.2 0 .39 0 .56.01.18.01.42-.07.66.5.24.58.83 2 .9 2.14.07.15.12.32.02.51-.1.19-.15.31-.29.48-.15.17-.31.38-.44.51-.15.15-.3.31-.13.6.17.29.75 1.24 1.62 2.01 1.11.99 2.05 1.3 2.34 1.45.29.15.46.12.63-.07.17-.19.72-.84.92-1.13.19-.29.39-.24.65-.14.27.1 1.71.81 2 .96.29.15.48.22.55.34.07.13.07.72-.17 1.4z"/></svg>',
		'pin'      => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
		'contact'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="16" y1="11" x2="22" y2="11"/></svg>',
		'share'    => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>',
		'facebook' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M22 12a10 10 0 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.77-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0 0 22 12z"/></svg>',
		'linkedin' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M20.45 20.45h-3.55v-5.57c0-1.33-.02-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.36V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.45v6.29zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12zM7.11 20.45H3.56V9h3.55v11.45z"/></svg>',
		'twitter'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M18.9 2H22l-7.6 8.68L23.3 22h-6.87l-5.38-7.03L4.9 22H1.8l8.13-9.29L1 2h7.04l4.86 6.43L18.9 2zm-1.2 18.2h1.7L7.4 3.7H5.58L17.7 20.2z"/></svg>',
		'copy'     => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>',
	];
	return $icons[$name] ?? '';
}

function VCardPro_social_links($s) {
	$defs = [
		'web'      => ['label' => 'Website',  'url' => $s['social_web'],      'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>'],
		'fb'       => ['label' => 'Facebook', 'url' => $s['social_fb'],       'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M22 12a10 10 0 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.77-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0 0 22 12z"/></svg>'],
		'insta'    => ['label' => 'Instagram','url' => $s['social_insta'],    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1"/></svg>'],
		'linkedin' => ['label' => 'LinkedIn', 'url' => $s['social_linkedin'], 'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20.45 20.45h-3.55v-5.57c0-1.33-.02-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.36V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.45v6.29zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12zM7.11 20.45H3.56V9h3.55v11.45z"/></svg>'],
		'youtube'  => ['label' => 'YouTube',  'url' => $s['social_youtube'],  'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.95-2C18.88 4 12 4 12 4s-6.88 0-8.59.42a2.78 2.78 0 0 0-1.95 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33 2.78 2.78 0 0 0 1.95 2C5.12 19.5 12 19.5 12 19.5s6.88 0 8.59-.42a2.78 2.78 0 0 0 1.95-2 29 29 0 0 0 .46-5.33 29 29 0 0 0-.46-5.33zM9.75 15.02V8.48l5.75 3.27z"/></svg>'],
		'x'        => ['label' => 'X',        'url' => $s['social_x'],        'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M18.9 2H22l-7.6 8.68L23.3 22h-6.87l-5.38-7.03L4.9 22H1.8l8.13-9.29L1 2h7.04l4.86 6.43L18.9 2zm-1.2 18.2h1.7L7.4 3.7H5.58L17.7 20.2z"/></svg>'],
	];
	if (!empty($s['whatsapp'])) {
		$defs['wa'] = ['label' => 'WhatsApp', 'url' => 'https://wa.me/' . preg_replace('/[^0-9]/', '', $s['whatsapp']), 'icon' => VCardPro_icon('whatsapp')];
	}
	if (!empty($s['email'])) {
		$defs['email'] = ['label' => 'Email', 'url' => 'mailto:' . $s['email'], 'icon' => VCardPro_icon('email')];
	}

	$out = [];
	foreach ($defs as $key => $d) {
		if (empty($d['url'])) continue;
		$out[] = ['key' => $key, 'label' => $d['label'], 'url' => $d['url'], 'icon' => $d['icon']];
	}
	return $out;
}

function VCardPro_print_frontend_css() {
	static $printed = false;
	if ($printed) return;
	$printed = true;
	?>
	<style>
	body {background-image: url("<?php echo VCardPro_PLUGIN_URL ?>assets/bg.jpg");}
	.vc-card{font-family:system-ui,sans-serif;max-width:500px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.08);border:1px solid var(--vc-accent-tint-border)}
	.vc-header{width:100%;height:180px;background:#e9edf3;background-size:cover;background-position:center}
	.vc-header-video{height:auto;aspect-ratio:16/9}
	.vc-header-video iframe{width:100%;height:100%;aspect-ratio:16/9;display:block;border:0}
	.vc-identity{text-align:center;padding:0 1.25rem 1rem}
	.vc-photo{width:96px;height:96px;border-radius:50%;object-fit:cover;border:4px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.15);background:#fff}
	.vc-identity > .vc-photo,.vc-identity > .vc-avatar-wrap{margin-top:-48px}
	.vc-avatar-wrap{position:relative;display:inline-block}
	.vc-avatar-wrap .vc-photo{margin-top:0;display:block}
	.vc-logo-badge{position:absolute;bottom:-2px;right:-2px;width:30px;height:30px;border-radius:50%;background:#fff;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.25);object-fit:contain;padding:3px;box-sizing:border-box}
	.vc-card:has(.vc-header) .vc-identity{padding-top:0}
	.vc-card:not(:has(.vc-header)) .vc-identity > .vc-photo,
	.vc-card:not(:has(.vc-header)) .vc-identity > .vc-avatar-wrap{margin-top:1.25rem}
	.vc-name{margin:.6rem 0 0;font-size:1.4rem;font-weight:600;color:#4C4C4C}
	.vc-title{margin:.15rem 0 0;font-size:.9375rem;color:#4b5563}
	.vc-company{margin:.1rem 0 0;font-size:1.3rem;font-weight:700;color:#1a1a2e}
	.vc-socials{display:flex;justify-content:center;flex-wrap:wrap;gap:.5rem;padding:0 1.25rem .9rem}
	.vc-social{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:#f4f6f9;color:var(--vc-accent);transition:background .15s,color .15s}
	.vc-social:hover{background:var(--vc-accent);color:#fff}
	.vc-links{border-top:1px solid #eef0f3;padding:2.25rem 1.25rem .75rem}
	.vc-contact{border-top:1px solid #eef0f3;padding:2.25rem 1.25rem .75rem}
	.vc-contact-grid,.vc-links-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem}.vc-contact-row,.vc-link-row{display:flex;flex-direction:column;align-items:center;justify-content:center;background:var(--vc-accent-tint);border-radius:18px;margin-bottom:1.75rem;text-decoration:none;color:#1a1a2e;font-weight:700;font-size:.9375rem;text-align:center;transition:background .15s;border:var(--vc-accent-tint-border) solid 1px;min-height:70px;position:relative}.vc-contact-row:hover,.vc-link-row:hover{background:var(--vc-accent-tint-hover)}.vc-row-icon{position:absolute;top:-22px;left:50%;transform:translateX(-50%);width:44px;height:44px;border-radius:50%;background:#fff;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,.1);border:var(--vc-accent-tint-border) solid 1px}
	.vc-row-icon svg{width:20px;height:20px;color:var(--vc-accent)}
	.vc-row-icon .vc-link-icon{width:22px;height:22px;object-fit:contain}
	.vc-row-text{word-break:break-word}
	.vc-address{display:flex;align-items:flex-start;gap:.6rem;border-top:1px solid #eef0f3;padding:.75rem 1.25rem 1.1rem;font-size:.875rem;color:#4b5563;line-height:1.4}
	.vc-address svg{flex-shrink:0;margin-top:.15rem;color:var(--vc-accent)}
	.vc-section{border-top:1px solid #eef0f3;padding:1rem 1.25rem 1.1rem}
	.vc-position-relative {position: relative !important}
	.vc-section-title{margin:0 0 2.5rem;font-size:1.2rem;font-weight:700;color:#1a1a2e;text-align:center}
	.vc-section-title::after{background:var(--vc-accent);bottom:-.75rem; border-radius:5px;content:"";height:4px;left:0;margin:0 auto;position:absolute;right:0;width:56px}
	.vc-card-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:.75rem}
	.vc-card-item{border:var(--vc-accent-tint-border) solid 1px;border-radius:8px;overflow:hidden;background:var(--vc-accent-tint-light)}
	.vc-card-item:hover{background:var(--vc-accent-tint)}
	.vc-card-item-img{width:100%;aspect-ratio:4/3;object-fit:cover;display:block;background:#f4f6f9}
	.vc-card-item-body{padding:.6rem .7rem}
	.vc-card-item-title{margin:0 0 .25rem;font-size:.875rem;font-weight:700;color:#1a1a2e}
	.vc-card-item-desc{margin:0;font-size:.8rem;color:#6b7280;line-height:1.4;text-align: justify;}
	.vc-carousel{margin:0 -4px 25px}
	.vc-carousel .splide__slide{padding:0 4px;box-sizing:border-box}
	.vc-carousel .vc-card-item{height:100%;box-sizing:border-box}
	.vc-carousel .splide__arrow{background:#fff;opacity:1;box-shadow:0 1px 4px rgba(0,0,0,.15);width:2rem;height:2rem}
	.vc-carousel .splide__arrow svg{fill:var(--vc-accent);width:1.1rem;height:1.1rem}
	.vc-carousel .splide__pagination {bottom: -30px !important;}
	.vc-carousel .splide__pagination__page{background:#d0d5dd;opacity:1}
	.vc-carousel .splide__pagination__page.is-active{background:var(--vc-accent);transform:scale(1.2)}
	.vc-hours-badge{display:inline-block;font-size:.7rem;font-weight:700;padding:.15rem .5rem;border-radius:20px;vertical-align:middle;margin-left:.4rem;text-transform:uppercase;letter-spacing:.02em}
	.vc-hours-badge.vc-open{background:#f0fdf4;color:#166534}
	.vc-hours-badge.vc-closed{background:#fef2f2;color:#b91c1c}
	.vc-hours-table{width:100%;border-collapse:collapse;font-size:.875rem}
	.vc-hours-table td{padding:.35rem 0;color:#4b5563}
	.vc-hours-table td:first-child{font-weight:600;color:#1a1a2e;width:40%}
	.vc-hours-table tr.vc-today td{color:var(--vc-accent);font-weight:700}
	.vc-slogan{margin:.3rem 0 0;font-size:.85rem;font-style:italic;color:var(--vc-accent)}
	.vc-about-text{margin:0;font-size:.9rem;color:#4b5563;line-height:1.55;white-space:normal;text-align: justify;}
	.vc-rich-content p{margin:0 0 .75rem}
	.vc-rich-content p:last-child{margin-bottom:0}
	.vc-rich-content ul,.vc-rich-content ol{margin:.5rem 0;padding-left:1.5rem}
	.vc-rich-content blockquote{margin:.75rem 0;padding-left:.75rem;border-left:3px solid var(--vc-accent);color:#6b7280;font-style:italic}
	
	.vc-location-card{background:var(--vc-accent-tint-light);border:var(--vc-accent-tint-border) solid 1px;border-radius:12px;overflow:hidden;padding:0}
	.vc-location-address{display:flex;align-items:flex-start;gap:.75rem;padding:1rem 1.25rem;font-size:.875rem;font-weight:600;color:#000;line-height:1.5}
	.vc-location-address svg{flex-shrink:0;margin-top:.1rem;color:var(--vc-accent);width:18px;height:18px}
	.vc-location-address span{word-break:break-word}
	
	.vc-map-frame{width:100%;height:220px;border-top:1px solid var(--vc-accent-tint-border);display:block;border-left:0;border-right:0;border-bottom:0}
	
	.vc-qr-card{background:var(--vc-accent-tint-light);border:var(--vc-accent-tint-border) solid 1px;border-radius:12px;overflow:hidden;padding:10px;margin-bottom:1em;text-align:center}
	.vc-qr{display:block;margin:0 auto;border:1px solid var(--vc-accent-tint-hover);border-radius:8px;background:#fff}
	.vc-qr-text{margin:.5rem 0 0;font-size:.8rem;color:#4b5563;line-height:1.4}
	
	.vc-save-contact{text-align:center}
	.vc-add-contact-btn,.vc-share-btn{display:inline-flex;align-items:center;gap:.5rem;padding:.6rem 1.25rem;border-radius:8px;font-size:.9rem;font-weight:600;transition:filter .15s;text-decoration:none;cursor:pointer;border:none}
	.vc-add-contact-btn{background:var(--vc-accent);color:#fff}
	.vc-add-contact-btn:hover{color:var(--vc-accent);background:var(--vc-accent-tint-border);border:1px solid var(--vc-accent)}
	.vc-share-btn{background:var(--vc-accent-tint-border);color:var(--vc-accent);border:1px solid var(--vc-accent)}
	.vc-share-btn:hover{background:rgba(0,0,0,.04)}
	.vc-save-actions{display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap}
	.vc-install-btn{display:inline-flex;align-items:center;gap:.5rem;background:#fff;color:var(--vc-accent);border:1px solid var(--vc-accent);padding:.6rem 1.25rem;border-radius:8px;font-size:.9rem;font-weight:600;cursor:pointer;transition:background .15s}
	.vc-install-btn:hover{background:var(--vc-accent-tint-border)}
	.vc-ios-hint{margin:.6rem 0 0;font-size:.78rem;color:#6b7280}
	.vc-bookmark-hint{margin:.6rem auto 0;max-width:280px;display:flex;align-items:center;justify-content:center;gap:.5rem;background:#f4f6f9;border-radius:6px;padding:.5rem .75rem;font-size:.78rem;color:#4b5563}
	.vc-bookmark-dismiss{background:none;border:none;color:#9ca3af;font-size:1rem;line-height:1;cursor:pointer;padding:0}
	.vc-bookmark-dismiss:hover{color:#4b5563}
	
	/* Share Modal */
	.vc-share-modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center}
	.vc-share-modal-content{background:#fff;border-radius:16px;max-width:460px;width:90%;max-height:80vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.3)}
	.vc-share-modal-header{display:flex;justify-content:space-between;align-items:center;padding:1.25rem 1.5rem .75rem;border-bottom:1px solid #eef0f3}
	.vc-share-modal-header h4{margin:0;font-size:1.1rem;font-weight:700;color:var(--vc-accent)}
	.vc-share-modal-close{background:none;border:none;font-size:1.5rem;cursor:pointer;color:#9ca3af;padding:0;line-height:1}
	.vc-share-modal-close:hover{color:#1a1a2e}
	.vc-share-modal-body{padding:1.25rem 1.5rem}
	.vc-share-url{background:#f4f6f9;padding:.5rem .75rem;border-radius:6px;font-size:.8rem;color:#4b5563;word-break:break-all;margin:0 0 1.25rem;text-align:center}
	.vc-share-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:.75rem}
	.vc-share-item{display:flex;flex-direction:column;align-items:center;gap:.3rem;padding:.6rem .3rem;border-radius:8px;text-decoration:none;color:#1a1a2e;transition:background .15s;cursor:pointer;background:#f8f9fa;border:none}
	.vc-share-item:hover{background:#eef0f3}
	.vc-share-icon{width:32px;height:32px;display:flex;align-items:center;justify-content:center}
	.vc-share-icon svg{width:24px;height:24px}
	.vc-share-label{font-size:.7rem;font-weight:500;color:#4b5563}
	.vc-share-facebook .vc-share-icon{color:#1877f2}
	.vc-share-twitter .vc-share-icon{color:#000}
	.vc-share-linkedin .vc-share-icon{color:#0a66c2}
	.vc-share-whatsapp .vc-share-icon{color:#25d366}
	.vc-share-email .vc-share-icon{color:#ea4335}
	.vc-share-copy .vc-share-icon{color:#6b7280}
	
	@media (max-width: 480px) {
		.vc-links-grid, .vc-contact-grid {grid-template-columns: 1fr;}
		.vc-share-grid {grid-template-columns: repeat(3,1fr);}
	}
	</style>
	<?php
}