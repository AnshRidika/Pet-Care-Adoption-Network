<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$php = 'D:\\xampp\\php\\php.exe';
if (!is_file($php)) {
    $php = PHP_BINARY;
}

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$checked = 0;
$failed = 0;

foreach ($it as $file) {
    if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
        $path = $file->getPathname();
        $cmd = escapeshellarg($php) . ' -l ' . escapeshellarg($path) . ' 2>&1';
        $output = [];
        $code = 0;
        exec($cmd, $output, $code);
        $checked++;
        if ($code !== 0) {
            $failed++;
            echo "[FAIL] {$path}\n" . implode("\n", $output) . "\n";
        }
    }
}

echo "Linted {$checked} PHP files. Failures: {$failed}\n";
exit($failed === 0 ? 0 : 1);
