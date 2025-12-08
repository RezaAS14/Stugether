<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Stugether</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= base_url('assets/logo/favicon-96x96.png') ?>" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/logo/favicon.svg') ?>" />
    <link rel="shortcut icon" href="<?= base_url('assets/logo/favicon.ico') ?>" />
    <link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('assets/logo/apple-touch-icon.png') ?>" />
    <link rel="manifest" href="<?= base_url('assets/logo/site.webmanifest') ?>" />
    <style>
        /* Palet Warna: Dark Blue (#0D324D) dan Soft Purple (#7F5A83) */
        body { 
            font-family: 'Poppins', sans-serif; 
            background: linear-gradient(135deg, #f0f4f8 0%, #e0e7ee 100%); 
        }
        .bg-custom-gradient {
            /* STATIS: Menghilangkan transisi dan hover */
            background: linear-gradient(145deg, #7F5A83 0%, #0D324D 100%); 
        }
        /* STATIS: Menghilangkan efek hover pada gradient/tombol */
        .bg-custom-gradient:hover {
             background: linear-gradient(145deg, #7F5A83 0%, #0D324D 100%); 
        }
        .input-focus-style:focus {
            /* Efek fokus tetap dipertahankan untuk kegunaan (bukan animasi) */
            border-color: #7F5A83 !important;
            box-shadow: 0 0 0 4px rgba(127, 90, 131, 0.3) !important; 
            outline: none;
            transition: none !important; /* Memastikan tidak ada transisi pada fokus */
        }
        .flash-message {
            /* Animasi Fade Out pada JS tetap dipertahankan untuk menghilangkan pesan */
            transition: opacity 0.5s ease-out; 
        }
        /* Styling untuk card */
        .login-card {
            background-color: white;
            padding: 2.5rem 3rem; 
            border-radius: 1.5rem; 
            box-shadow: 0 20px 25px -5px rgba(13, 50, 77, 0.1), 0 10px 10px -5px rgba(13, 50, 77, 0.04);
            border-top: 6px solid #7F5A83; 
            /* STATIS: Menghilangkan transisi pada card */
            transition: none !important;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    
    <div class="login-card w-full max-w-md">
        
        <div class="text-center mb-10">
            <h1 class="text-4xl font-extrabold text-[#0D324D] mb-2">👋Login</h1>
            <p class="text-gray-500 text-base">Stugether - Tempat diskusi akademik Anda.</p>
        </div>

        <?php if (!empty($error)): ?>
        <div class="flash-message bg-red-100 border-l-4 border-red-500 text-red-800 p-4 rounded-lg relative mb-6 flex items-start gap-3 text-sm shadow-md">
            <i data-lucide="alert-triangle" class="w-5 h-5 flex-shrink-0 mt-0.5 text-red-600"></i>
            <span class="block font-medium"><?= $error ?></span>
        </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
        <div class="flash-message bg-green-100 border-l-4 border-green-500 text-green-800 p-4 rounded-lg relative mb-6 flex items-start gap-3 text-sm shadow-md">
            <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0 mt-0.5 text-green-600"></i>
            <span class="block font-medium"><?= $success ?></span>
        </div>
        <?php endif; ?>
        
        <form action="<?= url_to('process_login') ?>" method="POST" class="space-y-6">
            
            <div>
                <label for="email" class="block text-sm font-bold text-gray-700 mb-2">Alamat Email</label>
                <div class="relative">
                    <i data-lucide="mail" class="absolute left-4 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400"></i>
                    <input type="email" id="email" name="email" required
                        class="input-focus-style pl-12 pr-4 py-3.5 w-full border border-gray-300 rounded-xl bg-gray-50 text-gray-800"
                        placeholder="contoh@student.ac.id" value="<?= old('email') ?>">
                </div>
            </div>

            <div>
                <label for="password" class="block text-sm font-bold text-gray-700 mb-2">Kata Sandi</label>
                <div class="relative">
                    <i data-lucide="lock" class="absolute left-4 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400"></i>
                    <input type="password" id="password" name="password" required
                        class="input-focus-style pl-12 pr-12 py-3.5 w-full border border-gray-300 rounded-xl bg-gray-50 text-gray-800"
                        placeholder="Masukkan kata sandi Anda">
                    <button type="button" id="togglePassword" title="Lihat Kata Sandi" class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-[#7F5A83] p-1">
                        <i data-lucide="eye" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <button type="submit" 
                class="bg-custom-gradient text-white font-extrabold text-lg py-3.5 px-4 w-full rounded-xl shadow-xl flex items-center justify-center gap-3 mt-8">
                <i data-lucide="log-in" class="w-5 h-5"></i> Masuk Akun
            </button>
        </form>
    </div>
    
    <script>
        // Memastikan semua ikon Lucide dibuat
        lucide.createIcons();

        // Toggle Password Visibility Logic (Fungsionalitas tetap, tidak ada animasi)
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        if (togglePassword && passwordInput) {
            togglePassword.addEventListener('click', function () {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // Memperbarui ikon
                const iconElement = this.querySelector('i');
                const newIcon = type === 'text' ? 'eye-off' : 'eye';
                iconElement.setAttribute('data-lucide', newIcon);
                lucide.createIcons(); 
            });
        }

        // JS: Auto-hide flash messages after 3 seconds (3000ms) - Transisi opacity dipertahankan untuk menghilangkan pesan secara halus
        document.addEventListener('DOMContentLoaded', () => {
            const flashMessages = document.querySelectorAll('.flash-message');
            flashMessages.forEach(message => {
                setTimeout(() => {
                    message.style.opacity = '0';
                    
                    setTimeout(() => {
                        message.style.display = 'none';
                    }, 500); 
                }, 3000);
            });
        });
    </script>
</body>
</html>