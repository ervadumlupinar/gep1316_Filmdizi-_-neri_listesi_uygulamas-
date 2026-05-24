<?php
declare(strict_types=1);

// Proje dizin sabitini tanımlıyoruz (db.php içinde hata alınmasını önlemek için)
if (!defined('DIR')) {
    define('DIR', __DIR__);
}

// =========================================================================
// 1. VERİTABANI BAĞLANTI ENTEGRASYONU & GÜVENLİK
// =========================================================================
require_once __DIR__ . DIRECTORY_SEPARATOR . 'db.php';

try {
    $pdo = getDatabaseConnection();
} catch (Exception $e) {
    die("Veritabanı bağlantı hatası: " . $e->getMessage());
}

// Kullanıcı arayüzünde gösterilecek dinamik geri bildirim mesajları
$message = '';
$messageType = ''; // 'success' veya 'error' 

// =========================================================================
// 2. FORMLARDAN GELEN POST İSTEKLERİNİN YÖNETİMİ (CRUD İŞLEMLERİ)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- AKSİYON A: YENİ FİLM/DİZİ EKLEME ---
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $title = trim($_POST['title'] ?? '');
        $type = trim($_POST['type'] ?? 'Film');
        $genre = trim($_POST['genre'] ?? '');
        $rating = $_POST['rating'] !== '' ? (float)$_POST['rating'] : null;
        $poster = trim($_POST['poster'] ?? '');
        $comment = trim($_POST['comment'] ?? '');

        if ($title === '' || $genre === '') {
            $message = 'Lütfen film/dizi adını ve türünü boş bırakmayın!';
            $messageType = 'error';
        } elseif ($rating !== null && ($rating < 0 || $rating > 10)) {
            $message = 'Değerlendirme puanı 0 ile 10 arasında olmalıdır!';
            $messageType = 'error';
        } else {
            // MÜKERRER KAYIT KONTROLÜ
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM films WHERE LOWER(title) = LOWER(?)");
            $checkStmt->execute([$title]);
            if ($checkStmt->fetchColumn() > 0) {
                $message = "Bu içerik zaten listenizde ekli!";
                $messageType = 'error';
            } else {
                try {
                    $formattedGenre = "[$type] " . $genre;
                    $stmt = $pdo->prepare("INSERT INTO films (title, genre, rating, poster, watched, comment) VALUES (?, ?, ?, ?, 0, ?)");
                    $stmt->execute([$title, $formattedGenre, $rating, $poster, $comment]);
                    $message = 'Yeni içerik başarıyla listenize eklendi!';
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = 'Veritabanı Hatası: ' . $e->getMessage();
                    $messageType = 'error';
                }
            }
        }
    }

    // --- AKSİYON B: MEVCUT KAYDI GÜNCELLEME ---
    if (isset($_POST['action']) && $_POST['action'] === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $type = trim($_POST['type'] ?? 'Film'); 
        $genre = trim($_POST['genre'] ?? '');
        $rating = $_POST['rating'] !== '' ? (float)$_POST['rating'] : null;
        $poster = trim($_POST['poster'] ?? '');
        $comment = trim($_POST['comment'] ?? '');

        if ($id > 0 && $title !== '' && $genre !== '') {
            try {
                // Başındaki eski etiketleri temizleyip radyo butonundan seçilen güncel türü ekliyoruz
                $cleanGenre = str_replace(['[Film] ', '[Dizi] '], '', $genre);
                $formattedGenre = "[$type] " . $cleanGenre;

                $stmt = $pdo->prepare("UPDATE films SET title = ?, genre = ?, rating = ?, poster = ?, comment = ? WHERE id = ?");
                $stmt->execute([$title, $formattedGenre, $rating, $poster, $comment, $id]);
                $message = 'İçerik başarıyla güncellendi!';
                $messageType = 'success';
            } catch (PDOException $e) {
                $message = 'Güncelleme Hatası: ' . $e->getMessage();
                $messageType = 'error';
            }
        } else {
            $message = 'Hata: Güncelleme sırasında zorunlu alanlar boş bırakılamaz.';
            $messageType = 'error';
        }
    }

    // --- AKSİYON C: FİLM SİLME ---
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM films WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'İçerik başarıyla listeden kaldırıldı!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Silme işlemi başarısız: ' . $e->getMessage();
            $messageType = 'error';
        }
    }

    // --- AKSİYON D: ANLIK İZLENDİ/İZLENMEDİ DURUM DEĞİŞİMİ ---
    if (isset($_POST['action']) && $_POST['action'] === 'toggle_watched') {
        $id = (int)($_POST['id'] ?? 0);
        $current = (int)($_POST['current_status'] ?? 0);
        $newStatus = $current === 1 ? 0 : 1;
        
        $stmt = $pdo->prepare("UPDATE films SET watched = ? WHERE id = ?");
        $stmt->execute([$newStatus, $id]);
        $message = 'İzlenme durumu güncellendi!';
        $messageType = 'success';
    }
}

