<?php

$host = getenv('DB_HOST');
$port = getenv('DB_PORT');
$db = getenv('DB_NAME');
$user = getenv('DB_USER');
$pass = getenv('DB_PASSWORD');

try {
    $koneksi = new PDO(
        "pgsql:host=$host;port=$port;dbname=$db",
        $user,
        $pass
    );

    $koneksi->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $koneksi->exec("
        CREATE TABLE IF NOT EXISTS transaksi (
        id SERIAL PRIMARY KEY,
        nama_barang VARCHAR(100) NOT NULL,
        jumlah INTEGER NOT NULL CHECK (jumlah > 0),
        harga_satuan BIGINT NOT NULL CHECK (harga_satuan >= 0),
        total_harga BIGINT NOT NULL CHECK (total_harga >= 0),
        tanggal_transaksi TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pesan = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $nama_barang = trim($_POST['nama_barang'] ?? '');
    $jumlah = filter_var($_POST['jumlah'] ?? '', FILTER_VALIDATE_INT);
    $harga_satuan = filter_var($_POST['harga_satuan'] ?? '', FILTER_VALIDATE_INT);

    if (
        $nama_barang == '' ||
        $jumlah === false || $jumlah < 1 ||
        $harga_satuan === false || $harga_satuan < 0
    ) {
        $pesan = "Data transaksi tidak valid!";
    } else {

        $total_harga = $jumlah * $harga_satuan;

        $sql = "INSERT INTO transaksi
                (nama_barang, jumlah, harga_satuan, total_harga)
                VALUES
                (:nama_barang, :jumlah, :harga_satuan, :total_harga)";

        $stmt = $koneksi->prepare($sql);

        $stmt->execute([
            'nama_barang' => $nama_barang,
            'jumlah' => $jumlah,
            'harga_satuan' => $harga_satuan,
            'total_harga' => $total_harga
        ]);

        $pesan = "Transaksi berhasil disimpan!";
    }
}

    $dataTransaksi = $koneksi->query(
    "SELECT * FROM transaksi ORDER BY id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    die("Koneksi database gagal: " . htmlspecialchars($e->getMessage()));
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplikasi transaksi</title>
</head>
<body>

    <h2>Input Transaksi</h2>

    <form method="POST">

        <label>Nama Barang</label><br>
        <input type="text" name="nama_barang" placeholder="Masukkan nama barang" required>
        <br><br>

        <label>Jumlah Barang</label><br>
        <input type="number" name="jumlah" id="jumlah" placeholder="Masukkan jumlah" min="1" required>
        <br><br>

        <label>Harga Satuan</label><br>
        <input type="number" name="harga_satuan" id="harga_satuan" placeholder="Masukkan harga" min="0" step="1" required>
        <br><br>

        <label>Total Harga:</label>
        <strong id="total_harga">Rp0</strong>
        <br><br>

        <button type="submit">Simpan Transaksi</button>

    </form>

    <p><?=  htmlspecialchars($pesan) ?></p>

    
<h3>Riwayat Transaksi</h3>

<table border="1" cellpadding="10" cellspacing="0">
    <thead>
        <tr>
            <th>ID</th>
            <th>Nama Barang</th>
            <th>Jumlah</th>
            <th>Harga Satuan</th>
            <th>Total Harga</th>
            <th>Tanggal Transaksi</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($dataTransaksi as $transaksi): ?>
            <tr>
                <td><?= $transaksi['id'] ?></td>
                <td><?= htmlspecialchars($transaksi['nama_barang']) ?></td>
                <td><?= $transaksi['jumlah'] ?></td>
                <td>Rp<?= number_format($transaksi['harga_satuan'], 0, ',', '.') ?></td>
                <td>Rp<?= number_format($transaksi['total_harga'], 0, ',', '.') ?></td>
                <td><?= htmlspecialchars($transaksi['tanggal_transaksi']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>


<script>
    const jumlahInput = document.getElementById('jumlah');
    const hargaInput = document.getElementById('harga_satuan');
    const totalOutput = document.getElementById('total_harga');

    function hitungTotal() {
        const jumlah = Number(jumlahInput.value) || 0;
        const harga = Number(hargaInput.value) || 0;

        const total = jumlah * harga;

        totalOutput.textContent = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(total);
    }

    jumlahInput.addEventListener('input', hitungTotal);
    hargaInput.addEventListener('input', hitungTotal);
</script>

</body>
</html>