<?php

namespace AcSql\Models;

use Autocode\Utils\AcJsonUtils;

class AcSqliteConfig {
    public const KEY_FOREIGN_KEYS = 'foreignKeys';
    public const KEY_JOURNAL_MODE = 'journalMode';
    public const KEY_SYNCHRONOUS = 'synchronous';
    public const KEY_TEMP_STORE = 'tempStore';
    public const KEY_CACHE_SIZE = 'cacheSize';
    public const KEY_BUSY_TIMEOUT = 'busyTimeout';
    public const KEY_AUTO_VACUUM = 'autoVacuum';
    public const KEY_RECURSIVE_TRIGGERS = 'recursiveTriggers';
    public const KEY_CASE_SENSITIVE_LIKE = 'caseSensitiveLike';
    public const KEY_SECURE_DELETE = 'secureDelete';
    public const KEY_LOCKING_MODE = 'lockingMode';
    public const KEY_WAL_AUTO_CHECKPOINT = 'walAutoCheckpoint';
    public const KEY_JOURNAL_SIZE_LIMIT = 'journalSizeLimit';

    public bool $foreignKeys = true;
    public string $journalMode = 'WAL';
    public string $synchronous = 'NORMAL';
    public string $tempStore = 'MEMORY';
    public int $cacheSize = -65536;
    public int $busyTimeout = 5000;
    public string $autoVacuum = 'INCREMENTAL';
    public bool $recursiveTriggers = true;
    public bool $caseSensitiveLike = false;
    public bool $secureDelete = false;
    public string $lockingMode = 'NORMAL';
    public int $walAutoCheckpoint = 10000;
    public int $journalSizeLimit = -2;

    public static function instanceFromJson(array $jsonData): self {
        $instance = new self();
        AcJsonUtils::setInstancePropertiesFromJsonData($instance, $jsonData);
        return $instance;
    }

    public function toJson(): array {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }

    public function toPragmaStatements(): array {
        return [
            "PRAGMA foreign_keys = " . ($this->foreignKeys ? "ON" : "OFF") . ";",
            "PRAGMA journal_mode = {$this->journalMode};",
            "PRAGMA synchronous = {$this->synchronous};",
            "PRAGMA temp_store = {$this->tempStore};",
            "PRAGMA cache_size = {$this->cacheSize};",
            "PRAGMA busy_timeout = {$this->busyTimeout};",
            "PRAGMA auto_vacuum = {$this->autoVacuum};",
            "PRAGMA recursive_triggers = " . ($this->recursiveTriggers ? "ON" : "OFF") . ";",
            "PRAGMA case_sensitive_like = " . ($this->caseSensitiveLike ? "ON" : "OFF") . ";",
            "PRAGMA secure_delete = " . ($this->secureDelete ? "ON" : "OFF") . ";",
            "PRAGMA locking_mode = {$this->lockingMode};",
            "PRAGMA wal_autocheckpoint = {$this->walAutoCheckpoint};",
            "PRAGMA journal_size_limit = {$this->journalSizeLimit};",
        ];
    }
}
