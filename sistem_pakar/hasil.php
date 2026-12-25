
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
        $hasilForward['pesan'],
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

foreach ($hasilForward["kesimpulan"] as $hasil) {
    if (isset($daftarKelas[$hasil["kode"]])) {
        $kelas = $daftarKelas[$hasil["kode"]];
        break;
    }
}

// ==========================================
// 7. MENGAMBIL FAKTA DATABASE
// ==========================================

$semuaIdFakta = array_unique(array_merge(
    $hasilForward["fakta_awal"] ?? [],
    $hasilForward["fakta_aktif"] ?? []
));

$namaFakta = [];

if (!empty($semuaIdFakta)) {

    $placeholder = implode(
        ",",
        array_fill(0, count($semuaIdFakta), "?")
    );

    $queryNamaFakta = $koneksi->prepare("
        SELECT id, kode, nama_fakta
        FROM fakta
        WHERE id IN ($placeholder)
    ");

    $queryNamaFakta->execute(array_values($semuaIdFakta));

    foreach ($queryNamaFakta->fetchAll(PDO::FETCH_ASSOC) as $fakta) {
        $namaFakta[(int)$fakta["id"]] = $fakta;
    }
}

// ==========================================
// 8. IKON KOMPONEN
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
// 9. MENGOLAH REKOMENDASI KOMPONEN
// ==========================================

$spesifikasi = [];

foreach ($hasilForward["komponen"] as $item) {

    $kategori = trim($item["kategori"] ?? "");

    $ikon = $ikonKomponen[$kategori] ?? [
        "icon" => "microchip",
        "kode" => "PC"
    ];

    $namaKomponen = trim($item["nama_komponen"] ?? "");
    $detail = trim($item["spesifikasi"] ?? "");

    // Penyesuaian processor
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

// ==========================================
// 10. DATA INFERENSI
// ==========================================

$faktaAwal = $hasilForward["fakta_awal"] ?? [];
$faktaAktif = $hasilForward["fakta_aktif"] ?? [];
$kesimpulan = $hasilForward["kesimpulan"] ?? [];
$aturanAktif = $hasilForward["aturan_aktif"] ?? [];
$riwayat = $hasilForward["riwayat_inferensi"] ?? [];

$jumlahKomponen = count($spesifikasi);
$jumlahAturan = count($aturanAktif);
$jumlahFaktaBaru = count($hasilForward["kesimpulan"] ?? []);
$jumlahIterasi = $hasilForward["jumlah_iterasi"] ?? 0;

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

.container {
    width: 84%;
    max-width: 1200px;
    margin: auto;
    padding: 60px 0 90px;
}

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

/* STATISTIK INFERENSI */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 15px;
}

.stat-card {
    background: #121923;
    border: 1px solid #283748;
    border-radius: 15px;
    padding: 22px;
}

.stat-card small {
    color: #8999ad;
    font-size: 11px;
    display: block;
    margin-bottom: 12px;
}

.stat-card strong {
    font-family: 'Manrope', sans-serif;
    font-size: 28px;
    color: #63b4ff;
}

/* FAKTA */

.fact-box {
    background: #111923;
    border: 1px solid #293748;
    border-radius: 16px;
    padding: 24px;
}

.fact-list {
    display: grid;
    grid-template-columns: repeat(2,1fr);
    gap: 12px;
}

.fact-item {
    padding: 14px;
    background: #182333;
    border: 1px solid #2b4059;
    border-radius: 10px;
}

.fact-item strong {
    display: block;
    color: #9dccff;
    font-size: 13px;
    margin-bottom: 5px;
}

.fact-item span {
    color: #8193a9;
    font-size: 11px;
}

/* RIWAYAT ATURAN */

.method-card {
    padding: 25px;
    background: #101720;
    border: 1px solid #263343;
    border-radius: 17px;
}

.method-card > p {
    color: #98a5b7;
    font-size: 13px;
    line-height: 1.8;
    margin-top: 12px;
}

.rule-list {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    margin-top: 18px;
}

.rule-item {
    padding: 9px 14px;
    border-radius: 8px;
    border: 1px solid #2a4562;
    background: #17283c;
    color: #8fc6ff;
    font-size: 12px;
    font-weight: 700;
}

/* TAHAP INFERENSI */

.inference-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.inference-item {
    position: relative;
    padding: 22px;
    background: #121923;
    border: 1px solid #293748;
    border-radius: 15px;
}

.inference-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 15px;
}

