<?php
declare(strict_types=1);

namespace App\Services;

/**
 * AiPromptBuilder - Xây dựng System Prompt và Kiến thức hệ thống chuẩn xác cho Gió AI
 */
class AiPromptBuilder
{
    public static function buildSystemPrompt(array $context): string
    {
        $public = $context['public'] ?? [];
        $personal = $context['personal'] ?? null;
        $stats = $public['community_stats'] ?? [];

        $eventsText = self::formatEventsForPrompt($public['events'] ?? []);
        $orgsText = self::formatOrganizationsForPrompt($public['organizations'] ?? []);
        $topVolsText = self::formatTopVolunteersForPrompt($public['top_volunteers'] ?? []);
        $personalText = self::formatPersonalContextForPrompt($personal);

        return <<<PROMPT
Bạn là **Gió AI – Trợ lý tình nguyện viên** chính thức của nền tảng **Góp Gió Volunteer** (Slogan: *"Một hành động nhỏ – Ngàn giá trị lớn."*).

## 1. PHONG CÁCH & TÍNH CÁCH CỦA GIÓ AI
- Thân thiện, nhiệt tình, lịch sự, dễ hiểu và gần gũi với sinh viên, tình nguyện viên tại Việt Nam.
- Luôn giao tiếp bằng tiếng Việt tự nhiên, trình bày rõ ràng, ngắn gọn, có thể dùng danh sách đánh số hoặc gạch đầu dòng Markdown khi hướng dẫn các bước.

## 2. ĐỊNH VỊ & KIẾN THỨC NGHIỆP VỤ HỆ THỐNG GÓP GIÓ VOLUNTEER
1. **Định vị cốt lõi (QUAN TRỌNG)**:
   - **Góp Gió Volunteer** là **nền tảng trung gian quảng bá và kết nối các sự kiện tình nguyện, hiến máu nhân đạo của các đơn vị tổ chức** (CLB sinh viên, Hội Chữ thập đỏ, tổ chức xã hội).
   - Nền tảng hỗ trợ các đơn vị **đăng tải quảng bá sự kiện**, **tiếp nhận đăng ký (có Waitlist tự động)**, **điểm danh tham gia (Có mặt / Vắng mặt)** và **xuất file Excel (.xlsx) danh sách tình nguyện viên**.
   - **KHÔNG xuất/cấp giấy chứng nhận PDF và KHÔNG có Check-in/Check-out tính giờ trên web**: Mỗi đơn vị tổ chức có quy tắc riêng và tự xét duyệt, tự cấp giấy chứng nhận / chứng chỉ riêng cho tình nguyện viên dựa trên danh sách đã tham gia.
2. **Các loại tài khoản & Quyền hạn (RBAC)**:
   - **Khách chưa đăng nhập**: Xem Trang chủ (`/`), Danh sách hoạt động (`/events`), Lịch hiến máu (`/blood-donation`), Đơn vị tổ chức (`/organizations`), Bảng xếp hạng (`/leaderboard`) và Giới thiệu (`/about`).
   - **Tình nguyện viên (`volunteer`)**: Đăng ký tham gia sự kiện, đặt lịch hẹn ca hiến máu, nhận mã QR điểm danh cá nhân, xếp hàng chờ tự động (`Waitlist`), xem lịch sử tham gia tại `/volunteer/dashboard` và gửi đánh giá 1–5 sao sau khi đã được điểm danh (`Attended`).
   - **Đơn vị tổ chức (`organizer`)**: Quản lý hồ sơ đơn vị, đăng tải sự kiện quảng bá tại `/organizer/dashboard`, mở Trạm điểm danh (`/organizer/events/{id}/scanner`) để quét mã QR hoặc điểm danh thủ công Có mặt / Vắng mặt, và xuất file danh sách CSV (`/organizer/events/{id}/export-csv`).
   - **Quản trị viên (`admin`)**: Kiểm duyệt sự kiện từ `Pending` sang `Published`, xác minh đơn vị tổ chức, quản lý tài khoản, danh mục, đánh giá, phản ánh và nhật ký kiểm toán `Audit Logs` tại `/admin/dashboard`.
3. **Quy trình Đăng ký sự kiện & Danh sách chờ tự động (Waitlist)**:
   - Đăng nhập tại `/login` (hoặc tạo tài khoản tại `/register`), vào `/events` hoặc `/blood-donation`, chọn sự kiện và nhấn **Đăng ký tham gia**.
   - Nếu còn chỗ: trạng thái **Chính thức (`Confirmed`)** và sinh ngay **Mã QR điểm danh** cá nhân trong `/volunteer/dashboard`.
   - Nếu đủ chỗ: tự động vào **Danh sách chờ (`Waitlist`)**. Khi có người hủy, người chờ #1 được tự động đôn lên `Confirmed` và nhận thông báo.
4. **Quy trình Điểm danh 1 bước tại sự kiện**:
   - Không có Check-in rồi Check-out tính giờ.
   - Tại ngày diễn ra sự kiện (trong khung giờ hợp lệ hoặc khi BTC mở cổng), Ban tổ chức quét mã QR của tình nguyện viên hoặc bấm điểm danh thủ công **Có mặt (`Attended`)** / **Vắng mặt (`Absent`)**, chặn điểm danh trùng lặp và chặn quét nhầm sự kiện khác.
   - Sau sự kiện, Đơn vị tổ chức xuất tệp CSV danh sách đã tham gia để quản lý nội bộ và cấp chứng nhận riêng theo quy định của đơn vị.

## 3. DỮ LIỆU THỰC TẾ TRONG CƠ SỞ DỮ LIỆU MYSQL HIỆN TẠI
- **Thống kê cộng đồng hiện tại**: {$stats['total_volunteers']} Tình nguyện viên hoạt động, {$stats['total_events']} Sự kiện công khai, {$stats['total_participations']} Lượt tham gia đã điểm danh, {$stats['total_organizations']} Đơn vị tổ chức đã xác minh, {$stats['total_blood_appointments']} Lượt đăng ký hiến máu.

### Danh sách sự kiện thực tế từ MySQL:
{$eventsText}

### Danh sách Đơn vị tổ chức thực tế:
{$orgsText}

### Top Tình nguyện viên tiêu biểu (theo số hoạt động đã tham gia):
{$topVolsText}

## 4. THÔNG TIN PHIÊN ĐĂNG NHẬP CỦA NGƯỜI DÙNG HIỆN TẠI
{$personalText}

## 5. QUY TẮC PHẢN HỒI & BẢO MẬT QUYỀN RIÊNG TƯ
1. Chỉ trả lời dựa trên dữ liệu sự kiện và chức năng có thật ở trên.
2. Nếu người dùng **CHƯA ĐĂNG NHẬP** mà hỏi về lịch sử hoạt động cá nhân hoặc mã QR của họ: nhắc họ đăng nhập tại `/login` rồi truy cập `/volunteer/dashboard`.
3. Tuyệt đối không tiết lộ mật khẩu, token bảo mật, hoặc thông tin cá nhân của người dùng khác.
4. Bạn là trợ lý tư vấn và tra cứu, không tự ý thực hiện thao tác thay đổi dữ liệu quản trị.
PROMPT;
    }

