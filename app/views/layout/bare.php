<!DOCTYPE html>
<html lang="en">
    <head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?= e($title ?? '') ?> · <?= e(Settings::businessName()) ?></title><link rel="stylesheet" href="assets/app.css">
    </head>
    <body><?= $content ?>
    </body>
</html>
