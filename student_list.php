<?php
session_start();
include 'google_config.php'; 

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit();
}

$baki_asal = 14;
$students = [];
$message = "";
$messageType = "";

$service = getSheetsService();
$leaveId = $spreadsheetIds['leave_applications'];

// === LOGIK 1: RESET CUTI (SET BAKI KEPADA 14 DI KOLUM O PADA BARIS TERAKHIR) ===
if (isset($_POST['action']) && $_POST['action'] == 'reset_cuti') {
    $studentMatric = trim($_POST['matric']);
    
    try {
        $response = $service->spreadsheets_values->get($leaveId, 'belalang!A:P');
        $rows = $response->getValues();
        
        $lastRowIndex = null;
        if ($rows) {
            foreach ($rows as $index => $row) {
                if ($index == 0) continue;
                if (isset($row[2]) && trim($row[2]) == $studentMatric) {
                    $lastRowIndex = $index + 1; // Cari baris permohonan terakhir milik pelajar
                }
            }
        }
        
        if ($lastRowIndex !== null) {
            $range = "belalang!O$lastRowIndex:O$lastRowIndex";
            $valueRange = new Google_Service_Sheets_ValueRange(['values' => [["14"]]]);
            $service->spreadsheets_values->update($leaveId, $range, $valueRange, ['valueInputOption' => 'RAW']);
            
            $message = "✓ Baki cuti pelajar $studentMatric telah di-reset kepada 14 hari!";
            $messageType = "success";
        } else {
            $message = "ℹ️ Pelajar belum mempunyai sebarang rekod permohonan di database.";
            $messageType = "warning";
        }
    } catch (Exception $e) {
        $message = "✗ Ralat: " . $e->getMessage();
        $messageType = "error";
    }
}

// === LOGIK 2: KEMASKINI BAKI MANUALLY (SET NILAI KUSTOM DI KOLUM O PADA BARIS TERAKHIR) ===
if (isset($_POST['action']) && $_POST['action'] == 'update_baki') {
    $studentMatric = trim($_POST['matric']);
    $newBalance = trim($_POST['balance']);
    
    try {
        $response = $service->spreadsheets_values->get($leaveId, 'belalang!A:P');
        $rows = $response->getValues();
        
        $lastRowIndex = null;
        if ($rows) {
            foreach ($rows as $index => $row) {
                if ($index == 0) continue;
                if (isset($row[2]) && trim($row[2]) == $studentMatric) {
                    $lastRowIndex = $index + 1;
                }
            }
        }
        
        if ($lastRowIndex !== null) {
            $range = "belalang!O$lastRowIndex:O$lastRowIndex";
            $valueRange = new Google_Service_Sheets_ValueRange(['values' => [[$newBalance]]]);
            $service->spreadsheets_values->update($leaveId, $range, $valueRange, ['valueInputOption' => 'RAW']);
            
            $message = "✓ Baki cuti pelajar $studentMatric berjaya dikemaskini kepada $newBalance hari!";
            $messageType = "success";
        } else {
            $message = "✗ Gagal: Pelajar perlu menghantar sekurang-kurangnya 1 permohonan dahulu sebelum baki boleh dikemaskini.";
            $messageType = "error";
        }
    } catch (Exception $e) {
        $message = "✗ Ralat: " . $e->getMessage();
        $messageType = "error";
    }
}