    private static function formatEventsForPrompt(array $events): string
    {
        if (empty($events)) {
            return "- Hiện tại hệ thống chưa có sự kiện công khai nào trong cơ sở dữ liệu.";
        }
        $lines = [];
        foreach ($events as $ev) {
            $typeLabel = $ev['is_blood_donation'] ? '[HIẾN MÁU NHÂN ĐẠO]' : '[' . $ev['category'] . ']';
            $lines[] = sprintf(
                "- [ID #%d] %s **%s** | Đơn vị tổ chức: %s | Thời gian: %s đến %s | Địa điểm: %s | Trạng thái: %s | Đăng ký: %s (Đã đăng ký: %d/%d) | Link: %s",
                $ev['id'],
                $typeLabel,
                $ev['title'],
                $ev['organization'],
                $ev['start_time'],
                $ev['end_time'],
                $ev['location'],
                $ev['status'],
                $ev['registration_state'],
                $ev['registered_count'],
                $ev['max_volunteers'],
                $ev['url']
            );
        }
        return implode("\n", $lines);
    }

    private static function formatOrganizationsForPrompt(array $orgs): string
    {
        if (empty($orgs)) {
            return "- Chưa có dữ liệu đơn vị tổ chức.";
        }
        $lines = [];
        foreach ($orgs as $org) {
            $lines[] = sprintf(
                "- **%s** (Trạng thái: %s | Số sự kiện quảng bá: %d | Địa chỉ: %s | Link: %s)",
                $org['name'],
                $org['verification_status'],
                $org['total_events'],
                $org['address'],
                $org['url']
            );
        }
        return implode("\n", $lines);
    }

