<?php
require_once 'core/Model.php';

class StatisticModel extends Model {

    public function getRevenueSummary($fromDate, $toDate) {
        $sql = "SELECT COUNT(*) as totalInvoices,
                       COALESCE(SUM(h.tongTien), 0) as totalRevenue,
                       COALESCE(SUM(h.tienGiam), 0) as totalDiscount,
                       (SELECT COALESCE(SUM(c.soLuong), 0)
                        FROM ct_hoadon c
                        JOIN hoadon hc ON hc.maHoaDon = c.maHoaDon
                        WHERE hc.ngayLap BETWEEN ? AND ?
                          AND hc.trangThai = 'DaThanhToan') as totalQuantity
                FROM hoadon h
                WHERE h.ngayLap BETWEEN ? AND ?
                  AND h.trangThai = 'DaThanhToan'";
        $toDateEnd = $toDate . ' 23:59:59';
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ssss", $fromDate, $toDateEnd, $fromDate, $toDateEnd);
        $stmt->execute();
        $summary = $stmt->get_result()->fetch_assoc();

        return [
            'totalInvoices' => (int)$summary['totalInvoices'],
            'totalRevenue' => (float)$summary['totalRevenue'],
            'totalDiscount' => (float)$summary['totalDiscount'],
            'totalQuantity' => (int)$summary['totalQuantity']
        ];
    }

    public function getRevenue($fromDate, $toDate) {
        $sql = "SELECT DATE(ngayLap) as ngay, COUNT(*) as soHoaDon, 
                       SUM(tongTien) as doanhThu, SUM(tienGiam) as tienGiam,
                       SUM(tongTien - tienGiam) as thucThu
                FROM hoadon 
                WHERE ngayLap BETWEEN ? AND ? 
                AND trangThai = 'DaThanhToan'
                GROUP BY DATE(ngayLap)
                ORDER BY DATE(ngayLap)";
        $toDateEnd = $toDate . ' 23:59:59';
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ss", $fromDate, $toDateEnd);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getRevenueDetails($fromDate, $toDate) {
        $sql = "SELECT h.maHoaDon, h.ngayLap, nv.hoTen as tenNhanVien,
                       t.tenThuoc, c.soLuong, c.thanhTien as doanhThu
                FROM ct_hoadon c
                JOIN hoadon h ON h.maHoaDon = c.maHoaDon
                JOIN nhanvien nv ON nv.maNhanVien = h.maNhanVien
                JOIN thuoc t ON t.maThuoc = c.maThuoc
                WHERE h.ngayLap BETWEEN ? AND ?
                  AND h.trangThai = 'DaThanhToan'
                ORDER BY h.ngayLap DESC, h.maHoaDon DESC";
        $toDateEnd = $toDate . ' 23:59:59';
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ss", $fromDate, $toDateEnd);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getRevenueByEmployee($fromDate, $toDate) {
        $sql = "SELECT nv.maNhanVien, nv.hoTen as tenNhanVien,
                       SUM(h.tongTien) as doanhThu
                FROM hoadon h
                JOIN nhanvien nv ON nv.maNhanVien = h.maNhanVien
                WHERE h.ngayLap BETWEEN ? AND ?
                  AND h.trangThai = 'DaThanhToan'
                GROUP BY nv.maNhanVien, nv.hoTen
                ORDER BY doanhThu DESC";
        $toDateEnd = $toDate . ' 23:59:59';
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ss", $fromDate, $toDateEnd);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getBestSelling($fromDate, $toDate) {
        $sql = "SELECT t.maThuoc, t.tenThuoc, t.donViTinh, 
                       SUM(c.soLuong) as soLuongBan, 
                       SUM(c.thanhTien) as doanhThu
                FROM ct_hoadon c
                JOIN hoadon h ON c.maHoaDon = h.maHoaDon
                JOIN thuoc t ON c.maThuoc = t.maThuoc
                WHERE h.ngayLap BETWEEN ? AND ?
                AND h.trangThai = 'DaThanhToan'
                GROUP BY t.maThuoc
                ORDER BY soLuongBan DESC
                LIMIT 10";
        $toDateEnd = $toDate . ' 23:59:59';
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ss", $fromDate, $toDateEnd);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}