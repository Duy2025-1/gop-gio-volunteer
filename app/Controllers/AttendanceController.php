<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Services\AttendanceService;

class AttendanceController extends Controller
{
    private AttendanceService $attendanceService;
    private Event $eventModel;
    private Organization $orgModel;
    private Registration $regModel;

    public function __construct()
    {
        $this->attendanceService = new AttendanceService();
        $this->eventModel = new Event();
        $this->orgModel = new Organization();
        $this->regModel = new Registration();
    }

    public function scanner(string $eventId): void
    {
        $user = AuthMiddleware::requireRoles(['organizer', 'admin']);
        $eid = (int)$eventId;
        $event = $this->eventModel->findById($eid);

        if (!$event) {
            Session::setFlash('error', 'Không tìm thấy sự kiện.');
            $this->redirect('/organizer/dashboard');
        }

        if ($user['role_slug'] === 'organizer') {
            $org = $this->orgModel->findByOwnerUserId((int)$user['id']);
            if (!$org || (int)$org['id'] !== (int)$event['organization_id']) {
                Session::setFlash('error', 'Bạn không có quyền truy cập trang điểm danh của tổ chức khác.');
                $this->redirect('/organizer/dashboard');
            }
        }

        $participants = $this->regModel->getByEvent($eid);
        $summary = $this->buildAttendanceSummary($participants);

        $attendanceWindow = $this->attendanceService->getAttendanceWindowStatus($event);

        $this->render('attendance/scanner', [
            'pageTitle' => 'Điểm danh tham gia & Xuất danh sách – ' . $event['title'],
            'event' => $event,
            'participants' => $participants,
            'summary' => $summary,
            'attendanceWindow' => $attendanceWindow,
        ]);
    }

    private function buildAttendanceSummary(array $participants): array
    {
        $summary = [
            'total_active' => 0,
            'attended' => 0,
            'pending_attendance' => 0,
            'absent' => 0,
            'waitlisted' => 0,
        ];
        foreach ($participants as $p) {
            if ($p['status'] === 'Attended') {
                $summary['attended']++;
                $summary['total_active']++;
            } elseif ($p['status'] === 'Confirmed') {
                $summary['pending_attendance']++;
                $summary['total_active']++;
            } elseif ($p['status'] === 'Absent') {
                $summary['absent']++;
                $summary['total_active']++;
            } elseif ($p['status'] === 'Waitlisted') {
                $summary['waitlisted']++;
            }
        }
        return $summary;
    }

    public function apiScan(): void
    {
        $user = AuthMiddleware::requireRoles(['organizer', 'admin']);

        try {
            $qrToken = isset($_POST['qr_token']) ? trim((string)$_POST['qr_token']) : null;
            $eventId = !empty($_POST['event_id']) ? (int)$_POST['event_id'] : null;
            $manualRegId = !empty($_POST['registration_id']) ? (int)$_POST['registration_id'] : null;
            $notes = trim((string)($_POST['notes'] ?? ''));

            $res = $this->attendanceService->markAttendance($user, $qrToken, $eventId, $manualRegId, null, $notes);
            $res['attended_at_formatted'] = format_datetime($res['attended_at']);
            $res['method_label'] = ($res['method'] ?? 'QR') === 'Manual' ? 'Thủ công' : 'QR';
            $msg = 'Điểm danh có mặt thành công cho [' . $res['volunteer_name'] . '] lúc ' . $res['attended_at_formatted'] . '!';

            if ($this->isAjax()) {
                $targetEventId = $eventId ?: (int)($this->regModel->findById((int)$res['registration_id'])['event_id'] ?? 0);
                $summary = $targetEventId > 0
                    ? $this->buildAttendanceSummary($this->regModel->getByEvent($targetEventId))
                    : null;

                $this->json([
                    'success' => true,
                    'message' => $msg,
                    'data' => $res,
                    'summary' => $summary,
                ]);
            }

            Session::setFlash('success', $msg);
        } catch (\Throwable $e) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $e->getMessage()], 400);
            }
            Session::setFlash('error', $e->getMessage());
        }

        $redirectUrl = !empty($_POST['event_id'])
            ? '/organizer/events/' . (int)$_POST['event_id'] . '/scanner'
            : '/organizer/dashboard';
        $this->redirect($redirectUrl);
    }

    public function markAbsent(): void
    {
        $user = AuthMiddleware::requireRoles(['organizer', 'admin']);

        try {
            $regId = (int)($_POST['registration_id'] ?? 0);
            $eventId = !empty($_POST['event_id']) ? (int)$_POST['event_id'] : null;
            $reason = trim((string)($_POST['reason'] ?? ''));

            $res = $this->attendanceService->markAbsent($user, $regId, $eventId, $reason);
            Session::setFlash('warning', 'Đã đánh dấu vắng mặt cho tình nguyện viên [' . $res['volunteer_name'] . '].');
        } catch (\Throwable $e) {
            Session::setFlash('error', $e->getMessage());
        }

        $redirectUrl = !empty($_POST['event_id'])
            ? '/organizer/events/' . (int)$_POST['event_id'] . '/scanner'
            : ($_SERVER['HTTP_REFERER'] ?? '/organizer/dashboard');
        $this->redirect($redirectUrl);
    }

    public function updateBloodAppointment(): void
    {
        $user = AuthMiddleware::requireRoles(['organizer', 'admin']);
        try {
            $apptId = (int)($_POST['appointment_id'] ?? 0);
            $status = (string)($_POST['status'] ?? 'Completed');
            $staffName = trim((string)($_POST['medical_staff_confirmed_by'] ?? $user['full_name']));
            $note = trim((string)($_POST['medical_confirmation_note'] ?? ''));
            $volumeMl = !empty($_POST['donation_volume_ml']) ? (int)$_POST['donation_volume_ml'] : null;

            $res = $this->attendanceService->updateBloodDonationResult($user, $apptId, $status, $staffName, $note, $volumeMl);

            if ($status === 'Completed') {
                Session::setFlash('success', 'Đã ghi nhận hoàn thành hiến máu (' . $res['donation_volume_ml'] . 'ml) trong danh sách đơn vị.');
            } elseif ($status === 'Deferred') {
                Session::setFlash('warning', 'Đã cập nhật trạng thái Tạm hoãn hiến máu (Deferred) sau sàng lọc y tế.');
            } else {
                Session::setFlash('success', 'Đã cập nhật kết quả lịch hẹn hiến máu.');
            }
        } catch (\Throwable $e) {
            Session::setFlash('error', $e->getMessage());
        }

        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/organizer/dashboard');
    }
}
