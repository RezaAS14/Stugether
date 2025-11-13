<?php
// --- Data dummy forum ---
$rekomendasi_forum = [
    ["nama" => "Teknologi Pemrograman", "deskripsi" => "Forum diskusi tentang bahasa pemrograman dan teknologi terbaru.", "anggota" => 25, "private" => false],
    ["nama" => "Proyek Rahasia", "deskripsi" => "Forum private untuk membahas proyek rahasia perusahaan.", "anggota" => 8, "private" => true],
    ["nama" => "Tugas Kuliah", "deskripsi" => "Diskusi seputar tugas kuliah dan materi pembelajaran.", "anggota" => 19, "private" => false],
    ["nama" => "Dosen & Asisten", "deskripsi" => "Forum internal untuk dosen dan asisten laboratorium.", "anggota" => 33, "private" => true],
    ["nama" => "Digital Marketing", "deskripsi" => "Forum publik membahas strategi digital marketing.", "anggota" => 44, "private" => false],
    ["nama" => "AI Development", "deskripsi" => "Diskusi tentang pengembangan Artificial Intelligence.", "anggota" => 15, "private" => false],
    ["nama" => "Web Development", "deskripsi" => "Forum untuk berbagi pengalaman web development.", "anggota" => 28, "private" => false],
    ["nama" => "Mobile Development", "deskripsi" => "Diskusi tentang pengembangan aplikasi mobile.", "anggota" => 22, "private" => false],
    ["nama" => "Data Science", "deskripsi" => "Forum untuk berbagi tentang data science dan analytics.", "anggota" => 31, "private" => false],
    ["nama" => "Cloud Computing", "deskripsi" => "Diskusi seputar teknologi cloud dan infrastruktur.", "anggota" => 27, "private" => false],
];

$forum_anda = [
    ["nama" => "Tim Proyek A", "deskripsi" => "Forum internal tim untuk koordinasi proyek.", "anggota" => 12, "private" => true],
    ["nama" => "Komunitas Kampus", "deskripsi" => "Diskusi antar mahasiswa mengenai kegiatan kampus.", "anggota" => 30, "private" => false],
];

// --- Tab aktif ---
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'rekomendasi';
$forums = ($tab === 'anda') ? $forum_anda : $rekomendasi_forum;

// --- Pagination ---
$items_per_page = 5;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// --- Dummy Gabung Forum ---
$pesan = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kode_forum'])) {
    $kode = trim($_POST['kode_forum']);
    if ($kode === "RA123") {
        $pesan = "✅ Berhasil bergabung dengan forum rahasia!";
    } else {
        $pesan = "❌ Kode forum tidak ditemukan.";
    }
}

// --- Fitur Pencarian ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$hasil_search = [];
$total_hasil = 0;

if ($search !== '') {
    // Cari di semua forum (rekomendasi + forum anda)
    $semua_forum = array_merge($rekomendasi_forum, $forum_anda);
    
    foreach ($semua_forum as $f) {
        if (stripos($f['nama'], $search) !== false || stripos($f['deskripsi'], $search) !== false) {
            $hasil_search[] = $f;
        }
    }
    $total_hasil = count($hasil_search);
    $forums = $hasil_search;
}

// --- Hitung total pages ---
$total_forums = count($forums);
$total_pages = ceil($total_forums / $items_per_page);
$current_page = min($current_page, max(1, $total_pages));

// --- Ambil data untuk halaman saat ini ---
$offset = ($current_page - 1) * $items_per_page;
$forums_paginated = array_slice($forums, $offset, $items_per_page);

// --- Fungsi untuk highlight teks pencarian ---
function highlight_search_term($text, $search_term) {
    if (empty($search_term)) {
        return $text;
    }
    
    $pattern = '/(' . preg_quote($search_term, '/') . ')/i';
    return preg_replace($pattern, '<span class="search-highlight">$1</span>', $text);
}