.inference-header strong {
    color: #71baff;
    font-size: 14px;
}

.inference-header span {
    color: #63d6a1;
    font-size: 11px;
    font-weight: 700;
}

.inference-item small {
    color: #8393a8;
    font-size: 11px;
    display: block;
    margin-bottom: 9px;
}

.inference-item p {
    color: #d5dfeb;
    font-size: 13px;
    line-height: 1.7;
}

.inference-result {
    margin-top: 15px;
    padding: 13px;
    border-radius: 9px;
    background: #192a3e;
    border: 1px solid #2b4867;
    color: #9dccff;
    font-size: 13px;
    line-height: 1.7;
}

/* KESIMPULAN */

.conclusion-box {
    padding: 23px;
    background: linear-gradient(120deg,#142538,#111a27);
    border: 1px solid #315273;
    border-radius: 15px;
}

.conclusion-box p {
    color: #a8bad0;
    font-size: 13px;
    line-height: 1.8;
    margin-top: 10px;
}

.empty-result {
    padding: 24px;
    background: #211a16;
    border: 1px solid #59402b;
    border-radius: 15px;
    color: #ffc18a;
    line-height: 1.7;
}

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

footer {
    border-top: 1px solid #202631;
    padding: 25px 8%;
    text-align: center;
    color: #657286;
    font-size: 12px;
}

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

    .component-grid,
    .fact-list {
        grid-template-columns: 1fr;
    }

    .summary-grid {
        grid-template-columns: 1fr 1fr;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .class-card h3 {
        font-size: 21px;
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
            metode Forward Chaining. Berikut hasil rekomendasi,
            fakta, aturan, dan tahapan penalaran yang digunakan.
        </p>

        <div class="status">
            <i class="fa-solid fa-circle-check"></i>
            Proses analisis selesai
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

    <!-- HASIL KELAS -->

    <div class="section-heading">
        <h2>Kelas Rekomendasi PC</h2>
        <p>Kesimpulan utama dari proses inferensi.</p>
    </div>

    <section class="class-card">

        <div>
            <small>HASIL FORWARD CHAINING</small>
            <h3><?= e($kelas); ?></h3>
        </div>

        <div class="class-icon">
            <i class="fa-solid fa-computer"></i>
        </div>

    </section>

    <!-- STATISTIK -->

    <div class="section-heading">
        <h2>Statistik Proses Inferensi</h2>
        <p>Ringkasan aktivitas mesin Forward Chaining.</p>
    </div>

    <section class="stats-grid">

        <div class="stat-card">
            <small>Fakta Awal</small>
            <strong><?= count($faktaAwal); ?></strong>
        </div>

        <div class="stat-card">
            <small>Aturan Aktif</small>
            <strong><?= $jumlahAturan; ?></strong>
        </div>

        <div class="stat-card">
            <small>Iterasi Inferensi</small>
            <strong><?= $jumlahIterasi; ?></strong>
        </div>

    </section>

    <!-- SPESIFIKASI -->

    <div class="section-heading">
        <h2>Spesifikasi Komponen</h2>
        <p><?= $jumlahKomponen; ?> komponen diperoleh dari database rekomendasi.</p>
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

    <!-- FAKTA AWAL -->

    <div class="section-heading">
        <h2>Fakta Awal</h2>
        <p>Fakta yang diperoleh dari jawaban konsultasi pengguna.</p>
    </div>

    <section class="fact-box">

        <div class="fact-list">

            <?php foreach ($faktaAwal as $idFakta): ?>

                <?php
                $f = $namaFakta[$idFakta] ?? null;
                ?>

                <?php if ($f): ?>

                    <div class="fact-item">
                        <strong><?= e($f["kode"]); ?></strong>
                        <span><?= e($f["nama_fakta"]); ?></span>
                    </div>

                <?php endif; ?>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- FAKTA BARU -->

    <div class="section-heading">
        <h2>Fakta Hasil Inferensi</h2>
        <p>Fakta baru yang berhasil diperoleh setelah pencocokan aturan.</p>
    </div>

    <section class="fact-box">

        <div class="fact-list">

            <?php if (!empty($kesimpulan)): ?>

                <?php foreach ($kesimpulan as $f): ?>

                    <div class="fact-item">
                        <strong><?= e($f["kode"]); ?></strong>
                        <span><?= e($f["nama_fakta"]); ?></span>
                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>Belum ada fakta baru yang dihasilkan.</p>

            <?php endif; ?>

        </div>

    </section>

    <!-- ATURAN AKTIF -->

    <div class="section-heading">
        <h2>Aturan Produksi yang Aktif</h2>
        <p>Daftar aturan database yang seluruh syaratnya terpenuhi.</p>
    </div>

    <section class="method-card">

        <h3>
            <i class="fa-solid fa-code-branch"></i>
            Rule Activation
        </h3>

        <p>
            Aturan aktif merupakan aturan yang seluruh fakta
            prasyaratnya telah ditemukan dalam kumpulan fakta aktif.
        </p>

        <div class="rule-list">

            <?php if (!empty($aturanAktif)): ?>

                <?php foreach ($aturanAktif as $kode): ?>

                    <span class="rule-item">
                        <i class="fa-solid fa-check"></i>
                        <?= e($kode); ?>
                    </span>

                <?php endforeach; ?>

            <?php else: ?>

                <span class="rule-item">
                    Belum ada aturan aktif
                </span>

            <?php endif; ?>

        </div>

    </section>

    <!-- RIWAYAT INFERENSI -->

    <div class="section-heading">
        <h2>Riwayat Proses Forward Chaining</h2>
        <p>Urutan aturan yang berhasil diproses oleh mesin inferensi.</p>
    </div>

    <?php if (!empty($riwayat)): ?>

        <section class="inference-list">

            <?php foreach ($riwayat as $index => $proses): ?>

                <article class="inference-item">

                    <div class="inference-header">

                        <strong>
                            Tahap <?= $index + 1; ?> —
                            <?= e($proses["aturan"]); ?>
                        </strong>

                        <span>
                            <i class="fa-solid fa-circle-check"></i>
                            <?= e($proses["status"]); ?>
                        </span>

                    </div>

                    <small>
                        Iterasi ke-<?= e($proses["iterasi"]); ?>
                    </small>

                    <p>
                        <strong>Fakta prasyarat:</strong>
                    </p>

                    <?php foreach ($proses["syarat"] as $idSyarat): ?>

                        <?php
                        $faktaSyarat = $namaFakta[$idSyarat] ?? null;
                        ?>

                        <p>
                            <?php if ($faktaSyarat): ?>
                                <?= e($faktaSyarat["kode"]); ?>
                                — <?= e($faktaSyarat["nama_fakta"]); ?>
                            <?php else: ?>
                                Fakta ID <?= e($idSyarat); ?>
                            <?php endif; ?>
                        </p>

                    <?php endforeach; ?>

                    <div class="inference-result">

                        <strong>Kesimpulan aturan:</strong>

                        <?php
                        $hasilId = (int)$proses["hasil"];
                        $faktaHasil = $namaFakta[$hasilId] ?? null;
                        ?>

                        <p>
                            <?php if ($faktaHasil): ?>

                                <?= e($faktaHasil["kode"]); ?>
                                — <?= e($faktaHasil["nama_fakta"]); ?>

                            <?php else: ?>

                                Fakta ID <?= e($hasilId); ?>

                            <?php endif; ?>
                        </p>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

    <?php else: ?>

        <div class="empty-result">
            Belum ada riwayat inferensi yang berhasil dijalankan.
        </div>

    <?php endif; ?>

    <!-- PENJELASAN METODE -->

    <div class="section-heading">
        <h2>Kesimpulan Sistem Pakar</h2>
        <p>Penjelasan proses pengambilan keputusan sistem.</p>
    </div>

    <section class="conclusion-box">

        <h3>
            <i class="fa-solid fa-brain"></i>
            Analisis Forward Chaining
        </h3>

        <p>
            Sistem memulai proses dengan <?= count($faktaAwal); ?>
            fakta awal dari jawaban konsultasi. Selanjutnya,
            mesin inferensi mencocokkan fakta tersebut dengan
            aturan produksi yang tersimpan dalam database.
        </p>

        <p>
            Sebanyak <?= $jumlahAturan; ?> aturan berhasil diaktifkan
            melalui <?= $jumlahIterasi; ?> iterasi pemeriksaan.
            Proses menghasilkan <?= $jumlahFaktaBaru; ?> fakta
            kesimpulan dan kelas rekomendasi
            <strong><?= e($kelas); ?></strong>.
        </p>

        <p>
            Berdasarkan kesimpulan tersebut, sistem mengambil
            <?= $jumlahKomponen; ?> rekomendasi komponen komputer
            dari database.
        </p>

    </section>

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
