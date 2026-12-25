
<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $_SESSION["kebutuhan_pc"] = [
        "tujuan" => $_POST["tujuan"] ?? "",
        "budget" => $_POST["budget"] ?? "",
        "processor" => $_POST["processor"] ?? "",
        "prioritas" => $_POST["prioritas"] ?? ""
    ];

    header("Location: hasil.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Konsultasi PC | PC Expert</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: #08090b;
    color: #f5f5f5;
    font-family: 'DM Sans', sans-serif;
}

/* NAVBAR */
.navbar {
    height: 95px;
    padding: 0 6%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #08090b;
    border-bottom: 1px solid #202127;
}

.logo {
    display: flex;
    align-items: center;
    gap: 14px;
    color: white;
    text-decoration: none;
    font-family: 'Manrope', sans-serif;
    font-size: 23px;
    font-weight: 800;
}

.logo-box {
    width: 55px;
    height: 55px;
    display: grid;
    place-items: center;
    background: #e9eaed;
    color: #08090b;
    border-radius: 14px;
    font-size: 22px;
}

.logo-muted {
    color: #9298a3;
    font-weight: 500;
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 38px;
}

.nav-links a {
    color: #a6a9b2;
    text-decoration: none;
    font-weight: 600;
    transition: .25s;
}

.nav-links a:hover,
.nav-links .active {
    color: white;
}

.nav-button {
    padding: 17px 28px;
    border-radius: 9px;
    background: #e9eaed;
    color: #08090b !important;
}

