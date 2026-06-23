{
  "proyek": "Sistem Informasi Manajemen Bengkel",
  "arsitektur": "PHP Native (Tanpa Framework) dengan Pola Pikir MVC Sederhana",
  "database": "MySQL / MariaDB",
  "tahapan_pengembangan": {
    "fase_1_analisis_kebutuhan": {
      "deskripsi": "Menentukan fitur utama dan hak akses pengguna.",
      "fitur_utama": [
        "Sistem Login Multi-user (Admin, Kasir, Mekanik)",
        "Manajemen Data Master (Sparepart, Jasa Servis, Pelanggan)",
        "Transaksi Servis (Pendaftaran, Proses Mekanik, Pembayaran)",
        "Riwayat Servis Pelanggan",
        "Laporan Pendapatan (Harian, Bulanan)"
      ]
    },
    "fase_2_perancangan_database": {
      "deskripsi": "Struktur tabel utama yang saling berelasi.",
      "tabel_master": [
        {
          "nama_tabel": "users",
          "kolom": ["id", "username", "password", "nama", "role (admin/kasir/mekanik)"]
        },
        {
          "nama_tabel": "sparepart",
          "kolom": ["id", "kode_part", "nama_part", "stok", "harga_beli", "harga_jual"]
        },
        {
          "nama_tabel": "jasa_servis",
          "kolom": ["id", "nama_jasa", "biaya"]
        },
        {
          "nama_tabel": "pelanggan",
          "kolom": ["id", "nama_pelanggan", "no_telepon", "no_plat_kendaraan"]
        }
      ],
      "tabel_transaksi": [
        {
          "nama_tabel": "transaksi_servis",
          "kolom": ["id", "no_invoice", "pelanggan_id", "mekanik_id", "tgl_servis", "total_bayar", "status (antri/proses/selesai)"]
        },
        {
          "nama_tabel": "detail_servis_jasa",
          "kolom": ["id", "transaksi_id", "jasa_id", "subtotal"]
        },
        {
          "nama_tabel": "detail_servis_sparepart",
          "kolom": ["id", "transaksi_id", "sparepart_id", "jumlah", "subtotal"]
        }
      ]
    },
    "fase_3_struktur_folder": {
      "deskripsi": "Pengorganisasian file kode program PHP Native agar tetap rapi.",
      "struktur": {
        "config/": "Koneksi database (database.php) dan fungsi global.",
        "auth/": "Proses login dan logout.",
        "views/": "Semua tampilan user interface (menggunakan Bootstrap/Tailwind CSS).",
        "modul/": "Logika bisnis/proses CRUD (misal: modul_sparepart, modul_transaksi).",
        "assets/": "File CSS, JS, dan gambar.",
        "index.php": "Halaman dashboard utama / routing sederhana."
      }
    },
    "fase_4_implementasi_fitur_kritis": {
      "langkah_keamanan": [
        "Enkripsi password menggunakan password_hash()",
        "Pencegahan SQL Injection menggunakan Prepared Statements (PDO atau MySQLi)",
        "Validasi Session di setiap halaman admin"
      ],
      "logika_stok": "Membuat Trigger MySQL atau query PHP untuk mengurangi stok sparepart secara otomatis saat transaksi servis selesai."
    },
    "fase_5_pengujian_dan_deployment": {
      "aktivitas": [
        "Uji coba alur transaksi dari pendaftaran hingga cetak struk pembayaran",
        "Validasi input form (mencegah data kosong atau tipe data salah)",
        "Migrasi database dan file ke hosting/server lokal (XAMPP)"
      ]
    }
  }
}