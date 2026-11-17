<?php
session_start();
include 'google_config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit();
}

$spreadsheetId = $spreadsheetIds['accounts']; 
$service = getSheetsService();
$message = "";
$messageType = ""; // success, error, warning

// --- LOGIK 1: TAMBAH ADMIN BARU (DENGAN PASSWORD) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_admin'])) {
    $newName  = trim($_POST['name']);
    $newEmail = trim($_POST['email']);
    $newPass  = trim($_POST['password']);

    // Validation
    if (empty($newName) || empty($newEmail) || empty($newPass)) {
        $message = "Sila isi semua field!";
        $messageType = "error";
    } elseif (strlen($newPass) < 6) {
        $message = "Password mesti sekurang-kurangnya 6 karakter!";
        $messageType = "error";
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $message = "Format email tidak sah!";
        $messageType = "error";
    } else {
        $values = [[$newName, $newEmail, $newPass]];
        $body = new Google_Service_Sheets_ValueRange(['values' => $values]);
        $params = ['valueInputOption' => 'RAW'];

        try {
            $service->spreadsheets_values->append($spreadsheetId, 'acc!A:C', $body, $params);
            $message = "✓ Akses berjaya diberikan kepada $newName!";
            $messageType = "success";
        } catch (Exception $e) {
            $message = "✗ Ralat: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

// --- LOGIK 2: BUANG AKSES (DELETE ADMIN) ---
if (isset($_GET['delete_row'])) {
    $rowIdx = (int)$_GET['delete_row'];
    
    // Security: Jangan boleh delete row 2 (admin utama)
    if ($rowIdx <= 1) {
        $message = "✗ Tidak boleh padam admin utama!";
        $messageType = "error";
    } else {
        $requests = [
            new Google_Service_Sheets_Request([
                'deleteDimension' => [
                    'range' => [
                        'sheetId' => 0, // Pastikan ID sheet betul
                        'dimension' => 'ROWS',
                        'startIndex' => $rowIdx - 1,
                        'endIndex' => $rowIdx
                    ]
                ]
            ])
        ];
        $batchUpdateRequest = new Google_Service_Sheets_BatchUpdateSpreadsheetRequest(['requests' => $requests]);
        
        try {
            $service->spreadsheets->batchUpdate($spreadsheetId, $batchUpdateRequest);
            $message = "✓ Admin berjaya dibuang dari sistem!";
            $messageType = "success";
            // Refresh page untuk update list
            header("Refresh: 2; url=manage_admins.php");
        } catch (Exception $e) {
            $message = "✗ Ralat semasa memadam: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

try {
    $response = $service->spreadsheets_values->get($spreadsheetId, 'acc!A:B');
    $adminRows = $response->getValues();
} catch (Exception $e) { 
    $message = "✗ Gagal sambung ke database: " . $e->getMessage();
    $messageType = "error";
    $adminRows = []; 
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengurusan Admin</title>
    <link rel="stylesheet" href="style2.css">
    <style>
        /* CSS UNTUK TENGAKKAN PAGE (CENTERED) */
        body, html { height: 100%; margin: 0; }
        .bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; object-fit: cover; }
        
        .main-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh; /* Guna seluruh tinggi skrin */
            padding: 20px;
        }

        .admin-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 850px;
            text-align: center;
        }

        .edit-box { 
            text-align: left; 
            background: #f9f9f9; 
            padding: 20px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            border: 1px solid #ddd;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
        }

        .input-style { 
            padding: 12px; 
            border: 1px solid #ccc; 
            border-radius: 5px; 
            width: 100%; 
            box-sizing: border-box; 
            font-size: 14px;
        }

        .input-style:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 5px rgba(0, 123, 255, 0.3);
        }
        
        table { width: 100%; border-collapse: collapse; background: white; }
        th, td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; font-size: 14px; }
        th { background: #f1f1f1; font-weight: bold; }

        .btn-add { 
            background: #28a745; 
            color: white; 
            border: none; 
            padding: 12px; 
            border-radius: 5px; 
            cursor: pointer; 
            width: 100%; 
            font-weight: bold;
            transition: background 0.3s;
        }

        .btn-add:hover {
            background: #218838;
        }

        .del-btn { 
            color: #dc3545; 
            text-decoration: none; 
            font-weight: bold; 
            border: 1px solid #dc3545; 
            padding: 4px 8px; 
            border-radius: 4px; 
            cursor: pointer;
            transition: all 0.3s;
        }

        .del-btn:hover { 
            background: #dc3545; 
            color: white; 
        }

        /* Message Styles */
        .message-box {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            animation: slideIn 0.3s ease-in-out;
        }

        .message-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .message-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .message-warning {
            background: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .admin-badge {
            background: #007bff;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <img src="img/2017-01-07.jpg" class="bg">
    
    <div class="main-wrapper">
        <div class="admin-container">
            <h2 style="margin-top: 0;">Pengurusan Akses Admin</h2>

            <?php if ($message): ?>
                <div class="message-box message-<?php echo $messageType; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- BORANG TAMBAH ADMIN -->
            <div class="edit-box">
                <h4 style="margin-top: 0;">➕ Daftar Admin Baru & Password</h4>
                <form method="POST" onsubmit="return validateForm()">
                    <div class="form-grid">
                        <input 
                            type="text" 
                            name="name" 
                            placeholder="Nama Penuh" 
                            class="input-style" 
                            required
                        >
                        <input 
                            type="email" 
                            name="email" 
                            placeholder="E-mel (@usm.my)" 
                            class="input-style" 
                            required
                        >
                        <input 
                            type="password" 
                            name="password" 
                            placeholder="Password Baru (Min 6 karakter)" 
                            class="input-style" 
                            minlength="6"
                            required
                        >
                    </div>
                    <button type="submit" name="add_admin" class="btn-add">BERIKAN AKSES</button>
                </form>
            </div>

            <!-- JADUAL ADMIN -->
            <div style="max-height: 400px; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px;">
                <table>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>E-mel</th>
                            <th style="text-align: center;">Status</th>
                            <th style="text-align: center;">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($adminRows): 
                            foreach ($adminRows as $index => $row): 
                                if ($index == 0) continue; // Skip header
                                $rowNum = $index + 1;
                                $name = $row[0] ?? '';
                                $email = $row[1] ?? '';
                                $isMainAdmin = ($index == 1); // Row 2 adalah admin utama
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($name); ?></strong></td>
                            <td><?php echo htmlspecialchars($email); ?></td>
                            <td style="text-align: center;">
                                <?php if ($isMainAdmin): ?>
                                    <span class="admin-badge">UTAMA</span>
                                <?php else: ?>
                                    <span style="color: #999; font-size: 12px;">PEMBANTU</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($isMainAdmin): ?>
                                    <small style="color: #999;">-</small>
                                <?php else: ?>
                                    <button 
                                        type="button"
                                        class="del-btn" 
                                        onclick="deleteAdmin(<?php echo $rowNum; ?>, '<?php echo htmlspecialchars($name); ?>')"
                                    >
                                        🗑️ PADAM
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 20px; text-align: center;">
                <a href="admin.php" style="text-decoration: none;">
                    <button type="button" style="background:#6c757d; color:white; border:none; padding:10px 20px; border-radius:5px; cursor:pointer; transition: background 0.3s;">
                        ← Kembali ke Dashboard
                    </button>
                </a>
            </div>
        </div>
    </div>

    <script>
        function validateForm() {
            const name = document.querySelector('input[name="name"]').value.trim();
            const email = document.querySelector('input[name="email"]').value.trim();
            const password = document.querySelector('input[name="password"]').value.trim();

            if (!name || !email || !password) {
                alert('Sila isi semua field!');
                return false;
            }

            if (password.length < 6) {
                alert('Password mesti sekurang-kurangnya 6 karakter!');
                return false;
            }

            if (!email.includes('@')) {
                alert('Email tidak sah!');
                return false;
            }

            return true;
        }

        function deleteAdmin(rowNum, adminName) {
            const confirmed = confirm(
                'Adakah anda pasti nak padam akses admin untuk ' + adminName + '?\n\nTindakan ini tidak boleh dibuat semula.'
            );

            if (confirmed) {
                // Double confirmation untuk safety
                const doubleConfirm = confirm(
                    'Tekan OK untuk mengesahkan pemadaman. Ini adalah langkah terakhir!'
                );

                if (doubleConfirm) {
                    window.location.href = 'manage_admins.php?delete_row=' + rowNum;
                }
            }
        }
    </script>
</body>
</html>
