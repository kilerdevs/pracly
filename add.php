<?php
session_start();
// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
$user_id = $_SESSION['user_id'];
require 'config/database.php';
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    $message = "Wystąpił błąd połączenia z bazą danych. Spróbuj ponownie później.";
    $message_type = "error";
}

function typUsera($pdo, $userId, $ktory_chcemy) {
    $stmt = $pdo->prepare("SELECT account_type as type FROM users_data WHERE id = ?");
    $stmt->execute([$userId]);
    $typ = $stmt->fetchAll(PDO::FETCH_ASSOC)[0]["type"];
    if ($ktory_chcemy != 3) {
        // Tylko 1 lub 2
        if ($ktory_chcemy != $typ && $typ != 3) {
            header('Location: profile.php');
            exit();
        }
    } elseif ($typ != 3) {
        die("Nie masz uprawnień do wyświetlenia tej strony!");
        exit();
    }
}

typUsera($pdo, $user_id, 2);

function settingsLink($pdo, $settings_id) {
    $stmt = $pdo->prepare("SELECT * FROM settings WHERE id = ?");
    $stmt->execute([$settings_id]);
    $ustawienie = $stmt->fetchAll(PDO::FETCH_ASSOC)[0];
    if ($ustawienie["state"] === 0) {
        die("Z przyczyn technicznych " . $ustawienie["opis"] . " zostało chwilowo wyłączone. Za utrudnienia przepraszamy - zespół administracji Pracly.");
    }
}

settingsLink($pdo, 3);

// Check if user exists in users_data table
function checkUserExists($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT id FROM users_data WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch() !== false;
}

$stmt = $pdo->prepare("SELECT Count(id) as a FROM oferty WHERE user_id = ?");
$stmt->execute([$user_id]);
$ile_ofert = $stmt->fetchAll(PDO::FETCH_ASSOC)[0]["a"];

// Function to geocode address using Nominatim
function geocodeAddress($address) {
    $url = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($address);
    $context = stream_context_create([
        'http' => [
            'header' => "User-Agent: PraclyApp\r\n"
        ]
    ]);
    $response = file_get_contents($url, false, $context);
    $data = json_decode($response, true);
    if (!empty($data)) {
        return [
            'latitude' => $data[0]['lat'],
            'longitude' => $data[0]['lon']
        ];
    }
    return null;
}

// Obsługa formularza
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if user exists in users_data table
    if (!checkUserExists($pdo, $_SESSION['user_id'])) {
        header('Location: setup.php');
        exit();
    }

    // Sprawdzenie checkboxów
    if (!isset($_POST['data_confirmation']) || !isset($_POST['terms_acceptance'])) {
        $message = "Musisz zaakceptować wszystkie wymagane zgody.";
        $message_type = "error";
    } elseif ($ile_ofert > 4) {
        $message = "Błąd: nie możesz dodać więcej niż 5 ofert.";
        $message_type = "error";
    } elseif (!preg_match('/\bwarszawa\b/i', $_POST['adres'])) {
        $message = "Błąd: adres musi znajdować się w Warszawie.";
        $message_type = "error";
    } else {
        // Geocode the address
        $address = $_POST['adres'];
        $coords = geocodeAddress($address);

        if ($coords) {
            try {
                $sql = "INSERT INTO oferty (user_id, nazwa, opis, zarobek, adres, czas_pracy, latitude, longitude) 
                        VALUES (:user_id, :nazwa, :opis, :zarobek, :adres, :czas_pracy, :latitude, :longitude)";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':user_id' => $_SESSION['user_id'],
                    ':nazwa' => $_POST['nazwa'],
                    ':opis' => $_POST['opis'],
                    ':zarobek' => (int)$_POST['zarobek'],
                    ':adres' => $address,
                    ':czas_pracy' => $_POST['czas_pracy'],
                    ':latitude' => $coords['latitude'],
                    ':longitude' => $coords['longitude']
                ]);

                $message = "Oferta została dodana pomyślnie!";
                $message_type = "success";
            } catch (PDOException $e) {
                $message = "Błąd podczas dodawania oferty: " . $e->getMessage();
                $message_type = "error";
            }
        } else {
            $message = "Błąd: nie udało się zlokalizować podanego adresu.";
            $message_type = "error";
        }
    }
}

