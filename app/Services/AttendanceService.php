<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Middleware\AuthMiddleware;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Organization;
use App\Models\Registration;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use PDO;

/**
 * AttendanceService - Quản lý điểm danh tham gia sự kiện (1 bước: Có mặt / Vắng mặt)
 * Nền tảng Góp Gió Volunteer hỗ trợ quảng bá sự kiện, điểm danh và xuất danh sách tình nguyện viên;
 * việc xét duyệt quyền lợi và cấp chứng nhận riêng do từng Đơn vị tổ chức thực hiện độc lập.
 */
class AttendanceService
{
    private PDO $db;
    private Registration $registrationModel;
    private Attendance $attendanceModel;
    private Organization $orgModel;
    private Notification $notificationModel;
    private AuditLog $auditModel;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->registrationModel = new Registration($this->db);
        $this->attendanceModel = new Attendance($this->db);
        $this->orgModel = new Organization($this->db);
        $this->notificationModel = new Notification($this->db);
        $this->auditModel = new AuditLog($this->db);
    }

    /**
     * Sinh mã QR SVG cho mã đăng ký tham gia sự kiện của tình nguyện viên
     */
    public function generateQrSvg(string $data, int $size = 220): string
    {
        if (class_exists(QrCode::class) && class_exists(SvgWriter::class)) {
            try {
                $qrCode = new QrCode(data: $data, size: $size, margin: 8);
                $writer = new SvgWriter();
                $result = $writer->write($qrCode);
                return $result->getString();
            } catch (\Throwable $e) {
                // Fall through to deterministic SVG matrix fallback
            }
        }
        return $this->generateFallbackQrSvg($data, $size);
    }

    private function generateFallbackQrSvg(string $data, int $size): string
    {
        $hash = hash('sha256', $data);
        $grid = 21;
        $cell = floor($size / ($grid + 4));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $size . ' ' . $size . '">';
        $svg .= '<rect width="100%" height="100%" fill="#FFFFFF" rx="8"/>';
        for ($r = 0; $r < $grid; $r++) {
            for ($c = 0; $c < $grid; $c++) {
                $isFinder = ($r < 7 && $c < 7) || ($r < 7 && $c >= $grid - 7) || ($r >= $grid - 7 && $c < 7);
                $fill = false;
                if ($isFinder) {
                    $lr = $r >= $grid - 7 ? $r - ($grid - 7) : $r;
                    $lc = $c >= $grid - 7 ? $c - ($grid - 7) : $c;
                    $fill = ($lr === 0 || $lr === 6 || $lc === 0 || $lc === 6 || ($lr >= 2 && $lr <= 4 && $lc >= 2 && $lc <= 4));
                } else {
                    $idx = ($r * $grid + $c) % strlen($hash);
                    $fill = (hexdec($hash[$idx]) % 2 === 0);
                }
                if ($fill) {
                    $x = ($c + 2) * $cell;
                    $y = ($r + 2) * $cell;
                    $svg .= '<rect x="' . $x . '" y="' . $y . '" width="' . $cell . '" height="' . $cell . '" fill="#15803D"/>';
                }
            }
        }
        $svg .= '</svg>';
        return $svg;
    }

    /**
     * Kiểm tra khung thời gian mở cổng điểm danh tham gia sự kiện:
     * - Trạng thái Ongoing (Ban tổ chức chủ động mở cổng): Luôn mở điểm danh.
     * - Trạng thái Published / Approved: Chỉ tự động mở trong khung [start_time - 2 giờ, end_time + 2 giờ].
     * - Trạng thái Completed / Draft / Pending / Rejected / Cancelled: Đóng cổng điểm danh.
     */
    public function getAttendanceWindowStatus(array $event, ?int $atTimestamp = null): array
    {
        $status = (string)($event['status'] ?? $event['event_status'] ?? 'Published');
        $startTs = strtotime((string)($event['start_time'] ?? '')) ?: 0;
        $endTs = strtotime((string)($event['end_time'] ?? '')) ?: 0;
        $nowTs = $atTimestamp ?? time();

        $windowOpenTs = $startTs > 0 ? ($startTs - 7200) : 0; // Trước giờ bắt đầu 2 tiếng
        $windowCloseTs = $endTs > 0 ? ($endTs + 7200) : 0;   // Sau giờ kết thúc 2 tiếng

        if (in_array($status, ['Draft', 'Pending', 'Rejected', 'Cancelled'], true)) {
            return [
                'is_open' => false,
                'mode' => 'not_published',
                'window_open' => $windowOpenTs ? date('H:i - d/m/Y', $windowOpenTs) : '',
                'window_close' => $windowCloseTs ? date('H:i - d/m/Y', $windowCloseTs) : '',
                'message' => 'Sự kiện chưa được duyệt công khai (Trạng thái: ' . $status . '), chưa thể mở điểm danh.',
            ];
        }

        if ($status === 'Completed') {
            return [
                'is_open' => false,
                'mode' => 'completed',
                'window_open' => $windowOpenTs ? date('H:i - d/m/Y', $windowOpenTs) : '',
                'window_close' => $windowCloseTs ? date('H:i - d/m/Y', $windowCloseTs) : '',
                'message' => 'Sự kiện đã kết thúc và đóng cổng điểm danh.',
            ];
        }

        if ($status === 'Ongoing') {
            return [
                'is_open' => true,
                'mode' => 'manual_ongoing',
                'window_open' => $windowOpenTs ? date('H:i - d/m/Y', $windowOpenTs) : '',
                'window_close' => $windowCloseTs ? date('H:i - d/m/Y', $windowCloseTs) : '',
                'message' => 'Ban tổ chức đang mở cổng điểm danh trực tiếp tại sự kiện (Đang diễn ra).',
            ];
        }

        if ($windowOpenTs > 0 && $nowTs < $windowOpenTs) {
            return [
                'is_open' => false,
                'mode' => 'too_early',
                'window_open' => date('H:i - d/m/Y', $windowOpenTs),
                'window_close' => date('H:i - d/m/Y', $windowCloseTs),
                'message' => 'Chưa đến thời gian điểm danh của sự kiện! Cổng điểm danh chỉ tự động mở từ '
                    . date('H:i - d/m/Y', $windowOpenTs)
                    . ' (trước giờ bắt đầu 2 tiếng). Ban tổ chức vui lòng đợi đúng giờ hoặc bấm nút "Mở cổng điểm danh ngay".',
            ];
        }

        if ($windowCloseTs > 0 && $nowTs > $windowCloseTs) {
            return [
                'is_open' => false,
                'mode' => 'expired',
                'window_open' => date('H:i - d/m/Y', $windowOpenTs),
                'window_close' => date('H:i - d/m/Y', $windowCloseTs),
                'message' => 'Đã quá thời gian điểm danh của sự kiện (kết thúc lúc ' . date('H:i - d/m/Y', $endTs) . ').',
            ];
        }

        return [
            'is_open' => true,
            'mode' => 'scheduled_window',
            'window_open' => $windowOpenTs ? date('H:i - d/m/Y', $windowOpenTs) : '',
            'window_close' => $windowCloseTs ? date('H:i - d/m/Y', $windowCloseTs) : '',
            'message' => 'Đang trong khung giờ điểm danh hợp lệ ('
                . date('H:i - d/m/Y', $windowOpenTs) . ' đến ' . date('H:i - d/m/Y', $windowCloseTs) . ').',
        ];
    }

    /**
     * Điểm danh tình nguyện viên CÓ MẶT tham gia sự kiện (1 bước duy nhất bằng QR hoặc thủ công).
     * Tự động kiểm tra: đúng sự kiện, đúng quyền tổ chức, đúng khung giờ, chống điểm danh trùng lặp.
     */
    public function markAttendance(
        array $actorUser,
        ?string $qrToken = null,
        ?int $expectedEventId = null,
        ?int $manualRegistrationId = null,
        ?string $customAttendedTime = null,
        string $notes = ''
    ): array {
        AuthMiddleware::assertRole($actorUser, ['organizer', 'admin'], 'điểm danh tham gia sự kiện');

        $method = 'QR';
        if ($manualRegistrationId !== null) {
            $reg = $this->registrationModel->findById($manualRegistrationId);
            $method = 'Manual';
        } else {
            if (empty($qrToken)) {
                throw new \InvalidArgumentException('Mã QR điểm danh không được để trống.');
            }
            $reg = $this->registrationModel->findByQrToken($qrToken);
        }

        if (!$reg) {
            throw new \RuntimeException('Mã QR hoặc lượt đăng ký không tồn tại hoặc không hợp lệ.');
        }

        if ($expectedEventId !== null && (int)$reg['event_id'] !== $expectedEventId) {
            throw new \RuntimeException('Mã QR này thuộc về một sự kiện khác, không thể dùng để điểm danh cho sự kiện hiện tại.');
        }

        $this->assertOrganizerOwnsEvent($actorUser, (int)$reg['organization_id']);

        if ($reg['status'] === 'Cancelled') {
            throw new \RuntimeException('Lượt đăng ký này đã bị hủy, không thể điểm danh.');
        }
        if ($reg['status'] === 'Waitlisted') {
            throw new \RuntimeException('Tình nguyện viên này đang ở trong Danh sách chờ (Waitlist), chưa được xác nhận chỗ chính thức.');
        }

        $existingAttendance = $this->attendanceModel->findByRegistrationId((int)$reg['id']);
        if ($reg['status'] === 'Attended' || ($existingAttendance && !empty($existingAttendance['check_in_time']))) {
            $prevTime = !empty($existingAttendance['check_in_time'])
                ? format_datetime((string)$existingAttendance['check_in_time'])
                : 'trước đó';
            throw new \RuntimeException('Tình nguyện viên [' . $reg['volunteer_name'] . '] đã được điểm danh có mặt lúc ' . $prevTime . '. Không cho phép điểm danh trùng lặp!');
        }

        $attendedAt = $customAttendedTime ?: date('Y-m-d H:i:s');
        $attendedTs = strtotime($attendedAt) ?: time();

        $windowStatus = $this->getAttendanceWindowStatus([
            'status' => $reg['event_status'] ?? 'Published',
            'start_time' => $reg['start_time'] ?? '',
            'end_time' => $reg['end_time'] ?? '',
        ], $attendedTs);

        if (!$windowStatus['is_open']) {
            throw new \RuntimeException($windowStatus['message']);
        }

        $now = date('Y-m-d H:i:s');
        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO attendance (
                    registration_id, event_id, user_id, check_in_time, check_in_method,
                    checked_in_by, calculated_hours, status, notes, created_at, updated_at
                 ) VALUES (
                    :rid, :eid, :uid, :attended_at, :method, :by, 0.00, 'Verified', :notes, :now, :now
                 )"
            );
            $stmt->execute([
                'rid' => (int)$reg['id'],
                'eid' => (int)$reg['event_id'],
                'uid' => (int)$reg['user_id'],
                'attended_at' => $attendedAt,
                'method' => $method,
                'by' => (int)$actorUser['id'],
                'notes' => $notes ?: ($method === 'QR' ? 'Điểm danh có mặt bằng mã QR' : 'Điểm danh có mặt thủ công bởi BTC'),
                'now' => $now,
            ]);
            $attendanceId = (int)$this->db->lastInsertId();

            $this->db->prepare(
                "UPDATE registrations SET status = 'Attended', updated_at = :now WHERE id = :rid"
            )->execute([
                'now' => $now,
                'rid' => (int)$reg['id'],
            ]);

            if (!empty($reg['blood_appointment_id']) && ($reg['blood_status'] ?? '') === 'Scheduled') {
                $this->db->prepare(
                    "UPDATE blood_donation_appointments SET status = 'Arrived', updated_at = :now WHERE id = :bid"
                )->execute([
                    'now' => $now,
                    'bid' => (int)$reg['blood_appointment_id'],
                ]);
            }

            if (!$inTransaction) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if (!$inTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $this->notificationModel->create(
            (int)$reg['user_id'],
            'Đã điểm danh tham gia sự kiện!',
            'Ban tổ chức đã xác nhận bạn có mặt tại sự kiện "' . $reg['event_title'] . '" lúc ' . format_datetime($attendedAt) . '.',
            'Attendance',
            '/volunteer/dashboard'
        );

        $this->auditModel->log(
            (int)$actorUser['id'],
            $method === 'Manual' ? 'MANUAL_ATTENDANCE' : 'QR_ATTENDANCE',
            'Attendance',
            $attendanceId,
            ['registration_status' => $reg['status']],
            [
                'registration_id' => (int)$reg['id'],
                'event_id' => (int)$reg['event_id'],
                'volunteer_id' => (int)$reg['user_id'],
                'method' => $method,
                'attended_at' => $attendedAt,
                'registration_status' => 'Attended',
                'notes' => $notes,
            ]
        );

        return [
            'attendance_id' => $attendanceId,
            'registration_id' => (int)$reg['id'],
            'volunteer_name' => $reg['volunteer_name'],
            'event_title' => $reg['event_title'],
            'attended_at' => $attendedAt,
            'method' => $method,
            'status' => 'Attended',
        ];
    }

    /**
     * Đánh dấu tình nguyện viên VẮNG MẶT khi không đến tham gia sự kiện
     */
    public function markAbsent(
        array $actorUser,
        int $registrationId,
        ?int $expectedEventId = null,
        string $reason = ''
    ): array {
        AuthMiddleware::assertRole($actorUser, ['organizer', 'admin'], 'cập nhật trạng thái vắng mặt');

        $reg = $this->registrationModel->findById($registrationId);
        if (!$reg) {
            throw new \RuntimeException('Không tìm thấy hồ sơ đăng ký.');
        }

        if ($expectedEventId !== null && (int)$reg['event_id'] !== $expectedEventId) {
            throw new \RuntimeException('Hồ sơ đăng ký không thuộc sự kiện hiện tại.');
        }

        $this->assertOrganizerOwnsEvent($actorUser, (int)$reg['organization_id']);

        if ($reg['status'] === 'Attended') {
            throw new \RuntimeException('Tình nguyện viên [' . $reg['volunteer_name'] . '] đã được điểm danh có mặt, không thể chuyển sang Vắng mặt.');
        }
        if ($reg['status'] === 'Cancelled' || $reg['status'] === 'Waitlisted') {
            throw new \RuntimeException('Chỉ có thể đánh dấu vắng mặt đối với hồ sơ đã xác nhận chỗ (Confirmed).');
        }
        if ($reg['status'] === 'Absent') {
            throw new \RuntimeException('Tình nguyện viên [' . $reg['volunteer_name'] . '] đã được đánh dấu vắng mặt trước đó.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->prepare(
            "UPDATE registrations SET status = 'Absent', updated_at = :now WHERE id = :rid"
        )->execute([
            'now' => $now,
            'rid' => $registrationId,
        ]);

        $this->notificationModel->create(
            (int)$reg['user_id'],
            'Cập nhật điểm danh sự kiện: Vắng mặt',
            'Ban tổ chức ghi nhận bạn vắng mặt tại sự kiện "' . $reg['event_title'] . '".' . ($reason !== '' ? ' Ghi chú: ' . $reason : ''),
            'Attendance',
            '/volunteer/dashboard'
        );

        $this->auditModel->log(
            (int)$actorUser['id'],
            'MARK_ABSENT',
            'Registration',
            $registrationId,
            ['status' => $reg['status']],
            ['status' => 'Absent', 'reason' => $reason]
        );

        return [
            'registration_id' => $registrationId,
            'volunteer_name' => $reg['volunteer_name'],
            'status' => 'Absent',
        ];
    }

    /**
     * Cập nhật kết quả tiếp nhận hiến máu (từ đơn vị y tế tại hiện trường) để phục vụ xuất danh sách
     */
    public function updateBloodDonationResult(
        array $actorUser,
        int $appointmentId,
        string $status,
        string $staffName,
        ?string $note = null,
        ?int $volumeMl = null
    ): array {
        AuthMiddleware::assertRole($actorUser, ['organizer', 'admin'], 'cập nhật kết quả hiến máu');

        $appt = $this->registrationModel->findBloodAppointmentById($appointmentId);
        if (!$appt) {
            throw new \RuntimeException('Không tìm thấy lịch hẹn hiến máu.');
        }

        $this->assertOrganizerOwnsEvent($actorUser, (int)$appt['organization_id']);

        if (!in_array($status, ['Scheduled', 'Arrived', 'Completed', 'Deferred', 'Cancelled'], true)) {
            throw new \InvalidArgumentException('Trạng thái lịch hẹn hiến máu không hợp lệ.');
        }

        $finalVolume = ($volumeMl !== null && in_array($volumeMl, [250, 350, 450], true))
            ? $volumeMl
            : (int)($appt['donation_volume_ml'] ?: 350);

        $this->registrationModel->updateBloodAppointmentStatus($appointmentId, $status, $staffName, $note, $finalVolume);

        if ($status === 'Completed') {
            $this->notificationModel->create(
                (int)$appt['user_id'],
                'Đã ghi nhận hoàn thành hiến máu (' . $finalVolume . 'ml)',
                'Đơn vị tổ chức đã cập nhật kết quả hiến máu (' . $finalVolume . 'ml) tại "' . $appt['event_title'] . '". Giấy chứng nhận hiến máu sẽ do đơn vị y tế/tổ chức trực tiếp cấp phát.',
                'Attendance',
                '/volunteer/dashboard'
            );
        } elseif ($status === 'Deferred') {
            $this->notificationModel->create(
                (int)$appt['user_id'],
                'Thông báo tạm hoãn hiến máu sau sàng lọc y tế',
                'Hồ sơ hiến máu tại "' . $appt['event_title'] . '" được ghi nhận Tạm hoãn (Deferred) vì lý do sức khỏe. Cảm ơn tấm lòng của bạn!',
                'Attendance',
                '/volunteer/dashboard'
            );
        }

        $this->auditModel->log((int)$actorUser['id'], 'UPDATE_BLOOD_APPOINTMENT', 'BloodDonationAppointment', $appointmentId, [
            'status' => $appt['status'],
        ], [
            'status' => $status,
            'staff' => $staffName,
            'volume_ml' => $finalVolume,
            'note' => $note,
        ]);

        return [
            'appointment_id' => $appointmentId,
            'registration_id' => (int)$appt['registration_id'],
            'status' => $status,
            'donation_volume_ml' => $finalVolume,
        ];
    }

    private function assertOrganizerOwnsEvent(array $actorUser, int $eventOrganizationId): void
    {
        if ($actorUser['role_slug'] === 'admin') {
            return;
        }
        $org = $this->orgModel->findByOwnerUserId((int)$actorUser['id']);
        if (!$org || (int)$org['id'] !== $eventOrganizationId) {
            throw new \RuntimeException('Bạn không có quyền điểm danh hoặc quản lý danh sách cho sự kiện của tổ chức khác.');
        }
    }
}