// --- Fungsi untuk membuat URL pagination ---
function build_pagination_url($page) {
    $params = $_GET;
    $params['page'] = $page;
    return '?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Forum Diskusi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="assets/logo/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="assets/logo/favicon.svg" />
    <link rel="shortcut icon" href="assets/logo/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="assets/logo/apple-touch-icon.png" />
    <link rel="manifest" href="assets/logo/site.webmanifest" />
    <style>
        body { font-family: 'Poppins', sans-serif; }
        .search-highlight {
            background-color: #FFEB3B;
            padding: 2px 0;
        }
    </style>
</head>
<body class="bg-white min-h-screen flex flex-col justify-between">

    <!-- Header -->
    <div class="bg-gradient-to-r from-[#0D324D] to-[#7F5A83] h-11 w-full"></div>

    <!-- Main Content -->
    <main class="flex-grow">
        <div class="max-w-6xl mx-auto px-6 mt-10">
            <h1 class="text-3xl font-bold text-black mb-4">Forum</h1>
        </div>

        <div class="max-w-6xl mx-auto rounded-2xl shadow-lg p-6" style="background: linear-gradient(to bottom, #7F5A83 0%, #0D324D 100%); opacity: 0.8;">
            <!-- Tombol Atas -->
            <div class="flex flex-wrap items-center gap-3 mb-4">
                <button id="btnBuatForum" class="bg-white text-black border border-gray-300 px-4 py-2 rounded-md flex items-center gap-2 hover:bg-gray-100">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i> Buat Forum
                </button>

                <button id="btnGabungKode" class="bg-white text-black border border-gray-300 px-4 py-2 rounded-md flex items-center gap-2 hover:bg-gray-100">
                    <i data-lucide="users" class="w-4 h-4"></i> Gabung dengan Kode
                </button>

                <div class="flex-grow"></div>
                <form method="GET" class="flex items-center gap-x-4">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Masukkan Nama Forum" class="px-3 py-2 outline-none w-64 text-sm rounded-[10px] bg-white shadow-sm">
                    <button type="submit" class="bg-white text-black px-8 py-2 text-sm hover:bg-gray-100 rounded-[10px] shadow-sm flex items-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i> Cari
                    </button>
                    <?php if ($search !== ''): ?>
                        <a href="?tab=<?= htmlspecialchars($tab) ?>" class="bg-gray-300 text-black px-4 py-2 text-sm hover:bg-gray-400 rounded-[10px] shadow-sm flex items-center gap-2">
                            <i data-lucide="x" class="w-4 h-4"></i> Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Isi Putih -->
            <div class="bg-white rounded-xl p-6">

                <?php if ($search !== ''): ?>
                    <!-- Header Hasil Pencarian -->
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-3">
                            <i data-lucide="search" class="w-6 h-6 text-[#7F5A83]"></i>
                            <h2 class="text-lg font-semibold">
                                Menampilkan hasil pencarian untuk "<span class="text-[#7F5A83]"><?= htmlspecialchars($search) ?></span>"
                            </h2>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-gray-600">
                            <i data-lucide="list" class="w-4 h-4"></i>
                            <span><?= $total_hasil ?> forum ditemukan</span>
                        </div>
                    </div>

                    <?php if (empty($forums_paginated)): ?>
                        <div class="text-center py-10">
                            <i data-lucide="search-x" class="w-16 h-16 text-gray-400 mx-auto mb-4"></i>
                            <p class="text-gray-500 text-lg">Tidak ada forum yang cocok dengan pencarian.</p>
                            <p class="text-gray-400 text-sm mt-2">Coba dengan kata kunci yang berbeda</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-5">
                            <?php foreach ($forums_paginated as $f): ?>
                                <div class="bg-[#D9D9D9] p-5 rounded-lg shadow-sm border-l-4 border-[#7F5A83]">
                                    <div class="flex justify-between items-start">
                                        <div class="flex-1">
                                            <h2 class="font-semibold text-xl mb-1">
                                                <?= highlight_search_term(htmlspecialchars($f['nama']), $search) ?>
                                            </h2>
                                            <p class="text-sm text-gray-700 leading-relaxed">
                                                <?= highlight_search_term(htmlspecialchars($f['deskripsi']), $search) ?>
                                            </p>
                                        </div>
                                        <div class="flex flex-col items-end ml-4">
                                            <div class="flex items-center text-gray-800 text-sm mb-2 space-x-1">
                                                <?php if ($f['private']): ?>
                                                    <i data-lucide="lock" class="w-4 h-4 text-gray-600"></i>
                                                <?php else: ?>
                                                    <i data-lucide="globe" class="w-4 h-4 text-gray-600"></i>
                                                <?php endif; ?>
                                                <i data-lucide="users" class="w-4 h-4"></i>
                                                <span><?= $f['anggota'] ?> anggota</span>
                                            </div>
                                            <button class="bg-[#7F5A83] text-white text-sm px-4 py-2 rounded-md flex items-center gap-1 hover:opacity-90 transition">
                                                <i data-lucide="log-in" class="w-4 h-4"></i>Gabung Forum
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <!-- Tab Forum (tampilan normal) -->
                    <div class="flex border-b border-gray-300 mb-6">
                        <a href="?tab=rekomendasi" class="px-4 py-2 text-sm font-medium <?php echo ($tab=='rekomendasi') ? 'border-b-2 border-black text-black' : 'text-gray-600 hover:text-black'; ?> flex items-center gap-2">
                            <i data-lucide="sparkles" class="w-4 h-4"></i> Rekomendasi Forum
                        </a>
                        <a href="?tab=anda" class="px-4 py-2 text-sm font-medium <?php echo ($tab=='anda') ? 'border-b-2 border-black text-black' : 'text-gray-600 hover:text-black'; ?> flex items-center gap-2">
                            <i data-lucide="user" class="w-4 h-4"></i> Forum Anda
                        </a>
                    </div>

                    <!-- Daftar Forum -->
                    <div class="space-y-5">
                        <?php foreach ($forums_paginated as $f): ?>
                            <div class="bg-[#D9D9D9] p-5 rounded-lg shadow-sm hover:shadow-md transition">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <h2 class="font-semibold text-xl mb-1"><?= htmlspecialchars($f['nama']) ?></h2>
                                        <p class="text-sm text-gray-700 leading-relaxed"><?= htmlspecialchars($f['deskripsi']) ?></p>
                                    </div>
                                    <div class="flex flex-col items-end ml-4">
                                        <div class="flex items-center text-gray-800 text-sm mb-2 space-x-1">
                                            <?php if ($f['private']): ?>
                                                <i data-lucide="lock" class="w-4 h-4 text-gray-600"></i>
                                            <?php else: ?>
                                                <i data-lucide="globe" class="w-4 h-4 text-gray-600"></i>
                                            <?php endif; ?>
                                            <i data-lucide="users" class="w-4 h-4"></i>
                                            <span><?= $f['anggota'] ?> anggota</span>
                                        </div>
                                        <button class="bg-[#7F5A83] text-white text-sm px-4 py-2 rounded-md flex items-center gap-1 hover:opacity-90 transition">
                                            <i data-lucide="log-in" class="w-4 h-4"></i>Gabung Forum
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="flex justify-center items-center gap-2 mt-8">
                    <!-- Tombol Previous -->
                    <?php if ($current_page > 1): ?>
                        <a href="<?= build_pagination_url($current_page - 1) ?>" 
                           class="w-10 h-10 flex items-center justify-center rounded-full bg-[#7F5A83] text-white hover:opacity-90 transition">
                            <i data-lucide="chevron-left" class="w-5 h-5"></i>
                        </a>
                    <?php endif; ?>

                    <!-- Nomor Halaman -->
                    <?php
                    $start_page = max(1, $current_page - 1);
                    $end_page = min($total_pages, $current_page + 1);
                    
                    // Tampilkan halaman pertama jika tidak termasuk range
                    if ($start_page > 1): ?>
                        <a href="<?= build_pagination_url(1) ?>" 
                           class="w-10 h-10 flex items-center justify-center rounded-full bg-[#7F5A83] text-white hover:opacity-90 transition">
                            1
                        </a>
                        <?php if ($start_page > 2): ?>
                            <span class="text-gray-500">...</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <a href="<?= build_pagination_url($i) ?>" 
                           class="w-10 h-10 flex items-center justify-center rounded-full <?= $i == $current_page ? 'bg-[#0D324D] text-white' : 'bg-[#7F5A83] text-white hover:opacity-90' ?> transition">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <!-- Tampilkan halaman terakhir jika tidak termasuk range -->
                    <?php if ($end_page < $total_pages): ?>
                        <?php if ($end_page < $total_pages - 1): ?>
                            <span class="text-gray-500">...</span>
                        <?php endif; ?>
                        <a href="<?= build_pagination_url($total_pages) ?>" 
                           class="w-10 h-10 flex items-center justify-center rounded-full bg-[#7F5A83] text-white hover:opacity-90 transition">
                            <?= $total_pages ?>
                        </a>
                    <?php endif; ?>

                    <!-- Tombol Next -->
                    <?php if ($current_page < $total_pages): ?>
                        <a href="<?= build_pagination_url($current_page + 1) ?>" 
                           class="w-10 h-10 flex items-center justify-center rounded-full bg-[#7F5A83] text-white hover:opacity-90 transition">
                            <i data-lucide="chevron-right" class="w-5 h-5"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Pesan dummy hasil gabung -->
            <?php if ($pesan): ?>
            <div class="text-center mt-6">
                <p class="text-sm font-semibold <?= strpos($pesan, 'Berhasil') !== false ? 'text-green-600' : 'text-red-600' ?> flex items-center justify-center gap-2">
                    <?php if (strpos($pesan, 'Berhasil') !== false): ?>
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                    <?php else: ?>
                        <i data-lucide="x-circle" class="w-4 h-4"></i>
                    <?php endif; ?>
                    <?= htmlspecialchars($pesan) ?>
                </p>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gradient-to-r from-[#0D324D] to-[#7F5A83] w-full h-20 flex items-center justify-center mt-10">
        <p class="text-white text-sm">© 2025 Forum Kolaborasi - TRPL C 23.</p>
    </footer>

    <!-- Modal Buat Forum -->
    <div id="modalBuatForum" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-50">
        <div class="bg-white w-[700px] rounded-lg shadow-lg">
            <div class="bg-gradient-to-r from-[#7F5A83] to-[#0D324D] text-white text-center py-3 rounded-t-lg font-semibold text-xl">
                Buat Forum Baru
            </div>
            <div class="p-6 space-y-5 text-black">
                <div class="flex items-center">
                    <label class="w-48 font-semibold">Nama Forum</label>
                    <input type="text" class="border border-gray-300 px-3 py-2 rounded-md flex-grow">
                </div>
                <div class="flex items-start">
                    <label class="w-48 font-semibold mt-1">Deskripsi Forum</label>
                    <textarea rows="4" class="border border-gray-300 px-3 py-2 rounded-md flex-grow"></textarea>
                </div>
                <div class="flex items-center">
                    <label class="w-48 font-semibold">Jenis Forum</label>
                    <div class="flex items-center gap-8">
                        <label class="flex items-center gap-1"><input type="radio" name="jenis" checked> Publik</label>
                        <label class="flex items-center gap-2">
                            <input type="radio" name="jenis"> Privat 
                            <i data-lucide="lock" class="w-4 h-4 text-gray-600 -mt-[1px]"></i>
                        </label>
                    </div>
                </div>
                <div class="flex items-center">
                    <label class="w-48 font-semibold">Izinkan peserta upload media</label>
                    <div class="flex items-center gap-8">
                        <label class="flex items-center gap-1"><input type="radio" name="upload" checked> Ya</label>
                        <label class="flex items-center gap-1"><input type="radio" name="upload"> Tidak</label>
                    </div>
                </div>
                <div class="flex justify-end pt-4">
                    <button id="btnTutupModal" class="bg-gray-300 text-black px-5 py-2 rounded-md mr-3 hover:bg-gray-400">Batal</button>
                    <button class="bg-[#7F5A83] text-white px-6 py-2 rounded-md hover:opacity-90">Submit</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Gabung Forum dengan Kode -->
    <div id="modalGabung" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg w-[500px] shadow-lg overflow-hidden">
            <div class="bg-gradient-to-r from-[#7F5A83] to-[#0D324D] text-center py-4 text-white font-semibold text-xl">
                Gabung Forum dengan Kode
            </div>
            <form method="POST" class="p-6 flex flex-col items-center gap-5">
                <input type="text" name="kode_forum" placeholder="Masukkan Kode Forum"
                    class="border border-gray-300 rounded-md w-full px-4 py-2 text-center focus:outline-none focus:ring-2 focus:ring-[#7F5A83]" required>
                <div class="flex justify-center gap-3 w-full">
                    <button type="button" onclick="document.getElementById('modalGabung').classList.add('hidden')" class="bg-gray-300 text-black px-6 py-2 rounded-md hover:bg-gray-400 transition">Tutup</button>
                    <button type="submit" class="bg-[#7F5A83] text-white px-6 py-2 rounded-md hover:opacity-90 transition">Submit</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();

        // Modal Buat Forum
        const modalBuat = document.getElementById('modalBuatForum');
        document.getElementById('btnBuatForum').onclick = () => modalBuat.classList.remove('hidden');
        document.getElementById('btnTutupModal').onclick = () => modalBuat.classList.add('hidden');

        // Modal Gabung Forum
        const modalGabung = document.getElementById('modalGabung');
        document.getElementById('btnGabungKode').onclick = () => modalGabung.classList.remove('hidden');
    </script>
</body>
</html>