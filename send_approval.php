<?php
session_start();
include 'google_config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit();
}

$pending_list = [];

try {
    $service = getSheetsService();
    $spreadsheetId = $spreadsheetIds['leave_applications'];
    
    // Tarik data permohonan (A:L)
    $response = $service->spreadsheets_values->get($spreadsheetId, 'belalang!A:L');
    $rows = $response->getValues();

    if ($rows) {
        foreach ($rows as $index => $row) {
            if ($index == 0) continue; // Skip header
            
            // Kita cuma nak permohonan yang statusnya masih 'Pending'
            // Status berada di Kolum L (Index 11)
            if (isset($row[11]) && trim($row[11]) == 'Pending') {
                $pending_list[] = [
                    'row_id'   => $index + 1, // Simpan nombor baris untuk update nanti
                    'date'     => $row[0],
                    'name'     => $row[1],
                    'matric'   => $row[2],
                    'category' => $row[3],
                    'reason'   => $row[4],
                    'days'     => $row[6]
                ];
            }
        }
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hantar Kelulusan</title>
    <link rel="stylesheet" href="style2.css">

    <style>
        /* --- Email Approval Pipeline Styling --- */

.edit-box {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 10px 20px rgba(0,0,0,0.05);
}

.table-scroll table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 10px;
}

.table-scroll th {
    color: #888;
    font-size: 12px;
    text-transform: uppercase;
    padding-bottom: 15px;
}

.table-scroll td {
    background: #f8f9fb;
    padding: 15px;
}

.table-scroll td:first-child { border-radius: 10px 0 0 10px; }
.table-scroll td:last-child { border-radius: 0 10px 10px 0; }

.select-approver {
    border: 1.5px solid #e0e0e0;
    border-radius: 8px;
    padding: 8px;
    outline: none;
    transition: 0.3s;
}

.select-approver:focus {
    border-color: #3498db;
}

.btn-send {
    background: linear-gradient(135deg, #f39c12, #e67e22);
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 4px 10px rgba(230, 126, 34, 0.2);
}

.btn-send:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(230, 126, 34, 0.3);
}

.status-waiting {
    color: #e67e22;
    font-style: italic;
    font-size: 0.9em;
}
    </style>
</head>
<body>
    <img src="img/2017-01-07.jpg" class="bg">
    
    <div class="parent">
        <div class="div1">
            <h2 class="title-bar">Hantar Untuk Kelulusan</h2>

            <div class="edit-box">
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Pelajar</th>
                                <th>Kategori</th>
                                <th>Hari</th>
                                <th>Hantar Kepada</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pending_list)): ?>
                                <tr><td colspan="5" style="text-align:center;">Tiada permohonan pending.</td></tr>
                            <?php else: ?>
                                <?php foreach ($pending_list as $p): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $p['name']; ?></strong><br>
                                        <small><?php echo $p['matric']; ?></small>
                                    </td>
                                    <td><?php echo $p['category']; ?></td>
                                    <td><?php echo $p['days']; ?> Hari</td>
                                    <td>
                                        <select class="select-approver" id="approver_<?php echo $p['row_id']; ?>">
                                            <option value="pengurus@gmail.com">Pengurus Besar</option>
                                            <option value="hod@gmail.com">Ketua Jabatan</option>
                                            <option value="penyelia@gmail.com">Penyelia Projek</option>
                                        </select>
                                    </td>
                                    <td>
                                        <button type="button" class="btn-send" onclick="sendToApprover(<?php echo $p['row_id']; ?>)">
                                            HANTAR
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div style="margin-top:20px;">
                <a href="admin.php"><button class="btn-back">Back to Dashboard</button></a>
            </div>
        </div>
    </div>

    <script>
    function sendToApprover(rowId) {
        const approver = document.getElementById('approver_' + rowId).value;
        if(confirm('Hantar permohonan ini kepada ' + approver + '?')) {
            // Kita hantar guna window.location atau AJAX
            window.location.href = `process_send_approval.php?row=${rowId}&email=${approver}`;
        }
    }
    </script>
</body>
</html>