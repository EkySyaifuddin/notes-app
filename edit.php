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

function isImage($fileName)
{
    $imageExtensions = [
        'jpg',
        'jpeg',
        'png',
        'gif',
        'webp',
        'bmp'
    ];

    $extension = strtolower(
        pathinfo(
            $fileName,
            PATHINFO_EXTENSION
        )
    );

    return in_array(
        $extension,
        $imageExtensions
    );
}

if (!isset($_GET['id'])) {
    die("ID tidak ditemukan");
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare("
    SELECT * FROM notes
    WHERE id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

$row = $result->fetch_assoc();

if (!$row) {
    die("Data tidak ditemukan");
}

if (isset($_POST['submit'])) {

    $title = trim($_POST['title']);
    $content = trim($_POST['content']);

    $fileName = $row['attachment'];

    if (
        isset($_FILES['attachment']) &&
        $_FILES['attachment']['error'] === 0
    ) {

        $fileTmp =
            $_FILES['attachment']['tmp_name'];

        $originalName =
            $_FILES['attachment']['name'];

        $extension =
            strtolower(
                pathinfo(
                    $originalName,
                    PATHINFO_EXTENSION
                )
            );

        $safeName =
            preg_replace(
                '/[^A-Za-z0-9\-_]/',
                '_',
                pathinfo(
                    $originalName,
                    PATHINFO_FILENAME
                )
            );

        $fileName =
            time() .
            '_' .
            uniqid() .
            '_' .
            $safeName;

        if (!empty($extension)) {
            $fileName .= '.' . $extension;
        }

        $s3->putObject([
            'Bucket' => $bucket,
            'Key' => $fileName,
            'SourceFile' => $fileTmp,
            'ACL' => 'public-read'
        ]);
    }

    $update = $conn->prepare("
        UPDATE notes
        SET
            title = ?,
            content = ?,
            attachment = ?
        WHERE id = ?
    ");

    $update->bind_param(
        "sssi",
        $title,
        $content,
        $fileName,
        $id
    );

    $update->execute();

    header("Location:index.php");
    exit;
}

?>

<!DOCTYPE html>
<html>
<head>

    <title>Edit Note</title>

    <style>

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Segoe UI',sans-serif;
        }

        body{

            background:
                linear-gradient(
                    135deg,
                    #eef4ff,
                    #f8fbff
                );

            min-height:100vh;

            padding:40px;
        }

        .container{
            max-width:700px;
            margin:auto;
        }

        .header{

            background:
                linear-gradient(
                    135deg,
                    #2563eb,
                    #1d4ed8
                );

            color:white;

            padding:30px;

            border-radius:24px;

            margin-bottom:25px;
        }

        .card{

            background:white;

            padding:30px;

            border-radius:24px;

            box-shadow:
                0 10px 30px rgba(0,0,0,0.08);
        }

        .form-group{
            margin-bottom:22px;
        }

        label{

            display:block;

            margin-bottom:10px;

            font-weight:600;
        }

        input,
        textarea{

            width:100%;

            padding:14px 16px;

            border:1px solid #dbeafe;

            border-radius:14px;

            font-size:15px;

            outline:none;
        }

        textarea{

            min-height:160px;

            resize:vertical;
        }

        input:focus,
        textarea:focus{

            border-color:#2563eb;

            box-shadow:
                0 0 0 4px rgba(37,99,235,0.15);
        }

        .preview{

            width:120px;
            height:120px;

            object-fit:cover;

            border-radius:16px;

            margin-top:15px;

            border:3px solid #dbeafe;
        }

        .btn{

            background:#2563eb;

            color:white;

            border:none;

            padding:14px 24px;

            border-radius:14px;

            cursor:pointer;

            font-weight:bold;

            transition:0.2s;
        }

        .btn:hover{
            background:#1d4ed8;
        }

        .back{

            display:inline-block;

            margin-top:20px;

            text-decoration:none;

            color:#2563eb;

            font-weight:600;
        }

        .file-box{

            margin-top:15px;

            padding:12px 16px;

            background:#eff6ff;

            border-radius:12px;

            color:#1e3a8a;

            font-weight:600;
        }

    </style>

</head>
<body>

<div class="container">

    <div class="header">

        <h1>✏️ Edit Note</h1>
        <p>Update your cloud note</p>

    </div>

    <div class="card">

        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">

                <label>Title</label>

                <input
                    type="text"
                    name="title"
                    value="<?= htmlspecialchars($row['title']) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Content</label>

                <textarea
                    name="content"
                    required
                ><?= htmlspecialchars($row['content']) ?></textarea>

            </div>

            <div class="form-group">

                <label>Attachment</label>

                <input
                    type="file"
                    name="attachment"
                    id="attachment"
                    accept="*/*"
                >

                <?php if (!empty($row['attachment'])) : ?>

                    <?php
                    $url =
                        "http://localhost:4566/notes-bucket/" .
                        urlencode($row['attachment']);
                    ?>

                    <?php if (isImage($row['attachment'])) : ?>

                        <img
                            src="<?= $url ?>"
                            class="preview"
                            id="imagePreview"
                        >

                    <?php else : ?>

                        <div
                            id="filePreview"
                            class="file-box"
                        >
                            📎 <?= htmlspecialchars($row['attachment']) ?>
                        </div>

                    <?php endif; ?>

                <?php else : ?>

                    <img
                        id="imagePreview"
                        class="preview"
                        style="display:none;"
                    >

                    <div
                        id="filePreview"
                    ></div>

                <?php endif; ?>

            </div>

            <button
                type="submit"
                name="submit"
                class="btn"
            >
                Update Note
            </button>

        </form>

        <a href="index.php" class="back">
            ← Back to Home
        </a>

    </div>

</div>

<script>

const attachment =
    document.getElementById('attachment');

const imagePreview =
    document.getElementById('imagePreview');

const filePreview =
    document.getElementById('filePreview');

attachment.addEventListener(
    'change',
    function(event){

        const file =
            event.target.files[0];

        if(!file){
            return;
        }

        const fileType =
            file.type;

        if(fileType.startsWith('image/')){

            const reader =
                new FileReader();

            reader.onload =
                function(e){

                    imagePreview.src =
                        e.target.result;

                    imagePreview.style.display =
                        'block';

                    if(filePreview){
                        filePreview.innerHTML = '';
                    }
                };

            reader.readAsDataURL(file);

        }else{

            if(imagePreview){
                imagePreview.style.display =
                    'none';
            }

            if(filePreview){

                filePreview.innerHTML = `
                    <div class="file-box">
                        📎 ${file.name}
                    </div>
                `;
            }
        }

    }
);

</script>

</body>
</html>