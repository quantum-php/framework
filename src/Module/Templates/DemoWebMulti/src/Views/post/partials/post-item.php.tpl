<div class="col s12 m3 post-item">
    <div class="card post-card hoverable">
        <a href="<?= base_url(true) . '/' . current_lang() . '/post/' . $post['uuid'] . (!empty($referer) ? '?ref=' . $referer : '') ?>" class="post-item-link">
            <div class="card-image card-image-box">
                <?php if ($post['image']) : ?>
                    <img src="<?= base_url() . '/uploads/' . $post['image'] ?>" class="content_img">
                <?php else : ?>
                    <img src="<?= base_url() ?>/assets/shared/images/no-image.png" class="content_no_img">
                <?php endif; ?>
            </div>
            <div class="card-action card-action-custom">
                <div class="row">
                    <div class="col s12">
                        <div class="post-date"><?= $post['date'] ?></div>
                        <div class="post-author"><?= $post['author'] ?></div>
                    </div>
                </div>
            </div>
        </a>
        <div class="card-content white teal-text text-darken-4">
            <span class="card-title post-title" title="<?= $post['title'] ?>">
                <a class="teal-text" href="<?= base_url(true) . '/' . current_lang() . '/post/' . $post['uuid'] ?>">
                    <?= $post['title'] ?>
                </a>
            </span>
            <p class="truncate"><?= $post['excerpt'] ?></p>
        </div>
    </div>
</div>
