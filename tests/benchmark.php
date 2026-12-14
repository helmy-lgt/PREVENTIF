<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Http\Request;
use App\Models\User;

$user = User::first();
if (!$user) {
    die("No user");
}

$routes = [
    'Dashboard' => '/',
    'Jadwal' => '/preventive/jadwal',
    'Checklist' => '/preventive/checklist',
    'Reschedule' => '/preventive/reschedule',
    'Validasi Ketua' => '/validasi/validasi-ketua',
    'Riwayat QR' => '/validasi/pemindaian-qr',
    'Komputer (Aset)' => '/assets',
];

echo "=== BENCHMARK WAKTU EKSEKUSI CONTROLLER / ROUTE (INTERNAL PHP) ===\n";
foreach ($routes as $name => $uri) {
    $req = Request::create($uri, 'GET');
    $req->setUserResolver(fn() => $user);
    
    $start = microtime(true);
    $res = $app->handle($req);
    $duration = (microtime(true) - $start) * 1000;
    
    echo sprintf("%-20s: %6.1f ms (Status: %d, Output: %d bytes)\n", $name, $duration, $res->getStatusCode(), strlen($res->getContent()));
}

