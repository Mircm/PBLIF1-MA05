CREATE DATABASE IF NOT EXISTS `pblif1-ma05`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `pblif1-ma05`;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mutasi_stok (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    barang VARCHAR(150) NOT NULL,
    jenis ENUM('Masuk', 'Keluar') NOT NULL,
    jumlah INT UNSIGNED NOT NULL,
    tanggal DATE NOT NULL,
    keterangan VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_mutasi_tanggal (tanggal),
    INDEX idx_mutasi_barang (barang)
) ENGINE=InnoDB;
