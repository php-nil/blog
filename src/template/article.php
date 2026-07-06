<?php
// 
?>

<!DOCTYPE html>

<html class="no-js" lang="zh-CN">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $data['article']['title'] ?> - <?= $data['blog.name'] ?></title>
    <meta name="description" content="<?= $data['article']['description'] ?>" />
</head>

<body>
    <div><a href="<?= $data['blog.url'] ?>">返回首页</a></div>
    <h1><?= $data['article']['title'] ?></h1>
    <p>
        <a href="<?= $data['article']['date_url'] ?>"><?= $data['article']['date_add'] ?></a>
        <?php foreach ($data['article']['tags'] as $tag) { ?>
            <a href="<?= $tag['url'] ?>"><?= $tag['name'] ?></a>
        <?php } ?>
    </p>
    <?php if (isset($data['article']['prev']['url'])) { ?>
        <p>上一篇:<a href="<?= $data['article']['prev']['url'] ?>"><?= $data['article']['prev']['title'] ?></a></p>
    <?php } ?>
    <?php if (isset($data['article']['next']['url'])) { ?>
        <p>下一篇:<a href="<?= $data['article']['next']['url'] ?>"><?= $data['article']['next']['title'] ?></a></p>
    <?php } ?>
    <?= $data['article']['content'] ?>
    <?php include __DIR__ . '/part_article_list.php' ?>

</body>

</html>