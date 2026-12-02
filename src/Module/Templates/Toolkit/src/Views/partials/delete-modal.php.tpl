<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h4><?= $modalTitle ?></h4>
        <p><?= $message ?></p>
    </div>
    <div class="modal-footer">
        <a href="#" class="modal-close waves-effect waves-green btn-flat">Cancel</a>
        <form method="post" action="#" id="confirmDelete" class="delete-confirm-form">
            <input type="hidden" name="csrf-token" value="<?= csrf_token() ?>"/>
            <button type="submit" class="waves-effect waves-red btn-flat">Delete</button>
        </form>
    </div>
</div>
