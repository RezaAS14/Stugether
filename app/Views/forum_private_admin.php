<?php
// Dummy PHP file (tidak ada fungsi backend nyata)
// Nanti bisa kamu sambungkan dengan database sesuai kebutuhan.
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

        .btn-primary {
            background-color: #7F5A83;
            color: white;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background-color 0.3s;
        }
        .btn-primary:hover {
            background-color: #6d4f73;
        }

        .btn-upload {
            background-color: #7F5A83;
            color: white;
            font-weight: 500;
            padding: 10px 20px;
            border-radius: 6px;
            text-align: center;
            transition: background-color 0.3s;
        }
        .btn-upload:hover {
            background-color: #6d4f73;
        }

        .btn-diskusi {
            position: fixed;
            bottom: 90px;
            right: 40px;
            background-color: #7F5A83;
            color: white;
            border-radius: 9999px;
            padding: 8px 18px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(0,0,0,0.2);
        }

        .kanban th {
            border: 1.5px solid #000000;
            background-color: #0D324D;
            color: white;
            text-align: center;
            padding: 10px;
        }
        .kanban td {
            border: 1.5px solid #000000;
            vertical-align: top;
            padding: 15px;
            height: 300px;
        }
    </style>
</head>
<body class="bg-white min-h-screen flex flex-col justify-between">

    <!-- Header -->
    <div class="bg-gradient-to-r from-[#0D324D] to-[#7F5A83] h-11 w-full"></div>

    <!-- Main Content -->
    <main class="flex-grow">
        <div class="max-w-6xl mx-auto px-6 mt-10">

            <!-- Judul + Kode Forum -->
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <h1 class="text-3xl font-bold text-black">Nama Forum</h1>
                    <button class="btn-primary text-sm"><i data-lucide="edit-3"></i>Edit</button>
                    <button class="btn-primary text-sm"><i data-lucide="users"></i>Anggota</button>
                </div>
                <p class="text-black text-lg font-semibold">(Kode Forum)</p>
            </div>

            <!-- Deskripsi -->
            <p class="text-gray-700 text-sm mb-6">
                Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.
                Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor
                in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident,
                sunt in culpa qui officia deserunt mollit anim id est laborum.
            </p>

            <!-- Tombol Upload -->
            <div class="mb-10">
                <button class="btn-upload w-full sm:w-3/3 mx-auto block">Lihat & Upload Media</button>
            </div>

            <!-- Progress Projek -->
            <h2 class="text-xl font-semibold mb-4 ml-6">Progress Projek</h2>

            <table class="kanban w-full border-collapse mb-10">
                <thead>
                    <tr>
                        <th>To Do</th>
                        <th>Doing</th>
                        <th>Done</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Tombol Diskusi -->
    <div class="btn-diskusi">
        <i data-lucide="message-circle"></i>
        <span>Diskusi</span>
    </div>

    <!-- Footer -->
    <footer class="bg-gradient-to-r from-[#0D324D] to-[#7F5A83] w-full h-20 flex items-center justify-center mt-10">
        <p class="text-white text-sm">© 2025 Forum Kolaborasi - TRPL C 23.</p>
    </footer>

    <script>
        lucide.createIcons();
    </script>

</body>
</html>
