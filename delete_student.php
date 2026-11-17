<?php
session_start();
include 'google_config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    exit("Akses tidak dibenarkan.");
}

if (isset($_GET['row'])) {
    $rowIndex = (int)$_GET['row'];
    $accId = $spreadsheetIds['accounts']; 

    try {
        $service = getSheetsService();
        
        // Cari GID untuk tab bernama 'acc'
        $spreadsheet = $service->spreadsheets->get($accId);
        $sheetId = 0; 
        foreach ($spreadsheet->getSheets() as $sheet) {
            if ($sheet->getProperties()->getTitle() == 'acc') {
                $sheetId = $sheet->getProperties()->getSheetId();
                break;
            }
        }

        // Jalankan arahan delete baris
        $requests = [
            new Google_Service_Sheets_Request([
                'deleteDimension' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'dimension' => 'ROWS',
                        'startIndex' => $rowIndex - 1, 
                        'endIndex' => $rowIndex
                    ]
                ]
            ])
        ];

        $batchUpdateRequest = new Google_Service_Sheets_BatchUpdateSpreadsheetRequest([
            'requests' => $requests
        ]);

        $service->spreadsheets->batchUpdate($accId, $batchUpdateRequest);

        echo "<script>alert('Akaun pelajar berjaya dipadam!'); window.location.href='student_list.php';</script>";

    } catch (Exception $e) {
        die("Ralat Google Sheets: " . $e->getMessage());
    }
} else {
    header("Location: student_list.php");
}
?>