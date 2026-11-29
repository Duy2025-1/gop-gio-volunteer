<div class="gg-page-header py-3">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="gg-section-kicker mb-1">TRẠM ĐIỂM DANH THAM GIA &amp; XUẤT DANH SÁCH TNV</div>
                <h1 class="h3 mb-1"><?= e($event['title']) ?></h1>
                <div class="small text-muted">
                    Thời gian sự kiện: <?= format_datetime($event['start_time']) ?> &rarr; <?= format_datetime($event['end_time']) ?>
                    &bull; Địa điểm: <strong><?= e($event['location']) ?></strong>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="/organizer/events/<?= (int)$event['id'] ?>/export-csv?filter=attended" class="btn btn-gg-primary btn-sm">
                    Xuất DS đã có mặt (Excel)
                </a>
                <a href="/organizer/events/<?= (int)$event['id'] ?>/export-csv" class="btn btn-gg-outline btn-sm">
                    Xuất toàn bộ DS (Excel)
                </a>
                <a href="/organizer/dashboard?tab=events&event_id=<?= (int)$event['id'] ?>" class="btn btn-gg-ghost btn-sm">
                    &larr; Quay lại Bảng điều hành
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">
    <!-- Thông báo định vị vai trò nền tảng & tóm tắt số liệu điểm danh -->
    <div class="alert alert-light border small mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color:#F7F9F7;">
        <div>
            <strong style="color:#15803D;">Lưu ý nghiệp vụ:</strong>
            Góp Gió Volunteer chỉ hỗ trợ <strong>quảng bá sự kiện, điểm danh có mặt/vắng mặt và xuất tệp Excel (.xlsx) danh sách tình nguyện viên</strong>.
            Đơn vị tổ chức tự sử dụng danh sách đã xuất để xét quyền lợi và cấp giấy chứng nhận/chứng chỉ theo quy chế riêng của đơn vị.
        </div>
        <div class="d-flex flex-wrap gap-2">
            <span class="gg-badge badge-success">Có mặt: <span id="summaryAttendedCount"><?= (int)($summary['attended'] ?? 0) ?></span></span>
            <span class="gg-badge badge-warning">Chưa điểm danh: <span id="summaryPendingCount"><?= (int)($summary['pending_attendance'] ?? 0) ?></span></span>
            <span class="gg-badge badge-danger">Vắng mặt: <span id="summaryAbsentCount"><?= (int)($summary['absent'] ?? 0) ?></span></span>
            <?php if ((int)($summary['waitlisted'] ?? 0) > 0): ?>
                <span class="gg-badge badge-info">Danh sách chờ: <?= (int)$summary['waitlisted'] ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- Cột trái: Camera quét mã QR & ô nhập mã trực tiếp -->
        <div class="col-lg-5">
            <div class="gg-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h4 mb-0">Điểm danh QR tại hiện trường</h2>
                    <span class="gg-badge <?= !empty($attendanceWindow['is_open']) ? 'badge-success' : 'badge-warning' ?>">
                        <?= !empty($attendanceWindow['is_open']) ? 'Cổng điểm danh đang mở' : 'Cổng điểm danh đang đóng' ?>
                    </span>
                </div>

                <?php if (!empty($attendanceWindow)): ?>
                    <div class="alert <?= $attendanceWindow['is_open'] ? 'alert-success' : 'alert-warning' ?> small py-2 px-3 mb-3">
                        <div class="fw-semibold mb-1">
                            <?= $attendanceWindow['is_open'] ? 'Cổng điểm danh sự kiện đang hoạt động' : 'Cổng điểm danh hiện chưa mở' ?>
                        </div>
                        <div><?= e($attendanceWindow['message']) ?></div>
                        <?php if (!$attendanceWindow['is_open'] && in_array($event['status'], ['Published', 'Approved'], true)): ?>
                            <form action="/organizer/events/<?= (int)$event['id'] ?>/state" method="POST" class="mt-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="Ongoing">
                                <input type="hidden" name="return_to" value="scanner">
                                <button type="submit" class="btn btn-gg-primary btn-sm py-1 px-2">
                                    Mở cổng điểm danh ngay (Đang diễn ra)
                                </button>
                            </form>
                        <?php elseif ($event['status'] === 'Ongoing'): ?>
                            <form action="/organizer/events/<?= (int)$event['id'] ?>/state" method="POST" class="mt-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="Published">
                                <input type="hidden" name="return_to" value="scanner">
                                <button type="submit" class="btn btn-outline-secondary btn-sm py-1 px-2">
                                    Đóng mở khóa thủ công (Quay về theo lịch)
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Khung hiển thị camera -->
                <div id="qrReaderBox" class="border mb-2 overflow-hidden text-center p-3 position-relative"
                     style="min-height:230px;background-color:#F7F9F7;border-radius:6px;transition:border-color 0.25s ease, box-shadow 0.25s ease;">
                    <div id="qr-reader" style="width:100%;"></div>
                    <div id="qrCameraPlaceholder" class="py-4 text-muted small">
                        <div class="mb-2 fw-semibold text-dark">Chưa bật camera quét mã QR</div>
                        Nhấn nút <strong>“Bật Camera Điểm Danh QR”</strong> bên dưới để quét mã của tình nguyện viên khi đến tham gia sự kiện.
                    </div>
                </div>

                <!-- Trạng thái hoạt động liên tục của Camera -->
                <div id="qrCameraLiveStatus" class="d-none small px-2 py-1 mb-3 rounded border"
                     style="background-color:#F0FDF4;border-color:#BBF7D0 !important;color:#15803D;">
                    <div class="d-flex align-items-center gap-2">
                        <span id="qrCameraStatusDot" class="rounded-circle flex-shrink-0" style="width:8px;height:8px;background:#16A34A;display:inline-block;"></span>
                        <span id="qrCameraStatusText">Camera đang hoạt động — Đưa mã QR vào khung để quét liên tục.</span>
                    </div>
                </div>

                <div class="d-flex gap-2 mb-3">
                    <button type="button" id="btnStartCamera" class="btn btn-gg-primary btn-sm flex-grow-1">
                        Bật Camera Điểm Danh QR
                    </button>
                    <button type="button" id="btnStopCamera" class="btn btn-gg-ghost btn-sm d-none flex-grow-1">
                        Tắt Camera
                    </button>
                </div>

                <!-- Thông báo kết quả quét trực tiếp -->
                <div id="scanResultAlert" class="alert d-none small mb-3"></div>

                <!-- Nhập mã QR Token trực tiếp -->
                <form action="/api/attendance/scan" method="POST" id="manualTokenForm" class="pt-3 border-top">
                    <?= csrf_field() ?>
                    <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                    <label class="form-label mb-1">Quét bằng máy đọc mã vạch hoặc dán mã QR Token:</label>
                    <div class="input-group input-group-sm mb-2">
                        <input type="text" name="qr_token" id="qrTokenInput" class="form-control" placeholder="Nhập chuỗi ggqr_..." required>
                        <button type="submit" class="btn btn-gg-primary">Điểm danh có mặt</button>
                    </div>
                    <div class="text-muted" style="font-size:0.75rem;">
                        Hệ thống tự động kiểm tra đúng sự kiện, đúng khung giờ và chặn điểm danh trùng lặp 2 lần.
                    </div>
                </form>
            </div>
        </div>

        <!-- Cột phải: Danh sách tình nguyện viên & điểm danh tham gia -->
        <div class="col-lg-7">
            <div class="gg-card overflow-hidden">
                <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color:#F7F9F7;">
                    <h2 class="h4 mb-0">Danh sách tình nguyện viên &amp; Điểm danh (<?= count($participants) ?>)</h2>
                    <input type="text" id="filterParticipantInput" class="form-control form-control-sm" style="max-width:230px;"
                           placeholder="Lọc theo tên, SĐT, mã hồ sơ..." onkeyup="filterParticipantsTable()">
                </div>

                <div class="table-responsive">
                    <table class="table gg-table align-middle small mb-0" id="participantsTable">
                        <thead>
                            <tr>
                                <th>Tình nguyện viên</th>
                                <th>Mã QR Token</th>
                                <th>Trạng thái điểm danh</th>
                                <th class="text-end">Thao tác tại bàn BTC</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($participants as $p): ?>
                                <tr data-registration-id="<?= (int)$p['id'] ?>" data-status="<?= e($p['status']) ?>">
                                    <td>
                                        <div class="fw-semibold text-dark"><?= e($p['volunteer_name']) ?></div>
                                        <div class="text-muted" style="font-size:0.75rem;"><?= e($p['registration_code']) ?> &bull; <?= e($p['volunteer_phone']) ?></div>
                                        <div class="mt-1 js-reg-status"><?= status_badge_registration($p['status']) ?></div>
                                        <?php if (!empty($p['time_slot'])): ?>
                                            <?php
                                            $bldBadgeCls = match ($p['blood_status'] ?? 'Scheduled') {
                                                'Completed' => 'badge-success',
                                                'Deferred', 'Cancelled' => 'badge-warning',
                                                default => 'badge-danger',
                                            };
                                            $bldStatusLabel = match ($p['blood_status'] ?? 'Scheduled') {
                                                'Completed' => 'Đã hiến máu ' . (int)($p['donation_volume_ml'] ?: 350) . 'ml',
                                                'Deferred' => 'Tạm hoãn y tế',
                                                'Arrived' => 'Đã đến điểm hiến',
                                                'Cancelled' => 'Đã hủy',
                                                default => 'Đã đặt lịch',
                                            };
                                            ?>
                                            <div class="mt-1">
                                                <span class="gg-badge <?= $bldBadgeCls ?>"><?= e($p['time_slot']) ?> &bull; <?= e($bldStatusLabel) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <code class="d-inline-block text-truncate" style="max-width:110px;" title="<?= e($p['qr_token']) ?>"><?= e($p['qr_token']) ?></code>
                                        <div class="js-qr-hint">
                                            <?php if ($p['status'] === 'Confirmed' && empty($p['attended_at'])): ?>
                                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:0.74rem;color:#15803D;"
                                                        onclick="document.getElementById('qrTokenInput').value='<?= e($p['qr_token']) ?>';GopGioApp.showToast('Đã điền mã QR của <?= e($p['volunteer_name']) ?> vào ô điểm danh.','info');">
                                                    Điền mã vào ô quét
                                                </button>
                                            <?php elseif ($p['status'] === 'Attended'): ?>
                                                <span class="text-success" style="font-size:0.72rem;">Đã điểm danh xong</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="js-att-cell">
                                        <?php if ($p['status'] === 'Attended' && !empty($p['attended_at'])): ?>
                                            <div class="fw-semibold text-success">Đã có mặt</div>
                                            <div class="text-muted" style="font-size:0.75rem;">
                                                <?= format_datetime($p['attended_at']) ?> (<?= ($p['attendance_method'] ?? '') === 'Manual' ? 'Thủ công' : 'QR' ?>)
                                            </div>
                                        <?php elseif ($p['status'] === 'Absent'): ?>
                                            <span class="text-danger fw-semibold">Vắng mặt</span>
                                        <?php elseif ($p['status'] === 'Waitlisted'): ?>
                                            <span class="text-primary">Chờ chỗ (#<?= (int)$p['waitlist_position'] ?>)</span>
                                        <?php elseif ($p['status'] === 'Cancelled'): ?>
                                            <span class="text-muted">Đã hủy đăng ký</span>
                                        <?php else: ?>
                                            <span class="text-muted">Chưa điểm danh</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end js-action-cell">
                                        <div class="js-primary-action">
                                            <?php if ($p['status'] === 'Confirmed' && empty($p['attended_at'])): ?>
                                                <div class="d-inline-flex gap-1 justify-content-end flex-wrap">
                                                    <form action="/api/attendance/scan" method="POST" class="d-inline">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                                                        <input type="hidden" name="registration_id" value="<?= (int)$p['id'] ?>">
                                                        <input type="hidden" name="notes" value="Điểm danh có mặt thủ công bởi BTC">
                                                        <button type="submit" class="btn btn-gg-primary btn-sm py-1 px-2 text-nowrap">
                                                            Có mặt
                                                        </button>
                                                    </form>
                                                    <form action="/attendance/mark-absent" method="POST" class="d-inline"
                                                          onsubmit="return confirm('Xác nhận đánh dấu Vắng mặt cho tình nguyện viên <?= e($p['volunteer_name']) ?>?');">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                                                        <input type="hidden" name="registration_id" value="<?= (int)$p['id'] ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2 text-nowrap">
                                                            Vắng mặt
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php elseif ($p['status'] === 'Attended'): ?>
                                                <span class="gg-badge badge-success">Đã xác nhận tham gia</span>
                                            <?php elseif ($p['status'] === 'Absent'): ?>
                                                <form action="/api/attendance/scan" method="POST" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                                                    <input type="hidden" name="registration_id" value="<?= (int)$p['id'] ?>">
                                                    <input type="hidden" name="notes" value="Điểm danh bổ sung (đến muộn)">
                                                    <button type="submit" class="btn btn-outline-success btn-sm py-1 px-2 text-nowrap" style="font-size:0.75rem;">
                                                        Điểm danh bù
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>

                                        <?php if (!empty($p['blood_appointment_id']) && ($p['blood_status'] ?? '') !== 'Completed'): ?>
                                            <form action="/attendance/blood/update" method="POST" class="mt-1 d-inline-flex gap-1 align-items-center justify-content-end flex-wrap">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="appointment_id" value="<?= (int)$p['blood_appointment_id'] ?>">
                                                <select name="donation_volume_ml" class="form-select form-select-sm py-0" style="width:76px;font-size:0.72rem;">
                                                    <option value="250" <?= (int)($p['donation_volume_ml'] ?? 350) === 250 ? 'selected' : '' ?>>250ml</option>
                                                    <option value="350" <?= (int)($p['donation_volume_ml'] ?? 350) === 350 ? 'selected' : '' ?>>350ml</option>
                                                    <option value="450" <?= (int)($p['donation_volume_ml'] ?? 350) === 450 ? 'selected' : '' ?>>450ml</option>
                                                </select>
                                                <button type="submit" name="status" value="Completed" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size:0.72rem;">
                                                    Đã hiến máu
                                                </button>
                                                <?php if (($p['blood_status'] ?? '') !== 'Deferred'): ?>
                                                    <button type="submit" name="status" value="Deferred" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:0.72rem;">
                                                        Tạm hoãn
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- html5-qrcode Library -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
let html5QrScanner = null;
let isCameraRunning = false;
let isProcessingScan = false;
let lastScannedToken = '';
let lastScannedAt = 0;
let frameResetTimer = null;

const SAME_TOKEN_COOLDOWN_MS = 3500;
const POST_SCAN_LOCK_MS = 900;
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const currentEventId = <?= (int)$event['id'] ?>;

function playScanBeep(isSuccess) {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = isSuccess ? 'sine' : 'sawtooth';
        osc.frequency.setValueAtTime(isSuccess ? 880 : 280, ctx.currentTime);
        gain.gain.setValueAtTime(0.08, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + (isSuccess ? 0.16 : 0.25));
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + (isSuccess ? 0.16 : 0.25));
    } catch (_) {}
}

