<?php
set_time_limit(60); // Increased timeout
session_start();
include 'google_config.php';
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_GET['row']) && isset($_GET['kj_emails']) && isset($_GET['kp_email'])) {
    $rowId = $_GET['row'];
    $kjEmailsParam = trim($_GET['kj_emails']); // Comma-separated
    $kpEmail = trim($_GET['kp_email']);
    
    // Parse KJ emails (split by comma)
    $kjEmails = array_filter(array_map('trim', explode(',', $kjEmailsParam)));

    // Email validation
    $emailRegex = '/^[^\s@]+@[^\s@]+\.[^\s@]+$/';
    
    if (empty($kjEmails)) {
        die("Ralat: Tiada email KJ diberikan.");
    }

    foreach ($kjEmails as $kjEmail) {
        if (!preg_match($emailRegex, $kjEmail)) {
            die("Ralat: Email KJ tidak sah - " . htmlspecialchars($kjEmail));
        }
    }

    if (!preg_match($emailRegex, $kpEmail)) {
        die("Ralat: Email KP tidak sah.");
    }

    try {
        $service = getSheetsService();
        $spreadsheetId = $spreadsheetIds['leave_applications'];
        
        // Ambil info student sehingga kolum P untuk persediaan database baru
        $resp = $service->spreadsheets_values->get($spreadsheetId, "belalang!A$rowId:P$rowId");
        $data = $resp->getValues()[0];
        
        $name     = $data[1]; // Kolum B
        $category = $data[3] ?? 'Normal'; // Kolum D (Category)
        $days     = $data[6]; // Kolum G

        // Logik penapisan paparan sebab dalam e-mel berdasarkan kategori permohonan
        $reasonDisplay = '';
        if (trim($category) !== 'Normal') {
            // Jika 'No Notice', ambil Late Reason (Kolum I / Index 8)
            // Jika 'Emergency', ambil Emergency Reason (Kolum K / Index 10)
            if (trim($category) === 'No Notice') {
                $reason = $data[8] ?? '-';
            } else {
                $reason = $data[10] ?? '-';
            }
            $reasonDisplay = "<p><strong>Sebab ($category):</strong> $reason</p>";
        }

        $token = md5($rowId . "STUDENT_CUTI_2026");
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
        $baseUrl = $protocol . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/remote_response.php";

        // Create approvers array - both KJ (multiple) and KP (single)
        $approvers = [];
        
        // Add all KJ emails
        foreach ($kjEmails as $index => $kjEmail) {
            $approvers['KJ_' . ($index + 1)] = [
                'email' => $kjEmail,
                'role' => 'KJ'
            ];
        }
        
        // Add KP email
        $approvers['KP'] = [
            'email' => $kpEmail,
            'role' => 'KP'
        ];

        // === SETUP PHPMAILER SEKALI SAHAJA ===
        $mail = new PHPMailer(true);
        
        // --- SMTP CONFIG ---
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'academicamdi@gmail.com'; 
        $mail->Password   = 'asom uuge cmkp zplp';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->setFrom('academicamdi@gmail.com', 'Kelulusan Cuti');
        $mail->isHTML(true);
        
        // === OPTIMIZATION ===
        $mail->SMTPKeepAlive = true;
        $mail->Timeout = 20;
        $mail->SMTPDebug = 0;

        // Hantar emel kepada setiap approver
        $emailsSent = 0;
        foreach ($approvers as $approverKey => $approverInfo) {
            try {
                $mail->clearAddresses();
                $mail->addAddress($approverInfo['email']);
                
                $roleDisplay = $approverInfo['role'];
                $mail->Subject = "PENGESAHAN CUTI ($roleDisplay): $name";
                
                $linkApprove = "$baseUrl?row=$rowId&action=Approved&role=" . urlencode($roleDisplay) . "&auth=$token";
                $linkDeny    = "$baseUrl?row=$rowId&action=Rejected&role=" . urlencode($roleDisplay) . "&auth=$token";

                // Isi kandungan e-mel - $reasonDisplay hanya muncul jika bukan kategori 'Normal'
                $mail->Body = "
                    <div style='font-family: Arial, sans-serif; border: 1px solid #ddd; padding: 20px;'>
                        <h3 style='color: #333;'>Permohonan Cuti Menunggu Kelulusan Anda ($roleDisplay)</h3>
                        <p><strong>Nama:</strong> $name</p>
                        $reasonDisplay
                        <p><strong>Tempoh:</strong> $days Hari</p>
                        <hr>
                        <p>Sila buat keputusan dengan klik butang di bawah:</p>
                        <a href='$linkApprove' style='background:green;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;display:inline-block;'>LULUSKAN</a>
                        &nbsp;
                        <a href='$linkDeny' style='background:red;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;display:inline-block;'>TOLAK</a>
                    </div>
                ";
                
                $mail->send();
                $emailsSent++;
            } catch (Exception $e) {
                error_log("Gagal hantar emel ke $approverKey: " . $mail->ErrorInfo);
            }
        }

        // Disconnect
        $mail->smtpClose();

        // Update Kolum L, M, N dalam Google Sheets
        $range = "belalang!L$rowId:N$rowId";
        $valueRange = new Google_Service_Sheets_ValueRange([
            'values' => [["Menunggu Kelulusan KJ & KP", "Pending", "Pending"]]
        ]);
        $service->spreadsheets_values->update($spreadsheetId, $range, $valueRange, ['valueInputOption' => 'RAW']);

        error_log("Email sent successfully - Row: $rowId, Total emails sent: $emailsSent");

        header("Location: approval.php?msg=Sent");
        exit();

    } catch (Exception $e) {
        die("Ralat Sistem: " . $e->getMessage());
    }
} else {
    die("Ralat: Parameter yang diperlukan tidak lengkap. Sila cuba semula dari halaman kelulusan.");
}