<?php
session_start();
include 'google_config.php'; 

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit();
}

$admin_name = $_SESSION['user_name'] ?? "Admin";
$pending_count = 0;
$emergency_new = 0;
$total_students = 0;
$all_records = []; // Simpan semua rekod untuk popup

// Approval status counters
$kj_approved = 0;
$kj_pending = 0;
$kj_rejected = 0;
$kp_approved = 0;
$kp_pending = 0;
$kp_rejected = 0;
$approval_records = []; // Untuk detail approval status

try {
    $service = getSheetsService();
    $idAcc = $spreadsheetIds['accounts']; 
    $idLeave = $spreadsheetIds['leave_applications']; 

    // 1. Tarik Jumlah Pelajar
    $responseAcc = $service->spreadsheets_values->get($idAcc, 'acc!I:I');
    $accRows = $responseAcc->getValues();
    if ($accRows) { $total_students = count($accRows) - 1; }

    // 2. Kira status permohonan & simpan rekod untuk popup
    $responseLeave = $service->spreadsheets_values->get($idLeave, 'belalang!A:N');
    $leaveRows = $responseLeave->getValues();

    if ($leaveRows) {
        foreach ($leaveRows as $index => $row) {
            if ($index == 0) continue; 

            // Simpan data untuk paparan popup (Nama, Matrik, Jenis, Tarikh, Hari, Status)
            $all_records[] = [
                'name'    => $row[1] ?? 'N/A',
                'matric'  => $row[2] ?? 'N/A',
                'type'    => $row[3] ?? 'N/A',
                'date'    => ($row[4] ?? '') . ' - ' . ($row[5] ?? ''),
                'days'    => $row[6] ?? '0',
                'status'  => $row[11] ?? 'Pending'
            ];

            // Kolum M = KJ status, Kolum N = KP status
            $kj_status = isset($row[12]) ? trim($row[12]) : 'Pending';
            $kp_status = isset($row[13]) ? trim($row[13]) : 'Pending';

            // Simpan approval details
            $approval_records[] = [
                'name'      => $row[1] ?? 'N/A',
                'matric'    => $row[2] ?? 'N/A',
                'type'      => $row[3] ?? 'N/A',
                'date'      => ($row[4] ?? '') . ' - ' . ($row[5] ?? ''),
                'kj_status' => $kj_status,
                'kp_status' => $kp_status
            ];

            // Kira KJ status
            if ($kj_status === "Approved") {
                $kj_approved++;
            } elseif ($kj_status === "Rejected") {
                $kj_rejected++;
            } else {
                $kj_pending++;
            }

            // Kira KP status
            if ($kp_status === "Approved") {
                $kp_approved++;
            } elseif ($kp_status === "Rejected") {
                $kp_rejected++;
            } else {
                $kp_pending++;
            }

            $status = isset($row[11]) ? trim($row[11]) : '';
            if ($status === "Pending") {
                $pending_count++;
                $category = isset($row[3]) ? trim($row[3]) : '';
                if (in_array($category, ["Emergency", "Kecemasan"])) {
                    $emergency_new++;
                }
            }
        }
    }
} catch (Exception $e) {
    error_log("Google API Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style2.css" type="text/css">
    <title>Dashboard Admin</title>
    <style>
        .stats-container { display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 20px; }
        .stat-card { 
            flex: 1; min-width: 150px; background: #fff; padding: 15px; 
            border-left: 5px solid; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
        }
        .stat-card .label { display: block; font-size: 14px; color: #666; }
        .stat-card .value { font-size: 24px; font-weight: bold; color: #333; }

        /* Approval Status Section */
        .approval-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
            border: 2px solid #e9ecef;
        }

        .approval-section h3 {
            color: #333;
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .approval-section h3::before {
            content: "✓";
            background: #007bff;
            color: white;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .approval-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .approval-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .approval-card.kj {
            border-left-color: #0056b3;
        }

        .approval-card.kp {
            border-left-color: #006633;
        }

        .approval-title {
            font-weight: bold;
            font-size: 14px;
            color: #333;
            margin-bottom: 12px;
        }

        .approval-stat {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
            font-size: 13px;
        }

        .approval-stat-number {
            font-size: 20px;
            font-weight: bold;
            min-width: 35px;
            color: #333;
        }

        .approval-stat-label {
            color: #666;
            margin-left: 8px;
        }

        .stat-approved { color: #28a745; }
        .stat-rejected { color: #dc3545; }
        .stat-pending { color: #ffc107; }

        /* MODAL CSS */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); }
        .modal-content { 
            background: white; margin: 5% auto; padding: 20px; width: 90%; max-width: 900px; 
            border-radius: 12px; position: relative; box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        .close { position: absolute; right: 20px; top: 15px; font-size: 28px; cursor: pointer; color: #888; }
        .table-wrapper { max-height: 400px; overflow-y: auto; margin-top: 20px; border: 1px solid #eee; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 13px; }
        th { background: #f8f9fa; position: sticky; top: 0; }
        .badge { padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; }
        .badge.Approved { background: #d4edda; color: #155724; }
        .badge.Pending { background: #fff3cd; color: #856404; }
        .badge.Rejected { background: #f8d7da; color: #721c24; }

        .approval-btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .approval-btn:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <img src="img/2017-01-07.jpg" class="bg">
    
    <div class="parent">
        <div class="div1">
            <h2>Welcome <?php echo htmlspecialchars($admin_name); ?></h2>
            <div class="row">
                <div class="form-group">
                    <div class="stats-container">
                        <div class="stat-card" style="border-left-color: #ffc107;">
                            <span class="label">Menunggu Kelulusan</span>
                            <span class="value"><?php echo $pending_count; ?></span>
                        </div>
                        <div class="stat-card" style="border-left-color: #dc3545;">
                            <span class="label">Kecemasan Baru</span>
                            <span class="value"><?php echo $emergency_new; ?></span>
                        </div>
                        <div class="stat-card" style="border-left-color: #28a745;">
                            <span class="label">Jumlah Pelajar</span>
                            <span class="value"><?php echo $total_students; ?></span>
                        </div>
                    </div>

                    <?php if ($emergency_new > 0): ?>
                    <div class="status-box" style="border-top: 4px solid #dc3545; margin-top: 30px; background: #fff5f5; padding: 15px; border-radius: 8px;">
                        <div class="status-header" style="font-weight: bold; color: #dc3545;">Notifikasi Segera:</div>
                        <div class="status-content">
                           <span class="status-badge rejected" style="background:#dc3545; color: white; padding:2px 8px; border-radius:4px;">Perhatian!</span>
                           <span class="category-tag">Terdapat <?php echo $emergency_new; ?> permohonan kecemasan yang memerlukan tindakan.</span>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="status-box" style="border-top: 4px solid #28a745; margin-top: 30px; background: #f5fff5; padding: 15px; border-radius: 8px;">
                        <div class="status-header" style="font-weight: bold; color: #28a745;">Status Sistem:</div>
                        <div class="status-content">
                           <span class="status-badge approved" style="background:#28a745; color: white; padding:2px 8px; border-radius:4px;">Settle</span>
                           <span class="category-tag">Tiada permohonan kecemasan baru buat masa ini.</span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- APPROVAL STATUS SECTION -->
                    <div class="approval-section">
                        <h3>Status Kelulusan KJ & KP</h3>
                        
                        <div class="approval-grid">
                            <!-- KJ STATUS -->
                            <div class="approval-card kj">
                                <div class="approval-title">Ketua Jabatan (KJ)</div>
                                <div class="approval-stat">
                                    <span class="approval-stat-number stat-approved"><?php echo $kj_approved; ?></span>
                                    <span class="approval-stat-label">Kelulusan</span>
                                </div>
                                <div class="approval-stat">
                                    <span class="approval-stat-number stat-pending"><?php echo $kj_pending; ?></span>
                                    <span class="approval-stat-label">Menunggu</span>
                                </div>
                                <div class="approval-stat">
                                    <span class="approval-stat-number stat-rejected"><?php echo $kj_rejected; ?></span>
                                    <span class="approval-stat-label">Ditolak</span>
                                </div>
                            </div>

                            <!-- KP STATUS -->
                            <div class="approval-card kp">
                                <div class="approval-title">Ketua Program (KP)</div>
                                <div class="approval-stat">
                                    <span class="approval-stat-number stat-approved"><?php echo $kp_approved; ?></span>
                                    <span class="approval-stat-label">Kelulusan</span>
                                </div>
                                <div class="approval-stat">
                                    <span class="approval-stat-number stat-pending"><?php echo $kp_pending; ?></span>
                                    <span class="approval-stat-label">Menunggu</span>
                                </div>
                                <div class="approval-stat">
                                    <span class="approval-stat-number stat-rejected"><?php echo $kp_rejected; ?></span>
                                    <span class="approval-stat-label">Ditolak</span>
                                </div>
                            </div>
                        </div>

                        <button type="button" class="approval-btn" onclick="openApprovalModal()">
                            📋 Lihat Detail Kelulusan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="div2">
            <div class="row">
                <div class="form-group">
                   <a href="manage_admins.php"><button type="button" class="btn">Manage Admins</button></a>
                </div>
                <div class="form-group">
                   <a href="student_list.php"><button type="button" class="btn">List of Students</button></a>
                </div>
                <div class="form-group">
                   <a href="approval.php"><button type="button" class="btn">Approval</button></a>
                </div>
                <div class="form-group">
                   <!-- BUTTON STUDENT LEAVE RECORD DIUBAH KE JAVASCRIPT -->
                   <button type="button" class="btn" onclick="openLeaveModal()">Student Leave Record</button>
                </div>
            </div>
            <div class="form-group">
                <a href="logout.php"><button type="button" class="btn" style="background: #6c757d;">Logout</button></a>
            </div>
        </div>
    </div>

    <!-- POPUP MODAL UNTUK REKOD CUTI -->
    <div id="leaveModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 style="margin-top: 0; color: #333;">Rekod Cuti Keseluruhan</h2>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Matrik</th>
                            <th>Jenis</th>
                            <th>Tarikh</th>
                            <th>Hari</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($all_records)): ?>
                            <tr><td colspan="6" style="text-align:center;">Tiada rekod ditemui.</td></tr>
                        <?php else: ?>
                            <?php foreach ($all_records as $rec): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($rec['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($rec['matric']); ?></td>
                                <td><?php echo htmlspecialchars($rec['type']); ?></td>
                                <td><?php echo htmlspecialchars($rec['date']); ?></td>
                                <td><?php echo $rec['days']; ?></td>
                                <td>
                                    <span class="badge <?php echo $rec['status']; ?>">
                                        <?php echo $rec['status']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- POPUP MODAL UNTUK APPROVAL STATUS DETAIL -->
    <div id="approvalModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeApprovalModal()">&times;</span>
            <h2 style="margin-top: 0; color: #333;">Detail Status Kelulusan KJ & KP</h2>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Pelajar</th>
                            <th>Matrik</th>
                            <th>Jenis Cuti</th>
                            <th>Tarikh</th>
                            <th>Status KJ</th>
                            <th>Status KP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($approval_records)): ?>
                            <tr><td colspan="6" style="text-align:center;">Tiada rekod ditemui.</td></tr>
                        <?php else: ?>
                            <?php foreach ($approval_records as $rec): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($rec['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($rec['matric']); ?></td>
                                <td><?php echo htmlspecialchars($rec['type']); ?></td>
                                <td><?php echo htmlspecialchars($rec['date']); ?></td>
                                <td>
                                    <span class="badge <?php echo $rec['kj_status']; ?>">
                                        <?php echo htmlspecialchars($rec['kj_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo $rec['kp_status']; ?>">
                                        <?php echo htmlspecialchars($rec['kp_status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function openLeaveModal() {
            document.getElementById('leaveModal').style.display = "block";
        }

        function closeModal() {
            document.getElementById('leaveModal').style.display = "none";
        }

        function openApprovalModal() {
            document.getElementById('approvalModal').style.display = "block";
        }

        function closeApprovalModal() {
            document.getElementById('approvalModal').style.display = "none";
        }

        // Tutup kalau klik luar kotak
        window.onclick = function(event) {
            let leaveModal = document.getElementById('leaveModal');
            let approvalModal = document.getElementById('approvalModal');
            
            if (event.target == leaveModal) {
                closeModal();
            }
            if (event.target == approvalModal) {
                closeApprovalModal();
            }
        }
    </script>
</body>
</html>
