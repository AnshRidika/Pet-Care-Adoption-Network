<?php
declare(strict_types=1);

class VetSchedule extends Model
{
    public function forVet(int $vetId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM vet_schedules WHERE vet_id = :vid ORDER BY effective_from DESC, day_of_week ASC'
        );
        $stmt->execute(['vid' => $vetId]);
        return $stmt->fetchAll();
    }

    public function forVetAndDate(int $vetId, string $date): array
    {
        $dow = (int)date('w', strtotime($date)); // 0=Sun ... 6=Sat
        $stmt = $this->db->prepare(
            'SELECT * FROM vet_schedules
             WHERE vet_id = :vid AND day_of_week = :dow
               AND effective_from <= :d1 AND effective_to >= :d2
             ORDER BY start_time ASC'
        );
        $stmt->execute(['vid' => $vetId, 'dow' => $dow, 'd1' => $date, 'd2' => $date]);
        return $stmt->fetchAll();
    }

    public function saveWeekly(
        int $vetId,
        array $days,
        string $startTime,
        string $endTime,
        string $effectiveFrom,
        string $effectiveTo,
        int $slotMinutes = 30
    ): void {
        $this->db->beginTransaction();
        try {
            // Remove overlapping schedules for the selected days within this date range
            $del = $this->db->prepare(
                'DELETE FROM vet_schedules
                 WHERE vet_id = :vid AND day_of_week = :dow
                   AND effective_from <= :et AND effective_to >= :ef'
            );
            $ins = $this->db->prepare(
                'INSERT INTO vet_schedules (vet_id, day_of_week, start_time, end_time, slot_minutes, effective_from, effective_to)
                 VALUES (:vid, :dow, :st, :et, :sm, :ef, :eff_to)'
            );
            foreach ($days as $dow) {
                $d = (int)$dow;
                $del->execute(['vid' => $vetId, 'dow' => $d, 'ef' => $effectiveFrom, 'et' => $effectiveTo]);
                $ins->execute([
                    'vid'    => $vetId,
                    'dow'    => $d,
                    'st'     => $startTime,
                    'et'     => $endTime,
                    'sm'     => $slotMinutes,
                    'ef'     => $effectiveFrom,
                    'eff_to' => $effectiveTo,
                ]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
