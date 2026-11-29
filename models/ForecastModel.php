<?php
require_once 'core/Model.php';
class ForecastModel extends Model
{
    private $aiEndpoint = 'http://127.0.0.1:8000/api/predict-batch';
    private $cacheTtl   = 21600; // 6 giờ (tính bằng giây)

    private $lastForecastMeta = [
        'serviceOnline'      => false,
        'modelLabel'         => 'Chế độ Fallback',
        'totalEvaluated'     => 0,
        'urgentCount'        => 0,
        'allForecastedItems' => [],
        'fromCache'          => false,
        'cachedAt'           => null
    ];

    public function getLastForecastMeta()
    {
        return $this->lastForecastMeta;
    }

    private function getCacheDir()
    {
        $cacheDir = (defined('ROOT_PATH') ? ROOT_PATH : __DIR__ . '/../') . 'storage/cache';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        return $cacheDir;
    }

    private function getCacheFilePath($leadTime, $safetyStock, $forecastDays)
    {
        $key = md5("forecast_{$leadTime}_{$safetyStock}_{$forecastDays}");
        return $this->getCacheDir() . '/ai_forecast_' . $key . '.json';
    }

    /**
     * Lấy chữ ký hóa đơn mới nhất để phát hiện khi có hóa đơn mới thanh toán
     */
    private function getLatestInvoiceSignature()
    {
        $sql = "SELECT COALESCE(MAX(maHoaDon), 0) AS max_id,
                       COALESCE(MAX(ngayLap), '') AS max_date,
                       COUNT(*) AS total_paid
                FROM hoadon
                WHERE trangThai = 'DaThanhToan'";
        $res = $this->db->query($sql);
        $row = $res ? $res->fetch_assoc() : null;

        if (!$row) {
            return '0||0';
        }

        return $row['max_id'] . '|' . $row['max_date'] . '|' . $row['total_paid'];
    }

    /**
     * Xóa toàn bộ file cache dự báo (có thể gọi chủ động khi tạo/cập nhật hóa đơn)
     */
    public function invalidateForecastCache()
    {
        $files = glob($this->getCacheDir() . '/ai_forecast_*.json');
        if (is_array($files)) {
            foreach ($files as $file) {
                @unlink($file);
            }
        }
    }

    private function readForecastCache($cacheFile, $currentSignature)
    {
        if (!is_file($cacheFile)) {
            return null;
        }

        // 1. Kiểm tra hết hạn sau 6 giờ
        $mtime = @filemtime($cacheFile);
        if ($mtime === false || (time() - $mtime) > $this->cacheTtl) {
            return null;
        }

        $raw = @file_get_contents($cacheFile);
        if (!$raw) {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded['suggestions'], $decoded['meta'])) {
            return null;
        }

        // 2. Nếu có hóa đơn mới phát sinh thì bỏ qua cache cũ
        $cachedSignature = $decoded['invoiceSignature'] ?? '';
        if ($cachedSignature !== $currentSignature) {
            return null;
        }

