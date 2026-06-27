<?php
session_start();
require '../config/database.php';
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Sprawdzenie uwierzytelnienia
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Błąd połączenia z bazą danych: " . $e->getMessage());
}

// Funkcja sprawdzania typu użytkownika
function typUsera($pdo, $userId, $ktory_chcemy) {
    $stmt = $pdo->prepare("SELECT account_type as type FROM users_data WHERE id = ?");
    $stmt->execute([$userId]);
    $typ = $stmt->fetchAll(PDO::FETCH_ASSOC)[0]["type"];
    
    if ($ktory_chcemy != 3) {
        // Tylko dla typów 1 lub 2
        if ($ktory_chcemy != $typ && $typ != 3) {
            header('Location: ../profile.php');
            exit();
        }
    } elseif ($typ != 3) {
        die("Nie masz uprawnień do wyświetlenia tej strony!");
        exit();
    }
}


// Sprawdzenie, czy użytkownik jest administratorem
typUsera($pdo, $_SESSION['user_id'], 3);

// Pobranie imienia administratora
$stmt = $pdo->prepare("SELECT name, surname FROM users_data WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$adminInfo = $stmt->fetch(PDO::FETCH_ASSOC);


//statystyki dla zwiększenia długości penisa

function getDatabaseSize($pdo, $databaseName) {
    $query = "
        SELECT 
            table_schema AS `Database`, 
            SUM(data_length + index_length) / 1024 / 1024 AS `Size_MB`
        FROM 
            information_schema.tables
        WHERE 
            table_schema = :databaseName
        GROUP BY 
            table_schema;
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute(['databaseName' => $databaseName]);

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        return round($result['Size_MB'], 2) . ' MB';
    } else {
        return 'Database not found or no data available.';
    }
}

function getTotalRowCount($pdo, $databaseName) {
    $query = "
        SELECT 
            SUM(TABLE_ROWS) AS total_rows
        FROM 
            information_schema.tables
        WHERE 
            table_schema = :databaseName;
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute(['databaseName' => $databaseName]);

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        return $result['total_rows'] ?? 0;
    } else {
        return 0;
    }
}

$stmt = $pdo->prepare("SELECT Count(id) as a FROM users");
$stmt->execute();
$liczba_uzytkownikow = $stmt->fetch(PDO::FETCH_ASSOC)["a"];

$stmt = $pdo->prepare("SELECT Count(id) as a FROM users WHERE email_verified = 1");
$stmt->execute();
$liczba_potwierdzen_email = $stmt->fetch(PDO::FETCH_ASSOC)["a"];

$stmt = $pdo->prepare("SELECT Count(id) as a FROM users_data");
$stmt->execute();
$liczba_podania_danych = $stmt->fetch(PDO::FETCH_ASSOC)["a"];

$stmt = $pdo->prepare("SELECT Count(id) as a FROM reports");
$stmt->execute();
$liczba_zgloszen = $stmt->fetch(PDO::FETCH_ASSOC)["a"];

$stmt = $pdo->prepare("SELECT Count(id) as a FROM oferty");
$stmt->execute();
$liczba_ofert = $stmt->fetch(PDO::FETCH_ASSOC)["a"];

