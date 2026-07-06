<?php

?>

<!DOCTYPE html>

<html class="no-js" lang="zh-CN">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $data['tag_name'] ?> - <?= $data['blog.name'] ?></title>
</head>

<body>
    <div><a href="<?= $data['blog.url'] ?>">返回首页</a></div>
    <h1><?= $data['tag_name'] ?> 累计<?= $data['tag_count'] ?>篇</h1>
    <?php include __DIR__ .'/part_article_list.php' ?>
    
</body>

</html>