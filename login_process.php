<?php
session_start();
include 'google_config.php';

$emailIn    = $_POST['user_email'] ?? '';
$passwordIn = $_POST['user_password'] ?? '';

$userFound = false;
$target    = '';

try {
    $service = getSheetsService();
    $spreadsheetId = $spreadsheetIds['accounts'];

    // 1. Check Range Admin (acc!A:C)
    $responseAdmin = $service->spreadsheets_values->get($spreadsheetId, 'acc!A:C');
    $rowsAdmin     = $responseAdmin->getValues();

    if ($rowsAdmin) {
        foreach ($rowsAdmin as $row) {
            if (isset($row[1]) && strtolower(trim($row[1])) == strtolower(trim($emailIn))) {
                $hashedFromSheet = $row[2] ?? '';
                if (password_verify($passwordIn, $hashedFromSheet) || $passwordIn == $hashedFromSheet) {
                    $userFound = true;
                    $_SESSION['user_name'] = $row[0];
                    $_SESSION['role'] = 'admin';
                    $_SESSION['user_email'] = $emailIn;
                    $_SESSION['admin_logged_in'] = true;
                    $target = "admin.php";
                    break;
                }
            }
        }
    }

    // 2. Check Range Student (acc!I:L) 
    if (!$userFound) {
        $responseStudent = $service->spreadsheets_values->get($spreadsheetId, 'acc!I:L');
        $rowsStudent     = $responseStudent->getValues();

        if ($rowsStudent) {
            foreach ($rowsStudent as $row) {
                // Kolum J (Email) adalah Index 1
                if (isset($row[1]) && strtolower(trim($row[1])) == strtolower(trim($emailIn))) {
                    $hashedFromSheet = $row[2] ?? '';
                    if (password_verify($passwordIn, $hashedFromSheet) || $passwordIn == $hashedFromSheet) {
                        $userFound = true;
                        $_SESSION['user_name']  = $row[0];
                        $_SESSION['role']       = 'student';
                        $_SESSION['user_email'] = $emailIn;
                        
                        // Kolum L (No Matrik) adalah Index 3 dalam range I:L
                        $_SESSION['user_matric'] = $row[3] ?? ''; 
                        
                        $_SESSION['student_logged_in'] = true;
                        $target = "student.php";
                        break;
                    }
                }
            }
        }
    }

    if ($userFound) {
        header("Location: $target");
        exit;
    } else {
        echo "<script>alert('Email atau Password salah!'); window.history.back();</script>";
    }

} catch (Exception $e) { 
    echo "System Error: " . $e->getMessage(); 
}
?>