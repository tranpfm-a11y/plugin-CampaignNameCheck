<?php
// Standalone bootstrap for the unit tests of the checker (no Matomo installation needed).
// Usage: see dev/run-tests.sh
require __DIR__ . '/vendor/autoload.php';

spl_autoload_register(function ($class) {
    $prefix = 'Piwik\\Plugins\\CampaignNameCheck\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }
    $file = dirname(__DIR__) . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
