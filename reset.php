<?php
require 'config/database.php';
require 'config/mail.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Function to generate unique reset code
    function generateUniqueResetCode($pdo) {
        do {
            $reset_code = bin2hex(random_bytes(16));
            $stmt = $pdo->prepare("SELECT id FROM users WHERE password_reset_code = :reset_code");
            $stmt->execute(['reset_code' => $reset_code]);
            $is_unique = !$stmt->fetch();
        } while (!$is_unique);

        return $reset_code;
    }

    // Handle password reset request
    if (isset($_POST['send_password_reset']) && isset($_POST['email'])) {
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        
        // Check if email exists in database
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $reset_code = generateUniqueResetCode($pdo);

            $stmt = $pdo->prepare("UPDATE users SET password_reset_code = :reset_code WHERE id = :id");
            $stmt->execute(['reset_code' => $reset_code, 'id' => $user['id']]);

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
                $mail->addAddress($email);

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
                $message = "Jeśli podany adres email istnieje w naszej bazie, zostanie wysłany na niego link do resetowania hasła.";
                $message_type = "success";
            } catch (Exception $e) {
                $message = "Wystąpił błąd podczas wysyłania emaila. Spróbuj ponownie później.";
                $message_type = "error";
            }
        } else {
            // For security reasons, show the same message even if email doesn't exist
            $message = "Jeśli podany adres email istnieje w naszej bazie, zostanie wysłany na niego link do resetowania hasła.";
            $message_type = "success";
        }
    }

} catch (PDOException $e) {
    $message = "Wystąpił błąd połączenia z bazą danych. Spróbuj ponownie później.";
    $message_type = "error";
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
        
        <?php if (isset($message)): ?>
            <div class="<?php echo $message_type === 'error' ? 'bg-red-100 border-red-500 text-red-700' : 'bg-green-100 border-green-500 text-green-700'; ?> border-l-4 p-4 mb-4">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="mt-6 space-y-4">
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Adres email</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    required 
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500"
                    placeholder="Wprowadź swój adres email"
                >
            </div>
            <button 
                type="submit" 
                name="send_password_reset" 
                class="w-full bg-blue-500 text-white py-2 rounded-md hover:bg-blue-600 transition"
            >
                Wyślij link do resetu hasła
            </button>
        </form>
    </div>
</body>
</html>