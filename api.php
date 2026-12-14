<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$host = '127.0.0.1';
$db   = 'u373276978_sptumpeg';
$user = 'u373276978_sptumpeg';
$pass = 'Xo67zz!0H;';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Koneksi MySQL gagal: ' . $e->getMessage()]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? 'spt';
$id = $_GET['id'] ?? null;

$rawInput = file_get_contents('php://input');
$jsonBody = json_decode($rawInput, true);

try {
    if ($resource === 'kop') {
        if ($method === 'GET') {
            $stmt = $pdo->query("SELECT * FROM pengaturan_kop WHERE id = 1");
            $row = $stmt->fetch();
            echo json_encode($row ?: null);
            exit;
        }
        if ($method === 'POST' || $method === 'PATCH') {
            $d = $jsonBody['data'] ?? $jsonBody ?? [];
            $sql = "INSERT INTO pengaturan_kop (
                        id, induk, nama, alamat, kontak, kota,
                        paraf_hirarki_enabled, paraf_header, paraf_jabatan_1, paraf_jabatan_2, paraf_jabatan_3
                    ) VALUES (
                        1, :induk, :nama, :alamat, :kontak, :kota,
                        :paraf_hirarki_enabled, :paraf_header, :paraf_jabatan_1, :paraf_jabatan_2, :paraf_jabatan_3
                    ) ON DUPLICATE KEY UPDATE
                        induk = VALUES(induk),
                        nama = VALUES(nama),
                        alamat = VALUES(alamat),
                        kontak = VALUES(kontak),
                        kota = VALUES(kota),
                        paraf_hirarki_enabled = VALUES(paraf_hirarki_enabled),
                        paraf_header = VALUES(paraf_header),
                        paraf_jabatan_1 = VALUES(paraf_jabatan_1),
                        paraf_jabatan_2 = VALUES(paraf_jabatan_2),
                        paraf_jabatan_3 = VALUES(paraf_jabatan_3)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':induk' => $d['induk'] ?? '',
                ':nama' => $d['nama'] ?? '',
                ':alamat' => $d['alamat'] ?? '',
                ':kontak' => $d['kontak'] ?? '',
                ':kota' => $d['kota'] ?? 'Banjarbaru',
                ':paraf_hirarki_enabled' => !empty($d['parafHirarkiEnabled']) ? 1 : 0,
                ':paraf_header' => $d['parafHeader'] ?? 'Paraf Hirarki',
                ':paraf_jabatan_1' => $d['parafJabatan1'] ?? 'Sekretaris',
                ':paraf_jabatan_2' => $d['parafJabatan2'] ?? 'Kasubbag Umum dan Kepegawaian',
                ':paraf_jabatan_3' => $d['parafJabatan3'] ?? ''
            ]);
            echo json_encode(['status' => 'ok']);
            exit;
        }
    }

    if ($resource === 'pegawai') {
        if ($method === 'GET') {
            $stmt = $pdo->query("SELECT id, nama_pegawai, nip, pangkat_golongan, jabatan, unit_kerja FROM pegawai ORDER BY created_at DESC");
            echo json_encode($stmt->fetchAll());
            exit;
        }
        if ($method === 'POST') {
            $items = [];
            if (isset($jsonBody['data']) && is_array($jsonBody['data'])) {
                $items = array_is_list($jsonBody['data']) ? $jsonBody['data'] : [$jsonBody['data']];
            } elseif (is_array($jsonBody)) {
                $items = array_is_list($jsonBody) ? $jsonBody : [$jsonBody];
            }
            $sql = "INSERT INTO pegawai (id, nama_pegawai, nip, pangkat_golongan, jabatan, unit_kerja)
                    VALUES (:id, :nama_pegawai, :nip, :pangkat_golongan, :jabatan, :unit_kerja)
                    ON DUPLICATE KEY UPDATE
                        nama_pegawai = VALUES(nama_pegawai),
                        nip = VALUES(nip),
                        pangkat_golongan = VALUES(pangkat_golongan),
                        jabatan = VALUES(jabatan),
                        unit_kerja = VALUES(unit_kerja)";
            $stmt = $pdo->prepare($sql);
            foreach ($items as $p) {
                $stmt->execute([
                    ':id' => $p['id'] ?? ('PEG-' . uniqid()),
                    ':nama_pegawai' => $p['nama_pegawai'] ?? '',
                    ':nip' => $p['nip'] ?? '',
                    ':pangkat_golongan' => $p['pangkat_golongan'] ?? '',
                    ':jabatan' => $p['jabatan'] ?? '',
                    ':unit_kerja' => $p['unit_kerja'] ?? ''
                ]);
            }
            echo json_encode(['status' => 'ok', 'count' => count($items)]);
            exit;
        }
        if ($method === 'PATCH' && $id) {
            $p = $jsonBody['data'] ?? $jsonBody ?? [];
            $stmt = $pdo->prepare("UPDATE pegawai SET
                nama_pegawai = :nama_pegawai,
                nip = :nip,
                pangkat_golongan = :pangkat_golongan,
                jabatan = :jabatan,
                unit_kerja = :unit_kerja
                WHERE id = :id");
            $stmt->execute([
                ':id' => $id,
                ':nama_pegawai' => $p['nama_pegawai'] ?? '',
                ':nip' => $p['nip'] ?? '',
                ':pangkat_golongan' => $p['pangkat_golongan'] ?? '',
                ':jabatan' => $p['jabatan'] ?? '',
                ':unit_kerja' => $p['unit_kerja'] ?? ''
            ]);
            echo json_encode(['status' => 'ok']);
            exit;
        }
        if ($method === 'DELETE' && $id) {
            $stmt = $pdo->prepare("DELETE FROM pegawai WHERE id = :id");
            $stmt->execute([':id' => $id]);
            echo json_encode(['status' => 'deleted']);
            exit;
        }
    }

    // Default resource: spt
    if ($method === 'GET') {
        $stmt = $pdo->query("SELECT
            id, nomor_spt, tanggal_spt, nama_pegawai, nip, pangkat_golongan, jabatan,
            pegawai_list, dasar, dasar_list, dasar_surat, maksud_tugas, tempat_tujuan,
            tanggal_berangkat, tanggal_kembali, lama_hari, label_custom, isi_custom,
            pejabat_penandatangan, nip_pejabat, jabatan_pejabat, status
            FROM spt ORDER BY tanggal_spt DESC, created_at DESC");
        echo json_encode($stmt->fetchAll());
        exit;
    }

    if ($method === 'POST') {
        $items = [];
        if (isset($jsonBody['data']) && is_array($jsonBody['data'])) {
            $items = array_is_list($jsonBody['data']) ? $jsonBody['data'] : [$jsonBody['data']];
        } elseif (is_array($jsonBody)) {
            $items = array_is_list($jsonBody) ? $jsonBody : [$jsonBody];
        }

        $sql = "INSERT INTO spt (
            id, nomor_spt, tanggal_spt, nama_pegawai, nip, pangkat_golongan, jabatan,
            pegawai_list, dasar, dasar_list, dasar_surat, maksud_tugas, tempat_tujuan,
            tanggal_berangkat, tanggal_kembali, lama_hari, label_custom, isi_custom,
            pejabat_penandatangan, nip_pejabat, jabatan_pejabat, status
        ) VALUES (
            :id, :nomor_spt, :tanggal_spt, :nama_pegawai, :nip, :pangkat_golongan, :jabatan,
            :pegawai_list, :dasar, :dasar_list, :dasar_surat, :maksud_tugas, :tempat_tujuan,
            :tanggal_berangkat, :tanggal_kembali, :lama_hari, :label_custom, :isi_custom,
            :pejabat_penandatangan, :nip_pejabat, :jabatan_pejabat, :status
        )";
        $stmt = $pdo->prepare($sql);
        foreach ($items as $r) {
            $stmt->execute([
                ':id' => $r['id'] ?? ('SPT-' . uniqid()),
                ':nomor_spt' => $r['nomor_spt'] ?? '',
                ':tanggal_spt' => $r['tanggal_spt'] ?? date('Y-m-d'),
                ':nama_pegawai' => $r['nama_pegawai'] ?? '',
                ':nip' => $r['nip'] ?? '',
                ':pangkat_golongan' => $r['pangkat_golongan'] ?? '',
                ':jabatan' => $r['jabatan'] ?? '',
                ':pegawai_list' => $r['pegawai_list'] ?? '',
                ':dasar' => $r['dasar'] ?? '',
                ':dasar_list' => $r['dasar_list'] ?? '',
                ':dasar_surat' => $r['dasar_surat'] ?? ($r['dasar'] ?? ''),
                ':maksud_tugas' => $r['maksud_tugas'] ?? '',
                ':tempat_tujuan' => $r['tempat_tujuan'] ?? '',
                ':tanggal_berangkat' => $r['tanggal_berangkat'] ?? date('Y-m-d'),
                ':tanggal_kembali' => $r['tanggal_kembali'] ?? date('Y-m-d'),
                ':lama_hari' => (string)($r['lama_hari'] ?? '1'),
                ':label_custom' => $r['label_custom'] ?? '',
                ':isi_custom' => $r['isi_custom'] ?? '',
                ':pejabat_penandatangan' => $r['pejabat_penandatangan'] ?? '',
                ':nip_pejabat' => $r['nip_pejabat'] ?? '',
                ':jabatan_pejabat' => $r['jabatan_pejabat'] ?? '',
                ':status' => $r['status'] ?? 'Berlangsung'
            ]);
        }
        echo json_encode(['status' => 'ok', 'count' => count($items)]);
        exit;
    }

    if ($method === 'PATCH' && $id) {
        $r = $jsonBody['data'] ?? $jsonBody ?? [];
        $sql = "UPDATE spt SET
            nomor_spt = :nomor_spt,
            tanggal_spt = :tanggal_spt,
            nama_pegawai = :nama_pegawai,
            nip = :nip,
            pangkat_golongan = :pangkat_golongan,
            jabatan = :jabatan,
            pegawai_list = :pegawai_list,
            dasar = :dasar,
            dasar_list = :dasar_list,
            dasar_surat = :dasar_surat,
            maksud_tugas = :maksud_tugas,
            tempat_tujuan = :tempat_tujuan,
            tanggal_berangkat = :tanggal_berangkat,
            tanggal_kembali = :tanggal_kembali,
            lama_hari = :lama_hari,
            label_custom = :label_custom,
            isi_custom = :isi_custom,
            pejabat_penandatangan = :pejabat_penandatangan,
            nip_pejabat = :nip_pejabat,
            jabatan_pejabat = :jabatan_pejabat,
            status = :status
            WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':nomor_spt' => $r['nomor_spt'] ?? '',
            ':tanggal_spt' => $r['tanggal_spt'] ?? date('Y-m-d'),
            ':nama_pegawai' => $r['nama_pegawai'] ?? '',
            ':nip' => $r['nip'] ?? '',
            ':pangkat_golongan' => $r['pangkat_golongan'] ?? '',
            ':jabatan' => $r['jabatan'] ?? '',
            ':pegawai_list' => $r['pegawai_list'] ?? '',
            ':dasar' => $r['dasar'] ?? '',
            ':dasar_list' => $r['dasar_list'] ?? '',
            ':dasar_surat' => $r['dasar_surat'] ?? ($r['dasar'] ?? ''),
            ':maksud_tugas' => $r['maksud_tugas'] ?? '',
            ':tempat_tujuan' => $r['tempat_tujuan'] ?? '',
            ':tanggal_berangkat' => $r['tanggal_berangkat'] ?? date('Y-m-d'),
            ':tanggal_kembali' => $r['tanggal_kembali'] ?? date('Y-m-d'),
            ':lama_hari' => (string)($r['lama_hari'] ?? '1'),
            ':label_custom' => $r['label_custom'] ?? '',
            ':isi_custom' => $r['isi_custom'] ?? '',
            ':pejabat_penandatangan' => $r['pejabat_penandatangan'] ?? '',
            ':nip_pejabat' => $r['nip_pejabat'] ?? '',
            ':jabatan_pejabat' => $r['jabatan_pejabat'] ?? '',
            ':status' => $r['status'] ?? 'Berlangsung'
        ]);
        echo json_encode(['status' => 'ok']);
        exit;
    }

    if ($method === 'DELETE' && $id) {
        $stmt = $pdo->prepare("DELETE FROM spt WHERE id = :id");
        $stmt->execute([':id' => $id]);
        echo json_encode(['status' => 'deleted']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Permintaan tidak valid']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
