<div id="modal" class="modal">
    <div class="modal-content">
        <p><?php _t('posts.confirm_delete', $item); ?></p>
    </div>
    <div class="modal-footer">
        <a class="modal-close waves-effect waves-teal btn-flat gray-text"><?php _t('actions.cancel') ?></a>
        <form method="post" action="#" id="modal-confirm" class="modal-confirm-form">
            <input type="hidden" name="csrf-token" value="<?php echo csrf_token() ?>"/>
            <button type="submit" class="waves-effect waves-green btn red lighten-2" title="<?php _t('actions.delete') ?>"><?php _t('actions.yes') ?></button>
        </form>
    </div>
</div>