        $decoded['meta']['fromCache'] = true;
        $decoded['meta']['cachedAt']  = date('H:i d/m/Y', $mtime);
        return $decoded;
    }

    private function writeForecastCache($cacheFile, array $suggestions, array $meta, $invoiceSignature)
    {
        $payload = json_encode([
            'invoiceSignature' => $invoiceSignature,
            'suggestions'      => $suggestions,
            'meta'             => $meta
        ], JSON_UNESCAPED_UNICODE);

        if ($payload !== false) {
            @file_put_contents($cacheFile, $payload, LOCK_EX);
        }
    }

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
        for ($i = $days - 1; $i >= 0; $i--) {
            $dateList[] = date('Y-m-d', strtotime("-$i days"));
        }

        return ['salesByMed' => $salesByMed, 'dateList' => $dateList];
    }

    /**
     * Tính toán dự phòng Weighted Moving Average khi dịch vụ Python không phản hồi
     */
    private function calculateWeightedMovingAverageFallback(array $dailyQuantities, int $forecastDays)
    {
        $n = count($dailyQuantities);
        if ($n === 0 || array_sum($dailyQuantities) <= 0) {
            return [
                'recommended_daily_demand' => 0.0,
                'total_forecast'           => 0,
                'trend'                    => 'ỔN ĐỊNH',
                'model_name'               => 'Fallback Heuristic (WMA)',
                'mae'                      => 0.0
            ];
        }

        // Trọng số cao hơn cho 7 ngày gần nhất
        $recent7 = array_slice($dailyQuantities, -7);
        $prev    = array_slice($dailyQuantities, 0, max(0, $n - 7));

        $avgRecent = count($recent7) > 0 ? array_sum($recent7) / count($recent7) : 0.0;
        $avgPrev   = count($prev) > 0 ? array_sum($prev) / count($prev) : $avgRecent;

        $dailyDemand   = round(($avgRecent * 0.7) + ($avgPrev * 0.3), 2);
        $totalForecast = (int)round($dailyDemand * $forecastDays);

        if ($avgPrev == 0) {
            $trend = $dailyDemand > 0 ? 'TĂNG MẠNH' : 'ỔN ĐỊNH';
        } else {
            $rate  = ($dailyDemand - $avgPrev) / $avgPrev;
            $trend = $rate >= 0.15 ? 'TĂNG MẠNH' : ($rate <= -0.15 ? 'GIẢM DỐC' : 'ỔN ĐỊNH');
        }

        return [
            'recommended_daily_demand' => $dailyDemand,
            'total_forecast'           => $totalForecast,
            'trend'                    => $trend,
            'model_name'               => 'Fallback Heuristic (WMA)',
            'mae'                      => 0.0
        ];
    }

    /**
     * Lấy danh sách dự báo nhập kho (Tự chạy lại sau 6h hoặc khi có hóa đơn mới)
     */
    public function getInventoryForecastList($leadTime = 3, $safetyStock = 5, $forecastDays = 14, $forceRefresh = false) {
        $cacheFile        = $this->getCacheFilePath($leadTime, $safetyStock, $forecastDays);
        $currentSignature = $this->getLatestInvoiceSignature();

        if (!$forceRefresh) {
            $cached = $this->readForecastCache($cacheFile, $currentSignature);
            if ($cached !== null) {
                $this->lastForecastMeta = $cached['meta'];
                return $cached['suggestions'];
            }
        }

        $sql = "SELECT maThuoc, tenThuoc, donViTinh, soLuongTon FROM thuoc WHERE trangThai = 'DangBan'";
        $medicines = $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);

        if (empty($medicines)) return [];

        $historyData = $this->getAllDailySalesHistory(30);
        $salesByMed  = $historyData['salesByMed'];
        $dateList    = $historyData['dateList'];

        // Chuẩn bị Payload gửi 1 lần cho toàn bộ thuốc có phát sinh giao dịch
        $batchItems = [];
        $seriesByMedId   = [];
        
        foreach ($medicines as $m) {
            $id = $m['maThuoc'];
            // Chỉ gửi sang Python những thuốc thực sự có lịch sử bán trong 30 ngày qua
            if (!empty($salesByMed[$id])) {
                $history = [];
                $quantities = [];
                foreach ($dateList as $d) {
                    $qty          = (float)($salesByMed[$id][$d] ?? 0.0);
                    $quantities[] = $qty;
                    $history[]    = [
                        'date'     => $d,
                        'quantity' => $qty
                    ];
                }
                $seriesByMedId[(string)$id] = $quantities;
                $batchItems[] = [
                    'medicine_id'   => $id,
                    'medicine_name' => $m['tenThuoc'],
                    'sales_history' => $history
                ];
            }
        }

        $aiPredictions = [];
        $isAiServiceOnline = false;

        if (!empty($batchItems)) {
            $payload = [
                'items'         => $batchItems,
                'forecast_days' => $forecastDays
            ];

            $ch = curl_init($this->aiEndpoint);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_TIMEOUT, 45);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && $response) {
                $decoded = json_decode($response, true);
                if (!empty($decoded['success']) && isset($decoded['predictions'])) {
                    $isAiServiceOnline = true;
                    $aiPredictions     = $decoded['predictions'];
                }
            }
        }

        $urgentSuggestions  = [];
        $allForecastedItems = [];

        foreach ($medicines as $m) {
            $id     = (string)$m['maThuoc'];
            $tonKho = (float)$m['soLuongTon'];
            $hasHistory = isset($seriesByMedId[$id]);

            if ($isAiServiceOnline && isset($aiPredictions[$id])) {
                $pred          = $aiPredictions[$id];
                $dailyDemand   = (float)$pred['recommended_daily_demand'];
                $totalForecast = (int)$pred['total_forecast'];
                $trend         = $pred['trend'];
                $modelName     = $pred['model_name'];
                $mae           = (float)$pred['mae'];
                $isAi          = true;
            } elseif ($hasHistory) {
                // Có lịch sử bán nhưng AI offline -> Dùng Weighted Moving Average
                $fb            = $this->calculateWeightedMovingAverageFallback($seriesByMedId[$id], $forecastDays);
                $dailyDemand   = $fb['recommended_daily_demand'];
                $totalForecast = $fb['total_forecast'];
                $trend         = $fb['trend'];
                $modelName     = $fb['model_name'];
                $mae           = $fb['mae'];
                $isAi          = false;
            } else {
                // Không có lịch sử bán trong 30 ngày qua
                $dailyDemand   = 0.0;
                $totalForecast = 0;
                $trend         = 'ỔN ĐỊNH';
                $modelName     = $isAiServiceOnline
                    ? 'Random Forest Regressor (Chưa có giao dịch 30 ngày)'
                    : 'Fallback Heuristic';
                $mae           = 0.0;
                $isAi          = $isAiServiceOnline;
            }

            $diemROP       = (int)ceil(($dailyDemand * $leadTime) + $safetyStock);
            $soLuongDeXuat = max(0, (int)ceil(($totalForecast + $safetyStock) - $tonKho));
            $canNhapGap    = ($tonKho <= $diemROP && $soLuongDeXuat > 0);

            $rowItem = [
                'maThuoc'           => $m['maThuoc'],
                'tenThuoc'          => $m['tenThuoc'],
                'donViTinh'         => $m['donViTinh'],
                'tonKhoHienTai'     => $tonKho,
                'tocDoBan'          => $dailyDemand,
                'duBaoTongKy'       => $totalForecast,
                'diemROP'           => $diemROP,
                'soLuongDeXuatNhap' => $soLuongDeXuat,
                'canNhapGap'        => $canNhapGap,
                'trend'             => $trend,
                'model_name'        => $modelName,
                'is_ai'             => $isAi,
                'mae'               => $mae
            ];

            // Lưu tất cả thuốc có giao dịch (hoặc đã được AI phân tích) để hiển thị đối chiếu
            if ($hasHistory) {
                $allForecastedItems[] = $rowItem;
            }

            // Chỉ đưa vào danh sách đề xuất nhập kho các mặt hàng chạm ngưỡng ROP
            if ($canNhapGap) {
                $urgentSuggestions[] = $rowItem;
            }
        }

        usort($urgentSuggestions, function ($a, $b) {
            return $b['soLuongDeXuatNhap'] <=> $a['soLuongDeXuatNhap'];
        });

        usort($allForecastedItems, function ($a, $b) {
            return $b['tocDoBan'] <=> $a['tocDoBan'];
        });

        $this->lastForecastMeta = [
            'serviceOnline'      => $isAiServiceOnline,
            'modelLabel'         => $isAiServiceOnline ? 'Random Forest Regressor (Active)' : 'Chế độ Fallback',
            'totalEvaluated'     => count($allForecastedItems),
            'urgentCount'        => count($urgentSuggestions),
            'allForecastedItems' => $allForecastedItems,
            'fromCache'          => false,
            'cachedAt'           => date('H:i d/m/Y')
        ];

        // Chỉ ghi cache khi AI Service online để tránh lưu nhầm trạng thái Fallback
        if ($isAiServiceOnline) {
            $this->writeForecastCache($cacheFile, $urgentSuggestions, $this->lastForecastMeta, $currentSignature);
        }

        return $urgentSuggestions;
    }
}