// Check user existence before displaying the form
$userExists = checkUserExists($pdo, $_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dodaj nową ofertę pracy</title>
    <link rel="icon" type="image/png" href="img/icons/pracly_p_transaprent.png">
    <!--[if IE]><link rel="SHORTCUT ICON" href="img/icons/pracly_p_transaprent.ico"/><![endif]-->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<?php include("navbar.php") ?>
    <div class="container mx-auto px-4 py-8 max-w-2xl">
        <h1 class="text-3xl font-bold mb-8 text-center text-gray-800">
            <i class="fas fa-plus-circle mr-2"></i>Dodaj nową ofertę pracy
        </h1>

        <?php if (isset($message)): ?>
            <div class="<?php echo $message_type === 'success' ? 'bg-green-100 border-green-500 text-green-700' : 'bg-red-100 border-red-500 text-red-700'; ?> border-l-4 p-4 mb-4" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="bg-white shadow-md rounded px-8 pt-6 pb-8 mb-4" id="jobForm">
            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="nazwa">
                    <i class="fas fa-briefcase mr-2"></i>Nazwa pracy
                </label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       id="nazwa" type="text" name="nazwa" required>
                <p class="text-gray-600 text-xs italic mt-1">Wprowadź pełną nazwę pracy</p>
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="opis">
                    <i class="fas fa-file-alt mr-2"></i>Opis pracy
                </label>
                <textarea class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                          id="opis" name="opis" rows="4" required></textarea>
                <p class="text-gray-600 text-xs italic mt-1">Opisz szczegółowo zakres obowiązków, wymagania i inne szczegóły pracy</p>
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="zarobek">
                    <i class="fas fa-money-bill-wave mr-2"></i>Wynagrodzenie (PLN)
                </label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       id="zarobek" type="number" name="zarobek" required>
                <p class="text-gray-600 text-xs italic mt-1">Podaj wynagrodzenie w złotówkach</p>
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="adres">
                    <i class="fas fa-map-marker-alt mr-2"></i>Adres miejsca pracy
                </label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       id="adres" type="text" name="adres" required>
                <p class="text-gray-600 text-xs italic mt-1">Wprowadź dokładny adres miejsca wykonywania pracy. <strong>Uwaga, akceptowane są tylko adresy w Warszawie!</strong></p>
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="czas_pracy">
                    <i class="fas fa-clock mr-2"></i>Czas pracy
                </label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       id="czas_pracy" type="text" name="czas_pracy" required>
                <p class="text-gray-600 text-xs italic mt-1">Np. "godzina", "kwadrans", "3h"</p>
            </div>

            <div class="mb-6">
                <div class="flex items-center mb-4">
                    <input id="data_confirmation" name="data_confirmation" type="checkbox" required
                           class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500">
                    <label for="data_confirmation" class="ml-2 text-sm font-medium text-gray-700">
                        Potwierdzam, że wszystkie wprowadzone przeze mnie dane są prawidłowe
                    </label>
                </div>
                <div class="flex items-center">
                    <input id="terms_acceptance" name="terms_acceptance" type="checkbox" required
                           class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500">
                    <label for="terms_acceptance" class="ml-2 text-sm font-medium text-gray-700">
                        Akceptuję regulamin
                        <a href="regulamin.html" class="text-blue-600 hover:underline" target="_blank">(zobacz regulamin)</a>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-between">
                <?php if ($userExists): ?>
                    <button class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" 
                            type="submit">
                        <i class="fas fa-save mr-2"></i>Dodaj ofertę
                    </button>
                <?php else: ?>
                    <div class="flex flex-col items-start">
                        <a class="bg-gray-400 text-white font-bold py-2 px-4 rounded focus:outline-none cursor-not-allowed opacity-50">
                            <i class="fas fa-user-plus mr-2"></i>Dodaj ofertę
                        </a>
                        <p class="text-red-600 text-sm mt-2">
                            Nie uzupełniłeś koniecznych danych! Zrób to, aby móc dodać ofertę.
                        </p>
                        <a href="setup.php" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                            <i class="fas fa-user-plus mr-2"></i>Uzupełnij dane
                        </a> 
                    </div>
                <?php endif; ?>
                <a href="profile.php" class="inline-block align-baseline font-bold text-sm text-blue-500 hover:text-blue-800">
                    <i class="fas fa-arrow-left mr-2"></i>Powrót
                </a>
            </div>
        </form>
    </div>
</body>
</html>