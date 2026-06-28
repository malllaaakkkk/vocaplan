<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
$failed = false;

foreach ($files as $file) {
    if (! $file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }

    $path = $file->getPathname();
    $command = 'php -l ' . escapeshellarg($path);
    passthru($command, $code);

    if ($code !== 0) {
        $failed = true;
    }
}

exit($failed ? 1 : 0);
