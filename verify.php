<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
require 'config/database.php';

// Database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Błąd połączenia z bazą danych: " . $e->getMessage());
}

// Verify email code
$verification_status = null;
if (isset($_GET['code'])) {
    $verification_code = $_GET['code'];
    $stmt = $pdo->prepare("SELECT id, email_verified FROM users WHERE email_verification_code = :code");
    $stmt->execute(['code' => $verification_code]);
    $user = $stmt->fetch();
    
    if ($user) {
        if ($user['email_verified'] == 1) {
            $verification_status = 'already_verified';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET email_verified = 1 WHERE id = :id");
            $stmt->execute(['id' => $user['id']]);
            $verification_status = 'success';
        }
    } else {
        $verification_status = 'invalid_code';
    }
} else {
    $verification_status = 'no_code';
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weryfikacja Email</title>
    <link rel='icon' type='image/png' href='img/icons/pracly_p_transaprent.png'>
<!--[if IE]><link rel='SHORTCUT ICON' href='img/icons/pracly_p_transaprent.ico'/><![endif]-->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md text-center">
        <?php if ($verification_status === 'success'): ?>
            <div class="text-green-600">
                <svg class="mx-auto mb-4 h-16 w-16 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <h1 class="text-2xl font-bold mb-4">Konto zostało pomyślnie zweryfikowane!</h1>
                <p class="text-gray-600">Możesz teraz zalogować się do swojego konta.</p>
            </div>
        <?php elseif ($verification_status === 'already_verified'): ?>
            <div class="text-blue-600">
                <svg class="mx-auto mb-4 h-16 w-16 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path>
                </svg>
                <h1 class="text-2xl font-bold mb-4">Konto zostało zweryfikowane już wcześniej</h1>
                <p class="text-gray-600">Możesz zalogować się do swojego konta.</p>
            </div>
        <?php elseif ($verification_status === 'invalid_code'): ?>
            <div class="text-red-600">
                <svg class="mx-auto mb-4 h-16 w-16 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <h1 class="text-2xl font-bold mb-4">Nieprawidłowy kod weryfikacyjny</h1>
                <p class="text-gray-600">Prosimy o sprawdzenie linku lub kontakt z pomocą techniczną.</p>
            </div>
        <?php else: ?>
            <div class="text-yellow-600">
                <svg class="mx-auto mb-4 h-16 w-16 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <h1 class="text-2xl font-bold mb-4">Brak kodu weryfikacyjnego</h1>
                <p class="text-gray-600">Prosimy o sprawdzenie linku aktywacyjnego.</p>
            </div>
        <?php endif; ?>
        
        <div class="mt-6">
            <a href="login.php" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 transition duration-300">
                Przejdź do logowania
            </a>
        </div>
    </div>
</body>
</html>