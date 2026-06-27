<?php
session_start();
// ini_set('display_errors', '1');
// ini_set('display_startup_errors', '1');
// error_reporting(E_ALL);

require 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Błąd połączenia z bazą danych: " . $e->getMessage());
}

function checkUserExists($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT id FROM users_data WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch() !== false;
}

function calculateAge($birthDate) {
    $birth = new DateTime($birthDate);
    $today = new DateTime();
    $age = $birth->diff($today);
    return $age->y;
}

function generateUniqueVerificationCode($pdo) {
    do {
        $code = bin2hex(random_bytes(16)); // Generates a 32-character random string
        // Check if code already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users_data WHERE verification_code = ?");
        $stmt->execute([$code]);
        $exists = (bool)$stmt->fetchColumn();
    } while ($exists);
    
    return $code;
}

if (checkUserExists($pdo, $_SESSION['user_id'])) {
    header('Location: add.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = htmlspecialchars(trim($_POST['name']));
    $surname = htmlspecialchars(trim($_POST['surname']));
    $birth_date = $_POST['birth_date'];
    $phone_number = htmlspecialchars(trim($_POST['phone_number']));
    $contact_type = (int)$_POST['contact_type'];
    $account_type = (int)$_POST['account_type'];
    $data_confirmation = isset($_POST['data_confirmation']) ? true : false;
    $user_id = $_SESSION['user_id'];

    $errors = [];

    if (empty($name) || empty($surname) || empty($birth_date) || empty($phone_number)) {
        $errors[] = "Wszystkie pola są wymagane.";
    }elseif (!preg_match('/^\+?\d{9,15}$/', $phone_number)) {
        $errors[] = "Błąd: nieprawidłowy numer telefonu. Wprowadź poprawny numer, np. +48123456789.";
    }elseif (!in_array($contact_type, [1, 2])) {
        $errors[] = "Błąd: musisz wybrać preferowaną formę kontaktu";
    }elseif (!in_array($account_type, [1, 2])) {
        $errors[] = "Błąd: musisz wybrać typ konta.";
    }elseif (!$data_confirmation) {
        $errors[] = "Błąd: musisz potwierdzić prawidłowość wprowadzonych danych.";
    }elseif ($account_type === 2 && calculateAge($birth_date) < 18) {
        $errors[] = "Błąd: opcja 'Szukam pracownika' jest dostępna tylko dla osób powyżej 18 roku życia.";
    }

    if (empty($errors)) {
        $age = calculateAge($birth_date);
        $verification_status = 0;
        $verification_code = null;
        
        if ($age < 13) {
            $verification_status = 1;
            $verification_code = generateUniqueVerificationCode($pdo);
        }

        $stmt = $pdo->prepare("INSERT INTO users_data (id, name, surname, birth_date, phone_number, contact_type, account_type, verification_status, verification_code) VALUES (:id, :name, :surname, :birth_date, :phone_number, :contact_type, :account_type, :verification_status, :verification_code)");
        $stmt->execute([
            'id' => $user_id,
            'name' => $name,
            'surname' => $surname,
            'birth_date' => $birth_date,
            'phone_number' => $phone_number,
            'contact_type' => $contact_type,
            'account_type' => $account_type,
            'verification_status' => $verification_status,
            'verification_code' => $verification_code
        ]);

        if ($age < 13) {
            header('Location: parent_email.php?id=' . $user_id);
        } else {
            header('Location: add.php');
        }
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup danych</title>
    <link rel="icon" type="image/png" href="img/icons/pracly_p_transaprent.png">
    <!--[if IE]><link rel="SHORTCUT ICON" href="img/icons/pracly_p_transaprent.ico"/><![endif]-->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white shadow-md rounded-lg p-8 w-full max-w-md">
        <h1 class="text-2xl font-bold mb-6 text-center text-gray-700">Uzupełnij swoje dane</h1>
        
        <?php if (!empty($errors)): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4">
            <div>
                <label for="name" class="block text-gray-600 font-medium">
                    <i class="fas fa-user mr-2"></i>Imię:
                </label>
                <input type="text" id="name" name="name" required class="w-full mt-2 p-2 pl-8 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="surname" class="block text-gray-600 font-medium">
                    <i class="fas fa-user mr-2"></i>Nazwisko:
                </label>
                <input type="text" id="surname" name="surname" required class="w-full mt-2 p-2 pl-8 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="birth_date" class="block text-gray-600 font-medium">
                    <i class="fas fa-calendar-alt mr-2"></i>Data urodzenia:
                </label>
                <input type="date" id="birth_date" name="birth_date" required class="w-full mt-2 p-2 pl-8 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="phone_number" class="block text-gray-600 font-medium">
                    <i class="fas fa-phone mr-2"></i>Numer telefonu:
                </label>
                <input type="text" id="phone_number" name="phone_number" required class="w-full mt-2 p-2 pl-8 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="space-y-2">
                <label class="block text-gray-600 font-medium">
                    <i class="fas fa-envelope mr-2"></i>Preferowana forma kontaktu:
                </label>
                <div class="space-y-2">
                    <div class="flex items-center">
                        <input type="radio" id="contact_email" name="contact_type" value="1" required class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300">
                        <label for="contact_email" class="ml-2 text-sm font-medium text-gray-700">
                            <i class="fas fa-envelope mr-1"></i>Email
                        </label>
                    </div>
                    <div class="flex items-center">
                        <input type="radio" id="contact_phone" name="contact_type" value="2" required class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300">
                        <label for="contact_phone" class="ml-2 text-sm font-medium text-gray-700">
                            <i class="fas fa-phone mr-1"></i>Telefon
                        </label>
                    </div>
                </div>
            </div>

            <div class="space-y-2">
                <label class="block text-gray-600 font-medium">
                    <i class="fas fa-briefcase mr-2"></i>Czego szukasz:
                </label>
                <div class="space-y-2">
                    <div class="flex items-center">
                        <input type="radio" id="account_employee" name="account_type" value="1" required class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300">
                        <label for="account_employee" class="ml-2 text-sm font-medium text-gray-700">
                            <i class="fas fa-search mr-1"></i>Szukam pracy
                        </label>
                    </div>
                    <div class="flex items-center">
                        <input type="radio" id="account_employer" name="account_type" value="2" required class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300">
                        <label for="account_employer" class="ml-2 text-sm font-medium text-gray-700">
                            <i class="fas fa-user-tie mr-1"></i>Szukam pracownika
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex items-center">
                <input type="checkbox" id="data_confirmation" name="data_confirmation" required class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500">
                <label for="data_confirmation" class="ml-2 text-sm font-medium text-gray-700">
                    Potwierdzam, że sprawdziłem czy wszystkie wprowadzone przeze mnie dane są prawidłowe.
                </label>
            </div>

            <button type="submit" class="w-full bg-blue-500 text-white py-2 rounded-md hover:bg-blue-600 transition">
                <i class="fas fa-save mr-2"></i>Zapisz dane
            </button>
        </form>
    </div>
</body>
</html>