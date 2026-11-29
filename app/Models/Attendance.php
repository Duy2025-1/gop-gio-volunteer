<?php
declare(strict_types=1);

namespace App\Models;

class Attendance extends BaseModel
{
    public function findByRegistrationId(int $registrationId): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM attendance WHERE registration_id = :rid",
            ['rid' => $registrationId]
        );
    }

    public function getAttendanceHistoryByUser(int $userId): array
    {
        return $this->fetchAll(
            "SELECT a.id, a.registration_id, a.event_id, a.user_id,
                    a.check_in_time AS attended_at, a.check_in_method AS attendance_method,
                    a.status AS attendance_status, a.notes,
                    e.title AS event_title, e.location, e.start_time,
                    c.is_blood_donation,
                    o.name AS organization_name,
                    r.registration_code, r.status AS registration_status,
                    bda.status AS blood_status, bda.donation_volume_ml, bda.time_slot
             FROM attendance a
             INNER JOIN registrations r ON r.id = a.registration_id
             INNER JOIN events e ON e.id = a.event_id
             INNER JOIN event_categories c ON c.id = e.category_id
             INNER JOIN organizations o ON o.id = e.organization_id
             LEFT JOIN blood_donation_appointments bda ON bda.registration_id = a.registration_id
             WHERE a.user_id = :uid
             ORDER BY a.id DESC",
            ['uid' => $userId]
        );
    }
}
