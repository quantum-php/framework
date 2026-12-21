<div class="main-wrapper teal accent-4">
    <div class="container">
        <div class="row">
            <div class=" col s12 l8 offset-l2 center-align white-text">
                <h1><?php _t('auth.two_fa'); ?></h1>

                <?php if (session()->has('error')): ?>
                    <?= partial('partials/messages/error') ?>
                <?php endif; ?>

                <?php if (session()->has('success')): ?>
                    <?= partial('partials/messages/success') ?>
                <?php endif; ?>

                <div class="card teal accent-4">
                    <div class="card-content">
                        <form method="post" action="<?= base_url(true) . '/' . current_lang() . '/verify' ?>">
                            <div class="form-container">
                                <div class="input-field">
                                    <label class="auth-form-label"><?php _t('common.otp'); ?></label>
                                    <input type="text" name="otp"/>
                                    <input type="hidden" name="code" value="<?= $code ?>"/>
                                    <a style="color: white; font-size: 14px"
                                       href="<?= base_url(true) . '/' . current_lang() . '/resend/' . $code ?>">
                                           <?php _t('auth.resend_otp') ?>
                                    </a>
                                </div>

                                <div>

                                </div>
                                <div>
                                    <input type="hidden" name="csrf-token" value="<?= csrf_token() ?>"/>
                                    <button class="btn btn-large waves-effect waves-light" type="submit">
                                        <?php _t('actions.send') ?>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
