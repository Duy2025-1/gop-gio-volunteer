<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Models\Event;
use App\Models\Notification;
use App\Models\Organization;
use App\Models\Registration;
use App\Services\EventService;
use App\Services\ExcelExportService;
use App\Services\StatisticsService;

class OrganizerController extends Controller
{
    private Organization $orgModel;
    private Event $eventModel;
    private Registration $regModel;
    private EventService $eventService;
    private StatisticsService $statsService;
    private Notification $notificationModel;

    public function __construct()
    {
        $this->orgModel = new Organization();
        $this->eventModel = new Event();
        $this->regModel = new Registration();
        $this->eventService = new EventService();
        $this->statsService = new StatisticsService();
        $this->notificationModel = new Notification();
    }

    public function dashboard(): void
    {
        $user = AuthMiddleware::requireRoles(['organizer', 'admin']);
        $org = $this->orgModel->findByOwnerUserId((int)$user['id']);

        if (!$org && $user['role_slug'] === 'admin') {
            $allOrgs = $this->orgModel->getAll();
            $org = $allOrgs[0] ?? null;
        }

        $events = [];
        $stats = [
            'total_events' => 0,
            'active_events' => 0,
            'total_registrations' => 0,
            'total_attended' => 0,
            'total_absent' => 0,
        ];
        $verifications = [];
        $selectedEvent = null;
        $selectedEventParticipants = [];

        if ($org) {
            $orgId = (int)$org['id'];
            $events = $this->eventModel->getByOrganization($orgId);
            $stats = $this->statsService->getOrganizerDashboardStats($orgId);
            $verifications = $this->orgModel->getVerificationsByOrg($orgId);

            $selectedEventId = !empty($_GET['event_id']) ? (int)$_GET['event_id'] : (isset($events[0]['id']) ? (int)$events[0]['id'] : 0);
            if ($selectedEventId > 0) {
                $ev = $this->eventModel->findById($selectedEventId);
                if ($ev && (int)$ev['organization_id'] === $orgId) {
                    $selectedEvent = $ev;
                    $selectedEventParticipants = $this->regModel->getByEvent($selectedEventId);
                }
            }
        }

        $categories = $this->eventModel->getCategories();
        $notifications = $this->notificationModel->getByUser((int)$user['id'], 15);

        $this->render('organizer/dashboard', [
            'pageTitle' => 'Dashboard Ban Tổ chức – Góp Gió Volunteer',
            'org' => $org,
            'stats' => $stats,
            'events' => $events,
            'verifications' => $verifications,
            'categories' => $categories,
            'selectedEvent' => $selectedEvent,
            'selectedEventParticipants' => $selectedEventParticipants,
            'notifications' => $notifications,
            'activeTab' => $_GET['tab'] ?? 'overview',
        ]);
    }

    public function createEvent(): void
    {
        $user = AuthMiddleware::requireRoles(['organizer', 'admin']);
        try {
            $coverImage = $_POST['cover_image'] ?? null;
            if (!empty($_FILES['cover_file']['tmp_name'])) {
                $coverImage = handle_secure_upload($_FILES['cover_file'], 'events');
            }

            $reqs = [];
            if (!empty($_POST['requirements_text'])) {
                $reqs = preg_split('/\r\n|\r|\n/', (string)$_POST['requirements_text']) ?: [];
            }

            $input = $_POST;
            $input['cover_image'] = $coverImage;
            $input['requirements'] = $reqs;

            $eventId = $this->eventService->createEvent($user, $input);
            Session::setFlash('success', 'Đã tạo sự kiện thành công! Sự kiện đang ở trạng thái [' . ($input['status'] ?? 'Pending') . '].');
            $this->redirect('/organizer/dashboard?tab=events&event_id=' . $eventId);
        } catch (\Throwable $e) {
            Session::setFlash('error', $e->getMessage());
            $this->redirect('/organizer/dashboard?tab=create');
        }
    }

