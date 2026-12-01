<?php
declare(strict_types=1);

require __DIR__ . '/backend/src/bootstrap.php';

use App\Env;
use App\OgaProfiles;

function ogaProfileEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ogaProfileParagraphs(?string $value): string
{
    $paragraphs = preg_split('/\R\s*\R/', trim((string) $value)) ?: [];
    $html = '';

    foreach ($paragraphs as $paragraph) {
        $paragraph = trim($paragraph);
        if ($paragraph !== '') {
            $html .= '<p>' . nl2br(ogaProfileEscape($paragraph)) . '</p>';
        }
    }

    return $html;
}

$slug = (string) ($_GET['slug'] ?? '');
$profile = preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)
    ? OgaProfiles::findPublic($slug)
    : null;

$root = rtrim((string) Env::get('APP_URL', 'https://ogaaward.xyz/'), '/') . '/';
$siteName = 'OGA Awards';

if (!$profile) {
    http_response_code(404);
    $title = 'Profile Not Found | ' . $siteName;
    $description = 'This People of OGA profile does not exist or is not publicly available.';
    $canonical = $root . 'people/' . rawurlencode($slug);
    $image = $root . 'assets/images/logo/logo.jpeg';
    $name = 'Profile Not Found';
    $role = '';
    $category = '';
    $edition = '';
    $excerpt = $description;
    $biography = '';
    $message = '';
} else {
    $name = trim((string) $profile['name']);
    $role = trim((string) $profile['title']);
    $category = trim((string) $profile['category']);
    $edition = implode(' ', array_filter([
        $profile['editionName'] ?? '',
        $profile['editionLabel'] ?? '',
        $profile['year'] ?? '',
    ], static fn ($part): bool => (string) $part !== ''));

    $title = trim((string) ($profile['metaTitle'] ?? ''))
        ?: $name . ' | ' . $role . ' — ' . $siteName;

    $plainBio = trim(strip_tags((string) ($profile['biography'] ?? '')));
    $description = trim((string) ($profile['metaDescription'] ?? ''))
        ?: trim((string) ($profile['excerpt'] ?? ''))
        ?: ($plainBio !== '' ? $plainBio : $name . ' — ' . $role . ' at ' . $siteName . '.');

    $description = mb_substr(preg_replace('/\s+/', ' ', $description) ?? $description, 0, 300);
    $canonical = $root . 'people/' . rawurlencode((string) $profile['slug']);

    $photoPath = (string) ($profile['photo'] ?? '');
    if (
        $photoPath !== ''
        && preg_match('#^uploads/[a-z0-9_-]+/[a-f0-9]{2}/[a-f0-9]+\.webp$#', $photoPath)
    ) {
        $image = $root . implode('/', array_map('rawurlencode', explode('/', $photoPath)));
    } else {
        $image = $root . 'assets/images/logo/logo.jpeg';
    }

    $excerpt = trim((string) ($profile['excerpt'] ?? ''));
    $biography = ogaProfileParagraphs($profile['biography'] ?? '');
    $message = ogaProfileParagraphs($profile['message'] ?? '');
}

$eTitle = ogaProfileEscape($title);
$eDescription = ogaProfileEscape($description);
$eCanonical = ogaProfileEscape($canonical);
$eImage = ogaProfileEscape($image);
$eName = ogaProfileEscape($name);
$eRole = ogaProfileEscape($role);
$eCategory = ogaProfileEscape($category);
$eEdition = ogaProfileEscape($edition);
$eExcerpt = ogaProfileEscape($excerpt ?? '');

