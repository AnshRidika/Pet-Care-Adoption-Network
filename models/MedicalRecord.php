<?php
declare(strict_types=1);

class MedicalRecord extends Model
{
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT mr.*, p.owner_id, p.name AS pet_name, u.name AS vet_name
             FROM medical_records mr
             INNER JOIN pets p ON p.id = mr.pet_id
             LEFT JOIN users u ON u.id = mr.vet_id
             WHERE mr.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO medical_records (pet_id, vet_id, appointment_id, record_type, title, dosage, notes, file, visit_date)
             VALUES (:pet_id, :vet_id, :appointment_id, :record_type, :title, :dosage, :notes, :file, :visit_date)'
        );
        $stmt->execute([
            'pet_id'         => $data['pet_id'],
            'vet_id'         => $data['vet_id'] ?? null,
            'appointment_id' => $data['appointment_id'] ?? null,
            'record_type'    => $data['record_type'],
            'title'          => $data['title'],
            'dosage'         => $data['dosage'] ?? null,
            'notes'          => $data['notes'] ?? null,
            'file'           => $data['file'] ?? null,
            'visit_date'     => $data['visit_date'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function forPet(int $petId): array
    {
        $stmt = $this->db->prepare(
            'SELECT mr.*, u.name AS vet_name
             FROM medical_records mr
             LEFT JOIN users u ON u.id = mr.vet_id
             WHERE mr.pet_id = :pid
             ORDER BY mr.visit_date DESC, mr.id DESC'
        );
        $stmt->execute(['pid' => $petId]);
        return $stmt->fetchAll();
    }

    public function searchForOwner(
        int $ownerId,
        string $q = '',
        string $recordType = 'all',
        string $dateFrom = '',
        string $dateTo = ''
    ): array {
        $sql = 'SELECT mr.id, mr.pet_id, p.name AS pet_name, p.species, mr.record_type,
                       mr.title, mr.dosage, mr.notes, mr.file, mr.visit_date,
                       COALESCE(u.name, "Unknown Vet") AS vet_name
                FROM medical_records mr
                INNER JOIN pets p ON p.id = mr.pet_id
                LEFT JOIN users u ON u.id = mr.vet_id
                WHERE p.owner_id = :uid';
        $params = ['uid' => $ownerId];

        if ($q !== '') {
            $like = '%' . escape_like($q) . '%';
            $sql .= ' AND (p.name LIKE :q1 OR mr.title LIKE :q2 OR mr.notes LIKE :q3 OR u.name LIKE :q4)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }
        if ($recordType !== '' && $recordType !== 'all') {
            $sql .= ' AND mr.record_type = :rtype';
            $params['rtype'] = $recordType;
        }
        if ($dateFrom !== '') {
            $sql .= ' AND mr.visit_date >= :dfrom';
            $params['dfrom'] = $dateFrom;
        }
        if ($dateTo !== '') {
            $sql .= ' AND mr.visit_date <= :dto';
            $params['dto'] = $dateTo;
        }
        $sql .= ' ORDER BY mr.visit_date DESC, mr.id DESC LIMIT 50';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
