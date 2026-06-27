<?php
require 'config/database.php';
require 'vendor/autoload.php';

session_start();

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Błąd połączenia z bazą danych: " . $e->getMessage());
}

if (!isset($_GET['code']) || empty($_GET['code'])) {
    die("Nieprawidłowy lub brakujący kod resetu hasła.");
}

$reset_code = $_GET['code'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $errors = [];

    if ($new_password !== $confirm_password) {
        $errors[] = "Hasła muszą być identyczne.";
    }

    // Wymuszenie silnego hasła (minimum 8 znaków, 1 duża litera, 1 cyfra)
    if (!preg_match('/^(?=.*[A-Z])(?=.*\d)[A-Za-z\d@$!%*?&]{8,}$/', $new_password)) {
        $errors[] = "Hasło musi mieć co najmniej 8 znaków, zawierać co najmniej 1 dużą literę i 1 cyfrę.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE password_reset_code = :reset_code");
        $stmt->execute(['reset_code' => $reset_code]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

            // Aktualizuj hasło i usuń kod resetu
            $stmt = $pdo->prepare("
                UPDATE users 
                SET hashed_password = :hashed_password, password_reset_code = NULL 
                WHERE id = :id
            ");
            $stmt->execute([
                'hashed_password' => $hashed_password,
                'id' => $user['id']
            ]);

            $_SESSION['message'] = "Hasło zostało pomyślnie zresetowane. Możesz się teraz zalogować.";
            header('Location: login.php');
            exit();
        } else {
            $errors[] = "Nieprawidłowy kod resetu hasła.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset hasła</title>
    <link rel="icon" type="image/png" href="img/icons/pracly_p_transaprent.png">
<!--[if IE]><link rel="SHORTCUT ICON" href="img/icons/pracly_p_transaprent.ico"/><![endif]-->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white shadow-md rounded-lg p-8 w-full max-w-md">
        <h1 class="text-2xl font-bold mb-6 text-center text-gray-700">Reset hasła</h1>

        <?php if (!empty($errors)): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4">
                <ul class="list-disc list-inside">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-4">
                <label for="new_password" class="block text-gray-700 font-bold mb-2">Nowe hasło:</label>
                <input 
                    type="password" 
                    name="new_password" 
                    id="new_password" 
                    class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400" 
                    required>
            </div>
            <div class="mb-4">
                <label for="confirm_password" class="block text-gray-700 font-bold mb-2">Potwierdź hasło:</label>
                <input 
                    type="password" 
                    name="confirm_password" 
                    id="confirm_password" 
                    class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400" 
                    required>
            </div>
            <button 
                type="submit" 
                class="w-full bg-blue-500 text-white py-2 rounded-md hover:bg-blue-600 transition">
                Zresetuj hasło
            </button>
        </form>
    </div>
</body>
</html>
