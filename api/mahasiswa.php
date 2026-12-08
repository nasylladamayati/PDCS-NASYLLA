<?php

require_once __DIR__ . "/../config.php";
require_once __DIR__ . "/../helpers/response.php";

/** @var mysqli $koneksi */
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get by ID (mahasiswa.php?id=<id>)
        if (isset($_GET['id'])) {
            $id = (int) $_GET['id'];
            $q = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan FROM mahasiswa m LEFT JOIN jurusan j ON m.jurusan_id = j.id WHERE m.id = ?";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $r = mysqli_stmt_get_result($stmt);
            if (!$r) {
                sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            }

            $data = mysqli_fetch_assoc($r);
            if (!$data) {
                sendResponse(false, "mahasiswa tidak ditemukan", null, 404);
            }
            sendResponse(true, "berhasil", $data, 200);
        }

        // Get by Search (mahasiswa.php?search=<keyword>)
        if (isset($_GET['search'])) {
            $search = "%" . $_GET['search'] . "%";
            $q = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan FROM mahasiswa m LEFT JOIN jurusan j ON m.jurusan_id = j.id WHERE m.nama LIKE ? OR m.nim LIKE ? ORDER BY m.id DESC";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, "ss", $search, $search);
            mysqli_stmt_execute($stmt);
            
            $r = mysqli_stmt_get_result($stmt);
            if (!$r) {
                sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            }

            $data = [];
            while ($row = mysqli_fetch_assoc($r)) {
                $data[] = $row;
            }
            sendResponse(true, "berhasil", $data, 200);
        }

        // Get All (Api/mahasiswa.php)
        $q = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan FROM mahasiswa m LEFT JOIN jurusan j ON m.jurusan_id = j.id ORDER BY m.id DESC";
        $r = mysqli_query($koneksi, $q);
        if (!$r) {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }

        $data = [];
        while ($row = mysqli_fetch_assoc($r)) {
            $data[] = $row;
        }

        sendResponse(true, "berhasil", $data, 200);
        break;

    case 'POST':
        $input = json_decode(file_get_contents("php://input"), true);
        
        if (!$input || empty(trim($input['nama'] ?? '')) || empty(trim($input['nim'] ?? '')) || empty($input['jurusan_id'])) {
            sendResponse(false, "field nama, nim, jurusan_id tidak boleh kosong", null, 400);
        }

        $nama = trim($input['nama']);
        $nim = trim($input['nim']);
        $jurusan_id = (int) $input['jurusan_id'];

        // Cek jurusan
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $jurusan_id);
        mysqli_stmt_execute($stmt);
        $r_jurusan = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($r_jurusan) == 0) {
            sendResponse(false, "jurusan id tidak ditemukan", null, 404);
        }

        // Cek duplikasi NIM
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE nim = ?");
        mysqli_stmt_bind_param($stmt, "s", $nim);
        mysqli_stmt_execute($stmt);
        $r_nim = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($r_nim) > 0) {
            sendResponse(false, "nim sudah terdaftar", null, 409);
        }

        // Simpan data
        $q = "INSERT INTO mahasiswa (nama, nim, jurusan_id, created_at) VALUES (?, ?, ?, CURDATE())";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "ssi", $nama, $nim, $jurusan_id);

        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data tersimpan", ['id' => mysqli_insert_id($koneksi)], 201);
        } else {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }
        break;

    case 'PUT':
        if (!isset($_GET['id'])) {
            sendResponse(false, "id wajib di isi di url", null, 400);
        }

        $input = json_decode(file_get_contents("php://input"), true);
        
        if (!$input || empty(trim($input['nama'] ?? '')) || empty(trim($input['nim'] ?? '')) || empty($input['jurusan_id'])) {
            sendResponse(false, "field nama, nim, jurusan_id tidak boleh kosong", null, 400);
        }

        $id = (int) $_GET['id'];
        $nama = trim($input['nama']);
        $nim = trim($input['nim']);
        $jurusan_id = (int) $input['jurusan_id'];

        // Cek keberadaan mahasiswa
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "mahasiswa tidak ditemukan", null, 404);
        }

        // Cek jurusan
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $jurusan_id);
        mysqli_stmt_execute($stmt);
        $r_jurusan = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($r_jurusan) == 0) {
            sendResponse(false, "jurusan id tidak ditemukan", null, 404);
        }

        // Cek duplikasi NIM
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE nim = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "si", $nim, $id);
        mysqli_stmt_execute($stmt);
        $r_nim = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($r_nim) > 0) {
            sendResponse(false, "nim sudah terdaftar", null, 409);
        }

        // Update data
        $q = "UPDATE mahasiswa SET nama = ?, nim = ?, jurusan_id = ? WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "ssii", $nama, $nim, $jurusan_id, $id);

        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil diperbarui", ["id" => $id], 200);
        } else {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }
        break;

    case 'DELETE':
        if (!isset($_GET['id'])) {
            sendResponse(false, "id wajib di isi di url", null, 400);
        }
        $id = (int) $_GET['id'];

        // Cek keberadaan mahasiswa
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "mahasiswa tidak ditemukan", null, 404);
        }

        // Eksekusi delete
        $stmt = mysqli_prepare($koneksi, "DELETE FROM mahasiswa WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        
        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil dihapus", ["id" => $id], 200);
        } else {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }
        break;

    default:
        sendResponse(false, "method tidak diizinkan", null, 405);
}