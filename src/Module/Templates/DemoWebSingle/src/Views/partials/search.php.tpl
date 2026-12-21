<li>
    <a class="search-tab">
        <form action="<?= base_url(true) . '/' . current_lang() ?>/posts" method="get" class="form-search">
            <input class="search-bar" name="q" type="search" placeholder="Search" autocomplete="off" value="<?= !empty($search_text) ? $search_text : '' ?>" <?= !empty($search_text) ? 'autofocus' : '' ?>>
        </form>
        <i class="material-icons search-bar-img"></i>
    </a>
</li>
