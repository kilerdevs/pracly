<?php
// die();
// ini_set('display_errors', '1');
// ini_set('display_startup_errors', '1');
// error_reporting(E_ALL);

require 'config/database.php';
require 'config/mail.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function generateUniqueVerificationCode($pdo)
{
    do {
        $verification_code = bin2hex(random_bytes(16));
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email_verification_code = :code");
        $stmt->execute(['code' => $verification_code]);
    } while ($stmt->fetch());
    
    return $verification_code;
}

session_start();


if (isset($_SESSION['user_id'])) {
    header('Location: profile.php');
    exit();
}


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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

settingsLink($pdo, 2);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Nieprawidłowy token CSRF.");
    }

    $username = htmlspecialchars(trim($_POST['username']));
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    $errors = [];

    // Sprawdź, czy nazwa użytkownika zawiera spacje
    if (strpos($username, ' ') !== false) {
        $errors[] = "Nazwa użytkownika nie może zawierać spacji.";
    }
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
    $stmt->execute(['username' => $username]);
    if ($stmt->fetch()) {
        $errors[] = "Nazwa użytkownika jest już zajęta.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Nieprawidłowy format adresu e-mail.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $errors[] = "Adres e-mail jest już używany.";
        }
    }

    // Sprawdź czy hasła są identyczne
    if ($password !== $password_confirm) {
        $errors[] = "Hasła nie są identyczne.";
    }

    // Sprawdź siłę hasła (minimum 8 znaków, 1 duża litera, 1 cyfra)
    if (!preg_match('/^(?=.*[A-Z])(?=.*\d)[A-Za-z\d@$!%*?&]{8,}$/', $password)) {
        $errors[] = "Hasło musi mieć co najmniej 8 znaków, zawierać co najmniej 1 dużą literę i 1 cyfrę.";
    }

    if (empty($errors)) {
        $email_verification_code = generateUniqueVerificationCode($pdo);
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("INSERT INTO users (username, email, hashed_password, email_verification_code) VALUES (:username, :email, :hashed_password, :email_verification_code)");
        $stmt->execute([
            'username' => $username,
            'email' => $email,
            'hashed_password' => $hashed_password,
            'email_verification_code' => $email_verification_code
        ]);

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

            $mail->setFrom(MAIL_FROM, 'pracly.pl');
            $mail->addAddress($email, $username);

            $mail->isHTML(true);
            $mail->Subject = 'Weryfikacja konta';
            $mail->Body = "
            <!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    </head>
    <body>
    <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
        <h1 style='text-align: center; color: #4CAF50;'>Witamy w Pracly, $username!</h1>
        <p style='font-size: 16px;'>
            Dziękujemy za rejestrację w Pracly. Aby zakończyć proces rejestracji, prosimy o zweryfikowanie swojego adresu e-mail, klikając w poniższy przycisk:
        </p>
        <div style='text-align: center; margin: 20px 0;'>
            <a href='http://pracly.pl/verify.php?code=$email_verification_code'
               style='background-color: #4CAF50; color: white; padding: 12px 20px; text-decoration: none; font-size: 16px; border-radius: 5px;'>
                Zweryfikuj adres e-mail
            </a>
        </div>
        <p style='font-size: 16px;'>
            Jeśli powyższy przycisk nie działa, skopiuj i wklej poniższy link do swojej przeglądarki:
        </p>
        <p style='font-size: 16px; word-wrap: break-word;'>
            <a href='http://pracly.pl/verify.php?code=$email_verification_code'>
                http://pracly.pl/verify.php?code=$email_verification_code
            </a>
        </p>
        <hr style='border: 0; border-top: 1px solid #ddd; margin: 20px 0;'>
        <footer style='text-align: center; font-size: 14px; color: #666;'>
            <p>© " . date('Y') . " Pracly. Wszelkie prawa zastrzeżone.</p>
            <p>Jeśli nie rejestrowałeś się w naszej aplikacji, zignoruj tę wiadomość.</p>
        </footer>
    </div>
    </body>
    </html>
";

            $mail->send();
            header("Location: register.php?status=1");

        } catch (Exception $e) {
            echo "Nie udało się wysłać wiadomości e-mail. Błąd: {$mail->ErrorInfo}";
        }
    } else {
        
        
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rejestracja</title>
    <link rel="icon" type="image/png" href="img/icons/pracly_p_transaprent.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white shadow-md rounded-lg p-8 w-full max-w-md">
        <h1 class="text-2xl font-bold mb-6 text-center text-gray-700">Rejestracja</h1>
        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <?php
            if (isset($_GET['status'])) {
                $status = $_GET['status'];
            } else {
                $status = '';
            } 
            if ($status==="1") {
                echo "
                <div class='bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-md shadow-md'>
                    <p class='font-bold'>Rejestracja zakończona sukcesem!</p>
                    <p>Sprawdź swoją skrzynkę pocztową, aby zweryfikować adres e-mail.</p>
                </div>";
            }
            if (!empty($errors)){
                echo "<div class='bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4'>";
                echo "<ul>";
                foreach ($errors as $error) {
                    echo "<li>$error</li>";
                }
                echo "</ul>";
                echo "</div>";
            }
            ?>

            <div>
                <label for="username" class="block text-gray-600 font-medium">
                    <i class="fas fa-user"></i> Nazwa użytkownika (bez spacji):
                </label>
                <input type="text" id="username" name="username" required 
                    class="w-full mt-2 p-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    pattern="^\S*$" title="Nazwa użytkownika nie może zawierać spacji">
            </div>

            <div>
                <label for="email" class="block text-gray-600 font-medium">
                    <i class="fas fa-envelope"></i> E-mail:
                </label>
                <input type="email" id="email" name="email" required 
                    class="w-full mt-2 p-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="password" class="block text-gray-600 font-medium">
                    <i class="fas fa-lock"></i> Hasło:
                </label>
                <input type="password" id="password" name="password" required 
                    class="w-full mt-2 p-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="password_confirm" class="block text-gray-600 font-medium">
                    <i class="fas fa-lock"></i> Potwierdź hasło:
                </label>
                <input type="password" id="password_confirm" name="password_confirm" required 
                    class="w-full mt-2 p-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <button type="submit" 
                class="w-full bg-blue-500 text-white py-2 rounded-md hover:bg-blue-600 transition">
                <i class="fas fa-user-check"></i> Zarejestruj
            </button>

            <div class="text-center text-sm text-gray-500 mt-4">
                <p>
                    Masz już konto? 
                    <a href="login.php" class="text-blue-500 hover:underline">
                        Logowanie
                    </a>
                </p>
            </div>
        </form>
    </div>
</body>
</html>