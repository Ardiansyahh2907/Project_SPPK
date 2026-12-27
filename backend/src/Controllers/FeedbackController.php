<?php

namespace App\Controllers;

use App\Services\FeedbackService;
use InvalidArgumentException;

class FeedbackController
{
    private FeedbackService $service;

    public function __construct(FeedbackService $service)
    {
        $this->service = $service;
    }

    public function index(int $userId, string $role): array
    {
        if ($role === 'Employee') {
            $data = $this->service->getForEmployee($userId);
        } else {
            $data = $this->service->getAll();
        }

        return [
            'status' => 200,
            'message' => 'Data feedback berhasil diambil.',
            'data' => $data
        ];
    }

    public function store(array $data, int $senderId): array
    {
        try {
            $id = $this->service->create($data, $senderId);

            return [
                'status' => 201,
                'message' => 'Feedback berhasil dikirim.',
                'data' => [
                    'id' => $id
                ]
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status' => 422,
                'message' => $e->getMessage(),
                'data' => null
            ];
        }
    }
}
