<?php
include 'google_config.php';

if (!isset($_GET['row'], $_GET['action'], $_GET['role'], $_GET['auth'])) {
    die("Parameter tidak lengkap.");
}

$rowId  = $_GET['row'];
$action = $_GET['action'];
$role   = $_GET['role']; 
$auth   = $_GET['auth'];

if ($auth !== md5($rowId . "STUDENT_CUTI_2026")) die("Token tidak sah.");

try {
    $service = getSheetsService();
    $spreadsheetId = $spreadsheetIds['leave_applications'];

    // 1. Update status individu (M atau N)
    $col = ($role == 'KJ') ? 'M' : 'N';
    $service->spreadsheets_values->update($spreadsheetId, "belalang!{$col}{$rowId}", 
        new Google_Service_Sheets_ValueRange(['values' => [[$action]]]), ['valueInputOption' => 'RAW']);

    // 2. Baca semula status KJ & KP untuk tentukan Status Akhir (L)
    $checkResp = $service->spreadsheets_values->get($spreadsheetId, "belalang!M$rowId:N$rowId");
    $statuses = $checkResp->getValues()[0];
    
    $statusKJ = $statuses[0] ?? 'Pending';
    $statusKP = $statuses[1] ?? 'Pending';

    // 3. Logic Status Akhir
    if ($action == 'Rejected') {
        $finalStatus = "Rejected"; // Sorang reject, semua reject
    } else if ($statusKJ == 'Approved' && $statusKP == 'Approved') {
        $finalStatus = "Approved"; // Dua-dua approve baru lulus
    } else {
        $finalStatus = "Waiting for other party ($role Approved)";
    }

    $service->spreadsheets_values->update($spreadsheetId, "belalang!L$rowId", 
        new Google_Service_Sheets_ValueRange(['values' => [[$finalStatus]]]), ['valueInputOption' => 'RAW']);

    echo "<div style='font-family:sans-serif; text-align:center; margin-top:50px;'>";
    echo "<h2>Keputusan Berjaya Direkodkan</h2>";
    echo "<p>Anda bertindak sebagai: <strong>$role</strong></p>";
    echo "<p>Tindakan: <strong>$action</strong></p>";
    echo "<p>Status Keseluruhan: <strong>$finalStatus</strong></p>";
    echo "</div>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}