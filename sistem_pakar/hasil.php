
<?php
session_start();

require_once __DIR__ . '/proses/forward_chaining.php';

// ==========================================
// 1. VALIDASI SESSION
// ==========================================

if (!isset($_SESSION["kebutuhan_pc"])) {
    header("Location: konsultasi.php");
    exit;
}

$data = $_SESSION["kebutuhan_pc"];

// ==========================================
// 2. JALANKAN FORWARD CHAINING
// ==========================================

$hasilForward = prosesForwardChaining($koneksi, $data);

if (!empty($hasilForward['error'])) {
    die("Terjadi kesalahan: " . htmlspecialchars(
        $hasilForward['pesan'] ?? 'Proses rekomendasi gagal.',
        ENT_QUOTES,
        'UTF-8'
    ));
}

// ==========================================
// 3. DATA KONSULTASI
// ==========================================

$tujuan = $data["tujuan"] ?? "office";
$budget = $data["budget"] ?? "5-8";
$processor = $data["processor"] ?? "bebas";
$prioritas = $data["prioritas"] ?? "seimbang";

// ==========================================
// 4. TERJEMAHAN DATA
// ==========================================

$daftarTujuan = [
    "gaming" => "Gaming",
    "office" => "Pekerjaan Kantor",
    "design" => "Desain Grafis",
    "editing" => "Video Editing",
    "programming" => "Programming",
    "multitasking" => "Multitasking"
];

$daftarBudget = [
    "5" => "Di bawah Rp5 juta",
    "5-8" => "Rp5 juta - Rp8 juta",
    "8-12" => "Rp8 juta - Rp12 juta",
    "12-20" => "Rp12 juta - Rp20 juta",
    "20" => "Di atas Rp20 juta"
];

$daftarProcessor = [
    "intel" => "Intel",
    "amd" => "AMD",
    "bebas" => "Tidak ada preferensi"
];

$daftarPrioritas = [
    "performa" => "Performa tinggi",
    "hemat" => "Harga ekonomis",
    "seimbang" => "Seimbang",
    "upgrade" => "Mudah di-upgrade"
];

// ==========================================
// 5. FUNGSI KEAMANAN
// ==========================================

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// ==========================================
// 6. MENENTUKAN KELAS PC
// ==========================================

$kelas = "Belum dapat ditentukan";

$daftarKelas = [
    "K_ENTRY" => "Entry Level",
    "K_MID" => "Mid Range",
    "K_HIGH" => "High Performance"
];

foreach (($hasilForward["kesimpulan"] ?? []) as $hasil) {
    if (isset($daftarKelas[$hasil["kode"]])) {
        $kelas = $daftarKelas[$hasil["kode"]];
        break;
    }
}

// ==========================================
// 7. IKON KOMPONEN
// ==========================================

$ikonKomponen = [
    "Processor" => ["icon" => "microchip", "kode" => "CPU"],
    "Motherboard" => ["icon" => "server", "kode" => "MB"],
    "RAM" => ["icon" => "memory", "kode" => "RAM"],
    "Storage" => ["icon" => "hard-drive", "kode" => "SSD"],
    "VGA" => ["icon" => "display", "kode" => "GPU"],
    "PSU" => ["icon" => "bolt", "kode" => "PSU"]
];

// ==========================================
// 8. MENGOLAH REKOMENDASI KOMPONEN
// ==========================================

$spesifikasi = [];

