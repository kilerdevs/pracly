<?php
session_start();
require 'config/database.php';
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (!isset($_GET['code'])) {
        $_SESSION['error'] = "Nie tak szybko gagatku";
        header('Location: index.html');
        exit();
    }
    $code = $_GET['code'];

    $stmt = $pdo->prepare("UPDATE users_data SET verification_status = 3 WHERE verification_code = ?");
    if ($stmt->execute([$code])){
        $message = "Pomyślnie zweryfikowano konto dziecka";
        $message_type = "success";
    }else{
        $message = "zjebalo sie";
        $message_type = "error";
    }

}catch (PDOException $e) {
    $message = $e;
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
        <h1 class="text-2xl font-bold mb-6 text-center text-gray-700">Weryfikacja rodzica</h1>
        
        <?php if (isset($message)): ?>
            <div class="<?php echo $message_type === 'error' ? 'bg-red-100 border-red-500 text-red-700' : 'bg-green-100 border-green-500 text-green-700'; ?> border-l-4 p-4 mb-4">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>