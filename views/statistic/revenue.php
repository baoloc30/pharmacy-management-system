<div class="content-wrapper">

<!-- Header -->
<div style="background:#fff;border-radius:14px;box-shadow:0 2px 14px rgba(0,0,0,.07);overflow:hidden;margin-bottom:16px;">
  <div style="padding:16px 22px;background:linear-gradient(135deg,#1e40af,#2563eb);display:flex;align-items:center;gap:12px;">
    <div style="width:40px;height:40px;background:rgba(255,255,255,.2);border-radius:10px;display:flex;align-items:center;justify-content:center;">
      <i class="fas fa-chart-line" style="color:#fff;font-size:18px;"></i>
    </div>
    <div>
      <div style="font-size:18px;font-weight:900;color:#fff;text-transform:uppercase;letter-spacing:.6px;">Thống Kê Doanh Thu</div>
      <div style="font-size:12px;color:rgba(255,255,255,.8);margin-top:2px;">Báo cáo doanh thu theo ngày</div>
    </div>
  </div>
</div>

<!-- Filter -->
<div style="background:#fff;border-radius:14px;box-shadow:0 2px 14px rgba(0,0,0,.07);overflow:hidden;margin-bottom:16px;">
  <div style="padding:12px 20px;background:linear-gradient(135deg,#172554,#1d4ed8);display:flex;align-items:center;gap:8px;">
    <i class="fas fa-filter" style="color:#fff;font-size:13px;"></i>
    <span style="font-size:13px;font-weight:700;color:#fff;">Chọn khoảng thời gian (mặc định 8 tháng gần nhất)</span>
  </div>
  <div style="padding:16px 20px;">
    <form method="GET" action="" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;">
      <div style="flex:1;min-width:160px;">
        <label style="font-size:12px;font-weight:600;color:#374151;display:block;margin-bottom:5px;">Từ ngày <span style="color:#dc2626;">*</span></label>
        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date ?? '', ENT_QUOTES, 'UTF-8'); ?>" required
          style="width:100%;padding:8px 12px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:13px;outline:none;">
      </div>
      <div style="flex:1;min-width:160px;">
        <label style="font-size:12px;font-weight:600;color:#374151;display:block;margin-bottom:5px;">Đến ngày <span style="color:#dc2626;">*</span></label>
        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date ?? '', ENT_QUOTES, 'UTF-8'); ?>" required
          style="width:100%;padding:8px 12px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:13px;outline:none;">
      </div>
      <button type="submit" style="padding:8px 20px;background:linear-gradient(135deg,#1e40af,#2563eb);color:#fff;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:6px;">
        <i class="fas fa-chart-bar"></i> Xem thống kê
      </button>
    </form>
  </div>
</div>

<?php if (!empty($error)): ?>
<div role="alert" style="padding:12px 16px;margin-bottom:14px;background:#fef2f2;border:1px solid #fecaca;border-radius:10px;color:#b91c1c;font-size:13px;font-weight:600;">
  <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
</div>
<?php endif; ?>

