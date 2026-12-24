<?php
declare(strict_types=1);
/** careers.seoacuity.com: talks to the hiring system, server to server. No database and no secret in this repo. */

const ENGINE = 'https://script.google.com/macros/s/AKfycbz8k5qi9S-urzZLDoBzyKiq7NX6yFtg0rliqwUYZpt4jlR6wq0IASEmPDBkRJcSCdzG/exec';
const ENGINE_FN = ['config', 'register', 'verify', 'getState', 'begin', 'saveDraft', 'openTwist', 'finish'];
const SITE = 'https://careers.seoacuity.com';

function h(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Private folder next to the web root (or ./data, closed by .htaccess, when that is not writable). */
function data_dir(): string {
    static $d = null;
    if ($d !== null) return $d;
    foreach ([dirname(__DIR__, 2) . '/careers-data', dirname(__DIR__) . '/data'] as $p) {
        if (is_dir($p) || @mkdir($p, 0700, true)) if (is_writable($p)) return $d = $p;
    }
    throw new RuntimeException('no writable data folder');
}
/** Optional careers-data/config.php (return ['hub' => …, 'engine' => …]): other addresses for a local test. */
function conf(string $k, string $default): string {
    static $c = null;
    if ($c === null) $c = is_file(data_dir() . '/config.php') ? (array)require data_dir() . '/config.php' : [];
    return (string)($c[$k] ?? $default);
}

/** Ed25519 key pair made here on the first run. Only the public half ever leaves (GET /key). */
function key_pair(): string {
    static $kp = null;
    if ($kp !== null) return $kp;
    $f = data_dir() . '/key';
    if (!is_file($f)) {
        $tmp = $f . '.' . bin2hex(random_bytes(4));
        file_put_contents($tmp, sodium_crypto_sign_keypair()); chmod($tmp, 0600);
        if (!@link($tmp, $f) && !is_file($f)) rename($tmp, $f);   // link() never replaces a key another request just made
        @unlink($tmp);
    }
    $kp = (string)file_get_contents($f);
    if (strlen($kp) !== SODIUM_CRYPTO_SIGN_KEYPAIRBYTES) throw new RuntimeException('bad key file');
    return $kp;
}

/** Signed call to the hiring system. null = it did not answer. */
function hub(array $data, int $timeout = 20, ?int &$code = null): ?array {
    $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); $t = (string)time();
    $ch = curl_init(conf('hub', 'https://hub.seoacuity.com/careers_api.php'));
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Expect:', 'X-Careers-Time: ' . $t, 'X-Careers-Sig: ' . base64_encode(sodium_crypto_sign_detached($t . "\n" . $body, sodium_crypto_sign_secretkey(key_pair())))]]);
    $r = json_decode((string)curl_exec($ch), true); $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($code !== 200 || !is_array($r)) { error_log("careers: hiring system answered $code to " . $data['act']); return null; }
    return $r;
}

/** Open jobs + core values, read live and kept a minute. While the hiring system is down the last copy is shown. */
function site_data(): ?array {
    $f = data_dir() . '/public.json';
    $old = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
    if ($old && time() - filemtime($f) < 60) return $old;
    $tried = data_dir() . '/public.try';
    if ($old && is_file($tried) && time() - filemtime($tried) < 20) return $old;   // it just failed: don't make every visitor wait
    touch($tried); clearstatcache(true, $tried);
    $new = hub(['act' => 'public'], $old ? 6 : 15);
    if (!$new || empty($new['ok'])) return $old;
    file_put_contents($f . '.tmp', json_encode($new, JSON_UNESCAPED_UNICODE)); rename($f . '.tmp', $f);
    return $new;
}

/** true while $ip made fewer than $max calls of this kind in the last hour, and counts this one. */
function allow(string $kind, string $ip, int $max): bool {
    $dir = data_dir() . '/rate';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    if (random_int(1, 200) === 1) foreach (glob($dir . '/*') ?: [] as $x) if (filemtime($x) < time() - 7200) @unlink($x);
    $fh = fopen($dir . '/' . hash('sha256', $kind . '|' . $ip), 'c+');
    if (!$fh) return true;
    flock($fh, LOCK_EX);
    $at = array_filter(explode("\n", (string)stream_get_contents($fh)), fn($t) => (int)$t > time() - 3600);
    $ok = count($at) < $max;
    if ($ok) $at[] = (string)time();
    ftruncate($fh, 0); rewind($fh); fwrite($fh, implode("\n", $at)); fclose($fh);
    return $ok;
}
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64); }

