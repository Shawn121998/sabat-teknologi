<?php
require_once __DIR__ . '/config/db.php';

// Only show simulated data; never display or use real credentials.
// Determine email from session for personalization fallback
$summary = $_SESSION['simulation_summary'] ?? null;
$email = $summary['email'] ?? 'anonymous@example.com';

// Attempt to load an active admin-defined simulated profile from DB.
$stmt = $pdo->query('SELECT * FROM sim_profiles WHERE active = 1 LIMIT 1');
$profile = $stmt->fetch();

if ($profile) {
    $name = $profile['name'];
    $location = $profile['location'] ?: 'Unknown';
    $posts = json_decode($profile['posts'] ?: '[]', true) ?: [];
    $contacts = json_decode($profile['contacts'] ?: '[]', true) ?: [];
} else {
    // Deterministic fake profile generator based on email hash (no external lookups).
    $seed = crc32($email);
    $fakerNames = ['Alex Johnson','Maria Smith','James Lee','Siti Nurhaliza','Ahmad Rafi','Grace Tan','Samuel Wong','Lina Putri'];
    $fakerPosts = [
        'Had a great day volunteering at the community center today!',
        'Anyone knows a good photographer in town?',
        'Check out this article about online safety - important read!',
        'Enjoying family time; grateful for the little things.',
        'Joined a local meetup about web development — learned a lot!',
        'Can someone recommend a secure password manager?',
    ];
    $fakerContacts = ['friend1@example.com','friend2@example.com','colleague@example.com','family@example.com'];

    $name = $fakerNames[$seed % count($fakerNames)];
    $location = ['Jakarta','Yogyakarta','Bandung','Surabaya','Medan'][$seed % 5];
    $posts = [];
    for ($i=0;$i<4;$i++) {
        $posts[] = $fakerPosts[($seed + $i) % count($fakerPosts)];
    }
    $contacts = [];
    for ($i=0;$i<5;$i++) {
        $contacts[] = $fakerContacts[($seed + $i) % count($fakerContacts)];
    }
}

function esc($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Simulated Exposed Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-dark text-white">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="p-4 bg-secondary rounded-4 shadow-sm">
                <h1 class="mb-2">SIMULASI: Data yang TERPAPAR</h1>
                <div class="alert alert-warning">
                    <strong>Peringatan:</strong> Ini adalah simulasi edukasi. Tidak ada kredensial nyata yang disimpan atau digunakan. Tujuan: memperlihatkan konsekuensi pencurian data secara aman.
                </div>

                <div class="d-flex justify-content-between align-items-start mb-4">
                    <div>
                        <h3><?= esc($name) ?></h3>
                        <p class="mb-0 text-muted"><?= esc($email) ?> · <?= esc($location) ?></p>
                    </div>
                    <div class="text-end">
                        <a href="awareness.php" class="btn btn-outline-light">Kembali ke Pelatihan</a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-7">
                        <div class="mb-4">
                            <h5>Ringkasan Profil</h5>
                            <ul>
                                <li>Nama: <strong><?= esc($name) ?></strong></li>
                                <li>Email: <strong><?= esc($email) ?></strong></li>
                                <li>Lokasi: <strong><?= esc($location) ?></strong></li>
                                <li>Linked accounts: <strong>facebook.com/<?= urlencode($name) ?></strong> (simulated)</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h5>Post Publik Terbaru</h5>
                            <?php foreach ($posts as $p): ?>
                                <div class="card bg-black text-white mb-2">
                                    <div class="card-body">
                                        <p class="mb-0"><?= esc($p) ?></p>
                                        <small class="text-muted">Simulated post · <?= date('Y-m-d', time() - (rand(1,20)*86400)) ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="mb-4">
                            <h5>Kontak & Pesan Pribadi (simulasi)</h5>
                            <p class="text-muted">Dalam contoh nyata, kredensial bocor bisa memberi akses ke pesan, foto, dan informasi sensitif. Berikut adalah contoh data yang mungkin terlihat oleh penyerang.</p>
                            <ul>
                                <?php foreach ($contacts as $c): ?>
                                    <li><?= esc($c) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div class="mb-4">
                            <h5>Foto & Media (simulasi)</h5>
                            <div class="row g-2">
                                <?php for ($i=0;$i<4;$i++): ?>
                                    <div class="col-6">
                                        <div class="ratio ratio-1x1 bg-black rounded-2 d-flex align-items-center justify-content-center">
                                            <span class="text-muted">Image <?= $i+1 ?></span>
                                        </div>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h5>Tindakan yang Dapat Dilakukan Penyerang</h5>
                            <ul>
                                <li>Melihat pesan pribadi</li>
                                <li>Mengirim pesan palsu atas nama korban</li>
                                <li>Mencari data tambahan untuk serangan lanjutan</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h5>Tips Pencegahan</h5>
                            <ul>
                                <li>Aktifkan 2FA</li>
                                <li>Gunakan password unik</li>
                                <li>Verifikasi tautan & pengirim</li>
                            </ul>
                        </div>

                    </div>
                </div>

                <div class="mt-4 text-end">
                    <a href="awareness.php" class="btn btn-primary">Selesai & Kembali</a>
                </div>

            </div>
        </div>
    </div>
</div>
</body>
</html>
