<div class="center-align posts-container">
    <div class="polaroid">
        <?= partial('post/partials/back') ?>
        <h1 class="single-blog-title"><?= $post['title'] ?></h1>
        <div class="row">
            <div class="col s12 center-align post-date teal-text text-accent-4"><?= $post['date'] ?></div>
            <div class="col s12 center-align post-author teal-text text-accent-4"><?= $post['author'] ?></div>
        </div>
        <?php if ($post['image']): ?>
            <img src="<?= base_url() . '/uploads/' . $post['image'] ?>" class="single_page_img">
        <?php endif; ?>

        <div class="left-align single-blog-txt">
            <?= $post['content'] ?>
        </div>

        <?= partial('post/comments', [
            'post' => $post,
            'comments' => raw_param($comments)
        ]) ?>
    </div>
</div>
