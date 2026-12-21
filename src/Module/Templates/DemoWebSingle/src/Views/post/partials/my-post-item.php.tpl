<li class="collection-item avatar">
    <?php if ($post['image']) : ?>
        <img src="<?= base_url() . '/uploads/' . $post['image'] ?>" class="circle img-my-post">
    <?php else : ?>
        <img src="<?= base_url() ?>/assets/shared/images/no-image.png" class="circle img-my-post">
    <?php endif; ?>
    <span class="title post-title" title="<?= $post['title'] ?>">
        <a class="teal-text post-title" href="<?= base_url(true) . '/' . current_lang() . '/post/' . $post['uuid'] ?>?ref=my-posts">
            <?= $post['title'] ?>
        </a>
    </span>
    <p>
        <?= date('m/d/Y H:i', strtotime($post['date'])) ?? '' ?> <br>
    </p>
    <a href="<?= base_url(true) . '/' . current_lang() . '/my-posts/amend/' . $post['uuid'] ?>?ref=my-posts" class="secondary-content edit-my-post" title="<?php _t('actions.edit') ?>" style="right: 50px;">
        <i class="material-icons dp48">edit</i>
    </a>
    <a href="#modal-confirm" class="secondary-content modal-trigger" data-url="<?= base_url(true) . '/' . current_lang() ?>/my-posts/delete/<?= $post['uuid'] ?>">
        <i class="material-icons dp48">delete</i>
    </a>
</li>
