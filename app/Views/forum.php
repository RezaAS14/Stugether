<?= $this->extend('layout/template'); ?>

<?= $this->section('forum'); ?>

<style>
    .search-highlight {
        background-color: #FEF08A; /* Kuning stabilo */
        padding: 2px 0;
        font-weight: 500;
    }
</style>

<div class="max-w-6xl mx-auto px-6 mt-10">
    <h1 class="text-3xl font-bold text-black mb-4">Forum</h1>
</div>

<?php if (!empty($success_message)): ?>
    <div class="max-w-6xl mx-auto px-6 mb-4">
        <div class="flash-message-success bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative flex items-center gap-2 text-sm shadow-sm">
            <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
            <span class="block sm:inline"><?= htmlspecialchars($success_message) ?></span>
        </div>
    </div>
<?php endif; ?>

<div class="max-w-6xl mx-auto rounded-2xl shadow-lg p-6" style="background: linear-gradient(to bottom, #7F5A83 0%, #0D324D 100%); opacity: 0.8;">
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
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari Forum" class="px-3 py-2 outline-none w-64 text-sm rounded-[10px] bg-white shadow-sm">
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

    <div class="bg-white rounded-xl p-6">

        <?php if ($search !== ''): ?>
            <div class="flex border-b border-gray-300 mb-6">
                <a href="?tab=rekomendasi" class="px-4 py-2 text-sm font-medium <?php echo ($tab=='rekomendasi') ? 'border-b-2 border-black text-black' : 'text-gray-600 hover:text-black'; ?> flex items-center gap-2">
                    <i data-lucide="sparkles" class="w-4 h-4"></i> Rekomendasi Forum
                </a>
                <a href="?tab=anda" class="px-4 py-2 text-sm font-medium <?php echo ($tab=='anda') ? 'border-b-2 border-black text-black' : 'text-gray-600 hover:text-black'; ?> flex items-center gap-2">
                    <i data-lucide="user" class="w-4 h-4"></i> Forum Anda
                </a>
            </div>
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
                        <?php if ($tab === 'anda'): ?>
                            <a href="<?= base_url('forum/' . $f['forum_id']) ?>" class="block bg-[#D9D9D9] p-5 rounded-lg shadow-sm border-l-4 border-[#7F5A83] hover:shadow-md hover:bg-[#d0d0d0] transition cursor-pointer">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <h2 class="font-semibold text-xl mb-1">
                                            <?= $highlight_search_term(htmlspecialchars($f['nama']), $search) ?>
                                        </h2>
                                        <p class="text-sm text-gray-700 leading-relaxed">
                                            <?= $highlight_search_term(htmlspecialchars($f['deskripsi']), $search) ?>
                                        </p>
                                    </div>
                                    <div class="flex flex-col items-end ml-4">
                                        <div class="flex items-center text-gray-800 text-sm space-x-1">
                                            <?php if ($f['private']): ?>
                                                <i data-lucide="lock" class="w-4 h-4 text-gray-600"></i>
                                            <?php else: ?>
                                                <i data-lucide="globe" class="w-4 h-4 text-gray-600"></i>
                                            <?php endif; ?>
                                            <i data-lucide="users" class="w-4 h-4"></i>
                                            <span><?= $f['anggota'] ?> anggota</span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php else: ?>
                            <div class="forum-card-rekomendasi block bg-[#D9D9D9] p-5 rounded-lg shadow-sm border-l-4 border-[#7F5A83] hover:shadow-md hover:bg-[#d0d0d0] transition cursor-pointer" data-preview-url="<?= base_url('forum/' . $f['forum_id']) ?>?preview=1">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <h2 class="font-semibold text-xl mb-1">
                                            <?= $highlight_search_term(htmlspecialchars($f['nama']), $search) ?>
                                        </h2>
                                        <p class="text-sm text-gray-700 leading-relaxed">
                                            <?= $highlight_search_term(htmlspecialchars($f['deskripsi']), $search) ?>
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
                                        <button 
                                            class="btn-gabung-rekomendasi bg-[#7F5A83] text-white text-sm px-4 py-2 rounded-md flex items-center gap-1 hover:opacity-90 transition relative z-10" 
                                            data-forum-id="<?= $f['forum_id'] ?>"
                                            data-forum-nama="<?= htmlspecialchars($f['nama']) ?>"
                                            data-is-private="<?= $f['private'] ? '1' : '0' ?>"
                                        >
                                            <i data-lucide="log-in" class="w-4 h-4"></i> Gabung Forum
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="flex border-b border-gray-300 mb-6">
                <a href="?tab=rekomendasi" class="px-4 py-2 text-sm font-medium <?php echo ($tab=='rekomendasi') ? 'border-b-2 border-black text-black' : 'text-gray-600 hover:text-black'; ?> flex items-center gap-2">
                    <i data-lucide="sparkles" class="w-4 h-4"></i> Rekomendasi Forum
                </a>
                <a href="?tab=anda" class="px-4 py-2 text-sm font-medium <?php echo ($tab=='anda') ? 'border-b-2 border-black text-black' : 'text-gray-600 hover:text-black'; ?> flex items-center gap-2">
                    <i data-lucide="user" class="w-4 h-4"></i> Forum Anda
                </a>
            </div>
            
            <?php if (empty($forums_paginated)): ?>
                <div class="text-center py-10">
                    <i data-lucide="frown" class="w-16 h-16 text-gray-400 mx-auto mb-4"></i>
                    <p class="text-gray-500 text-lg">Tidak ada forum yang tersedia saat ini.</p>
                    <p class="text-gray-400 text-sm mt-2">Pastikan server API Anda berjalan atau coba ganti tab.</p>
                </div>
            <?php else: ?>
                <div class="space-y-5">
                    <?php foreach ($forums_paginated as $f): ?>
                        <?php if ($tab === 'anda'): ?>
                            <a href="<?= base_url('forum/' . $f['forum_id']) ?>" class="block bg-[#D9D9D9] p-5 rounded-lg shadow-sm hover:shadow-md hover:bg-[#d0d0d0] transition cursor-pointer">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <h2 class="font-semibold text-xl mb-1"><?= htmlspecialchars($f['nama']) ?></h2>
                                        <p class="text-sm text-gray-700 leading-relaxed"><?= htmlspecialchars($f['deskripsi']) ?></p>
                                    </div>
                                    <div class="flex flex-col items-end ml-4">
                                        <div class="flex items-center text-gray-800 text-sm space-x-1">
                                            <?php if ($f['private']): ?>
                                                <i data-lucide="lock" class="w-4 h-4 text-gray-600"></i>
                                            <?php else: ?>
                                                <i data-lucide="globe" class="w-4 h-4 text-gray-600"></i>
                                            <?php endif; ?>
                                            <i data-lucide="users" class="w-4 h-4"></i>
                                            <span><?= $f['anggota'] ?> anggota</span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php else: ?>
                            <div class="forum-card-rekomendasi block bg-[#D9D9D9] p-5 rounded-lg shadow-sm hover:shadow-md hover:bg-[#d0d0d0] transition cursor-pointer" data-preview-url="<?= base_url('forum/' . $f['forum_id']) ?>?preview=1">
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
                                        <button 
                                            class="btn-gabung-rekomendasi bg-[#7F5A83] text-white text-sm px-4 py-2 rounded-md flex items-center gap-1 hover:opacity-90 transition relative z-10" 
                                            data-forum-id="<?= $f['forum_id'] ?>"
                                            data-forum-nama="<?= htmlspecialchars($f['nama']) ?>"
                                            data-is-private="<?= $f['private'] ? '1' : '0' ?>"
                                        >
                                            <i data-lucide="log-in" class="w-4 h-4"></i> Gabung Forum
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($total_hasil > 5): ?>
        <div class="flex justify-center items-center gap-2 mt-8">
            <?php if ($current_page > 1): ?>
                <a href="<?= $build_pagination_url($current_page - 1) ?>" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#7F5A83]/80 text-white hover:bg-[#7F5A83] transition shadow-sm">
                    <i data-lucide="chevron-left" class="w-5 h-5"></i>
                </a>
            <?php endif; ?>

            <?php
            $start_page = max(1, $current_page - 1);
            $end_page = min($total_pages, $current_page + 1);
            
            // Tampilkan halaman pertama jika tidak termasuk range
            if ($start_page > 1): ?>
                <a href="<?= $build_pagination_url(1) ?>" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#7F5A83]/80 text-white font-medium hover:bg-[#7F5A83] transition shadow-sm">
                    1
                </a>
                <?php if ($start_page > 2): ?>
                    <span class="text-gray-400 px-1">...</span>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <a href="<?= $build_pagination_url($i) ?>" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg font-medium transition shadow-sm <?= $i == $current_page ? 'bg-[#5a3d5c] text-white ring-2 ring-[#7F5A83]/50' : 'bg-[#7F5A83]/80 text-white hover:bg-[#7F5A83]' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>

            <?php if ($end_page < $total_pages): ?>
                <?php if ($end_page < $total_pages - 1): ?>
                    <span class="text-gray-400 px-1">...</span>
                <?php endif; ?>
                <a href="<?= $build_pagination_url($total_pages) ?>" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#7F5A83]/80 text-white font-medium hover:bg-[#7F5A83] transition shadow-sm">
                    <?= $total_pages ?>
                </a>
            <?php endif; ?>

            <?php if ($current_page < $total_pages): ?>
                <a href="<?= $build_pagination_url($current_page + 1) ?>" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#7F5A83]/80 text-white hover:bg-[#7F5A83] transition shadow-sm">
                    <i data-lucide="chevron-right" class="w-5 h-5"></i>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($pesan_gabung): ?>
    <div class="text-center mt-6">
        <p class="text-sm font-semibold <?= strpos($pesan_gabung, 'Berhasil') !== false ? 'text-green-600' : 'text-red-600' ?> flex items-center justify-center gap-2">
            <?php if (strpos($pesan_gabung, 'Berhasil') !== false): ?>
                <i data-lucide="check-circle" class="w-4 h-4"></i>
            <?php else: ?>
                <i data-lucide="x-circle" class="w-4 h-4"></i>
            <?php endif; ?>
            <?= htmlspecialchars($pesan_gabung) ?>
        </p>
    </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle klik pada card untuk preview (kecuali jika klik tombol)
    document.querySelectorAll('.forum-card-rekomendasi').forEach(function(card) {
        card.addEventListener('click', function(e) {
            // Jika yang diklik adalah button atau element di dalam button, jangan navigate
            if (e.target.closest('.btn-gabung-rekomendasi')) {
                return;
            }
            // Navigate ke preview
            const previewUrl = this.getAttribute('data-preview-url');
            if (previewUrl) {
                window.location.href = previewUrl;
            }
        });
    });

    // Handle semua tombol Gabung Forum di halaman ini
    document.querySelectorAll('.btn-gabung-rekomendasi').forEach(function(btn) {
        btn.addEventListener('click', async function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const forumId = this.getAttribute('data-forum-id');
            const forumNama = this.getAttribute('data-forum-nama') || 'forum ini';
            const isPrivate = this.getAttribute('data-is-private') === '1';
            
            if (!forumId) {
                alert('Forum ID tidak ditemukan!');
                return;
            }
            
            // Tampilkan konfirmasi sebelum bergabung
            const confirmMessage = `Apakah Anda yakin ingin bergabung ke forum "${forumNama}"?\n\nSetelah bergabung, forum ini akan muncul di tab "Forum Anda" dan Anda bisa menambah tugas serta berdiskusi.`;
            
            if (!confirm(confirmMessage)) {
                return; // User membatalkan
            }
            
            // Tampilkan loading state
            const originalText = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Memproses...';
            if (typeof lucide !== 'undefined') {
                setTimeout(() => lucide.createIcons(), 50);
            }
            
            try {
                // Join forum via AJAX
                const response = await fetch('<?= base_url('forum/join/') ?>' + forumId, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json'
                    }
                });
                
                const contentType = response.headers.get('content-type');
                
                if (contentType && contentType.includes('application/json')) {
                    const result = await response.json();
                    
                    if (result.success) {
                        // Success - tampilkan pesan sukses dan redirect ke tab Forum Anda
                        alert('✅ Berhasil bergabung dengan forum "' + forumNama + '"!\n\nAnda akan diarahkan ke tab Forum Anda.');
                        window.location.href = '<?= base_url('forum/list?tab=anda') ?>';
                    } else {
                        alert('❌ Gagal: ' + (result.message || 'Gagal bergabung dengan forum'));
                        this.disabled = false;
                        this.innerHTML = originalText;
                        if (typeof lucide !== 'undefined') {
                            setTimeout(() => lucide.createIcons(), 50);
                        }
                    }
                } else {
                    // HTML response - redirect ke tab Forum Anda
                    window.location.href = '<?= base_url('forum/list?tab=anda') ?>';
                }
            } catch (error) {
                console.error('Error:', error);
                alert('❌ Terjadi kesalahan: ' + error.message);
                this.disabled = false;
                this.innerHTML = originalText;
                if (typeof lucide !== 'undefined') {
                    setTimeout(() => lucide.createIcons(), 50);
                }
            }
        });
    });
});
</script>
<?= $this->endSection(); ?>