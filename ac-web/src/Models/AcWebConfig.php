<?php

namespace AcWeb\Models;

use Autocode\Utils\AcJsonUtils;
use Autocode\Models\AcResult;
use AcWeb\Models\AcWebRequest;

class AcFilesControllerConfig {
    private static ?AcFilesControllerConfig $instance = null;

    public static function getInstance(): AcFilesControllerConfig {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /** @var callable|null */
    public $afterUploadCallback = null;

    public bool $generateDifferentSizeImages = true;
    public int $imageXsPx = 35;
    public int $imageSquareThumbPx = 70;
    public int $imageThumbPx = 100;
    public int $imageSmPx = 360;
    public int $imageMdPx = 720;
    public int $imageLgPx = 1080;
    public string $uploadDirectory = "file-uploads";
    public string $uploadFormKey = "file";
    public string $routePrefix = "/api/files";

    public function __construct() {
        // Private constructor for singleton pattern via getInstance, 
        // but PHP allows public if needed for factory methods.
    }

    public static function instanceFromJson(array $jsonData): self {
        $instance = self::getInstance();
        $instance->fromJson($jsonData);
        return $instance;
    }

    public function fromJson(array $jsonData = []): self {
        AcJsonUtils::setInstancePropertiesFromJsonData($this, $jsonData);
        return $this;
    }

    public function toJson(): array {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }

    public function __toString(): string {
        return AcJsonUtils::prettyEncode($this->toJson());
    }
}

class AcWebConfig {
    private static ?AcWebConfig $instance = null;

    public static function getInstance(): AcWebConfig {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public AcFilesControllerConfig $filesControllerConfig;
    public bool $exposeFilesController = false;

    public function __construct() {
        $this->filesControllerConfig = AcFilesControllerConfig::getInstance();
    }

    public static function instanceFromJson(array $jsonData): self {
        $instance = self::getInstance();
        $instance->fromJson($jsonData);
        return $instance;
    }

    public function fromJson(array $jsonData = []): self {
        if (isset($jsonData['filesControllerConfig'])) {
            $this->filesControllerConfig->fromJson($jsonData['filesControllerConfig']);
            unset($jsonData['filesControllerConfig']);
        }
        AcJsonUtils::setInstancePropertiesFromJsonData($this, $jsonData);
        return $this;
    }

    public function toJson(): array {
        $data = AcJsonUtils::getJsonDataFromInstance($this);
        $data['filesControllerConfig'] = $this->filesControllerConfig->toJson();
        return $data;
    }

    public function __toString(): string {
        return AcJsonUtils::prettyEncode($this->toJson());
    }
}
