<?php
session_start();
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
    $message = "Wystąpił błąd połączenia z bazą danych.";
    $message_type = "error";
}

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

// typUsera($pdo, $user_id, 1);


function settingsLink($pdo, $settings_id){
    $stmt = $pdo->prepare("SELECT * FROM settings WHERE id = ?");
    $stmt->execute([$settings_id]);
    $ustawienie = $stmt->fetchAll(PDO::FETCH_ASSOC)[0];
    if ($ustawienie["state"]===0){
        die("Z przyczyn technicznych " . $ustawienie["opis"] . " zostało chwilowo wyłączone. Za utrudnienia przepraszamy - zespół administracji Pracly.");
    }
}

settingsLink($pdo, 4);




function checkUserExists($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT id FROM users_data WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch() !== false;
}

if (!checkUserExists($pdo, $user_id)){
    header('Location: setup.php');
    exit();
}

// Parametry sortowania i wyszukiwania
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'created_at';
$direction = isset($_GET['direction']) ? $_GET['direction'] : 'DESC';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Przygotowanie zapytania SQL z odpowiednim sortowaniem
$sql = "SELECT o.id, o.nazwa, o.opis, o.zarobek, o.czas_pracy, o.applied_id, DATE(o.created_at) as created_date, 
               ud.name, ud.surname
        FROM oferty o
        JOIN users_data ud ON o.user_id = ud.id";

// Dodanie wyszukiwania jeśli podano frazę
if (!empty($search)) {
    $sql .= " WHERE o.nazwa LIKE :search";
}

// Dodanie sortowania
switch ($sort) {
    case 'zarobek':
        $sql .= " ORDER BY o.zarobek " . ($direction == 'ASC' ? 'ASC' : 'DESC');
        break;
    case 'czas_pracy':
        $sql .= " ORDER BY o.czas_pracy " . ($direction == 'ASC' ? 'ASC' : 'DESC');
        break;
    default:
        $sql .= " ORDER BY o.created_at DESC";
}

try {
    $stmt = $pdo->prepare($sql);
    if (!empty($search)) {
        $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
    }
    $stmt->execute();
    $offers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = "Błąd podczas pobierania ofert: " . $e->getMessage();
    $message_type = "error";
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Przeglądaj oferty pracy</title>
    <link rel="icon" type="image/png" href="img/icons/pracly_p_transaprent.png">
    <!--[if IE]><link rel="SHORTCUT ICON" href="img/icons/pracly_p_transaprent.ico"/><![endif]-->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<?php include("navbar.php")?>
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-2xl sm:text-3xl font-bold mb-6 sm:mb-8 text-center text-gray-800">
            <i class="fas fa-briefcase mr-2"></i>Oferty pracy
        </h1>

        <!-- Wyszukiwarka i sortowanie -->
        <div class="bg-white p-4 rounded-lg shadow mb-6">
            <form method="GET" class="flex flex-col sm:flex-row gap-4 items-start sm:items-center">
                <!-- Wyszukiwarka -->
                <div class="w-full sm:flex-1">
                    <div class="relative">
                        <input type="text" name="search" 
                               value="<?php echo htmlspecialchars($search); ?>"
                               placeholder="Szukaj po nazwie oferty..."
                               class="w-full pl-10 pr-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        <span class="absolute left-3 top-2.5 text-gray-400">
                            <i class="fas fa-search"></i>
                        </span>
                    </div>
                </div>

                <!-- Sortowanie -->
                <div class="flex flex-col sm:flex-row gap-4 w-full sm:w-auto">
                    <select name="sort" class="w-full sm:w-auto border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500">
                        <option value="created_at" <?php echo $sort == 'created_at' ? 'selected' : ''; ?>>Data dodania</option>
                        <option value="zarobek" <?php echo $sort == 'zarobek' ? 'selected' : ''; ?>>Zarobki</option>
                        <option value="czas_pracy" <?php echo $sort == 'czas_pracy' ? 'selected' : ''; ?>>Czas pracy</option>
                    </select>
                    <select name="direction" class="w-full sm:w-auto border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500">
                        <option value="DESC" <?php echo $direction == 'DESC' ? 'selected' : ''; ?>>Malejąco</option>
                        <option value="ASC" <?php echo $direction == 'ASC' ? 'selected' : ''; ?>>Rosnąco</option>
                    </select>
                    <button type="submit" class="w-full sm:w-auto bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600">
                        <i class="fas fa-filter mr-2"></i>Filtruj
                    </button>
                </div>
            </form>
        </div>

        <!-- Lista ofert -->
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($offers as $offer): ?>
                <?php if ($offer["applied_id"]!=0){continue;}?>
                <a href="view.php?id=<?php echo htmlspecialchars($offer['id']); ?>" class="block">
                    <div class="bg-white rounded-lg shadow overflow-hidden hover:shadow-lg transition-shadow duration-300">
                        <div class="p-4 sm:p-6">
                            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4">
                                <h2 class="text-lg sm:text-xl font-bold text-gray-800 mb-2 sm:mb-0"><?php echo htmlspecialchars($offer['nazwa']); ?></h2>
                                <span class="text-sm text-gray-500"><?php echo $offer['created_date']; ?></span>
                            </div>
                            
                            <p class="text-sm sm:text-base text-gray-600 mb-4 line-clamp-3"><?php echo htmlspecialchars($offer['opis']); ?></p>
                            
                            <div class="space-y-2 text-sm">
                                <div class="flex items-center text-gray-700">
                                    <i class="fas fa-money-bill-wave w-5"></i>
                                    <span><?php echo number_format($offer['zarobek'], 0, ',', ' '); ?> PLN</span>
                                </div>
                                <div class="flex items-center text-gray-700">
                                    <i class="fas fa-clock w-5"></i>
                                    <span><?php echo htmlspecialchars($offer['czas_pracy']); ?></span>
                                </div>
                                <div class="flex items-center text-gray-700">
                                    <i class="fas fa-user w-5"></i>
                                    <span><?php echo htmlspecialchars($offer['name'] . ' ' . $offer['surname']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($offers)): ?>
            <div class="text-center py-8 text-gray-600">
                <i class="fas fa-search mb-4 text-4xl"></i>
                <p class="text-lg sm:text-xl">Nie znaleziono ofert spełniających podane kryteria.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>