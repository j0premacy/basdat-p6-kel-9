-- Create Database
CREATE DATABASE mading_ipb;

-- Create Table
CREATE TABLE Pengguna (
    id_pengguna VARCHAR(15) PRIMARY KEY,
    email VARCHAR(100) NOT NULL UNIQUE
        CHECK (email LIKE '%@apps.ipb.ac.id' OR email LIKE '%@ipb.ac.id'),
    kata_sandi VARCHAR(255) NOT NULL,
    no_telepon VARCHAR(15)
        CHECK (no_telepon IS NULL OR LENGTH(no_telepon) BETWEEN 10 AND 15),
    tanggal_daftar TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE Publisher (
    id_publisher VARCHAR(15) PRIMARY KEY
        REFERENCES Pengguna(id_pengguna) ON DELETE CASCADE,
    status_verifikasi VARCHAR(20) NOT NULL
        CHECK (status_verifikasi IN ('Terverifikasi', 'Belum Terverifikasi')),
    total_pengumuman INT NOT NULL
        CHECK (total_pengumuman >= 0)
);

CREATE TABLE Consumer (
    id_consumer VARCHAR(15) PRIMARY KEY
        REFERENCES Pengguna(id_pengguna) ON DELETE CASCADE,
    preferensi_kategori VARCHAR(100),
    tanggal_terakhir_aktif TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE Admin (
    id_admin VARCHAR(15) PRIMARY KEY
        REFERENCES Pengguna(id_pengguna) ON DELETE CASCADE,
    tingkat_akses VARCHAR(20) NOT NULL
        CHECK (tingkat_akses IN ('Moderator', 'Super Admin')),
    tanggal_penunjukan DATE NOT NULL DEFAULT CURRENT_DATE
);

CREATE TABLE Kategori (
    id_kategori VARCHAR(15) PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE,
    deskripsi_kategori TEXT
);

CREATE TABLE Pengumuman (
    id_pengumuman VARCHAR(15) PRIMARY KEY,
    judul_info VARCHAR(150) NOT NULL,
    caption_jarkom TEXT NOT NULL,
    narahubung VARCHAR(100) NOT NULL,
    tanggal_posting TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tanggal_kedaluwarsa TIMESTAMP NOT NULL
        CHECK (tanggal_kedaluwarsa >= tanggal_posting),
    status_aktif VARCHAR(20) NOT NULL DEFAULT 'Aktif'
        CHECK (status_aktif IN ('Aktif', 'Kedaluwarsa')),
    id_publisher VARCHAR(15) NOT NULL
        REFERENCES Publisher(id_publisher) ON DELETE RESTRICT,
    id_admin VARCHAR(15)
        REFERENCES Admin(id_admin) ON DELETE SET NULL,
    id_kategori VARCHAR(15) NOT NULL
        REFERENCES Kategori(id_kategori) ON DELETE RESTRICT
);

CREATE TABLE Lampiran (
    id_pengumuman VARCHAR(15) NOT NULL
        REFERENCES Pengumuman(id_pengumuman) ON DELETE CASCADE,
    no_lampiran SMALLINT NOT NULL
        CHECK (no_lampiran > 0),
    tipe_file VARCHAR(10) NOT NULL
        CHECK (tipe_file IN ('jpg', 'jpeg', 'png', 'pdf')),
    path_file VARCHAR(255) NOT NULL,
    PRIMARY KEY (id_pengumuman, no_lampiran)
);

CREATE TABLE Simpan_Info (
    id_simpan VARCHAR(15) PRIMARY KEY,
    tanggal_simpan TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_consumer VARCHAR(15) NOT NULL
        REFERENCES Consumer(id_consumer) ON DELETE CASCADE,
    id_pengumuman VARCHAR(15) NOT NULL
        REFERENCES Pengumuman(id_pengumuman) ON DELETE CASCADE,
    UNIQUE (id_consumer, id_pengumuman)
);

CREATE TABLE Komentar (
    id_komentar VARCHAR(15) PRIMARY KEY,
    isi_komentar TEXT NOT NULL
        CHECK (LENGTH(TRIM(isi_komentar)) > 0),
    id_pengguna VARCHAR(15) NOT NULL
        REFERENCES Pengguna(id_pengguna) ON DELETE CASCADE,
    id_pengumuman VARCHAR(15) NOT NULL
        REFERENCES Pengumuman(id_pengumuman) ON DELETE CASCADE,
    id_admin VARCHAR(15)
        REFERENCES Admin(id_admin) ON DELETE SET NULL,
    id_komentar_induk VARCHAR(15)
        REFERENCES Komentar(id_komentar) ON DELETE CASCADE
        CHECK (id_komentar_induk IS NULL OR id_komentar_induk <> id_komentar)
);