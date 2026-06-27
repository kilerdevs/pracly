<?php
session_start();
require '../config/database.php';

// Authentication Check
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// User Type Checking Function
function typUsera($pdo, $userId, $ktory_chcemy) {
    $stmt = $pdo->prepare("SELECT account_type as type FROM users_data WHERE id = ?");
    $stmt->execute([$userId]);
    $typ = $stmt->fetchAll(PDO::FETCH_ASSOC)[0]["type"];
    
    if ($ktory_chcemy != 3) {
        // Only for types 1 or 2
        if ($ktory_chcemy != $typ && $typ != 3) {
            header('Location: profile.php');
            exit();
        }
    } elseif ($typ != 3) {
        die("You do not have permission to access this page!");
        exit();
    }
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Database connection error: " . $e->getMessage());
}

// Ensure user is admin
typUsera($pdo, $_SESSION['user_id'], 3);

// Search and delete account logic
$searchError = '';
$searchResults = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['search'])) {
        // Search accounts
        $searchTerm = '%' . $_POST['search_term'] . '%';
        
        $stmt = $pdo->prepare("
            SELECT u.id, u.username, u.email, ud.name, ud.surname, ud.account_type 
            FROM users u
            JOIN users_data ud ON u.id = ud.id
            WHERE u.username LIKE ? OR u.email LIKE ? OR ud.name LIKE ? OR ud.surname LIKE ?
        ");
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        $searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    if (isset($_POST['delete_account'])) {
        $accountId = $_POST['account_id'];
        
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Delete related records first
            $tables = ['oferty', 'reports', 'users_data', 'users'];
            
            
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$accountId]);
            $stmt = $pdo->prepare("DELETE FROM users_data WHERE id = ?");
            $stmt->execute([$accountId]);
            $stmt = $pdo->prepare("DELETE FROM oferty WHERE user_id = ?");
            $stmt->execute([$accountId]);
            $stmt = $pdo->prepare("DELETE FROM reports WHERE user_id = ?");
            $stmt->execute([$accountId]);
            
            
            // Commit transaction
            $pdo->commit();
            
            $_SESSION['success_message'] = "Account successfully deleted.";
            header('Location: accounts.php');
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $searchError = "Error deleting account: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator - Zarządzanie Kontami</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen">
<?php include("../navbar.php")?>
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white shadow-md rounded-lg p-6">
            <h1 class="text-2xl font-bold mb-6 text-center">
                <i class="fas fa-user-cog mr-2"></i>Zarządzanie Kontami
            </h1>

            <?php if (!empty($searchError)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <span class="block sm:inline"><?php echo htmlspecialchars($searchError); ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <span class="block sm:inline"><?php echo htmlspecialchars($_SESSION['success_message']); ?></span>
                    <?php unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="mb-6">
                <div class="flex">
                    <input 
                        type="text" 
                        name="search_term" 
                        placeholder="Szukaj po nazwie użytkownika, e-mailu, imieniu lub nazwisku" 
                        class="flex-grow px-4 py-2 border rounded-l-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        required
                    >
                    <button 
                        type="submit" 
                        name="search" 
                        class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-r-lg transition duration-300"
                    >
                        <i class="fas fa-search mr-2"></i>Szukaj
                    </button>
                </div>
            </form>

            <?php if (!empty($searchResults)): ?>
                <div class="overflow-x-auto">
                    <table class="w-full bg-white shadow-md rounded-lg overflow-hidden">
                        <thead class="bg-gray-200">
                            <tr>
                                <th class="px-4 py-3 text-left">ID</th>
                                <th class="px-4 py-3 text-left">Nazwa użytkownika</th>
                                <th class="px-4 py-3 text-left">E-mail</th>
                                <th class="px-4 py-3 text-left">Imię</th>
                                <th class="px-4 py-3 text-left">Nazwisko</th>
                                <th class="px-4 py-3 text-left">Typ konta</th>
                                <th class="px-4 py-3 text-center">Akcje</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($searchResults as $account): ?>
                                <tr class="border-b hover:bg-gray-100">
                                    <td class="px-4 py-3"><?php echo htmlspecialchars($account['id']); ?></td>
                                    <td class="px-4 py-3"><?php echo htmlspecialchars($account['username']); ?></td>
                                    <td class="px-4 py-3"><?php echo htmlspecialchars($account['email']); ?></td>
                                    <td class="px-4 py-3"><?php echo htmlspecialchars($account['name']); ?></td>
                                    <td class="px-4 py-3"><?php echo htmlspecialchars($account['surname']); ?></td>
                                    <td class="px-4 py-3">
                                        <?php 
                                        $accountTypes = [
                                            1 => 'Szukający pracy', 
                                            2 => 'Pracodawca', 
                                            3 => 'Administrator'
                                        ];
                                        echo htmlspecialchars($accountTypes[$account['account_type']]); 
                                        ?>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <form method="POST" onsubmit="return confirm('Czy na pewno chcesz usunąć to konto?');">
                                            <input type="hidden" name="account_id" value="<?php echo htmlspecialchars($account['id']); ?>">
                                            <button 
                                                type="submit" 
                                                name="delete_account" 
                                                class="text-red-500 hover:text-red-700 transition duration-300"
                                                title="Usuń konto"
                                            >
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                <div class="text-center text-gray-500 py-4">
                    <i class="fas fa-search mb-2"></i>
                    <p>Nie znaleziono kont pasujących do podanych kryteriów.</p>
                </div>
            <?php endif; ?>
            <br>
            <a href="index.php" class="text-blue-500 hover:underline">
                <i class="fas fa-arrow-left mr-2"></i>Powrót
            </a>
        </div>
    </div>
</body>
</html>