/** Form token: issue time + HMAC. No cookie, because in-app browsers (LinkedIn, WhatsApp) drop them. */
function token_mac(string $t): string { return hash_hmac('sha256', 'apply|' . $t, key_pair()); }
function form_token(): string { $t = (string)time(); return $t . '.' . token_mac($t); }
/** '' = fine, else the text for the applicant. */
function token_error(string $tok): string {
    if (!preg_match('/^(\d{10})\.([0-9a-f]{64})$/', $tok, $m) || !hash_equals(token_mac($m[1]), $m[2]) || time() - (int)$m[1] > 86400)
        return 'انتهت صلاحية الصفحة. راجع بياناتك واضغط إرسال مرة أخرى.';
    return time() - (int)$m[1] < 3 ? 'أُرسل الطلب بسرعة كبيرة. انتظر ثوانٍ قليلة ثم أعد المحاولة.' : '';
}

/** One call to the test engine (Google Apps Script). null = no usable answer. */
function engine(string $fn, array $args): ?array {
    $ch = curl_init(conf('engine', ENGINE));
    curl_setopt_array($ch, [CURLOPT_POSTFIELDS => json_encode(['fn' => $fn, 'args' => $args], JSON_UNESCAPED_UNICODE), CURLOPT_HTTPHEADER => ['Content-Type: text/plain;charset=utf-8', 'Expect:'],
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 4, CURLOPT_TIMEOUT => 35, CURLOPT_CONNECTTIMEOUT => 8]);
    $r = json_decode((string)curl_exec($ch), true);
    curl_close($ch);
    return is_array($r) && isset($r['status']) || ($fn === 'config' && is_array($r)) ? $r : null;
}

/** Closes the visitor's connection, the script goes on. */
function answer_and_continue(string $json, int $code = 200): void {
    ignore_user_abort(true); set_time_limit(120);
    http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    echo $json;
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
    else { while (ob_get_level()) ob_end_flush(); flush(); }
}

/**
 * Sends one test step to the candidate's record. Steps go through a queue folder in order, so nothing is lost while the
 * hiring system is down: the next step (or the next visitor) sends what is waiting. One request sends at a time, the
 * others only drop their step, and after a failure nobody tries for 20 seconds: a slow hiring system never holds up the test.
 */
function note(?array $step): void {
    $dir = data_dir() . '/queue';
    if (!is_dir($dir . '/failed')) @mkdir($dir . '/failed', 0700, true);
    if ($step) {
        $f = sprintf('%s/%.6F-%s', $dir, microtime(true), bin2hex(random_bytes(4)));
        file_put_contents($f . '.tmp', json_encode($step, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)); rename($f . '.tmp', $f . '.json');
    }
    $down = $dir . '/down';
    $wait = function () use ($down): bool { clearstatcache(true, $down); return is_file($down) && time() - filemtime($down) < 20; };
    while (($files = glob($dir . '/*.json') ?: []) && !$wait()) {
        $lock = fopen($dir . '/lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return;   // whoever holds it looks again before leaving
        foreach ($files as $f) {
            if (!is_file($f)) continue;
            $data = json_decode((string)file_get_contents($f), true);
            if (is_array($data) && hub(['act' => 'test'] + $data, 20, $code) === null) {
                if ($code !== 400 && ($code !== 500 || time() - filemtime($f) < 6 * 3600)) { touch($down); break; }   // keep the order, try again later
                rename($f, $dir . '/failed/' . basename($f));   // refused, or an error for hours: one bad step must not hold up the others
                continue;
            }
            @unlink($f);
        }
        fclose($lock);
    }
    if (random_int(1, 50) === 1) foreach (glob($dir . '/failed/*') ?: [] as $f) if (filemtime($f) < time() - 30 * 86400) @unlink($f);
}
