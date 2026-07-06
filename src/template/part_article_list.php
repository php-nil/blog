<h5>文章列表</h5>
<?php foreach ($data['list'] as $list) { ?>
    <div>
        <h6><a href="<?= $list['url'] ?>"><?= $list['title'] ?></a></h6>
        <p><?= $list['description'] ?></p>
        <p>
            <a href="<?= $list['date_url'] ?>"><?= $list['date_add'] ?></a>
            <?php foreach ($list['tags'] as $tag) { ?>
                <a href="<?= $tag['url'] ?>"><?= $tag['name'] ?></a>
            <?php } ?>
        </p>
    </div>
<?php } ?>