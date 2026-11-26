<div class="content-wrapper">

    <!-- Thông báo -->
    <?php if (!empty($success)): ?>
        <div id="sysSuccessBanner" style="margin-bottom:16px;padding:12px 16px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;color:#15803d;font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;transition:opacity 0.5s ease;box-shadow:0 2px 8px rgba(0,0,0,.04);">
            <i class="fas fa-check-circle" style="font-size:15px;"></i> <?= htmlspecialchars($success) ?>
        </div>
        <script>
            setTimeout(() => {
                let msg = document.getElementById('sysSuccessBanner');
                if (msg) {
                    msg.style.opacity = '0';
                    setTimeout(() => msg.style.display = 'none', 500);
                }
            }, 3000);
        </script>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div id="sysErrorBanner" style="margin-bottom:16px;padding:12px 16px;background:#fef2f2;border:1px solid #fecaca;border-radius:10px;color:#b91c1c;font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;transition:opacity 0.5s ease;box-shadow:0 2px 8px rgba(0,0,0,.04);">
            <i class="fas fa-exclamation-triangle" style="font-size:15px;"></i> <?= htmlspecialchars($error) ?>
        </div>
        <script>
            setTimeout(() => {
                let err = document.getElementById('sysErrorBanner');
                if (err) {
                    err.style.opacity = '0';
                    setTimeout(() => err.style.display = 'none', 500);
                }
            }, 3000);
        </script>
    <?php endif; ?>

    <!-- Header -->
    <div style="background:#fff;border-radius:14px;box-shadow:0 2px 14px rgba(0,0,0,.07);overflow:hidden;margin-bottom:16px;">
        <div style="padding:16px 22px;background:linear-gradient(135deg,#1e40af,#2563eb);display:flex;align-items:center;gap:12px;">
            <div style="width:40px;height:40px;background:rgba(255,255,255,.2);border-radius:10px;display:flex;align-items:center;justify-content:center;">
                <i class="fas fa-clipboard-list" style="color:#fff;font-size:18px;"></i>
            </div>
            <div>
                <div style="font-size:18px;font-weight:900;color:#fff;text-transform:uppercase;letter-spacing:.6px;">Phiếu Đề Xuất Chờ Duyệt</div>
                <div style="font-size:12px;color:rgba(255,255,255,.8);margin-top:2px;">Xét duyệt các phiếu do AI tự động tạo</div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div style="background:#fff;border-radius:14px;box-shadow:0 2px 14px rgba(0,0,0,.07);overflow:hidden;">
        <div style="padding:12px 20px;background:linear-gradient(135deg,#172554,#1d4ed8);display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:13px;font-weight:700;color:#fff;"><?= count($pending_imports ?? []) ?> phiếu chờ duyệt</span>
        </div>
        <div style="max-height: 400px; overflow-y: auto; overflow-x: auto;">
            <?php if (empty($pending_imports)): ?>
                <div style="padding:40px;text-align:center;color:#94a3b8;font-size:13px;"><i class="fas fa-check-circle" style="font-size:20px;margin-bottom:10px;display:block;color:#15803d;"></i>Không có phiếu đề xuất nào cần xử lý.</div>
            <?php else: ?>
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <thead style="position: sticky; top: 0; z-index: 10; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                        <tr style="background:linear-gradient(135deg,#172554,#1d4ed8);">
                            <th style="padding:10px 16px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;white-space:nowrap;text-align:center;">Mã Phiếu</th>
                            <th style="padding:10px 16px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;white-space:nowrap;">Ngày lập</th>
                            <th style="padding:10px 16px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;white-space:nowrap;">Nhà cung cấp</th>
                            <th style="padding:10px 16px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;white-space:nowrap;text-align:right;">Tổng tiền dự kiến</th>
                            <th style="padding:10px 16px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;white-space:nowrap;">Ghi chú</th>
                            <th style="padding:10px 16px;font-size:11px;font-weight:700;color:#fff;text-transform:uppercase;white-space:nowrap;text-align:center;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_imports as $i => $p): ?>
                            <?php $rowBg = $i % 2 === 0 ? '#fff' : '#f0f7ff'; ?>
                            <tr style="background:<?= $rowBg ?>;" onmouseover="this.style.background='#dbeafe'" onmouseout="this.style.background='<?= $rowBg ?>'">
                                <td style="padding:12px 16px;text-align:center;">
                                    <span style="background:#1e293b;color:#fff;padding:4px 8px;border-radius:6px;font-size:12px;font-weight:600;"><?= htmlspecialchars($p['maPhieu']) ?></span>
                                </td>
                                <td style="padding:12px 16px;font-size:13px;color:#475569;white-space:nowrap;">
                                    <i class="far fa-clock" style="margin-right:4px;"></i> <?= date('d/m/Y H:i', strtotime($p['ngayLap'])) ?>
                                </td>
                                <td style="padding:12px 16px;">
                                    <select id="ncc_<?= $p['maPhieuNK'] ?>" style="width:100%; max-width:250px; padding:6px 10px; border:1.5px solid #cbd5e1; border-radius:7px; font-size:12.5px; font-weight:600; color:#1e293b; outline:none; cursor:pointer;">
                                        <?php foreach ($suppliers ?? [] as $s): ?>
                                            <option value="<?= $s['maNhaCC'] ?>" <?= $s['maNhaCC'] == $p['maNhaCC'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($s['tenNhaCC']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td style="padding:12px 16px;font-size:14px;font-weight:700;color:#dc2626;text-align:right;white-space:nowrap;">
                                    <?= number_format($p['tongTien'], 0, ',', '.') ?> đ
                                </td>
                                <td style="padding:12px 16px;font-size:12px;color:#64748b;"><?= htmlspecialchars($p['ghiChu'] ?? '') ?></td>
                                <td style="padding:12px 16px;text-align:center;">
                                    <div style="display:flex;justify-content:center;gap:6px;">
                                        <!-- Nút Xem chi tiết phiếu trước khi duyệt -->
                                        <button onclick="viewPendingDetail(<?= $p['maPhieuNK'] ?>)"
                                            style="border:none;cursor:pointer;padding:6px 12px;border-radius:7px;background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;font-size:12px;font-weight:700;transition:0.2s;"
                                            onmouseover="this.style.background='#dbeafe'" onmouseout="this.style.background='#eff6ff'">
                                            <i class="fas fa-eye" style="margin-right:4px;"></i>Chi tiết
                                        </button>
                                        <!-- Nút gọi Popup Duyệt -->
                                        <button onclick="openApproveModal(<?= $p['maPhieuNK'] ?>)"
                                            style="border:none;cursor:pointer;padding:6px 12px;border-radius:7px;background:linear-gradient(135deg,#15803d,#16a34a);color:#fff;font-size:12px;font-weight:700;box-shadow:0 2px 5px rgba(21,128,61,.3);">
                                            <i class="fas fa-check" style="margin-right:4px;"></i>Duyệt
                                        </button>

                                        <!-- Nút gọi Popup Hủy -->
                                        <button onclick="openCancelModal(<?= $p['maPhieuNK'] ?>)"
                                            style="border:none;cursor:pointer;padding:6px 12px;border-radius:7px;background:linear-gradient(135deg,#dc2626,#ef4444);color:#fff;font-size:12px;font-weight:700;box-shadow:0 2px 5px rgba(220,38,38,.3);">
                                            <i class="fas fa-times" style="margin-right:4px;"></i>Hủy
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- ========== GIAO DIỆN POPUP XEM CHI TIẾT PHIẾU ĐỀ XUẤT ========== -->
    <div id="detailOverlay" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.6);backdrop-filter:blur(4px);z-index:9999;align-items:center;justify-content:center;">
        <div style="background:#fff;border-radius:14px;width:100%;max-width:650px;overflow:hidden;box-shadow:0 24px 64px rgba(0,0,0,.25);">
            <div style="padding:16px 24px;background:linear-gradient(135deg,#1e40af,#2563eb);display:flex;align-items:center;justify-content:space-between;">
                <div style="color:#fff;font-size:15px;font-weight:800;text-transform:uppercase;">
                    <i class="fas fa-file-invoice" style="margin-right:6px;"></i> Chi Tiết Phiếu Đề Xuất Nhập Kho
                </div>
                <i class="fas fa-times" onclick="document.getElementById('detailOverlay').style.display='none'" style="color:#fff;font-size:18px;cursor:pointer;"></i>
            </div>
            <div id="detailContent" style="padding:24px; max-height:65vh; overflow-y:auto;"></div>
            <div style="padding:14px 24px;background:#f8fafc;border-top:1px solid #e2e8f0;display:flex;justify-content:flex-end;gap:10px;">
                <button onclick="document.getElementById('detailOverlay').style.display='none'" style="padding:8px 20px;border-radius:8px;background:#fff;border:1.5px solid #cbd5e1;color:#475569;font-weight:700;cursor:pointer;">Đóng</button>
            </div>
        </div>
    </div>

    <script>
        function viewPendingDetail(maPhieuNK) {
            document.getElementById('detailOverlay').style.display = 'flex';
            document.getElementById('detailContent').innerHTML = '<div style="text-align:center; padding:30px; color:#64748b;"><i class="fas fa-spinner fa-spin" style="font-size:24px; margin-bottom:10px;"></i><br>Đang tải danh sách thuốc đề xuất...</div>';

            // Lấy tên Nhà cung cấp đang được chọn trực tiếp từ dropdown trên dòng tương ứng
            let nccSelect = document.getElementById('ncc_' + maPhieuNK);
            let selectedNccName = nccSelect ? nccSelect.options[nccSelect.selectedIndex].text.trim() : '';

            fetch('<?= BASE_URL ?>warehouse/ajaxGetDetail?id=' + maPhieuNK + '&type=PhieuNhap')
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    let data = res.data;
                    let displayDoiTac = selectedNccName || data.doiTac || 'Chưa chọn';

                    let html = `
                        <div style="margin-bottom:18px; display:grid; grid-template-columns:1fr 1fr; gap:12px; font-size:13px; background:#f8fafc; padding:14px 16px; border-radius:10px; border:1px dashed #cbd5e1;">
                            <div><span style="color:#64748b;">Mã phiếu:</span> <b style="color:#1e293b;">${data.maSo || 'N/A'}</b></div>
                            <div><span style="color:#64748b;">Người lập:</span> <b style="color:#1e293b;">${data.tenNhanVien}</b></div>
                            <div><span style="color:#64748b;">NCC dự kiến:</span> <b style="color:#1e293b;">${displayDoiTac}</b></div>
                            <div><span style="color:#64748b;">Tổng tiền dự kiến:</span> <b style="color:#dc2626; font-size:15px;">${new Intl.NumberFormat('vi-VN').format(data.tongTien)} đ</b></div>
                        </div>
                        <table style="width:100%; border-collapse:collapse; font-size:13px;">
                            <thead>
                                <tr style="background:#f1f5f9; border-bottom:2px solid #cbd5e1;">
                                    <th style="padding:10px; text-align:left; color:#334155;">Tên thuốc</th>
                                    <th style="padding:10px; text-align:center; color:#334155;">ĐVT</th>
                                    <th style="padding:10px; text-align:center; color:#334155;">SL đề xuất</th>
                                    <th style="padding:10px; text-align:right; color:#334155;">Đơn giá nhập</th>
                                    <th style="padding:10px; text-align:right; color:#334155;">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                    `;

                    data.chi_tiet.forEach(item => {
                        html += `
                            <tr style="border-bottom:1px solid #e2e8f0;">
                                <td style="padding:10px; color:#1e293b; font-weight:600;">${item.tenThuoc}</td>
                                <td style="padding:10px; text-align:center; color:#64748b;">${item.dvt || '---'}</td>
                                <td style="padding:10px; text-align:center; font-weight:800; color:#2563eb;">+${item.soLuong}</td>
                                <td style="padding:10px; text-align:right; color:#64748b;">${new Intl.NumberFormat('vi-VN').format(item.gia)} đ</td>
                                <td style="padding:10px; text-align:right; font-weight:700; color:#15803d;">${new Intl.NumberFormat('vi-VN').format(item.thanhTien)} đ</td>
                            </tr>
                        `;
                    });

                    html += `</tbody></table>`;
                    document.getElementById('detailContent').innerHTML = html;
                } else {
                    document.getElementById('detailContent').innerHTML = `<div style="color:#dc2626; text-align:center; padding:20px; font-weight:700;"><i class="fas fa-exclamation-triangle"></i> ${res.message}</div>`;
                }
            });
        }

        document.getElementById('detailOverlay').addEventListener('click', function(e) {
            if (e.target === this) this.style.display = 'none';
        });
    </script>

    <!-- ========== GIAO DIỆN POPUP XÁC NHẬN DUYỆT ========== -->
    <div id="approveOverlay" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.6);backdrop-filter:blur(4px);z-index:9999;align-items:center;justify-content:center;">
        <div style="background:#fff;border-radius:16px;width:100%;max-width:440px;overflow:hidden;box-shadow:0 24px 64px rgba(0,0,0,.25);">
            <div style="padding:14px 20px;background:linear-gradient(135deg,#15803d,#16a34a);display:flex;align-items:center;gap:10px;">
                <i class="fas fa-check-circle" style="color:#fff;font-size:15px;"></i>
                <span style="font-size:14px;font-weight:700;color:#fff;">Xác nhận duyệt phiếu</span>
            </div>
            <div style="padding:18px 22px;font-size:13px;color:#374151;line-height:1.5;">
                Bạn có chắc chắn muốn <b>ĐỒNG Ý</b> duyệt phiếu này và tự động đẩy lượng hàng vào tồn kho chính thức không?
            </div>
            <div style="padding:10px 22px 18px;display:flex;gap:10px;justify-content:flex-end;">
                <button onclick="document.getElementById('approveOverlay').style.display='none'" style="padding:8px 18px;border-radius:8px;font-size:13px;font-weight:600;background:#f1f5f9;color:#64748b;border:1.5px solid #e2e8f0;cursor:pointer;">Đóng</button>
                <button id="btnConfirmApprove" style="padding:8px 18px;border-radius:8px;font-size:13px;font-weight:700;background:linear-gradient(135deg,#15803d,#16a34a);color:#fff;border:none;cursor:pointer;">
                    <i class="fas fa-check"></i> Duyệt Hàng
                </button>
            </div>
        </div>
    </div>

    <!-- ========== GIAO DIỆN POPUP XÁC NHẬN HỦY ========== -->
    <div id="cancelOverlay" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.6);backdrop-filter:blur(4px);z-index:9999;align-items:center;justify-content:center;">
        <div style="background:#fff;border-radius:16px;width:100%;max-width:440px;overflow:hidden;box-shadow:0 24px 64px rgba(0,0,0,.25);">
            <div style="padding:14px 20px;background:linear-gradient(135deg,#dc2626,#ef4444);display:flex;align-items:center;gap:10px;">
                <i class="fas fa-exclamation-triangle" style="color:#fff;font-size:15px;"></i>
                <span style="font-size:14px;font-weight:700;color:#fff;">Cảnh báo hủy phiếu</span>
            </div>
            <div style="padding:18px 22px;font-size:13px;color:#374151;line-height:1.5;">
                Bạn có chắc chắn muốn <b>TỪ CHỐI</b> đề xuất này? Phiếu sẽ bị hủy và không thể khôi phục lại.
            </div>
            <div style="padding:10px 22px 18px;display:flex;gap:10px;justify-content:flex-end;">
                <button onclick="document.getElementById('cancelOverlay').style.display='none'" style="padding:8px 18px;border-radius:8px;font-size:13px;font-weight:600;background:#f1f5f9;color:#64748b;border:1.5px solid #e2e8f0;cursor:pointer;">Đóng</button>
                <button id="btnConfirmCancel" style="padding:8px 18px;border-radius:8px;font-size:13px;font-weight:700;background:linear-gradient(135deg,#dc2626,#ef4444);color:#fff;border:none;cursor:pointer;">
                    <i class="fas fa-times"></i> Xác nhận Hủy
                </button>
            </div>
        </div>
    </div>

    <!-- ========== XỬ LÝ SỰ KIỆN ========== -->
    <script>
        let currentApproveId = null;
        let currentCancelId = null;

        // Xử lý nút Duyệt
        function openApproveModal(maPhieu) {
            currentApproveId = maPhieu;
            document.getElementById('approveOverlay').style.display = 'flex';
        }
        document.getElementById('btnConfirmApprove').addEventListener('click', function() {
            if (currentApproveId) {
                let maNhaCC = document.getElementById('ncc_' + currentApproveId).value;
                window.location.href = '<?= BASE_URL ?>warehouse/approve?id=' + currentApproveId + '&nha_cc=' + maNhaCC;
            }
        });

        // Xử lý nút Hủy
        function openCancelModal(maPhieu) {
            currentCancelId = maPhieu;
            document.getElementById('cancelOverlay').style.display = 'flex';
        }
        document.getElementById('btnConfirmCancel').addEventListener('click', function() {
            if (currentCancelId) {
                window.location.href = '<?= BASE_URL ?>warehouse/cancel?id=' + currentCancelId;
            }
        });

        // Click ra ngoài khoảng tối để đóng Popup
        document.getElementById('approveOverlay').addEventListener('click', function(e) {
            if (e.target === this) this.style.display = 'none';
        });
        document.getElementById('cancelOverlay').addEventListener('click', function(e) {
            if (e.target === this) this.style.display = 'none';
        });
    </script>
</div>