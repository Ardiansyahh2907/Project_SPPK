<?php

namespace App\Controllers;

use App\Services\AssessmentService;
use InvalidArgumentException;

class AssessmentController
{
    private AssessmentService $service;

    public function __construct(AssessmentService $service)
    {
        $this->service = $service;
    }

    public function index(): array
    {
        return [
            'status' => 200,
            'message' => 'Data penilaian berhasil diambil.',
            'data' => $this->service->getAll()
        ];
    }

    public function indexForEmployee(int $userId): array
    {
        return [
            'status' => 200,
            'message' => 'Riwayat penilaian berhasil diambil.',
            'data' => $this->service->getEmployeeList($userId)
        ];
    }

    public function update(int $id, array $data): array
    {
        try {
            $this->service->updateNotes($id, $data);

            return [
                'status' => 200,
                'message' => 'Catatan penilaian berhasil diperbarui.',
                'data' => ['id' => $id]
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status' => $e->getMessage() === 'Penilaian tidak ditemukan.'
                    ? 404
                    : 422,
                'message' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    public function destroy(int $id): array
    {
        try {
            $this->service->deleteAssessment($id);

            return [
                'status' => 200,
                'message' => 'Penilaian berhasil dihapus.',
                'data' => null
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status' => $e->getMessage() === 'Penilaian tidak ditemukan.'
                    ? 404
                    : 422,
                'message' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    public function show(int $id, ?int $userId = null): array
    {
        try {
            $data = $userId === null
                ? $this->service->getDetail($id)
                : $this->service->getEmployeeDetail($id, $userId);

            return [
                'status' => 200,
                'message' => 'Detail penilaian berhasil diambil.',
                'data' => $data
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status' => $e->getMessage() === 'Penilaian tidak ditemukan.'
                    ? 404
                    : 403,
                'message' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    public function store(array $data, int $assessorId): array
    {
        try {
            $id = $this->service->create($data, $assessorId);

            return [
                'status' => 201,
                'message' => 'Penilaian berhasil dibuat.',
                'data' => ['id' => $id]
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status' => 422,
                'message' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    public function saveDetails(int $id, array $data): array
    {
        try {
            $score = $this->service->saveDetails($id, $data);

            return [
                'status' => 200,
                'message' => 'Rincian penilaian berhasil disimpan.',
                'data' => [
                    'assessment_id' => $id,
                    'total_score' => $score
                ]
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status' => $e->getMessage() === 'Penilaian tidak ditemukan.'
                    ? 404
                    : 422,
                'message' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    public function submit(int $id): array
    {
        return $this->changeStatus($id, 'submitted');
    }

    public function finalize(int $id): array
    {
        return $this->changeStatus($id, 'finalized');
    }

    private function changeStatus(int $id, string $status): array
    {
        try {
            $this->service->changeStatus($id, $status);

            return [
                'status' => 200,
                'message' => $status === 'submitted'
                    ? 'Penilaian berhasil dikirim.'
                    : 'Penilaian berhasil difinalisasi.',
                'data' => ['id' => $id, 'status' => $status]
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status' => $e->getMessage() === 'Penilaian tidak ditemukan.'
                    ? 404
                    : 422,
                'message' => $e->getMessage(),
                'data' => null
            ];
        }
    }
}
