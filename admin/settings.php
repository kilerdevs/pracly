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
    $typ = $stmt->fetch(PDO::FETCH_ASSOC)['type'];

    if ($ktory_chcemy != 3 && $typ != $ktory_chcemy && $typ != 3) {
        header('Location: profile.php');
        exit();
    } elseif ($ktory_chcemy == 3 && $typ != 3) {
        die("You do not have permission to access this page!");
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['states'] as $id => $state) {
        $stmt = $pdo->prepare("UPDATE settings SET state = ?, updated_at = NOW(), updated_by = ? WHERE id = ?");
        $stmt->execute([(int)$state, $_SESSION['user_id'], (int)$id]);
    }
    $message = "Zmiany zostały zapisane!";
}

// Fetch settings
$stmt = $pdo->query("SELECT id, opis, state FROM settings");
$settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ustawienia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<?php include("../navbar.php")?>
    <div class="container mx-auto px-4 py-8 max-w-2xl">
        <h1 class="text-3xl font-bold mb-8 text-center text-gray-800">
            <i class="fas fa-cogs mr-2"></i>Ustawienia
        </h1>

        <?php if (isset($message)): ?>
            <div class="bg-green-100 border-green-500 text-green-700 border-l-4 p-4 mb-4" role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="bg-white shadow-md rounded px-8 pt-6 pb-8">
            <?php foreach ($settings as $setting): ?>
                <div class="flex items-center justify-between mb-4">
                    <label class="text-gray-700 font-medium" for="state_<?php echo $setting['id']; ?>">
                        <?php echo htmlspecialchars($setting['opis']); ?>
                    </label>
                    <select id="state_<?php echo $setting['id']; ?>" name="states[<?php echo $setting['id']; ?>]"
                            class="shadow border rounded py-2 px-3 text-gray-700 focus:outline-none focus:shadow-outline">
                        <option value="1" <?php echo $setting['state'] == 1 ? 'selected' : ''; ?>>Włączony</option>
                        <option value="0" <?php echo $setting['state'] == 0 ? 'selected' : ''; ?>>Wyłączony</option>
                    </select>
                </div>
            <?php endforeach; ?>

            <div class="flex items-center justify-between">
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    <i class="fas fa-save mr-2"></i>Zapisz zmiany
                </button>
                <a href="index.php" class="text-blue-500 hover:underline">
                    <i class="fas fa-arrow-left mr-2"></i>Powrót
                </a>
            </div>
        </form>
    </div>
</body>
</html>
