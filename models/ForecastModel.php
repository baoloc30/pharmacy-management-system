<?php
require_once 'core/Model.php';
class ForecastModel extends Model
{
    /**
     * Lưu danh sách AI đề xuất thành Phiếu nhập kho ở trạng thái 'ChoDuyet'
     */
    public function createPurchaseProposal($maNhanVien, $suggestions) {
        if (empty($suggestions)) return false;

        $this->db->begin_transaction();
        try {
            // 1. Lấy mã nhà cung cấp mặc định
            $resNCC = $this->db->query("SELECT maNhaCC FROM nhacungcap LIMIT 1");
            $rowNCC = $resNCC ? $resNCC->fetch_assoc() : null;
            $maNhaCC = $rowNCC ? (int)$rowNCC['maNhaCC'] : 1;

            // 2. Tạo mã phiếu nhập dạng chuỗi duy nhất (ví dụ: PN_AI_20261126104800)
            $maPhieuCode = 'PN_AI_' . date('YmdHis');

            // 3. Tính tổng tiền dự kiến
            $tongTien = 0;
            $itemsToInsert = [];

            foreach ($suggestions as $item) {
                $qty = (int)$item['soLuongDeXuatNhap'];
                if ($qty <= 0) continue;

                $maThuoc = (int)$item['maThuoc'];
                $stmtGia = $this->db->prepare("SELECT giaNhap FROM thuoc WHERE maThuoc = ?");
                $stmtGia->bind_param("i", $maThuoc);
                $stmtGia->execute();
                $resGia  = $stmtGia->get_result()->fetch_assoc();
                $donGiaNhap = $resGia ? (float)$resGia['giaNhap'] : 0;

                $tongTien += ($qty * $donGiaNhap);
                $itemsToInsert[] = [
                    'maThuoc'    => $maThuoc,
                    'soLuong'    => $qty,
                    'donGiaNhap' => $donGiaNhap
                ];
            }

            if (empty($itemsToInsert)) {
                $this->db->rollback();
                return false;
            }

            // 4. Insert vào bảng phieunhapkho (Truyền $maPhieuCode vào cột maPhieu, để maPhieuNK tự tăng)
            $sqlPhieu = "INSERT INTO phieunhapkho (maPhieu, maNhaCC, maNhanVien, tongTien, trangThai, ghiChu) 
                         VALUES (?, ?, ?, ?, 'ChoDuyet', 'Đề xuất tự động từ mô hình AI Random Forest')";
            $stmtPhieu = $this->db->prepare($sqlPhieu);
            $stmtPhieu->bind_param("siid", $maPhieuCode, $maNhaCC, $maNhanVien, $tongTien);
            $stmtPhieu->execute();
            
            // Lấy ID tự tăng (maPhieuNK) vừa tạo để liên kết sang bảng chi tiết
            $maPhieuNK = $stmtPhieu->insert_id;

            // 5. Insert từng dòng thuốc vào chi tiết phiếu nhập (ct_phieunhapkho)
            $sqlCT = "INSERT INTO ct_phieunhapkho (maPhieuNK, maThuoc, soLuong, donGia) VALUES (?, ?, ?, ?)";
            $stmtCT = $this->db->prepare($sqlCT);

            foreach ($itemsToInsert as $row) {
                $stmtCT->bind_param("iiid", $maPhieuNK, $row['maThuoc'], $row['soLuong'], $row['donGiaNhap']);
                $stmtCT->execute();
            }

            $this->db->commit();
            return $maPhieuCode;

        } catch (Exception $e) {
            $this->db->rollback();
            die("<div style='padding:20px;background:#fef2f2;color:#dc2626;font-family:sans-serif;'>
                    <strong>Lỗi SQL thực tế:</strong> " . $e->getMessage() . "
                 </div>");
        }
    }

    /**
     * Lấy lịch sử bán 30 ngày của TẤT CẢ thuốc chỉ bằng 1 câu truy vấn SQL
     */
    public function getAllDailySalesHistory($days = 30) {
        $sql = "SELECT c.maThuoc, DATE(h.ngayLap) as sale_date, COALESCE(SUM(c.soLuong), 0) as total_sold
                FROM hoadon h
                JOIN ct_hoadon c ON h.maHoaDon = c.maHoaDon
                WHERE h.trangThai = 'DaThanhToan'
                  AND h.ngayLap >= DATE_SUB(CURRENT_DATE, INTERVAL ? DAY)
                GROUP BY c.maThuoc, DATE(h.ngayLap)
                ORDER BY c.maThuoc, DATE(h.ngayLap) ASC";
                
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $days);
        $stmt->execute();
        $records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Gom nhóm theo [maThuoc][ngay]
        $salesByMed = [];
        foreach ($records as $r) {
            $salesByMed[$r['maThuoc']][$r['sale_date']] = (float)$r['total_sold'];
        }

        // Tạo sẵn khung 30 ngày liên tục
        $dateList = [];
        for ($i = $days; $i >= 1; $i--) {
            $dateList[] = date('Y-m-d', strtotime("-$i days"));
        }

        return ['salesByMed' => $salesByMed, 'dateList' => $dateList];
    }

