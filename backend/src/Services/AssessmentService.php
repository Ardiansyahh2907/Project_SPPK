<?php

namespace App\Services;

use App\Contracts\AssessmentRepositoryInterface;
use InvalidArgumentException;

class AssessmentService
{
    private AssessmentRepositoryInterface $repository;

    public function __construct(AssessmentRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getAll(): array
    {
        return $this->repository->getAll();
    }

    public function getEmployeeList(int $userId): array
    {
        return $this->repository->getForEmployee($userId);
    }

    public function updateNotes(int $id, array $data): void
    {
        $assessment = $this->repository->findById($id);

        if ($assessment === null) {
            throw new InvalidArgumentException(
                'Penilaian tidak ditemukan.'
            );
        }

        if ($assessment['status'] !== 'draft') {
            throw new InvalidArgumentException(
                'Catatan penilaian hanya dapat diubah ketika berstatus draft.'
            );
        }

        $notes = $data['notes'] ?? null;

        if ($notes !== null && !is_string($notes)) {
            throw new InvalidArgumentException(
                'Catatan penilaian tidak valid.'
            );
        }

        $notes = $notes === null ? '' : trim($notes);

        if (strlen($notes) > 65535) {
            throw new InvalidArgumentException(
                'Catatan penilaian terlalu panjang.'
            );
        }

        $this->repository->updateNotes(
            $id,
            $notes === '' ? null : $notes
        );
    }

    public function deleteAssessment(int $id): void
    {
        $assessment = $this->repository->findById($id);

        if ($assessment === null) {
            throw new InvalidArgumentException(
                'Penilaian tidak ditemukan.'
            );
        }

        if ($assessment['status'] !== 'draft') {
            throw new InvalidArgumentException(
                'Hanya penilaian berstatus draft yang dapat dihapus.'
            );
        }

        $this->repository->delete($id);
    }

    public function getDetail(int $id): array
    {
        $assessment = $this->repository->findById($id);

        if ($assessment === null) {
            throw new InvalidArgumentException(
                'Penilaian tidak ditemukan.'
            );
        }

        $assessment['details'] = $this->repository->getDetails($id);

        return $assessment;
    }

    public function getEmployeeDetail(int $id, int $userId): array
    {
        $assessment = $this->repository->findForEmployee(
            $id,
            $userId
        );

        if ($assessment === null) {
            throw new InvalidArgumentException(
                'Penilaian tidak ditemukan.'
            );
        }

        if ($assessment['status'] === 'draft') {
            throw new InvalidArgumentException(
                'Penilaian belum tersedia untuk dilihat.'
            );
        }

        $assessment['details'] = $this->repository->getDetails($id);

        return $assessment;
    }

    public function create(array $data, int $assessorId): int
    {
        $employeeId = filter_var(
            $data['employee_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $periodId = filter_var(
            $data['period_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$employeeId || !$periodId) {
            throw new InvalidArgumentException(
                'Karyawan dan periode wajib dipilih.'
            );
        }

        if (!$this->repository->employeeExists($employeeId)) {
            throw new InvalidArgumentException(
                'Karyawan tidak ditemukan.'
            );
        }

        if (!$this->repository->periodExists($periodId)) {
            throw new InvalidArgumentException(
                'Periode tidak ditemukan.'
            );
        }

        return $this->repository->create([
            'employee_id' => $employeeId,
            'period_id' => $periodId,
            'assessor_user_id' => $assessorId,
            'notes' => $data['notes'] ?? null
        ]);
    }

    public function saveDetails(int $id, array $data): float
    {
        $assessment = $this->repository->findById($id);

        if ($assessment === null) {
            throw new InvalidArgumentException(
                'Penilaian tidak ditemukan.'
            );
        }

        if ($assessment['status'] !== 'draft') {
            throw new InvalidArgumentException(
                'Penilaian hanya dapat diubah ketika berstatus draft.'
            );
        }

        $details = $data['details'] ?? null;

        if (!is_array($details) || count($details) === 0) {
            throw new InvalidArgumentException(
                'Rincian skor KPI wajib diisi.'
            );
        }

        $targetIds = [];
        $cleanDetails = [];

        foreach ($details as $detail) {
            if (!is_array($detail)) {
                throw new InvalidArgumentException(
                    'Format rincian penilaian tidak valid.'
                );
            }

            $targetId = filter_var(
                $detail['employee_target_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $score = $detail['score'] ?? null;

            if (
                !$targetId ||
                !is_numeric($score) ||
                !is_finite((float) $score) ||
                (float) $score < 0 ||
                (float) $score > 100
            ) {
                throw new InvalidArgumentException(
                    'Target KPI dan skor 0 sampai 100 wajib valid.'
                );
            }

            if (in_array($targetId, $targetIds, true)) {
                throw new InvalidArgumentException(
                    'Target KPI tidak boleh dimasukkan lebih dari sekali.'
                );
            }

            $targetIds[] = $targetId;

            $cleanDetails[] = [
                'employee_target_id' => $targetId,
                'score' => (float) $score,
                'notes' => $detail['notes'] ?? null
            ];
        }

        $validTargets = $this->repository->targetsBelongToEmployee(
            $targetIds,
            (int) $assessment['employee_id'],
            (int) $assessment['period_id']
        );

        if (!$validTargets) {
            throw new InvalidArgumentException(
                'Target KPI tidak sesuai dengan karyawan atau periode penilaian.'
            );
        }

        // Simpan detail sekaligus hitung dan perbarui total skor.
        return $this->repository->saveDetails(
            $id,
            $cleanDetails
        );
    }

    public function changeStatus(int $id, string $status): void
    {
        $assessment = $this->repository->findById($id);

        if ($assessment === null) {
            throw new InvalidArgumentException(
                'Penilaian tidak ditemukan.'
            );
        }

        if ($status === 'submitted') {
            if ($assessment['status'] !== 'draft') {
                throw new InvalidArgumentException(
                    'Hanya penilaian draft yang dapat dikirim.'
                );
            }

            if (count($this->repository->getDetails($id)) === 0) {
                throw new InvalidArgumentException(
                    'Isi rincian skor KPI sebelum mengirim penilaian.'
                );
            }
        } elseif ($status === 'finalized') {
            if ($assessment['status'] !== 'submitted') {
                throw new InvalidArgumentException(
                    'Hanya penilaian submitted yang dapat difinalisasi.'
                );
            }
        } else {
            throw new InvalidArgumentException(
                'Status penilaian tidak valid.'
            );
        }

        $this->repository->updateStatus($id, $status);
    }
}
