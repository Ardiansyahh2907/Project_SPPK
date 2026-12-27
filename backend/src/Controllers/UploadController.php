<?php

namespace App\Controllers;

use App\Services\UploadService;

class UploadController
{
    private UploadService $uploadService;

    public function __construct(UploadService $uploadService)
    {
        $this->uploadService = $uploadService;
    }

    public function upload(array $file): array
    {
        return $this->uploadService->upload($file);
    }
}
