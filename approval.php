<?php
session_start();
include 'google_config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit();
}

$pendingList = [];
try {
    $service = getSheetsService();
    $spreadsheetId = $spreadsheetIds['leave_applications'];
    
    $response = $service->spreadsheets_values->get($spreadsheetId, 'belalang!A:N');
    $rows = $response->getValues();

    if ($rows) {
        foreach ($rows as $index => $row) {
            if ($index == 0) continue; 
            if (isset($row[11]) && trim($row[11]) == "Pending") {
                $row['row_num'] = $index + 1;
                $pendingList[] = $row;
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
    <title>Approval Portal - Admin</title>
    <link rel="stylesheet" href="style2.css">
    <link rel="stylesheet" href="approval_style.css">
    <style>
        /* Fix Design Terbabas */
        body { display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .parent { 
            width: 95%; max-width: 1100px; margin: 20px auto; 
            display: block !important; position: relative; z-index: 2;
            background: white; padding: 20px; border-radius: 15px;
        }
        .bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; z-index: 1; }
        .table-container { width: 100%; overflow-x: auto; }
        .days-tag { background: #eee; padding: 2px 8px; border-radius: 10px; font-size: 11px; }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-content h2 {
            color: #333;
            text-align: center;
            margin-top: 0;
        }

        .modal-content p {
            color: #666;
            text-align: center;
            font-size: 14px;
        }

        /* Form Sections - CONSISTENT STYLING */
        .form-section {
            margin-bottom: 25px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 8px;
            border-left: 4px solid #2196F3;
        }

        .form-section h3 {
            margin-top: 0;
            color: #333;
            font-size: 15px;
        }

        .form-section p {
            font-size: 12px;
            color: #666;
            margin: 0 0 15px 0;
        }

        .email-input-group {
            margin-bottom: 10px;
        }

        .email-input-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: bold;
            font-size: 13px;
        }

        .email-input-wrapper {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .email-input-wrapper input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 13px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }

        .email-input-wrapper input:focus {
            outline: none;
            border-color: #2196F3;
            box-shadow: 0 0 5px rgba(33, 150, 243, 0.3);
        }

        .email-input-wrapper input::placeholder {
            color: #999;
        }

        .btn-add-email {
            background-color: #2196F3;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
            transition: background-color 0.3s;
            white-space: nowrap;
        }

        .btn-add-email:hover {
            background-color: #1976D2;
        }

        .btn-remove-email {
            background-color: #f44336;
            color: white;
            border: none;
            padding: 10px 12px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
            transition: background-color 0.3s;
            white-space: nowrap;
        }

        .btn-remove-email:hover {
            background-color: #da190b;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 25px;
        }

        .modal-buttons button {
            padding: 12px 30px;
            font-size: 14px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-modal-send {
            background-color: #4CAF50;
            color: white;
        }

        .btn-modal-send:hover {
            background-color: #45a049;
        }

        .btn-modal-cancel {
            background-color: #f44336;
            color: white;
        }

        .btn-modal-cancel:hover {
            background-color: #da190b;
        }

        .info-box {
            background-color: #e3f2fd;
            border-left: 4px solid #2196F3;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 13px;
            color: #1565c0;
        }

        .email-count {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <img src="img/2017-01-07.jpg" class="bg">

    <div class="parent">
        <div class="div1">
            <h2 style="text-align:center;">Pengurusan Kelulusan Cuti</h2>
            <p style="text-align:center; color: #666;">Klik butang di bawah untuk menghantar emel pengesahan kepada KJ & KP serentak.</p>
            
            <div class="table-container">
                <table class="approval-table" style="width:100%;">
                    <thead>
                        <tr>
                            <th>Nama & Matrik</th>
                            <th>Tarikh & Tempoh</th>
                            <th>Kategori</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pendingList)): ?>
                            <tr><td colspan="4" style="text-align:center;">Tiada permohonan baru.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pendingList as $data): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($data[1]); ?></strong><br>
                                    <small><?php echo htmlspecialchars($data[2]); ?></small>
                                </td>
                                <td>
                                    <?php echo $data[4] . " - " . $data[5]; ?><br>
                                    <span class="days-tag"><?php echo $data[6]; ?> Hari</span>
                                </td>
                                <td>
                                    <span class="badge <?php echo (in_array($data[3], ['Emergency', 'Kecemasan'])) ? 'badge-emergency' : 'badge-normal'; ?>">
                                        <?php echo $data[3]; ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn-approve" onclick="dispatchBoth(<?php echo $data['row_num']; ?>)">
                                        Hantar Pengesahan (KJ & KP)
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 20px; text-align:center;">
                <a href="admin.php"><button type="button" class="btn" style="width:200px;">Back</button></a>
            </div>
        </div>
    </div>

    <!-- Email Input Modal -->
    <div id="emailModal" class="modal">
        <div class="modal-content">
            <h2>Masukkan Email Pengurusan</h2>
            <p>Sila masukkan alamat email untuk Ketua Jabatan (KJ) dan Ketua Program (KP)</p>
            
            <div class="info-box">
                💡 Email ini akan menerima permintaan kelulusan cuti dari pelajar
            </div>

            <form id="emailForm" onsubmit="submitEmails(event)">
                <!-- KETUA JABATAN (KJ) - MULTIPLE EMAILS -->
                <div class="form-section">
                    <h3>👥 Ketua Jabatan (KJ) - <span class="email-count" id="kjCount">1</span></h3>
                    <p>Boleh tambah hingga 10 orang KJ</p>
                    
                    <div id="kjEmailsContainer">
                        <div class="email-input-group">
                            <label>Email KJ #1 *</label>
                            <div class="email-input-wrapper">
                                <input 
                                    type="email" 
                                    class="kj-email-input" 
                                    placeholder="contoh: ketua.jabatan@universiti.edu.my"
                                    required
                                >
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn-add-email" onclick="addKJEmail()">
                        ➕ Tambah KJ Lain
                    </button>
                </div>

                <!-- KETUA PROGRAM (KP) - SINGLE EMAIL (SAMA STYLING) -->
                <div class="form-section">
                    <h3>📋 Ketua Program (KP)</h3>
                    <p>Satu email KP sahaja diperlukan</p>
                    
                    <div class="email-input-group">
                        <label>Email Ketua Program (KP) *</label>
                        <div class="email-input-wrapper">
                            <input 
                                type="email" 
                                id="kpEmail" 
                                name="kpEmail" 
                                placeholder="contoh: ketua.program@universiti.edu.my"
                                required
                            >
                        </div>
                    </div>
                </div>

                <div class="modal-buttons">
                    <button type="submit" class="btn-modal-send">✉️ Hantar Emel</button>
                    <button type="button" class="btn-modal-cancel" onclick="closeEmailModal()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    let currentRowId = null;
    let kjEmailCount = 1;

    function dispatchBoth(rowId) {
        currentRowId = rowId;
        kjEmailCount = 1;
        resetKJEmails();
        document.getElementById('emailModal').style.display = 'block';
    }

    function closeEmailModal() {
        document.getElementById('emailModal').style.display = 'none';
        currentRowId = null;
    }

    function resetKJEmails() {
        document.getElementById('kjEmailsContainer').innerHTML = `
            <div class="email-input-group">
                <label>Email KJ #1 *</label>
                <div class="email-input-wrapper">
                    <input 
                        type="email" 
                        class="kj-email-input" 
                        placeholder="contoh: ketua.jabatan@universiti.edu.my"
                        required
                    >
                </div>
            </div>
        `;
        kjEmailCount = 1;
        updateKJCount();
    }

    function addKJEmail() {
        if (kjEmailCount >= 10) {
            alert('Maksimum 10 KJ sahaja!');
            return;
        }

        kjEmailCount++;
        const container = document.getElementById('kjEmailsContainer');
        const newGroup = document.createElement('div');
        newGroup.className = 'email-input-group';
        newGroup.innerHTML = `
            <label>Email KJ #${kjEmailCount}</label>
            <div class="email-input-wrapper">
                <input 
                    type="email" 
                    class="kj-email-input" 
                    placeholder="contoh: ketua.jabatan@universiti.edu.my"
                >
                <button type="button" class="btn-remove-email" onclick="removeKJEmail(this)">
                    🗑️ Buang
                </button>
            </div>
        `;
        container.appendChild(newGroup);
        updateKJCount();
    }

    function removeKJEmail(button) {
        button.closest('.email-input-group').remove();
        kjEmailCount--;
        updateKJCount();
    }

    function updateKJCount() {
        document.getElementById('kjCount').textContent = kjEmailCount;
    }

    function submitEmails(event) {
        event.preventDefault();
        
        const kjEmailInputs = document.querySelectorAll('.kj-email-input');
        const kjEmails = [];
        
        kjEmailInputs.forEach(input => {
            const email = input.value.trim();
            if (email) {
                if (!isValidEmail(email)) {
                    alert('Sila masukkan email KJ yang sah: ' + email);
                    throw new Error('Invalid email');
                }
                kjEmails.push(email);
            }
        });

        if (kjEmails.length === 0) {
            alert('Sila masukkan sekurang-kurangnya 1 email KJ');
            return;
        }

        const kpEmail = document.getElementById('kpEmail').value.trim();

        if (!isValidEmail(kpEmail)) {
            alert('Sila masukkan email KP yang sah');
            return;
        }

        if (confirm('Hantar permohonan ini kepada ' + kjEmails.length + ' KJ dan 1 KP untuk kelulusan?')) {
            const kjEmailParam = kjEmails.join(',');
            window.location.href = `process_dispatch.php?row=${currentRowId}&kj_emails=${encodeURIComponent(kjEmailParam)}&kp_email=${encodeURIComponent(kpEmail)}`;
        }
    }

    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    window.onclick = function(event) {
        const modal = document.getElementById('emailModal');
        if (event.target == modal) {
            closeEmailModal();
        }
    }
    </script>
</body>
</html>