function setCameraVisualState(state, customText = '') {
    const readerBox = document.getElementById('qrReaderBox');
    const statusBar = document.getElementById('qrCameraLiveStatus');
    const statusDot = document.getElementById('qrCameraStatusDot');
    const statusText = document.getElementById('qrCameraStatusText');
    if (!readerBox || !statusBar || !statusDot || !statusText) return;

    if (frameResetTimer) {
        clearTimeout(frameResetTimer);
        frameResetTimer = null;
    }

    if (state === 'checking') {
        readerBox.style.borderColor = '#0284C7';
        readerBox.style.boxShadow = '0 0 0 3px rgba(2,132,199,0.2)';
        statusBar.style.backgroundColor = '#F0F9FF';
        statusBar.style.borderColor = '#BAE6FD';
        statusBar.style.color = '#0369A1';
        statusDot.style.background = '#0284C7';
        statusText.textContent = customText || 'Đang kiểm tra mã QR với máy chủ...';
    } else if (state === 'error') {
        readerBox.style.borderColor = '#DC2626';
        readerBox.style.boxShadow = '0 0 0 3px rgba(220,38,38,0.22)';
        statusBar.style.backgroundColor = '#FEF2F2';
        statusBar.style.borderColor = '#FECACA';
        statusBar.style.color = '#B91C1C';
        statusDot.style.background = '#DC2626';
        statusText.textContent = customText || 'Mã QR không hợp lệ — Camera vẫn đang mở, vui lòng đưa mã khác vào khung.';
        frameResetTimer = setTimeout(() => {
            if (isCameraRunning) setCameraVisualState('ready');
        }, 2500);
    } else if (state === 'success') {
        readerBox.style.borderColor = '#16A34A';
        readerBox.style.boxShadow = '0 0 0 3px rgba(22,163,74,0.22)';
        statusBar.style.backgroundColor = '#F0FDF4';
        statusBar.style.borderColor = '#86EFAC';
        statusBar.style.color = '#15803D';
        statusDot.style.background = '#16A34A';
        statusText.textContent = customText || 'Điểm danh thành công! Đưa mã QR tiếp theo vào khung để tiếp tục.';
        frameResetTimer = setTimeout(() => {
            if (isCameraRunning) setCameraVisualState('ready');
        }, 2200);
    } else {
        readerBox.style.borderColor = '#DEE2E6';
        readerBox.style.boxShadow = 'none';
        statusBar.style.backgroundColor = '#F0FDF4';
        statusBar.style.borderColor = '#BBF7D0';
        statusBar.style.color = '#15803D';
        statusDot.style.background = '#16A34A';
        statusText.textContent = customText || 'Camera đang hoạt động — Đưa mã QR vào khung để quét liên tục.';
    }
}

