<?php

namespace Autocode\Utils;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Utility class for managing and copying directories within the file system.
 *
 * @author Sanket Patel
 */
class AcDirectoryUtils
{
    /**
     * Checks if a directory exists at the given path and creates it recursively if not.
     *
     * @param string $path The directory path to check/create
     * @return void
     * @throws \RuntimeException If directory creation fails
     */
    public static function checkAndCreateDirectory(string $path): void
    {
        if (!is_dir($path)) {
            if (!mkdir($path, 0755, true)) {
                throw new \RuntimeException("Failed to create directory: $path");
            }
        }
    }

    /**
     * Recursively copies all files and directories from the source path to the destination path.
     *
     * @param string $sourcePath      The source directory path
     * @param string $destinationPath The destination directory path
     * @return void
     * @throws \RuntimeException If source doesn't exist or copy fails
     */
    public static function copyDirectory(string $sourcePath, string $destinationPath): void
    {
        $source = rtrim($sourcePath, '/\\');
        $destination = rtrim($destinationPath, '/\\');

        if (!is_dir($source)) {
            throw new \RuntimeException("Source directory does not exist: $source");
        }

        // Create destination directory if it doesn't exist
        if (!is_dir($destination)) {
            if (!mkdir($destination, 0755, true)) {
                throw new \RuntimeException("Failed to create destination directory: $destination");
            }
        }

        /** @var SplFileInfo[] $iterator */
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            /** @var SplFileInfo $item */
            $relativePath = substr($item->getPathname(), strlen($source) + 1);
            $targetPath = $destination . DIRECTORY_SEPARATOR . $relativePath;

            if ($item->isDir()) {
                if (!is_dir($targetPath)) {
                    if (!mkdir($targetPath, 0755, true)) {
                        throw new \RuntimeException("Failed to create directory: $targetPath");
                    }
                }
            } elseif ($item->isFile()) {
                // Create parent directories if needed
                $parentDir = dirname($targetPath);
                if (!is_dir($parentDir)) {
                    if (!mkdir($parentDir, 0755, true)) {
                        throw new \RuntimeException("Failed to create parent directory: $parentDir");
                    }
                }

                // Copy the file
                if (!copy($item->getPathname(), $targetPath)) {
                    throw new \RuntimeException("Failed to copy file: {$item->getPathname()} → $targetPath");
                }
            }
        }
    }
}