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
    <script src='https://cdn.tailwindcss.com'></script>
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

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Require database connection
require_once '../config/database.php';

// Database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    displayError("Błąd połączenia z bazą danych: " . $e->getMessage());
}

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

// Handle report actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action']) && isset($_POST['report_id'])) {
            $report_id = intval($_POST['report_id']);
            
            // Fetch report details first to get offer_id
            $stmt = $pdo->prepare("SELECT offer_id FROM reports WHERE id = :report_id");
            $stmt->execute(['report_id' => $report_id]);
            $report = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$report) {
                displayError('Nie znaleziono raportu', 'reports.php');
            }
            
            switch ($_POST['action']) {
                case 'delete_report':
                    // Delete only the report
                    $stmt = $pdo->prepare("DELETE FROM reports WHERE id = :report_id");
                    $stmt->execute(['report_id' => $report_id]);
                    header("Location: reports.php?success=1");
                    exit();
                
                case 'delete_report_and_offer':
                    // Start a transaction to ensure data integrity
                    $pdo->beginTransaction();
                    
                    // Delete the report
                    $stmt = $pdo->prepare("DELETE FROM reports WHERE id = :report_id");
                    $stmt->execute(['report_id' => $report_id]);
                    
                    // Delete the associated offer
                    $stmt = $pdo->prepare("DELETE FROM oferty WHERE id = :offer_id");
                    $stmt->execute(['offer_id' => $report['offer_id']]);
                    
                    // Commit the transaction
                    $pdo->commit();
                    
                    header("Location: reports.php?success=2");
                    exit();
                
                default:
                    displayError('Nieprawidłowa akcja', 'reports.php');
            }
        }
    } catch (PDOException $e) {
        // Rollback the transaction in case of error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        displayError("Błąd podczas przetwarzania raportu: " . $e->getMessage(), 'reports.php');
    }
}

// Fetch reports with offer details
try {
    $stmt = $pdo->prepare("
        SELECT 
            r.id AS report_id, 
            r.powod AS reason, 
            r.opis AS report_description,
            r.created_at, 
            o.nazwa AS offer_title, 
            o.opis AS offer_description,
            i.name AS reporter_name,
            i.surname AS reporter_surname,
            u.email AS reporter_email
        FROM 
            reports r
        JOIN 
            oferty o ON r.offer_id = o.id
        JOIN 
            users u ON r.user_id = u.id
        JOIN
            users_data i ON r.user_id = i.id
        ORDER BY 
            r.created_at DESC
    ");
    $stmt->execute();
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    displayError("Błąd podczas pobierania raportów: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zgłoszenia</title>
    <link rel='icon' type='image/png' href='img/icons/pracly_p_transaprent.png'>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen">
<?php include("../navbar.php")?>
    
    <div class="container mx-auto px-4 py-8">
        <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <?php 
                    if ($_GET['success'] == 1) echo "Raport został usunięty.";
                    if ($_GET['success'] == 2) echo "Raport i powiązana oferta zostały usunięte.";
                ?>
            </div>
        <?php endif; ?>

        <h1 class="text-3xl font-bold text-gray-800 mb-6">Zgłoszenia</h1>
        <a href="index.php" class="text-blue-500 hover:underline"><i class="fas fa-arrow-left mr-2"></i>Powrót</a><br>
        <?php if (empty($reports)): ?>
            <div class="bg-white shadow-md rounded-lg p-6 text-center">
                <i class="fas fa-inbox text-4xl text-gray-400 mb-4"></i>
                <p class="text-gray-600">Brak aktywnych zgłoszeń</p>
            </div>
        <?php else: ?>
            <div class="grid gap-6">
                <?php foreach ($reports as $report): ?>
                    <div class="bg-white shadow-md rounded-lg p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h2 class="text-xl font-semibold text-gray-800">
                                    <i class="fas fa-flag text-red-500 mr-2"></i>
                                    Oferta: <?php echo htmlspecialchars($report['offer_title']); ?>
                                </h2>
                                <p class="text-gray-600 text-sm">
                                    Zgłoszony: <?php echo date('d.m.Y H:i', strtotime($report['created_at'])); ?>
                                </p>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h3 class="font-semibold text-gray-700 mb-2">Powód zgłoszenia:</h3>
                            <p class="text-gray-600">
                                <?php 
                                // Map numeric reason to descriptive text
                                $reasons = [
                                    1 => 'Nieprawdziwe informacje',
                                    2 => 'Oszustwo lub próba wyłudzenia',
                                    3 => 'Treści nieodpowiednie',
                                    4 => 'Nieaktualne informacje',
                                    5 => 'Spam lub reklama',
                                    6 => 'Łamanie regulaminu',
                                    7 => 'Treści niezgodne z prawem',
                                    8 => 'Naruszenie praw autorskich',
                                    9 => 'Brak wystarczających informacji',
                                    0 => 'Inne',
                                ];
                                echo htmlspecialchars($reasons[$report['reason']] ?? 'Nieznany powód'); 
                                ?>
                            </p>
                        </div>

                        <div class="mb-4">
                            <h3 class="font-semibold text-gray-700 mb-2">Opis zgłoszenia:</h3>
                            <p class="text-gray-600"><?php echo htmlspecialchars($report['report_description']); ?></p>
                        </div>

                        <div class="mb-4">
                            <h3 class="font-semibold text-gray-700 mb-2">Szczegóły oferty:</h3>
                            <p class="text-gray-600"><?php echo htmlspecialchars($report['offer_description']); ?></p>
                        </div>

                        <div class="mb-4">
                            <h3 class="font-semibold text-gray-700 mb-2">Zgłaszający:</h3>
                            <p class="text-gray-600">
                                <i class="fas fa-user mr-2"></i><?php echo htmlspecialchars($report['reporter_name']) . " " . htmlspecialchars($report['reporter_surname']); ?>
                                <br>
                                <i class="fas fa-envelope mr-2"></i><?php echo htmlspecialchars($report['reporter_email']); ?>
                            </p>
                        </div>

                        <div class="flex space-x-4">
                            <form method="POST" class="inline-block">
                                <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                                <input type="hidden" name="action" value="delete_report">
                                <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 transition duration-300">
                                    <i class="fas fa-trash-alt mr-2"></i>Usuń tylko zgłoszenie
                                </button>
                            </form>

                            <form method="POST" class="inline-block">
                                <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                                <input type="hidden" name="action" value="delete_report_and_offer">
                                <button type="submit" class="bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600 transition duration-300">
                                    <i class="fas fa-times-circle mr-2"></i>Usuń zgłoszenie i ofertę
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
    </div>
</body>
</html>