    public function updateEvent(string $id): void
    {
        $user = AuthMiddleware::requireRoles(['organizer', 'admin']);
        $eventId = (int)$id;
        try {
            $coverImage = !empty($_POST['cover_image']) ? trim((string)$_POST['cover_image']) : null;
            if (!empty($_FILES['cover_file']['tmp_name'])) {
                $coverImage = handle_secure_upload($_FILES['cover_file'], 'events');
            }
            $input = $_POST;
            if ($coverImage !== null) {
                $input['cover_image'] = $coverImage;
            }
            $this->eventService->updateEvent($user, $eventId, $input);
            Session::setFlash('success', 'Đã cập nhật thông tin sự kiện.');
        } catch (\Throwable $e) {
            Session::setFlash('error', $e->getMessage());
        }
        $this->redirect('/organizer/dashboard?tab=events&event_id=' . $eventId);
    }

    public function changeEventState(string $id): void
    {
        $user = AuthMiddleware::requireRoles(['organizer', 'admin']);
        $eventId = (int)$id;
        try {
            $newState = (string)($_POST['status'] ?? 'Pending');
            $this->eventService->changeOrganizerEventState($user, $eventId, $newState);
            Session::setFlash('success', 'Đã chuyển trạng thái sự kiện sang [' . $newState . '].');
        } catch (\Throwable $e) {
            Session::setFlash('error', $e->getMessage());
        }
        if (($_POST['return_to'] ?? '') === 'scanner') {
            $this->redirect('/organizer/events/' . $eventId . '/scanner');
        }
        $this->redirect('/organizer/dashboard?tab=events&event_id=' . $eventId);
    }