function updateParticipantRowLive(scanData, summary) {
    if (summary) {
        const elAtt = document.getElementById('summaryAttendedCount');
        const elPen = document.getElementById('summaryPendingCount');
        const elAbs = document.getElementById('summaryAbsentCount');
        if (elAtt) elAtt.textContent = String(summary.attended ?? 0);
        if (elPen) elPen.textContent = String(summary.pending_attendance ?? 0);
        if (elAbs) elAbs.textContent = String(summary.absent ?? 0);
    }

    if (!scanData || !scanData.registration_id) return;
    let row = document.querySelector(`#participantsTable tbody tr[data-registration-id="${scanData.registration_id}"]`);
    if (!row) {
        const tbody = document.querySelector('#participantsTable tbody');
        if (!tbody) return;
        row = document.createElement('tr');
        row.setAttribute('data-registration-id', String(scanData.registration_id));
        row.setAttribute('data-status', 'Attended');
        row.innerHTML = `
            <td>
                <div class="fw-semibold text-dark js-vol-name"></div>
                <div class="mt-1 js-reg-status"><span class="gg-badge badge-primary">Đã tham gia</span></div>
            </td>
            <td><div class="js-qr-hint"><span class="text-success" style="font-size:0.72rem;">Đã điểm danh xong</span></div></td>
            <td class="js-att-cell"></td>
            <td class="text-end js-action-cell"><div class="js-primary-action"><span class="gg-badge badge-success">Đã xác nhận tham gia</span></div></td>
        `;
        row.querySelector('.js-vol-name').textContent = scanData.volunteer_name || '';
        tbody.prepend(row);
    }

    row.setAttribute('data-status', 'Attended');
    row.style.backgroundColor = '#F0FDF4';
    setTimeout(() => { row.style.backgroundColor = ''; }, 3000);

    const statusBox = row.querySelector('.js-reg-status');
    if (statusBox) {
        statusBox.innerHTML = '<span class="gg-badge badge-primary">Đã tham gia</span>';
    }

    const qrHint = row.querySelector('.js-qr-hint');
    if (qrHint) {
        qrHint.innerHTML = '<span class="text-success" style="font-size:0.72rem;">Đã điểm danh xong</span>';
    }

    const attCell = row.querySelector('.js-att-cell');
    if (attCell) {
        const timeText = scanData.attended_at_formatted || scanData.attended_at || '';
        const methodText = scanData.method_label || 'QR';
        attCell.innerHTML = `<div class="fw-semibold text-success">Đã có mặt</div><div class="text-muted" style="font-size:0.75rem;"></div>`;
        attCell.querySelector('.text-muted').textContent = `${timeText} (${methodText})`;
    }

    const primaryAction = row.querySelector('.js-primary-action');
    if (primaryAction) {
        primaryAction.innerHTML = '<span class="gg-badge badge-success">Đã xác nhận tham gia</span>';
    }
}

