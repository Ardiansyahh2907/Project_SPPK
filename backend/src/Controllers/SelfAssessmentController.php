<?php

namespace App\Controllers;

use App\Services\SelfAssessmentService;
use InvalidArgumentException;
use Throwable;

class SelfAssessmentController
{
    private SelfAssessmentService $service;

    public function __construct(SelfAssessmentService $service)
    {
        $this->service = $service;
    }

    public function index(int $userId, string $role): array
    {
        try {
            $data = $role === 'Employee'
                ? $this->service->getForUser($userId)
                : $this->service->getAll();

            return [
                'status' => 200,
                'message' => 'Data self assessment berhasil diambil.',
                'data' => $data
            ];
        } catch (Throwable $e) {
            return [
                'status' => 500,
                'message' => 'Gagal mengambil data self assessment.',
                'data' => null
            ];
        }
    }

    public function store(array $data, int $userId): array
    {
        try {
            $id = $this->service->create($data, $userId);

            return [
                'status' => 201,
                'message' => 'Self assessment berhasil dikirim.',
                'data' => ['id' => $id]
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status' => 422,
                'message' => $e->getMessage(),
                'data' => null
            ];
        } catch (Throwable $e) {
            return [
                'status' => 500,
                'message' => 'Gagal menyimpan self assessment.',
                'data' => null
            ];
        }
    }
}
