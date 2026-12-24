<?php
declare(strict_types=1);
/** Practical test page. The page itself is assets/test.js. */
$a = fn(string $f) => '/assets/' . $f . '?v=' . filemtime(dirname(__DIR__) . '/assets/' . $f);
$t = 'التقييم العملي: Senior SEO | SEO Acuity'; $d = 'تقييم عملي لوظيفة Senior SEO في SEO Acuity: 30 دقيقة من مهام العمل اليومي.';
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex');
?><!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($t) ?></title><meta name="description" content="<?= h($d) ?>"><meta name="robots" content="noindex">
<meta property="og:title" content="<?= h($t) ?>"><meta property="og:description" content="<?= h($d) ?>"><meta property="og:type" content="website"><meta property="og:url" content="<?= SITE ?>/test"><meta property="og:image" content="<?= SITE ?>/assets/og.png"><meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#0B1F2E"><link rel="icon" href="/assets/icon.svg"><link rel="stylesheet" href="<?= $a('test.css') ?>"></head>
<body><div id="app" style="display:contents"></div><div id="say" role="status" aria-live="polite" style="position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)"></div>
<noscript><p style="padding:24px">فعّل JavaScript في المتصفح لفتح التقييم.</p></noscript><script src="<?= $a('test.js') ?>"></script></body></html>
