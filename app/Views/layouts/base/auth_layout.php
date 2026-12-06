<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Authentication - ProdaxSys</title>
    
    <!-- PrelineUI Built CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    
    <!-- PrelineUI JavaScript -->
    <script src="<?= base_url('node_modules/preline/dist/preline.js') ?>"></script>
    <link rel="icon" type="image/png" href="<?= base_url('images/branding/paxs-icon-32.png') ?>">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen flex items-center justify-center p-4">
    <?= $this->renderSection('content') ?>

    <!-- Initialize PrelineUI -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.HSStaticMethods) {
                window.HSStaticMethods.autoInit();
            }
        });
    </script>
</body>
</html> 