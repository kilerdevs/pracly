<?php
require 'config/all.php';
session_start();
require 'config/database.php';
require 'config/mail.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);




    function DajMiTypUsera($pdo, $userId) {
        $stmt = $pdo->prepare("SELECT account_type as type FROM users_data WHERE id = ?");
        $stmt->execute([$userId]);
        $typ = $stmt->fetchAll(PDO::FETCH_ASSOC)[0]["type"];
        return $typ;
        
    }

    $stmt = $pdo->prepare("
        SELECT u.username, u.email, d.name, d.surname, d.birth_date, d.phone_number 
        FROM users u 
        LEFT JOIN users_data d ON u.id = d.id 
        WHERE u.id = :id
    ");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        die("Nie znaleziono danych użytkownika.");
    }

    // Funkcja generująca unikalny kod resetu hasła
    function generateUniqueResetCode($pdo)
    {
        do {
            $reset_code = bin2hex(random_bytes(16));
            $stmt = $pdo->prepare("SELECT id FROM users WHERE password_reset_code = :reset_code");
            $stmt->execute(['reset_code' => $reset_code]);
            $is_unique = !$stmt->fetch();
        } while (!$is_unique);

        return $reset_code;
    }

    // Obsługa resetu hasła
    if (isset($_GET['send_password_reset'])) {
        $reset_code = generateUniqueResetCode($pdo);

        $stmt = $pdo->prepare("UPDATE users SET password_reset_code = :reset_code WHERE id = :id");
        $stmt->execute(['reset_code' => $reset_code, 'id' => $user_id]);

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = MAIL_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = MAIL_USER;
            $mail->Password = MAIL_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->CharSet = 'utf-8';

            $mail->setFrom(MAIL_FROM, 'Pracly.pl');
            $mail->addAddress($user['email']);

            $mail->isHTML(true);
            $mail->Subject = 'Reset hasła';
            $mail->Body = "
    <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
        <h1 style='text-align: center; color: #4CAF50;'>Reset hasła</h1>
        <p style='font-size: 16px;'>
            Otrzymaliśmy prośbę o zresetowanie Twojego hasła. Jeśli to Ty inicjowałeś tę akcję, kliknij poniższy przycisk, aby ustawić nowe hasło:
        </p>
        <div style='text-align: center; margin: 20px 0;'>
            <a href='https://pracly.pl/password_reset.php?code=$reset_code'
               style='background-color: #4CAF50; color: white; padding: 12px 20px; text-decoration: none; font-size: 16px; border-radius: 5px;'>
                Zresetuj hasło
            </a>
        </div>
        <p style='font-size: 16px;'>
            Jeśli powyższy przycisk nie działa, skopiuj i wklej poniższy link do swojej przeglądarki:
        </p>
        <p style='font-size: 16px; word-wrap: break-word;'>
            <a href='https://pracly.pl/password_reset.php?code=$reset_code'>
                https://pracly.pl/password_reset.php?code=$reset_code
            </a>
        </p>
        <hr style='border: 0; border-top: 1px solid #ddd; margin: 20px 0;'>
        <footer style='text-align: center; font-size: 14px; color: #666;'>
            <p>© " . date('Y') . " Pracly. Wszelkie prawa zastrzeżone.</p>
            <p>Jeśli nie prosiłeś o zresetowanie hasła, zignoruj tę wiadomość.</p>
        </footer>
    </div>
";

            $mail->send();
            $message = "Link do zmiany hasła został wysłany na Twój adres e-mail.";
        } catch (Exception $e) {
            $message = "Nie udało się wysłać e-maila: " . $mail->ErrorInfo;
        }
    }

    // Obsługa usunięcia konta
    if (isset($_GET['confirm_delete_account'])) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute(['id' => $user_id]);

        $stmt = $pdo->prepare("DELETE FROM users_data WHERE id = :id");
        $stmt->execute(['id' => $user_id]);

        $stmt = $pdo->prepare("DELETE FROM oferty WHERE user_id = :id");
        $stmt->execute(['id' => $user_id]);

        $stmt = $pdo->prepare("DELETE FROM reports WHERE user_id = :id");
        $stmt->execute(['id' => $user_id]);

        session_destroy();
        header('Location: goodbye.html');
        exit();
    }

} catch (PDOException $e) {
    die("Błąd połączenia z bazą danych: " . $e->getMessage());
}


