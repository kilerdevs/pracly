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

// Fetch offers from the database
$stmt = $pdo->query("SELECT id, nazwa, opis, zarobek, adres, czas_pracy FROM oferty");
$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pracly - Mapa Ofert</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" type="image/png" href="img/icons/pracly_p_transaprent.png">
    <!--[if IE]><link rel="shortcut icon" type="image/x-icon" href="img/icons/pracly_p_transaprent.ico"/><![endif]-->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <style>
        #map { height: 500px; }
    </style>
</head>
<body class="bg-gray-100 font-sans">
    <!-- Header -->
    <header class="bg-white shadow-md">
        <nav class="container mx-auto px-4 py-4 flex justify-between items-center">
            <a href="/" class="flex items-center">
                <img src="img/icons/pracly_t.png" alt="Pracly Logo" class="h-10">
            </a>
            <div class="hidden md:flex space-x-3">
                <a href="#" class="text-gray-600 hover:text-blue-600">Dla pracodawców</a>
                <a href="#" class="text-gray-600 hover:text-blue-600">O nas</a>
                <a href="#" class="text-gray-600 hover:text-blue-600">Kontakt</a>
            </div>
            <div class="flex items-center space-x-4">
                <a href="/login.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition duration-300">Zaloguj się</a>
                <button class="md:hidden text-gray-600 hover:text-blue-600">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main>
        <!-- Hero Section -->
        <section class="bg-blue-600 text-white py-16 md:py-24">
            <div class="container mx-auto px-4">
                <div class="max-w-3xl mx-auto text-center">
                    <h1 class="text-4xl md:text-5xl font-bold mb-6">Znajdź swoją wymarzoną pracę dorywczą z Pracly</h1>
                    <p class="text-xl mb-8">Tysiące ofert pracy czeka na Ciebie. Zacznij swoją karierę już dziś!</p>
                </div>
            </div>
        </section>

        <!-- Map Section -->
        <section class="container mx-auto px-4 py-16">
            <h2 class="text-3xl font-bold text-center mb-8">Oferty na mapie</h2>
            <div id="map" class="rounded-lg shadow-lg"></div>
        </section>

        <!-- Why Choose Us Section -->
        <section class="bg-gray-200 py-16">
            <div class="container mx-auto px-4">
                <h2 class="text-3xl font-bold text-center mb-12">Dlaczego warto korzystać z Pracly?</h2>
                <div class="grid md:grid-cols-3 gap-8">
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <i class="fas fa-search text-4xl text-blue-600 mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2">Łatwe wyszukiwanie</h3>
                        <p>Zaawansowane filtry pomogą Ci znaleźć idealne oferty pracy dopasowane do Twoich umiejętności i oczekiwań.</p>
                    </div>
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <i class="fas fa-bolt text-4xl text-blue-600 mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2">Szybka aplikacja</h3>
                        <p>Aplikuj na wybrane oferty pracy jednym kliknięciem, oszczędzając swój cenny czas.</p>
                    </div>
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <i class="fas fa-briefcase text-4xl text-blue-600 mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2">Różnorodne oferty</h3>
                        <p>Tysiące ofert pracy dla osób z różnych branż i na różnych poziomach doświadczenia.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Call to Action Section -->
        <section class="py-16">
            <div class="container mx-auto px-4 text-center">
                <h2 class="text-3xl font-bold mb-8">Rozpocznij swoją karierę już dziś!</h2>
                <a href="/register.php" class="bg-blue-600 text-white px-8 py-3 rounded-md text-lg hover:bg-blue-700 transition duration-300">Zarejestruj się za darmo</a>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8">
        <div class="container mx-auto px-4">
            <div class="grid md:grid-cols-2 space-y-10 md:space-y-0">
                <div>
                    <h4 class="text-center font-semibold mb-4">O Pracly</h4>
                    <ul class="space-y-2 text-center">
                        <li><a href="aboutus.html" class="hover:text-blue-400">O nas</a></li>
                        <li><a href="contact.html" class="hover:text-blue-400">Kontakt</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-center font-semibold mb-4">Śledź nas</h4>
                    <div class="flex space-x-4 items-center justify-center">
                        <a href="https://www.instagram.com/praclyapp/" class="hover:text-blue-400"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
            <div class="mt-8 pt-8 border-t border-gray-700 text-center">
                <p>&copy; 2025 Pracly. Wszelkie prawa zastrzeżone.</p>
            </div>
        </div>
    </footer>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script>
        // Initialize the map
        var map = L.map('map').setView([52.237, 21.017], 6); // Centered on Poland

        // Add OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        // Convert PHP offers to JavaScript
        var offers = <?php echo json_encode($offers); ?>;

        // Function to geocode address (using Nominatim)
        function geocodeAddress(address, callback) {
            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        callback({
                            lat: parseFloat(data[0].lat),
                            lng: parseFloat(data[0].lon)
                        });
                    } else {
                        callback(null);
                    }
                })
                .catch(error => {
                    console.error('Geocoding error:', error);
                    callback(null);
                });
        }

        // Add markers for each offer
        offers.forEach(function(offer) {
            geocodeAddress(offer.adres, function(coords) {
                if (coords) {
                    var marker = L.marker([coords.lat, coords.lng]).addTo(map);
                    marker.bindPopup(`
                        <b>${offer.nazwa}</b><br>
                        ${offer.opis}<br>
                        Zarobek: ${offer.zarobek} PLN<br>
                        Czas pracy: ${offer.czas_pracy}<br>
                        <a href="apply.php?offer_id=${offer.id}" class="text-blue-600 hover:text-blue-800">Aplikuj</a>
                    `);
                }
            });
        });
    </script>
</body>
</html>