<?php
$summary = array_merge(
  ['totalRevenue' => 0, 'totalInvoices' => 0, 'totalDiscount' => 0, 'totalQuantity' => 0],
  $summary ?? []
);
$totalRevenue = $summary['totalRevenue'];
$totalInvoices = $summary['totalInvoices'];
$totalDiscount = $summary['totalDiscount'];
$totalQuantity = $summary['totalQuantity'];
$averageInvoice = $totalInvoices > 0 ? $totalRevenue / $totalInvoices : 0;
$topProducts = array_slice($bestSelling ?? [], 0, 5);
$topEmployee = $employeeRevenue[0] ?? null;
$peakDay = null;
foreach ($revenue ?? [] as $day) {
  if ($peakDay === null || $day['doanhThu'] > $peakDay['doanhThu']) $peakDay = $day;
}
$dailyLabels = array_map(function($day) { return date('d/m', strtotime($day['ngay'])); }, $revenue ?? []);
$dailyValues = array_map(function($day) { return (float)$day['doanhThu']; }, $revenue ?? []);
$productLabels = array_map(function($product) { return $product['tenThuoc']; }, $topProducts);
$productValues = array_map(function($product) { return (int)$product['soLuongBan']; }, $topProducts);
$employeeChartRows = array_slice($employeeRevenue ?? [], 0, 5);
$employeeLabels = array_map(function($employee) { return $employee['tenNhanVien']; }, $employeeChartRows);
$employeeValues = array_map(function($employee) { return (float)$employee['doanhThu']; }, $employeeChartRows);
$otherEmployeeRevenue = array_sum(array_map(function($employee) { return (float)$employee['doanhThu']; }, array_slice($employeeRevenue ?? [], 5)));
if ($otherEmployeeRevenue > 0) {
  $employeeLabels[] = 'Nhân viên khác';
  $employeeValues[] = $otherEmployeeRevenue;
}
$chartJsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
?>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;margin-bottom:14px;">
  <?php
  $cards = [
    ['Tổng doanh thu', number_format($totalRevenue, 0, ',', '.') . ' đ', 'linear-gradient(135deg,#1e40af,#3b82f6)', 'fa-coins'],
    ['Số lượng đã bán', number_format($totalQuantity) . ' sp', 'linear-gradient(135deg,#16a34a,#10b981)', 'fa-capsules'],
    ['Tổng hóa đơn', number_format($totalInvoices) . ' phiếu', 'linear-gradient(135deg,#d97706,#f59e0b)', 'fa-receipt'],
    ['Trung bình / hóa đơn', number_format($averageInvoice, 0, ',', '.') . ' đ', 'linear-gradient(135deg,#7c3aed,#a855f7)', 'fa-users']
  ];
  foreach ($cards as $card):
  ?>
  <div style="padding:14px 16px;border-radius:12px;color:#fff;background:<?php echo $card[2]; ?>;box-shadow:0 4px 12px rgba(30,64,175,.15);">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <div>
        <div style="font-size:11px;font-weight:700;opacity:.85;text-transform:uppercase;"><?php echo $card[0]; ?></div>
        <div style="font-size:20px;font-weight:900;margin-top:5px;"><?php echo $card[1]; ?></div>
      </div>
      <i class="fas <?php echo $card[3]; ?>" style="font-size:24px;opacity:.22;"></i>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<section style="margin-bottom:14px;border-radius:12px;overflow:hidden;background:#e0f2fe;box-shadow:0 2px 10px rgba(0,0,0,.05);">
  <div style="padding:10px 14px;background:linear-gradient(90deg,#16a34a,#06b6d4);color:#fff;font-size:13px;font-weight:800;">
    <i class="fas fa-lightbulb"></i> Phân tích & nhận xét từ dữ liệu
  </div>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:10px;padding:12px;">
    <div style="padding:10px;background:rgba(255,255,255,.8);border-radius:9px;font-size:12px;color:#334155;">
      <strong style="display:block;margin-bottom:4px;color:#1e40af;">Đỉnh điểm doanh thu</strong>
      <?php if ($peakDay): ?>
        Ngày <?php echo date('d/m/Y', strtotime($peakDay['ngay'])); ?> đạt <strong><?php echo number_format($peakDay['doanhThu'], 0, ',', '.'); ?> đ</strong>.
      <?php else: ?>Chưa có dữ liệu doanh thu trong khoảng này.<?php endif; ?>
    </div>
    <div style="padding:10px;background:rgba(255,255,255,.8);border-radius:9px;font-size:12px;color:#334155;">
      <strong style="display:block;margin-bottom:4px;color:#15803d;">Sản phẩm chủ lực</strong>
      <?php if (!empty($topProducts)): ?>
        <?php echo htmlspecialchars($topProducts[0]['tenThuoc'], ENT_QUOTES, 'UTF-8'); ?> bán được
        <strong><?php echo number_format($topProducts[0]['soLuongBan']); ?> sản phẩm</strong>.
      <?php else: ?>Chưa có sản phẩm bán ra trong khoảng này.<?php endif; ?>
    </div>
    <div style="padding:10px;background:rgba(255,255,255,.8);border-radius:9px;font-size:12px;color:#334155;">
      <strong style="display:block;margin-bottom:4px;color:#c2410c;">Hiệu suất nhân viên</strong>
      <?php if ($topEmployee): ?>
        <?php echo htmlspecialchars($topEmployee['tenNhanVien'], ENT_QUOTES, 'UTF-8'); ?> dẫn đầu với
        <strong><?php echo number_format($topEmployee['doanhThu'], 0, ',', '.'); ?> đ</strong> doanh thu.
      <?php else: ?>Chưa có dữ liệu nhân viên trong khoảng này.<?php endif; ?>
    </div>
  </div>
</section>

<section style="margin-bottom:14px;background:#fff;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.07);overflow:hidden;">
  <div style="padding:10px 14px;background:linear-gradient(135deg,#172554,#1d4ed8);color:#fff;font-size:13px;font-weight:700;">
    <i class="fas fa-chart-line"></i> Xu hướng doanh thu theo thời gian
  </div>
  <div style="height:260px;padding:14px;"><canvas id="dailyRevenueChart"></canvas></div>
