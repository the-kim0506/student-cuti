<?php
session_start();
include 'google_config.php'; 

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit();
}

$user_name = $_SESSION['user_name'] ?? "Pelajar";
$user_matric = $_SESSION['user_matric'] ?? ""; 

$baki_asal = 14;
$cuti_diambil = 0;
$custom_balance = null; 
$status_terakhir = "Tiada Rekod";
$kategori_terakhir = "-";
$tarikh_hantar = "-";
$history = [];

try {
    $service = getSheetsService();
    $spreadsheetId = $spreadsheetIds['leave_applications']; 
    
    // Tarik julat data A:O untuk semak sekiranya ada override baki dari admin
    $range = 'belalang!A:O'; 
    $response = $service->spreadsheets_values->get($spreadsheetId, $range);
    $rows = $response->getValues();

    if ($rows) {
        foreach ($rows as $index => $row) {
            if ($index == 0) continue; 

            if (isset($row[2]) && trim($row[2]) == trim($user_matric)) {
                $history[] = $row;

                // Kira cuti yang Approved sahaja
                if (isset($row[11]) && trim($row[11]) == "Approved") {
                    $cuti_diambil += (int)($row[6] ?? 0);
                }

                // Semak jika baris ini mengandungi perubahan baki dari Admin (Kolum O)
                if (isset($row[14]) && trim($row[14]) !== '-' && trim($row[14]) !== '') {
                    $custom_balance = (int)$row[14];
                }

                $tarikh_hantar = $row[0] ?? "-";
                $kategori_terakhir = $row[3] ?? "-";
                $status_terakhir = $row[11] ?? "Tiada Rekod";
            }
        }
    }
} catch (Exception $e) {
    echo "System Error: " . $e->getMessage();
}

// Papar baki mengikut perubahan atau tetapan dari admin jika ada
if ($custom_balance !== null) {
    $baki_semasa = $custom_balance;
} else {
    $baki_semasa = $baki_asal - $cuti_diambil;
}

$history = array_reverse($history); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style2.css" type="text/css">
    <title>Dashboard Student</title>
    <style>
        .history-table { width: 100%; border-collapse: collapse; margin-top: 15px; background: rgba(255,255,255,0.8); }
        .history-table th, .history-table td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; color: #333; }
        .status-badge { font-weight: bold; padding: 2px 8px; border-radius: 4px; text-transform: capitalize; }
        .approved { color: #28a745; }
        .pending { color: #ffc107; }
        .rejected { color: #dc3545; }
    </style>
</head>
<body>
    <img src="img/2017-01-07.jpg" class="bg">
    
    <div class="parent">
        <div class="div1">
            <h2 style="background-color: lightblue; border-radius: 5px; color: darkblue; padding: 5px;">Welcome <?php echo htmlspecialchars($user_name); ?></h2>

            <div class="row">
                <div class="form-group">
                    <div class="row stats-container">
                        <div class="stat-card">
                            <span class="label">Baki Cuti (Semasa)</span>
                            <span class="value" style="color: #1b5e20; font-weight: bold;"><?php echo $baki_semasa; ?> Hari</span>
                        </div>

                        <div class="stat-card">
                            <span class="label">Cuti Diambil (Approved)</span>
                            <span class="value"><?php echo $cuti_diambil; ?> Hari</span>
                        </div>
                    </div>

                    <div class="status-box">
                        <div class="status-header">Status Permohonan Terakhir:</div>
                        <div class="status-content">
                           <span class="status-badge <?php echo strtolower($status_terakhir); ?>">
                               <?php echo $status_terakhir; ?>
                           </span> 
                           <span class="category-tag">Kategori: <?php echo $kategori_terakhir; ?></span>
                        </div>
                        <p class="status-date">Dihantar pada: <?php echo $tarikh_hantar; ?></p>
                    </div>

                    <div style="margin-top: 20px;">
                        <h3 style="text-align: center; background-color: lightgreen; border-radius: 10px; color: darkgreen; padding: 5px;">REKOD PERMOHONAN</h3>
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th>Tarikh</th>
                                    <th>Kategori</th>
                                    <th>Hari</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($history)): ?>
                                    <tr><td colspan="4" style="text-align:center;">Tiada rekod.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($history as $rec): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($rec[0] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($rec[3] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($rec[6] ?? '0'); ?></td>
                                        <td class="status-badge <?php echo strtolower($rec[11] ?? 'pending'); ?>">
                                            <?php echo htmlspecialchars($rec[11] ?? 'Pending'); ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="div2">
            <div class="row">
                <div class="form-group">
                   <a href="permohonan.php"><button type="button" class="btn">Permohonan</button></a>
                </div>
                <div class="form-group">
                   <a href="logout.php"><button type="button" class="btn">Log Keluar</button></a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>