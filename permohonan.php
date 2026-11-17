<?php
session_start();
include 'google_config.php';

// Security check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit();
}

$user_name = $_SESSION['user_name'] ?? "Pelajar";
$user_matric = $_SESSION['user_matric'] ?? "";

// Calculate actual baki cuti (Diselaraskan dengan student.php)
$baki_asal = 14;
$cuti_diambil = 0;
$custom_balance = null;

try {
    $service = getSheetsService();
    $spreadsheetId = $spreadsheetIds['leave_applications'];
    
    // Menggunakan range A:O untuk menyemak logik baki/reset dari admin
    $range = 'belalang!A:O';
    $response = $service->spreadsheets_values->get($spreadsheetId, $range);
    $rows = $response->getValues();

    if ($rows) {
        foreach ($rows as $index => $row) {
            if ($index == 0) continue;

            if (isset($row[2]) && trim($row[2]) == trim($user_matric)) {
                // Kira cuti yang Approved sahaja
                if (isset($row[11]) && trim($row[11]) == "Approved") {
                    $cuti_diambil += (int)($row[6] ?? 0);
                }
                // Semak jika baris ini mempunyai override baki atau reset dari admin
                if (isset($row[14]) && trim($row[14]) !== '-' && trim($row[14]) !== '') {
                    $custom_balance = (int)$row[14];
                }
            }
        }
    }
} catch (Exception $e) {
    // If error, default ke 14
    $cuti_diambil = 0;
}

