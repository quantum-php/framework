<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= $title ?></title>

        <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
        <link rel="shortcut icon" href="<?= asset()->url('shared/images/favicon.ico') ?>">
        <?php assets("css") ?>
    </head>
    <body>
        <header><?= partial('partials/navbar') ?></header>
        
        <main><?= view()->getContent() ?></main>
        
        <footer class="page-footer"><?= partial('partials/footer') ?></footer>
        
        <?= debugbar()->render() ?>
        
        <?php assets("js") ?>
    </body>
</html>
