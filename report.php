<?php
session_start();
require 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Błąd połączenia z bazą danych: " . $e->getMessage());
} 

// Validate and sanitize offer ID
$offer_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$offer_id) {
    die('Nieprawidłowy identyfikator oferty');
}

// Fetch offer details to ensure it exists
try {
    $stmt = $pdo->prepare("SELECT * FROM oferty WHERE id = ?");
    $stmt->execute([$offer_id]);
    $offer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$offer) {
        die('Nie znaleziono oferty');
    }
} catch (PDOException $e) {
    error_log('Błąd bazy danych: ' . $e->getMessage());
    die('Wystąpił błąd');
}

// Handle form submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate reason
    $powod = filter_input(INPUT_POST, 'powod', FILTER_VALIDATE_INT, [
        'options' => [
            'min_range' => 0, 
            'max_range' => 9
        ]
    ]);

    // Validate description
    $opis = trim(filter_input(INPUT_POST, 'opis', FILTER_SANITIZE_STRING));

    if ($powod === false || $opis === false || empty($opis)) {
        $error = 'Nieprawidłowe dane zgłoszenia';
    } else {
        try {
            // Prepare and execute insert
            $stmt = $pdo->prepare("INSERT INTO reports (user_id, offer_id, powod, opis) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $_SESSION['user_id'], 
                $offer_id, 
                $powod, 
                $opis
            ]);

            // Redirect with success message
            header('Location: view.php?id=' . $offer_id . '&report_success=1');
            exit();
        } catch (PDOException $e) {
            error_log('Błąd bazy danych: ' . $e->getMessage());
            $error = 'Wystąpił błąd podczas składania zgłoszenia';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zgłoś ofertę</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
        <h1 class="text-2xl font-bold mb-6 text-center">
            <i class="fas fa-flag text-red-500 mr-2"></i>Zgłoś ofertę
        </h1>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4">
            <div>
                <label for="powod" class="block text-gray-700 font-bold mb-2">Powód zgłoszenia</label>
                <select name="powod" id="powod" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Wybierz powód zgłoszenia</option>
                    <option value="1">Nieprawdziwe informacje</option>
                    <option value="2">Oszustwo lub próba wyłudzenia</option>
                    <option value="3">Treści nieodpowiednie</option>
                    <option value="4">Nieaktualne informacje</option>
                    <option value="5">Spam lub reklama</option>
                    <option value="6">Łamanie regulaminu</option>
                    <option value="7">Treści niezgodne z prawem</option>
                    <option value="8">Naruszenie praw autorskich</option>
                    <option value="9">Brak wystarczających informacji</option>
                    <option value="0">Inne</option>
                </select>
            </div>

            <div>
                <label for="opis" class="block text-gray-700 font-bold mb-2">Opis problemu</label>
                <textarea 
                    name="opis" 
                    id="opis" 
                    rows="4" 
                    required 
                    class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    placeholder="Opisz szczegółowo problem z ofertą"
                ></textarea>
            </div>

            <div>
                <button 
                    type="submit" 
                    class="w-full bg-red-500 text-white py-2 rounded-lg hover:bg-red-600 transition duration-300"
                >
                    <i class="fas fa-paper-plane mr-2"></i>Wyślij zgłoszenie
                </button>
            </div>
        </form>
    </div>
</body>
</html>