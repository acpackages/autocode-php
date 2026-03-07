<?php

namespace AcExtensions;

trait AcDirectoryExtensions
{
    public static function getFiles(string $path, bool $recursive = false): array
    {
        $files = [];
        if (!is_dir($path)) return $files;

        if ($recursive) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path));
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $files[] = $file->getPathname();
                }
            }
        } else {
            foreach (scandir($path) as $file) {
                if ($file === '.' || $file === '..') continue;
                $fullPath = $path . DIRECTORY_SEPARATOR . $file;
                if (is_file($fullPath)) {
                    $files[] = $fullPath;
                }
            }
        }
        return $files;
    }

    public static function getDirectories(string $path, bool $recursive = false): array
    {
        $dirs = [];
        if (!is_dir($path)) return $dirs;

        if ($recursive) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path), \RecursiveIteratorIterator::SELF_FIRST);
            foreach ($iterator as $file) {
                if ($file->isDir() && !$file->isDot()) {
                    $dirs[] = $file->getPathname();
                }
            }
        } else {
            foreach (scandir($path) as $file) {
                if ($file === '.' || $file === '..') continue;
                $fullPath = $path . DIRECTORY_SEPARATOR . $file;
                if (is_dir($fullPath)) {
                    $dirs[] = $fullPath;
                }
            }
        }
        return $dirs;
    }

    public static function createDir(string $path): bool
    {
        if (is_dir($path)) return true;
        return mkdir($path, 0755, true);
    }

    public static function deleteDir(string $path): bool
    {
        if (!is_dir($path)) return true;
        $files = array_diff(scandir($path), ['.', '..']);
        foreach ($files as $file) {
            (is_dir("$path/$file")) ? self::deleteDir("$path/$file") : unlink("$path/$file");
        }
        return rmdir($path);
    }
}
