<?php /* LAYOUT BASE (de la plantilla). view() lo usa solo si la vista no trae su propio <html>. */ ?>
<?php /* En este proyecto todas las paginas traen su <html> (o usan layouts/app.php), asi que en la practica no se usa. */ ?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title><?= html($title) ?></title>
    </head>
    <body>
       <?= $content ?>
    </body>
</html>
