<?php
require __DIR__ . '/vendor/autoload.php';

use Google\Client;
use Google\Service\Sheets;
use Google\Service\Drive; // Tambah ini

function getClient() {
    $client = new Client();
    $client->setAuthConfig(__DIR__ . '/credentials.json');
    $client->addScope(Sheets::SPREADSHEETS);
    $client->addScope(Drive::DRIVE); 
    $client->setAccessType('offline');
    $client->setPrompt('select_account none');
    return $client;
}

function getSheetsService() {
    $client = new Client();
    $client->setAuthConfig(__DIR__ . '/credentials.json');
    
    // TAMBAH SCOPE DRIVE DI SINI
    // Tanpa scope Drive, fungsi create file dan permissions akan kena Error 500 atau 403
    $client->addScope(Sheets::SPREADSHEETS);
    $client->addScope(Drive::DRIVE); // Memberi akses penuh untuk create/share file
    
    $client->setAccessType('offline');
    $client->setPrompt('select_account none');

    return new Sheets($client);
}

$spreadsheetIds = [
    'accounts'		   => '192Q1fCiwrBTkkO5FAFIdtiQGdEzhIUKsXqI8Tpej4NE',
    'leave_applications'    => '1muXdjoA_LjN5glXkP355AQrFDnyf8B5Oq1Tu69xhG48'
];

date_default_timezone_set('Asia/Kuala_Lumpur');
?>