// Set baki semasa mengikut ketetapan override admin atau kiraan asas
if ($custom_balance !== null) {
    $baki_semasa = $custom_balance;
} else {
    $baki_semasa = $baki_asal - $cuti_diambil;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link class="target-link" rel="stylesheet" href="style.css" type="text/css">
    <title>Form Permohonan</title>
</head>
<body>

    <img src="img\2017-01-07.jpg" class="bg">

    <header>
        <h1>Permohonan Cuti Rehat Pelajar Sarjana Perubatan PKTAAB</h1>
    </header>
    
    <div class="parent">
        <div class="div1">
        <h2>Butiran Pelajar</h2>
        <form action="submit_form.php" method="POST">
            <div class="row">
                <div class="form-group">
                    <label>Tahun: </label>
                    <select name="tahun" id="tahun">
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Program Pengajian: </label>
                    <select name="Program" id="Program">
                        <option value="nuclear">Test 1</option>
                        <option value="transfusion">Test 2</option>
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="form-group">
                    <label>Nama: </label>
                    <input type="text" name="nama" value="<?php echo htmlspecialchars($user_name); ?>">
                </div>

                <div class="form-group">
                    <label>No. Kad Pengenalan: </label>
                    <input type="text" name="ic_no">
                </div>

                <div class="form-group">
                    <label>No. Matrik: </label>
                    <input type="text" name="matric_no" value="<?php echo htmlspecialchars($user_matric); ?>">
                </div>
            </div>

            <div class="row">
                <label>Tarikh cuti yang Dipohon: </label>
            </div>

            <div class=" row">
                <div class="form-group">
                    <label>Dari:-</label>
                    <input type="date" id="tarikhDari" name="tarikh_dari">
                </div>

                <div class="form-group">
                    <label>Hingga:- </label>
                    <input type="date" id="tarikhHingga" name="tarikh_hingga">
                </div>

                <div class="form-group">
                    <label>Jumlah cuti: </label>
                    <input type="number" id="jumlahCuti" name="jumlah_cuti" readonly>
                </div>

                <div class="form-group">
                    <label>Baki cuti: </label>
                    <input type="number" id="bakiCuti" name="baki_cuti" readonly style="background-color: #e8f5e9; font-weight: bold;">
                </div>
            </div>

            <div class="row">
                <div class="form-group">
                    <label>Alamat semasa cuti: </label>
                    <textarea name="alamat" id="alamat"></textarea>
                </div>
            </div>

            <div class="row">
                <div class="form-group">
                    <label>No. Telefon: </label>
                    <input type="text" name="no_tel">
                </div>

                <div class="form-group">
                    <label>Tandatangan: </label>
                    <div class="signature-container">
                        <canvas id="sig-canvas" width="300" height="150"></canvas>
                        <div class="sig-buttons">
                            <button type="button" id="sig-clearBtn">Padam</button>
                        </div>
                    </div>
                    <input type="hidden" name="signature_data" id="sig-dataUrl">
                </div>

                <div class="form-group">
                    <label>Tarikh: </label>
                    <input type="date" name="tarikh_submit">
                </div>
            </div>

            <div class="row">
                <div class="form-group">
                    <button type="submit" name="submit_type" value="normal" class="btn-submit">Hantar Permohonan</button>
                </div>
            </div>
        </form>
        </div>

        <div class="div2">
        <h2>Atas Tidak memberi notis dalam tempoh yang ditetapkan</h2>
        <form action="submit_form.php" method="POST">
            <div class="form-group">
                    <h3>Jika tidak memberi notis 3 hari seperti di atas, berikan sebab - sebab</h3>
            </div>

            <div class="row">
                <div class="form-group">
                    <label>Nama: </label>
                    <input type="text" name="nama" value="<?php echo htmlspecialchars($user_name); ?>">
                </div>

                <div class="form-group">
                    <label>No. Matrik: </label>
                    <input type="text" name="matric_no" value="<?php echo htmlspecialchars($user_matric); ?>">
                </div>
            </div>

            <div class="row">
                <div class="form-group">
                    <label>sebab: </label>
                    <textarea name="alasan" id="alasan"></textarea>
                </div>
            </div>

            <div class="row">
                <div class="form-group">
                    <button type="submit" name="submit_type" value="no_notice" class="btn-submit">Hantar Respon</button>
                </div>
            </div>
        </form>

        <form action="submit_form.php" method="POST">
            <div class="form-group">
                    <h3>Jika atas sebab kecemasan, cuma beritahu pejabat melalui telefon, Catatkan...</h3>
                </div>

                <div class="row">
                <div class="form-group">
                    <label>Nama: </label>
                    <input type="text" name="nama" value="<?php echo htmlspecialchars($user_name); ?>">
                </div>

                <div class="form-group">
                    <label>No. Matrik: </label>
                    <input type="text" name="matric_no" value="<?php echo htmlspecialchars($user_matric); ?>">
                </div>
                </div>

            <div class="row">
                <div class="form-group">
                    <label>Nama Pegawai yang dihubungi: </label>
                    <input type="text" name="pegawai">
                </div>

                <div class="form-group">
                    <label>Tarikh: </label>
                    <input type="date" name="tarikh_kecemasan">
                </div>

                <div class="form-group">
                    <label>Masa: </label>
                    <input type="time" name="masa_kecemasan">
                </div>
            </div>

            <div class="row">
                <div class="form-group">
                    <label>Sebab kecemasan: </label>
                    <textarea name="sebab" id="sbbKec"></textarea>
                </div>
            </div>

            <div class="row">
                <div class="form-group">
                    <button type="submit" name="submit_type" value="emergency" class="btn-submit">Hantar Permohonan (kecemasan)</button>
                </div>
            </div>
        </form>
        </div>
    </div>

<script>
    const canvas = document.getElementById('sig-canvas');
    const ctx = canvas.getContext('2d');
    const clearBtn = document.getElementById('sig-clearBtn');
    const dataInput = document.getElementById('sig-dataUrl');

    let drawing = false;

    ctx.strokeStyle = "#222222";
    ctx.lineWidth = 2;

    function startDrawing(e) {
        drawing = true;
        draw(e);
    }

    function stopDrawing() {
        drawing = false;
        ctx.beginPath();
        dataInput.value = canvas.toDataURL();
    }

    function draw(e) {
        if (!drawing) return;
        const rect = canvas.getBoundingClientRect();
        const x = (e.clientX || e.touches[0].clientX) - rect.left;
        const y = (e.clientY || e.touches[0].clientY) - rect.top;
        ctx.lineCap = "round";
        ctx.lineTo(x, y);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(x, y);
    }

    canvas.addEventListener('mousedown', startDrawing);
    canvas.addEventListener('mousemove', draw);
    window.addEventListener('mouseup', stopDrawing);

    canvas.addEventListener('touchstart', (e) => { e.preventDefault(); startDrawing(e.touches[0]); });
    canvas.addEventListener('touchmove', (e) => { e.preventDefault(); draw(e.touches[0]); });
    canvas.addEventListener('touchend', stopDrawing);

    clearBtn.addEventListener('click', () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        dataInput.value = ""; 
    });

    const inputDari = document.getElementById('tarikhDari');
    const inputHingga = document.getElementById('tarikhHingga');
    const inputJumlah = document.getElementById('jumlahCuti');
    const inputBaki = document.getElementById('bakiCuti');

    // DISANDARKAN PADA $baki_semasa DARI PHP YANG TELAH DIKEMASKINI/RESET OLEH ADMIN
    let bakiAsal = <?php echo $baki_semasa; ?>; 

    // Set initial baki value
    inputBaki.value = bakiAsal;

    function hitungCuti() {
        const dari = new Date(inputDari.value);
        const hingga = new Date(inputHingga.value);

        if (inputDari.value && inputHingga.value) {
            const diffTime = hingga - dari;
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;

            if (diffDays > 0) {
                inputJumlah.value = diffDays;
                
                // Check kalau melebihi baki yang ada
                if (diffDays > bakiAsal) {
                    alert("Amaran: Cuti tidak boleh melebihi baki yang ada (" + bakiAsal + " hari)!");
                    inputBaki.value = "Melebihi Had";
                    inputBaki.style.color = "red";
                } else {
                    const bakiBaru = bakiAsal - diffDays;
                    inputBaki.value = bakiBaru;
                    inputBaki.style.color = "black";
                }
            } else {
                inputJumlah.value = 0;
                inputBaki.value = bakiAsal;
                inputBaki.style.color = "black";
            }
        }
    }

    inputDari.addEventListener('change', hitungCuti);
    inputHingga.addEventListener('change', hitungCuti);
</script>
    
</body>
</html>