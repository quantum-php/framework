<li class="auth-lang-switcher">
    <a class="dropdown-trigger main-menu-link" href="#" data-target="<?= $attr ?>">
        <i class="material-icons dp48 left">language</i><?= mb_substr(t('lang.' . current_lang()), 0, 3) ?>
    </a>
    <ul id="<?= $attr ?>" class="dropdown-content">
        <?php if ($langs) : ?>
            <?php foreach ($langs as $lang) : ?>
                <li>
                    <a href="<?= url_with_lang($lang) ?>"><?php _t('lang.' . $lang) ?></a>
                </li>
            <?php endforeach ?>
        <?php endif ?>
    </ul>
</li>
