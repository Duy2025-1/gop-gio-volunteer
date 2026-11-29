# GÓP GIÓ VOLUNTEER

**Nền tảng Quảng bá Sự kiện Tình nguyện & Hiến máu Nhân đạo tích hợp Trợ lý Gió AI**  
*Thông điệp: "Một hành động nhỏ – Ngàn giá trị lớn."*

---

## 1. Giới thiệu & Định vị hệ thống

**Góp Gió Volunteer** là nền tảng trung gian giúp các **Câu lạc bộ sinh viên, Hội Chữ thập đỏ và Đơn vị tổ chức** quảng bá các chương trình thiện nguyện, bảo vệ môi trường, giáo dục cộng đồng và lịch hiến máu nhân đạo tới tình nguyện viên.

> **Nguyên tắc vận hành:** Góp Gió Volunteer tập trung hỗ trợ **quảng bá sự kiện, tiếp nhận đăng ký (kèm danh sách chờ tự động), điểm danh tham gia tại hiện trường và xuất tệp danh sách Excel (`.xlsx`)**. Quy tắc tham gia chi tiết và việc xét cấp giấy chứng nhận/chứng chỉ (nếu có) do từng **Đơn vị tổ chức** tự thực hiện theo quy chế riêng của đơn vị.

---

## 2. Chức năng chính

- **Quảng bá & Tra cứu sự kiện:** Lọc đa tiêu chí (từ khóa, lĩnh vực, khu vực, ngày diễn ra, trạng thái tự động theo thời gian thực *Đang mở đăng ký / Hết hạn đăng ký / Đã kết thúc*), xem hồ sơ đơn vị tổ chức, lịch hiến máu và bảng ghi nhận tình nguyện viên tích cực.
- **Đăng ký tham gia & Hàng chờ tự động (`Waitlist`):** Chống đăng ký trùng lặp; sinh mã **QR cá nhân** ngay khi xác nhận (`Confirmed`); tự động xếp hàng chờ khi đủ chỉ tiêu và tự động đôn người chờ #1 lên chính thức trong `PDO Transaction` khi có người hủy.
- **Điểm danh tham gia 1 bước bằng QR Camera liên tục:**
  - Quét mã QR trực tiếp bằng Camera (`html5-qrcode`) hoặc nhập mã / tích thủ công **Có mặt (`Attended`)** / **Vắng mặt (`Absent`)**.
  - Kiểm soát chặt chẽ khung giờ mở cổng điểm danh, quyền sở hữu sự kiện, chống điểm danh trùng và giữ Camera luôn mở khi quét sai/quét đúng để điểm danh liên tục không cần tải lại trang.
- **Xuất danh sách tình nguyện viên chuẩn Excel (`.xlsx`):** Hỗ trợ xuất *Toàn bộ danh sách* hoặc *Chỉ danh sách đã có mặt*, giữ nguyên định dạng văn bản cho số điện thoại, thời điểm điểm danh và tiếng Việt UTF-8.
- **Phân quyền 4 vai trò (RBAC) & 3 Dashboard chuyên biệt:**
  - **Tình nguyện viên (`/volunteer/dashboard`):** Quản lý lịch sắp tới, lấy mã QR điểm danh, theo dõi lịch sử tham gia, số lần hiến máu và gửi đánh giá sau chương trình.
  - **Đơn vị tổ chức (`/organizer/dashboard`):** Đăng tải sự kiện quảng bá, mở Trạm điểm danh (`/organizer/events/{id}/scanner`), cập nhật kết quả tiếp nhận hiến máu và xuất file Excel.
  - **Quản trị viên (`/admin/dashboard`):** Kiểm duyệt sự kiện, xác minh đơn vị tổ chức, quản lý tài khoản, danh mục, xử lý phản ánh/đánh giá, xem biểu đồ thống kê (`Chart.js`) và nhật ký kiểm toán (`Audit Logs`).
- **Trợ lý thông minh Gió AI:** Chatbot tích hợp **Google Gemini API** kết nối dữ liệu MySQL thực tế để tra cứu sự kiện, lịch hiến máu, hướng dẫn sử dụng và xem thông tin cá nhân theo quyền đăng nhập.

---

## 3. Công nghệ & Kiến trúc

| Thành phần | Công nghệ sử dụng |
| :--- | :--- |
| **Backend** | PHP 8.2+ OOP thuần theo kiến trúc **MVC + Service + Repository + Middleware**, PDO Prepared Statements |
| **Frontend** | HTML5, CSS3, JavaScript ES6+, Bootstrap 5.3, Fetch API, Chart.js 4, `html5-qrcode` |
| **Database** | MySQL 8.0 (InnoDB chuẩn hóa 3NF, Foreign Keys, Transactions) + SQLite cho kiểm thử tự động |
| **Thư viện & AI** | Google Gemini API (`gemini-2.5-flash`), `endroid/qr-code`, xuất Excel OOXML (`.xlsx`) thuần PHP (`ZipArchive`) |
| **Môi trường** | Docker & Docker Compose (Nginx 1.25, PHP 8.2-FPM, MySQL 8.0, phpMyAdmin) |

