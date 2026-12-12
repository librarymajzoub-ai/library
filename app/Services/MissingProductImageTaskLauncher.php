<?php

namespace App\Services;

use RuntimeException;

class MissingProductImageTaskLauncher
{
    public function launch(int $taskId): void
    {
        $artisan = base_path('artisan');
        $commandName = 'products:process-missing-image';

        if (PHP_OS_FAMILY === 'Windows') {
            $php = PHP_BINDIR.DIRECTORY_SEPARATOR.'php.exe';
            if (! is_file($php)) {
                $php = PHP_BINARY;
            }
            $command = 'start "" /B '.escapeshellarg($php).' '.escapeshellarg($artisan).' '.$commandName.' '.$taskId.' > NUL 2>&1';
        } else {
            $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($artisan).' '.$commandName.' '.$taskId.' > /dev/null 2>&1 &';
        }

        $process = @popen($command, 'r');
        if (! is_resource($process)) {
            throw new RuntimeException('Could not start the background image processor.');
        }
        pclose($process);
    }
}
