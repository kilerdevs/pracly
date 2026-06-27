<?php
session_start();
require 'config/database.php';
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Błąd połączenia z bazą danych: " . $e->getMessage());
}


if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];



function typUsera($pdo, $userId, $ktory_chcemy) {
    $stmt = $pdo->prepare("SELECT account_type as type FROM users_data WHERE id = ?");
    $stmt->execute([$userId]);
    $typ = $stmt->fetchAll(PDO::FETCH_ASSOC)[0]["type"];
    if ($ktory_chcemy!=3){
        //tylko 1 lub 2
        if ($ktory_chcemy!=$typ and $typ!=3){
            header('Location: profile.php');
            exit();
        }
    }elseif($typ!=3){
        die("Nie masz uprawnień do wyświetlenia tej strony!");
        exit();
    }
}

typUsera($pdo,$user_id,2);

if (isset($_POST['delete']) && isset($_POST['offer_id'])) {
    $offer_id = $_POST['offer_id'];
    
    $stmt = $pdo->prepare("DELETE FROM oferty WHERE id = ? AND user_id = ?");
    $stmt->execute([$offer_id, $user_id]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['message'] = "Oferta została pomyślnie usunięta";
    } else {
        $_SESSION['error'] = "Nie masz uprawnień do usunięcia tej oferty";
    }
    
    header('Location: offers.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM oferty WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moje Oferty</title>
    <link rel='icon' type='image/png' href='img/icons/pracly_p_transaprent.png'>
<!--[if IE]><link rel='SHORTCUT ICON' href='img/icons/pracly_p_transaprent.ico'/><![endif]-->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include("navbar.php")?>
    <div class="container mx-auto px-4 py-8 max-w-full">
        <h1 class="text-2xl sm:text-3xl font-bold mb-6 text-gray-800">Moje Oferty</h1>
        
        <?php if (isset($_SESSION['message'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline">
                    <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                    ?>
                </span>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline">
                    <?php 
                    echo $_SESSION['error']; 
                    unset($_SESSION['error']);
                    ?>
                </span>
            </div>
        <?php endif; ?>

        <div class="bg-white shadow-md rounded-lg overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden sm:table-cell">
                            <i class="fas fa-tag mr-2"></i>Nazwa
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                            <i class="fas fa-money-bill mr-2"></i>Zarobek
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">
                            <i class="fas fa-map-marker-alt mr-2"></i>Adres
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">
                            <i class="fas fa-clock mr-2"></i>Czas Pracy
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                            <i class="fas fa-calendar mr-2"></i>Data utworzenia
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <i class="fas fa-cog mr-2"></i>Akcje
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($offers as $offer): ?>
                        <tr class="hover:bg-gray-50 flex flex-col sm:table-row">
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900 sm:table-cell" data-label="Nazwa">
                                <?php echo htmlspecialchars($offer['nazwa']); ?>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900 md:table-cell" data-label="Zarobek">
                                <?php echo htmlspecialchars($offer['zarobek']); ?> zł
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900 lg:table-cell" data-label="Adres">
                                <?php echo htmlspecialchars($offer['adres']); ?>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900 lg:table-cell" data-label="Czas pracy">
                                <?php echo htmlspecialchars($offer['czas_pracy']); ?>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900 md:table-cell" data-label="Utworzono">
                                <?php echo htmlspecialchars($offer['created_at']); ?>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm font-medium" data-label="Akcje">
                                <?php if ($offer['user_id'] == $user_id): ?>
                                    <div class="action-buttons">
                                    <a href="candidate.php?offer_id=<?php echo $offer['id']; ?>" 
                                           class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                            <i class="fas fa-user-circle mr-2"></i>Zgłoszenia
                                        </a>
                                        <a href="edit.php?id=<?php echo $offer['id']; ?>" 
                                           class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                            <i class="fas fa-edit mr-2"></i>Edytuj
                                        </a>
                                        <form method="POST" class="inline-block" onsubmit="return confirm('Czy na pewno chcesz usunąć tę ofertę?');">
                                            <input type="hidden" name="offer_id" value="<?php echo $offer['id']; ?>">
                                            <button type="submit" name="delete" 
                                                    class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                                                <i class="fas fa-trash-alt mr-2"></i>Usuń
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <style>
        @media screen and (max-width: 640px) {
            .bg-white {
                overflow-x: auto;
            }
            
            table {
                display: block;
            }
            
            thead {
                display: none;
            }
            
            tbody {
                display: block;
            }
            
            tr {
                display: block;
                margin-bottom: 1rem;
                border: 1px solid #ddd;
                padding: 0.5rem;
            }
            
            td {
                display: grid;
                grid-template-columns: 1fr 2fr;
                align-items: center;
                padding: 0.5rem;
                border-bottom: 1px solid #eee;
            }
            
            td:last-child {
                grid-template-columns: 1fr;
                text-align: center;
                border-bottom: none;
            }
            
            td::before {
                content: attr(data-label);
                font-weight: bold;
                margin-right: 0.5rem;
                text-align: left;
            }
            
            td:last-child::before {
                content: '';
            }

            .action-buttons {
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
                align-items: center;
            }
        }
    </style>
</body>
</html>