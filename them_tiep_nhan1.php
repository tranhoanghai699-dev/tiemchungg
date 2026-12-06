<?php
require_once 'chung.php';
$nhan_vien = yeu_cau_dang_nhap($conn);
kiem_tra_quyen($nhan_vien, ['quan_tri', 'le_tan']);
$csrf_token = tao_csrf_token();

// 1. Lấy người tiêm và vắc xin còn hạn để đổ ra dropdown
$ds_nguoi_tiem = $conn->query("SELECT id, ho_ten, ngay_sinh, ten_nguoi_dai_dien FROM nguoi_tiem ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$ds_vac_xin = $conn->query("SELECT id, ten_vac_xin, gia, han_su_dung FROM vac_xin WHERE trang_thai = 'dang_dung' AND han_su_dung >= CURDATE()")->fetchAll(PDO::FETCH_ASSOC);

$loi = '';
$id_nguoi_tiem = 0;
$id_vac_xin = 0;
$ngay_tiep_nhan = date('Y-m-d');
$ghi_chu = '';

// 2. Xử lý khi bấm Lưu thông tin
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_nguoi_tiem = (int)($_POST['id_nguoi_tiem'] ?? 0);
    $id_vac_xin = (int)($_POST['id_vac_xin'] ?? 0);
    $ngay_tiep_nhan = $_POST['ngay_tiep_nhan'] ?? date('Y-m-d');
    $ghi_chu = trim($_POST['ghi_chu'] ?? '');

    if (!kiem_tra_csrf($_POST['csrf_token'] ?? '')) {
        $loi = 'Phiên làm việc không hợp lệ, vui lòng tải lại trang.';
    } elseif ($id_nguoi_tiem <= 0 || $id_vac_xin <= 0 || empty($ngay_tiep_nhan)) {
        $loi = 'Vui lòng chọn đủ hồ sơ người tiêm, vắc xin và ngày tiếp nhận.';
    } else {
        // Kiểm tra lại ở server: vắc xin phải đang dùng và còn hạn
        $stmt_vx = $conn->prepare("SELECT id FROM vac_xin WHERE id = :id AND trang_thai = 'dang_dung' AND han_su_dung >= CURDATE()");
        $stmt_vx->execute([':id' => $id_vac_xin]);

        if (!$stmt_vx->fetch()) {
            $loi = 'Vắc xin đã hết hạn hoặc ngừng cung cấp.';
        } else {
            // Thêm lượt tiếp nhận mới vào DB
            $stmt = $conn->prepare("INSERT INTO tiep_nhan (id_nguoi_tiem, id_vac_xin, ngay_tiep_nhan, ghi_chu) VALUES (:nt, :vx, :ngay, :gc)");
            $stmt->execute([
                ':nt' => $id_nguoi_tiem,
                ':vx' => $id_vac_xin,
                ':ngay' => $ngay_tiep_nhan,
                ':gc' => $ghi_chu
            ]);

            header('Location: danh_sach_tiep_nhan.php');
            exit;
        }
    }
}

$tieu_de = 'Tạo lượt tiếp nhận';
$menu_active = 'tiep_nhan';
$duong_dan = 'Trung tâm tiêm chủng / Tiếp nhận / <strong>Tạo mới</strong>';
require 'dau_trang.php';
?>

<h1>Tạo lượt tiếp nhận</h1>
<p class="sub">Chọn hồ sơ người tiêm và vắc xin đăng ký.</p>

<form method="POST" class="card">
    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">

    <div class="card-head">
        <h3>Thông tin</h3>
        <div class="nhom-nut">
            <a href="danh_sach_tiep_nhan.php" class="btn-phu" style="padding:8px 14px;text-decoration:none;">Quay lại</a>
            <button type="submit" class="btn">Lưu thông tin</button>
        </div>
    </div>

    <?php if ($loi != ''): ?>
        <div class="loi"><?= e($loi) ?></div>
    <?php endif; ?>

    <div class="form-grid">
        <div class="form-group">
            <label>Hồ sơ người tiêm *</label>
            <select name="id_nguoi_tiem" required>
                <option value="">Chọn hồ sơ</option>
                <?php foreach ($ds_nguoi_tiem as $nt): ?>
                    <option value="<?= $nt['id'] ?>" <?= $id_nguoi_tiem == $nt['id'] ? 'selected' : '' ?>>
                        #<?= $nt['id'] ?> - <?= e($nt['ho_ten']) ?> (<?= e($nt['ngay_sinh']) ?>)
                        <?= !empty($nt['ten_nguoi_dai_dien']) ? ' - ĐD: ' . e($nt['ten_nguoi_dai_dien']) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Ngày tiếp nhận</label>
            <input type="date" name="ngay_tiep_nhan" value="<?= e($ngay_tiep_nhan) ?>" required>
        </div>

        <div class="form-group">
            <label>Vắc xin đăng ký *</label>
            <select name="id_vac_xin" required>
                <option value="">Chọn vắc xin</option>
                <?php foreach ($ds_vac_xin as $vx): ?>
                    <option value="<?= $vx['id'] ?>" <?= $id_vac_xin == $vx['id'] ? 'selected' : '' ?>>
                        <?= e($vx['ten_vac_xin']) ?> - <?= number_format($vx['gia'], 0, ',', '.') ?>đ (HSD: <?= e($vx['han_su_dung']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Ghi chú</label>
            <input type="text" name="ghi_chu" maxlength="255" placeholder="Nhập ghi chú nếu có" value="<?= e($ghi_chu) ?>">
        </div>
    </div>

    <div class="luu-y">Mỗi người có lượt riêng; gia đình có thể thanh toán chung một hóa đơn.</div>
</form>

<?php require 'cuoi_trang.php'; ?>