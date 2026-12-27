<?php

namespace App\Services;

class DivisionService
{
    private object $divisionRepository;

    public function __construct(
        object $divisionRepository
    ) {
        $this->divisionRepository = $divisionRepository;
    }

    public function getAllDivisions(): array
    {
        return $this->divisionRepository->getAll();
    }

    public function getDivisionById(int $id): array
    {
        if ($id <= 0) {
            throw new \InvalidArgumentException(
                'ID divisi tidak valid.'
            );
        }

        $division = $this->divisionRepository->findById($id);

        if (!$division) {
            throw new \RuntimeException(
                'Data divisi tidak ditemukan.'
            );
        }

        return $division;
    }

    public function createDivision(array $data): int
    {
        $name = trim($data['name'] ?? '');
        $description = trim($data['description'] ?? '');

        if ($name === '') {
            throw new \InvalidArgumentException(
                'Nama divisi wajib diisi.'
            );
        }

        if (strlen($name) > 100) {
            throw new \InvalidArgumentException(
                'Nama divisi maksimal 100 karakter.'
            );
        }

        if ($this->divisionRepository->existsByName($name)) {
            throw new \InvalidArgumentException(
                'Nama divisi sudah digunakan.'
            );
        }

        return $this->divisionRepository->create([
            'name' => $name,
            'description' => $description !== ''
                ? $description
                : null
        ]);
    }

    public function updateDivision(int $id, array $data): bool
    {
        $this->getDivisionById($id);

        $name = trim($data['name'] ?? '');
        $description = trim($data['description'] ?? '');

        if ($name === '') {
            throw new \InvalidArgumentException(
                'Nama divisi wajib diisi.'
            );
        }

        if (strlen($name) > 100) {
            throw new \InvalidArgumentException(
                'Nama divisi maksimal 100 karakter.'
            );
        }

        if (
            $this->divisionRepository->existsByName(
                $name,
                $id
            )
        ) {
            throw new \InvalidArgumentException(
                'Nama divisi sudah digunakan.'
            );
        }

        return $this->divisionRepository->update($id, [
            'name' => $name,
            'description' => $description !== ''
                ? $description
                : null
        ]);
    }

    public function deleteDivision(int $id): bool
    {
        $this->getDivisionById($id);

        try {
            return $this->divisionRepository->delete($id);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new \RuntimeException(
                    'Divisi tidak dapat dihapus karena masih digunakan oleh data KPI atau karyawan.'
                );
            }

            throw $e;
        }
    }
}