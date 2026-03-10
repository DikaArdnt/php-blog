<?php

namespace App;

class Updater
{
    private string $rootDir;
    private string $zipFile;
    private string $updateDir;
    private string $backupDir;
    private array $excludeFromUpdate = [
        'storage',
        'backups',
        'vendor',
        'config.php',
        'app.json',
        'controllers/Updater.php',
    ];
    private $excludeFromBackup = [
        'backups',
    ];

    public function __construct()
    {
        $this->rootDir = dirname(__DIR__);
        $this->zipFile = $this->rootDir . '/storage/upgrade.zip';
        $this->updateDir = $this->rootDir . '/storage/upgrade';
        $this->backupDir = $this->rootDir . '/backups';
    }

    public function runUpdate(): array
    {
        try {
            if (!file_exists($this->zipFile)) {
                throw new \Helpers\Exception('Update file not found at storage/upgrade.zip');
            }

            $this->extractUpdate();
            $this->checkVersion();
            $backupPath = $this->createBackup();
            $this->replaceFiles();
            $this->cleanup();

            return [
                'status' => 'success',
                'message' => 'Application updated successfully. Backup created at ' . basename($backupPath)
            ];

        } catch (\Exception $e) {
            $this->cleanup();
            return [
                'status' => 'error',
                'message' => 'Update failed: ' . $e->getMessage()
            ];
        }
    }

    private function checkVersion()
    {
        $sourceDir = $this->findSourceDirectory($this->updateDir);
        $newVersionFile = $sourceDir . '/version.json';
        $currentVersionFile = $this->rootDir . '/version.json';

        if (!file_exists($newVersionFile)) {
            throw new \Helpers\Exception('version.json not found in the update package.');
        }

        $newVersionData = json_decode(file_get_contents($newVersionFile), true);
        if (!isset($newVersionData['version'])) {
            throw new \Helpers\Exception('Invalid version.json format in the update package.');
        }
        $newVersion = $newVersionData['version'];

        if (!file_exists($currentVersionFile)) {
            return;
        }

        $currentVersionData = json_decode(file_get_contents($currentVersionFile), true);
        if (!isset($currentVersionData['version'])) {
            return;
        }
        $currentVersion = $currentVersionData['version'];

        if (version_compare($newVersion, $currentVersion, '<=')) {
            throw new \Helpers\Exception("Update package version ({$newVersion}) is not newer than the current version ({$currentVersion}).");
        }
    }

    private function extractUpdate()
    {
        if (is_dir($this->updateDir)) {
            $this->recursiveDelete($this->updateDir);
        }
        mkdir($this->updateDir, 0755, true);

        $zip = new \ZipArchive;
        if ($zip->open($this->zipFile) !== true) {
            throw new \Helpers\Exception('Could not open the update ZIP file.');
        }
        $zip->extractTo($this->updateDir);
        $zip->close();
    }

    private function createBackup(): string
    {
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }

        $backupPath = $this->backupDir . '/backup_' . date('Y-m-d_H-i-s');
        mkdir($backupPath, 0755, true);

        $this->recursiveCopy($this->rootDir, $backupPath, $this->excludeFromBackup, 'source');

        return $backupPath;
    }

    private function replaceFiles()
    {
        $sourceDir = $this->findSourceDirectory($this->updateDir);
        $this->recursiveCopy($sourceDir, $this->rootDir, $this->excludeFromUpdate, 'destination');
    }

    private function findSourceDirectory(string $updateDir): string
    {
        $items = array_diff(scandir($updateDir), ['.', '..']);

        if (count($items) === 1 && is_dir($updateDir . DIRECTORY_SEPARATOR . reset($items))) {
            return $updateDir . DIRECTORY_SEPARATOR . reset($items);
        }
        return $updateDir;
    }

    private function cleanup()
    {
        if (file_exists($this->zipFile)) {
            unlink($this->zipFile);
        }
        if (is_dir($this->updateDir)) {
            $this->recursiveDelete($this->updateDir);
        }
    }

    private function recursiveCopy(string $source, string $dest, array $excludeList, string $excludeMode)
    {
        $source = rtrim($source, DIRECTORY_SEPARATOR);
        $dest = rtrim($dest, DIRECTORY_SEPARATOR);

        if (!is_dir($dest)) {
            mkdir($dest, 0755, true);
        }

        $dir = opendir($source);

        while (($file = readdir($dir)) !== false) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $sourcePath = $source . DIRECTORY_SEPARATOR . $file;
            $destPath = $dest . DIRECTORY_SEPARATOR . $file;

            $pathToCheck = ($excludeMode === 'source') ? $sourcePath : $destPath;
            $relativePath = ltrim(str_replace($this->rootDir, '', $pathToCheck), DIRECTORY_SEPARATOR);

            $isExcluded = false;
            foreach ($excludeList as $excludeItem) {
                if ($relativePath === $excludeItem || str_starts_with($relativePath, $excludeItem . DIRECTORY_SEPARATOR)) {
                    $isExcluded = true;
                    break;
                }
            }

            if ($isExcluded) {
                continue;
            }

            if (is_dir($sourcePath)) {
                $this->recursiveCopy($sourcePath, $destPath, $excludeList, $excludeMode);
            } else {
                if (!is_dir(dirname($destPath))) {
                    mkdir(dirname($destPath), 0755, true);
                }
                copy($sourcePath, $destPath);
            }
        }
        closedir($dir);
    }

    private function recursiveDelete(string $dir)
    {
        if (!is_dir($dir))
            return;

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            is_dir($path) ? $this->recursiveDelete($path) : unlink($path);
        }
        rmdir($dir);
    }
}

