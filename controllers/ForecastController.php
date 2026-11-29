<?php
require_once 'models/ForecastModel.php';

class ForecastController extends Controller {

    public function index() {
        $this->checkLogin();
        $this->checkRole('QuanLy');

        $forecastModel = $this->model('ForecastModel');

        $data['leadTime']     = 3;   // Thời gian giao hàng dự kiến (3 ngày)
        $data['safetyStock']  = 5;   // Tồn kho an toàn (5 sản phẩm)
        $data['forecastDays'] = 14;  // Dự báo chu kỳ 14 ngày
        $forceRefresh         = isset($_GET['refresh']) && $_GET['refresh'] == '1';

        $data['suggestions'] = $forecastModel->getInventoryForecastList(
            $data['leadTime'], 
            $data['safetyStock'], 
            $data['forecastDays'],
            $forceRefresh
        );
        $data['forecastMeta'] = $forecastModel->getLastForecastMeta();

        $this->view('forecast/index', $data);
    }

    public function autoCreate() {
        $this->checkLogin();
        $this->checkRole('QuanLy');

        $forecastModel = $this->model('ForecastModel');
        
        // Lấy lại danh sách đề xuất từ mô hình AI
        $suggestions = $forecastModel->getInventoryForecastList(3, 5, 14);
        $maNhanVien  = Session::get('nhan_vien_id');

        $maPhieuCode = $forecastModel->createPurchaseProposal($maNhanVien, $suggestions);

        if ($maPhieuCode) {
            $_SESSION['success'] = "Đã tạo phiếu đề xuất nhập kho #{$maPhieuCode} và chuyển sang danh sách chờ duyệt!";
        } else {
            $_SESSION['error'] = "Không thể tạo phiếu đề xuất (Danh sách trống hoặc lỗi CSDL).";
        }

        header('Location: ' . BASE_URL . 'forecast');
        exit;
    }
}