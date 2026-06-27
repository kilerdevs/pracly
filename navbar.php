<?php
// Navbar component for responsive design
?>

<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <script src='https://cdn.tailwindcss.com'></script>
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css'>
</head>
<body>
    <nav class='p-3 sm:p-4 bg-white shadow-md'>
        <div class='container mx-auto px-4 flex items-center justify-between'>
            <!-- Logo -->
            <div class='flex items-center'>
                <a href='/' class='flex items-center'>
                    <img src='https://pracly.pl/img/icons/pracly_t.png' alt='Logo' class='h-8 sm:h-10'>
                </a>
            </div>

            <!-- Button -->
            <div>
                <a href='https://pracly.pl/profile.php' class='bg-blue-600 text-white px-3 py-2 sm:px-4 sm:py-2 rounded text-sm sm:text-base shadow hover:bg-blue-700 transition duration-300'>
                    <i class='fas fa-user mr-1 sm:mr-2'></i><span class='hidden sm:inline'>Profil</span>
                </a>
            </div>
        </div>
    </nav>
</body>
</html>