```text
gop-gio/
├── app/
│   ├── Controllers/     # Admin, Attendance, Auth, Chat, Event, Home, Notification, Organization, Organizer, Registration, Volunteer
│   ├── Core/            # Controller, Csrf, Database, Logger, Router, Session, Validator
│   ├── Helpers/         # functions.php (trạng thái sự kiện, format ngày, upload an toàn)
│   ├── Middleware/      # AuthMiddleware (RBAC)
│   ├── Models/          # Attendance, AuditLog, BaseModel, Event, Notification, Organization, Registration, Review, User
│   ├── Repositories/    # EventRepository, RegistrationRepository
│   ├── Services/        # AiChat, AiContext, AiPromptBuilder, Attendance, Auth, Event, ExcelExport, Registration, Statistics
│   └── Views/           # Giao diện theo từng phân hệ + Widget Gió AI
├── config/config.php    # Khởi tạo môi trường, timezone, autoload
├── database/            # schema.sql, seed.sql
├── docker/              # Cấu hình Nginx & PHP-FPM
├── public/              # index.php, CSS, JS, hình ảnh
├── routes/web.php       # Bảng định tuyến trung tâm
├── tests/               # Bộ kiểm thử tự động (24 test cases)
└── docker-compose.yml
```

---

## 4. Thành viên thực hiện

| STT | Thành viên | GitHub | Phụ trách chính |
| :---: | :--- | :--- | :--- |
| **1** | **Cao Mạnh Duy** *(Nhóm trưởng)* | `Duy2025-1` | Core MVC OOP, Router, Bảo mật CSRF/AuditLog, Điểm danh QR Camera, Xuất Excel `.xlsx` & Gió AI Chatbot |
| **2** | **Nguyễn Quốc Hậu** | `NguyenQuocHau2531` | Thiết kế CSDL MySQL, BaseModel, Xác thực RBAC, Thông báo, Đánh giá & Trung tâm Quản trị Admin |
| **3** | **Phan Nguyễn Thom My** | `phanthommy26-cell` | Model/Repository Sự kiện & Tổ chức, Bộ lọc đa tiêu chí, Đăng ký & Waitlist tự động, Bộ kiểm thử tự động |
| **4** | **Đào Phát** | `Sakana0107-phat` | Thiết kế UI/UX, Layout, Trang chủ, Chuyên trang Hiến máu, Bảng xếp hạng, Dashboard Tổ chức & Tình nguyện viên |

---

## 5. Hướng dẫn cài đặt & khởi chạy

### Chạy bằng Docker Compose (Khuyên dùng)
```bash
# 1. Tạo file cấu hình môi trường
cp .env.example .env

# 2. (Tùy chọn) Gắn GEMINI_API_KEY vào file .env để kích hoạt Gió AI qua Gemini API

# 3. Khởi chạy toàn bộ dịch vụ (Nginx, PHP-FPM, MySQL 8.0)
docker compose up -d

# Dừng hệ thống
docker compose down
```
- **Website:** http://localhost:8080
- **phpMyAdmin (tùy chọn):** http://localhost:8082 *(MySQL cổng ngoài `3309`)*

### Chạy kiểm thử tự động
```bash
php tests/run_tests.php
```
Bộ kiểm thử tự động xác minh **24 kịch bản nghiệp vụ & bảo mật** (Đăng ký/Đăng nhập, RBAC, Duyệt sự kiện, Waitlist tự động, Điểm danh QR 1 bước, Chống truy cập chéo tổ chức, Render giao diện và Gió AI Chatbot).

---

## 6. Tài khoản mẫu để trải nghiệm

| Vai trò | Họ tên / Đơn vị | Email | Mật khẩu |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (Admin)** | Trần Quản Trị Hệ Thống | `admin@gopgio.vn` | `Admin@123456` |
| **Đơn vị tổ chức 1** | CLB Sinh Viên Tình Nguyện ĐHQG TP.HCM | `org.dhqg@gopgio.vn` | `Org@123456` |
| **Đơn vị tổ chức 2** | Trung Tâm Kết Nối Hiến Máu Nhân Đạo Sài Gòn | `org.hienmau@gopgio.vn` | `Org@123456` |
| **Đơn vị tổ chức 3** | Mạng Lưới Hành Động Môi Trường Sài Gòn Xanh | `org.xanh@gopgio.vn` | `Org@123456` |
| **Tình nguyện viên 1** | Nguyễn Ngọc Minh Anh | `minhanh.tnv@gopgio.vn` | `Volunteer@123` |
| **Tình nguyện viên 2** | Võ Hoàng Nam | `hoangnam.tnv@gopgio.vn` | `Volunteer@123` |
| **Tình nguyện viên 3** | Đặng Thu Hà | `thuha.tnv@gopgio.vn` | `Volunteer@123` |
| **Tình nguyện viên 4** | Phan Quốc Bảo | `quocbao.tnv@gopgio.vn` | `Volunteer@123` |
| **Tình nguyện viên 5** | Bùi Khánh Linh *(Đang ở danh sách chờ Waitlist)* | `khanhlinh.tnv@gopgio.vn` | `Volunteer@123` |
| **Tình nguyện viên 6** | Hoàng Đức Trọng | `ductrong.tnv@gopgio.vn` | `Volunteer@123` |
