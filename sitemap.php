<?php
declare(strict_types=1);

require __DIR__ . '/backend/src/bootstrap.php';

use App\Env;
use App\OgaProfiles;

$root = rtrim((string) Env::get('APP_URL', 'https://ogaaward.xyz/'), '/') . '/';

$staticPaths = [
    '' => '1.0',
    'about' => '0.8',
    'advertise' => '0.6',
    'categories' => '0.9',
    'committee' => '0.7',
    'contact' => '0.6',
    'editions' => '0.8',
    'faq' => '0.6',
    'gallery' => '0.7',
    'news' => '0.8',
    'results' => '0.8',
    'terms' => '0.3',
    'privacy' => '0.3',
];

$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($staticPaths as $path => $priority) {
    $xml .= "  <url><loc>" . htmlspecialchars($root . $path, ENT_XML1 | ENT_COMPAT, 'UTF-8')
        . "</loc><priority>{$priority}</priority></url>\n";
}

foreach (OgaProfiles::publicList() as $profile) {
    $url = $root . 'people/' . rawurlencode((string) $profile['slug']);
    $lastmod = !empty($profile['updatedAt'])
        ? date('c', strtotime((string) $profile['updatedAt']))
        : null;

    $xml .= "  <url><loc>" . htmlspecialchars($url, ENT_XML1 | ENT_COMPAT, 'UTF-8') . "</loc>";
    if ($lastmod) {
        $xml .= '<lastmod>' . htmlspecialchars($lastmod, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</lastmod>';
    }
    $xml .= '<changefreq>monthly</changefreq><priority>0.7</priority></url>' . "\n";
}

$xml .= '</urlset>';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=300');
echo $xml;