    public function exportCsv(string $eventId): void
    {
        $user = AuthMiddleware::requireRoles(['organizer', 'admin']);
        $eid = (int)$eventId;
        $event = $this->eventModel->findById($eid);
        if (!$event) {
            http_response_code(404);
            exit;
        }

        if ($user['role_slug'] === 'organizer') {
            $org = $this->orgModel->findByOwnerUserId((int)$user['id']);
            if (!$org || (int)$org['id'] !== (int)$event['organization_id']) {
                http_response_code(403);
                exit;
            }
        }

        $participants = $this->regModel->getByEvent($eid);
        $filter = strtolower(trim((string)($_GET['filter'] ?? 'all')));
        if ($filter === 'attended') {
            $participants = array_values(array_filter(
                $participants,
                static fn(array $p): bool => ($p['status'] ?? '') === 'Attended'
            ));
        }

        $isBloodEvent = (int)($event['is_blood_donation'] ?? 0) === 1;
        $suffix = $filter === 'attended' ? '_da_diem_danh' : '_toan_bo';
        $baseFilename = 'danh_sach_tnv_su_kien_' . $eid . $suffix . '_' . date('Ymd_His');

        $columns = [
            ['label' => 'STT', 'width' => 7, 'align' => 'center'],
            ['label' => 'Mã Đăng Ký', 'width' => 20, 'align' => 'center'],
            ['label' => 'Họ và Tên', 'width' => 26, 'align' => 'left'],
            ['label' => 'Email', 'width' => 28, 'align' => 'left'],
            ['label' => 'Số Điện Thoại', 'width' => 17, 'align' => 'center'],
            ['label' => 'Nhóm Máu', 'width' => 12, 'align' => 'center'],
            ['label' => 'Liên Hệ Khẩn Cấp', 'width' => 22, 'align' => 'left'],
            ['label' => 'Ghi Chú Đăng Ký', 'width' => 30, 'align' => 'left'],
            ['label' => 'Trạng Thái Tham Gia', 'width' => 26, 'align' => 'center'],
            ['label' => 'Thời Điểm Điểm Danh', 'width' => 24, 'align' => 'center'],
            ['label' => 'Hình Thức Điểm Danh', 'width' => 21, 'align' => 'center'],
        ];
        if ($isBloodEvent) {
            $columns[] = ['label' => 'Khung Giờ Hiến Máu', 'width' => 22, 'align' => 'center'];
            $columns[] = ['label' => 'Kết Quả Hiến Máu', 'width' => 22, 'align' => 'center'];
            $columns[] = ['label' => 'Thể Tích (ml)', 'width' => 15, 'align' => 'center'];
        }

        $rows = [];
        foreach ($participants as $idx => $p) {
            $statusVi = match ($p['status'] ?? '') {
                'Attended' => 'Đã tham gia (Có mặt)',
                'Confirmed' => 'Đã đăng ký (Chưa điểm danh)',
                'Absent' => 'Vắng mặt',
                'Waitlisted' => 'Danh sách chờ (Waitlist)',
                'Cancelled' => 'Đã hủy',
                default => (string)($p['status'] ?? ''),
            };
            $methodVi = match ($p['attendance_method'] ?? '') {
                'QR' => 'Quét mã QR',
                'Manual' => 'Điểm danh thủ công',
                default => '',
            };

            $row = [
                (string)($idx + 1),
                (string)$p['registration_code'],
                (string)$p['volunteer_name'],
                (string)$p['volunteer_email'],
                (string)($p['volunteer_phone'] ?? ''),
                (string)($p['blood_type'] ?? ''),
                (string)($p['emergency_contact'] ?? ''),
                (string)($p['motivation_note'] ?? ''),
                $statusVi,
                !empty($p['attended_at']) ? format_datetime((string)$p['attended_at']) : '',
                $methodVi,
            ];

            if ($isBloodEvent) {
                $bloodStatusVi = match ($p['blood_status'] ?? '') {
                    'Completed' => 'Đã hiến máu',
                    'Deferred' => 'Tạm hoãn y tế',
                    'Arrived' => 'Đã đến điểm',
                    'Scheduled' => 'Đã đặt lịch',
                    'Cancelled' => 'Đã hủy',
                    default => 'TNV hỗ trợ điều phối',
                };
                $row[] = (string)($p['time_slot'] ?? '');
                $row[] = $bloodStatusVi;
                $row[] = !empty($p['blood_appointment_id']) ? (string)($p['donation_volume_ml'] ?? '') : '';
            }

            $rows[] = $row;
        }

        // Ưu tiên xuất file Microsoft Excel (.xlsx) định dạng chuẩn (không lỗi #### ngày giờ & không lỗi 9.79E+08 số điện thoại)
        if (class_exists(\ZipArchive::class) && strtolower((string)($_GET['format'] ?? 'xlsx')) !== 'csv') {
            $excelService = new ExcelExportService();
            $scopeText = $filter === 'attended' ? 'Chỉ tình nguyện viên đã điểm danh có mặt' : 'Toàn bộ hồ sơ đăng ký';
            $xlsxBytes = $excelService->buildXlsx(
                'DANH SÁCH TÌNH NGUYỆN VIÊN THAM GIA SỰ KIỆN',
                [
                    'Sự kiện: ' . $event['title'] . '  |  Đơn vị tổ chức: ' . ($event['organization_name'] ?? ''),
                    'Thời gian sự kiện: ' . format_datetime($event['start_time']) . ' → ' . format_datetime($event['end_time']) . '  |  Địa điểm: ' . $event['location'],
                    'Phạm vi xuất: ' . $scopeText . ' (' . count($rows) . ' hồ sơ)  |  Xuất lúc: ' . date('H:i - d/m/Y') . '  |  Nguồn: Góp Gió Volunteer',
                ],
                $columns,
                $rows,
                'Danh sach TNV'
            );

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $baseFilename . '.xlsx"');
            header('Content-Length: ' . strlen($xlsxBytes));
            header('Cache-Control: max-age=0');
            echo $xlsxBytes;
            exit;
        }

        // Dự phòng CSV UTF-8 BOM (chống lỗi số điện thoại và ngày giờ khi mở bằng Excel)
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $baseFilename . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_column($columns, 'label'));
        foreach ($rows as $row) {
            // Thêm tab hoặc giữ nguyên chuỗi văn bản cho SĐT và Thời điểm điểm danh
            if ($row[4] !== '') {
                $row[4] = "\t" . $row[4];
            }
            if ($row[9] !== '') {
                $row[9] = "\t" . $row[9];
            }
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }
}
