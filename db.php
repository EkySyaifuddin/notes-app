<?php

$conn = new mysqli(
    "localhost",
    "root",
    "",
    "notes_db"
);

if ($conn->connect_error) {
    die("Koneksi database gagal");
}