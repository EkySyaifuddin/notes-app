<?php

require 'db.php';

$data = $conn->query("
    SELECT * FROM notes
    ORDER BY id DESC
");

?>

<!DOCTYPE html>
<html>
<head>

    <title>Cloud Notes</title>

    <style>

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Segoe UI', sans-serif;
        }

        body{

            min-height:100vh;

            padding:40px;

            background:
                linear-gradient(
                    135deg,
                    #eef4ff 0%,
                    #f8fbff 50%,
                    #edf4ff 100%
                );
        }

        .container{
            max-width:1200px;
            margin:auto;
        }

        .header{

            display:flex;
            justify-content:space-between;
            align-items:center;

            margin-bottom:30px;

            padding:30px;

            border-radius:24px;

            background:
                linear-gradient(
                    135deg,
                    #2563eb,
                    #1d4ed8
                );

            color:white;
        }

        .btn{

            text-decoration:none;

            background:white;

            color:#2563eb;

            padding:12px 20px;

            border-radius:12px;

            font-weight:bold;
        }

        .card{

            background:white;

            padding:25px;

            border-radius:24px;

            box-shadow:
                0 10px 30px rgba(0,0,0,0.08);
        }

        table{
            width:100%;
            border-collapse:collapse;
        }

        th{

            background:#2563eb;

            color:white;

            padding:16px;
        }

        td{

            padding:18px;

            border-bottom:1px solid #eee;
        }

        tr:hover{
            background:#f8fbff;
        }

        .preview{

            width:100px;
            height:100px;

            object-fit:cover;

            border-radius:12px;
        }

        .action{

            padding:10px 14px;

            border-radius:10px;

            text-decoration:none;

            color:white;

            font-size:14px;
        }

        .edit{
            background:#f59e0b;
        }

        .delete{
            background:#ef4444;
        }

    </style>

</head>
<body>

<div class="container">

    <div class="header">

        <div>
            <h1>☁️ Cloud Notes</h1>
            <p>PHP + MySQL + Ministack S3</p>
        </div>

        <a href="create.php" class="btn">
            + Create Note
        </a>

    </div>

    <div class="card">

        <table>

            <tr>
                <th>No</th>
                <th>Title</th>
                <th>Content</th>
                <th>Attachment</th>
                <th>Action</th>
            </tr>

            <?php $no = 1; ?>

            <?php while($row = $data->fetch_assoc()) : ?>

                <tr>

                    <td><?= $no++ ?></td>

                    <td>
                        <?= htmlspecialchars($row['title']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['content']) ?>
                    </td>

                    <td>

                        <?php if($row['attachment']) : ?>

                            <?php

                            $url =
                            "http://localhost:4566/notes-bucket/" .
                            urlencode($row['attachment']);

                            ?>

                            <a
                                href="<?= $url ?>"
                                target="_blank"
                            >

                                <img
                                    src="<?= $url ?>"
                                    class="preview"
                                >

                            </a>

                        <?php endif; ?>

                    </td>

                    <td>

                        <a
                            href="edit.php?id=<?= $row['id'] ?>"
                            class="action edit"
                        >
                            Edit
                        </a>

                        <a
                            href="delete.php?id=<?= $row['id'] ?>"
                            class="action delete"
                        >
                            Delete
                        </a>

                    </td>

                </tr>

            <?php endwhile; ?>

        </table>

    </div>

</div>

</body>
</html>