// =========================================================================
// 3. SORGULAMA, ARAMA VE FİLTRELEME SİSTEMİ
// =========================================================================
$search = trim($_GET['search'] ?? '');
$filterGenre = trim($_GET['filter_genre'] ?? '');
$filterWatched = trim($_GET['filter_watched'] ?? '');

$query = "SELECT * FROM films WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND title LIKE ?";
    $params[] = '%' . $search . '%';
}
if ($filterGenre !== '') {
    $query .= " AND genre LIKE ?";
    $params[] = '%' . $filterGenre . '%';
}
if ($filterWatched !== '') {
    $query .= " AND watched = ?";
    $params[] = (int)$filterWatched;
}

$query .= " ORDER BY id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$movies = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎬 Film & Dizi Öneri Listem</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen font-sans">

    <?php if ($message !== ''): ?>
        <div id="toast" class="fixed top-5 right-5 z-50 flex items-center p-4 rounded-lg shadow-lg text-white transition-all duration-500 <?php echo $messageType === 'success' ? 'bg-green-600' : 'bg-red-600'; ?>">
            <span class="font-medium"><?php echo htmlspecialchars($message); ?></span>
            <button onclick="document.getElementById('toast').remove()" class="ml-4 text-white hover:text-gray-200 font-bold cursor-pointer">&times;</button>
        </div>
        <script>setTimeout(() => { document.getElementById('toast')?.remove(); }, 4000);</script>
    <?php endif; ?>

    <div class="container mx-auto px-4 py-8 max-w-6xl">
        <header class="flex flex-col md:flex-row justify-between items-center mb-8 border-b border-gray-800 pb-5 gap-4">
            <div>
                <a href="index.php" class="text-3xl font-black text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-cyan-400 hover:opacity-80 transition">
    🎬 CineMood
