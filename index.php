<?php
session_start();
if (!isset($_SESSION['admin_login'])) {
    header("Location: login.php");
    exit;
}
include 'config/koneksi.php';

// 1. Proses Buka Sesi Baru (CREATE)
$pesan_sesi = "";
if (isset($_POST['buka_sesi'])) {
    $nama_pertemuan = mysqli_real_escape_string($conn, $_POST['nama_pertemuan']);
    $batas_waktu    = mysqli_real_escape_string($conn, $_POST['batas_waktu']);
    $kode_token     = mysqli_real_escape_string($conn, strtoupper(trim($_POST['kode_token'])));

    mysqli_query($conn, "INSERT INTO sesi_pertemuan (nama_pertemuan, batas_waktu, kode_token) VALUES ('$nama_pertemuan', '$batas_waktu', '$kode_token')");
    $pesan_sesi = "✓ Sesi Aktif: \"$nama_pertemuan\" | Batas: $batas_waktu WIB | Token: $kode_token";
}

// 2. Proses Edit Status (UPDATE)
if (isset($_GET['edit_id']) && isset($_GET['status'])) {
    $id     = (int)$_GET['edit_id'];
    $status = $_GET['status'];
    if (in_array($status, ['Hadir', 'Terlambat', 'Izin/Sakit'])) {
        mysqli_query($conn, "UPDATE absensi_rekap SET status='$status' WHERE id=$id");
    }
    header("Location: index.php");
    exit;
}

// 3. Proses Hapus Data (DELETE)
if (isset($_GET['hapus_id'])) {
    $id = (int)$_GET['hapus_id'];
    mysqli_query($conn, "DELETE FROM absensi_rekap WHERE id=$id");
    header("Location: index.php");
    exit;
}

// 4. Ambil Data Ringkasan Status
$qHadir     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi_rekap WHERE status='Hadir'"))['total'];
$qTerlambat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi_rekap WHERE status='Terlambat'"))['total'];
$qIzin      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi_rekap WHERE status='Izin/Sakit'"))['total'];

// 5. Ambil Sesi Terakhir yang Aktif
$sesiAktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM sesi_pertemuan ORDER BY id_sesi DESC LIMIT 1"));
if (!$pesan_sesi && $sesiAktif) {
    $pesan_sesi = "✓ Sesi Aktif: \"{$sesiAktif['nama_pertemuan']}\" | Batas: " . substr($sesiAktif['batas_waktu'], 0, 5) . " WIB | Token: {$sesiAktif['kode_token']}";
}

// 6. Ambil Semua Data Mahasiswa (READ)
$result = mysqli_query($conn, "SELECT * FROM absensi_rekap ORDER BY nama ASC");
$totalMhs = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Absensi Mahasiswa</title>
    <link rel="stylesheet" href="CSS/style.css">
</head>
<body>

    <nav class="navbar">
        <div class="nav-title">DASHBOARD ADMIN - ABSENSI</div>
        <a href="logout.php" class="btn-logout" style="text-decoration:none;" onclick="return confirm('Yakin ingin logout?')">Logout</a>
    </nav>

    <div class="container">

        <!-- 3 Kotak Ringkasan Status -->
        <div class="summary-grid">
            <div class="summary-card">Hadir: <?= $qHadir ?></div>
            <div class="summary-card">Terlambat: <?= $qTerlambat ?></div>
            <div class="summary-card">Izin/Sakit: <?= $qIzin ?></div>
        </div>

        <!-- Form Buat Sesi Absensi Baru -->
        <div class="card">
            <h3>Buat Sesi Absensi Baru</h3>
            <form method="POST" action="index.php" class="form-inline">
                <input type="text" name="nama_pertemuan" value="<?= htmlspecialchars($sesiAktif['nama_pertemuan'] ?? 'Ujian PSD - Sesi 1 & 2') ?>" required>
                <input type="time" name="batas_waktu" value="<?= htmlspecialchars(substr($sesiAktif['batas_waktu'] ?? '11:30', 0, 5)) ?>" required>
                <input type="text" name="kode_token" value="<?= htmlspecialchars($sesiAktif['kode_token'] ?? 'PSD2026') ?>" required>
                <button type="submit" name="buka_sesi" class="btn-green">Buka Sesi</button>
            </form>
            <p class="sesi-info"><?= $pesan_sesi ?></p>
        </div>

        <!-- Tabel Rekap Kehadiran Mahasiswa -->
        <div class="card">
            <div class="table-header">
                <h3>Rekap Kehadiran Mahasiswa (<?= $totalMhs ?> Orang)</h3>
                <input type="text" id="searchInput" onkeyup="filterTabel()" placeholder="Cari Nama / NPM / Sesi...">
            </div>

            <div class="table-responsive">
                <table id="tabelRekap">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NPM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Sesi</th>
                            <th>Waktu</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($result)) : ?>
                            <?php
                            $badgeClass = 'badge-hadir';
                            if ($row['status'] === 'Terlambat') $badgeClass = 'badge-terlambat';
                            elseif ($row['status'] === 'Izin/Sakit') $badgeClass = 'badge-izin';
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row['npm']) ?></td>
                                <td><?= htmlspecialchars($row['nama']) ?></td>
                                <td><?= htmlspecialchars($row['sesi']) ?></td>
                                <td><?= htmlspecialchars($row['waktu']) ?></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                                <td>
                                    <button class="btn-edit" onclick="editStatusDB(<?= $row['id'] ?>, '<?= addslashes($row['nama']) ?>', '<?= $row['status'] ?>')">Edit</button>
                                    <a href="index.php?hapus_id=<?= $row['id'] ?>" class="btn-hapus" style="text-decoration:none;" onclick="return confirm('Yakin ingin menghapus data <?= addslashes($row['nama']) ?>?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
        // Live Search Tabel
        function filterTabel() {
            const input = document.getElementById("searchInput").value.toLowerCase();
            const rows = document.querySelectorAll("#tabelRekap tbody tr");
            rows.forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(input) ? "" : "none";
            });
        }

        // Edit Status lalu kirim ke PHP/MySQL
        function editStatusDB(id, nama, statusSaatIni) {
            const pilihan = prompt(
                `Ubah status untuk ${nama}:\nKetik: Hadir, Terlambat, atau Izin/Sakit`,
                statusSaatIni
            );
            if (pilihan && ["Hadir", "Terlambat", "Izin/Sakit"].includes(pilihan.trim())) {
                window.location.href = `index.php?edit_id=${id}&status=${encodeURIComponent(pilihan.trim())}`;
            } else if (pilihan !== null) {
                alert("Input tidak valid! Gunakan: Hadir, Terlambat, atau Izin/Sakit.");
            }
        }
    </script>
</body>
</html>