    /**
     * Lấy danh sách dự báo nhập kho (Tối ưu Batch API + Caching)
     */
    public function getInventoryForecastList($leadTime = 3, $safetyStock = 5, $forecastDays = 14) {
        $sql = "SELECT maThuoc, tenThuoc, donViTinh, soLuongTon FROM thuoc WHERE trangThai = 'DangBan'";
        $medicines = $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);

        if (empty($medicines)) return [];

        $historyData = $this->getAllDailySalesHistory(30);
        $salesByMed  = $historyData['salesByMed'];
        $dateList    = $historyData['dateList'];

        // Chuẩn bị Payload gửi 1 lần cho toàn bộ thuốc có phát sinh giao dịch
        $batchItems = [];
        foreach ($medicines as $m) {
            $id = $m['maThuoc'];
            // Chỉ gửi sang Python những thuốc thực sự có lịch sử bán trong 30 ngày qua
            if (!empty($salesByMed[$id])) {
                $history = [];
                foreach ($dateList as $d) {
                    $history[] = [
                        'date'     => $d,
                        'quantity' => $salesByMed[$id][$d] ?? 0.0
                    ];
                }
                $batchItems[] = [
                    'medicine_id'   => (int)$id,
                    'medicine_name' => $m['tenThuoc'],
                    'sales_history' => $history
                ];
            }
        }

        $aiPredictions = [];
        if (!empty($batchItems)) {
            $payload = [
                'items'         => $batchItems,
                'forecast_days' => $forecastDays
            ];

            $ch = curl_init('http://127.0.0.1:8000/api/predict-batch');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && $response) {
                $decoded = json_decode($response, true);
                if (!empty($decoded['success'])) {
                    $aiPredictions = $decoded['predictions'];
                }
            }
        }

        $suggestions = [];
        $isAiOnline  = !empty($aiPredictions);

        foreach ($medicines as $m) {
            $id     = (string)$m['maThuoc'];
            $tonKho = (float)$m['soLuongTon'];

            if (isset($aiPredictions[$id])) {
                $pred          = $aiPredictions[$id];
                $dailyDemand   = $pred['recommended_daily_demand'];
                $totalForecast = $pred['total_forecast'];
                $trend         = $pred['trend'];
                $modelName     = $pred['model_name'];
                $mae           = $pred['mae'];
                $isAi          = true;
            } else {
                // Thuốc không có lịch sử bán hoặc AI Offline -> Dùng giá trị 0 / Fallback
                $dailyDemand   = 0;
                $totalForecast = 0;
                $trend         = 'ỔN ĐỊNH';
                $modelName     = $isAiOnline ? 'Random Forest Regressor (Chưa có dữ liệu bán)' : 'Fallback Heuristic';
                $mae           = 0;
                $isAi          = $isAiOnline;
            }

            $diemROP = ceil(($dailyDemand * $leadTime) + $safetyStock);

            // Lọc các thuốc chạm ngưỡng ROP và có số lượng cần nhập > 0 (hoặc tồn kho < ngưỡng an toàn)
            if ($tonKho <= $diemROP) {
                $soLuongDeXuat = ceil(($totalForecast + $safetyStock) - $tonKho);
                
                // Bỏ qua nếu số lượng cần nhập <= 0 (tồn kho hiện tại vẫn đủ đáp ứng)
                if ($soLuongDeXuat <= 0) {
                    continue;
                }

                $suggestions[] = [
                    'maThuoc'           => $m['maThuoc'],
                    'tenThuoc'          => $m['tenThuoc'],
                    'donViTinh'         => $m['donViTinh'],
                    'tonKhoHienTai'     => $tonKho,
                    'tocDoBan'          => $dailyDemand,
                    'diemROP'           => $diemROP,
                    'soLuongDeXuatNhap' => $soLuongDeXuat,
                    'trend'             => $trend,
                    'model_name'        => $modelName,
                    'is_ai'             => $isAi,
                    'mae'               => $mae
                ];
            }
        }

        usort($suggestions, function($a, $b) {
            return $b['soLuongDeXuatNhap'] <=> $a['soLuongDeXuatNhap'];
        });

        return $suggestions;
    }
}