</a>
                <p class="text-sm text-gray-400 mt-1">Ruh haline göre film ve dizi önerilerini kaydet, filtrele ve düzenle.</p>
            </div>
            <button onclick="openAddModal()" class="cursor-pointer bg-gradient-to-r from-indigo-500 to-cyan-500 hover:from-indigo-600 hover:to-cyan-600 text-white font-bold px-6 py-3 rounded-xl shadow-lg shadow-indigo-500/20 transition-all transform hover:scale-105">
                ➕ Listeye Ekle
            </button>
        </header>

        <section class="bg-gray-800/50 p-4 rounded-2xl border border-gray-800 mb-8 shadow-inner">
            <form method="GET" action="index.php" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Film veya dizi adı ara..." class="w-full bg-gray-900 border border-gray-700 rounded-xl px-4 py-2.5 text-white focus:outline-none focus:border-indigo-500">
                
                <select name="filter_genre" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-4 py-2.5 text-white focus:outline-none focus:border-indigo-500">
                    <option value="">Tüm Türler (Film/Dizi)</option>
                    <option value="[Film]" <?php echo $filterGenre === '[Film]' ? 'selected' : ''; ?>>Sadece Filmler</option>
                    <option value="[Dizi]" <?php echo $filterGenre === '[Dizi]' ? 'selected' : ''; ?>>Sadece Diziler</option>
                </select>

                <select name="filter_watched" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-4 py-2.5 text-white focus:outline-none focus:border-indigo-500">
                    <option value="">İzlenme Durumu</option>
                    <option value="0" <?php echo $filterWatched === '0' ? 'selected' : ''; ?>>İzlenmeyenler</option>
                    <option value="1" <?php echo $filterWatched === '1' ? 'selected' : ''; ?>>İzlenenler</option>
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="cursor-pointer flex-1 bg-gray-700 hover:bg-gray-600 text-white font-bold rounded-xl transition-all">Filtrele</button>
                    <a href="index.php" class="cursor-pointer flex items-center justify-center px-4 bg-gray-800 hover:bg-gray-700 text-gray-400 hover:text-white rounded-xl border border-gray-700 transition-all" title="Temizle">↺</a>
                </div>
            </form>
        </section>

        <main>
            <?php if (count($movies) === 0): ?>
                <div class="text-center py-16 bg-gray-800/20 rounded-2xl border border-dashed border-gray-800">
                    <p class="text-gray-500 text-lg">Listenizde henüz eşleşen bir film veya dizi bulunamadı.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                    <?php foreach ($movies as $movie): ?>
                        <div class="bg-gray-800 rounded-2xl overflow-hidden border border-gray-700/60 shadow-xl flex flex-col justify-between group hover:border-indigo-500/50 transition-all duration-300">
                            <div>
                                <div class="relative h-48 w-full bg-gray-950 flex items-center justify-center overflow-hidden border-b border-gray-700">
                                    <?php if (!empty($movie['poster'])): ?>
                                        <img src="<?php echo htmlspecialchars($movie['poster']); ?>" alt="Poster" class="object-cover w-full h-full group-hover:scale-105 transition-all duration-500" onerror="this.src='https://images.unsplash.com/photo-1594909122845-11baa439b7bf?q=80&w=500';">
                                    <?php else: ?>
                                        <span class="text-gray-600 text-4xl">🎬</span>
                                    <?php endif; ?>

                                    <span class="absolute top-3 left-3 bg-gray-900/90 backdrop-blur-sm text-xs font-bold px-2.5 py-1 rounded-md text-cyan-400 border border-cyan-500/30">
                                        <?php echo str_contains($movie['genre'], '[Dizi]') ? 'Dizi' : 'Film'; ?>
                                    </span>
                                    
                                    <?php if ($movie['rating'] !== null): ?>
                                        <span class="absolute top-3 right-3 bg-yellow-500 text-gray-950 text-xs font-black px-2 py-1 rounded-md shadow">
                                            ⭐ <?php echo number_format((float)$movie['rating'], 1); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="p-4">
                                    <h3 class="font-bold text-lg text-white line-clamp-1 group-hover:text-indigo-400 transition-colors"><?php echo htmlspecialchars($movie['title']); ?></h3>
                                    
                                    <?php 
                                        $displayGenre = str_replace(['[Film] ', '[Dizi] '], '', $movie['genre']);
                                    ?>
                                    <p class="text-xs text-gray-400 mt-1 bg-gray-900 inline-block px-2 py-0.5 rounded-md border border-gray-800">🍿 <?php echo htmlspecialchars($displayGenre); ?></p>
                                    
                                    <?php if (!empty($movie['comment'])): ?>
                                        <p class="text-sm text-gray-400 mt-3 italic bg-gray-900/40 p-2 rounded-lg border-l-2 border-cyan-500 line-clamp-2">"<?php echo htmlspecialchars($movie['comment']); ?>"</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="p-4 pt-0 mt-auto border-t border-gray-700/40 flex items-center justify-between gap-2">
                                <form method="POST" action="index.php" class="flex-1">
                                    <input type="hidden" name="action" value="toggle_watched">
                                    <input type="hidden" name="id" value="<?php echo $movie['id']; ?>">
                                    <input type="hidden" name="current_status" value="<?php echo $movie['watched']; ?>">
                                    <button type="submit" class="cursor-pointer w-full text-xs font-bold py-2 px-3 rounded-xl transition-all border <?php echo $movie['watched'] == 1 ? 'bg-green-500/10 hover:bg-green-500/20 text-green-400 border-green-500/30' : 'bg-gray-700 hover:bg-gray-600 text-gray-300 border-transparent'; ?>">
                                        <?php echo $movie['watched'] == 1 ? '✅ İzlendi' : '👁️ İzlenmedi'; ?>
                                    </button>
                                </form>

                                <button onclick="openEditModal(this)" data-movie="<?php echo htmlspecialchars(json_encode($movie, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG), ENT_QUOTES, 'UTF-8'); ?>" class="cursor-pointer bg-cyan-600/10 hover:bg-cyan-600 text-cyan-400 hover:text-white p-2 rounded-xl border border-cyan-500/20 transition-all text-xs" title="Düzenle">✏️</button>

                                <form method="POST" action="index.php" onsubmit="return confirm('Bu içeriği watchlistinizden kaldırmak istediğinize emin misiniz?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $movie['id']; ?>">
                                    <button type="submit" class="cursor-pointer bg-red-600/10 hover:bg-red-600 text-red-400 hover:text-white p-2 rounded-xl border border-red-500/20 transition-all text-xs" title="Watchlistten kaldır">🗑️</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <div id="movieModal" class="fixed inset-0 z-50 hidden bg-black/70 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-gray-800 border border-gray-700 rounded-2xl w-full max-w-md shadow-2xl overflow-hidden transform transition-all scale-95 duration-300">
            <div class="bg-gradient-to-r from-indigo-600 to-cyan-600 p-4 flex justify-between items-center text-white">
                <h3 id="modalTitle" class="font-black text-lg"></h3>
                <button onclick="closeModal()" class="text-2xl font-bold cursor-pointer hover:text-gray-200">&times;</button>
            </div>
            
            <form method="POST" action="index.php" class="p-5 space-y-4">
                <input type="hidden" name="action" id="modalAction" value="add">
                <input type="hidden" name="id" id="movieDataId" value="">

                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Tür Seçimi *</label>
                    <div class="flex gap-4">
                        <label class="flex items-center gap-2 cursor-pointer"><input type="radio" name="type" value="Film" id="typeFilm" checked class="accent-indigo-500"> Film</label>
                        <label class="flex items-center gap-2 cursor-pointer"><input type="radio" name="type" value="Dizi" id="typeDizi" class="accent-indigo-500"> Dizi</label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Film / Dizi Adı *</label>
                    <input type="text" name="title" id="formTitle" required class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Kategori / Tür *</label>
                    <input type="text" name="genre" id="formGenre" required placeholder="Örn: Bilim Kurgu, Dram, Aksiyon" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">IMDb / Değerlendirme Puanı (0 - 10)</label>
                    <input type="number" step="0.1" name="rating" id="formRating" placeholder="Örn: 8.5" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Poster Görsel URL adresi</label>
                    <input type="url" name="poster" id="formPoster" placeholder="https://example.com/poster.jpg" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Kişisel Not / Yorum</label>
                    <textarea name="comment" id="formComment" rows="2" placeholder="Film hakkında ne düşünüyorsunuz?" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-indigo-500"></textarea>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeModal()" class="cursor-pointer flex-1 bg-gray-700 hover:bg-gray-600 text-gray-300 font-bold py-2.5 rounded-xl transition-all">İptal</button>
                    <button type="submit" id="submitBtn" class="cursor-pointer flex-1 bg-gradient-to-r from-indigo-500 to-cyan-500 hover:from-indigo-600 hover:to-cyan-600 text-white font-bold py-2.5 rounded-xl transition-all shadow-md"></button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('movieModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalAction = document.getElementById('modalAction');
        
        function openAddModal() {
            modalTitle.innerText = '➕ Yeni İçerik Ekle';
            modalAction.value = 'add';
            
            document.getElementById('movieDataId').value = '';
            document.getElementById('formTitle').value = '';
            document.getElementById('formGenre').value = '';
            document.getElementById('formRating').value = '';
            document.getElementById('formPoster').value = '';
            document.getElementById('formComment').value = '';
            document.getElementById('typeFilm').checked = true;
            document.getElementById('submitBtn').innerText = 'Kaydet';
            
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function openEditModal(button) {
            // Veriyi güvenli bir şekilde HTML data niteliğinden parse ediyoruz
            const movie = JSON.parse(button.getAttribute('data-movie'));

            modalTitle.innerText = '✏️ İçeriği Düzenle';
            modalAction.value = 'update';
            
            let cleanGenre = movie.genre.replace('[Film] ', '').replace('[Dizi] ', '');
            let detectedType = movie.genre.includes('[Dizi]') ? 'Dizi' : 'Film';

            document.getElementById('movieDataId').value = movie.id;
            document.getElementById('formTitle').value = movie.title;
            document.getElementById('formGenre').value = cleanGenre;
            document.getElementById('formRating').value = movie.rating;
            document.getElementById('formPoster').value = movie.poster;
            document.getElementById('formComment').value = movie.comment ?? '';
            
            if(detectedType === 'Dizi') {
                document.getElementById('typeDizi').checked = true;
            } else {
                document.getElementById('typeFilm').checked = true;
            }
            
            document.getElementById('submitBtn').innerText = 'Değişiklikleri Kaydet';
            
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</body>
</html>