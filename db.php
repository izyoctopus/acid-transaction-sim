<?php

// Mengatur timezone ke WIB
date_default_timezone_set('Asia/Jakarta');

try {

    // Koneksi SQLite
    $conn = new PDO("sqlite:" . __DIR__ . "/pokemon_store.sqlite");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Waktu saat ini (WIB)
    $current_time = date('Y-m-d H:i:s');

    // Tabel produk
    $conn->exec("
        CREATE TABLE IF NOT EXISTS products (
            sku INTEGER PRIMARY KEY,
            title TEXT NOT NULL,
            price REAL NOT NULL,
            stock INTEGER NOT NULL,
            category TEXT NOT NULL,
            description TEXT,
            product_url TEXT
        )
    ");

    // Tabel pesanan
    $conn->exec("
        CREATE TABLE IF NOT EXISTS pokemon_orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            sku INTEGER NOT NULL,
            quantity INTEGER NOT NULL,
            order_date TEXT NOT NULL,
            FOREIGN KEY (sku) REFERENCES products(sku)
        )
    ");

    // Tabel log transaksi
    $conn->exec("
        CREATE TABLE IF NOT EXISTS db_transaction_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            command TEXT NOT NULL,
            status TEXT NOT NULL,
            timestamp TEXT NOT NULL
        )
    ");

    // Cek apakah data produk sudah ada
    $check = $conn->query("SELECT COUNT(*) FROM products")->fetchColumn();

    if ($check == 0) {

        $conn->exec("
            INSERT INTO products
            (sku, title, price, stock, category, description)
            VALUES
            (4391, 'Bulbasaur', 63.0, 45, 'Pokemon, Seed', 'Seed Pokemon'),
            (7227, 'Ivysaur', 87.0, 142, 'Pokemon, Seed', 'Bud Pokemon'),
            (7036, 'Venusaur', 105.0, 30, 'Pokemon, Seed', 'Flower Pokemon'),
            (9086, 'Charmander', 48.0, 0, 'Lizard, Pokemon', 'Flame on tail'),
            (1333, 'Pikachu', 37.0, 254, 'Mouse, Pokemon', 'Electric cheeks')
        ");

        // Catat log inisialisasi database
        $stmt = $conn->prepare("
            INSERT INTO db_transaction_logs
            (command, status, timestamp)
            VALUES (?, ?, ?)
        ");

        $stmt->execute([
            'Database initialized. Tables products and pokemon_orders created.',
            'RUNNING',
            $current_time
        ]);
    }

} catch (PDOException $e) {

    die("Koneksi gagal: " . $e->getMessage());

}
?>