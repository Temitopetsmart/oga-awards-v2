<?php
declare(strict_types=1);

require dirname(__DIR__) . '/backend/src/bootstrap.php';

use App\Cache;
use App\Catalog;
use App\Database;
use App\Response;
use App\SettingsApi;
use App\OgaProfiles;

// Compress the answer when the browser accepts it. (If Apache compresses too, it sees ours and leaves it alone.)
if (extension_loaded('zlib') && !ini_get('zlib.output_compression') && str_contains((string) ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip')) {
    ini_set('zlib.output_compression', '1');
}

$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');                       // e.g. /oga-awards-v2/api
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$path = substr($path, strlen($base));
$path = '/' . trim(preg_replace('#^/index\.php#', '', $path), '/');         // works with or without URL rewriting
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && $path === '/health') {
    $pdo = Database::pdo();
    $pdo->query('SELECT 1');                                     // proves the database answers
    $body = ['ok' => true, 'database' => 'connected', 'time' => date('c')];
    if (App\Env::bool('APP_DEBUG')) {
        $body['tables']   = (int) $pdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn();
        $body['editions'] = (int) $pdo->query('SELECT COUNT(*) FROM editions')->fetchColumn();   // counts only while debugging locally
    }
    Response::json($body);
}

// ---- Site mode: while maintenance is on, public changes are refused (admin, payment confirmations and the webhook stay open) ----
App\Maintenance::guard($method, $path);

// ---- Invitation links (public: the token is the secret) ----
if ($method === 'GET' && preg_match('#^/invite/([A-Za-z0-9]+)$#', $path, $m)) {
    App\InviteApi::info($m[1]);
}

if ($method === 'POST' && $path === '/admin-password/forgot') {
    \App\AdminAccountApi::forgot();
}
if ($method === 'POST' && $path === '/admin-password/reset') {
    \App\AdminAccountApi::reset();
}

if ($method === 'POST' && $path === '/invite/accept') {
    App\InviteApi::accept();
}

// ---- Admin area (sign-in, session, permissions) ----
if (str_starts_with($path, '/admin/')) {
    App\AdminApi::handle($method, $path);
}

// ---- Contact form (public) ----
if ($method === 'POST' && $path === '/contact') {
    App\MessagesApi::submit();
}

// ---- Committee recruitment (public) ----
if ($method === 'GET' && $path === '/committee/recruitment') {
    App\CommitteeApi::publicWindow();
}
if ($method === 'POST' && $path === '/committee/applications') {
    App\CommitteeApi::apply();
}

// ---- Paying for votes (public) and the Flutterwave webhook ----
if ($method === 'POST' && $path === '/votes/orders') {
    App\VoteApi::createOrder();
}
if ($method === 'POST' && preg_match('#^/votes/orders/([A-Z0-9-]+)/confirm$#', $path, $m)) {
    App\VoteApi::confirm($m[1]);
}
if ($method === 'POST' && $path === '/webhooks/flutterwave') {
    App\VoteApi::webhook();
}

// ---- Buying and finding tickets (public) ----
if ($method === 'POST' && $path === '/tickets/orders') {
    App\TicketApi::createOrder();
}
if ($method === 'POST' && preg_match('#^/tickets/orders/([A-Z0-9-]+)/confirm$#', $path, $m)) {
    App\TicketApi::confirm($m[1]);
}
if ($method === 'POST' && $path === '/tickets/holder') {
    App\TicketApi::setHolder();
}
if ($method === 'POST' && $path === '/tickets/lookup') {
    App\TicketApi::lookup();
}

// ---- Face of the moment (public): who is in the spotlight right now and when it changes. Never cached by the browser. ----
if ($method === 'GET' && $path === '/spotlight/now') {
    header('Cache-Control: no-store');
    App\Response::json(App\Spotlight::now());
}

// ---- Advertising (public): showing ads, counting, the order form, paying, the advertiser's status page ----
if ($method === 'GET' && $path === '/ads/serve') {
    App\AdApi::serve();
}
if ($method === 'POST' && $path === '/ads/seen') {
    App\AdApi::seen();
}
if ($method === 'GET' && preg_match('#^/ads/click/(\d+)$#', $path, $m)) {
    App\AdApi::click((int) $m[1]);
}
if ($method === 'POST' && $path === '/ads/apply') {
    App\AdApi::apply();
}
if ($method === 'POST' && preg_match('#^/ads/orders/([A-Z0-9-]+)/confirm$#', $path, $m)) {
    App\AdApi::confirm($m[1]);
}
if ($method === 'POST' && $path === '/ads/lookup') {
    App\AdApi::lookup();
}
if ($method === 'POST' && $path === '/ads/renew') {
    App\AdApi::renew();
}

 // ---- Nominee account area (registration, login, profile) ----
if (str_starts_with($path, '/nominee/')) {
    App\AccountApi::handle($method, $path);
}

// ---- Admin area (sign-in, session, permissions) ----
if (str_starts_with($path, '/admin/')) {
    App\AdminApi::handle($method, $path);
}

// ---- People of OGA: public profiles ----
if ($method === 'GET' && $path === '/people') {
    $json = Cache::remember('public_people', 300, function (): string {
        return json_encode(
            OgaProfiles::publicList(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    });

    Response::cachedJson($json, 300);
}

if ($method === 'GET' && preg_match('#^/people/([a-z0-9-]+)$#', $path, $m)) {
    $profile = OgaProfiles::findPublic($m[1]);

    if ($profile === null) {
        Response::error('Profile not found.', 404);
    }

    Response::json($profile);
}

// ---- Public read-only data (same names and shapes as the V2 /data/*.json files) ----
$public = [
    '/editions'     => [fn () => Catalog::editions(), 30],
    '/categories'   => [fn () => Catalog::categories(), 30],
    '/nominees'     => [fn () => Catalog::nominees(), 30],
    '/ticket-types' => [fn () => Catalog::ticketTypes(), 30],
    '/winners'      => [fn () => Catalog::winners(), 30],
    '/showcase'     => [fn () => Catalog::showcase(), 60],
    '/announcements' => [fn () => \App\AnnouncementApi::publicList(), 30],
    '/spotlight'    => [fn () => \App\SpotlightApi::publicView(), 60],
    '/ad-options'   => [fn () => \App\Ads::publicOptions(), 60],
    '/committee'    => [fn () => Catalog::committee(), 60],
    '/settings'     => [fn () => SettingsApi::publicView(), 60],
    '/about'        => [fn () => Catalog::staticFile('about'), 300],
    '/content'      => [fn () => Catalog::staticFile('content'), 300],
    '/faqs'         => [fn () => Catalog::staticFile('faqs'), 300],
    '/gallery'      => [fn () => Catalog::staticFile('gallery'), 300],
    '/legal'        => [fn () => Catalog::staticFile('legal'), 300],
];

if (($method === 'GET' || $method === 'HEAD') && isset($public[$path])) {
    [$build, $ttl] = $public[$path];
    $json = Cache::remember('public' . str_replace('/', '_', $path), $ttl, function () use ($build): string {
        return json_encode($build(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    });
    Response::cachedJson($json, $ttl);
}

Response::error('Not found', 404);