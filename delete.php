<?php

require 'vendor/autoload.php';
require 'db.php';

use Aws\S3\S3Client;

$s3 = new S3Client([
    'version' => 'latest',
    'region' => 'us-east-1',
    'endpoint' => 'http://localhost:4566',
    'use_path_style_endpoint' => true,
    'credentials' => [
        'key' => 'test',
        'secret' => 'test'
    ]
]);

$bucket = 'notes-bucket';

if (!isset($_GET['id'])) {
    die("ID tidak ditemukan");
}

$id = (int) $_GET['id'];

$get = $conn->prepare("
    SELECT attachment
    FROM notes
    WHERE id = ?
");

$get->bind_param("i", $id);
$get->execute();

$result = $get->get_result();

$row = $result->fetch_assoc();

if ($row && !empty($row['attachment'])) {

    try {

        $s3->deleteObject([
            'Bucket' => $bucket,
            'Key' => $row['attachment']
        ]);

    } catch (Exception $e) {

    }
}

$delete = $conn->prepare("
    DELETE FROM notes
    WHERE id = ?
");

$delete->bind_param("i", $id);
$delete->execute();

header("Location:index.php");
exit;