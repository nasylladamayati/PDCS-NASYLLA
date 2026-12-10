<?php

require_once "../config.php";
require_once "../helpers/response.php";

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        // 1. GET by ID (jurusan.php?id=<id>)
        if(isset($_GET['id'])) {
            $id = $_GET['id'];
            $q = "SELECT id, kode_jurusan, nama_jurusan, fakultas FROM jurusan WHERE id = ?";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);

            if(!$r) {
                sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            }
            $data = mysqli_fetch_assoc($r);
            if(!$data) {
                sendResponse(false, "jurusan tidak ditemukan", null, 404);
            }
            sendResponse(true, "berhasil", $data, 200);
        }

        // 2. GET by Search (jurusan.php?search=<keyword>)
        if(isset($_GET['search'])) {
            $search = "%" . $_GET['search'] . "%";
            $q = "SELECT id, kode_jurusan, nama_jurusan, fakultas FROM jurusan 
                  WHERE kode_jurusan LIKE ? OR nama_jurusan LIKE ? OR fakultas LIKE ? 
                  ORDER BY id DESC";
            
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, "sss", $search, $search, $search);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);

            if(!$r) {
                sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            }

            $data = [];
            while($row = mysqli_fetch_assoc($r)) {
                $data[] = $row;
            }
            sendResponse(true, "berhasil", $data, 200);
        }

        // 3. GET All (jurusan.php)
        $q = "SELECT id, kode_jurusan, nama_jurusan, fakultas FROM jurusan ORDER BY id DESC";     
        $r = mysqli_query($koneksi, $q);
        if(!$r) {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }

        $data = [];
        while($row = mysqli_fetch_assoc($r)) {
            $data[] = $row;
        }
        sendResponse(true, "berhasil", $data, 200);
        break;

    case 'POST':
        $input = json_decode(file_get_contents("php://input"), true);
        
        if (!$input || !isset($input['kode_jurusan']) || !isset($input['nama_jurusan']) || !isset($input['fakultas'])) {
            sendResponse(false, "field kode_jurusan, nama_jurusan, dan fakultas tidak boleh kosong", null, 400);
        }

        $kode_jurusan = $input['kode_jurusan'];
        $nama_jurusan = $input['nama_jurusan'];
        $fakultas = $input['fakultas'];

        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE kode_jurusan = ?");
        mysqli_stmt_bind_param($stmt, "s", $kode_jurusan);
        mysqli_stmt_execute($stmt);
        $r_kode = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($r_kode) > 0) {
            sendResponse(false, "kode jurusan sudah terdaftar", null, 409);
        }

        $q = "INSERT INTO jurusan (kode_jurusan, nama_jurusan, fakultas) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "sss", $kode_jurusan, $nama_jurusan, $fakultas);

        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data tersimpan", ['id' => mysqli_insert_id($koneksi)], 201);
        } else {
            sendResponse(false,"query gagal: " . mysqli_error($koneksi),null,500);
        }
        break;

    case 'PUT':
        if (!isset($_GET['id'])) {
            sendResponse(false, "id wajib di isi di url", null, 400);
        }

        $input = json_decode(file_get_contents("php://input"), true);
        
        if (!$input || !isset($input['kode_jurusan']) || !isset($input['nama_jurusan']) || !isset($input['fakultas'])) {
            sendResponse(false, "field kode_jurusan, nama_jurusan, dan fakultas tidak boleh kosong", null, 400);
        }

        $id = (int) $_GET['id'];
        $kode_jurusan = $input['kode_jurusan'];
        $nama_jurusan = $input['nama_jurusan'];
        $fakultas = $input['fakultas'];

        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "jurusan tidak ditemukan", null, 404);
        }

        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE kode_jurusan = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "si", $kode_jurusan, $id);
        mysqli_stmt_execute($stmt);
        $r_kode = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($r_kode) > 0) {
            sendResponse(false, "kode jurusan sudah terdaftar", null, 409);
        }

        $q = "UPDATE jurusan SET kode_jurusan = ?, nama_jurusan = ?, fakultas = ? WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "sssi", $kode_jurusan, $nama_jurusan, $fakultas, $id);

        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil diperbaharui", ["id" => $id], 200);
        } else {
            sendResponse(false,"query gagal: " . mysqli_error($koneksi),null,500);
        }
        break;

    case 'DELETE':
        if (!isset($_GET['id'])) {
            sendResponse(false, "id wajib di isi di url", null, 400);
        }
        $id = (int) $_GET['id'];

        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "jurusan tidak ditemukan", null, 404);
        }
        
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE jurusan_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
             sendResponse(false, "Gagal hapus: Jurusan masih digunakan oleh data mahasiswa", null, 400);
        }

        $stmt = mysqli_prepare($koneksi, "DELETE FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil dihapus", ["id" => $id], 200);
        } else {
            sendResponse(false,"query gagal: " . mysqli_error($koneksi),null,500);
        }
        break;
        
    default:
        sendResponse(false, "method tidak diizinkan", null, 405);
}
?>