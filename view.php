<?php
session_start();
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require 'config/database.php';

// Sprawdzenie czy ID oferty zostało przekazane
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: browse.php');
    exit();
}
function settingsLink($pdo, $settings_id){
    $stmt = $pdo->prepare("SELECT * FROM settings WHERE id = ?");
    $stmt->execute([$settings_id]);
    $ustawienie = $stmt->fetchAll(PDO::FETCH_ASSOC)[0];
    if ($ustawienie["state"]===0){
        die("Z przyczyn technicznych " . $ustawienie["opis"] . " zostało chwilowo wyłączone. Za utrudnienia przepraszamy - zespół administracji Pracly.");
    }
}




$offer_id = (int)$_GET['id'];


if (isset($_GET['report_success'])){
    if ($_GET['report_success'] === "1"){
        $message = "Pomyślnie zgłoszono ofertę. Twoje zgłoszenie zostanie zweryfikowane.";
        $message_type = "success";
    }
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    settingsLink($pdo, 4);

    // Pobranie danych oferty wraz z danymi użytkownika
    $sql = "SELECT o.user_id, o.nazwa, o.opis, o.zarobek, o.czas_pracy, o.adres, DATE(o.created_at) as created_date,
                   ud.name, ud.surname, ud.contact_type, ud.phone_number, u.email
            FROM oferty o
            JOIN users_data ud ON o.user_id = ud.id
            JOIN users u ON u.id = ud.id
            WHERE o.id = :offer_id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['offer_id' => $offer_id]);
    $offer = $stmt->fetch(PDO::FETCH_ASSOC);

    $sql = "SELECT * FROM oferty WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$offer_id]);
    $applied = $stmt->fetch(PDO::FETCH_ASSOC);
    $applied = $applied["applied_id"];
    
    $user_id = $_SESSION['user_id'];

    if (!$offer) {
        header('Location: browse.php');
        exit();
    }
    // New PHP functionality when the button is pressed
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($offer["user_id"]===$user_id){
            $message = "Błąd: nie możesz zgłosić się do własnej oferty.";
            $message_type = "error";
        }else{
            $action_type = "Application Submitted";
            header('Location: view.php?id='. $offer_id);
            $sql = "UPDATE oferty SET applied_id = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $offer_id]);
            $message = "Twoja aplikacja została zgłoszona.";
            $message_type = "success";
        }
        
    }

} catch (PDOException $e) {
    $message = "Wystąpił błąd podczas pobierania danych oferty.";
    $message_type = "error";
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($offer['nazwa']); ?> - Szczegóły oferty</title>
    <link rel='icon' type='image/png' href='img/icons/pracly_p_transaprent.png'>
<!--[if IE]><link rel='SHORTCUT ICON' href='img/icons/pracly_p_transaprent.ico'/><![endif]-->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .dis{
  pointer-events: none;
  cursor: not-allowed;
  opacity: 0.65;
  filter: alpha(opacity=65);
  -webkit-box-shadow: none;
  box-shadow: none;

}
    </style>
</head>
<body class="bg-gray-100">
    <?php include("navbar.php")?>

    <div class="container mx-auto px-4 py-8 max-w-4xl">
        <!-- Przycisk powrotu -->
        <a href="browse.php" class="inline-flex items-center text-blue-600 hover:text-blue-800 mb-6">
            <i class="fas fa-arrow-left mr-2"></i>
            Powrót do listy ofert
        </a>

        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <!-- Nagłówek oferty -->
            <div class="p-6 border-b">
            <?php if (isset($message)): ?>
            <div class="<?php echo $message_type === 'success' ? 'bg-green-100 border-green-500 text-green-700' : 'bg-red-100 border-red-500 text-red-700'; ?> border-l-4 p-4 mb-4" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
                <div class="flex justify-between items-start mb-4">
                
                    <h1 class="text-3xl font-bold text-gray-800">
                        <?php echo htmlspecialchars($offer['nazwa']); ?>
                    </h1>
                    <span class="text-gray-500">
                        <i class="far fa-calendar-alt mr-2"></i>
                        <?php echo $offer['created_date']; ?>
                    </span>
                </div>
                
                <div class="flex items-center text-gray-600">
                    <i class="fas fa-user mr-2"></i>
                    <?php echo htmlspecialchars($offer['name'] . ' ' . $offer['surname']); ?>
                </div>
            </div>

            <!-- Szczegóły oferty -->
            <div class="p-6 space-y-6">
                <!-- Zarobki i czas pracy -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="text-lg font-semibold text-gray-700 mb-1">
                            <i class="fas fa-money-bill-wave mr-2"></i>Wynagrodzenie
                        </div>
                        <div class="text-2xl font-bold text-green-600">
                            <?php echo number_format($offer['zarobek'], 0, ',', ' '); ?> PLN
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="text-lg font-semibold text-gray-700 mb-1">
                            <i class="fas fa-clock mr-2"></i>Czas pracy
                        </div>
                        <div class="text-2xl font-bold text-blue-600">
                            <?php echo htmlspecialchars($offer['czas_pracy']); ?>
                        </div>
                    </div>
                </div>

                <!-- Opis -->
                <div class="prose max-w-none">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">
                        <i class="fas fa-file-alt mr-2"></i>Opis stanowiska
                    </h2>
                    <div class="text-gray-600 whitespace-pre-line">
                        <?php echo htmlspecialchars($offer['opis']); ?>
                    </div>
                </div>

                <!-- Przycisk aplikacji -->
                <div class="mt-8">
                    <?php 
                    $user_id = $_SESSION['user_id'];
                        if ($applied===0){
                            echo"<form method='POST'>
                        <button type='submit' onclick='toggleContactInfor()' class='bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-6 rounded-lg inline-flex items-center transition-colors duration-200'>
                            <i class='fas fa-paper-plane mr-2'></i>
                            Aplikuj do tej pracy
                        </button>
                    </form>";
                        }elseif ($user_id===$applied){
                            echo"<form method='POST'>
                        <button type='submit' onclick='toggleContactInfor()' class='dis bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-6 rounded-lg inline-flex items-center transition-colors duration-200'>
                            <i class='fas fa-paper-plane mr-2'></i>
                            Już aplikowałeś do tej pracy
                        </button>
                    </form>";
                        }else{
                            echo"<form method='POST'>
                        <button type='submit' onclick='toggleContactInfor()' class='dis bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-6 rounded-lg inline-flex items-center transition-colors duration-200'>
                            <i class='fas fa-paper-plane mr-2'></i>
                            Już ktoś aplikował do tej pracy
                        </button>
                    </form>";
                        }
                    
                    ?>

                    <!-- Informacje kontaktowe (domyślnie ukryte) -->
                    <div id="contactInfo" class="hidden mt-4 p-4 bg-gray-50 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">
                            <?php if ($offer['contact_type'] == 1): ?>
                                <i class="fas fa-envelope mr-2"></i>Kontakt e-mail
                            <?php else: ?>
                                <i class="fas fa-phone mr-2"></i>Kontakt telefoniczny
                            <?php endif; ?>
                        </h3>
                        <p class="text-lg text-blue-600 font-medium">
                            <?php if ($offer['contact_type'] == 1 and $user_id===$applied): ?>
                                <?php echo htmlspecialchars($offer['email']); ?>
                            <?php elseif ($user_id===$applied): ?>
                                <?php echo htmlspecialchars($offer['phone_number']); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div id="adressInfo" class="hidden mt-4 p-4 bg-gray-50 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-800 mb-2"><i class="fa-solid fa-map mr-2"></i>Adres:</h3>
                        <p class="text-lg text-black-600 font-medium">
                        <?php if ($user_id===$applied){
                            echo htmlspecialchars($offer['adres']);
                        }
                        
                        ?>
                        </p>
                    </div>
                    <br><a href="report.php?id=<?php echo htmlspecialchars($offer_id);?>"><div class="flex items-center text-blue-600">Zgłoś ofertę</div></a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleContactInfo() {
            const contactInfo = document.getElementById('contactInfo');
            const a = document.getElementById('adressInfo');
            if (contactInfo.classList.contains('hidden')) {
                contactInfo.classList.remove('hidden');
                contactInfo.classList.add('block');
            } else {
                contactInfo.classList.add('hidden');
                contactInfo.classList.remove('block');
            }
            if (a.classList.contains("hidden")){
                a.classList.remove("hidden");
                a.classList.add('block');
            } else {
                a.classList.remove('block');
                a.classList.add('hidden');
            }
        }
    </script>
    <?php
    $user_id = $_SESSION['user_id'];
    if ($user_id===$applied){
        echo "<script>toggleContactInfo()</script>";
    }
    ?>
</body>
</html>
