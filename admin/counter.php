<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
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
class CodeLineCounter
{
    private const EXCLUDED_DIRS = [
        'vendor' => true,
        'node_modules' => true,
        '.git' => true,
        'cache' => true
    ];

    private $statistics = [];
    private $totalLines = 0;
    private $totalFiles = 0;
    private $startTime;
    private $processedFiles = [];
    private $dbSizes = [];

    public function __construct()
    {
        $this->startTime = microtime(true);
        $this->loadDatabaseConfig();
    }

    private function loadDatabaseConfig(): void
    {
        if (file_exists(__DIR__ . '/config/database.php')) {
            require_once __DIR__ . '/config/database.php';
            try {
                $conn = new PDO(
                    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
                    DB_USER,
                    DB_PASS
                );
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                
                
                // Sprawdzenie, czy użytkownik jest administratorem
                typUsera($conn, $_SESSION['user_id'], 3);

                // Get database size
                $stmt = $conn->query("
                    SELECT table_schema AS 'database',
                    ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'size_mb'
                    FROM information_schema.tables
                    WHERE table_schema = '" . DB_NAME . "'
                    GROUP BY table_schema;
                ");

                $this->dbSizes = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                $this->dbSizes = ['error' => $e->getMessage()];
            }
        }
    }

    public function isTextFile(string $filename): bool
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $filename);
        finfo_close($finfo);

