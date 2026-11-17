<?php
include 'google_config.php';

$nameIn     = $_POST['full_name'] ?? '';
$emailIn    = $_POST['user_email'] ?? '';
$passwordIn = $_POST['user_password'] ?? '';
$matricIn   = $_POST['user_matric'] ?? ''; // Ambil input No Matrik
$userType   = $_POST['user_type'] ?? 'student'; 

$hashedPassword = password_hash($passwordIn, PASSWORD_DEFAULT);

try {
    $service = getSheetsService();
    $spreadsheetId = $spreadsheetIds['accounts'];

    if ($userType == 'admin') {
        $range = 'acc!A:C';
        $values = [[$nameIn, $emailIn, $hashedPassword]];
    } else {
        $range = 'acc!I:L'; // Range sampai L untuk simpan No Matrik
        $values = [[$nameIn, $emailIn, $hashedPassword, $matricIn]]; // Tambah $matricIn
    }
    
    $body = new Google_Service_Sheets_ValueRange(['values' => $values]);
    $params = ['valueInputOption' => 'RAW'];
    
    $service->spreadsheets_values->append($spreadsheetId, $range, $body, $params);

    echo "<script>alert('Registration Successful!'); window.location.href='login.html';</script>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>