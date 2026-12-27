<?php

namespace App\Services;

class UploadService
{
    private string $storagePath;
    private int $maxSize = 2 * 1024 * 1024;

    public function __construct()
    {
        // Folder backend/storage/uploads
        $this->storagePath = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'uploads';
    }

    public function upload(array $file): array
    {
        if (
            !isset($file['error']) ||
            is_array($file['error'])
        ) {
            return $this->fail(400, 'Data file tidak valid.');
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $message = match ($file['error']) {
                UPLOAD_ERR_INI_SIZE,
                UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas.',
                UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian.',
                UPLOAD_ERR_NO_FILE => 'Silakan pilih file terlebih dahulu.',
                UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara server tidak tersedia.',
                UPLOAD_ERR_CANT_WRITE => 'File gagal ditulis ke server.',
                UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP.',
                default => 'Terjadi kesalahan saat mengunggah file.'
            };

            return $this->fail(400, $message);
        }

        if (
            !isset($file['tmp_name']) ||
            !is_uploaded_file($file['tmp_name'])
        ) {
            return $this->fail(400, 'File upload tidak valid.');
        }

        $fileSize = (int) ($file['size'] ?? 0);

        if ($fileSize <= 0) {
            return $this->fail(400, 'File kosong tidak dapat diunggah.');
        }

        if ($fileSize > $this->maxSize) {
            return $this->fail(400, 'Ukuran file maksimal 2 MB.');
        }

        $originalName = basename(
            (string) ($file['name'] ?? '')
        );

        $extension = strtolower(
            pathinfo($originalName, PATHINFO_EXTENSION)
        );

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        $allowedTypes = [
            'pdf' => [
                'mime' => 'application/pdf',
                'folder' => 'documents'
            ],
            'jpg' => [
                'mime' => 'image/jpeg',
                'folder' => 'images'
            ]
        ];

        if (!isset($allowedTypes[$extension])) {
            return $this->fail(
                415,
                'Format file hanya boleh PDF atau JPG.'
            );
        }

        if ($mimeType !== $allowedTypes[$extension]['mime']) {
            return $this->fail(
                415,
                'Isi file tidak sesuai dengan format yang diizinkan.'
            );
        }

        $folder = $allowedTypes[$extension]['folder'];

        $targetDirectory = $this->storagePath
            . DIRECTORY_SEPARATOR . $folder;

        if (
            !is_dir($targetDirectory) &&
            !mkdir($targetDirectory, 0750, true) &&
            !is_dir($targetDirectory)
        ) {
            return $this->fail(
                500,
                'Folder penyimpanan gagal dibuat.'
            );
        }

        try {
            $newFileName = bin2hex(random_bytes(16))
                . '.' . $extension;
        } catch (\Throwable $e) {
            return $this->fail(
                500,
                'Gagal membuat nama file.'
            );
        }

        $targetPath = $targetDirectory
            . DIRECTORY_SEPARATOR . $newFileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return $this->fail(
                500,
                'File gagal disimpan.'
            );
        }

        return [
            'status' => 201,
            'message' => 'File berhasil diunggah.',
            'data' => [
                'original_name' => $originalName,
                'stored_name' => $newFileName,
                'extension' => $extension,
                'mime_type' => $mimeType,
                'size' => $fileSize,
                'size_kb' => round($fileSize / 1024, 2),
                'category' => $folder,
                'storage_path' => 'storage/uploads/' . $folder . '/' . $newFileName
            ]
        ];
    }

    private function fail(int $status, string $message): array
    {
        return [
            'status' => $status,
            'message' => $message,
            'data' => null
        ];
    }
}
