<nav class="teal accent-4">
    <div class="nav-wrapper">
        <span class="navbar-logo brand-logo">
            <?php if (route_name() != 'home') : ?>
                <?= partial('partials/logo') ?>
            <?php endif; ?>
        </span>
        <a href="#" data-target="mobile-demo" class="sidenav-trigger"><i class="material-icons">menu</i></a>
        <ul class="right hide-on-med-and-down">
            <?php if (route_name() == 'posts') : ?>
                <?= partial('partials/search') ?>
            <?php endif; ?>
            <li>
                <a href="<?= base_url(true) . '/' . current_lang() ?>/posts" class="white-text">
                    <?php _t('posts.posts') ?>
                </a>
            </li>
            <?php if (auth()->check()) : ?>
                <li>
                    <a class="dropdown-trigger login-list" href="#!" data-target="dropdown1">
                        <span class="show-on-medium-and-up-header-avatar-box">
                            <?php if (auth()->user()->image): ?>
                                <img src="<?= base_url() . '/uploads/' . auth()->user()->uuid . '/' . auth()->user()->image ?>"
                                     alt="Avatar" class="circle left user-avatar">
                                <?= auth()->user()->firstname . ' ' . auth()->user()->lastname ?>
                                <i class="material-icons right">arrow_drop_down</i>
                            <?php else: ?>
                                <i class="material-icons left">person</i>
                            <?php endif; ?>

                        </span>
                    </a>
                    <ul id="dropdown1" class="dropdown-content">
                        <li>
                            <a href="<?= base_url(true) . '/' . current_lang() ?>/account-settings">
                                <?php _t('account.account_settings') ?>
                            </a>
                        </li>
                        <li>
                            <a href="<?= base_url(true) . '/' . current_lang() ?>/my-posts">
                                <?php _t('posts.my_posts') ?>
                            </a>
                        </li>
                        <li>
                            <form method="post" action="<?= base_url(true) . '/' . current_lang() ?>/signout" class="signout-form">
                                <input type="hidden" name="csrf-token" value="<?= csrf_token() ?>"/>
                                <button type="submit"><?php _t('auth.signout'); ?></button>
                            </form>
                        </li>
                    </ul>
                </li>
            <?php else : ?>
                <li>
                    <?php if (route_name() != 'signup') : ?>
                        <a href="<?= base_url(true) . '/' . current_lang() ?>/signup" class="white-text">
                            <?php _t('auth.signup') ?>
                        </a>
                    <?php endif; ?>
                </li>
                <li>
                    <?php if (route_name() != 'signin') : ?>
                        <a href="<?= base_url(true) . '/' . current_lang() ?>/signin" class="white-text">
                            <?php _t('auth.signin') ?>
                        </a>
                    <?php endif; ?>
                </li>
            <?php endif; ?>
            <?= partial('partials/language', ['attr' => 'dropdown2']) ?>
        </ul>

    </div>
</nav>
<?= partial('partials/sidebar') ?>
