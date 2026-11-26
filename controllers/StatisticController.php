<?php
require_once 'models/StatisticModel.php';

class StatisticController extends Controller {
    
    public function revenue() {
        $this->checkLogin();
        $this->checkRole('QuanLy');
        
        $defaultFromDate = (new DateTimeImmutable('today'))->modify('-8 months')->format('Y-m-d');
        $fromDate = $_GET['from_date'] ?? $defaultFromDate;
        $toDate = $_GET['to_date'] ?? date('Y-m-d');
        
        $data['from_date'] = $fromDate;
        $data['to_date'] = $toDate;
        $data['revenue'] = [];
        $data['summary'] = [];
        $data['revenueDetails'] = [];
        $data['employeeRevenue'] = [];
        $data['bestSelling'] = [];

        if ($fromDate > $toDate) {
            $data['error'] = 'Khoảng thời gian không hợp lệ. Ngày bắt đầu phải trước ngày kết thúc.';
        } else {
            try {
                $statisticModel = $this->model('StatisticModel');
                $data['summary'] = $statisticModel->getRevenueSummary($fromDate, $toDate);
                $data['revenue'] = $statisticModel->getRevenue($fromDate, $toDate);
                $data['revenueDetails'] = $statisticModel->getRevenueDetails($fromDate, $toDate);
                $data['employeeRevenue'] = $statisticModel->getRevenueByEmployee($fromDate, $toDate);
                $data['bestSelling'] = $statisticModel->getBestSelling($fromDate, $toDate);
            } catch (Exception $e) {
                $data['error'] = 'Không thể kết nối cơ sở dữ liệu, vui lòng thử lại sau';
            }
        }
        
        $this->view('statistic/revenue', $data);
    }

    public function bestSelling() {
        $this->checkLogin();
        $this->checkRole('QuanLy');
        
        $defaultFromDate = (new DateTimeImmutable('today'))->modify('-8 months')->format('Y-m-d');
        $fromDate = $_GET['from_date'] ?? $defaultFromDate;
        $toDate   = $_GET['to_date'] ?? date('Y-m-d');
        
        $data['from_date'] = $fromDate;
        $data['to_date'] = $toDate;
        $data['medicines'] = [];

        if ($fromDate > $toDate) {
            $data['error'] = 'Khoảng thời gian không hợp lệ. Ngày bắt đầu phải trước ngày kết thúc.';
        } else {
            try {
                $statisticModel = $this->model('StatisticModel');
                $data['medicines'] = $statisticModel->getBestSelling($fromDate, $toDate);
                if (empty($data['medicines'])) {
                    $data['empty_message'] = 'Không có thuốc bán chạy trong khoảng thời gian đã chọn.';
                }
            } catch (Exception $e) {
                $data['error'] = 'Không thể kết nối cơ sở dữ liệu, vui lòng thử lại sau';
                $data['medicines'] = [];
            }
        }
        
        $this->view('statistic/best_selling', $data);
    }
}