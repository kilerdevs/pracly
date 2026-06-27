<?php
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

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    
    if (!isset($_GET['id'])) {
        $_SESSION['error'] = "Nie tak szybko gagatku";
        header('Location: profile.php');
        exit();
    }
    $user_id = $_SESSION['user_id'];
    $offer_id = $_GET['id'];

    if ($user_id != $offer_id) {
        $_SESSION['error'] = "Nie tak szybko gagatku";
        header('Location: profile.php');
        exit();
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_email = $stmt->fetch(PDO::FETCH_ASSOC)["email"];
    

    $stmt = $pdo->prepare("SELECT * FROM users_data WHERE id = ?");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $code = $row["verification_code"];
    

    if ($row["verification_status"] != 1) {
        $_SESSION['error'] = "Nie tak szybko gagatku";
        header('Location: profile.php');
        exit();
    }
    if (isset($_POST['send_email_parent']) && isset($_POST['email'])) {
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        if ($email === $user_email) {
            $message = "Nie możesz do tego wykorzystać swojego adresu email!";
            $message_type = "error";
        }else{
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
                $mail->Subject = 'Zgoda na korzystanie z serwisu pracly.pl';
                $mail->Body ="<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Pracly - Zgoda rodzica</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f7f7f7;
            margin: 0;
            padding: 0;
        }

        .responsive-container {
            max-width: 640px;
            margin: 20px auto;
            background-color: white;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        header {
            background-color: #007bff;
            color: white;
            text-align: center;
            padding: 16px;
        }

        header img {
            height: 48px;
            margin-bottom: 8px;
        }

        header h1 {
            font-size: 20px;
            margin: 0;
        }

        main {
            padding: 16px;
        }

        main p, main ul, main ol {
            color: #4a4a4a;
            line-height: 1.6;
            margin-top: 8px;
        }

        main h2 {
            font-size: 18px;
            color: #333;
            margin-top: 16px;
        }

        ul, ol {
            padding-left: 20px;
        }

        a {
            color: #007bff;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        .button-container {
            text-align: center;
            margin-top: 20px;
        }

        .button-container a {
            display: inline-block;
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }

        .button-container a:hover {
            background-color: #0056b3;
        }

        footer {
            background-color: #e0e0e0;
            text-align: center;
            padding: 12px;
            font-size: 14px;
            color: #666;
        }

        footer a {
            color: #007bff;
        }

        @media (max-width: 640px) {
            .responsive-container {
                margin: 10px;
            }

            header h1 {
                font-size: 18px;
            }

            main {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <div class='responsive-container'>
        <header>
            <img src='https://pracly.pl/img/icons/pracly_t.png' alt='Pracly Logo'>
            <h1>Zgoda na korzystanie z aplikacji Pracly</h1>
        </header>

        <main>
            <p>Drogi Rodzicu/Opiekunie,</p>

            <p>Twoje dziecko chce korzystać z aplikacji <strong>Pracly</strong>. Zgodnie z obowiązującymi przepisami, wymagana jest Twoja zgoda na utworzenie konta i korzystanie z aplikacji przez użytkowników poniżej 16 roku życia.</p>

            <section>
                <h2>Czym jest Pracly?</h2>
                <ul>
                    <li>Pracly jest aplikacją, której celem jest umożliwienie młodym zdobycia praktycznego doświadczenia zawodowego, jak również dodatkowych środków finansowych poprzez wykonywanie zleceń dla osób prywatnych - pracodawców.</li>
                    <li>Zakres zadań obejmuje prace, takie jak wyprowadzanie psów, dostarczanie zakupów.</li>
                </ul>
            </section>

            <section>
                <h2>Jakie dane będą zbierane?</h2>
                <p>Lista podstawowych danych, np.: Imie i nazwisko, adres e-mail, numer telefonu, pseudonim, dane dotyczące aktywności w aplikacji pracly.</p>
            </section>

            <section>
                <h2>Jak będą wykorzystywane dane?</h2>
                <ul>
                    <li>Umożliwienia korzystania z aplikacji.</li>
                    <li>Personalizacji treści.</li>
                    <li>Ulepszania funkcji aplikacji.</li>
                </ul>
            </section>

            <p>Klikając przycisk „Zatwierdzam”, wyrażasz zgodę na:</p>
            <ol>
                <li>Udzielenie dziecku pozwolenia na korzystanie z aplikacji.</li>
                <li>Przetwarzanie danych osobowych zgodnie z naszą <a href='https://pracly.pl/privacy_policy.html'>Polityką prywatności</a> i <a href='https://pracly.pl/regulamin.html'>Regulaminem</a>.</li>
            </ol>

            <div class='button-container'>
                <a href='https://pracly.pl/parent_confirm.php?code=$code'>Zatwierdzam</a>
            </div>
        </main>

        <footer>
            <p>Masz pytania? Skontaktuj się z nami: <a href='mailto:kontakt@pracly.pl'>kontakt@pracly.pl</a></p>
        </footer>
    </div>
</body>
</html>";

                $mail->send();
                $message = "Wysłano prośbę o weryfikację.";
                $message_type = "success";
                $stmt = $pdo->prepare("UPDATE users_data SET verification_status = 2 WHERE id = ?");
                if ($stmt->execute([$user_id])){
                    //sukces
                    echo(null);
                }
                

            } catch (Exception $e) {
                $message = "Wystąpił błąd podczas wysyłania emaila. Spróbuj ponownie później.";
                $message_type = "error";
            }
        }
    }
}catch (PDOException $e) {
    $message = "Wystąpił błąd połączenia z bazą danych. Spróbuj ponownie później.";
    $message_type = "error";
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wymagana weryfikacja</title>
    <link rel="icon" type="image/png" href="img/icons/pracly_p_transaprent.png">
    <!--[if IE]><link rel="SHORTCUT ICON" href="img/icons/pracly_p_transaprent.ico"/><![endif]-->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white shadow-md rounded-lg p-8 w-full max-w-md">
        <h1 class="text-2xl font-bold mb-6 text-center text-gray-700">Wymagana weryfikacja rodzica</h1>
        
        <?php if (isset($message)): ?>
            <div class="<?php echo $message_type === 'error' ? 'bg-red-100 border-red-500 text-red-700' : 'bg-green-100 border-green-500 text-green-700'; ?> border-l-4 p-4 mb-4">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="mt-6 space-y-4">
            <div>
                <label for="email" class="block text-center text-sm font-medium text-gray-700 mb-10">Ponieważ nie masz 13 lat to twoi starzy musza potwierdzic ze mozesz pracowac ziutek. Musisz wprowadzic adres email rodzica (twoj nie zadziala).</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    required 
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500"
                    placeholder="Wprowadź adres email rodzica"
                >
            </div>
            <button 
                type="submit" 
                name="send_email_parent" 
                class="w-full bg-blue-500 text-white py-2 rounded-md hover:bg-blue-600 transition"
            >
                Prześlij
            </button>
        </form>
    </div>
</body>
</html>