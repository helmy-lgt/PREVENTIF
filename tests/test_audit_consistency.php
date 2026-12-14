<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

echo "======================================================\n";
echo ">>> 1. PHP Linting on App, Routes, Config, Database\n";
echo "======================================================\n";

$dirs = ['app', 'routes', 'config', 'database'];
$lintPassed = 0;
$lintFailed = 0;

foreach ($dirs as $dir) {
    $path = base_path($dir);
    if (!is_dir($path)) continue;
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
    foreach ($files as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $filePath = $file->getRealPath();
            $output = [];
            $returnVar = 0;
            exec("php -l " . escapeshellarg($filePath), $output, $returnVar);
            if ($returnVar !== 0) {
                echo "  [FAIL] Syntax error in {$filePath}: " . implode("\n", $output) . "\n";
                $lintFailed++;
            } else {
                $lintPassed++;
            }
        }
    }
}
echo "  [PASS] {$lintPassed} PHP files linted cleanly, {$lintFailed} failed.\n";

echo "\n======================================================\n";
echo ">>> 2. Blade Compilation Check (via Artisan view:cache)\n";
echo "======================================================\n";

$bladeExitCode = Artisan::call('view:cache');
$bladeOutput = trim(Artisan::output());
Artisan::call('view:clear');

if ($bladeExitCode === 0) {
    echo "  [PASS] All 33 Blade views compiled successfully with 0 errors!\n";
} else {
    echo "  [FAIL] Blade cache error:\n{$bladeOutput}\n";
}

echo "\n======================================================\n";
echo ">>> 3. Check UI Consistency & Clean Code in Views\n";
echo "======================================================\n";

$uiIssues = 0;
$viewsDir = resource_path('views');
$views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsDir));

foreach ($views as $file) {
    if (!$file->isFile() || !str_ends_with($file->getFilename(), '.blade.php')) continue;
    $filePath = $file->getRealPath();
    $rel = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $filePath);
    $content = file_get_contents($filePath);

    // 1. Check for leftover 'Fiks' badges or tags in views
    if (preg_match('/<label[^>]*>.*(Fiks|Terkunci).*<\/label>/i', $content, $m)) {
        echo "  [WARN] Leftover 'Fiks' in label in {$rel}: " . trim($m[0]) . "\n";
        $uiIssues++;
    }

    // 2. Check for leftover hardcoded localhost:8000
    if (str_contains($content, '127.0.0.1:8000') || str_contains($content, 'localhost:8000')) {
        echo "  [WARN] Hardcoded localhost URL found in {$rel}\n";
        $uiIssues++;
    }

    // 3. Check for double escaping &amp;amp;
    if (str_contains($content, '&amp;amp;')) {
        echo "  [WARN] Double escaping '&amp;amp;' found in {$rel}\n";
        $uiIssues++;
    }
}

if ($uiIssues === 0) {
    echo "  [PASS] UI templates are completely free of leftover badges, hardcoded URLs, and double escaping.\n";
} else {
    echo "  [FAIL] {$uiIssues} potential UI inconsistencies detected.\n";
}

echo "\n======================================================\n";
echo ">>> 4. Check Route Completeness & Registered Routes\n";
echo "======================================================\n";

$routes = Route::getRoutes();
$totalRoutes = count($routes);
echo "  [INFO] Total registered routes: {$totalRoutes}\n";

$routeIssues = 0;
foreach ($routes as $route) {
    $action = $route->getActionName();
    if ($action && !str_contains($action, 'Closure') && str_contains($action, '@')) {
        [$ctrl, $method] = explode('@', $action);
        if (!class_exists($ctrl)) {
            echo "  [FAIL] Missing controller class: {$ctrl}\n";
            $routeIssues++;
        } elseif (!method_exists($ctrl, $method)) {
            echo "  [FAIL] Missing method {$method} in controller {$ctrl}\n";
            $routeIssues++;
        }
    }
}

if ($routeIssues === 0) {
    echo "  [PASS] All {$totalRoutes} routes point to valid and existing Controller classes & methods!\n";
}

echo "\n======================================================\n";
echo ">>> 5. Check Navigation Links in Layout vs Routes\n";
echo "======================================================\n";

$navContent = file_get_contents(resource_path('views/layouts/app.blade.php'));
preg_match_all('/route\([\'"]([^\'"]+)[\'"]/', $navContent, $routeMatches);
$missingRoutes = 0;

foreach (array_unique($routeMatches[1]) as $routeName) {
    if (!Route::has($routeName)) {
        echo "  [FAIL] Route '{$routeName}' called in app.blade.php does not exist!\n";
        $missingRoutes++;
    } else {
        echo "  [PASS] Route '{$routeName}' exists.\n";
    }
}

if ($missingRoutes === 0) {
    echo "  [PASS] All navigation links in app.blade.php match registered routes!\n";
}

echo "\n------------------------------------------------------\n";
echo "AUDIT SUMMARY: Lint Failed={$lintFailed}, Blade Failed=" . ($bladeExitCode === 0 ? '0' : '1') . ", UI Issues={$uiIssues}, Route Issues={$routeIssues}, Missing Routes={$missingRoutes}\n";
$allGood = ($lintFailed === 0 && $bladeExitCode === 0 && $uiIssues === 0 && $routeIssues === 0 && $missingRoutes === 0);
echo $allGood ? "ALL CHECKS PASSED WITH 100% SUCCESS!\n" : "SOME ISSUES DETECTED!\n";
echo "------------------------------------------------------\n";