$typUsera = DajMiTypUsera($pdo,$user_id);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil użytkownika</title>
    <link rel="icon" type="image/png" href="img/icons/pracly_p_transaprent.png">
    <!--[if IE]><link rel="SHORTCUT ICON" href="img/icons/pracly_p_transaprent.ico"/><![endif]-->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body class="bg-gray-100 min-h-screen py-12 px-4 sm:px-6 lg:px-8">

    <div class="max-w-3xl mx-auto">
        <div class="bg-white shadow-lg rounded-lg overflow-hidden">
            <div class="bg-blue-600 p-4 sm:p-6">
                <div class="flex items-center justify-between">
                    <h1 class="text-xl sm:text-2xl font-bold text-white">Witaj, <?php echo htmlspecialchars($user['username']);?></h1>
                    <img src="https://pracly.pl/img/icons/pracly_p_transaprent.png" alt="Pracly Logo" class="h-10 w-10">
                </div>
            </div>

            <!-- Komunikat o wiadomości -->
            <?php if (isset($message)): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 m-4 rounded-md">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Informacje o użytkowniku -->
            <div class="p-4 sm:p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-gray-700">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-signature text-blue-500 w-5"></i>
                        <p><span class="font-semibold">Imię i nazwisko:</span> <?php echo htmlspecialchars($user['name'] . " " . $user['surname']); ?></p>
                    </div>
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-birthday-cake text-blue-500 w-5"></i>
                        <p><span class="font-semibold">Data urodzenia:</span> <?php echo htmlspecialchars($user['birth_date']); ?></p>
                    </div>
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-envelope text-blue-500 w-5"></i>
                        <p><span class="font-semibold">E-mail:</span> <?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-phone text-blue-500 w-5"></i>
                        <p><span class="font-semibold">Telefon:</span> <?php echo htmlspecialchars($user['phone_number']); ?></p>
                    </div>
                </div>

                <!-- Przyciski akcji -->
                <div class="mt-6 grid grid-cols-1 sm:grid-cols-1 gap-4">
                    <?php if ($typUsera === 3): ?>
                        <a href='/admin' class='inline-flex items-center justify-center w-full text-white py-2 px-4 rounded-md transition duration-300 ease-in-out text-sm sm:text-base bg-blue-500 hover:bg-blue-600'>
                            <i class="fas fa-user-shield mr-2"></i>Panel administracyjny
                        </a>
                    <?php endif; ?>
                    <?php if ($typUsera != 1 && $typUsera != NULL): ?>
                        <a href='add.php' class='inline-flex items-center justify-center w-full text-white py-2 px-4 rounded-md transition duration-300 ease-in-out text-sm sm:text-base bg-blue-500 hover:bg-blue-600'>
                            <i class="fas fa-plus-circle mr-2"></i>Dodaj ofertę
                        </a>
                        <a href='offers.php' class='inline-flex items-center justify-center w-full text-white py-2 px-4 rounded-md transition duration-300 ease-in-out text-sm sm:text-base bg-blue-500 hover:bg-blue-600'>
                            <i class="fas fa-list-alt mr-2"></i>Moje oferty
                        </a>
                    <?php endif; ?>
                    <a href='browse.php' class='inline-flex items-center justify-center w-full text-white py-2 px-4 rounded-md transition duration-300 ease-in-out text-sm sm:text-base bg-blue-500 hover:bg-blue-600'>
                        <i class="fas fa-search mr-2"></i>Przeglądaj oferty
                    </a>
                    <a href='logout.php' class='inline-flex items-center justify-center w-full text-white py-2 px-4 rounded-md transition duration-300 ease-in-out text-sm sm:text-base bg-red-500 hover:bg-red-600'>
                        <i class="fas fa-sign-out-alt mr-2"></i>Wyloguj
                    </a>
                </div>

                <!-- Opcje konta -->
                <div class="mt-8 border-t pt-6">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Opcje Konta</h2>
                    <?php if (isset($_GET['delete_account'])): ?>
                        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-md">
                            <p class="font-semibold">Usunięcie konta jest działaniem nieodwracalnym. Wszystkie Twoje dane zostaną usunięte. Czy na pewno chcesz kontynuować?</p>
                            
                            <form method="GET" action="" class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <button type="submit" name="confirm_delete_account" class="inline-flex items-center justify-center w-full text-white py-2 px-4 rounded-md transition duration-300 ease-in-out text-sm sm:text-base bg-red-500 hover:bg-red-600">
                                    <i class="fas fa-trash-alt mr-2"></i>Tak, usuń moje konto
                                </button>
                                <button type="submit" name="cancel_delete_account" class="inline-flex items-center justify-center w-full text-white py-2 px-4 rounded-md transition duration-300 ease-in-out text-sm sm:text-base bg-gray-500 hover:bg-gray-600">
                                    <i class="fas fa-times mr-2"></i>Anuluj
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <form method="GET" action="" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <button type="submit" name="send_password_reset" class="inline-flex items-center justify-center w-full text-white py-2 px-4 rounded-md transition duration-300 ease-in-out text-sm sm:text-base bg-blue-500 hover:bg-blue-600">
                                <i class="fas fa-key mr-2"></i>Wyślij link do zmiany hasła
                            </button>
                            <button type="submit" name="delete_account" class="inline-flex items-center justify-center w-full text-white py-2 px-4 rounded-md transition duration-300 ease-in-out text-sm sm:text-base bg-red-500 hover:bg-red-600">
                                <i class="fas fa-user-times mr-2"></i>Usuń konto
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <style>
        .btn {
            @apply inline-flex items-center justify-center w-full text-white py-2 px-4 rounded-md transition duration-300 ease-in-out text-sm sm:text-base;
        }
    </style>
</body>
</html>

