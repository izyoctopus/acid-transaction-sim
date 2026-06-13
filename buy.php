<?php

date_default_timezone_set('Asia/Jakarta');
require_once 'db.php';

// Validasi request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$sku  = isset($_POST['sku']) ? (int)$_POST['sku'] : 0;
$mode = $_POST['mode'] ?? 'standard';

$time = date('Y-m-d H:i:s');

// Function log
function addLog($conn, $command, $status, $time)
{
    $stmt = $conn->prepare("
        INSERT INTO db_transaction_logs
        (command, status, timestamp)
        VALUES (?, ?, ?)
    ");

    $stmt->execute([
        $command,
        $status,
        $time
    ]);
}

/*
|--------------------------------------------------------------------------
| MODE STANDARD (ACID DEMO)
|--------------------------------------------------------------------------
*/
if ($mode === 'standard') {

    addLog(
        $conn,
        'START TRANSACTION;',
        'BEGIN',
        $time
    );

    $conn->beginTransaction();

    try {

        // Ambil data produk
        $stmt = $conn->prepare("
            SELECT title, stock
            FROM products
            WHERE sku = ?
        ");

        $stmt->execute([$sku]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        addLog(
            $conn,
            "SELECT stock FROM products WHERE sku=$sku;",
            'RUNNING',
            $time
        );

        // Validasi produk
        if (!$product) {
            throw new Exception("Produk tidak ditemukan.");
        }

        // Validasi stok
        if ($product['stock'] <= 0) {
            throw new Exception(
                "Stok {$product['title']} habis!"
            );
        }

        // Kurangi stok
        $stmt = $conn->prepare("
            UPDATE products
            SET stock = stock - 1
            WHERE sku = ?
        ");

        $stmt->execute([$sku]);

        addLog(
            $conn,
            'UPDATE products SET stock = stock - 1;',
            'RUNNING',
            $time
        );

        // Simpan order
        $stmt = $conn->prepare("
            INSERT INTO pokemon_orders
            (sku, quantity, order_date)
            VALUES (?, 1, ?)
        ");

        $stmt->execute([
            $sku,
            $time
        ]);

        addLog(
            $conn,
            'INSERT INTO pokemon_orders VALUES (...);',
            'RUNNING',
            $time
        );

        // Commit
        $conn->commit();

        addLog(
            $conn,
            'COMMIT; Transaksi berhasil diselesaikan.',
            'COMMIT',
            $time
        );

    } catch (Exception $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        addLog(
            $conn,
            'ROLLBACK; Alasan: ' . $e->getMessage(),
            'ROLLBACK',
            $time
        );
    }

    header('Location: index.php');
    exit();
}

/*
|--------------------------------------------------------------------------
| MODE SAVEPOINT DEMO
|--------------------------------------------------------------------------
*/
elseif ($mode === 'savepoint_demo') {

    addLog(
        $conn,
        'START TRANSACTION;',
        'BEGIN',
        $time
    );

    $conn->beginTransaction();

    try {

        // Ambil data produk
        $stmt = $conn->prepare("
            SELECT stock
            FROM products
            WHERE sku = ?
        ");

        $stmt->execute([$sku]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product || $product['stock'] <= 0) {
            throw new Exception(
                'Stok habis. Savepoint demo dibatalkan.'
            );
        }

        // Update stok
        $stmt = $conn->prepare("
            UPDATE products
            SET stock = stock - 1
            WHERE sku = ?
        ");

        $stmt->execute([$sku]);

        addLog(
            $conn,
            'UPDATE stock (Langkah Utama);',
            'RUNNING',
            $time
        );

        // Savepoint
        $conn->exec('SAVEPOINT titik_aman_stok');

        addLog(
            $conn,
            'SAVEPOINT titik_aman_stok;',
            'SAVEPOINT',
            $time
        );

        // Simulasi error
        addLog(
            $conn,
            'Mencoba INSERT order... [Sengaja Digagalkan]',
            'FAILED',
            $time
        );

        // Rollback ke savepoint
        $conn->exec(
            'ROLLBACK TO SAVEPOINT titik_aman_stok'
        );

        addLog(
            $conn,
            'ROLLBACK TO SAVEPOINT titik_aman_stok;',
            'PARTIAL_ROLLBACK',
            $time
        );

        // Commit transaksi yang tersisa
        $conn->commit();

        addLog(
            $conn,
            'COMMIT; Selesai dengan parsial rollback.',
            'COMMIT',
            $time
        );

    } catch (Exception $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        addLog(
            $conn,
            'ROLLBACK; Alasan: ' . $e->getMessage(),
            'ROLLBACK',
            $time
        );
    }

    header('Location: index.php');
    exit();
}

header('Location: index.php');
exit();
?>