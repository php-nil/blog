<?php

?>

<!DOCTYPE html>

<html class="no-js" lang="zh-CN">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>首页 <?= $data['blog.name'] ?></title>
</head>

<body>
    <h1><?= $data['blog.name'] ?></h1>
    <?php include __DIR__ .'/part_article_list.php' ?>
</body>

</html>