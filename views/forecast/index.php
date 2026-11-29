<div class="content-wrapper">

    <!-- CSS Thanh cuộn và Huy hiệu -->
    <style>
      ::-webkit-scrollbar { width: 6px; height: 6px; }
      ::-webkit-scrollbar-track { background: transparent; }
      ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
      ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
      .badge-ai {
        display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px;
        border-radius: 20px; font-size: 11px; font-weight: 800; text-transform: uppercase;
      }
    </style>

    <!-- Thông báo -->
    <?php if (!empty($_SESSION['success'])): ?>
        <div id="sysSuccessBanner" style="margin-bottom:16px;padding:12px 16px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;color:#15803d;font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;box-shadow:0 2px 8px rgba(0,0,0,.04);">
            <i class="fas fa-check-circle" style="font-size:15px;"></i> <?= htmlspecialchars($_SESSION['success']) ?>
        </div>
        <script>
            setTimeout(() => {
                let msg = document.getElementById('sysSuccessBanner');
                if (msg) msg.style.display = 'none';
            }, 3000);
        </script>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <!-- Header -->
    <div style="background:#fff;border-radius:14px;box-shadow:0 2px 14px rgba(0,0,0,.07);overflow:hidden;margin-bottom:16px;">
        <div style="padding:16px 22px;background:linear-gradient(135deg,#1e40af,#2563eb);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:42px;height:42px;background:rgba(255,255,255,.2);border-radius:10px;display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-brain" style="color:#fff;font-size:20px;"></i>
                </div>
                <div>
                    <div style="font-size:18px;font-weight:900;color:#fff;text-transform:uppercase;letter-spacing:.6px;">
                        Dự Báo Nhập Kho Thông Minh (Machine Learning)
                    </div>
                    <div style="font-size:12px;color:rgba(255,255,255,.8);margin-top:2px;">
                        Mô hình Random Forest Regressor & Đa biến trễ chuỗi thời gian (Lag 1, 2, 7)
                    </div>
                </div>
            </div>
            
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <a href="<?= BASE_URL ?>forecast/index?refresh=1"
                    style="display:inline-flex;align-items:center;gap:7px;padding:10px 16px;border-radius:9px;background:rgba(255,255,255,.16);color:#fff;font-size:13px;font-weight:700;border:1px solid rgba(255,255,255,.35);text-decoration:none;">
                    <i class="fas fa-sync-alt"></i> Làm mới dự báo
                </a>

                <?php if (!empty($suggestions)): ?>
                    <a href="<?= BASE_URL ?>forecast/autoCreate"
                        style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;border-radius:9px;background:linear-gradient(135deg,#d97706,#f59e0b);color:#fff;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 2px 8px rgba(217,119,6,.4);text-decoration:none;">
                        <i class="fas fa-file-invoice"></i> Tạo Đề Xuất Nhập Kho
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Khối thẻ trạng thái AI -->
    <?php 
        $isAiOnline = !empty($forecastMeta['serviceOnline']);
        $fromCache  = !empty($forecastMeta['fromCache']);
        $cachedAt   = $forecastMeta['cachedAt'] ?? null;
    ?>
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-bottom:16px;">
        <div style="background:#fff; padding:16px 20px; border-radius:12px; border:1px solid #e2e8f0; display:flex; align-items:center; gap:14px;">
            <div style="width:42px; height:42px; border-radius:10px; background:#eff6ff; color:#2563eb; display:flex; align-items:center; justify-content:center; font-size:18px;">
                <i class="fas fa-microchip"></i>
            </div>
            <div>
                <div style="font-size:11px; color:#64748b; font-weight:700; text-transform:uppercase;">Trạng thái mô hình</div>
                <div style="font-size:14px; font-weight:800; color:<?= $isAiOnline ? '#15803d' : '#d97706' ?>;">
                    <?= $isAiOnline ? 'AI Engine Online' : 'Chế độ Fallback' ?>
                </div>
                <?php if ($cachedAt): ?>
                    <div style="font-size:11px; color:#64748b; margin-top:2px;">
                        <?= $fromCache ? 'Cache lúc ' : 'Cập nhật lúc ' ?><?= htmlspecialchars($cachedAt) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div style="background:#fff; padding:16px 20px; border-radius:12px; border:1px solid #e2e8f0; display:flex; align-items:center; gap:14px;">
            <div style="width:42px; height:42px; border-radius:10px; background:#fef2f2; color:#dc2626; display:flex; align-items:center; justify-content:center; font-size:18px;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div>
                <div style="font-size:11px; color:#64748b; font-weight:700; text-transform:uppercase;">Cần nhập gấp</div>
                <div style="font-size:16px; font-weight:800; color:#dc2626;"><?= count($suggestions) ?> mặt hàng</div>
            </div>
        </div>

        <div style="background:#fff; padding:16px 20px; border-radius:12px; border:1px solid #e2e8f0; display:flex; align-items:center; gap:14px;">
            <div style="width:42px; height:42px; border-radius:10px; background:#f0fdf4; color:#15803d; display:flex; align-items:center; justify-content:center; font-size:18px;">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div>
                <div style="font-size:11px; color:#64748b; font-weight:700; text-transform:uppercase;">Chu kỳ dự báo</div>
                <div style="font-size:15px; font-weight:800; color:#1e293b;">14 ngày tới</div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div style="background:#fff;border-radius:14px;box-shadow:0 2px 14px rgba(0,0,0,.07);overflow:hidden;">
        <div style="padding:14px 20px;background:linear-gradient(135deg,#172554,#1d4ed8);display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:14px;font-weight:500;color:#fff;">
                <i class="fas fa-list me-2"></i> Danh sách mặt hàng chạm ngưỡng đặt hàng lại (ROP)
            </span>
            <span style="font-size:12px;color:rgba(255,255,255,.8);">Lead Time: 3 ngày · Tồn an toàn: 5 sp</span>
        </div>

        <div style="padding: 20px;">
            <div style="max-height: 520px; overflow-y: auto; overflow-x: auto;">
                <?php if (empty($suggestions)): ?>
                    <div style="padding:40px;text-align:center;color:#15803d;font-size:14px;font-weight:600;">
                        <i class="fas fa-shield-alt" style="font-size:32px;margin-bottom:10px;display:block;"></i>
                        Kho hàng an toàn. Chưa có thuốc nào chạm ngưỡng ROP.
                    </div>
                <?php else: ?>
                    <table style="width:100%;border-collapse:collapse;font-size:13px;min-width:850px;">
                        <thead style="position: sticky; top: 0; z-index: 10; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                            <tr>
                                <th style="padding:11px 14px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;text-align:center;background:#1d4ed8;">Mã</th>
                                <th style="padding:11px 14px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;text-align:left;background:#1d4ed8;">Tên thuốc</th>
                                <th style="padding:11px 14px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;text-align:center;background:#1d4ed8;">Tồn kho</th>
                                <th style="padding:11px 14px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;text-align:center;background:#1d4ed8;">Tốc độ bán (AI)</th>
                                <th style="padding:11px 14px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;text-align:center;background:#1d4ed8;">Xu hướng</th>
                                <th style="padding:11px 14px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;text-align:center;background:#1d4ed8;">Ngưỡng ROP</th>
                                <th style="padding:11px 14px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;text-align:center;background:#1d4ed8;">AI Đề xuất nhập (+14 ngày)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($suggestions as $i => $item): ?>
                                <?php 
                                    $rowBg = $i % 2 === 0 ? '#fff' : '#f8fafc'; 
                                    $trendColor = '#64748b';
                                    $trendBg = '#f1f5f9';
                                    if ($item['trend'] === 'TĂNG MẠNH') {
                                        $trendColor = '#dc2626'; $trendBg = '#fef2f2';
                                    } elseif ($item['trend'] === 'GIẢM DỐC') {
                                        $trendColor = '#2563eb'; $trendBg = '#eff6ff';
                                    }
                                ?>
                                <tr style="background:<?= $rowBg ?>; transition:background .15s;" 
                                    onmouseover="this.style.background='#eff6ff'" 
                                    onmouseout="this.style.background='<?= $rowBg ?>'">
                                    <td style="padding:12px 14px;font-size:13px;color:#64748b;text-align:center;font-weight:600;">
                                        #<?= htmlspecialchars($item['maThuoc']) ?>
                                    </td>
                                    <td style="padding:12px 14px;">
                                        <div style="font-weight:700;color:#1e293b;"><?= htmlspecialchars($item['tenThuoc']) ?></div>
                                        <div style="font-size:11px;color:#64748b;margin-top:2px;">
                                            <?= htmlspecialchars($item['model_name']) ?>
                                            <?php if ($item['is_ai']): ?>
                                                · <span style="color:#15803d;font-weight:700;">MAE: <?= $item['mae'] ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td style="padding:12px 14px;text-align:center;">
                                        <span style="background:#fef2f2;color:#dc2626;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:800;border:1px solid #fecaca;">
                                            <?= htmlspecialchars($item['tonKhoHienTai']) ?> <?= htmlspecialchars($item['donViTinh']) ?>
                                        </span>
                                    </td>
                                    <td style="padding:12px 14px;font-size:13px;color:#1e293b;text-align:center;font-weight:700;">
                                        <?= htmlspecialchars($item['tocDoBan']) ?> <span style="font-size:11px;color:#64748b;font-weight:400;">sp/ngày</span>
                                    </td>
                                    <td style="padding:12px 14px;text-align:center;">
                                        <span class="badge-ai" style="background:<?= $trendBg ?>;color:<?= $trendColor ?>;border:1px solid <?= $trendColor ?>40;">
                                            <i class="fas fa-chart-line"></i> <?= htmlspecialchars($item['trend']) ?>
                                        </span>
                                    </td>
                                    <td style="padding:12px 14px;text-align:center;">
                                        <span style="background:#fffbeb;color:#b45309;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:800;border:1px solid #fde68a;">
                                            <?= htmlspecialchars($item['diemROP']) ?>
                                        </span>
                                    </td>
                                    <td style="padding:12px 14px;text-align:center;font-size:16px;font-weight:900;color:#15803d;">
                                        +<?= htmlspecialchars($item['soLuongDeXuatNhap']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>