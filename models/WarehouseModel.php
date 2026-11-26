<?php
require_once 'core/Model.php';

class WarehouseModel extends Model
{
    protected $table = 'phieunhapkho';
    protected $primaryKey = 'maPhieuNK';

    public function createImport($importData, $items)
    {
        $this->db->begin_transaction();

        try {
            // Tạo mã phiếu nhập
            $importData['maPhieu'] = generateCode('PN');

            // Insert phiếu nhập
            $sql = "INSERT INTO phieunhapkho (maPhieu, maNhanVien, maNhaCC, tongTien, trangThai) 
        VALUES (?, ?, ?, ?, 'DaDuyet')";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param(
                "siid",
                $importData['maPhieu'],
                $importData['maNhanVien'],
                $importData['maNhaCC'],
                $importData['tongTien']
            );
            $stmt->execute();
            $maPhieuNK = $stmt->insert_id;

            // Insert chi tiết và cập nhật tồn kho
            foreach ($items as $item) {
                $maThuoc  = (int)$item['maThuoc'];
                $soLuong  = (int)$item['soLuong'];
                $donGia   = (float)$item['donGia'];
                $hanSD    = $item['hanSuDung'];

                // Lấy tồn kho trước khi cộng
                $stmtTon = $this->db->prepare("SELECT soLuongTon FROM thuoc WHERE maThuoc=?");
                $stmtTon->bind_param("i", $maThuoc);
                $stmtTon->execute();
                $tonTruoc = (int)$stmtTon->get_result()->fetch_assoc()['soLuongTon'];
                $tonSau   = $tonTruoc + $soLuong;

                $sql = "INSERT INTO ct_phieunhapkho (maPhieuNK, maThuoc, soLuong, donGia, hanSuDung) 
                        VALUES (?, ?, ?, ?, ?)";
                $stmt = $this->db->prepare($sql);
                $stmt->bind_param("iiids", $maPhieuNK, $maThuoc, $soLuong, $donGia, $hanSD);
                $stmt->execute();

                // Cập nhật tồn kho và giá nhập
                $sql = "UPDATE thuoc SET soLuongTon = soLuongTon + ?, giaNhap = ?, hanSuDung = ? WHERE maThuoc = ?";
                $stmt = $this->db->prepare($sql);
                $stmt->bind_param("idsi", $soLuong, $donGia, $hanSD, $maThuoc);
                $stmt->execute();

                // Ghi lịch sử nhập
                $maNV = (int)$importData['maNhanVien'];
                $ghiChu = !empty($importData['ghiChu']) ? $importData['ghiChu'] : 'Nhập kho từ nhà cung cấp';
                $sql = "INSERT INTO lichsunhap_xuat (maThuoc, loaiGiaoDich, soLuong, tonKhoTruoc, tonKhoSau, maChungTu, loaiChungTu, maNhanVien, ghiChu) 
                        VALUES (?, 'Nhap', ?, ?, ?, ?, 'PhieuNhap', ?, ?)";
                $stmt = $this->db->prepare($sql);
                $stmt->bind_param("iiiiiis", $maThuoc, $soLuong, $tonTruoc, $tonSau, $maPhieuNK, $maNV, $ghiChu);
                $stmt->execute();
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    public function getHistory($fromDate = '', $toDate = '', $type = '', $search = '')
    {
        $sql = "SELECT l.*, t.tenThuoc, n.hoTen as tenNhanVien 
                FROM lichsunhap_xuat l 
                JOIN thuoc t ON l.maThuoc = t.maThuoc 
                JOIN nhanvien n ON l.maNhanVien = n.maNhanVien 
                WHERE 1=1";
        $params = [];
        $types = "";
        if (!empty($type)) {
            $sql .= " AND l.loaiGiaoDich=?";
            $params[] = $type;
            $types .= "s";
        }
        if (!empty($fromDate)) {
            $sql .= " AND DATE(l.ngayGiaoDich) >= ?";
            $params[] = $fromDate;
            $types .= "s";
        }
        if (!empty($toDate)) {
            $sql .= " AND DATE(l.ngayGiaoDich) <= ?";
            $params[] = $toDate;
            $types .= "s";
        }
        if (!empty($search)) {
            $sql .= " AND (t.tenThuoc LIKE ? OR n.hoTen LIKE ? OR l.maChungTu LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $types .= "sss";
        }
        $sql .= " ORDER BY l.ngayGiaoDich DESC LIMIT 200";
        if (empty($params)) {
            return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
        }
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getTransactionDetail($maChungTu, $loaiChungTu)
    {
        if ($loaiChungTu === 'PhieuNhap') {
            $sqlMaster = "SELECT p.maPhieu as maSo, p.tongTien, n.hoTen as tenNhanVien, nc.tenNhaCC as doiTac
                          FROM phieunhapkho p
                          JOIN nhanvien n ON p.maNhanVien = n.maNhanVien
                          LEFT JOIN nhacungcap nc ON p.maNhaCC = nc.maNhaCC
                          WHERE p.maPhieuNK = ?";
            $sqlDetail = "SELECT t.tenThuoc, c.soLuong, t.donViTinh as dvt, c.donGia as gia, (c.soLuong * c.donGia) as thanhTien
                          FROM ct_phieunhapkho c
                          JOIN thuoc t ON c.maThuoc = t.maThuoc
                          WHERE c.maPhieuNK = ?";
        } elseif ($loaiChungTu === 'HoaDon') {
            $sqlMaster = "SELECT h.maHoaDon as maSo, h.tongTien, n.hoTen as tenNhanVien, COALESCE(k.hoTen, 'Khách lẻ') as doiTac
                          FROM hoadon h
                          JOIN nhanvien n ON h.maNhanVien = n.maNhanVien
                          LEFT JOIN khachhang k ON h.maKhachHang = k.maKhachHang
                          WHERE h.maHoaDon = ?";
            $sqlDetail = "SELECT t.tenThuoc, c.soLuong, c.donGia as gia, c.thanhTien as thanhTien, 
                        IF(c.donViBan IS NULL OR c.donViBan = '', t.donViTinh, c.donViBan) as dvt
                        FROM ct_hoadon c
                        JOIN thuoc t ON c.maThuoc = t.maThuoc
                        WHERE c.maHoaDon = ?";
        } else {
            return null;
        }

        try {
            $stmt1 = $this->db->prepare($sqlMaster);
            $stmt1->bind_param("i", $maChungTu);
            $stmt1->execute();
            $master = $stmt1->get_result()->fetch_assoc();

            $stmt2 = $this->db->prepare($sqlDetail);
            $stmt2->bind_param("i", $maChungTu);
            $stmt2->execute();
            $details = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

            if ($master) {
                $master['chi_tiet'] = $details;
                return $master;
            }
        } catch (Exception $e) {
            return null;
        }
        return null;
    }

    // 1. Lấy danh sách phiếu đang chờ duyệt
    public function getPendingImports()
    {
        $sql = "SELECT p.*, n.hoTen as tenNhanVien, nc.tenNhaCC 
                FROM phieunhapkho p
                LEFT JOIN nhanvien n ON p.maNhanVien = n.maNhanVien
                LEFT JOIN nhacungcap nc ON p.maNhaCC = nc.maNhaCC
                WHERE p.trangThai = 'ChoDuyet'
                ORDER BY p.ngayLap DESC";
        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    // 2. Chuyển phiếu từ Chờ duyệt sang Đã duyệt (Cộng vào kho + Tự động ghi chú AI)
    public function approveImport($maPhieuNK, $maNhanVienDuyet, $maNhaCC)
    {
        $this->db->begin_transaction();
        try {
            // 1. Lấy thông tin maPhieu và ghiChu của phiếu nhập
            $stmtInfo = $this->db->prepare("SELECT maPhieu, ghiChu FROM phieunhapkho WHERE maPhieuNK = ?");
            $stmtInfo->bind_param("i", $maPhieuNK);
            $stmtInfo->execute();
            $phieuInfo = $stmtInfo->get_result()->fetch_assoc();

            // Tạo nội dung ghi chú tự động cho lịch sử kho
            $ghiChuLichSu = !empty($phieuInfo['ghiChu']) 
                ? $phieuInfo['ghiChu'] . ' (' . $phieuInfo['maPhieu'] . ')' 
                : 'Duyệt nhập kho từ phiếu ' . ($phieuInfo['maPhieu'] ?? '');

            // 2. Cập nhật lại đúng Nhà cung cấp mà Quản lý đã chọn
            $sqlUpdNCC = "UPDATE phieunhapkho SET maNhaCC = ? WHERE maPhieuNK = ?";
            $stmtNCC = $this->db->prepare($sqlUpdNCC);
            $stmtNCC->bind_param("ii", $maNhaCC, $maPhieuNK);
            $stmtNCC->execute();

            // 3. Lấy chi tiết các thuốc trong phiếu đề xuất
            $sqlCT = "SELECT * FROM ct_phieunhapkho WHERE maPhieuNK = ?";
            $stmtCT = $this->db->prepare($sqlCT);
            $stmtCT->bind_param("i", $maPhieuNK);
            $stmtCT->execute();
            $items = $stmtCT->get_result()->fetch_all(MYSQLI_ASSOC);

            // Chạy vòng lặp cộng tồn kho và ghi lịch sử kèm ghi chú AI
            foreach ($items as $item) {
                $maThuoc = $item['maThuoc'];
                $soLuong = $item['soLuong'];

                // Lấy tồn trước khi nhập
                $stmtTon = $this->db->prepare("SELECT soLuongTon FROM thuoc WHERE maThuoc=?");
                $stmtTon->bind_param("i", $maThuoc);
                $stmtTon->execute();
                $tonTruoc = (int)$stmtTon->get_result()->fetch_assoc()['soLuongTon'];
                $tonSau = $tonTruoc + $soLuong;

                // Cập nhật số lượng tồn kho mới
                $sqlUpd = "UPDATE thuoc SET soLuongTon = ? WHERE maThuoc = ?";
                $stmtUpd = $this->db->prepare($sqlUpd);
                $stmtUpd->bind_param("di", $tonSau, $maThuoc);
                $stmtUpd->execute();

                // Sinh ra lịch sử nhập xuất kèm cột ghiChu
                $sqlHist = "INSERT INTO lichsunhap_xuat (maThuoc, loaiGiaoDich, soLuong, tonKhoTruoc, tonKhoSau, maChungTu, loaiChungTu, maNhanVien, ghiChu) 
                            VALUES (?, 'Nhap', ?, ?, ?, ?, 'PhieuNhap', ?, ?)";
                $stmtHist = $this->db->prepare($sqlHist);
                $stmtHist->bind_param("iiiiiis", $maThuoc, $soLuong, $tonTruoc, $tonSau, $maPhieuNK, $maNhanVienDuyet, $ghiChuLichSu);
                $stmtHist->execute();
            }

            // Chuyển trạng thái tờ phiếu thành Đã duyệt
            $sqlDuyet = "UPDATE phieunhapkho SET trangThai = 'DaDuyet' WHERE maPhieuNK = ?";
            $stmtDuyet = $this->db->prepare($sqlDuyet);
            $stmtDuyet->bind_param("i", $maPhieuNK);
            $stmtDuyet->execute();

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    // 3. Hủy phiếu nhập kho đề xuất
    public function cancelImport($maPhieuNK)
    {
        // Chỉ cho phép hủy những phiếu đang ở trạng thái ChoDuyet để bảo vệ dữ liệu
        $sql = "UPDATE phieunhapkho SET trangThai = 'DaHuy' WHERE maPhieuNK = ? AND trangThai = 'ChoDuyet'";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $maPhieuNK);
        return $stmt->execute();
    }
}