foreach (($hasilForward["komponen"] ?? []) as $item) {

    $kategori = trim($item["kategori"] ?? "");

    $ikon = $ikonKomponen[$kategori] ?? [
        "icon" => "microchip",
        "kode" => "PC"
    ];

    $namaKomponen = trim($item["nama_komponen"] ?? "");
    $detail = trim($item["spesifikasi"] ?? "");

    // Penyesuaian pilihan processor

    if (strcasecmp($kategori, "Processor") === 0) {

        $pilihan = preg_split(
            '/\s*\/\s*/u',
            $namaKomponen,
            2
        );

        if (count($pilihan) === 2) {

            if ($processor === "intel") {
                $namaKomponen = trim($pilihan[0]);
            } elseif ($processor === "amd") {
                $namaKomponen = trim($pilihan[1]);
            }
        }

        $detailPilihan = preg_split(
            '/\s*\/\s*/u',
            $detail,
            2
        );

        if (
            count($detailPilihan) === 2 &&
            (
                stripos($detailPilihan[0], "Intel") !== false ||
                stripos($detailPilihan[0], "AMD") !== false
            )
        ) {

            if ($processor === "intel") {
                $detail = trim($detailPilihan[0]);
            } elseif ($processor === "amd") {
                $detail = trim($detailPilihan[1]);
            }
        }
    }

    $hasilKomponen = $namaKomponen;

    if ($detail !== "") {
        $hasilKomponen .= " — " . $detail;
    }

    $spesifikasi[] = [
        "nama" => $kategori,
        "deskripsi" => $item["deskripsi"] ?? "",
        "icon" => $ikon["icon"],
        "kode" => $ikon["kode"],
        "hasil" => $hasilKomponen
    ];
}

$jumlahKomponen = count($spesifikasi);

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Hasil Rekomendasi | PC Expert</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'DM Sans', sans-serif;
    background: #090b10;
    color: #f3f6fc;
    min-height: 100vh;
}

a {
    text-decoration: none;
    color: inherit;
}

/* NAVBAR */

.navbar {
    height: 76px;
    padding: 0 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #08090b;
    border-bottom: 1px solid #202631;
}

.logo {
    font-family: 'Manrope', sans-serif;
    font-size: 23px;
    font-weight: 800;
    letter-spacing: -1px;
}

.logo span {
    color: #58aaff;
}

.nav-link {
    color: #a5afbf;
    font-size: 14px;
    font-weight: 600;
}

.nav-link:hover {
    color: #58aaff;
}

/* CONTAINER */

.container {
    width: 84%;
    max-width: 1200px;
    margin: auto;
    padding: 60px 0 90px;
}

/* HERO */