/* MAIN */
.main {
    min-height: calc(100vh - 95px);
    padding: 75px 6% 100px;
    background:
        radial-gradient(ellipse at 85% 35%, rgba(28, 94, 165, .17), transparent 38%),
        linear-gradient(115deg, #090a0d, #11151d);
}

.container {
    max-width: 1450px;
    margin: auto;
}

.top-label {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    padding: 12px 19px;
    border: 1px solid #30343d;
    background: rgba(255,255,255,.035);
    border-radius: 5px;
    color: #c4c8d0;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    margin-bottom: 38px;
}

.top-label span {
    color: #58aaff;
}

/* LAYOUT */
.layout {
    display: grid;
    grid-template-columns: 1fr .9fr;
    gap: 85px;
    align-items: center;
}

.intro h1 {
    font-family: 'Manrope', sans-serif;
    font-size: clamp(42px, 5vw, 72px);
    line-height: 1.12;
    letter-spacing: -3px;
    margin-bottom: 27px;
}

.intro h1 span {
    color: #a6adb8;
}

.intro p {
    max-width: 620px;
    color: #a4aab5;
    font-size: 16px;
    line-height: 1.9;
}

.intro-image {
    margin-top: 42px;
    position: relative;
}

.intro-image img {
    display: block;
    width: 100%;
    height: 290px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid #343a46;
    filter: brightness(.78);
}

.image-caption {
    position: absolute;
    bottom: 20px;
    left: 22px;
    color: white;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 2px;
}

/* FORM CARD */
.form-card {
    background: linear-gradient(145deg, #171b23, #10141b);
    border: 1px solid #343a46;
    border-radius: 12px;
    padding: 42px;
    box-shadow: 0 30px 80px rgba(0,0,0,.35);
}

.form-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 22px;
    border-bottom: 1px solid #303641;
    margin-bottom: 28px;
}

.form-top small {
    color: #58aaff;
    font-size: 11px;
    letter-spacing: 2px;
    font-weight: 800;
}

.form-top span {
    color: #858d9b;
    font-size: 12px;
}

.form-card h2 {
    font-family: 'Manrope', sans-serif;
    font-size: 27px;
    margin-bottom: 10px;
}

.form-description {
    color: #929aa8;
    font-size: 14px;
    line-height: 1.8;
    margin-bottom: 30px;
}

.form-group {
    margin-bottom: 23px;
}

.form-group label {
    display: block;
    color: #e8eaf0;
    font-weight: 700;
    font-size: 14px;
    margin-bottom: 11px;
}

.form-group label span {
    color: #58aaff;
    margin-right: 9px;
}

.form-group select {
    width: 100%;
    padding: 17px 16px;
    border-radius: 6px;
    border: 1px solid #353d4a;
    background: #0b0f16;
    color: #e8eaf0;
    font-size: 14px;
    font-family: inherit;
    outline: none;
    transition: .25s;
}

.form-group select:focus {
    border-color: #58aaff;
    box-shadow: 0 0 0 3px rgba(67,143,229,.12);
}

.form-group select option {
    background: #11151d;
    color: white;
}

.submit-button {
    width: 100%;
    padding: 19px;
    border: none;
    border-radius: 7px;
    background: #e9eaed;
    color: #08090b;
    font-size: 14px;
    font-weight: 800;
    letter-spacing: .5px;
    cursor: pointer;
    margin-top: 8px;
    transition: .25s;
}

.submit-button:hover {
    background: #58aaff;
    color: white;
    transform: translateY(-2px);
}

.form-note {
    text-align: center;
    color: #737d8d;
    font-size: 10px;
    letter-spacing: 1.5px;
    margin-top: 20px;
}

.back-link {
    display: inline-block;
    color: #a8b0bd;
    text-decoration: none;
    margin-top: 27px;
    font-size: 14px;
    transition: .25s;
}

.back-link:hover {
    color: #58aaff;
}

/* RESPONSIVE */
@media(max-width: 1000px) {
    .layout {
        grid-template-columns: 1fr;
        gap: 45px;
    }

    .intro-image img {
        height: 260px;
    }
}

@media(max-width: 600px) {
    .navbar {
        height: 75px;
        padding: 0 5%;
    }

    .logo {
        font-size: 19px;
    }

    .logo-box {
        width: 43px;
        height: 43px;
    }

    .nav-links {
        gap: 12px;
    }

    .nav-links a:not(.nav-button) {
        display: none;
    }

    .nav-button {
        padding: 12px 15px;
        font-size: 12px;
    }

    .main {
        padding: 45px 5% 65px;
    }

    .intro h1 {
        font-size: 42px;
        letter-spacing: -2px;
    }

    .form-card {
        padding: 25px 20px;
    }
}
</style>
</head>

<body>

<header class="navbar">
    <a href="index.php" class="logo">
        <div class="logo-box">PC</div>
        <span>PC<span class="logo-muted">EXPERT</span></span>
    </a>

    <nav class="nav-links">
        <a href="index.php">Beranda</a>
        <a href="konsultasi.php" class="active">Konsultasi</a>
        <a href="index.php#cara-kerja">Cara Kerja</a>
        <a href="konsultasi.php" class="nav-button">Mulai Konsultasi ↗</a>
    </nav>
</header>

<main class="main">
<div class="container">

    <div class="top-label">
        <span>●</span> PC EXPERT / SMART CONSULTATION
    </div>

    <div class="layout">

        <section class="intro">
            <h1>
                Rancang PC
                <br>
                <span>Sesuai Kebutuhan Anda.</span>
            </h1>

            <p>
                Setiap kebutuhan membutuhkan spesifikasi komputer
                yang berbeda. Jawab beberapa pertanyaan berikut
                untuk membantu PC Expert menentukan rekomendasi
                komputer yang sesuai dengan kebutuhan dan anggaran Anda.
            </p>

            <div class="intro-image">
                <img
                    src="https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1000&q=85"
                    alt="Komputer PC">
                <div class="image-caption">
                    PC EXPERT / BUILD YOUR IDEAL PC
                </div>
            </div>
        </section>

        <section class="form-card">

            <div class="form-top">
                <small>01 / USER CONFIGURATION</small>
                <span>04 Pertanyaan</span>
            </div>

            <h2>Mulai Konsultasi</h2>

            <p class="form-description">
                Lengkapi informasi berikut agar sistem dapat
                menganalisis kebutuhan komputer Anda.
            </p>

            <form method="POST" action="">

                <div class="form-group">
                    <label><span>01.</span> Kebutuhan utama komputer</label>
                    <select name="tujuan" required>
                        <option value="">Pilih kebutuhan Anda</option>
                        <option value="gaming">Gaming</option>
                        <option value="office">Pekerjaan Kantor</option>
                        <option value="design">Desain Grafis</option>
                        <option value="editing">Video Editing</option>
                        <option value="programming">Programming</option>
                        <option value="multitasking">Multitasking</option>
                    </select>
                </div>

                <div class="form-group">
                    <label><span>02.</span> Anggaran pembelian PC</label>
                    <select name="budget" required>
                        <option value="">Pilih anggaran Anda</option>
                        <option value="5">Di bawah Rp5 juta</option>
                        <option value="5-8">Rp5 juta – Rp8 juta</option>
                        <option value="8-12">Rp8 juta – Rp12 juta</option>
                        <option value="12-20">Rp12 juta – Rp20 juta</option>
                        <option value="20">Di atas Rp20 juta</option>
                    </select>
                </div>

                <div class="form-group">
                    <label><span>03.</span> Preferensi prosesor</label>
                    <select name="processor" required>
                        <option value="">Pilih preferensi prosesor</option>
                        <option value="intel">Intel</option>
                        <option value="amd">AMD</option>
                        <option value="bebas">Tidak ada preferensi</option>
                    </select>
                </div>

                <div class="form-group">
                    <label><span>04.</span> Prioritas utama Anda</label>
                    <select name="prioritas" required>
                        <option value="">Pilih prioritas</option>
                        <option value="performa">Performa tinggi</option>
                        <option value="hemat">Harga ekonomis</option>
                        <option value="seimbang">Performa dan harga seimbang</option>
                        <option value="upgrade">Mudah di-upgrade</option>
                    </select>
                </div>

                <button type="submit" class="submit-button">
                    ANALISIS KEBUTUHAN PC &nbsp; ↗
                </button>

                <p class="form-note">
                    PC EXPERT — SMART PC RECOMMENDATION SYSTEM
                </p>

            </form>

            <a href="index.php" class="back-link">
                ← Kembali ke Beranda
            </a>

        </section>

    </div>
</div>
</main>

</body>
</html>
