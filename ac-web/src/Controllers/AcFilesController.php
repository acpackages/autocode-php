<?php

namespace AcWeb\Controllers;

require_once __DIR__ . './../Annotations/AcWebRoute.php';
require_once __DIR__ . './../Models/AcWebRequest.php';
require_once __DIR__ . './../Models/AcWebResponse.php';
require_once __DIR__ . './../Models/AcWebConfig.php';

use AcWeb\Models\AcWebRequest;
use AcWeb\Models\AcWebResponse;
use AcWeb\Models\AcWebConfig;
use AcWeb\Models\AcWebApiResponse;
use AcWeb\Annotaions\AcWebRoute;
use Autocode\Models\AcResult;
use Autocode\AcLogger;
use Autocode\Utils\AcFileUtils;
use Autocode\Utils\AcJsonUtils;
use Exception;

class AcFilesController {
    public AcLogger $logger;
    public AcWebConfig $acWebConfig;

    public function __construct() {
        $this->acWebConfig = AcWebConfig::getInstance();
    }

    #[AcWebRoute(path: '/upload', method: 'POST')]
    public function upload(AcWebRequest $request, AcLogger $requestLogger): AcWebResponse {
        $this->logger = $requestLogger;
        $apiResponse = new AcWebApiResponse();
        $uploadFormKey = $this->acWebConfig->filesControllerConfig->uploadFormKey;

        if (isset($request->files[$uploadFormKey])) {
            $result = $this->saveFile($request->files[$uploadFormKey]);
            if ($this->acWebConfig->filesControllerConfig->afterUploadCallback !== null) {
                $callback = $this->acWebConfig->filesControllerConfig->afterUploadCallback;
                $apiResponse->setFromResult($callback($result, $request), $this->logger);
            } else {
                $apiResponse->setFromResult($result, $this->logger);
            }
        } else {
            $apiResponse->setFailure("{$uploadFormKey} parameter missing", $this->logger);
        }
        return $apiResponse->toWebResponse();
    }

    private function saveFile($webFile): AcResult {
        $result = new AcResult();
        try {
            $fileName = preg_replace('/\s+/', '', $webFile['name']);
            $savePath = $this->acWebConfig->filesControllerConfig->uploadDirectory;
            $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
            
            $newPath = $savePath . DIRECTORY_SEPARATOR . (int)(microtime(true) * 1000);
            while (is_dir($newPath)) {
                $newPath = $savePath . DIRECTORY_SEPARATOR . (int)(microtime(true) * 1000);
            }
            if (!is_dir($newPath)) {
                mkdir($newPath, 0777, true);
            }

            $targetFile = $newPath . DIRECTORY_SEPARATOR . $fileName;
            if (move_uploaded_file($webFile['tmp_name'], $targetFile)) {
                $fileDetails = [
                    'path' => $targetFile,
                    'type' => $fileExtension,
                    'size' => filesize($targetFile),
                    'height' => 0,
                    'width' => 0,
                    'otherSizes' => []
                ];
                
                // Note: Image resizing logic omitted for now as it requires GD/Imagick 
                // and follows the Dart implementation's structure.
                
                $result->setSuccess(value: $fileDetails, logger: $this->logger);
            } else {
                $result->setFailure("Failed to move uploaded file.", logger: $this->logger);
            }
        } catch (Exception $ex) {
            $result->setException($ex, logger: $this->logger);
        }
        return $result;
    }
}
