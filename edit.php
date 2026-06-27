<?php
session_start();
require 'config/database.php';
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Database connection error: " . $e->getMessage());
}

$message = '';
$error = '';

// Check if the offer ID is provided
if (!isset($_GET['id'])) {
    header("Location: profile.php");
    exit();
}

$offerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$userId = $_SESSION['user_id'];

// Fetch the offer and check if it belongs to the logged-in user
try {
    $stmt = $pdo->prepare("SELECT * FROM oferty WHERE id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $offerId, 'user_id' => $userId]);
    $offer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$offer) {
        header("Location: profile.php");
        exit();
    }
} catch (PDOException $e) {
    die("Error fetching offer: " . $e->getMessage());
}

// Function to geocode an address using OpenStreetMap Nominatim API
function geocodeAddress($address) {
    $url = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($address);
    $options = [
        "http" => [
            "header" => "User-Agent: PraclyApp/1.0\r\n"
        ]
    ];
    $context = stream_context_create($options);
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input data
    $nazwa = trim($_POST['nazwa'] ?? '');
    $opis = trim($_POST['opis'] ?? '');
    $zarobek = filter_input(INPUT_POST, 'zarobek', FILTER_VALIDATE_FLOAT);
    $adres = trim($_POST['adres'] ?? '');
    $czas_pracy = trim($_POST['czas_pracy'] ?? '');

    // Check if the address is in Warsaw (case insensitive)
    if (!preg_match('/warszawa/i', $adres)) {
        $error = "Oferta musi być w Warszawie";
    } elseif ($zarobek === false) {
        $error = "Zarobek musi być poprawną liczbą.";
    } elseif (empty($nazwa) || empty($opis) || empty($adres) || empty($czas_pracy)) {
        $error = "Wszystkie pola są wymagane.";
    } else {
        // Geocode the address
        $geocoded = geocodeAddress($adres);
        if (!$geocoded) {
            $error = "Nie udało się zlokalizować adresu. Sprawdź poprawność adresu.";
        } else {
            try {
                // Update the offer with geocoded coordinates
                $stmt = $pdo->prepare("
                    UPDATE oferty 
                    SET nazwa = :nazwa, 
                        opis = :opis, 
                        zarobek = :zarobek, 
                        adres = :adres, 
                        czas_pracy = :czas_pracy,
                        latitude = :latitude,
                        longitude = :longitude
                    WHERE id = :id AND user_id = :user_id
                ");

                $result = $stmt->execute([
                    'nazwa' => $nazwa,
                    'opis' => $opis,
                    'zarobek' => $zarobek,
                    'adres' => $adres,
                    'czas_pracy' => $czas_pracy,
                    'latitude' => $geocoded['latitude'],
                    'longitude' => $geocoded['longitude'],
                    'id' => $offerId,
                    'user_id' => $userId
                ]);

                if ($result) {
                    $message = "Oferta została zaktualizowana pomyślnie!";
                    // Refresh the offer data
                    $stmt = $pdo->prepare("SELECT * FROM oferty WHERE id = :id AND user_id = :user_id");
                    $stmt->execute(['id' => $offerId, 'user_id' => $userId]);
                    $offer = $stmt->fetch(PDO::FETCH_ASSOC);
                }
            } catch (PDOException $e) {
                $error = "Błąd podczas aktualizacji oferty: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edycja oferty</title>
    <link rel='icon' type='image/png' href='img/icons/pracly_p_transaprent.png'>
    <!--[if IE]><link rel='SHORTCUT ICON' href='img/icons/pracly_p_transaprent.ico'/><![endif]-->
    <script src="https://kit.fontawesome.com/your-kit-code.js" crossorigin="anonymous"></script>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<?php include("navbar.php")?>
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto bg-white rounded-lg shadow-md p-6">
            <h1 class="text-2xl font-bold mb-6 text-center">Edycja oferty</h1>

            <?php if ($message): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div>
                    <label for="nazwa" class="block text-gray-700 font-bold mb-2">
                        <i class="fas fa-tag mr-2"></i>Nazwa
                    </label>
                    <input type="text" id="nazwa" name="nazwa" value="<?php echo htmlspecialchars($offer['nazwa']); ?>" 
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500" required>
                </div>

                <div>
                    <label for="opis" class="block text-gray-700 font-bold mb-2">
                        <i class="fas fa-align-left mr-2"></i>Opis
                    </label>
                    <textarea id="opis" name="opis" rows="4" 
                              class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500" required><?php echo htmlspecialchars($offer['opis']); ?></textarea>
                </div>

                <div>
                    <label for="zarobek" class="block text-gray-700 font-bold mb-2">
                        <i class="fas fa-money-bill-wave mr-2"></i>Zarobek
                    </label>
                    <input type="number" step="0.01" id="zarobek" name="zarobek" value="<?php echo htmlspecialchars($offer['zarobek']); ?>" 
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500" required>
                </div>

                <div>
                    <label for="adres" class="block text-gray-700 font-bold mb-2">
                        <i class="fas fa-map-marker-alt mr-2"></i>Adres
                    </label>
                    <input type="text" id="adres" name="adres" value="<?php echo htmlspecialchars($offer['adres']); ?>" 
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500" required>
                </div>

                <div>
                    <label for="czas_pracy" class="block text-gray-700 font-bold mb-2">
                        <i class="fas fa-clock mr-2"></i>Czas pracy
                    </label>
                    <input type="text" id="czas_pracy" name="czas_pracy" value="<?php echo htmlspecialchars($offer['czas_pracy']); ?>" 
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500" required>
                </div>

                <div class="flex justify-between mt-6">
                    <a href="offers.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>Powrót
                    </a>
                    <button type="submit" class="bg-blue-500 text-white px-6 py-2 rounded-lg hover:bg-blue-600 transition-colors">
                        <i class="fas fa-save mr-2"></i>Zapisz zmiany
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>