async function submitScannedQrToken(decodedText, fromCamera = true) {
    const cleanToken = (decodedText || '').trim();
    if (!cleanToken) return;

    const alertBox = document.getElementById('scanResultAlert');
    alertBox.className = 'alert alert-info small mb-3';
    alertBox.textContent = 'Đang đối chiếu mã QR điểm danh trên máy chủ...';
    alertBox.classList.remove('d-none');

    if (fromCamera && isCameraRunning) {
        setCameraVisualState('checking');
    }

    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    formData.append('event_id', currentEventId);
    formData.append('qr_token', cleanToken);

    try {
        const res = await fetch('/api/attendance/scan', {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrfToken },
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            playScanBeep(true);
            alertBox.className = 'alert alert-success small mb-3 fw-semibold';
            alertBox.textContent = data.message;
            GopGioApp.showToast(data.message, 'success');
            updateParticipantRowLive(data.data, data.summary);
            if (fromCamera && isCameraRunning) {
                setCameraVisualState('success', 'Đã điểm danh thành công! Đưa mã QR tiếp theo vào khung để tiếp tục.');
            }
        } else {
            playScanBeep(false);
            alertBox.className = 'alert alert-danger small mb-3 fw-semibold';
            alertBox.textContent = (data.message || 'Mã QR không hợp lệ.')
                + (isCameraRunning ? ' (Camera vẫn đang mở — vui lòng đưa mã QR hợp lệ vào khung để quét tiếp.)' : '');
            GopGioApp.showToast(data.message || 'Mã QR không hợp lệ', 'error');
            if (fromCamera && isCameraRunning) {
                setCameraVisualState('error', 'Quét sai mã QR — Camera vẫn đang mở, đưa mã QR khác vào để quét tiếp.');
            }
        }
    } catch (err) {
        playScanBeep(false);
        alertBox.className = 'alert alert-danger small mb-3';
        alertBox.textContent = 'Lỗi kết nối máy chủ khi quét QR. Vui lòng thử quét lại.';
        if (fromCamera && isCameraRunning) {
            setCameraVisualState('error', 'Lỗi kết nối — Camera vẫn đang mở, vui lòng đưa mã QR vào lại.');
        }
    }
}

