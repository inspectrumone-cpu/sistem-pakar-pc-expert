
<?php

require_once __DIR__ . '/../config/koneksi.php';

function prosesForwardChaining($koneksi, $kebutuhan)
{
    // ==========================================
    // 1. PEMETAAN JAWABAN MENJADI FAKTA
    // ==========================================

    $pemetaan = [
        'tujuan' => [
            'gaming'       => 'T_GAMING',
            'office'       => 'T_OFFICE',
            'design'       => 'T_DESIGN',
            'editing'      => 'T_EDIT',
            'programming'  => 'T_PROGRAM',
            'multitasking' => 'T_MULTI'
        ],

        'budget' => [
            '5'     => 'B_5',
            '5-8'   => 'B_5_8',
            '8-12'  => 'B_8_12',
            '12-20' => 'B_12_20',
            '20'    => 'B_20'
        ],

        'processor' => [
            'intel' => 'P_INTEL',
            'amd'   => 'P_AMD',
            'bebas' => 'P_BEBAS'
        ],

        'prioritas' => [
            'performa' => 'PR_PERF',
            'hemat'    => 'PR_HEMAT',
            'seimbang' => 'PR_BAL',
            'upgrade'  => 'PR_UP'
        ]
    ];


    // ==========================================
    // 2. VALIDASI INPUT KONSULTASI
    // ==========================================

    $kodeFakta = [];
    $jawabanValid = [];

    foreach ($pemetaan as $kategori => $pilihan) {

        $jawaban = strtolower(
            trim((string)($kebutuhan[$kategori] ?? ''))
        );

        if (!isset($pilihan[$jawaban])) {
            return [
                'error' => true,
                'pesan' => "Jawaban kategori {$kategori} tidak valid.",
                'fakta' => [],
                'kesimpulan' => [],
                'komponen' => [],
                'aturan_aktif' => [],
                'riwayat_inferensi' => [],
                'processor' => 'bebas'
            ];
        }

        $kodeFakta[] = $pilihan[$jawaban];
        $jawabanValid[$kategori] = $jawaban;
    }


    // ==========================================
    // 3. MENGAMBIL FAKTA DARI DATABASE
    // ==========================================

    $placeholder = implode(
        ',',
        array_fill(0, count($kodeFakta), '?')
    );

    $queryFakta = $koneksi->prepare("
        SELECT id, kode, nama_fakta
        FROM fakta
        WHERE kode IN ($placeholder)
    ");

    $queryFakta->execute($kodeFakta);

    $dataFakta = $queryFakta->fetchAll(PDO::FETCH_ASSOC);

    $petaIdFakta = [];

    foreach ($dataFakta as $fakta) {
        $petaIdFakta[$fakta['kode']] = (int)$fakta['id'];
    }

    $faktaAktif = [];

    foreach ($kodeFakta as $kode) {

        if (!isset($petaIdFakta[$kode])) {
            return [
                'error' => true,
                'pesan' => "Fakta {$kode} belum tersedia di database.",
                'fakta' => $kodeFakta,
                'kesimpulan' => [],
                'komponen' => [],
                'aturan_aktif' => [],
                'riwayat_inferensi' => [],
                'processor' => $jawabanValid['processor']
            ];
        }

        $faktaAktif[] = $petaIdFakta[$kode];
    }

    $faktaAwal = $faktaAktif;


    // ==========================================
    // 4. MENGAMBIL ATURAN
    // ==========================================

    $sqlAturan = "
        SELECT
            id,
            kode,
            kesimpulan_fakta_id
        FROM aturan
        ORDER BY id ASC
    ";

    $aturan = $koneksi->query($sqlAturan)
                       ->fetchAll(PDO::FETCH_ASSOC);


    // ==========================================
    // 5. MENGAMBIL DETAIL SYARAT ATURAN
    // ==========================================

    $sqlDetail = "
        SELECT
            aturan_id,
            fakta_id
        FROM aturan_detail
        ORDER BY aturan_id ASC
    ";

    $detailAturan = $koneksi->query($sqlDetail)
                            ->fetchAll(PDO::FETCH_ASSOC);

    $syaratAturan = [];

    foreach ($detailAturan as $detail) {

        $idAturan = (int)$detail['aturan_id'];

        $syaratAturan[$idAturan][] =
            (int)$detail['fakta_id'];
    }


    // ==========================================
    // 6. PROSES INFERENSI FORWARD CHAINING
    // ==========================================

    $kesimpulan = [];
    $aturanAktif = [];
    $riwayatInferensi = [];

    $aturanSudahDijalankan = [];

    $iterasi = 0;
    $berubah = true;

    while ($berubah) {

        $berubah = false;
        $iterasi++;

        foreach ($aturan as $rule) {

            $idAturan = (int)$rule['id'];

            $kodeAturan = $rule['kode'];

            $hasil = (int)$rule['kesimpulan_fakta_id'];

            // Aturan tanpa syarat tidak dijalankan
            if (
                !isset($syaratAturan[$idAturan]) ||
                empty($syaratAturan[$idAturan])
            ) {
                continue;
            }

            // Aturan yang sudah dijalankan tidak diulang
            if (isset($aturanSudahDijalankan[$idAturan])) {
                continue;
            }

            $syarat = $syaratAturan[$idAturan];

            // Memeriksa seluruh syarat aturan
            $syaratBelumTerpenuhi = array_diff(
                $syarat,
                $faktaAktif
            );

            if (empty($syaratBelumTerpenuhi)) {

                // Tandai aturan sudah dijalankan
                $aturanSudahDijalankan[$idAturan] = true;

                $aturanAktif[] = $kodeAturan;

                // Simpan fakta baru jika belum tersedia
                if (!in_array($hasil, $faktaAktif, true)) {

                    $faktaAktif[] = $hasil;
                    $kesimpulan[] = $hasil;

                    $berubah = true;
                }

                // Catat proses inferensi
                $riwayatInferensi[] = [
                    'iterasi' => $iterasi,
                    'aturan' => $kodeAturan,
                    'syarat' => $syarat,
                    'hasil' => $hasil,
                    'status' => 'Terpenuhi'
                ];
            }
        }
    }


    // ==========================================
    // 7. MENGAMBIL REKOMENDASI KOMPONEN
    // ==========================================

    $komponen = [];

    if (!empty($kesimpulan)) {

        $placeholder = implode(
            ',',
            array_fill(0, count($kesimpulan), '?')
        );

        $sqlKomponen = "
            SELECT
                k.id,
                k.kategori,
                k.nama_komponen,
                k.spesifikasi,
                k.deskripsi
            FROM rekomendasi r
            INNER JOIN komponen k
                ON k.id = r.komponen_id
            WHERE r.fakta_id IN ($placeholder)
            ORDER BY r.id ASC
        ";

        $queryKomponen = $koneksi->prepare($sqlKomponen);

        $queryKomponen->execute($kesimpulan);

        $dataKomponen = $queryKomponen->fetchAll(
            PDO::FETCH_ASSOC
        );

        // Menghindari komponen yang sama muncul berulang
        $komponenUnik = [];

        foreach ($dataKomponen as $item) {

            $kunci = implode('|', [
                $item['kategori'],
                $item['nama_komponen'],
                $item['spesifikasi']
            ]);

            if (!isset($komponenUnik[$kunci])) {

                $komponenUnik[$kunci] = true;

                $komponen[] = $item;
            }
        }
    }


    // ==========================================
    // 8. PENYESUAIAN PROCESSOR INTEL / AMD
    // ==========================================

    $pilihanProcessor = $jawabanValid['processor'];

    foreach ($komponen as &$item) {

        $kategori = strtolower(
            trim($item['kategori'] ?? '')
        );

        if ($kategori !== 'processor') {
            continue;
        }

        $nama = $item['nama_komponen'] ?? '';

        $daftarProcessor = preg_split(
            '/\s*\/\s*/u',
            $nama,
            2
        );

        if (count($daftarProcessor) !== 2) {
            continue;
        }

        if ($pilihanProcessor === 'intel') {

            $item['nama_komponen'] = trim(
                $daftarProcessor[0]
            );

        } elseif ($pilihanProcessor === 'amd') {

            $item['nama_komponen'] = trim(
                $daftarProcessor[1]
            );
        }
    }

    unset($item);


    // ==========================================
    // 9. MENGAMBIL NAMA FAKTA KESIMPULAN
    // ==========================================

    $namaKesimpulan = [];

    if (!empty($kesimpulan)) {

        $placeholder = implode(
            ',',
            array_fill(0, count($kesimpulan), '?')
        );

        $queryHasil = $koneksi->prepare("
            SELECT id, kode, nama_fakta
            FROM fakta
            WHERE id IN ($placeholder)
            ORDER BY id ASC
        ");

        $queryHasil->execute($kesimpulan);

        $namaKesimpulan = $queryHasil->fetchAll(
            PDO::FETCH_ASSOC
        );
    }


    // ==========================================
    // 10. MENGEMBALIKAN HASIL SISTEM PAKAR
    // ==========================================

    return [

        'error' => false,

        // Fakta awal dari jawaban pengguna
        'fakta' => $kodeFakta,

        // ID fakta awal
        'fakta_awal' => $faktaAwal,

        // Seluruh fakta yang aktif
        'fakta_aktif' => $faktaAktif,

        // Hasil kesimpulan inferensi
        'kesimpulan' => $namaKesimpulan,

        // Rekomendasi spesifikasi komputer
        'komponen' => $komponen,

        // Aturan yang berhasil dijalankan
        'aturan_aktif' => array_values(
            array_unique($aturanAktif)
        ),

        // Riwayat proses Forward Chaining
        'riwayat_inferensi' => $riwayatInferensi,

        // Preferensi processor
        'processor' => $pilihanProcessor,

        // Jumlah iterasi
        'jumlah_iterasi' => $iterasi
    ];
}

?>
