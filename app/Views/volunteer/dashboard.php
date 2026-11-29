<?php
$badge = $stats['badge'];
?>
<div class="gg-page-header py-3">
    <div class="container">
        <div class="row align-items-center g-3">
            <div class="col-md-8 d-flex align-items-center gap-3">
                <img src="<?= e($profile['avatar'] ?: '/assets/images/avatars/user-vol1.jpg') ?>"
                     alt="<?= e($profile['full_name']) ?>"
                     class="rounded-circle object-fit-cover border"
                     width="68" height="68">
                <div>
                    <div class="gg-section-kicker mb-1">Dashboard Tình nguyện viên</div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h1 class="h3 mb-0"><?= e($profile['full_name']) ?></h1>
                        <span class="gg-badge badge-success"><?= e($badge['name']) ?></span>
                        <?php if (!empty($profile['blood_type'])): ?>
                            <span class="gg-badge badge-danger">Nhóm máu <?= e($profile['blood_type']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($stats['blood_donations_count'])): ?>
                            <span class="gg-badge badge-danger">Đã hiến máu <?= (int)$stats['blood_donations_count'] ?> lần</span>
                        <?php endif; ?>
                    </div>
                    <div class="small text-muted">
                        <?= e($profile['email']) ?> &bull; <?= e($profile['phone'] ?: 'Chưa cập nhật SĐT') ?> &bull; <?= e($profile['address'] ?: 'TP. Hồ Chí Minh') ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="/events" class="btn btn-gg-primary btn-sm">Đăng ký hoạt động mới</a>
                <a href="/blood-donation" class="btn btn-gg-outline btn-sm ms-1">Lịch hiến máu</a>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">
    <!-- Dải số liệu cá nhân -->
    <div class="row gg-stats-strip g-0 mb-4 bg-white border px-3" style="border-radius:8px;">
        <div class="col-6 col-lg-3">
            <div class="gg-stats-item">
                <div class="gg-stats-number"><?= (int)$stats['attended_events'] ?></div>
                <div class="gg-stats-label">Hoạt động đã tham gia</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="gg-stats-item">
                <div class="gg-stats-number"><?= (int)$stats['upcoming_events'] ?></div>
                <div class="gg-stats-label">Lịch hoạt động sắp tới</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="gg-stats-item">
                <div class="gg-stats-number"><?= (int)($stats['waitlisted_count'] ?? 0) ?></div>
                <div class="gg-stats-label">Đang trong danh sách chờ</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="gg-stats-item">
                <div class="gg-stats-number"><?= (int)($stats['blood_donations_count'] ?? 0) ?></div>
                <div class="gg-stats-label">Lần hiến máu ghi nhận</div>
            </div>
        </div>
    </div>

    <!-- Thanh điều hướng phân hệ cá nhân -->
    <ul class="nav nav-pills gg-tab-nav mb-4" role="tablist">
        <li class="nav-item">
            <button class="nav-link <?= $activeTab === 'overview' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#v-overview" type="button">
                Lịch sắp tới &amp; Mã QR
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link <?= $activeTab === 'registrations' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#v-registrations" type="button">
                Hồ sơ đăng ký (<?= count($registrations) ?>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link <?= $activeTab === 'attendance' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#v-attendance" type="button">
                Lịch sử điểm danh
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link <?= $activeTab === 'notifications' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#v-notifications" type="button">
                Thông báo
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link <?= $activeTab === 'profile' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#v-profile" type="button">
                Cập nhật hồ sơ
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: LỊCH SẮP TỚI, MÃ QR & THỐNG KÊ THÁNG -->
        <div class="tab-pane fade <?= $activeTab === 'overview' ? 'show active' : '' ?>" id="v-overview">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="gg-card p-4">
                        <h2 class="h4 mb-3">Hoạt động sắp tham gia &amp; Mã QR điểm danh</h2>
                        <?php if (empty($upcomingRegistrations)): ?>
                            <div class="gg-empty-state py-4">
                                <p class="small text-muted mb-2">Bạn hiện chưa có lịch hoạt động nào sắp diễn ra.</p>
                                <a href="/events" class="btn btn-gg-outline btn-sm">Tìm hoạt động phù hợp</a>
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($upcomingRegistrations as $up): ?>
                                    <div class="p-3 border d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3" style="background-color:#F7F9F7;border-radius:6px;">
                                        <div>
                                            <div class="d-flex align-items-center gap-2 mb-1">
                                                <?= status_badge_registration($up['status']) ?>
                                                <span class="small text-muted">Mã hồ sơ: <code><?= e($up['registration_code']) ?></code></span>
                                            </div>
                                            <h3 class="h5 mb-1">
                                                <a href="/events/<?= (int)$up['event_id'] ?>" class="text-dark text-decoration-none"><?= e($up['event_title']) ?></a>
                                            </h3>
                                            <div class="small text-muted">
                                                Đơn vị: <strong><?= e($up['organization_name']) ?></strong> &bull; Thời gian: <?= format_datetime($up['start_time']) ?>
                                            </div>
                                            <div class="small text-muted">
                                                Địa điểm: <?= e($up['location']) ?>
                                            </div>
                                            <?php if (!empty($up['time_slot'])): ?>
                                                <div class="small text-danger fw-medium mt-1">
                                                    Khung giờ hiến máu: <?= e($up['time_slot']) ?> (Mã hẹn: <?= e($up['appointment_code']) ?>)
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($up['status'] === 'Confirmed'): ?>
                                            <div class="text-center bg-white p-2 rounded border flex-shrink-0">
                                                <img src="/registrations/<?= (int)$up['id'] ?>/qr.svg" alt="Mã QR Điểm danh" width="104" height="104">
                                                <div class="text-muted mt-1" style="font-size:0.7rem;">Xuất trình để điểm danh có mặt</div>
                                            </div>
                                        <?php else: ?>
                                            <span class="gg-badge badge-info">Thứ tự chờ #<?= (int)$up['waitlist_position'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Biểu đồ số hoạt động đã tham gia theo tháng -->
                <div class="col-lg-5">
                    <div class="gg-card p-4 h-100">
                        <h2 class="h4 mb-3">Thống kê hoạt động đã tham gia theo tháng</h2>
                        <canvas id="volunteerEventsChart" height="210"></canvas>
                        <div class="mt-3 p-3 border small" style="background-color:#F7F9F7;border-radius:6px;">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="fw-semibold text-dark">Mức gắn kết: <?= e($badge['name']) ?></span>
                                <span class="fw-bold" style="color:#15803D;"><?= (int)$stats['attended_events'] ?> / <?= (int)$badge['next'] ?> sự kiện</span>
                            </div>
                            <div class="gg-progress">
                                <div class="gg-progress-bar" style="width: <?= min(100, round(((int)$stats['attended_events'] / max(1, (int)$badge['next'])) * 100)) ?>%;"></div>
                            </div>
                            <div class="text-muted mt-2" style="font-size:0.76rem;line-height:1.5;">
                                <strong>Lưu ý:</strong> Giấy chứng nhận hoặc xác nhận tham gia (nếu có) sẽ do từng <strong>Đơn vị tổ chức</strong> tự xét và cấp riêng theo quy định của sự kiện.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: HỒ SƠ ĐĂNG KÝ -->
        <div class="tab-pane fade <?= $activeTab === 'registrations' ? 'show active' : '' ?>" id="v-registrations">
            <div class="gg-card overflow-hidden">
                <div class="p-3 border-bottom" style="background-color:#F7F9F7;">
                    <h2 class="h4 mb-0">Lịch sử đăng ký tham gia hoạt động</h2>
                </div>
                <div class="table-responsive">
                    <table class="table gg-table align-middle small mb-0">
                        <thead>
                            <tr>
                                <th>Mã đăng ký</th>
                                <th>Chương trình &amp; Đơn vị tổ chức</th>
                                <th>Thời gian bắt đầu</th>
                                <th>Trạng thái</th>
                                <th>Điểm danh</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($registrations as $r): ?>
                                <tr>
                                    <td><code><?= e($r['registration_code']) ?></code></td>
                                    <td>
                                        <a href="/events/<?= (int)$r['event_id'] ?>" class="fw-semibold text-dark text-decoration-none"><?= e($r['event_title']) ?></a>
                                        <div class="text-muted"><?= e($r['organization_name']) ?></div>
                                    </td>
                                    <td><?= format_datetime($r['start_time']) ?></td>
                                    <td><?= status_badge_registration($r['status']) ?></td>
                                    <td>
                                        <?php if (!empty($r['attended_at'])): ?>
                                            <span class="text-success fw-medium">Có mặt (<?= format_datetime($r['attended_at']) ?>)</span>
                                        <?php elseif ($r['status'] === 'Absent'): ?>
                                            <span class="text-danger">Vắng mặt</span>
                                        <?php else: ?>
                                            <span class="text-muted">Chưa điểm danh</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php $regEventEnded = is_event_ended(['status' => $r['event_status'] ?? '', 'end_time' => $r['end_time'] ?? '']); ?>
                                        <?php if (!$regEventEnded && in_array($r['status'], ['Confirmed', 'Waitlisted', 'Pending'], true)): ?>
                                            <form action="/registrations/<?= (int)$r['id'] ?>/cancel" method="POST" class="d-inline"
                                                  data-confirm="Bạn có chắc chắn muốn hủy đăng ký hoạt động này?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2">Hủy đăng ký</button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="/events/<?= (int)$r['event_id'] ?>" class="btn btn-gg-ghost btn-sm py-1 px-2">Xem</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 3: LỊCH SỬ ĐIỂM DANH -->
        <div class="tab-pane fade <?= $activeTab === 'attendance' ? 'show active' : '' ?>" id="v-attendance">
            <div class="gg-card overflow-hidden">
                <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color:#F7F9F7;">
                    <h2 class="h4 mb-0">Lịch sử điểm danh tham gia sự kiện</h2>
                    <span class="small text-muted">Chứng nhận (nếu có) do Đơn vị tổ chức cấp trực tiếp theo quy chế riêng</span>
                </div>
                <?php if (empty($attendanceHistory)): ?>
                    <div class="gg-empty-state border-0">Chưa có bản ghi điểm danh nào.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table gg-table align-middle small mb-0">
                            <thead>
                                <tr>
                                    <th>Hoạt động &amp; Đơn vị</th>
                                    <th>Thời điểm điểm danh</th>
                                    <th>Hình thức</th>
                                    <th>Ghi nhận</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendanceHistory as $att): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= e($att['event_title']) ?></div>
                                            <div class="text-muted"><?= e($att['organization_name']) ?></div>
                                        </td>
                                        <td><?= format_datetime($att['attended_at']) ?></td>
                                        <td>
                                            <span class="gg-badge badge-neutral">
                                                <?= ($att['attendance_method'] ?? '') === 'Manual' ? 'Thủ công' : 'Quét QR' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="gg-badge badge-success">Đã có mặt</span>
                                            <?php if ((int)($att['is_blood_donation'] ?? 0) === 1 && ($att['blood_status'] ?? '') === 'Completed'): ?>
                                                <span class="gg-badge badge-danger ms-1">Hiến máu <?= (int)($att['donation_volume_ml'] ?: 350) ?>ml</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB 4: THÔNG BÁO -->
        <div class="tab-pane fade <?= $activeTab === 'notifications' ? 'show active' : '' ?>" id="v-notifications">
            <div class="gg-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h4 mb-0">Thông báo của bạn</h2>
                    <form action="/notifications/read-all" method="POST">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-gg-outline btn-sm">Đánh dấu tất cả đã đọc</button>
                    </form>
                </div>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($notifications as $n): ?>
                        <div class="p-3 border d-flex justify-content-between align-items-center"
                             style="border-radius:6px;background-color:<?= (int)$n['is_read'] === 0 ? '#F7F9F7' : '#FFFFFF' ?>;">
                            <div>
                                <div class="fw-semibold small text-dark"><?= e($n['title']) ?></div>
                                <div class="small text-muted"><?= e($n['message']) ?></div>
                                <div class="text-muted mt-1" style="font-size:0.74rem;"><?= format_datetime($n['created_at']) ?></div>
                            </div>
                            <form action="/notifications/<?= (int)$n['id'] ?>/delete" method="POST">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-gg-ghost btn-sm text-danger">Xóa</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- TAB 5: CẬP NHẬT HỒ SƠ & MẬT KHẨU -->
        <div class="tab-pane fade <?= $activeTab === 'profile' ? 'show active' : '' ?>" id="v-profile">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="gg-card p-4">
                        <h2 class="h4 mb-3">Thông tin cá nhân</h2>
                        <form action="/profile/update" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Họ và tên *</label>
                                    <input type="text" name="full_name" class="form-control form-control-sm" value="<?= e($profile['full_name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Số điện thoại</label>
                                    <input type="text" name="phone" class="form-control form-control-sm" value="<?= e($profile['phone'] ?? '') ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Ngày sinh</label>
                                    <input type="date" name="birth_date" class="form-control form-control-sm" value="<?= e($profile['birth_date'] ?? '') ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Giới tính</label>
                                    <select name="gender" class="form-select form-select-sm">
                                        <option value="Male" <?= ($profile['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Nam</option>
                                        <option value="Female" <?= ($profile['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Nữ</option>
                                        <option value="Other" <?= ($profile['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Khác</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Nhóm máu</label>
                                    <input type="text" name="blood_type" class="form-control form-control-sm" value="<?= e($profile['blood_type'] ?? '') ?>" placeholder="O+, A+, B+...">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Địa chỉ liên hệ</label>
                                    <input type="text" name="address" class="form-control form-control-sm" value="<?= e($profile['address'] ?? '') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Ảnh đại diện mới (JPG/PNG/WEBP)</label>
                                    <input type="file" name="avatar_file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Kỹ năng &amp; giới thiệu bản thân</label>
                                    <textarea name="bio" class="form-control form-control-sm" rows="2"><?= e($profile['bio'] ?? '') ?></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-gg-primary btn-sm px-4">Lưu thông tin hồ sơ</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="gg-card p-4">
                        <h2 class="h4 mb-3">Thay đổi mật khẩu</h2>
                        <form action="/profile/password" method="POST">
                            <?= csrf_field() ?>
                            <div class="mb-2">
                                <label class="form-label">Mật khẩu hiện tại</label>
                                <input type="password" name="current_password" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Mật khẩu mới</label>
                                <input type="password" name="new_password" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Xác nhận mật khẩu mới</label>
                                <input type="password" name="password_confirmation" class="form-control form-control-sm" required>
                            </div>
                            <button type="submit" class="btn btn-gg-outline btn-sm w-100">Cập nhật mật khẩu</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js for Monthly Attended Events -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('volunteerEventsChart');
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($stats['chart_labels'], JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{
                    label: 'Số hoạt động đã tham gia',
                    data: <?= json_encode($stats['chart_values']) ?>,
                    backgroundColor: '#15803D',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    }
});
</script>
