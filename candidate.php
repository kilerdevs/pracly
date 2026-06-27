<?php
session_start();

// Enhanced error handling function
function displayError($message, $redirect = null) {
    echo "<!DOCTYPE html>
<html lang='pl'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Błąd</title>
    <link rel='icon' type='image/png' href='img/icons/pracly_p_transaprent.png'>
    <!-- Tailwind CSS -->
    <script src='https://cdn.tailwindcss.com'></script>
    <!-- Font Awesome -->
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css'>
</head>
<body class='bg-gray-100 min-h-screen flex items-center justify-center'>
    
    <div class='w-full max-w-md'>
        <div class='bg-white shadow-xl rounded-lg overflow-hidden'>
            <div class='bg-red-500 p-4 flex items-center'>
                <i class='fas fa-exclamation-triangle text-white text-2xl mr-4'></i>
                <h2 class='text-white text-lg font-bold'>Wystąpił błąd</h2>
            </div>
            <div class='p-6'>
                <p class='text-gray-700 mb-6'>" . htmlspecialchars($message) . "</p>
                <div class='flex justify-center space-x-4'>";
    
    if ($redirect) {
        echo "<a href='" . htmlspecialchars($redirect) . "' class='bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 transition duration-300'>
                    Powrót
                </a>";
    } else {
        echo "<a href='javascript:history.back()' class='bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 transition duration-300'>
                    Wróć
                </a>";
    }
    
    echo "</div>
            </div>
        </div>
    </div>
</body>
</html>";
    exit();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
// Require database connection
require_once 'config/database.php';

// Handle status display
if (isset($_GET['status'])) {
    if ($_GET['status'] === "1") {
        displayError('Kandydat został odrzucony', 'offers.php');
    }
}

// Database connection with improved error handling
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    displayError("Błąd połączenia z bazą danych: " . $e->getMessage());
}




function settingsLink($pdo, $settings_id){
    $stmt = $pdo->prepare("SELECT * FROM settings WHERE id = ?");
    $stmt->execute([$settings_id]);
    $ustawienie = $stmt->fetchAll(PDO::FETCH_ASSOC)[0];
    if ($ustawienie["state"]===0){
        die("Z przyczyn technicznych " . $ustawienie["opis"] . " zostało chwilowo wyłączone. Za utrudnienia przepraszamy - zespół administracji Pracly.");
    }
}

settingsLink($pdo, 6);


// Handle candidate rejection if POST request is received
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reject') {
    try {
        $offer_id = intval($_POST['offer_id']);
        $user_id = intval($_SESSION['user_id']);

        // Prepare SQL to reset applied_id to 0, but only for offers belonging to the logged-in user
        $stmt = $pdo->prepare("
            UPDATE oferty 
            SET applied_id = 0 
            WHERE id = :offer_id AND user_id = :user_id
        ");
        
        $stmt->execute([
            'offer_id' => $offer_id,
            'user_id' => $user_id
        ]);
        
        // Check if any rows were actually updated
        if ($stmt->rowCount() > 0) {
            // Redirect with success message
            header("Location: candidate.php?status=1");
            exit();
        } else {
            displayError("Nie można odrzucić kandydata. Brak uprawnień.", 'offers.php');
        }
    } catch (PDOException $e) {
        displayError("Błąd podczas odrzucania kandydata: " . $e->getMessage(), 'offers.php');
    }
}

// Check if offer_id is provided
if (!isset($_GET['offer_id'])) {
    displayError('Nie podano identyfikatora oferty', 'offers.php');
}

$offer_id = intval($_GET['offer_id']);
$user_id = intval($_SESSION['user_id']);

try {
    // First, verify that the offer belongs to the logged-in user
    $stmt = $pdo->prepare("
        SELECT applied_id 
        FROM oferty 
        WHERE id = :offer_id AND user_id = :user_id
    ");
    
    $stmt->execute([
        'offer_id' => $offer_id,
        'user_id' => $user_id
    ]);
    
    // If no matching offer is found, deny access
    if ($stmt->rowCount() == 0) {
        displayError('Brak dostępu do tej oferty', 'offers.php');
    }

    // Fetch candidate details
    $stmt = $pdo->prepare("
        SELECT 
            ud.name, 
            ud.surname, 
            TIMESTAMPDIFF(YEAR, ud.birth_date, CURDATE()) AS age,
            ud.phone_number,
            u.email,
            ud.contact_type,
            o.id as offer_id
        FROM 
            oferty o
        JOIN 
            users_data ud ON o.applied_id = ud.id
        JOIN 
            users u ON u.id = ud.id
        WHERE 
            o.id = :offer_id AND o.user_id = :user_id
    ");
    
    $stmt->execute([
        'offer_id' => $offer_id,
        'user_id' => $user_id
    ]);
    
    $candidate = $stmt->fetch();
    
    if (!$candidate) {
        displayError('Nie znaleziono kandydata', 'offers.php');
    }
} catch (PDOException $e) {
    displayError("Błąd bazy danych: " . $e->getMessage(), 'offers.php');
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Szczegóły kandydata</title>
    <link rel='icon' type='image/png' href='img/icons/pracly_p_transaprent.png'>
<!--[if IE]><link rel='SHORTCUT ICON' href='img/icons/pracly_p_transaprent.ico'/><![endif]-->
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white shadow-md rounded-lg p-8 max-w-md w-full">
        <div class="text-center mb-6">
            <i class="fas fa-user-circle text-6xl text-blue-500 mb-4 mx-auto"></i>
            <h1 class="text-2xl font-bold text-gray-800">
                <?php echo htmlspecialchars($candidate['name'] . ' ' . $candidate['surname']); ?>
            </h1>
        </div>
        
        <div class="space-y-4">
            <div class="flex items-center">
                <i class="fas fa-user text-blue-500 mr-3"></i>
                <span class="font-semibold">Wiek:</span>
                <span class="ml-2"><?php echo htmlspecialchars($candidate['age']); ?></span>
            </div>
            
            <div class="flex items-center">
                <?php if ($candidate['contact_type'] == 2): ?>
                    <i class="fas fa-phone text-blue-500 mr-3"></i>
                    <span class="font-semibold">Telefon:</span>
                    <span class="ml-2"><?php echo htmlspecialchars($candidate['phone_number']); ?></span>
                <?php else: ?>
                    <i class="fas fa-envelope text-blue-500 mr-3"></i>
                    <span class="font-semibold">Email:</span>
                    <span class="ml-2"><?php echo htmlspecialchars($candidate['email']); ?></span>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="mt-6 flex justify-center space-x-4">
            <form method="POST" class="inline">
                <input type="hidden" name="offer_id" value="<?php echo htmlspecialchars($candidate['offer_id']); ?>">
                <input type="hidden" name="action" value="reject">
                <button type="submit" class="bg-red-500 text-white px-6 py-2 rounded-md hover:bg-red-600 transition duration-300">
                    <i class="fas fa-times-circle mr-2"></i>Odrzuć kandydata
                </button>
            </form>
        </div>
    </div>
</body>
</html>