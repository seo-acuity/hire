<?php
declare(strict_types=1);
/** Jobs list, one job, or "not found". @var ?array $data @var ?array $job @var string $err @var bool $done @var array $old @var string $path */
const MODE = ['onsite' => 'من المقر', 'remote' => 'عن بُعد', 'hybrid' => 'هجين'];
const EMPLOY = ['full_time' => 'دوام كامل', 'part_time' => 'دوام جزئي', 'freelance' => 'عمل حر'];
$facts = fn(array $j) => array_values(array_filter([$j['department'] ?? '', $j['location'] ?? '', MODE[$j['work_mode'] ?? ''] ?? '', EMPLOY[$j['employment_type'] ?? ''] ?? '']));
/** Job text as typed in the hiring system: "•" and "1." lines = list items, a short line ending in ":" or "؟" = heading. $list: every other line is an item too. */
$rich = function (string $text, bool $list = false): string {
    $out = ''; $open = '';
    $to = function (string $tag) use (&$out, &$open) { if ($tag !== $open) { $out .= ($open ? "</$open>" : '') . ($tag ? "<$tag>" : ''); $open = $tag; } };
    foreach (preg_split('/\R/u', trim($text)) as $l) {
        $l = trim($l);
        if ($l === '') { if (!$list) $to(''); continue; }
        if (preg_match('/^[•*\-–]\s*(.+)$/u', $l, $m)) { $to('ul'); $out .= '<li>' . h($m[1]) . '</li>'; }
        elseif (preg_match('/^[0-9٠-٩]{1,2}[.)\-]\s*(.+)$/u', $l, $m)) { $to('ol'); $out .= '<li>' . h($m[1]) . '</li>'; }
        elseif (preg_match('/[:؟]$/u', $l) && mb_strlen($l) < 60) { $to(''); $out .= '<h3>' . h($l) . '</h3>'; }
        elseif ($list) { $to('ul'); $out .= '<li>' . h($l) . '</li>'; }
        else { $to(''); $out .= '<p>' . h($l) . '</p>'; }
    }
    $to('');
    return $out;
};
$home = $path === '/';
$title = $job ? $job['title'] . ' | وظائف SEO Acuity' : ($home ? 'الوظائف المفتوحة | SEO Acuity' : 'الصفحة غير موجودة | SEO Acuity');
$desc = $job ? mb_strimwidth(trim((string)preg_replace('/\s+/u', ' ', (string)$job['description'])), 0, 155, '…') : 'الوظائف المفتوحة في SEO Acuity وطريقة التقديم، والقيم التي نعمل بها كل يوم.';
$url = SITE . ($job ? '/jobs/' . $job['slug'] : '/');
$ld = null;
if ($job) {
    $ld = ['@context' => 'https://schema.org', '@type' => 'JobPosting', 'title' => $job['title'], 'description' => $rich((string)$job['description']) . '<h3>المطلوب</h3>' . $rich((string)$job['requirements'], true),
        'datePosted' => substr((string)($job['opened_at'] ?: date('Y-m-d')), 0, 10), 'directApply' => true, 'url' => $url,
        'employmentType' => ['full_time' => 'FULL_TIME', 'part_time' => 'PART_TIME', 'freelance' => 'CONTRACTOR'][$job['employment_type'] ?? ''] ?? 'OTHER',
        'hiringOrganization' => ['@type' => 'Organization', 'name' => 'SEO Acuity', 'sameAs' => 'https://seoacuity.com', 'logo' => SITE . '/assets/og.png']];
    if (($job['work_mode'] ?? '') === 'remote') $ld += ['jobLocationType' => 'TELECOMMUTE', 'applicantLocationRequirements' => ['@type' => 'Country', 'name' => 'Egypt']];
    else $ld += ['jobLocation' => ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $job['location'] ?: 'Cairo', 'addressCountry' => 'EG']]];
}
$v = fn(string $k) => h($old[$k] ?? '');
$css = '/assets/style.css?v=' . filemtime(dirname(__DIR__) . '/assets/style.css');
?><!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?></title><meta name="description" content="<?= h($desc) ?>"><?php if ($home || $job): ?><link rel="canonical" href="<?= h($url) ?>"><?php else: ?><meta name="robots" content="noindex"><?php endif; ?>
<meta property="og:title" content="<?= h($title) ?>"><meta property="og:description" content="<?= h($desc) ?>"><meta property="og:type" content="website"><meta property="og:url" content="<?= h($url) ?>"><meta property="og:image" content="<?= SITE ?>/assets/og.png"><meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#0B1F2E"><link rel="icon" href="/assets/icon.svg"><link rel="stylesheet" href="<?= $css ?>">
<?php if ($ld): ?><script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script><?php endif; ?></head>
<body><header class="top"><div class="in">
<a class="logo" href="/"><img src="/assets/logo.svg" alt="SEO Acuity" width="84" height="68"></a>
<?php if ($job): ?>
<h1><?= h($job['title']) ?></h1>
<ul class="tags"><?php foreach ($facts($job) as $f): ?><li><bdi><?= h($f) ?></bdi></li><?php endforeach; ?></ul>
<?php if (!$done): ?><a class="btn" href="#apply">قدّم على الوظيفة</a><?php endif; ?>
<?php elseif ($home): ?>
<h1>انضم إلى فريق تُقاس نتيجة عمله</h1>
<p>نبني في SEO Acuity أنظمة نمو عضوي لعملاء في الخليج وأوروبا وأمريكا. إذا كنت تحب العمل الذي تظهر نتيجته بالأرقام، فتصفّح الوظائف المفتوحة وقدّم على ما يناسبك.</p>
<?php else: ?>
<h1><?= $data ? 'هذه الصفحة غير موجودة' : 'الصفحة غير متاحة مؤقتًا' ?></h1>
<p><?= $data ? 'ربما أُغلق التقديم على الوظيفة أو تغيّر الرابط. هذه هي الوظائف المفتوحة الآن.' : 'نعمل على إعادتها. حاول مرة أخرى بعد دقائق.' ?></p>
<?php endif; ?>
</div></header>
<main class="in">
<?php if ($job): ?>
<a class="back" href="/">كل الوظائف</a>
<div class="cols"><article>
<?php if (trim((string)$job['description']) !== ''): ?><h2>عن الوظيفة</h2><?= $rich((string)$job['description']) ?><?php endif; ?>
<?php if (trim((string)$job['requirements']) !== ''): ?><h2>المطلوب</h2><?= $rich((string)$job['requirements'], true) ?><?php endif; ?>
<h2>خطوات التوظيف</h2><ol><li>نراجع سيرتك الذاتية وأعمالك.</li><li>نجري معك مقابلة.</li><li>تنفّذ مهمة عملية قصيرة.</li><li>نرسل إليك العرض.</li></ol><p class="soft">سنرد عليك في كل الأحوال.</p>
</article>
<section class="card" id="apply">
<?php if ($done): ?><div class="ok" role="status"><h2>استلمنا طلبك</h2><p>سنراجعه ونتواصل معك قريبًا. بالتوفيق!</p></div>
<?php else: ?>
<h2>قدّم على الوظيفة</h2>
<?php if ($err): ?><p class="err" role="alert" id="err"><?= h($err) ?><?php if (!empty($old['name'])): ?> <b>أعد اختيار ملف السيرة الذاتية قبل الإرسال.</b><?php endif; ?></p><?php endif; ?>
<form method="post" action="/jobs/<?= h($job['slug']) ?>#apply" enctype="multipart/form-data"><input type="hidden" name="_t" value="<?= h(form_token()) ?>">
<div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
<label>الاسم الكامل<input name="name" value="<?= $v('name') ?>" required minlength="3" maxlength="160" autocomplete="name"></label>
<label>البريد الإلكتروني<input name="email" type="email" value="<?= $v('email') ?>" required dir="ltr" maxlength="160" autocomplete="email"></label>
<label>رقم الهاتف (واتساب)<input name="phone" type="tel" value="<?= $v('phone') ?>" required dir="ltr" maxlength="20" autocomplete="tel"></label>
<label>حسابك على LinkedIn<input name="linkedin" value="<?= $v('linkedin') ?>" required dir="ltr" placeholder="linkedin.com/in/…" maxlength="400"></label>
<label>السيرة الذاتية (PDF، أقل من 5 ميجابايت)<input name="cv" type="file" required accept="application/pdf,.pdf"></label>
<label>رابط لأعمالك السابقة أو لعمل نفّذته<input name="cv_url" value="<?= $v('cv_url') ?>" required dir="ltr" placeholder="https://…" maxlength="400"></label>
<label>الراتب الشهري المتوقع بالجنيه المصري<input name="expected_salary" type="number" min="1" step="any" value="<?= $v('expected_salary') ?>" required dir="ltr"></label>
<label>احكِ لنا عن عمل نفّذته وتفخر به: ماذا فعلت، وما النتيجة؟<textarea name="past_work" rows="4" required minlength="30" maxlength="3000"><?= $v('past_work') ?></textarea></label>
<label>لماذا أنت مناسب لهذه الوظيفة؟ (اختياري)<textarea name="cover_note" rows="4" maxlength="3000"><?= $v('cover_note') ?></textarea></label>
<button class="btn">أرسل الطلب</button>
<p class="soft">نستخدم بياناتك لأغراض التوظيف فقط، ولا يطّلع عليها إلا فريق التوظيف في SEO Acuity.</p>
</form>
<?php endif; ?>
</section></div>
<?php else: ?>
<?php if ($data): ?>
<section><h2>الوظائف المفتوحة</h2>
<?php foreach ($data['jobs'] as $j): ?><a class="job" href="/jobs/<?= h($j['slug']) ?>"><h3><?= h($j['title']) ?></h3><ul class="tags"><?php foreach ($facts($j) as $f): ?><li><bdi><?= h($f) ?></bdi></li><?php endforeach; ?></ul><p><?= h(mb_strimwidth(trim((string)preg_replace('/\s+/u', ' ', (string)$j['description'])), 0, 200, '…')) ?></p><span class="more">التفاصيل والتقديم</span></a>
<?php endforeach; if (!$data['jobs']): ?><p class="card">لا توجد وظائف مفتوحة الآن. تابعنا على LinkedIn لتعرف الجديد.</p><?php endif; ?>
</section>
<?php if ($home && $data['values']): ?><section><h2>القيم التي نعمل بها</h2><p class="soft">نبحث عن أشخاص يشبهوننا في هذه القيم، وهي جزء من كل مقابلة.</p><div class="values"><?php foreach ($data['values'] as $x): ?><div><h3><?= h($x['name']) ?></h3><p><?= h($x['meaning']) ?></p></div><?php endforeach; ?></div></section><?php endif; ?>
<?php endif; endif; ?>
</main>
<footer><div class="in"><a href="https://seoacuity.com" dir="ltr">seoacuity.com</a></div></footer>
</body></html>
