<?php

declare(strict_types=1);

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
    <?= vite() ?>
    <?= inertia_head() ?>
</head>

<body class="bg-gray-50 text-gray-900 antialiased">
    <?= inertia_app() ?>
</body>

</html>