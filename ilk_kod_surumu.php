<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Film/Dizi Öneri Listesi</title>
    <!-- TailwindCSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        darkMode: 'class',
        theme: {
          extend: {
            colors: {
              netflix: '#e50914',
            },
            boxShadow: {
              card: '0 4px 24px 0 rgba(229,9,20,0.15)',
            }
          }
        }
      }
    </script>
    <link rel="icon" href="https://www.netflix.com/favicon.ico">
</head>
<body class="bg-gray-900 text-white min-h-screen dark">
    <!-- Header -->
    <header class="w-full bg-gradient-to-b from-black/80 to-transparent pb-8">
        <div class="container mx-auto px-4 pt-8 flex flex-col items-center">
            <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight text-netflix mb-2 drop-shadow">Film/Dizi Öneri Listesi</h1>
            <p class="text-gray-300 text-lg mb-6">Favori filmlerinizi ve dizilerinizi ekleyin, arayın ve yönetin!</p>
            <div class="flex flex-col md:flex-row gap-3 w-full max-w-2xl">
                <button class="bg-netflix hover:bg-red-700 transition-colors px-6 py-2 rounded font-semibold shadow-lg flex-1">+ Film/Dizi Ekle</button>
                <input type="text" placeholder="Film veya dizi ara..." class="flex-1 px-4 py-2 rounded bg-gray-800 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-netflix shadow" />
                <select class="flex-1 px-4 py-2 rounded bg-gray-800 text-white focus:outline-none focus:ring-2 focus:ring-netflix shadow">
                    <option value="">Tüm Türler</option>
                    <option>Aksiyon</option>
                    <option>Komedi</option>
                    <option>Dram</option>
                    <option>Bilim Kurgu</option>
                    <option>Korku</option>
                </select>
            </div>
        </div>
    </header>

    <!-- Film Kartları Alanı -->
    <main class="container mx-auto px-4 py-10 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-8">
        <?php
        // Örnek film verileri
        $films = [
            [
                'title' => 'Inception',
                'genre' => 'Bilim Kurgu',
                'rating' => 8.8,
                'watched' => true
            ],
            [
                'title' => 'The Godfather',
                'genre' => 'Dram',
                'rating' => 9.2,
                'watched' => false
            ],
            [
                'title' => 'Stranger Things',
                'genre' => 'Bilim Kurgu',
                'rating' => 8.7,
                'watched' => true
            ],
            [
                'title' => 'Breaking Bad',
                'genre' => 'Dram',
                'rating' => 9.5,
                'watched' => true
            ],
            [
                'title' => 'Money Heist',
                'genre' => 'Aksiyon',
                'rating' => 8.2,
                'watched' => false
            ],
        ];
        foreach ($films as $film): ?>
        <div class="bg-gray-800 rounded-xl shadow-card hover:shadow-2xl transition-shadow duration-300 group relative flex flex-col">
            <div class="p-5 flex-1 flex flex-col gap-2">
                <h2 class="text-xl font-bold text-white group-hover:text-netflix transition-colors"><?php echo htmlspecialchars($film['title']); ?></h2>
                <div class="flex items-center gap-2 text-sm text-gray-400">
                    <span class="px-2 py-1 rounded bg-gray-700 group-hover:bg-netflix group-hover:text-white transition-colors"><?php echo htmlspecialchars($film['genre']); ?></span>
                    <span class="ml-auto font-semibold text-yellow-400">★ <?php echo $film['rating']; ?></span>
                </div>
                <div class="mt-2 flex items-center gap-2">
                    <span class="text-xs px-2 py-1 rounded-full <?php echo $film['watched'] ? 'bg-green-700 text-green-200' : 'bg-gray-600 text-gray-300'; ?>">
                        <?php echo $film['watched'] ? 'İzlendi' : 'İzlenmedi'; ?>
                    </span>
                </div>
            </div>
            <div class="flex gap-2 p-4 border-t border-gray-700">
                <button class="flex-1 bg-gray-700 hover:bg-netflix hover:text-white transition-colors px-3 py-1 rounded shadow">Düzenle</button>
                <button class="flex-1 bg-gray-700 hover:bg-red-700 hover:text-white transition-colors px-3 py-1 rounded shadow">Sil</button>
            </div>
        </div>
        <?php endforeach; ?>
    </main>

    <footer class="text-center text-gray-500 py-8 mt-8 border-t border-gray-800">
        <span>Film/Dizi Öneri Uygulaması &copy; 2026</span>
    </footer>
</body>
</html>
