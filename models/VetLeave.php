<?php
declare(strict_types=1);

class VetLeave extends Model
{
    public function forVet(int $vetId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM vet_leaves WHERE vet_id = :vid ORDER BY leave_date DESC'
        );
        $stmt->execute(['vid' => $vetId]);
        return $stmt->fetchAll();
    }

    public function isOnLeave(int $vetId, string $date): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM vet_leaves WHERE vet_id = :vid AND leave_date = :dt'
        );
        $stmt->execute(['vid' => $vetId, 'dt' => $date]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Atomically record emergency leave, cancel all booked appointments on that date,
     * and insert system messages (sender_id = NULL) to every affected owner.
     * Returns number of cancelled appointments.
     */
    public function declareEmergency(int $vetId, string $leaveDate, string $reason, string $vetName): int
    {
        $this->db->beginTransaction();
        try {
            $stmtLeave = $this->db->prepare(
                'INSERT INTO vet_leaves (vet_id, leave_date, reason, is_emergency)
                 VALUES (:vid, :dt, :reason, 1)'
            );
            $stmtLeave->execute(['vid' => $vetId, 'dt' => $leaveDate, 'reason' => $reason]);

            $stmtFind = $this->db->prepare(
                "SELECT a.id, a.owner_id, a.start_time, p.name AS pet_name
                 FROM appointments a
                 INNER JOIN pets p ON p.id = a.pet_id
                 WHERE a.vet_id = :vid AND a.appt_date = :dt AND a.status = 'booked'"
            );
            $stmtFind->execute(['vid' => $vetId, 'dt' => $leaveDate]);
            $affected = $stmtFind->fetchAll();

            if ($affected) {
                $stmtCancel = $this->db->prepare(
                    "UPDATE appointments SET status = 'cancelled'
                     WHERE vet_id = :vid AND appt_date = :dt AND status = 'booked'"
                );
                $stmtCancel->execute(['vid' => $vetId, 'dt' => $leaveDate]);

                $stmtMsg = $this->db->prepare(
                    'INSERT INTO messages (sender_id, receiver_id, subject, body, is_read)
                     VALUES (NULL, :rcv, :subj, :body, 0)'
                );
                foreach ($affected as $appt) {
                    $timeLabel = substr((string)$appt['start_time'], 0, 5);
                    $stmtMsg->execute([
                        'rcv'  => (int)$appt['owner_id'],
                        'subj' => 'Appointment Cancelled — Emergency Leave',
                        'body' => "Your appointment with {$vetName} for {$appt['pet_name']} on {$leaveDate} at {$timeLabel} was cancelled due to an emergency: {$reason}",
                    ]);
                }
            }

            $this->db->commit();
            return count($affected);
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