async function stopQrCamera() {
    if (!html5QrScanner) return;
    const scannerRef = html5QrScanner;
    html5QrScanner = null;
    isCameraRunning = false;
    isProcessingScan = false;
    lastScannedToken = '';
    lastScannedAt = 0;

    try {
        await scannerRef.stop();
    } catch (_) {}
    try {
        scannerRef.clear();
    } catch (_) {}

    const readerBox = document.getElementById('qrReaderBox');
    if (readerBox) {
        readerBox.style.borderColor = '#DEE2E6';
        readerBox.style.boxShadow = 'none';
    }
    document.getElementById('qrCameraLiveStatus')?.classList.add('d-none');
    document.getElementById('qrCameraPlaceholder')?.classList.remove('d-none');
    document.getElementById('btnStartCamera')?.classList.remove('d-none');
    document.getElementById('btnStopCamera')?.classList.add('d-none');
}

document.getElementById('btnStartCamera')?.addEventListener('click', async () => {
    if (typeof Html5Qrcode === 'undefined') {
        GopGioApp.showToast('Không thể khởi tạo thư viện camera. Vui lòng dùng ô nhập mã QR bên dưới.', 'warning');
        return;
    }
    if (isCameraRunning) return;

    document.getElementById('qrCameraPlaceholder')?.classList.add('d-none');
    document.getElementById('btnStartCamera')?.classList.add('d-none');
    document.getElementById('btnStopCamera')?.classList.remove('d-none');

    html5QrScanner = new Html5Qrcode('qr-reader');
    try {
        await html5QrScanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 220, height: 220 } },
            async (decodedText) => {
                const token = (decodedText || '').trim();
                if (!token || isProcessingScan) return;

                const now = Date.now();
                // Chặn quét lặp liên tục cùng 1 mã đang giữ trước ống kính trong 3.5 giây;
                // nếu đưa mã QR KHÁC vào khung thì cho phép quét ngay lập tức!
                if (token === lastScannedToken && (now - lastScannedAt) < SAME_TOKEN_COOLDOWN_MS) {
                    return;
                }

                isProcessingScan = true;
                lastScannedToken = token;
                lastScannedAt = now;

                try {
                    await submitScannedQrToken(token, true);
                } finally {
                    setTimeout(() => {
                        isProcessingScan = false;
                    }, POST_SCAN_LOCK_MS);
                }
            },
            () => {}
        );
        isCameraRunning = true;
        document.getElementById('qrCameraLiveStatus')?.classList.remove('d-none');
        setCameraVisualState('ready');
    } catch (err) {
        GopGioApp.showToast('Không tìm thấy thiết bị camera hoặc trình duyệt chưa cấp quyền. Bạn có thể chọn "Điền mã vào ô quét" trong bảng danh sách.', 'warning');
        await stopQrCamera();
    }
});

document.getElementById('btnStopCamera')?.addEventListener('click', () => {
    stopQrCamera();
});

// Cho phép gửi ô nhập mã thủ công bằng AJAX để không làm tắt camera đang mở
document.getElementById('manualTokenForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const input = document.getElementById('qrTokenInput');
    const token = (input?.value || '').trim();
    if (!token) return;
    await submitScannedQrToken(token, isCameraRunning);
    if (input) {
        input.value = '';
        input.focus();
    }
});

function filterParticipantsTable() {
    const q = (document.getElementById('filterParticipantInput')?.value || '').toLowerCase();
    document.querySelectorAll('#participantsTable tbody tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
</script>