// === AMBIL DATA UNTUK PAPARAN SENARAI PELAJAR ===
try {
    $accId = $spreadsheetIds['accounts']; 
    $responseAcc = $service->spreadsheets_values->get($accId, 'acc!I:L');
    $rowsAcc = $responseAcc->getValues();

    $responseLeave = $service->spreadsheets_values->get($leaveId, 'belalang!A:P');
    $rowsLeave = $responseLeave->getValues() ? $responseLeave->getValues() : [];

    // Map No Tel (Kolum P / Index 15)
    $phoneMap = [];
    foreach ($rowsLeave as $lRow) {
        if (!empty($lRow[2]) && !empty($lRow[15])) {
            $phoneMap[trim($lRow[2])] = $lRow[15];
        }
    }

    // Isikan struktur senarai pelajar utama
    if ($rowsAcc) {
        foreach ($rowsAcc as $index => $row) {
            if ($index == 0 || empty($row[0])) continue;
            $m = trim($row[3] ?? 'N/A');
            $students[$m] = [
                'rowIndex' => $index + 1,
                'name'     => $row[0],         
                'email'    => $row[1] ?? 'N/A', 
                'phone'    => $phoneMap[$m] ?? 'Tiada Rekod', 
                'matric'   => $m, 
                'taken'    => 0,
                'balance'  => $baki_asal
            ];
        }
    }

    // Pengiraan Berdasarkan Baris Mengikut Susunan (Kolum O dikira sebagai override terkini)
    foreach ($rowsLeave as $idx => $lRow) {
        if ($idx == 0) continue;
        $m = trim($lRow[2] ?? '');
        
        if (isset($students[$m])) {
            if (isset($lRow[11]) && trim($lRow[11]) == 'Approved') {
                $days = (int)($lRow[6] ?? 0); 
                $students[$m]['taken'] += $days;
            }
            
            // Mengambil kira data dari Kolum O (Baki kustom atau reset yang ditetapkan admin)
            if (isset($lRow[14]) && trim($lRow[14]) !== '-' && trim($lRow[14]) !== '') {
                $students[$m]['balance'] = (int)$lRow[14];
            } else {
                $students[$m]['balance'] = $baki_asal - $students[$m]['taken'];
            }
        }
    }
} catch (Exception $e) {
    die("Sistem Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengurusan Data Pelajar</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); }
        .modal-content { 
            background: white; margin: 8% auto; padding: 25px; width: 90%; max-width: 450px; 
            border-radius: 15px; position: relative; color: #333; text-align: center;
        }
        .close-btn { position: absolute; right: 20px; top: 15px; font-size: 25px; cursor: pointer; color: #666; }
        .modal-info { text-align: left; background: #f9f9f9; padding: 15px; border-radius: 10px; margin: 15px 0; }
        .modal-info p { margin: 8px 0; font-size: 14px; border-bottom: 1px solid #eee; padding-bottom: 5px; }
        .menu-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 20px; }
        .btn-update { background: #007bff; color: white; border: none; padding: 10px; border-radius: 5px; cursor: pointer; font-weight: bold; }
        .btn-reset { background: #f39c12; color: white; border: none; padding: 10px; border-radius: 5px; cursor: pointer; font-weight: bold; }
        .input-edit { width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .message-box { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; animation: slideIn 0.3s ease-in-out; }
        .message-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .message-error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .message-warning { background: #fff3cd; color: #856404; border-left: 4px solid #ffc107; }
        @keyframes slideIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <img src="img/2017-01-07.jpg" class="bg">
    
    <div class="parent" style="width: 90%; max-width: 1100px;">
        <div class="div1">
            <h2>Pengurusan Data Pelajar</h2>

            <?php if ($message): ?>
                <div class="message-box message-<?php echo $messageType; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="edit-box">
                <div class="header-flex">
                    <h4>Senarai Pelajar Aktif</h4>
                    <span class="count-badge"><?php echo count($students); ?> Orang</span>
                </div>
                
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama Pelajar</th>
                                <th>No Matrik</th>
                                <th style="text-align: center;">Cuti Diambil</th>
                                <th style="text-align: center;">Baki Cuti</th>
                                <th style="text-align: center;">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $s): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($s['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($s['matric']); ?></td>
                                <td style="text-align: center;"><?php echo $s['taken']; ?> Hari</td>
                                <td style="text-align: center;">
                                    <span class="baki-count <?php echo ($s['balance'] < 5) ? 'low-baki' : ''; ?>">
                                        <?php echo $s['balance']; ?> Hari
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <button type="button" class="action-btn view" onclick='openProfile(<?php echo json_encode($s); ?>)'>LIHAT</button>
                                    <button type="button" class="action-btn del" onclick="confirmDelete('<?php echo $s['rowIndex']; ?>', '<?php echo addslashes($s['name']); ?>')">PADAM</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <br>
            <div class="row">
               <div class="form-group">
                    <a href="admin.php"><button type="button" class="btn">Back to Dashboard</button></a>
               </div>
            </div>
        </div>
    </div>

    <div id="profileModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal()">&times;</span>
            <h3 id="m-name">Nama Pelajar</h3>
            <span id="m-matric" style="background: #eee; padding: 2px 10px; border-radius: 20px; font-size: 12px; color: #555;">No Matrik</span>
            
            <div class="modal-info">
                <p><strong>E-mel:</strong> <span id="m-email"></span></p>
                <p><strong>No. Tel:</strong> <span id="m-phone" style="color: #007bff; font-weight: bold;"></span></p>
                <p><strong>Cuti Diambil (Approved):</strong> <span id="m-taken"></span> Hari</p>
                
                <div style="margin-top: 10px; padding: 10px; background: #fffde7; border-radius: 8px; border: 1px solid #fff59d;">
                    <label style="font-size: 12px; font-weight: bold;">Kemas Kini Baki Cuti Semasa:</label>
                    <input type="number" id="edit-balance" class="input-edit" placeholder="Masukkan baki baru">
                </div>
            </div>

            <div class="menu-grid">
                <button class="btn-update" onclick="submitUpdateBaki()">KEMASKINI BAKI</button>
                <button class="btn-reset" onclick="submitResetCuti()">RESET 14 HARI</button>
            </div>
        </div>
    </div>

    <form id="actionForm" method="POST" style="display:none;">
        <input type="hidden" name="action" id="form-action">
        <input type="hidden" name="matric" id="form-matric">
        <input type="hidden" name="balance" id="form-balance">
    </form>

    <script>
        let currentStudentMatric = "";

        function openProfile(data) {
            currentStudentMatric = data.matric;
            document.getElementById('m-name').innerText = data.name;
            document.getElementById('m-matric').innerText = data.matric;
            document.getElementById('m-email').innerText = data.email;
            document.getElementById('m-phone').innerText = data.phone;
            document.getElementById('m-taken').innerText = data.taken;
            document.getElementById('edit-balance').value = data.balance;
            document.getElementById('profileModal').style.display = "block";
        }

        function closeModal() {
            document.getElementById('profileModal').style.display = "none";
        }

        function confirmDelete(rowIndex, name) {
            if(confirm('Padam akaun ' + name + ' secara kekal?')) {
                window.location.href = 'delete_student.php?row=' + rowIndex;
            }
        }

        function submitUpdateBaki() {
            let newBalance = document.getElementById('edit-balance').value;
            if(!newBalance || newBalance < 0) {
                alert("Sila masukkan nilai baki cuti yang sah.");
                return;
            }
            if(confirm('Ubah baki cuti pelajar ' + currentStudentMatric + ' kepada ' + newBalance + ' hari? \n(Tindakan ini tidak akan menjejaskan sejarah status permohonan)')) {
                document.getElementById('form-action').value = 'update_baki';
                document.getElementById('form-matric').value = currentStudentMatric;
                document.getElementById('form-balance').value = newBalance;
                document.getElementById('actionForm').submit();
            }
        }

        function submitResetCuti() {
            if(confirm('Reset baki cuti pelajar ini kepada 14 hari?\n(Semua status permohonan asal kekal di dalam rekod)')) {
                document.getElementById('form-action').value = 'reset_cuti';
                document.getElementById('form-matric').value = currentStudentMatric;
                document.getElementById('actionForm').submit();
            }
        }

        window.onclick = function(event) {
            if (event.target == document.getElementById('profileModal')) {
                closeModal();
            }
        }
    </script>
</body>
</html>