</section>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px;margin-bottom:14px;">
  <section style="background:#fff;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.07);overflow:hidden;">
    <div style="padding:10px 14px;background:linear-gradient(135deg,#172554,#1d4ed8);color:#fff;font-size:13px;font-weight:700;">
      <i class="fas fa-capsules"></i> Top 5 sản phẩm bán chạy
    </div>
    <div style="height:250px;padding:12px;"><canvas id="topProductsChart"></canvas></div>
  </section>
  <section style="background:#fff;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.07);overflow:hidden;">
    <div style="padding:10px 14px;background:linear-gradient(135deg,#172554,#1d4ed8);color:#fff;font-size:13px;font-weight:700;">
      <i class="fas fa-users"></i> Tỷ trọng theo nhân viên
    </div>
    <div style="height:250px;padding:12px;"><canvas id="employeeRevenueChart"></canvas></div>
  </section>
</div>

<section style="background:#fff;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.07);overflow:hidden;">
  <div style="padding:10px 14px;background:linear-gradient(135deg,#172554,#1d4ed8);color:#fff;font-size:13px;font-weight:700;">
    <i class="fas fa-list"></i> Bảng chi tiết giao dịch bán hàng
  </div>
  <div style="max-height:440px;overflow:auto;">
    <table style="width:100%;border-collapse:collapse;min-width:720px;">
      <thead style="position:sticky;top:0;background:#1e40af;color:#fff;">
        <tr>
          <th style="padding:10px 12px;text-align:left;font-size:11px;">Mã HĐ</th>
          <th style="padding:10px 12px;text-align:left;font-size:11px;">Ngày</th>
          <th style="padding:10px 12px;text-align:left;font-size:11px;">Nhân viên</th>
          <th style="padding:10px 12px;text-align:left;font-size:11px;">Tên thuốc</th>
          <th style="padding:10px 12px;text-align:right;font-size:11px;">Số lượng</th>
          <th style="padding:10px 12px;text-align:right;font-size:11px;">Doanh thu</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($revenueDetails)): ?>
        <tr><td colspan="6" style="padding:28px;text-align:center;color:#64748b;">Không có dữ liệu trong khoảng thời gian đã chọn.</td></tr>
        <?php else: foreach ($revenueDetails as $i => $detail): $rowBg = $i % 2 === 0 ? '#fff' : '#f0f7ff'; ?>
        <tr style="background:<?php echo $rowBg; ?>;">
          <td style="padding:9px 12px;font-size:12px;font-weight:700;color:#1d4ed8;"><?php echo htmlspecialchars($detail['maHoaDon'], ENT_QUOTES, 'UTF-8'); ?></td>
          <td style="padding:9px 12px;font-size:12px;color:#475569;white-space:nowrap;"><?php echo date('d/m/Y', strtotime($detail['ngayLap'])); ?></td>
          <td style="padding:9px 12px;font-size:12px;color:#475569;"><?php echo htmlspecialchars($detail['tenNhanVien'], ENT_QUOTES, 'UTF-8'); ?></td>
          <td style="padding:9px 12px;font-size:12px;color:#334155;"><?php echo htmlspecialchars($detail['tenThuoc'], ENT_QUOTES, 'UTF-8'); ?></td>
          <td style="padding:9px 12px;font-size:12px;text-align:right;"><?php echo number_format($detail['soLuong']); ?></td>
          <td style="padding:9px 12px;font-size:12px;text-align:right;font-weight:700;color:#15803d;white-space:nowrap;"><?php echo number_format($detail['doanhThu'], 0, ',', '.'); ?> đ</td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const dailyLabels = <?php echo json_encode($dailyLabels, $chartJsonFlags); ?>;
const dailyValues = <?php echo json_encode($dailyValues, $chartJsonFlags); ?>;
new Chart(document.getElementById('dailyRevenueChart'), {
  type: 'line',
  data: { labels: dailyLabels, datasets: [{ label: 'Doanh thu', data: dailyValues, borderColor: '#16a34a', backgroundColor: 'rgba(34,197,94,.12)', fill: true, tension: .3, pointRadius: 3 }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { callback: value => new Intl.NumberFormat('vi-VN').format(value) + ' đ' } } } }
});
new Chart(document.getElementById('topProductsChart'), {
  type: 'bar',
  data: { labels: <?php echo json_encode($productLabels, $chartJsonFlags); ?>, datasets: [{ data: <?php echo json_encode($productValues, $chartJsonFlags); ?>, backgroundColor: ['#06b6d4','#22c55e','#f59e0b','#8b5cf6','#f97316'], borderRadius: 5 }] },
  options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true } } }
});
new Chart(document.getElementById('employeeRevenueChart'), {
  type: 'doughnut',
  data: { labels: <?php echo json_encode($employeeLabels, $chartJsonFlags); ?>, datasets: [{ data: <?php echo json_encode($employeeValues, $chartJsonFlags); ?>, backgroundColor: ['#0ea5e9','#22c55e','#f59e0b','#a855f7','#f97316','#14b8a6'] }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right' } } }
});
</script>

</div>