$personJsonLd = null;
if ($profile) {
    $personJsonLd = json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => $name,
        'jobTitle' => $role,
        'description' => $description,
        'image' => $image,
        'url' => $canonical,
        'worksFor' => [
            '@type' => 'Organization',
            'name' => 'OGITECH Student Awards',
            'url' => $root,
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

$template = file_get_contents(__DIR__ . '/people.html');
if ($template === false) {
    http_response_code(500);
    exit('Page could not be loaded.');
}

$metadata = '
  <meta name="description" content="' . $eDescription . '">
  <meta name="robots" content="' . ($profile ? 'index, follow' : 'noindex, follow') . '">
  <link rel="canonical" href="' . $eCanonical . '">
  <meta property="og:type" content="profile">
  <meta property="og:site_name" content="' . ogaProfileEscape($siteName) . '">
  <meta property="og:locale" content="en_NG">
  <meta property="og:title" content="' . $eTitle . '">
  <meta property="og:description" content="' . $eDescription . '">
  <meta property="og:url" content="' . $eCanonical . '">
  <meta property="og:image" content="' . $eImage . '">
  <meta property="og:image:alt" content="' . $eName . '">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="' . $eTitle . '">
  <meta name="twitter:description" content="' . $eDescription . '">
  <meta name="twitter:image" content="' . $eImage . '">
';

if ($personJsonLd !== null) {
    $metadata .= '<script type="application/ld+json">' . $personJsonLd . '</script>';
}

$template = str_replace(
    '<base href="../../" />',
    '<base href="' . ogaProfileEscape($root) . '" />',
    $template
);
$template = str_replace(
    '<title>People of OGA | OGA Awards</title>',
    '<title>' . $eTitle . '</title>',
    $template
);
$template = preg_replace_callback(
    '/<meta\\s+name="description"\\s+content="[^"]*"\\s*\\/?\\s*>/i',
    static fn (): string => '<meta name="description" content="' . $eDescription . '">',
    $template,
    1
) ?? $template;
$template = str_replace('</head>', $metadata . "\n</head>", $template);

if (!$profile) {
    $body = '<section class="oga-section"><div class="container" style="max-width:40rem">'
        . '<div class="oga-panel"><h1>Profile not found</h1>'
        . '<p>This profile does not exist or is not publicly available.</p>'
        . '<a class="btn btn-gold" href="' . ogaProfileEscape($root . 'about') . '">Back to About</a>'
        . '</div></div></section>';
} else {
    $body = '<section class="oga-pagehero"><div class="container">'
        . '<nav aria-label="Breadcrumb"><ol class="breadcrumb">'
        . '<li class="breadcrumb-item"><a href="' . ogaProfileEscape($root) . '">Home</a></li>'
        . '<li class="breadcrumb-item"><a href="' . ogaProfileEscape($root . 'about') . '">About</a></li>'
        . '<li class="breadcrumb-item active" aria-current="page">People of OGA</li>'
        . '</ol></nav><span class="oga-eyebrow d-block mb-2">People of OGA</span>'
        . '<h1>' . $eName . '</h1><p class="oga-pagehero__lead">' . $eRole . '</p>'
        . '</div></section>'
        . '<section class="oga-section pt-0"><div class="container" style="max-width:68rem">'
        . '<article class="oga-public-person"><div class="oga-public-person__header">'
        . '<div class="oga-public-person__portrait"><img src="' . $eImage . '" alt="' . $eName . '"></div>'
        . '<div class="oga-public-person__identity"><span class="oga-eyebrow">' . $eCategory . '</span>'
        . '<h2>' . $eName . '</h2><p class="oga-public-person__title">' . $eRole . '</p>'
        . ($edition !== '' ? '<p class="oga-public-person__edition"><i class="fa-regular fa-calendar me-2"></i>' . $eEdition . '</p>' : '')
        . '</div></div><div class="oga-public-person__content">'
        . ($excerpt !== '' ? '<p class="oga-public-person__excerpt">' . $eExcerpt . '</p>' : '')
        . ($biography !== '' ? '<section class="oga-profile-block"><span class="oga-eyebrow">About</span><h2>Get to Know ' . ogaProfileEscape(strtok($name, ' ') ?: $name) . '</h2>' . $biography . '</section>' : '')
        . ($message !== '' ? '<section class="oga-public-person__message"><span class="oga-eyebrow">Official Message</span><h2>A Message from ' . ogaProfileEscape(strtok($name, ' ') ?: $name) . '</h2>' . $message . '</section>' : '')
        . '<div class="oga-public-person__actions"><a href="' . ogaProfileEscape($root . 'about') . '" class="btn btn-ghost"><i class="fa-solid fa-arrow-left me-2"></i>Back to About</a>'
        . '<button class="btn btn-gold" id="sharePersonBtn" type="button"><i class="fa-solid fa-share-nodes me-2"></i>Share Profile</button>'
        . '</div></div></article></div></section>';
}

$template = str_replace('<main id="app" tabindex="-1"></main>', '<main id="app" tabindex="-1">' . $body . '</main>', $template);

header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: ' . ($profile ? 'index, follow' : 'noindex, follow'));
header('Cache-Control: public, max-age=300');
echo $template;
