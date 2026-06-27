<?php
//ini_set('display_errors', '1');
//ini_set('display_startup_errors', '1');
//error_reporting(E_ALL);

require 'config/database.php';

session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: profile.php');
    exit();
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Błąd połączenia z bazą danych: " . $e->getMessage());
}



function settingsLink($pdo, $settings_id){
    $stmt = $pdo->prepare("SELECT * FROM settings WHERE id = ?");
    $stmt->execute([$settings_id]);
    $ustawienie = $stmt->fetchAll(PDO::FETCH_ASSOC)[0];
    if ($ustawienie["state"]===0){
        die("Z przyczyn technicznych " . $ustawienie["opis"] . " zostało chwilowo wyłączone. Za utrudnienia przepraszamy - zespół administracji Pracly.");
    }
}

settingsLink($pdo, 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = htmlspecialchars(trim($_POST['login']));
    $password = $_POST['password'];

    $errors = [];

    $stmt = $pdo->prepare("SELECT id, username, email, hashed_password, email_verified FROM users WHERE username = :login OR email = :login");
    $stmt->execute(['login' => $login]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        if (password_verify($password, $user['hashed_password'])) {
            if ($user['email_verified'] == 1) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];

                header('Location: profile.php');
                exit();
            } else {
                $errors[] = "Twoje konto nie zostało jeszcze zweryfikowane. Sprawdź swoją skrzynkę e-mail.";
            }
        } else {
            $errors[] = "Niepoprawne hasło.";
        }
    } else {
        $errors[] = "Użytkownik nie istnieje.";
    }

    if (!empty($errors)) {
        echo "<div class='bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4'>";
        echo "<ul>";
        foreach ($errors as $error) {
            echo "<li>$error</li>";
        }
        echo "</ul>";
        echo "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logowanie</title>
    <link rel="icon" type="image/png" href="img/icons/pracly_p_transaprent.png">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen" style="flex-direction: column;">
    <div class="bg-white shadow-md rounded-lg p-8 w-full max-w-md">
        <h1 class="text-2xl font-bold mb-6 text-center text-gray-700">Logowanie</h1>
        <form method="POST" action="" class="space-y-4">
            <div>
                <label for="login" class="block text-gray-600 font-medium">
                    <i class="fas fa-user"></i> Nazwa użytkownika lub e-mail:
                </label>
                <input type="text" id="login" name="login" required class="w-full mt-2 p-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="password" class="block text-gray-600 font-medium">
                    <i class="fas fa-lock"></i> Hasło:
                </label>
                <input type="password" id="password" name="password" required class="w-full mt-2 p-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <button type="submit" class="w-full bg-blue-500 text-white py-2 rounded-md hover:bg-blue-600 transition">
                <i class="fas fa-sign-in-alt"></i> Zaloguj
            </button>

            <div class="text-center text-sm text-gray-500 mt-4">
                <p>
                    Nie masz konta? 
                    <a href="register.php" class="text-blue-500 hover:underline">
                         Rejestracja
                    </a>
                </p>
            </div>
            <div class="text-center text-sm text-gray-500 mt-4">
                <p>
                    Zapomniałeś hasła? 
                    <a href="reset.php" class="text-blue-500 hover:underline">
                         Resetowanie hasła
                    </a>
                </p>
            </div>
        </form>
    </div>
</body>
</html>
