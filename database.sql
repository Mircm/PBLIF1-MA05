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

CREATE TABLE IF NOT EXISTS kategori (
    id_kategori INT NOT NULL AUTO_INCREMENT,
    nama_kategori VARCHAR(50) NOT NULL,
    PRIMARY KEY (id_kategori),
    UNIQUE KEY uq_kategori_nama (nama_kategori)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS barang (
    id_barang INT NOT NULL AUTO_INCREMENT,
    id_kategori INT NOT NULL,
    nama_barang VARCHAR(100) NOT NULL,
    satuan VARCHAR(20) NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    stok_minimum INT NOT NULL DEFAULT 0,
    lokasi VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_barang),
    INDEX idx_barang_kategori (id_kategori),
    CONSTRAINT fk_barang_kategori
        FOREIGN KEY (id_kategori) REFERENCES kategori (id_kategori)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mutasi_stok (
    id_mutasi INT NOT NULL AUTO_INCREMENT,
    id_barang INT NOT NULL,
    tanggal DATE NOT NULL,
    jenis ENUM('Masuk', 'Keluar') NOT NULL,
    jumlah INT NOT NULL,
    keterangan VARCHAR(150) NOT NULL DEFAULT '',
    PRIMARY KEY (id_mutasi),
    INDEX idx_mutasi_barang (id_barang),
    INDEX idx_mutasi_tanggal (tanggal),
    CONSTRAINT fk_mutasi_stok_barang
        FOREIGN KEY (id_barang) REFERENCES barang (id_barang)
) ENGINE=InnoDB;