.hero {
    padding: 45px;
    border: 1px solid #283344;
    border-radius: 24px;
    background:
        radial-gradient(circle at 90% 10%, rgba(40,120,230,.22), transparent 35%),
        linear-gradient(120deg, #101722, #0c111b);
    margin-bottom: 35px;
}

.eyebrow {
    color: #69b4ff;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    margin-bottom: 18px;
}

.hero h1 {
    font-family: 'Manrope', sans-serif;
    font-size: clamp(30px,4vw,45px);
    line-height: 1.2;
    margin-bottom: 15px;
}

.hero h1 span {
    color: #58aaff;
}

.hero p {
    color: #9ba9bb;
    max-width: 700px;
    font-size: 14px;
    line-height: 1.8;
}

.status {
    display: inline-flex;
    gap: 8px;
    margin-top: 25px;
    padding: 10px 15px;
    border: 1px solid rgba(74,190,140,.25);
    border-radius: 30px;
    background: rgba(74,190,140,.08);
    color: #62d6a3;
    font-size: 12px;
    font-weight: 700;
}

/* SECTION */

.section-heading {
    margin: 42px 0 20px;
}

.section-heading h2 {
    font-family: 'Manrope', sans-serif;
    font-size: 22px;
    margin-bottom: 7px;
}

.section-heading p {
    color: #8995a7;
    font-size: 13px;
    line-height: 1.7;
}

/* RINGKASAN */

.summary-grid {
    display: grid;
    grid-template-columns: repeat(4,1fr);
    gap: 15px;
}

.summary-card {
    background: #121720;
    border: 1px solid #252e3b;
    border-radius: 15px;
    padding: 20px;
    transition: .3s;
}

.summary-card:hover {
    border-color: #438edb;
    transform: translateY(-3px);
}

.summary-card small {
    display: block;
    color: #8290a3;
    font-size: 11px;
    margin-bottom: 10px;
}

.summary-card strong {
    font-size: 14px;
    line-height: 1.5;
}

/* KELAS PC */

.class-card {
    padding: 27px;
    background: linear-gradient(135deg,#151e2b,#101722);
    border: 1px solid #2c3b50;
    border-radius: 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.class-card small {
    display: block;
    color: #8b9bb0;
    font-size: 11px;
    letter-spacing: 1.5px;
    margin-bottom: 9px;
}

.class-card h3 {
    font-family: 'Manrope', sans-serif;
    font-size: 28px;
    color: #65b3ff;
}

.class-icon {
    width: 60px;
    height: 60px;
    border-radius: 16px;
    background: rgba(65,155,255,.12);
    display: flex;
    justify-content: center;
    align-items: center;
    color: #65b3ff;
    font-size: 25px;
}

/* KOMPONEN */

.component-grid {
    display: grid;
    grid-template-columns: repeat(2,1fr);
    gap: 16px;
}

.component-card {
    padding: 24px;
    background: #121720;
    border: 1px solid #252e3b;
    border-radius: 17px;
    transition: .3s;
}

.component-card:hover {
    border-color: #438edb;
    transform: translateY(-3px);
}

.component-top {
    display: flex;
    justify-content: space-between;
    margin-bottom: 20px;
}

.component-icon {
    width: 43px;
    height: 43px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    background: rgba(65,155,255,.12);
    color: #65b3ff;
}

.component-code {
    color: #75849a;
    font-size: 11px;
    font-weight: 800;
}

.component-card h3 {
    font-size: 17px;
    margin-bottom: 9px;
}

.component-card p {
    font-size: 12px;
    color: #8995a7;
    line-height: 1.6;
    margin-bottom: 17px;
}

.component-result {
    padding: 13px;
    background: #1a2534;
    border: 1px solid #2a3c54;
    border-radius: 10px;
    color: #9dccff;
    font-size: 13px;
    font-weight: 700;
    line-height: 1.7;
}

/* HASIL KOSONG */

.empty-result {
    padding: 24px;
    background: #211a16;
    border: 1px solid #59402b;
    border-radius: 15px;
    color: #ffc18a;
    line-height: 1.7;
}

/* TOMBOL */

.actions {
    display: flex;
    gap: 13px;
    flex-wrap: wrap;
    margin-top: 35px;
}

.btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 9px;
    padding: 14px 22px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    transition: .3s;
}

.btn-primary {
    color: white;
    background: #2676d8;
}

.btn-primary:hover {
    background: #398bed;
    transform: translateY(-2px);
}

.btn-secondary {
    color: #b8c6d8;
    border: 1px solid #303b4b;
    background: #151c27;
}

.btn-secondary:hover {
    border-color: #58aaff;
    color: #58aaff;
}

/* FOOTER */

footer {
    border-top: 1px solid #202631;
    padding: 25px 8%;
    text-align: center;
    color: #657286;
    font-size: 12px;
}

/* RESPONSIVE */

@media(max-width:850px) {

    .container {
        width: 90%;
    }

    .summary-grid {
        grid-template-columns: repeat(2,1fr);
    }
}

@media(max-width:600px) {

    .navbar {
        padding: 0 5%;
    }

    .container {
        padding-top: 35px;
    }

    .hero {
        padding: 27px;
    }

    .component-grid {
        grid-template-columns: 1fr;
    }

    .summary-grid {
        grid-template-columns: 1fr 1fr;
    }

    .class-card h3 {
        font-size: 21px;
    }

    .actions .btn {
        width: 100%;
    }
}

</style>

</head>

<body>

<nav class="navbar">

    <a href="index.php" class="logo">
        PC<span>EXPERT.</span>
    </a>

    <a href="index.php" class="nav-link">
        <i class="fa-solid fa-house"></i>
        Kembali ke Beranda
    </a>

</nav>

<main class="container">

    <!-- HERO -->

    <section class="hero">

        <div class="eyebrow">
            <i class="fa-solid fa-microchip"></i>
            PC EXPERT / RECOMMENDATION RESULT
        </div>

        <h1>
            Rekomendasi PC
            <span>Sesuai Kebutuhan Anda.</span>
        </h1>

        <p>
            Sistem telah menganalisis jawaban konsultasi menggunakan
            metode Forward Chaining. Berikut adalah hasil rekomendasi
            spesifikasi komputer yang sesuai dengan kebutuhan dan anggaran Anda.
        </p>

        <div class="status">
            <i class="fa-solid fa-circle-check"></i>
            Rekomendasi berhasil dibuat
        </div>

    </section>

    <!-- RINGKASAN -->

    <div class="section-heading">
        <h2>Ringkasan Konsultasi</h2>
        <p>Informasi kebutuhan komputer berdasarkan jawaban pengguna.</p>
    </div>

    <section class="summary-grid">

        <div class="summary-card">
            <small>Tujuan Penggunaan</small>
            <strong><?= e($daftarTujuan[$tujuan] ?? $tujuan); ?></strong>
        </div>

        <div class="summary-card">
            <small>Anggaran</small>
            <strong><?= e($daftarBudget[$budget] ?? $budget); ?></strong>
        </div>

        <div class="summary-card">
            <small>Processor</small>
            <strong><?= e($daftarProcessor[$processor] ?? $processor); ?></strong>
        </div>

        <div class="summary-card">
            <small>Prioritas</small>
            <strong><?= e($daftarPrioritas[$prioritas] ?? $prioritas); ?></strong>
        </div>

    </section>

    <!-- KELAS REKOMENDASI -->

    <div class="section-heading">
        <h2>Kelas Rekomendasi PC</h2>
        <p>Kelas komputer yang dihasilkan berdasarkan kebutuhan dan anggaran Anda.</p>
    </div>

    <section class="class-card">

        <div>
            <small>HASIL REKOMENDASI</small>
            <h3><?= e($kelas); ?></h3>
        </div>

        <div class="class-icon">
            <i class="fa-solid fa-computer"></i>
        </div>

    </section>

    <!-- SPESIFIKASI KOMPONEN -->

    <div class="section-heading">
        <h2>Spesifikasi Komponen</h2>
        <p>
            <?= $jumlahKomponen; ?> komponen rekomendasi berdasarkan hasil analisis sistem pakar.
        </p>
    </div>

    <?php if (!empty($spesifikasi)): ?>

        <section class="component-grid">

            <?php foreach ($spesifikasi as $item): ?>

                <article class="component-card">

                    <div class="component-top">

                        <div class="component-icon">
                            <i class="fa-solid fa-<?= e($item["icon"]); ?>"></i>
                        </div>

                        <span class="component-code">
                            <?= e($item["kode"]); ?>
                        </span>

                    </div>

                    <h3><?= e($item["nama"]); ?></h3>

                    <p><?= e($item["deskripsi"]); ?></p>

                    <div class="component-result">
                        <?= e($item["hasil"]); ?>
                    </div>

                </article>

            <?php endforeach; ?>

        </section>

    <?php else: ?>

        <div class="empty-result">
            <strong>Rekomendasi belum ditemukan.</strong>
            <p>Periksa kembali aturan dan hubungan rekomendasi pada database.</p>
        </div>

    <?php endif; ?>

    <!-- TOMBOL -->

    <div class="actions">

        <a href="konsultasi.php" class="btn btn-primary">
            <i class="fa-solid fa-rotate"></i>
            Konsultasi Ulang
        </a>

        <a href="index.php" class="btn btn-secondary">
            <i class="fa-solid fa-house"></i>
            Kembali ke Beranda
        </a>

    </div>

</main>

<footer>
    &copy; <?= date("Y"); ?> PC Expert.
    Sistem Pakar Rekomendasi Spesifikasi Komputer.
</footer>

</body>
</html>
