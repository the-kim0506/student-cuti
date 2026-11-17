<?php
session_start();
include 'google_config.php'; // Panggil config API Google kau

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $submitType = $_POST['submit_type']; 
    $spreadsheetId = $spreadsheetIds['leave_applications']; // ID dari google_config.php
    
    $timestamp = date('Y-m-d H:i:s');
    $status = "Pending";

    // Inisialisasi semua kolum spesifik dengan nilai default '-'
    $dari = '-'; $hingga = '-'; $jumlah = '-'; 
    $alamat = '-'; $alasan_lewat = '-'; 
    $pegawai = '-'; $sebab_kecemasan = '-';
    $no_tel = $_POST['no_tel'] ?? '-'; // Ambil data phone daripada form

    // Logik ikut kategori untuk agihkan data
    if ($submitType == 'normal') {
        $category = "Normal";
        $dari = $_POST['tarikh_dari'] ?? '-';
        $hingga = $_POST['tarikh_hingga'] ?? '-';
        $jumlah = $_POST['jumlah_cuti'] ?? '-';
        $alamat = $_POST['alamat'] ?? '-';
    } 
    elseif ($submitType == 'no_notice') {
        $category = "No Notice";
        $alasan_lewat = $_POST['alasan'] ?? '-';
    } 
    elseif ($submitType == 'emergency') {
        $category = "Emergency";
        $pegawai = $_POST['pegawai'] ?? '-';
        $sebab_kecemasan = $_POST['sebab'] ?? '-'; 
    }

    // Susun array mengikut susunan kolum A-P (Kolum O diabaikan/dikosongkan)
    $values = [
        [
            $timestamp,             // A (Index 0)
            $_POST['nama'] ?? '-',  // B (Index 1)
            $_POST['matric_no'] ?? '-', // C (Index 2)
            $category,              // D (Index 3)
            $dari,                  // E (Index 4)
            $hingga,                // F (Index 5)
            $jumlah,                // G (Index 6)
            $alamat,                // H (Index 7)
            $alasan_lewat,          // I (Index 8)
            $pegawai,               // J (Index 9)
            $sebab_kecemasan,       // K (Index 10)
            $status,                // L (Index 11)
            '-',                    // M (Index 12) - Kekalkan default / KJ Status
            '-',                    // N (Index 13) - Kekalkan default / KP Status
            '-',                    // O (Index 14) - DIABAIKAN (Ignore)
            $no_tel                 // P (Index 15) - PHONE NUMBER BARU
        ]
    ];

    try {
        $service = getSheetsService();
        
        // Sediakan object ValueRange
        $body = new Google_Service_Sheets_ValueRange([
            'values' => $values
        ]);

        // Parameter 'USER_ENTERED' supaya Google Sheets auto-format tarikh/nombor
        $params = [
            'valueInputOption' => 'USER_ENTERED'
        ];

        // Guna method append untuk tambah data kat baris paling bawah
        $service->spreadsheets_values->append(
            $spreadsheetId, 
            'belalang!A1', 
            $body, 
            $params
        );

        echo "<script>alert('Permohonan berjaya dihantar sebagai $category!'); window.location.href='student.php';</script>";

    } catch (Exception $e) {
        // Papar error jika gagal sambung ke API
        echo "<script>alert('Ralat Sistem: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    }
}