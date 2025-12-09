<!DOCTYPE html> 
<html lang="id"> 
<head> 
    <meta charset="UTF-8"> 
    <title><?= $title ?? 'Stugether Forum' ?></title> 
    <script src="https://cdn.tailwindcss.com"></script> 
    <script src="https://unpkg.com/lucide@latest"></script> 
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet"> 
    <link rel="icon" type="image/png" href="<?= base_url('assets/logo/favicon-96x96.png') ?>" sizes="96x96" /> 
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/logo/favicon.svg') ?>" /> 
    <link rel="shortcut icon" href="<?= base_url('assets/logo/favicon.ico') ?>" /> 
    <link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('assets/logo/apple-touch-icon.png') ?>" /> 
    <link rel="manifest" href="<?= base_url('assets/logo/site.webmanifest') ?>" /> 
    <style> 
        body { font-family: 'Poppins', sans-serif; } 
        .bg-gradient-navbar { 
            background: linear-gradient(50deg, #0D324D 0%, #1a4a5c 50%, #7F5A83 100%); 
        } 
        .search-highlight { 
            background-color: #FFEB3B; 
            padding: 2px 0; 
        } 
        .flash-message-success, .flash-message-error { 
            transition: opacity 0.5s ease-out; 
        } 
    </style> 
</head> 
<body class="bg-white min-h-screen flex flex-col justify-between"> 

    <header class="bg-gradient-to-r from-[#0D324D] z-50 to-[#7F5A83] shadow-lg sticky top-0 z-10 w-full"> 
        <div class="w-full px-6 h-16 flex items-center justify-between"> 
            <div class="flex items-center gap-4"> 
                <a href="<?= url_to('forum') ?>" 
                   class="text-white text-2xl md:text-3xl font-bold tracking-wider hover:opacity-90 transition-opacity">
                    Stugether
                </a> 
                <div class="h-6 w-px bg-white/70 hidden sm:block"></div>
                <span class="text-white text-lg md:text-xl font-semibold hidden sm:inline-block"><?= $page_subtitle ?? 'Forum Diskusi' ?></span> 
            </div> 
             
            <nav class="flex items-center gap-4"> 
                <!-- User Profile -->
                <div class="flex items-center gap-2 text-white">
                    <div class="w-8 h-8 bg-white/20 rounded-full flex items-center justify-center">
                        <i data-lucide="user" class="w-4 h-4"></i>
                    </div>
                    <span class="text-sm font-medium hidden sm:inline-block"><?= esc($user_name ?? 'User') ?></span>
                </div>
                <a href="<?= url_to('logout') ?>" 
                   class="bg-[#7F5A83] text-white font-semibold text-sm px-5 py-2.5 
                          rounded-lg shadow-md hover:bg-[#9D6FA5] hover:shadow-xl hover:scale-105 transition-all flex items-center 
                          gap-2">
                    <i data-lucide="log-out" class="w-4 h-4"></i> 
                    <span>Keluar</span>
                </a> 
            </nav> 
        </div> 
    </header> 

    <main class="flex-grow"> 
        <?= $this->renderSection('forum') ?> 
    </main> 


    <footer class="bg-gradient-to-r from-[#0D324D] to-[#7F5A83] 
w-full h-16 flex items-center justify-center mt-10 shadow-inner"> 
        <p class="text-white text-sm font-light">© 2025 Stugether Forum - TRPL C 23. Forum Kolaborasi Terbaik.</p> 
    </footer> 

    <div id="modalBuatForum" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-50"> 
        <div class="bg-white w-[700px] rounded-lg shadow-lg"> 
            <div class="bg-gradient-to-r from-[#7F5A83] to-[#0D324D] text-white text-center py-3 rounded-t-lg font-semibold text-xl"> 
                Buat Forum Baru 
            </div> 
            <form method="POST" action="<?= url_to('forum_create') ?>" class="p-6 space-y-5 text-black" id="formBuatForum">
                <?= csrf_field() ?>
                <div class="flex items-center"> 
                    <label class="w-48 font-semibold">Nama Forum</label>
                    <span class="mx-2">:</span>
                    <input type="text" name="nama" required class="border border-gray-300 px-3 py-2 rounded-md flex-grow"> 
                </div> 
                <div class="flex items-start"> 
                    <label class="w-48 font-semibold mt-1">Deskripsi Forum</label>
                    <span class="mx-2 mt-1">:</span>
                    <textarea rows="4" name="deskripsi" required class="border border-gray-300 px-3 py-2 rounded-md flex-grow"></textarea> 
                </div> 
                <div class="flex items-center"> 
                    <label class="w-48 font-semibold">Jenis Forum</label>
                    <span class="mx-2">:</span> 
                    <div class="flex items-center gap-8"> 

                        <label class="flex items-center 
gap-1"><input type="radio" name="jenis" value="publik" checked> 
Publik</label> 
                        <label class="flex items-center gap-2"> 
                            <input type="radio" name="jenis" value="privat"> Privat  
                            <i data-lucide="lock" class="w-4 h-4 text-gray-600 -mt-[1px]"></i> 
                        </label> 
                    </div> 
                </div> 
                <div id="infoKodePrivat" style="display:none;" class="bg-blue-50 border border-blue-200 rounded-md p-3 flex items-start gap-2">
                    <i data-lucide="info" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                    <p class="text-sm text-blue-800">
                        <strong>Forum Privat:</strong> Kode undangan akan dibuat otomatis. Anda bisa melihat dan membagikan kode setelah forum dibuat.
                    </p>
                </div> 
                <div class="flex items-center"> 
                    <label class="w-48 font-semibold">Izinkan peserta upload media</label>
                    <span class="mx-2">:</span>
                    <div class="flex items-center gap-8"> 

                        <label class="flex items-center gap-1"><input type="radio" name="upload" value="ya" checked> Ya</label> 

                        <label class="flex items-center gap-1"><input type="radio" name="upload" value="tidak"> Tidak</label> 
                    </div> 
                </div> 
                <div class="flex justify-end pt-4"> 

                    <button type="button" id="btnTutupModalBuat" class="bg-gray-300 
text-black px-5 py-2 rounded-md mr-3 
hover:bg-gray-400">Batal</button> 
                    <button type="submit" id="btnSubmitForum" class="bg-[#7F5A83] text-white px-6 py-2 rounded-md hover:opacity-90">Submit</button> 
                </div> 
            </form>
        </div> 
    </div> 

    <div id="modalGabung" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-50"> 
        <div class="bg-white rounded-lg w-[500px] shadow-lg overflow-hidden"> 
            <div class="bg-gradient-to-r from-[#7F5A83] to-[#0D324D] text-center py-4 text-white font-semibold text-xl"> 
                Gabung Forum Privat dengan Kode
            </div> 
            <form method="POST" action="<?= url_to('forum_join_code') ?>" class="p-6 flex flex-col items-center gap-5" id="formGabungKode">
                <?= csrf_field() ?>
                <input type="hidden" name="current_tab" id="currentTabGabung" value="rekomendasi">
                <input type="text" name="kode_forum" placeholder="Masukkan Kode Undangan" 

                    class="border border-gray-300 rounded-md w-full 
px-4 py-2 text-center focus:outline-none focus:ring-2 
focus:ring-[#7F5A83]" required> 
                <div class="flex justify-center gap-3 w-full"> 

                    <button type="button" id="btnTutupModalGabung"
class="bg-gray-300 text-black px-6 py-2 rounded-md hover:bg-gray-400 
transition">Tutup</button> 

                    <button type="submit" class="bg-[#7F5A83] 
text-white px-6 py-2 rounded-md hover:opacity-90 
transition">Gabung</button> 
                </div> 
            </form> 
        </div> 
    </div> 

    <script> 
        lucide.createIcons(); 
        const modalBuat = document.getElementById('modalBuatForum'); 
        const formBuatForum = document.getElementById('formBuatForum');
        
        document.getElementById('btnBuatForum').onclick = () => {
            modalBuat.classList.remove('hidden');
            formBuatForum.reset();
            setTimeout(() => lucide.createIcons(), 100);
        };
        
        document.getElementById('btnTutupModalBuat').onclick = () => {
            modalBuat.classList.add('hidden');
            formBuatForum.reset();
        };
        
        // Handle form submission dengan AJAX
        if (formBuatForum) {
            formBuatForum.addEventListener('submit', async function(e) {
                e.preventDefault(); // Prevent default form submission
                
                const submitBtn = document.getElementById('btnSubmitForum');
                const originalText = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Membuat...';
                setTimeout(() => lucide.createIcons(), 50);
                
                // Get form data
                const formData = new FormData(formBuatForum);
                
                // Validate
                const nama = formData.get('nama')?.trim();
                const deskripsi = formData.get('deskripsi')?.trim();
                
                if (!nama || !deskripsi) {
                    alert('Nama dan deskripsi forum harus diisi!');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                    setTimeout(() => lucide.createIcons(), 50);
                    return;
                }
                
                try {
                    // Submit via AJAX - menggunakan FormData untuk menjaga CSRF token
                    const response = await fetch('<?= url_to('forum_create') ?>', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    
                    // Check response type
                    const contentType = response.headers.get('content-type');
                    
                    if (contentType && contentType.includes('application/json')) {
                        // JSON response (AJAX mode)
                        const result = await response.json();
                        
                        if (result.success) {
                            // Success - close modal and redirect
                            modalBuat.classList.add('hidden');
                            formBuatForum.reset();
                            window.location.href = result.redirect_url || '<?= url_to('forum_list') ?>?tab=anda&page=1&_t=' + Date.now();
                        } else {
                            // Error
                            alert('Error: ' + (result.message || 'Gagal membuat forum'));
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalText;
                            setTimeout(() => lucide.createIcons(), 50);
                        }
                    } else {
                        // HTML response (normal form submission fallback)
                        // If redirected, follow redirect
                        if (response.redirected || response.status === 302) {
                            modalBuat.classList.add('hidden');
                            formBuatForum.reset();
                            window.location.href = response.url || '<?= url_to('forum_list') ?>?tab=anda&page=1&_t=' + Date.now();
                        } else {
                            // Try to get response text for error
                            const text = await response.text();
                            alert('Error: Gagal membuat forum');
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalText;
                            setTimeout(() => lucide.createIcons(), 50);
                        }
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat membuat forum: ' + error.message);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                    setTimeout(() => lucide.createIcons(), 50);
                }
            });
        } 
        // Toggle info Kode Privat berdasarkan jenis forum
        (function(){
            const radiosJenis = document.querySelectorAll('input[name="jenis"]');
            const infoKode = document.getElementById('infoKodePrivat');
            const toggle = () => {
                const isPrivat = Array.from(radiosJenis).some(r => r.checked && r.value === 'privat');
                infoKode.style.display = isPrivat ? 'flex' : 'none';
                setTimeout(() => lucide.createIcons(), 50);
            };
            radiosJenis.forEach(r => r.addEventListener('change', toggle));
            toggle();
        })();
        const modalGabungKode = document.getElementById('modalGabung'); 
        const formGabungKode = document.getElementById('formGabungKode');
        
        const resetFormGabung = () => {
            if (formGabungKode) {
                formGabungKode.reset();
                const submitBtn = formGabungKode.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Gabung';
                }
            }
        };
        
        document.getElementById('btnGabungKode').onclick = () => {
            // Set current tab dari URL atau default ke rekomendasi
            const urlParams = new URLSearchParams(window.location.search);
            const currentTab = urlParams.get('tab') || 'rekomendasi';
            document.getElementById('currentTabGabung').value = currentTab;
            resetFormGabung();
            modalGabungKode.classList.remove('hidden');
            setTimeout(() => lucide.createIcons(), 100);
        };
        
        // Handle form submission dengan AJAX
        if (formGabungKode) {
            formGabungKode.addEventListener('submit', async function(e) {
                e.preventDefault(); // Prevent default form submission
                
                const submitBtn = formGabungKode.querySelector('button[type="submit"]');
                const originalText = submitBtn ? submitBtn.innerHTML : 'Gabung';
                
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Memproses...';
                    setTimeout(() => lucide.createIcons(), 50);
                }
                
                // Get form data
                const formData = new FormData(formGabungKode);
                const kode_forum = formData.get('kode_forum')?.trim();
                const current_tab = formData.get('current_tab') || 'rekomendasi';
                
                // Validate
                if (!kode_forum) {
                    alert('Kode undangan tidak boleh kosong!');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalText;
                        setTimeout(() => lucide.createIcons(), 50);
                    }
                    return;
                }
                
                try {
                    // Submit via AJAX
                    const response = await fetch('<?= url_to('forum_join_code') ?>', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    
                    // Check response type
                    const contentType = response.headers.get('content-type');
                    
                    if (contentType && contentType.includes('application/json')) {
                        // JSON response (AJAX mode)
                        const result = await response.json();
                        
                        if (result.success) {
                            // Success - close modal and redirect ke forum list dulu
                            modalGabungKode.classList.add('hidden');
                            formGabungKode.reset();
                            
                            // Selalu redirect ke forum list (tab "Forum Anda") dulu
                            const redirectUrl = result.redirect_url || '<?= url_to('forum_list') ?>?tab=anda&_t=' + Date.now();
                            window.location.href = redirectUrl;
                        } else {
                            // Error
                            alert('Error: ' + (result.message || 'Gagal bergabung dengan forum'));
                            if (submitBtn) {
                                submitBtn.disabled = false;
                                submitBtn.innerHTML = originalText;
                                setTimeout(() => lucide.createIcons(), 50);
                            }
                        }
                    } else {
                        // HTML response (normal form submission fallback)
                        // If redirected, follow redirect
                        if (response.redirected || response.status === 302) {
                            modalGabungKode.classList.add('hidden');
                            formGabungKode.reset();
                            window.location.href = response.url || '<?= url_to('forum_list') ?>?tab=' + current_tab;
                        } else {
                            // Try to get response text for error
                            const text = await response.text();
                            alert('Error: Gagal bergabung dengan forum');
                            if (submitBtn) {
                                submitBtn.disabled = false;
                                submitBtn.innerHTML = originalText;
                                setTimeout(() => lucide.createIcons(), 50);
                            }
                        }
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat bergabung dengan forum: ' + error.message);
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalText;
                        setTimeout(() => lucide.createIcons(), 50);
                    }
                }
            });
        }
        
        // Reset form saat modal ditutup
        const btnTutupModalGabung = document.getElementById('btnTutupModalGabung');
        if (btnTutupModalGabung) {
            btnTutupModalGabung.addEventListener('click', () => {
                modalGabungKode.classList.add('hidden');
                resetFormGabung();
            });
        }
        document.addEventListener('click', async (e) => {
            // Handle tombol Gabung Forum dari list
            const btnGabungForum = e.target.closest('.btn-gabung-forum');
            
            if (btnGabungForum) {
                e.preventDefault();
                
                const forumId = btnGabungForum.getAttribute('data-forum-id');
                const forumNama = btnGabungForum.getAttribute('data-forum-nama') || 'forum ini';
                const isMember = btnGabungForum.getAttribute('data-is-member') === '1';
                const isPrivate = btnGabungForum.getAttribute('data-is-private') === '1';
                
                if (!forumId) {
                    alert('Forum ID tidak ditemukan!');
                    return;
                }
                
                // Jika sudah menjadi anggota (forum ada di "Forum Anda"), langsung redirect ke detail
                if (isMember) {
                    window.location.href = '<?= base_url('forum/') ?>' + forumId;
                    return;
                }
                
                // Tampilkan konfirmasi sebelum bergabung
                const confirmMessage = `Apakah Anda yakin ingin bergabung dengan forum "${forumNama}"?\n\nSetelah bergabung, forum ini akan muncul di tab "Forum Anda".`;
                if (!confirm(confirmMessage)) {
                    return; // User membatalkan
                }
                
                // Untuk forum publik ATAU privat yang belum digabung, perlu join via API
                // Tampilkan loading state
                const originalText = btnGabungForum.innerHTML;
                btnGabungForum.disabled = true;
                btnGabungForum.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Memproses...';
                setTimeout(() => lucide.createIcons(), 50);
                
                try {
                    // Join forum via AJAX - akan mendaftarkan user sebagai anggota forum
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
                            // Success - redirect ke tab Forum Anda
                            window.location.href = '<?= base_url('forum/list?tab=anda') ?>';
                        } else {
                            alert('Error: ' + (result.message || 'Gagal bergabung dengan forum'));
                            btnGabungForum.disabled = false;
                            btnGabungForum.innerHTML = originalText;
                            setTimeout(() => lucide.createIcons(), 50);
                        }
                    } else {
                        // HTML response - redirect ke tab Forum Anda
                        window.location.href = '<?= base_url('forum/list?tab=anda') ?>';
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat bergabung dengan forum: ' + error.message);
                    btnGabungForum.disabled = false;
                    btnGabungForum.innerHTML = originalText;
                    setTimeout(() => lucide.createIcons(), 50);
                }
                return;
            }
            
            // Cek apakah yang diklik adalah button atau elemen di dalamnya
            const btnGabungPublik = e.target.closest('.btn-gabung-publik');
            const btnGabungPrivat = e.target.closest('.btn-gabung-privat');
            
            if (btnGabungPublik) {
                const forumId = btnGabungPublik.getAttribute('data-id');
                const forumNama = btnGabungPublik.getAttribute('data-nama');
                
                // Redirect langsung untuk gabung forum publik
                window.location.href = '<?= base_url('forum/join/') ?>' + forumId;
            }

            if (btnGabungPrivat) {
                const forumId = btnGabungPrivat.getAttribute('data-id');
                
                // Set current tab dari URL atau default ke rekomendasi
                const urlParams = new URLSearchParams(window.location.search);
                const currentTab = urlParams.get('tab') || 'rekomendasi';
                document.getElementById('currentTabGabung').value = currentTab;
                
                modalGabungKode.classList.remove('hidden');
                lucide.createIcons(); // Refresh icons setelah modal muncul
            }
        });

        document.addEventListener('DOMContentLoaded', () => { 
            // Refresh icons untuk semua elemen
            lucide.createIcons();
            
            const flashMessages = document.querySelectorAll('.flash-message-success, .flash-message-error'); 
            const duration = 5000; // 5 detik untuk pesan sukses/error

            flashMessages.forEach(message => { 
                setTimeout(() => { 
                    message.style.opacity = '0'; 
                    setTimeout(() => { 
                        message.style.display = 'none'; 
                    }, 500);  
                }, duration);  
            }); 
        }); 
    </script> 
</body> 
</html>