        return strpos($mimeType, 'text/') === 0 || 
               in_array($mimeType, [
                   'application/json',
                   'application/xml',
                   'application/javascript',
                   'application/x-httpd-php',
                   'application/x-sql'
               ]);
    }

    public function countLines(string $dir): void
    {
        if (!is_dir($dir)) {
            throw new RuntimeException("Katalog '$dir' nie istnieje.");
        }

        try {
            ?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Licznik Linii Kodu</title>
    <link rel='icon' type='image/png' href='img/icons/pracly_p_transaprent.png'>
<!--[if IE]><link rel='SHORTCUT ICON' href='img/icons/pracly_p_transaprent.ico'/><![endif]-->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="img/icons/pracly_p_transaprent.png">
<!--[if IE]><link rel="SHORTCUT ICON" href="img/icons/pracly_p_transaprent.ico"/><![endif]-->
    <style>/* Custom gradients for stat cards */
.stats-card:nth-child(1) {
    background: linear-gradient(135deg, #FF6B6B, #FF8E8E);
}

.stats-card:nth-child(2) {
    background: linear-gradient(135deg, #4ECDC4, #45B7AF);
}

.stats-card:nth-child(3) {
    background: linear-gradient(135deg, #45B649, #DCE35B);
}

.stats-card:nth-child(4) {
    background: linear-gradient(135deg, #834D9B, #D04ED6);
}

/* Hover effects for file type cards */
.file-card {
    transition: all 0.3s ease;
}

.file-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

/* File type filter buttons */
.filter-btn {
    padding: 0.5rem 1rem;
    border-radius: 0.5rem;
    font-weight: 500;
    transition: all 0.2s ease;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.filter-btn.active {
    background-color: #4A5568;
    color: white;
}

.filter-btn:not(.active) {
    background-color: #EDF2F7;
    color: #4A5568;
}

.filter-btn:hover:not(.active) {
    background-color: #E2E8F0;
}

/* File list table styles */
.table-auto tbody tr {
    transition: background-color 0.2s ease;
}

.table-auto tbody tr:hover {
    background-color: #F7FAFC;
}

.table-auto th,
.table-auto td {
    padding: 0.75rem 1rem;
    border-bottom: 1px solid #E2E8F0;
}

/* Loading animation */
@keyframes pulse {
    0% {
        opacity: 1;
    }
    50% {
        opacity: 0.5;
    }
    100% {
        opacity: 1;
    }
}

.loading {
    animation: pulse 1.5s infinite;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .stats-card {
        padding: 1rem;
    }
    
    .stats-card h3 {
        font-size: 1rem;
    }
    
    .stats-card p {
        font-size: 1.5rem;
    }
}</style>
</head>
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-8">
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-gray-800 mb-2">Licznik Linii Kodu</h1>
            <p class="text-gray-600">Bawie się Claude 3.5 Sonnet, nie ma chuja że sam bym to gówno napisał, tego jest w kurwe.</p>
        </div>

    

        <!-- Statystyki -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="stats-card rounded-lg shadow-lg p-6 text-white">
                <h3 class="text-xl font-semibold mb-2">Liczba Plików:</h3>
                <p class="text-3xl font-bold" id="totalFiles">0</p>
            </div>
            <div class="stats-card rounded-lg shadow-lg p-6 text-white">
                <h3 class="text-xl font-semibold mb-2">Linii Kodu:</h3>
                <p class="text-3xl font-bold" id="totalLines">0</p>
            </div>
            <div class="stats-card rounded-lg shadow-lg p-6 text-white">
                <h3 class="text-xl font-semibold mb-2">Czas Analizy:</h3>
                <p class="text-3xl font-bold" id="execTime">0s</p>
            </div>
            <div class="stats-card rounded-lg shadow-lg p-6 text-white">
                <h3 class="text-xl font-semibold mb-2">Rozmiar Bazy Danych:</h3>
                <p class="text-3xl font-bold" id="dbSize">0 MB</p>
            </div>
        </div>

        <!-- Podsumowanie typów plików -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-8">
            <h2 class="text-2xl font-bold mb-4 text-gray-800">Podsumowanie typów plików</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="fileTypeSummary">
                <!-- File type cards will be inserted here -->
            </div>
        </div>

        <!-- Lista plików -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h2 class="text-2xl font-bold mb-4 text-gray-800">Lista przeanalizowanych plików</h2>
            <div class="overflow-x-auto">
                <table class="table-auto w-full">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-4 py-2 text-left">Ścieżka pliku</th>
                            <th class="px-4 py-2 text-right">Liczba linii</th>
                        </tr>
                    </thead>
                    <tbody id="fileList">
                        <!-- File entries will be inserted here -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Template for file type card -->
    <template id="fileTypeTemplate">
        <div class="file-card bg-gray-50 rounded-lg p-4 border border-gray-200">
            <h3 class="text-lg font-semibold mb-2 extension-name"></h3>
            <div class="grid grid-cols-2 gap-2 text-sm">
                <div>
                    <span class="text-gray-600">Pliki:</span>
                    <span class="font-semibold file-count"></span>
                </div>
                <div>
                    <span class="text-gray-600">Linie:</span>
                    <span class="font-semibold line-count"></span>
                </div>
            </div>
        </div>
    </template>

    <script>
    // Global state
let fileTypes = new Map();
let activeFilters = new Set();
let fileEntries = [];

// DOM Elements
const fileList = document.getElementById('fileList');
const fileTypeSummary = document.getElementById('fileTypeSummary');
const fileTypeFilters = document.getElementById('fileTypeFilters');
const totalFilesElement = document.getElementById('totalFiles');
const totalLinesElement = document.getElementById('totalLines');
const execTimeElement = document.getElementById('execTime');
const dbSizeElement = document.getElementById('dbSize');

// File type card template
const fileTypeTemplate = document.getElementById('fileTypeTemplate');

// Helper function to format numbers with commas
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

// Add a new file entry to the list
function addFileEntry(path, lines) {
    fileEntries.push({ path, lines });
    
    const tr = document.createElement('tr');
    tr.dataset.extension = path.split('.').pop().toLowerCase();
    tr.innerHTML = `
        <td class="px-4 py-2 text-gray-800">${path.slice(47)}</td>
        <td class="px-4 py-2 text-right text-gray-600">${formatNumber(lines)}</td>
    `;
    
    fileList.appendChild(tr);
    updateFileVisibility();
}

// Add or update file type statistics
function addFileType(extension, files, lines) {
    fileTypes.set(extension, { files, lines });
    
    // Create filter button if it doesn't exist
    if (!document.querySelector(`[data-extension="${extension}"]`)) {
        const filterBtn = document.createElement('button');
        filterBtn.className = 'filter-btn';
        filterBtn.dataset.extension = extension;
        filterBtn.innerHTML = `
            <span>.${extension}</span>
            <span class="bg-gray-200 px-2 py-1 rounded-full text-sm">${files}</span>
        `;
        filterBtn.addEventListener('click', toggleFilter);
        fileTypeFilters.appendChild(filterBtn);
    }
    
    updateFileTypeSummary();
}

// Toggle file type filter
function toggleFilter(event) {
    const extension = event.currentTarget.dataset.extension;
    if (activeFilters.has(extension)) {
        activeFilters.delete(extension);
        event.currentTarget.classList.remove('active');
    } else {
        activeFilters.add(extension);
        event.currentTarget.classList.add('active');
    }
    updateFileVisibility();
}

// Update file visibility based on active filters
function updateFileVisibility() {
    const rows = fileList.getElementsByTagName('tr');
    for (let row of rows) {
        const extension = row.dataset.extension;
        row.style.display = activeFilters.size === 0 || activeFilters.has(extension) ? '' : 'none';
    }
}

// Update file type summary cards
function updateFileTypeSummary() {
    fileTypeSummary.innerHTML = '';
    
    fileTypes.forEach((data, extension) => {
        const card = fileTypeTemplate.content.cloneNode(true);
        
        card.querySelector('.extension-name').textContent = `.${extension}`;
        card.querySelector('.file-count').textContent = formatNumber(data.files);
        card.querySelector('.line-count').textContent = formatNumber(data.lines);
        
        const cardElement = card.querySelector('.file-card');
        cardElement.dataset.extension = extension;
        
        if (activeFilters.has(extension)) {
            cardElement.classList.add('border-blue-500');
        }
        
        fileTypeSummary.appendChild(card);
    });
}

// Update overall statistics
function updateStats(totalFiles, totalLines, execTime, dbSizes) {
    totalFilesElement.textContent = formatNumber(totalFiles);
    totalLinesElement.textContent = formatNumber(totalLines);
    execTimeElement.textContent = `${execTime}s`;
    
    if (dbSizes && dbSizes.size_mb) {
        dbSizeElement.textContent = `${dbSizes.size_mb} MB`;
    } else if (dbSizes && dbSizes.error) {
        dbSizeElement.textContent = 'Błąd połączenia';
        dbSizeElement.title = dbSizes.error;
    } else {
        dbSizeElement.textContent = 'Brak danych';
    }
}

// Export functions for PHP usage
window.addFileEntry = addFileEntry;
window.addFileType = addFileType;
window.updateStats = updateStats;

// Initialize empty state
updateFileTypeSummary();
</script>
</body>
</html>
            <?php

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );

            $this->processFiles($iterator);
            $this->outputResults();

        } catch (Exception $e) {
            echo "<div class='alert alert-danger m-4' role='alert'>";
            echo "Błąd: " . htmlspecialchars($e->getMessage());
            echo "</div>";
        }
    }

    private function processFiles(RecursiveIteratorIterator $iterator): void
    {
        foreach ($iterator as $file) {
            if ($this->isInExcludedDirectory($file->getPathname())) {
                continue;
            }

            if (!$this->isTextFile($file->getPathname())) {
                continue;
            }

            $this->processFile($file);
        }
    }

    private function isInExcludedDirectory(string $path): bool
    {
        foreach (array_keys(self::EXCLUDED_DIRS) as $excludedDir) {
            if (strpos($path, DIRECTORY_SEPARATOR . $excludedDir . DIRECTORY_SEPARATOR) !== false) {
                return true;
            }
        }
        return false;
    }

    private function processFile(SplFileInfo $file): void
    {
        $extension = strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
        $filePath = $file->getPathname();
        
        $lines = 0;
        $handle = fopen($filePath, 'r');
        
        if ($handle) {
            while (!feof($handle)) {
                $lines += substr_count(fread($handle, 8192), "\n") + 1;
            }
            fclose($handle);
        }

        if (!isset($this->statistics[$extension])) {
            $this->statistics[$extension] = [
                'files' => 0,
                'lines' => 0
            ];
        }

        $this->statistics[$extension]['files']++;
        $this->statistics[$extension]['lines'] += $lines;
        
        $this->totalLines += $lines;
        $this->totalFiles++;

        $this->processedFiles[] = [
            'path' => $filePath,
            'lines' => $lines
        ];

        echo "<script>addFileEntry(" . 
            json_encode(htmlspecialchars($filePath)) . ", " . 
            $lines . 
            ");</script>\n";
        
        flush();
        ob_flush();
    }

    private function outputResults(): void
    {
        $executionTime = number_format(microtime(true) - $this->startTime, 4);

        foreach ($this->statistics as $extension => $data) {
            echo "<script>addFileType(" . 
                json_encode($extension) . ", " .
                $data['files'] . ", " .
                $data['lines'] . 
                ");</script>\n";
        }

        echo "<script>updateStats(" . 
            $this->totalFiles . ", " .
            $this->totalLines . ", " .
            $executionTime . ", " .
            json_encode($this->dbSizes) .
            ");</script>\n";
    }
}

// Usage
try {
    $counter = new CodeLineCounter();
    $counter->countLines("../");
} catch (Exception $e) {
    echo "<div class='alert alert-danger m-4' role='alert'>";
    echo "Błąd: " . htmlspecialchars($e->getMessage());
    echo "</div>";
}