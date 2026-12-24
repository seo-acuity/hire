<?php
declare(strict_types=1);
/**
 * careers.seoacuity.com
 *   /              open jobs + how we work (core values)
 *   /jobs/<slug>   one job + apply form
 *   /test          practical test (?c=<personal link> · ?id=<access code>), /test/api = its calls
 *   /key           public key the hiring system checks our requests with
 */
require __DIR__ . '/app/lib.php';
date_default_timezone_set('Africa/Cairo');
mb_internal_encoding('UTF-8');

header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: private, no-store');
header_remove('X-Powered-By');

$path = '/' . trim(rawurldecode((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH)), '/');
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

if ($path === '/key') { header('Content-Type: text/plain'); exit(base64_encode(sodium_crypto_sign_publickey(key_pair()))); }
if ($path === '/robots.txt') { header('Content-Type: text/plain'); exit("User-agent: *\nDisallow: /test\nSitemap: " . SITE . "/sitemap.xml\n"); }
if ($path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' . SITE . '/</loc></url>';
    foreach (site_data()['jobs'] ?? [] as $j) echo '<url><loc>' . h(SITE . '/jobs/' . $j['slug']) . '</loc></url>';
    exit('</urlset>');
}
if ($path === '/test') { require __DIR__ . '/app/test.php'; exit; }
if ($path === '/test/api') {
    $bad = fn(int $code, string $status = 'error') => answer_and_continue(json_encode(['status' => $status]), $code);
    if (!$isPost || !in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin', 'none'], true)) { $bad(405); exit; }
    $raw = (string)file_get_contents('php://input', false, null, 0, 200001);
    $in = strlen($raw) > 200000 ? null : json_decode($raw, true);
    $fn = is_array($in) ? (string)($in['fn'] ?? '') : ''; $args = is_array($in['args'] ?? null) ? array_values($in['args']) : null;
    if (!in_array($fn, ENGINE_FN, true) || $args === null) { $bad(400); exit; }
    if (!allow('test', client_ip(), 3000)) { $bad(200, 'busy'); exit; }
    // register sends an email, verify guesses a code: a few an hour per visitor
    if (($fn === 'register' && !allow('register', client_ip(), 12)) || ($fn === 'verify' && !allow('verify', client_ip(), 40))) { $bad(200, 'busy'); exit; }
    $res = engine($fn, $args);
    if (!$res) { $bad(502); exit; }
    answer_and_continue(json_encode($res, JSON_UNESCAPED_UNICODE));
    if (!in_array($fn, ['config', 'register'], true) && in_array($res['status'] ?? '', ['ok', 'new', 'running', 'done'], true)) note(['fn' => $fn, 'args' => $args, 'res' => $res, 'c' => substr((string)($in['c'] ?? ''), 0, 60), 'at' => time()]);
    exit;
}

$data = site_data();
$job = null; $err = ''; $done = false; $old = [];
if (preg_match('~^/jobs/([a-z0-9-]{1,80})$~', $path, $m)) {
    foreach ($data['jobs'] ?? [] as $j) if ($j['slug'] === $m[1]) $job = $j;
    $done = $job && !$isPost && isset($_GET['sent']);
    if ($job && $isPost) {
        $old = array_map(fn($v) => is_string($v) ? $v : '', $_POST);
        $f = $_FILES['cv'] ?? null;
        if (!$_POST || in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($f['size'] ?? 0) > 5 * 1024 * 1024) $err = 'يجب أن يكون حجم السيرة الذاتية أقل من 5 ميجابايت.';
        elseif (trim($old['website'] ?? '') !== '') $done = true;   // hidden field, only bots fill it
        elseif (($err = token_error($old['_t'] ?? '')) !== '') { /* shown above the form */ }
        elseif (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || !str_starts_with($cv = (string)file_get_contents($f['tmp_name']), '%PDF-')) $err = 'ارفع سيرتك الذاتية (CV) بصيغة PDF.';
        elseif (!allow('apply', client_ip(), 20)) $err = 'أرسلت أكثر من طلب خلال وقت قصير. حاول مرة أخرى بعد ساعة.';
        else {
            $r = hub(['act' => 'apply', 'job' => $job['slug'], 'ip' => client_ip(), 'cv' => base64_encode($cv), 'fields' => array_intersect_key($old, array_flip(['name', 'email', 'phone', 'linkedin', 'cv_url', 'expected_salary', 'past_work', 'cover_note']))], 60);
            $done = !empty($r['ok']);
            if (!$done) $err = (string)($r['error'] ?? '') ?: 'تعذّر إرسال الطلب الآن. حاول مرة أخرى بعد دقائق.';
        }
        if ($done) { header('Location: /jobs/' . $job['slug'] . '?sent=1#apply', true, 303); exit; }   // a refresh must not send it twice
    }
} elseif ($path !== '/') http_response_code(404);
if ($path !== '/' && !$job) http_response_code($data ? 404 : 503);
elseif (!$data) http_response_code(503);
require __DIR__ . '/app/page.php';
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
if (glob(data_dir() . '/queue/*.json')) note(null);   // steps that were waiting for the hiring system
