<?php
require_once 'chung.php';
$nhan_vien = yeu_cau_dang_nhap($conn);

$tu_khoa = trim($_GET['tu_khoa'] ?? '');
$trang_thai_loc = $_GET['trang_thai'] ?? '';

// 1. Lấy danh sách lượt tiếp nhận (nối các bảng để lấy đủ thông tin)
$sql = "
    SELECT
        tn.id,
        nt.ho_ten AS ten_nguoi_tiem,
        vx.ten_vac_xin,
        sl.ket_qua,
        hd.trang_thai AS trang_thai_hd,
        mt.id AS id_mui_tiem
    FROM tiep_nhan tn
    JOIN nguoi_tiem nt ON tn.id_nguoi_tiem = nt.id
    JOIN vac_xin vx ON tn.id_vac_xin = vx.id
    LEFT JOIN sang_loc sl ON sl.id_tiep_nhan = tn.id
    LEFT JOIN chi_tiet_hoa_don cthd ON cthd.id_tiep_nhan = tn.id
    LEFT JOIN hoa_don hd ON hd.id = cthd.id_hoa_don
    LEFT JOIN mui_tiem mt ON mt.id_tiep_nhan = tn.id
";

$tham_so = [];
if ($tu_khoa != '') {
    // Gõ "TN001" thì bỏ chữ TN đi để lấy số 1 tìm theo id
    $so_id = (int)str_replace(['TN', 'tn'], '', $tu_khoa);
    $sql .= " WHERE nt.ho_ten LIKE :ten OR tn.id = :so_id";
    $tham_so = [
        ':ten' => '%' . $tu_khoa . '%',
        ':so_id' => $so_id
    ];
}
$sql .= " ORDER BY tn.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($tham_so);
$tat_ca = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Xác định trạng thái từng lượt và lọc theo dropdown
$danh_sach = [];
foreach ($tat_ca as $dong) {
    if (empty($dong['ket_qua'])) {
        $ma_tt = 'cho_sang_loc';   $ten_tt = 'Chờ sàng lọc';   $mau = 'vang';
    } elseif ($dong['ket_qua'] == 'hoan') {
        $ma_tt = 'hoan';           $ten_tt = 'Hoãn';           $mau = 'do';
    } elseif ($dong['ket_qua'] == 'khong_chi_dinh') {
        $ma_tt = 'khong_chi_dinh'; $ten_tt = 'Không chỉ định'; $mau = 'do';
    } elseif (!empty($dong['id_mui_tiem'])) {
        $ma_tt = 'da_tiem';        $ten_tt = 'Đã tiêm';        $mau = 'xanh-duong';
    } elseif ($dong['trang_thai_hd'] == 'da_thanh_toan') {
        $ma_tt = 'da_thanh_toan';  $ten_tt = 'Đã thanh toán';  $mau = 'xanh-la';
    } else {
        $ma_tt = 'cho_thanh_toan'; $ten_tt = 'Chờ thanh toán'; $mau = 'vang';
    }

    if ($trang_thai_loc != '' && $ma_tt != $trang_thai_loc) {
        continue;
    }

    $dong['ma_tt'] = $ma_tt;
    $dong['ten_tt'] = $ten_tt;
    $dong['mau'] = $mau;
    $danh_sach[] = $dong;
}

$co_quyen_tao = ($nhan_vien['vai_tro'] == 'quan_tri' || $nhan_vien['vai_tro'] == 'le_tan');

$tieu_de = 'Tiếp nhận và sàng lọc';
$menu_active = 'tiep_nhan';
$duong_dan = 'Trung tâm tiêm chủng / <strong>Tiếp nhận</strong>';
require 'dau_trang.php';
?>

<h1>Tiếp nhận và sàng lọc</h1>
<p class="sub">Theo dõi từng lượt đến tiêm tại trung tâm.</p>

<div class="card">
    <div class="card-head">
        <h3>Danh sách lượt tiếp nhận</h3>
        <?php if ($co_quyen_tao): ?>
            <a href="them_tiep_nhan.php" class="btn">Tạo lượt tiếp nhận</a>
        <?php endif; ?>
    </div>

    <form method="GET" class="filter-bar">
        <input type="text" name="tu_khoa" placeholder="Tìm theo mã hoặc tên..." value="<?= e($tu_khoa) ?>">
        <select name="trang_thai" onchange="this.form.submit()">
            <option value="">Tất cả trạng thái</option>
            <option value="cho_sang_loc" <?= $trang_thai_loc == 'cho_sang_loc' ? 'selected' : '' ?>>Chờ sàng lọc</option>
            <option value="cho_thanh_toan" <?= $trang_thai_loc == 'cho_thanh_toan' ? 'selected' : '' ?>>Chờ thanh toán</option>
            <option value="da_thanh_toan" <?= $trang_thai_loc == 'da_thanh_toan' ? 'selected' : '' ?>>Đã thanh toán</option>
            <option value="da_tiem" <?= $trang_thai_loc == 'da_tiem' ? 'selected' : '' ?>>Đã tiêm</option>
            <option value="hoan" <?= $trang_thai_loc == 'hoan' ? 'selected' : '' ?>>Hoãn</option>
            <option value="khong_chi_dinh" <?= $trang_thai_loc == 'khong_chi_dinh' ? 'selected' : '' ?>>Không chỉ định</option>
        </select>
        <button type="submit" class="btn-phu">Lọc</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Mã lượt</th>
                <th>Người tiêm</th>
                <th>Vắc xin</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($danh_sach)): ?>
                <tr><td colspan="5">Không có lượt tiếp nhận nào.</td></tr>
            <?php else: ?>
                <?php foreach ($danh_sach as $d): ?>
                    <tr>
                        <td class="code"><?= sprintf('TN%03d', $d['id']) ?></td>
                        <td><?= e($d['ten_nguoi_tiem']) ?></td>
                        <td><?= e($d['ten_vac_xin']) ?></td>
                        <td><span class="badge <?= $d['mau'] ?>"><?= $d['ten_tt'] ?></span></td>
                        <td>
                            <a href="sang_loc.php?id=<?= $d['id'] ?>">
                                <?= $d['ma_tt'] == 'cho_sang_loc' ? 'Sàng lọc' : 'Xem' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require 'cuoi_trang.php'; ?>