$procent_potwierdzonych_email = $liczba_potwierdzen_email/$liczba_uzytkownikow*100;
$procent_podanych_danych = $liczba_podania_danych/$liczba_uzytkownikow*100;
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administratora</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen">
<?php include("../navbar.php")?>
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white shadow-md rounded-lg p-6">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold">
                    <i class="fas fa-user-shield mr-2"></i>Panel Administratora
                </h1>
                <div class="text-right">
                    <p class="text-gray-600">Witaj, <?php echo htmlspecialchars($adminInfo['name'] . ' ' . $adminInfo['surname']); ?></p>
                    <a href="../logout.php" class="text-red-500 hover:text-red-700 transition duration-300">
                        <i class="fas fa-sign-out-alt mr-1"></i>Wyloguj
                    </a><br>
                    <a href="../profile.php" class="text-blue-500 hover:underline">
                        <i class="fas fa-arrow-left mr-2"></i>Powrót
                    </a>
                </div>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="bg-blue-100 hover:bg-blue-200 transition duration-300 rounded-lg p-6 shadow-md">
                    <a href="accounts.php" class="block">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-xl font-semibold text-blue-800">Zarządzanie Kontami</h2>
                                <p class="text-blue-600">Wyszukaj i zarządzaj kontami użytkowników</p>
                            </div>
                            <i class="fas fa-users text-3xl text-blue-700"></i>
                        </div>
                    </a>
                </div>

                <!-- <div class="bg-green-100 hover:bg-green-200 transition duration-300 rounded-lg p-6 shadow-md">
                    <a href="offers.php" class="block">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-xl font-semibold text-green-800">Oferty Pracy</h2>
                                <p class="text-green-600">Zarządzaj i przeglądaj ogłoszenia</p>
                            </div>
                            <i class="fas fa-briefcase text-3xl text-green-700"></i>
                        </div>
                    </a>
                </div> -->

                <div class="bg-purple-100 hover:bg-purple-200 transition duration-300 rounded-lg p-6 shadow-md">
                    <a href="reports.php" class="block">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-xl font-semibold text-purple-800">Zgłoszenia Użytkowników</h2>
                                <p class="text-purple-600">Przeglądaj i zarządzaj zgłoszeniami</p>
                            </div>
                            <i class="fas fa-flag text-3xl text-purple-700"></i>
                        </div>
                    </a>
                </div>

                

                <!-- <div class="bg-yellow-100 hover:bg-yellow-200 transition duration-300 rounded-lg p-6 shadow-md">
                    <a href="analytics.php" class="block">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-xl font-semibold text-yellow-800">Analityka Strony</h2>
                                <p class="text-yellow-600">Przeglądaj statystyki platformy</p>
                            </div>
                            <i class="fas fa-chart-bar text-3xl text-yellow-700"></i>
                        </div>
                    </a>
                </div> -->

                <div class="bg-indigo-100 hover:bg-indigo-200 transition duration-300 rounded-lg p-6 shadow-md">
                    <a href="settings.php" class="block">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-xl font-semibold text-indigo-800">Ustawienia Systemu</h2>
                                <p class="text-indigo-600">Konfiguruj ustawienia platformy</p>
                            </div>
                            <i class="fas fa-cogs text-3xl text-indigo-700"></i>
                        </div>
                    </a>
                </div>
                <div class="bg-red-100 hover:bg-red-200 transition duration-300 rounded-lg p-6 shadow-md">
                    <a href="mapa.html" class="block">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-xl font-semibold text-red-800">Mapa systemu</h2>
                                <p class="text-red-600">Pokaż mapę systemu</p>
                            </div>
                            <i class="fa-solid fa-map text-3xl text-red-700"></i>
                        </div>
                    </a>
                </div>
            </div>
            
        </div>
        <div class="bg-white shadow-md rounded-lg p-6 mt-6">
        <h1 class="text-2xl font-bold">Statystyki</h1>
        <br>
        <p class="text-black-600"><?php echo htmlspecialchars("Liczba użytkowników: " . $liczba_uzytkownikow);  ?></p>
        <p class="text-black-600"><?php echo htmlspecialchars("Liczba ofert: " . $liczba_ofert);  ?></p>
        <p class="text-black-600"><?php echo htmlspecialchars("Liczba zgłoszeń: " . $liczba_zgloszen);  ?></p>
        <p class="text-black-600"><?php echo htmlspecialchars("Odsetek użytkowników, którzy potwierdzili email: " . $procent_potwierdzonych_email . "%");  ?></p>
        <p class="text-black-600"><?php echo htmlspecialchars("Odsetek użytkowników, którzy podali swoje dane: " . $procent_podanych_danych . "%");  ?></p>
        <p class="text-black-600"><?php echo htmlspecialchars("Rozmiar bazy danych: " . getDatabaseSize($pdo,"host425611_users"));  ?></p>
        <p class="text-black-600"><?php echo htmlspecialchars("Suma liczby wierszy w bazie danych: " . getTotalRowCount($pdo,"host425611_users"));  ?></p>
        </div>
        
    </div>
</body>
</html>