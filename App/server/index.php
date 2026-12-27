<?php

/*
 * Máy chủ của App, chạy bằng: php -S 0.0.0.0:8200 /pwa/server/index.php
 *
 * App nạp chính Laravel của web (cùng model, quy tắc nghiệp vụ, khóa và CSDL) rồi thêm API riêng
 * trong routes.php. Không sửa file nào của web, nên hai bên luôn dùng chung tài khoản và dữ liệu.
 */

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

const PUBLIC_DIR = __DIR__.'/../public';

const TYPES = [
    'html' => 'text/html; charset=utf-8',
    'css' => 'text/css; charset=utf-8',
    'js' => 'text/javascript; charset=utf-8',
    'webmanifest' => 'application/manifest+json; charset=utf-8',
    'svg' => 'image/svg+xml',
    'png' => 'image/png',
];

// Chỉ mở đúng các đường dẫn App cần. API nội bộ của Core và trang quản trị không đi qua đây.
const LARAVEL_PATHS = '#^/(api/app/.+|api/(packages|categories|orders|my)(/.*)?|trip-planner/places|payments/vnpay/(return|ipn)|up)$#';

function send_file(string $file): void
{
    $etag = '"'.md5(filemtime($file).'-'.filesize($file)).'"';
    header('Content-Type: '.TYPES[pathinfo($file, PATHINFO_EXTENSION)]);
    header('Cache-Control: no-cache');
    header('ETag: '.$etag);
    header('X-Content-Type-Options: nosniff');

    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);

        return;
    }

    header('Content-Length: '.filesize($file));
    if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
        readfile($file);
    }
}

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if (! preg_match(LARAVEL_PATHS, $path)) {
    if (! in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
        http_response_code(405);

        return;
    }

    // Thanh toán VNPay xong, web chuyển về /orders/{mã}. Trong App đó là màn hình đơn hàng.
    if (preg_match('#^/orders/([A-Za-z0-9-]+)$#', $path, $match)) {
        header('Location: /#/order/'.$match[1], true, 302);

        return;
    }

    $public = realpath(PUBLIC_DIR);
    $file = str_contains($path, "\0") ? false : realpath($public.$path);
    $servable = $file && str_starts_with($file, $public.'/') && is_file($file)
        && isset(TYPES[pathinfo($file, PATHINFO_EXTENSION)]);

    if (! $servable && pathinfo($path, PATHINFO_EXTENSION) !== '') {
        http_response_code(404); // file thiếu phải báo lỗi, không trả nhầm trang HTML

        return;
    }

    send_file($servable ? $file : $public.'/index.html');

    return;
}

$web = getenv('WTC_WEB_DIR') ?: '/app';

$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $web.'/public/index.php';

define('LARAVEL_START', microtime(true));

$loader = require $web.'/vendor/autoload.php';
$loader->addPsr4('WtcApp\\', __DIR__.'/src');

$app = require $web.'/bootstrap/app.php';

// Cổng của App chỉ mở trên máy này, nên bên gọi luôn là trình duyệt tại chỗ hoặc tunnel HTTPS.
TrustProxies::at('*');

$app->booted(function () {
    config(['app.debug' => false]); // App mở ra ngoài qua tunnel: không trả chi tiết mã nguồn khi có lỗi
    require __DIR__.'/routes.php';
});

$app->handleRequest(Request::capture());