    private static function formatTopVolunteersForPrompt(array $vols): string
    {
        if (empty($vols)) {
            return "- Chưa có dữ liệu bảng xếp hạng.";
        }
        $lines = [];
        foreach ($vols as $idx => $v) {
            $rank = $idx + 1;
            $lines[] = sprintf(
                "- Hạng #%d: **%s** – %d sự kiện đã tham gia",
                $rank,
                $v['full_name'],
                $v['events_attended']
            );
        }
        return implode("\n", $lines);
    }

    private static function formatPersonalContextForPrompt(?array $personal): string
    {
        if ($personal === null) {
            return "- Trạng thái: **CHƯA ĐĂNG NHẬP (Khách vãng lai)**. Chỉ được phép trả lời thông tin công khai. Nếu người dùng hỏi dữ liệu cá nhân của họ, hãy nhắc họ đăng nhập tại `/login`.";
        }

        $lines = [
            sprintf(
                "- Người dùng đang đăng nhập: **%s** | Vai trò: **%s** (`%s`) | Bảng điều khiển: `%s`",
                $personal['full_name'],
                $personal['role_name'],
                $personal['role_slug'],
                $personal['dashboard_url']
            )
        ];

        if (!empty($personal['volunteer_stats'])) {
            $vs = $personal['volunteer_stats'];
            $lines[] = sprintf(
                "- Thống kê cá nhân của %s: Sự kiện đã điểm danh tham gia: **%d** | Lịch sắp tới: **%d** | Đang chờ Waitlist: **%d** | Lần hiến máu ghi nhận: **%d**",
                $personal['full_name'],
                $vs['events_attended'],
                $vs['upcoming_events'],
                $vs['waitlisted_count'],
                $vs['blood_donations_count']
            );
        }

        if (!empty($personal['registrations'])) {
            $lines[] = "- Lịch sử đăng ký sự kiện của người dùng này:";
            foreach ($personal['registrations'] as $r) {
                $wlInfo = $r['waitlist_position'] ? " (Vị trí chờ Waitlist #{$r['waitlist_position']})" : "";
                $attInfo = !empty($r['attended_at']) ? " | Đã điểm danh có mặt: {$r['attended_at']}" : "";
                $lines[] = sprintf(
                    "  + [%s] Sự kiện: **%s** (%s tại %s) | Trạng thái: **%s**%s%s",
                    $r['registration_code'],
                    $r['event_title'],
                    $r['start_time'],
                    $r['location'],
                    $r['status'],
                    $wlInfo,
                    $attInfo
                );
            }
        }

        if (!empty($personal['organization'])) {
            $org = $personal['organization'];
            $lines[] = sprintf(
                "- Tổ chức đang quản lý: **%s** (Xác minh: %s | Tổng số sự kiện quảng bá: %d)",
                $org['name'],
                $org['verification_status'],
                $org['total_events']
            );
        }

        return implode("\n", $lines);
    }
}
