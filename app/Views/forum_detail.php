<?= $this->extend('layout/template'); ?> 
<?= $this->section('forum'); ?>

<div class="max-w-6xl mx-auto px-6 mt-10">

    <?php if (!empty($success_message)): ?>
        <div class="flash-message-success bg-green-100 border border-green-400 text-green-700 px-6 py-4 rounded-lg mb-6 flex items-center gap-2">
            <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
            <span><?= htmlspecialchars($success_message) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-6 py-4 rounded-lg mb-6">
            <p class="font-semibold">Error: <?= htmlspecialchars($error) ?></p>
            <a href="<?= url_to('forum_list') ?>" class="text-red-600 hover:text-red-800 underline mt-2 inline-block">← Kembali ke Daftar Forum</a>
        </div>
    <?php else: ?>
        <!-- Header Forum -->
        <div class="mb-8">
            <div class="flex justify-between items-start mb-6">
                <a href="<?= url_to('forum_list') ?>" class="inline-flex items-center gap-2 text-[#7F5A83] hover:text-[#0D324D] font-semibold">
                    <i data-lucide="chevron-left" class="w-5 h-5"></i> Kembali
                </a>
                <div class="flex items-center gap-3">
                    <?php if (!empty($is_creator) && $is_creator): ?>
                        <button onclick="openEditForumModal()" class="bg-[#7F5A83] text-white px-3 py-1 rounded-full text-sm font-semibold flex items-center gap-1 hover:opacity-90 transition">
                            <i data-lucide="edit-2" class="w-4 h-4"></i> Edit
                        </button>
                        <button onclick="openMembersModal()" class="bg-[#7F5A83] text-white px-3 py-1 rounded-full text-sm font-semibold flex items-center gap-1 hover:opacity-90 transition">
                            <i data-lucide="users" class="w-4 h-4"></i> Anggota
                        </button>
                    <?php elseif (!empty($forum['private']) && $forum['private']): ?>
                        <!-- Tombol Keluar Forum hanya untuk forum privat (bukan creator) -->
                        <button onclick="leaveForumConfirm()" class="bg-[#D14040] text-white px-3 py-1 rounded-full text-sm font-semibold flex items-center gap-1 hover:opacity-90 transition">
                            <i data-lucide="log-out" class="w-4 h-4"></i> Keluar Forum
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Nama Forum dan Deskripsi -->
            <div class="mb-6">
                <h1 class="text-3xl font-bold text-black mb-2"><?= htmlspecialchars($forum['nama'] ?? 'Forum') ?></h1>
                <p class="text-gray-700 mb-4 leading-relaxed"><?= htmlspecialchars($forum['deskripsi'] ?? '') ?></p>
                <a href="<?= base_url('forum/' . ($forum['forum_id'] ?? '') . '/media-notes') ?>" class="w-full bg-gradient-to-r from-[#7F5A83] to-[#9D6FA5] text-white py-3 rounded-lg font-semibold text-lg flex items-center justify-center gap-2 hover:shadow-lg hover:scale-105 transition-all">
                    <i data-lucide="image" class="w-5 h-5"></i> Lihat Media & Catatan
                </a>
            </div>
            <div class="grid grid-cols-5 gap-6 text-sm text-gray-700 mb-8">
                <div>
                    <div class="font-semibold">Pembuat</div>
                    <div><?= $forum['pembuat'] ?></div>
                </div>
                <div>
                    <div class="font-semibold">Jumlah Anggota</div>
                    <div><?= $forum['jumlah_anggota'] ?? $forum['members_count'] ?? 0 ?> orang</div>
                </div>
                <div>
                    <div class="font-semibold">Dibuat</div>
                    <div>
                        <?php 
                        $createdAt = $forum['created_at'] ?? date('Y-m-d H:i:s');
                        try {
                            // Handle format tanggal dari API (bisa string atau object)
                            if (is_string($createdAt)) {
                                echo date('d M Y', strtotime($createdAt));
                            } else {
                                echo date('d M Y');
                            }
                        } catch (Exception $e) {
                            echo date('d M Y');
                        }
                        ?>
                    </div>
                </div>
                <div>
                    <div class="font-semibold">Tipe</div>
                    <div><?= $forum['private'] ? 'Privat' : 'Publik' ?></div>
                </div>
                <div>
                    <div class="font-semibold">Kode Undangan</div>
                    <div>
                        <?php if ($forum['private'] && $forum['kode_undangan']): ?>
                            <code class="font-mono font-bold text-[#7F5A83] bg-gray-100 px-2 py-1 rounded cursor-pointer hover:bg-gray-200 transition" onclick="copyToClipboard('<?= htmlspecialchars($forum['kode_undangan']) ?>')" title="Klik untuk copy">
                                <?= htmlspecialchars($forum['kode_undangan']) ?>
                            </code>
                        <?php else: ?>
                            <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($is_preview) && $is_preview && empty($is_creator)): ?>
        <!-- Preview Mode Banner -->
        <div class="bg-gradient-to-r from-amber-50 to-orange-50 border-2 border-amber-300 rounded-xl p-5 mb-8 shadow-sm">
            <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-amber-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <i data-lucide="eye" class="w-6 h-6 text-amber-600"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-amber-800 text-lg">Mode Preview</h3>
                        <p class="text-amber-700 text-sm">Anda sedang melihat forum ini sebagai pengunjung. Gabung forum untuk bisa menambah tugas dan berdiskusi.</p>
                    </div>
                </div>
                <button 
                    id="btnGabungPreview"
                    class="btn-gabung-preview bg-gradient-to-r from-[#7F5A83] to-[#9D6FA5] text-white px-6 py-3 rounded-lg font-semibold flex items-center gap-2 hover:shadow-lg hover:scale-105 transition-all flex-shrink-0"
                    data-forum-id="<?= $forum['forum_id'] ?>"
                    data-forum-nama="<?= htmlspecialchars($forum['nama']) ?>"
                    data-is-private="<?= $forum['private'] ? '1' : '0' ?>"
                >
                    <i data-lucide="log-in" class="w-4 h-4"></i> Gabung Forum
                </button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Progress Projek dengan Kanban Board -->
        <div class="mb-8">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-black">Progress Projek</h2>
                <?php if (!empty($can_add_task)): ?>
                    <button id="btnTambahTask" class="bg-[#7F5A83] text-white px-6 py-2 rounded-lg flex items-center gap-2 hover:opacity-90 transition">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i> Tambah Tugas
                    </button>
                <?php endif; ?>
            </div>

            <!-- Kanban Board -->
            <div class="bg-white border border-gray-300 rounded-lg overflow-hidden mb-8">
                <!-- Header Row -->
                <div class="grid grid-cols-3 border-b border-gray-300">
                    <div class="bg-[#0D324D] text-white py-3 px-4 border-r border-gray-300">
                        <h3 class="text-lg font-bold text-center">To Do</h3>
                    </div>
                    <div class="bg-[#0D324D] text-white py-3 px-4 border-r border-gray-300">
                        <h3 class="text-lg font-bold text-center">Doing</h3>
                    </div>
                    <div class="bg-[#0D324D] text-white py-3 px-4">
                        <h3 class="text-lg font-bold text-center">Done</h3>
                    </div>
                </div>
                <!-- Content Row -->
                <div class="grid grid-cols-3">
                    <!-- To Do Column -->
                    <div class="border-r border-gray-300">
                        <div id="kanban-todo" class="space-y-3 min-h-96 bg-white p-4" style="min-height: 400px;">
                        <?php if (!empty($tasks)): ?>
                            <?php foreach ($tasks as $task): ?>
                                <?php if ($task['status'] === 'todo'): ?>
                                    <div class="kanban-card bg-white p-4 rounded-lg shadow <?= !empty($can_add_task) ? 'cursor-move' : 'cursor-default' ?> hover:shadow-md transition border border-gray-200" draggable="<?= !empty($can_add_task) ? 'true' : 'false' ?>" data-task-id="<?= $task['task_id'] ?? $task['kanban_id'] ?>">
                                        <div class="flex justify-between items-start mb-2">
                                            <h4 class="font-semibold text-[#0D324D] flex-1"><?= htmlspecialchars($task['judul'] ?? $task['title'] ?? '') ?></h4>
                                            <?php if (!empty($can_add_task)): ?>
                                                <div class="flex gap-1">
                                                    <button onclick="editTask(<?= $task['task_id'] ?? $task['kanban_id'] ?>)" class="text-blue-600 hover:text-blue-800" title="Edit">
                                                        <i data-lucide="edit-2" class="w-4 h-4"></i>
                                                    </button>
                                                    <button onclick="deleteTask(<?= $task['task_id'] ?? $task['kanban_id'] ?>)" class="text-red-600 hover:text-red-800" title="Hapus">
                                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                    </button>
                                                </div>
                            <?php endif; ?>
                        </div>
                        <p class="text-sm text-gray-600 mb-2"><?= htmlspecialchars($task['deskripsi'] ?? $task['description'] ?? '') ?></p>
                        <?php if (!empty($task['tenggat_waktu'])): ?>
                            <div class="text-xs text-orange-600 mb-2 flex items-center gap-1">
                                <i data-lucide="calendar" class="w-3 h-3"></i>
                                <span>Deadline: <?= date('d M Y', strtotime($task['tenggat_waktu'])) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($task['reminder']['title'])): ?>
                            <div class="text-xs text-purple-600 mb-2 flex items-center justify-between gap-2 bg-purple-50 px-2 py-1 rounded">
                                <div class="flex items-center gap-1 flex-1">
                                    <i data-lucide="bell" class="w-3 h-3"></i>
                                    <span class="font-medium"><?= htmlspecialchars($task['reminder']['title']) ?></span>
                                    <?php if (!empty($task['reminder']['waktu'])): ?>
                                        <span class="text-purple-500">• <?= date('d M Y H:i', strtotime($task['reminder']['waktu'])) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($can_add_task) && !empty($task['reminder']['reminder_id'])): ?>
                                    <button onclick="deleteReminder(<?= $task['task_id'] ?? $task['kanban_id'] ?>, <?= $task['reminder']['reminder_id'] ?>)" class="text-red-500 hover:text-red-700" title="Hapus Reminder">
                                        <i data-lucide="x" class="w-3 h-3"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <?php if (!empty($can_add_task) && !empty($task['tenggat_waktu'])): ?>
                                <div class="text-xs mb-2">
                                    <button onclick="openReminderModal(<?= $task['task_id'] ?? $task['kanban_id'] ?>)" class="text-purple-600 hover:text-purple-800 flex items-center gap-1 hover:bg-purple-50 px-2 py-1 rounded transition">
                                        <i data-lucide="bell-plus" class="w-3 h-3"></i>
                                        <span>Tambah Reminder</span>
                                    </button>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if (!empty($task['file_url'])): ?>
                            <div class="text-xs text-blue-600 mb-2 flex items-center gap-1">
                                <i data-lucide="file" class="w-3 h-3"></i>
                                <a href="<?= htmlspecialchars($task['file_url']) ?>" target="_blank" class="hover:underline">Lihat File</a>
                            </div>
                        <?php endif; ?>
                        <div class="text-xs text-gray-500 mt-2 pt-2 border-t border-gray-200">
                            <i data-lucide="calendar" class="w-3 h-3 inline"></i> Dibuat: <?= date('d M Y', strtotime($task['created_at'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
                    </div>
                    </div>

                    <!-- Doing Column -->
                    <div class="border-r border-gray-300">
                        <div id="kanban-doing" class="space-y-3 min-h-96 bg-white p-4" style="min-height: 400px;">
                        <?php if (!empty($tasks)): ?>
                            <?php foreach ($tasks as $task): ?>
                                <?php if ($task['status'] === 'doing'): ?>
                                    <div class="kanban-card bg-white p-4 rounded-lg shadow <?= !empty($can_add_task) ? 'cursor-move' : 'cursor-default' ?> hover:shadow-md transition border border-gray-200" draggable="<?= !empty($can_add_task) ? 'true' : 'false' ?>" data-task-id="<?= $task['task_id'] ?? $task['kanban_id'] ?>">
                                        <div class="flex justify-between items-start mb-2">
                                            <h4 class="font-semibold text-[#0D324D] flex-1"><?= htmlspecialchars($task['judul'] ?? $task['title'] ?? '') ?></h4>
                                            <?php if (!empty($can_add_task)): ?>
                                                <div class="flex gap-1">
                                                    <button onclick="editTask(<?= $task['task_id'] ?? $task['kanban_id'] ?>)" class="text-blue-600 hover:text-blue-800" title="Edit">
                                                        <i data-lucide="edit-2" class="w-4 h-4"></i>
                                                    </button>
                                                    <button onclick="deleteTask(<?= $task['task_id'] ?? $task['kanban_id'] ?>)" class="text-red-600 hover:text-red-800" title="Hapus">
                                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                    </button>
                                                </div>
                            <?php endif; ?>
                        </div>
                        <p class="text-sm text-gray-600 mb-2"><?= htmlspecialchars($task['deskripsi'] ?? $task['description'] ?? '') ?></p>
                        <?php if (!empty($task['tenggat_waktu'])): ?>
                            <div class="text-xs text-orange-600 mb-2 flex items-center gap-1">
                                <i data-lucide="calendar" class="w-3 h-3"></i>
                                <span>Deadline: <?= date('d M Y', strtotime($task['tenggat_waktu'])) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($task['reminder']['title'])): ?>
                            <div class="text-xs text-purple-600 mb-2 flex items-center justify-between gap-2 bg-purple-50 px-2 py-1 rounded">
                                <div class="flex items-center gap-1 flex-1">
                                    <i data-lucide="bell" class="w-3 h-3"></i>
                                    <span class="font-medium"><?= htmlspecialchars($task['reminder']['title']) ?></span>
                                    <?php if (!empty($task['reminder']['waktu'])): ?>
                                        <span class="text-purple-500">• <?= date('d M Y H:i', strtotime($task['reminder']['waktu'])) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($can_add_task) && !empty($task['reminder']['reminder_id'])): ?>
                                    <button onclick="deleteReminder(<?= $task['task_id'] ?? $task['kanban_id'] ?>, <?= $task['reminder']['reminder_id'] ?>)" class="text-red-500 hover:text-red-700" title="Hapus Reminder">
                                        <i data-lucide="x" class="w-3 h-3"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <?php if (!empty($can_add_task) && !empty($task['tenggat_waktu'])): ?>
                                <div class="text-xs mb-2">
                                    <button onclick="openReminderModal(<?= $task['task_id'] ?? $task['kanban_id'] ?>)" class="text-purple-600 hover:text-purple-800 flex items-center gap-1 hover:bg-purple-50 px-2 py-1 rounded transition">
                                        <i data-lucide="bell-plus" class="w-3 h-3"></i>
                                        <span>Tambah Reminder</span>
                                    </button>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if (!empty($task['file_url'])): ?>
                            <div class="text-xs text-blue-600 mb-2 flex items-center gap-1">
                                <i data-lucide="file" class="w-3 h-3"></i>
                                <a href="<?= htmlspecialchars($task['file_url']) ?>" target="_blank" class="hover:underline">Lihat File</a>
                            </div>
                        <?php endif; ?>
                        <div class="text-xs text-gray-500 mt-2 pt-2 border-t border-gray-200">
                            <i data-lucide="calendar" class="w-3 h-3 inline"></i> Dibuat: <?= date('d M Y', strtotime($task['created_at'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
                    </div>
                    </div>

                    <!-- Done Column -->
                    <div>
                        <div id="kanban-done" class="space-y-3 min-h-96 bg-white p-4" style="min-height: 400px;">
                        <?php if (!empty($tasks)): ?>
                            <?php foreach ($tasks as $task): ?>
                                <?php if ($task['status'] === 'done'): ?>
                                    <div class="kanban-card bg-white p-4 rounded-lg shadow <?= !empty($can_add_task) ? 'cursor-move' : 'cursor-default' ?> hover:shadow-md transition border border-gray-200" draggable="<?= !empty($can_add_task) ? 'true' : 'false' ?>" data-task-id="<?= $task['task_id'] ?? $task['kanban_id'] ?>">
                                        <div class="flex justify-between items-start mb-2">
                                            <h4 class="font-semibold text-[#0D324D] flex-1"><?= htmlspecialchars($task['judul'] ?? $task['title'] ?? '') ?></h4>
                                            <?php if (!empty($can_add_task)): ?>
                                                <div class="flex gap-1">
                                                    <button onclick="editTask(<?= $task['task_id'] ?? $task['kanban_id'] ?>)" class="text-blue-600 hover:text-blue-800" title="Edit">
                                                        <i data-lucide="edit-2" class="w-4 h-4"></i>
                                                    </button>
                                                    <button onclick="deleteTask(<?= $task['task_id'] ?? $task['kanban_id'] ?>)" class="text-red-600 hover:text-red-800" title="Hapus">
                                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                    </button>
                                                </div>
                            <?php endif; ?>
                        </div>
                        <p class="text-sm text-gray-600 mb-2"><?= htmlspecialchars($task['deskripsi'] ?? $task['description'] ?? '') ?></p>
                        <?php if (!empty($task['tenggat_waktu'])): ?>
                            <div class="text-xs text-orange-600 mb-2 flex items-center gap-1">
                                <i data-lucide="calendar" class="w-3 h-3"></i>
                                <span>Deadline: <?= date('d M Y', strtotime($task['tenggat_waktu'])) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($task['reminder']['title'])): ?>
                            <div class="text-xs text-purple-600 mb-2 flex items-center justify-between gap-2 bg-purple-50 px-2 py-1 rounded">
                                <div class="flex items-center gap-1 flex-1">
                                    <i data-lucide="bell" class="w-3 h-3"></i>
                                    <span class="font-medium"><?= htmlspecialchars($task['reminder']['title']) ?></span>
                                    <?php if (!empty($task['reminder']['waktu'])): ?>
                                        <span class="text-purple-500">• <?= date('d M Y H:i', strtotime($task['reminder']['waktu'])) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($can_add_task) && !empty($task['reminder']['reminder_id'])): ?>
                                    <button onclick="deleteReminder(<?= $task['task_id'] ?? $task['kanban_id'] ?>, <?= $task['reminder']['reminder_id'] ?>)" class="text-red-500 hover:text-red-700" title="Hapus Reminder">
                                        <i data-lucide="x" class="w-3 h-3"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <?php if (!empty($can_add_task) && !empty($task['tenggat_waktu'])): ?>
                                <div class="text-xs mb-2">
                                    <button onclick="openReminderModal(<?= $task['task_id'] ?? $task['kanban_id'] ?>)" class="text-purple-600 hover:text-purple-800 flex items-center gap-1 hover:bg-purple-50 px-2 py-1 rounded transition">
                                        <i data-lucide="bell-plus" class="w-3 h-3"></i>
                                        <span>Tambah Reminder</span>
                                    </button>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if (!empty($task['file_url'])): ?>
                            <div class="text-xs text-blue-600 mb-2 flex items-center gap-1">
                                <i data-lucide="file" class="w-3 h-3"></i>
                                <a href="<?= htmlspecialchars($task['file_url']) ?>" target="_blank" class="hover:underline">Lihat File</a>
                            </div>
                        <?php endif; ?>
                        <div class="text-xs text-gray-500 mt-2 pt-2 border-t border-gray-200">
                            <i data-lucide="calendar" class="w-3 h-3 inline"></i> Dibuat: <?= date('d M Y', strtotime($task['created_at'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
                    </div>
                    </div>
                </div>
            </div>
        </div>


    <?php endif; ?>
</div>

<!-- Modal Anggota Forum -->
<div id="modalAnggota" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-50">
    <div class="bg-white w-[650px] rounded-lg shadow-lg overflow-hidden">
        <div class="bg-gradient-to-r from-[#7F5A83] to-[#0D324D] text-white text-center py-4 rounded-t-lg font-semibold text-xl">
            Anggota Forum
        </div>
        <div class="p-6">
            <!-- Header Tabel -->
            <div class="bg-gray-100 rounded-lg px-4 py-3 mb-3">
                <div class="grid grid-cols-12 gap-2 text-sm font-semibold text-gray-700">
                    <div class="col-span-1"></div>
                    <div class="col-span-5">Nama Anggota</div>
                    <div class="col-span-3">NIM</div>
                    <div class="col-span-3">Kelas</div>
                </div>
            </div>
            <!-- List Anggota -->
            <div id="membersList" class="space-y-2 max-h-80 overflow-y-auto">
                <!-- Members akan dimuat di sini -->
                <div class="text-center text-gray-500 py-8">
                    <p>Memuat data anggota...</p>
                </div>
            </div>

            <!-- Tombol Tutup -->
            <div class="flex justify-center mt-6">
                <button onclick="closeMembersModal()" class="bg-[#7F5A83] text-white px-8 py-3 rounded-lg hover:opacity-90 transition font-semibold text-base">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Forum -->
<div id="modalEditForum" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-50">
    <div class="bg-white w-[600px] rounded-lg shadow-lg overflow-hidden">
        <div class="bg-gradient-to-r from-[#7F5A83] to-[#0D324D] text-white text-center py-4 rounded-t-lg font-semibold text-xl">
            Edit Forum
        </div>
        <form id="formEditForum" class="p-6 space-y-5 text-black">
            <?= csrf_field() ?>
            
            <div class="flex items-center gap-4">
                <label class="w-48 font-semibold text-gray-700">Nama Forum</label>
                <span class="text-gray-600">:</span>
                <input type="text" id="editNamaForum" name="nama" required class="flex-1 border border-gray-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#7F5A83]" value="<?= htmlspecialchars($forum['nama'] ?? '') ?>">
            </div>
            
            <div class="flex items-start gap-4">
                <label class="w-48 font-semibold text-gray-700 pt-2">Deskripsi Forum</label>
                <span class="text-gray-600 pt-2">:</span>
                <textarea id="editDeskripsiForum" name="deskripsi" rows="4" required class="flex-1 border border-gray-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#7F5A83]"><?= htmlspecialchars($forum['deskripsi'] ?? '') ?></textarea>
            </div>

            <div class="flex items-center gap-4">
                <label class="w-48 font-semibold text-gray-700">Jenis Forum</label>
                <span class="text-gray-600">:</span>
                <div class="flex-1 flex gap-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="jenis_forum" value="publik" <?= !$forum['private'] ? 'checked' : '' ?> class="w-4 h-4 text-[#7F5A83] focus:ring-[#7F5A83]">
                        <span class="text-gray-700">Publik</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="jenis_forum" value="privat" <?= $forum['private'] ? 'checked' : '' ?> class="w-4 h-4 text-[#7F5A83] focus:ring-[#7F5A83]">
                        <span class="text-gray-700">Privat</span><i data-lucide="lock" class="w-4 h-4 text-gray-600"></i>
                    </label>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <label class="w-48 font-semibold text-gray-700">Izinkan peserta melakukan upload media</label>
                <span class="text-gray-600">:</span>
                <div class="flex-1 flex gap-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="allow_media_upload" value="1" <?= $forum['allow_media_upload'] ? 'checked' : '' ?> class="w-4 h-4 text-[#7F5A83] focus:ring-[#7F5A83]">
                        <span class="text-gray-700">Ya</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="allow_media_upload" value="0" <?= !$forum['allow_media_upload'] ? 'checked' : '' ?> class="w-4 h-4 text-[#7F5A83] focus:ring-[#7F5A83]">
                        <span class="text-gray-700">Tidak</span>
                    </label>
                </div>
            </div>

            <div class="flex justify-between pt-6">
                <button type="button" onclick="deleteForumConfirm()" class="bg-[#D14040] text-white px-8 py-3 rounded-lg hover:bg-red-600 transition font-semibold text-base">
                    Hapus Forum
                </button>
                <div class="flex gap-4">
                    <button type="button" onclick="closeEditForumModal()" class="bg-gray-400 text-white px-8 py-3 rounded-lg hover:bg-gray-500 transition font-semibold text-base">
                        Batal
                    </button>
                    <button type="button" onclick="saveEditForum()" class="bg-[#7F5A83] text-white px-8 py-3 rounded-lg hover:opacity-90 transition font-semibold text-base">
                        Simpan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah/Edit Tugas -->
<div id="modalTambahTask" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-50">
    <div class="bg-white w-[500px] rounded-lg shadow-lg overflow-hidden">
        <div class="bg-gradient-to-r from-[#7F5A83] to-[#0D324D] text-white text-center py-2 rounded-t-lg font-semibold text-lg">
            <span id="modalTitle">Tambah Tugas Baru</span>
        </div>
        <form id="formTask" method="POST" action="<?= base_url('forum/' . ($forum['forum_id'] ?? '') . '/task') ?>" enctype="multipart/form-data" class="p-4 space-y-4 text-black">
            <?= csrf_field() ?>
            <input type="hidden" id="taskId" name="task_id" value="">
            <div>
                <label class="block font-semibold mb-1 text-sm">Judul Tugas</label>
                <input type="text" id="taskTitle" name="title" required placeholder="Masukkan judul tugas..." class="w-full border border-gray-300 px-3 py-1.5 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#7F5A83]">
            </div>
            
            <div>
                <label class="block font-semibold mb-1 text-sm">Deskripsi</label>
                <textarea id="taskDesc" name="description" rows="3" placeholder="Jelaskan tugas Anda..." class="w-full border border-gray-300 px-3 py-1.5 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#7F5A83]"></textarea>
            </div>

            <div>
                <label class="block font-semibold mb-1 text-sm">Tenggat Waktu</label>
                <input type="datetime-local" id="taskDeadline" name="tenggat_waktu" class="w-full border border-gray-300 px-3 py-1.5 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#7F5A83]">
                <p class="text-xs text-gray-500 mt-0.5">Pilih tanggal dan waktu deadline tugas</p>
            </div>

            <div>
                <label class="block font-semibold mb-1 text-sm">Status</label>
                <select id="taskStatus" name="status" required class="w-full border border-gray-300 px-3 py-1.5 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#7F5A83]">
                    <option value="todo">To Do</option>
                    <option value="doing">Doing</option>
                    <option value="done">Done</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold mb-1 text-sm">File Tugas (Opsional)</label>
                <input type="file" id="taskFile" name="file_tugas" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar" class="w-full border border-gray-300 px-3 py-1.5 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#7F5A83]">
                <p class="text-xs text-gray-500 mt-0.5">Upload file tugas (PDF, DOC, XLS, PPT, TXT, ZIP, RAR)</p>
            </div>

            <div class="flex justify-end gap-3 pt-3">
                <button type="button" onclick="closeTaskModal()" id="btnCancelTask" class="bg-gray-300 text-black px-5 py-1.5 rounded-lg text-sm hover:bg-gray-400 transition">
                    Batal
                </button>
                <button type="submit" id="btnSubmitTask" class="bg-[#7F5A83] text-white px-5 py-1.5 rounded-lg text-sm hover:opacity-90 transition flex items-center gap-2">
                    <span id="btnSubmitText">Simpan Tugas</span>
                    <span id="btnSubmitLoader" class="hidden">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Reminder -->
<div id="modalReminder" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-50">
    <div class="bg-white w-[450px] rounded-lg shadow-lg overflow-hidden">
        <div class="bg-gradient-to-r from-purple-600 to-purple-800 text-white text-center py-2 rounded-t-lg font-semibold text-lg">
            <span>Tambah Reminder</span>
        </div>
        <form id="formReminder" class="p-4 space-y-4 text-black">
            <input type="hidden" id="reminderTaskId" value="">
            <div>
                <label class="block font-semibold mb-1 text-sm">Judul Reminder</label>
                <input type="text" id="reminderTitle" required placeholder="Masukkan judul reminder..." class="w-full border border-gray-300 px-3 py-1.5 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-purple-600">
            </div>
            <div>
                <label class="block font-semibold mb-1 text-sm">Waktu Reminder</label>
                <input type="datetime-local" id="reminderWaktu" required class="w-full border border-gray-300 px-3 py-1.5 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-purple-600">
                <p class="text-xs text-gray-500 mt-0.5">Pilih tanggal dan waktu untuk reminder</p>
            </div>
            <div class="flex justify-end gap-3 pt-3">
                <button type="button" onclick="closeReminderModal()" class="bg-gray-300 text-black px-5 py-1.5 rounded-lg text-sm hover:bg-gray-400 transition">
                    Batal
                </button>
                <button type="submit" id="btnSubmitReminder" class="bg-purple-600 text-white px-5 py-1.5 rounded-lg text-sm hover:opacity-90 transition flex items-center gap-2">
                    <span id="btnSubmitReminderText">Simpan Reminder</span>
                    <span id="btnSubmitReminderLoader" class="hidden">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    lucide.createIcons();
    
    // Auto-fill waktu saat ini ketika tanggal dipilih
    const taskDeadlineInput = document.getElementById('taskDeadline');
    if (taskDeadlineInput) {
        let lastValue = taskDeadlineInput.value;
        let monitoringInterval = null;
        
        // Function untuk mengisi waktu otomatis
        function fillCurrentTime() {
            const currentValue = taskDeadlineInput.value;
            
            if (!currentValue) return;
            
            // Split untuk mendapatkan tanggal dan waktu
            const parts = currentValue.split('T');
            const selectedDate = parts[0] || '';
            const selectedTime = parts[1] || '';
            
                // Validasi format tanggal (YYYY-MM-DD)
                if (selectedDate && selectedDate.match(/^\d{4}-\d{2}-\d{2}$/)) {
                    // Jika waktu kosong atau tidak lengkap
                    if (!selectedTime || selectedTime.length < 5) {
                        // Ambil waktu saat ini (jam:menit), detik default 00
                        const now = new Date();
                        const hours = String(now.getHours()).padStart(2, '0');
                        const minutes = String(now.getMinutes()).padStart(2, '0');
                        const seconds = '00'; // Detik default 00
                        
                        // Gabungkan tanggal yang dipilih dengan waktu saat ini (format: YYYY-MM-DDTHH:mm:ss)
                        // Note: datetime-local tidak support detik di input, jadi kita gunakan HH:mm saja
                        const newValue = `${selectedDate}T${hours}:${minutes}`;
                        
                        // Update value
                        if (taskDeadlineInput.value !== newValue) {
                            taskDeadlineInput.value = newValue;
                            console.log('✅ Waktu otomatis diisi:', newValue, '(detik akan diisi 00 saat submit)');
                            lastValue = newValue;
                        }
                    }
                }
        }
        
        // Monitor perubahan value secara real-time (untuk menangani calendar picker)
        function startMonitoring() {
            if (monitoringInterval) return; // Sudah monitoring
            
            monitoringInterval = setInterval(function() {
                const currentValue = taskDeadlineInput.value;
                
                // Jika value berubah
                if (currentValue !== lastValue) {
                    // Jika hanya tanggal tanpa waktu
                    if (currentValue && currentValue.match(/^\d{4}-\d{2}-\d{2}$/)) {
                        fillCurrentTime();
                    }
                    lastValue = taskDeadlineInput.value;
                }
            }, 100); // Check setiap 100ms
        }
        
        function stopMonitoring() {
            if (monitoringInterval) {
                clearInterval(monitoringInterval);
                monitoringInterval = null;
            }
        }
        
        // Event: change - ketika user memilih tanggal dari calendar
        taskDeadlineInput.addEventListener('change', function() {
            setTimeout(fillCurrentTime, 10);
            stopMonitoring();
        });
        
        // Event: blur - ketika user klik keluar dari field
        taskDeadlineInput.addEventListener('blur', function() {
            fillCurrentTime();
            stopMonitoring();
        });
        
        // Event: input - ketika user mengetik atau value berubah
        taskDeadlineInput.addEventListener('input', function() {
            const currentValue = this.value;
            
            // Jika hanya tanggal (format YYYY-MM-DD)
            if (currentValue && currentValue.match(/^\d{4}-\d{2}-\d{2}$/)) {
                setTimeout(fillCurrentTime, 10);
            }
            
            lastValue = currentValue;
        });
        
        // Event: focus - ketika field di-focus (calendar picker akan dibuka)
        taskDeadlineInput.addEventListener('focus', function() {
            lastValue = this.value;
            startMonitoring();
            
            // Stop monitoring setelah 3 detik
            setTimeout(stopMonitoring, 3000);
        });
        
        // Event: click - ketika user klik field (untuk memastikan monitoring aktif)
        taskDeadlineInput.addEventListener('click', function() {
            startMonitoring();
            setTimeout(stopMonitoring, 3000);
        });
    }
    
    // Modal Tambah Tugas
    const modalTambahTask = document.getElementById('modalTambahTask');
    const btnTambahTask = document.getElementById('btnTambahTask');
    
    if (btnTambahTask) {
        btnTambahTask.onclick = () => {
            document.getElementById('modalTitle').innerText = 'Tambah Tugas Baru';
            document.getElementById('formTask').reset();
            document.getElementById('taskId').value = '';
            modalTambahTask.classList.remove('hidden');
        };
    }
    
    // Close modal when clicking outside
    modalTambahTask.addEventListener('click', (e) => {
        if (e.target === modalTambahTask) {
            closeTaskModal();
        }
    });

    function closeTaskModal() {
        document.getElementById('modalTambahTask').classList.add('hidden');
        // Reset form dan loading state
        document.getElementById('formTask').reset();
        document.getElementById('taskId').value = '';
        if (document.getElementById('btnSubmitText')) {
            document.getElementById('btnSubmitText').classList.remove('hidden');
            document.getElementById('btnSubmitLoader').classList.add('hidden');
            document.getElementById('btnSubmitTask').disabled = false;
            document.getElementById('btnCancelTask').disabled = false;
        }
    }

    // Handle form submission dengan AJAX
    document.getElementById('formTask').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const taskId = document.getElementById('taskId').value;
        const isEdit = taskId !== '';
        
        // Disable button dan show loading
        const btnSubmit = document.getElementById('btnSubmitTask');
        const btnCancel = document.getElementById('btnCancelTask');
        const btnSubmitText = document.getElementById('btnSubmitText');
        const btnSubmitLoader = document.getElementById('btnSubmitLoader');
        
        if (!btnSubmit || !btnCancel || !btnSubmitText || !btnSubmitLoader) {
            console.error('Button elements not found');
            return;
        }
        
        btnSubmit.disabled = true;
        btnCancel.disabled = true;
        btnSubmitText.classList.add('hidden');
        btnSubmitLoader.classList.remove('hidden');
        
        try {
            let url = form.action;
            console.log('📤 Submitting task form to:', url);
            console.log('📋 Form data:', {
                title: formData.get('title'),
                description: formData.get('description'),
                status: formData.get('status'),
                tenggat_waktu: formData.get('tenggat_waktu'),
                hasFile: formData.get('file_tugas') ? 'YES' : 'NO',
                isEdit: isEdit
            });
            
            // Jika edit, tambahkan _method untuk method override
            if (isEdit) {
                formData.append('_method', 'PATCH');
            }
            
            // Pastikan CSRF token ada di formData
            const csrfToken = document.querySelector('input[name="csrf_test_name"]');
            if (csrfToken && !formData.has('csrf_test_name')) {
                formData.append('csrf_test_name', csrfToken.value);
            }
            
            console.log('🚀 Sending request...');
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            });
            
            // Cek status response dulu
            if (!response.ok && response.status !== 200 && response.status !== 201) {
                // Jika status bukan 200/201, coba ambil error message
                const text = await response.text();
                let errorMsg = 'Terjadi kesalahan saat menyimpan tugas';
                
                try {
                    const errorData = JSON.parse(text);
                    errorMsg = errorData.message || errorMsg;
                } catch (e) {
                    errorMsg = 'Status: ' + response.status + ' - ' + text.substring(0, 100);
                }
                
                alert(errorMsg);
                btnSubmit.disabled = false;
                btnCancel.disabled = false;
                btnSubmitText.classList.remove('hidden');
                btnSubmitLoader.classList.add('hidden');
                return;
            }
            
            // Cek content type response
            const contentType = response.headers.get('content-type');
            let data;
            
            try {
                if (contentType && contentType.includes('application/json')) {
                    data = await response.json();
                } else {
                    // Jika bukan JSON, coba parse sebagai text dulu
                    const text = await response.text();
                    console.log('Response text:', text);
                    
                    // Coba parse sebagai JSON jika mungkin
                    try {
                        data = JSON.parse(text);
                    } catch (e) {
                        // Jika bukan JSON, cek apakah response kosong atau HTML
                        if (text.trim() === '' || text.includes('<!DOCTYPE') || text.includes('<html')) {
                            // Response adalah HTML atau kosong, anggap success jika status 200/201
                            if (response.status === 200 || response.status === 201) {
                                data = { success: true, message: 'Tugas berhasil disimpan' };
                            } else {
                                data = { success: false, message: 'Server mengembalikan response yang tidak valid' };
                            }
                        } else {
                            data = { success: false, message: 'Server mengembalikan response yang tidak valid. Status: ' + response.status };
                        }
                    }
                }
            } catch (parseError) {
                console.error('Parse error:', parseError);
                // Jika status 200/201, anggap success
                if (response.status === 200 || response.status === 201) {
                    data = { success: true, message: 'Tugas berhasil disimpan' };
                } else {
                    data = { success: false, message: 'Gagal memparse response dari server' };
                }
            }
            
            console.log('Response data:', data);
            console.log('Response status:', response.status);
            console.log('Response ok:', response.ok);
            
            if (data.success || (response.ok && response.status >= 200 && response.status < 300)) {
                // Success - reload halaman untuk menampilkan data terbaru
                console.log('✅ Task berhasil disimpan, reloading page...');
                window.location.reload();
            } else {
                // Error
                const errorMsg = data.message || 'Terjadi kesalahan saat menyimpan tugas';
                console.error('❌ Error saving task:', errorMsg);
                alert('Gagal menyimpan tugas: ' + errorMsg);
                
                // Enable button kembali
                btnSubmit.disabled = false;
                btnCancel.disabled = false;
                btnSubmitText.classList.remove('hidden');
                btnSubmitLoader.classList.add('hidden');
            }
        } catch (error) {
            console.error('Error:', error);
            
            // Handle JSON parse error khusus
            let errorMessage = error.message;
            if (error.message.includes('JSON')) {
                errorMessage = 'Server mengembalikan response yang tidak valid. Silakan coba lagi.';
            }
            
            alert('Terjadi kesalahan saat menyimpan tugas: ' + errorMessage);
            
            // Enable button kembali
            btnSubmit.disabled = false;
            btnCancel.disabled = false;
            btnSubmitText.classList.remove('hidden');
            btnSubmitLoader.classList.add('hidden');
        }
    });

    // Edit Tugas
    function editTask(taskId) {
        // Cari card berdasarkan task_id
        const card = document.querySelector(`[data-task-id="${taskId}"]`);
        if (!card) return;

        const title = card.querySelector('h4').innerText;
        const desc = card.querySelector('p').innerText;
        const columnId = card.parentElement.id;
        let status = 'todo';
        if (columnId === 'kanban-doing') status = 'doing';
        if (columnId === 'kanban-done') status = 'done';
        
        // Ambil tenggat_waktu dari card jika ada
        // Cari elemen yang berisi deadline (bisa di .text-orange-600 atau dari data attribute)
        let deadline = '';
        const deadlineElement = card.querySelector('.text-orange-600');
        if (deadlineElement) {
            const deadlineText = deadlineElement.textContent;
            // Extract date from "Deadline: DD MMM YYYY" format
            const dateMatch = deadlineText.match(/(\d{2})\s+(\w{3})\s+(\d{4})/);
            if (dateMatch) {
                const [, day, month, year] = dateMatch;
                const monthMap = {
                    'Jan': '01', 'Feb': '02', 'Mar': '03', 'Apr': '04', 'May': '05', 'Jun': '06',
                    'Jul': '07', 'Aug': '08', 'Sep': '09', 'Oct': '10', 'Nov': '11', 'Dec': '12'
                };
                const monthNum = monthMap[month] || '01';
                // Ambil waktu saat ini untuk default (karena deadline hanya menampilkan tanggal)
                const now = new Date();
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                // Format untuk datetime-local: YYYY-MM-DDTHH:mm
                deadline = `${year}-${monthNum}-${day}T${hours}:${minutes}`;
            }
        }
        
        // Jika tidak ada deadline, kosongkan
        if (!deadline) {
            deadline = '';
        }
        
        document.getElementById('modalTitle').innerText = 'Edit Tugas';
        document.getElementById('taskId').value = taskId;
        document.getElementById('taskTitle').value = title;
        document.getElementById('taskDesc').value = desc;
        document.getElementById('taskStatus').value = status;
        document.getElementById('taskDeadline').value = deadline;
        // Reset file input saat edit (file tidak bisa di-edit, harus upload ulang)
        document.getElementById('taskFile').value = '';
        
        // Ubah action form menjadi edit
        document.getElementById('formTask').action = '<?= base_url('forum') ?>/' + <?= $forum['forum_id'] ?? '' ?> + '/task/' + taskId;
        
        modalTambahTask.classList.remove('hidden');
    }

    // Hapus Tugas
    function deleteTask(taskId) {
        if (!confirm('Apakah Anda yakin ingin menghapus tugas ini?')) return;
        
        console.log('🗑️ Deleting task:', taskId);
        const forumId = <?= $forum['forum_id'] ?? '' ?>;
        const url = '<?= base_url('forum') ?>/' + forumId + '/task/' + taskId;
        console.log('Delete URL:', url);
        
        fetch(url, {
            method: 'DELETE',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            console.log('Delete response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Delete response data:', data);
            if (data.success) {
                alert('Tugas berhasil dihapus!');
                location.reload();
            } else {
                alert('Gagal menghapus tugas: ' + (data.message || 'Terjadi kesalahan'));
            }
        })
        .catch(err => {
            console.error('Error deleting task:', err);
            alert('Terjadi kesalahan saat menghapus tugas: ' + err.message);
        });
    }

    // Reminder Functions
    const modalReminder = document.getElementById('modalReminder');
    const formReminder = document.getElementById('formReminder');
    const apiBaseUrl = 'http://localhost:8081';

    function openReminderModal(taskId) {
        document.getElementById('reminderTaskId').value = taskId;
        document.getElementById('reminderTitle').value = '';
        document.getElementById('reminderWaktu').value = '';
        modalReminder.classList.remove('hidden');
        lucide.createIcons();
    }

    function closeReminderModal() {
        modalReminder.classList.add('hidden');
        formReminder.reset();
    }

    // Close modal when clicking outside
    if (modalReminder) {
        modalReminder.addEventListener('click', (e) => {
            if (e.target === modalReminder) {
                closeReminderModal();
            }
        });
    }

    // Handle reminder form submission
    if (formReminder) {
        formReminder.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const taskId = document.getElementById('reminderTaskId').value;
            const title = document.getElementById('reminderTitle').value;
            const waktu = document.getElementById('reminderWaktu').value;
            
            if (!title || !waktu) {
                alert('Judul dan waktu reminder harus diisi!');
                return;
            }

            // Format waktu dari datetime-local ke Y-m-d H:i:s
            const dateTime = new Date(waktu);
            const formattedWaktu = dateTime.getFullYear() + '-' +
                String(dateTime.getMonth() + 1).padStart(2, '0') + '-' +
                String(dateTime.getDate()).padStart(2, '0') + ' ' +
                String(dateTime.getHours()).padStart(2, '0') + ':' +
                String(dateTime.getMinutes()).padStart(2, '0') + ':00';

            const btnSubmit = document.getElementById('btnSubmitReminder');
            const btnSubmitText = document.getElementById('btnSubmitReminderText');
            const btnSubmitLoader = document.getElementById('btnSubmitReminderLoader');
            
            btnSubmit.disabled = true;
            btnSubmitText.classList.add('hidden');
            btnSubmitLoader.classList.remove('hidden');

            try {
                const token = '<?= session()->get("userToken") ?? "" ?>';
                
                const response = await fetch(`${apiBaseUrl}/tasks/${taskId}/reminder`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        title: title,
                        waktu: formattedWaktu
                    })
                });

                const data = await response.json();
                
                if (response.ok && (response.status === 201 || response.status === 200)) {
                    alert('Reminder berhasil dibuat!');
                    closeReminderModal();
                    location.reload();
                } else {
                    const errorMsg = data.message || data.error?.message || 'Gagal membuat reminder';
                    alert('Error: ' + errorMsg);
                }
            } catch (error) {
                console.error('Error creating reminder:', error);
                alert('Terjadi kesalahan saat membuat reminder: ' + error.message);
            } finally {
                btnSubmit.disabled = false;
                btnSubmitText.classList.remove('hidden');
                btnSubmitLoader.classList.add('hidden');
            }
        });
    }

    async function deleteReminder(taskId, reminderId) {
        if (!confirm('Apakah Anda yakin ingin menghapus reminder ini?')) return;
        
        try {
            const token = '<?= session()->get("userToken") ?? "" ?>';
            
            const response = await fetch(`${apiBaseUrl}/reminders/${reminderId}`, {
                method: 'DELETE',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Accept': 'application/json'
                }
            });

            const data = await response.json();
            
            if (response.ok && (response.status === 200)) {
                alert('Reminder berhasil dihapus!');
                location.reload();
            } else {
                const errorMsg = data.message || data.error?.message || 'Gagal menghapus reminder';
                alert('Error: ' + errorMsg);
            }
        } catch (error) {
            console.error('Error deleting reminder:', error);
            alert('Terjadi kesalahan saat menghapus reminder: ' + error.message);
        }
    }

    // Drag & Drop Functionality
    let draggedElement = null;

    document.querySelectorAll('.kanban-card').forEach(card => {
        card.addEventListener('dragstart', (e) => {
            draggedElement = card;
            card.style.opacity = '0.5';
        });

        card.addEventListener('dragend', (e) => {
            draggedElement = null;
            card.style.opacity = '1';
        });
    });

    document.querySelectorAll('[id^="kanban-"]').forEach(column => {
        column.addEventListener('dragover', (e) => {
            e.preventDefault();
            column.style.backgroundColor = '#f0f4ff';
        });

        column.addEventListener('dragleave', (e) => {
            column.style.backgroundColor = '#ffffff';
        });

        column.addEventListener('drop', (e) => {
            e.preventDefault();
            column.style.backgroundColor = '#ffffff';
            
            if (draggedElement && draggedElement.parentElement !== column) {
                const taskId = draggedElement.getAttribute('data-task-id');
                const newStatus = column.id.replace('kanban-', '');
                const oldColumn = draggedElement.parentElement;
                
                // Simpan posisi asli untuk rollback jika gagal
                const originalColumn = oldColumn;
                
                // Pindahkan card dulu (optimistic update)
                column.appendChild(draggedElement);
                
                // Update task status ke server
                updateTaskStatus(taskId, newStatus, originalColumn);
            }
        });
    });

    function updateTaskStatus(taskId, newStatus, originalColumn = null) {
        console.log('Updating task status:', taskId, 'to', newStatus);
        
        const forumId = <?= $forum['forum_id'] ?? '' ?>;
        // Pastikan URL menggunakan singular: forum (bukan forums) dan task (bukan tasks)
        // Route yang didefinisikan: forum/(:num)/task/(:num)/status
        const baseUrl = '<?= rtrim(base_url(), "/") ?>';
        const url = baseUrl + '/forum/' + forumId + '/task/' + taskId + '/status';
        console.log('Update status URL:', url);
        console.log('Base URL:', baseUrl);
        console.log('Forum ID:', forumId, 'Task ID:', taskId, 'New Status:', newStatus);
        console.log('Expected route: forum/(:num)/task/(:num)/status (singular, tanpa s)');
        
        // Gunakan POST dengan method override karena beberapa browser tidak support PATCH langsung
        // CodeIgniter 4 route sudah didefinisikan untuk menerima POST dengan method override
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-HTTP-Method-Override': 'PATCH'
            },
            body: JSON.stringify({
                status: newStatus,
                _method: 'PATCH'
            })
        })
        .then(response => {
            console.log('Update status response:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Update status result:', data);
            if (data.success) {
                console.log('Status berhasil diupdate ke:', newStatus);
                // Status berhasil diupdate di database API
            } else {
                console.error('Gagal update status tugas:', data.message || 'Unknown error');
                
                // Rollback: kembalikan card ke posisi asli jika gagal
                if (originalColumn) {
                    const card = document.querySelector(`[data-task-id="${taskId}"]`);
                    if (card && originalColumn) {
                        originalColumn.appendChild(card);
                    }
                }
                
                alert('Gagal mengupdate status tugas: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error('Error updating tugas status:', err);
            
            // Rollback: kembalikan card ke posisi asli jika error
            if (originalColumn) {
                const card = document.querySelector(`[data-task-id="${taskId}"]`);
                if (card && originalColumn) {
                    originalColumn.appendChild(card);
                }
            }
            
            alert('Terjadi kesalahan saat mengupdate status tugas: ' + err.message);
        });
    }

    // Copy to clipboard
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            alert('Kode undangan berhasil disalin!');
        });
    }

    // Members Modal Functions
    function openMembersModal() {
        document.getElementById('modalAnggota').classList.remove('hidden');
        loadForumMembers();
    }

    function closeMembersModal() {
        document.getElementById('modalAnggota').classList.add('hidden');
    }

    // Close modal when clicking outside
    document.getElementById('modalAnggota').addEventListener('click', (e) => {
        if (e.target.id === 'modalAnggota') {
            closeMembersModal();
        }
    });

    function loadForumMembers() {
        const membersList = document.getElementById('membersList');
        membersList.innerHTML = '<div class="text-center text-gray-500 py-6"><div class="animate-pulse"><div class="inline-block w-6 h-6 border-2 border-gray-300 border-t-[#7F5A83] rounded-full animate-spin"></div></div><p class="mt-2">Memuat data anggota...</p></div>';

        fetch('<?= base_url('forum') ?>/' + <?= $forum['forum_id'] ?? '' ?> + '/members', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(result => {
            if (result.success && result.members) {
                displayMembers(result.members);
            } else {
                membersList.innerHTML = '<div class="text-center text-gray-500 py-6"><svg class="w-12 h-12 mx-auto mb-2 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg><p>Tidak ada data anggota</p></div>';
            }
        })
        .catch(err => {
            console.error('Error:', err);
            membersList.innerHTML = '<div class="text-center text-red-500 py-6"><svg class="w-12 h-12 mx-auto mb-2 text-red-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg><p>Gagal memuat data anggota</p></div>';
        });
    }

    function displayMembers(members) {
        const membersList = document.getElementById('membersList');
        
        if (!members || members.length === 0) {
            membersList.innerHTML = '<div class="text-center text-gray-500 py-6"><svg class="w-12 h-12 mx-auto mb-2 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg><p>Belum ada anggota</p></div>';
            return;
        }

        // Filter duplikat berdasarkan email atau user_id
        const uniqueMembers = [];
        const seenEmails = new Set();
        const seenIds = new Set();
        
        members.forEach(member => {
            const email = member.email || member.user_email || '';
            const userId = member.user_id || member.id || member.userId || null;
            
            // Cek duplikat berdasarkan email atau ID
            const isDuplicate = (email && seenEmails.has(email.toLowerCase())) || 
                               (userId && seenIds.has(userId));
            
            if (!isDuplicate) {
                if (email) seenEmails.add(email.toLowerCase());
                if (userId) seenIds.add(userId);
                uniqueMembers.push(member);
            }
        });

        // Jika setelah filter tidak ada anggota
        if (uniqueMembers.length === 0) {
            membersList.innerHTML = '<div class="text-center text-gray-500 py-6"><svg class="w-12 h-12 mx-auto mb-2 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg><p>Belum ada anggota</p></div>';
            return;
        }

        membersList.innerHTML = '';
        
        uniqueMembers.forEach(member => {
            const memberEl = document.createElement('div');
            memberEl.className = 'bg-white border border-gray-200 rounded-lg px-4 py-3 hover:bg-gray-50 transition';
            
            // Ambil data member
            const nama = member.nama || member.name || member.user_name || '-';
            const nim = member.nim || '-';
            const kelas = member.kelas || '-';
            const initial = nama.charAt(0).toUpperCase();
            
            memberEl.innerHTML = `
                <div class="grid grid-cols-12 gap-2 items-center">
                    <div class="col-span-1">
                        <div class="w-9 h-9 rounded-full bg-gradient-to-r from-[#7F5A83] to-[#0D324D] flex items-center justify-center text-white font-bold text-sm">
                            ${escapeHtml(initial)}
                        </div>
                    </div>
                    <div class="col-span-5">
                        <p class="font-medium text-gray-800 truncate" title="${escapeHtml(nama)}">${escapeHtml(nama)}</p>
                    </div>
                    <div class="col-span-3">
                        <p class="text-gray-600 text-sm">${escapeHtml(nim)}</p>
                    </div>
                    <div class="col-span-3">
                        <p class="text-gray-600 text-sm">${escapeHtml(kelas)}</p>
                    </div>
                </div>
            `;
            
            membersList.appendChild(memberEl);
        });
    }

    // Edit Forum Modal Functions
    function openEditForumModal() {
        // Hanya creator yang bisa membuka modal edit
        <?php if (!$is_creator): ?>
            alert('Anda tidak memiliki izin untuk mengedit forum ini. Hanya pembuat forum yang dapat mengedit.');
            return;
        <?php endif; ?>
        document.getElementById('modalEditForum').classList.remove('hidden');
    }

    function closeEditForumModal() {
        document.getElementById('modalEditForum').classList.add('hidden');
    }

    // Close modal when clicking outside
    document.getElementById('modalEditForum').addEventListener('click', (e) => {
        if (e.target.id === 'modalEditForum') {
            closeEditForumModal();
        }
    });

    function saveEditForum() {
        const form = document.getElementById('formEditForum');
        const formData = new FormData(form);
        
        // Ambil nilai dari form
        const nama = formData.get('nama')?.trim();
        const deskripsi = formData.get('deskripsi')?.trim();
        const jenisForum = formData.get('jenis_forum'); // sudah 'publik' atau 'privat'
        
        // Validasi
        if (!nama || !deskripsi) {
            alert('Nama dan deskripsi forum harus diisi!');
            return;
        }
        
        // Payload sesuai API documentation: hanya nama, deskripsi, jenis_forum
        const data = {
            nama: nama,
            deskripsi: deskripsi,
            jenis_forum: jenisForum
        };

        console.log('Sending update request:', data);

        // Tampilkan loading
        const saveBtn = form.querySelector('button[onclick="saveEditForum()"]');
        const originalText = saveBtn.innerHTML;
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Menyimpan...';
        setTimeout(() => lucide.createIcons(), 50);

        fetch('<?= base_url('forum') ?>/' + <?= $forum['forum_id'] ?? '' ?> + '/edit', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(data)
        })
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(result => {
            console.log('Response data:', result);
            if (result.success) {
                alert('Forum berhasil diperbarui!');
                location.reload();
            } else {
                alert('Gagal memperbarui forum: ' + (result.message || 'Unknown error'));
                saveBtn.disabled = false;
                saveBtn.innerHTML = originalText;
                setTimeout(() => lucide.createIcons(), 50);
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Terjadi kesalahan saat menyimpan perubahan: ' + err.message);
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalText;
            setTimeout(() => lucide.createIcons(), 50);
        });
    }

    function deleteForumConfirm() {
        if (!confirm('Apakah Anda yakin ingin menghapus forum ini? Semua data termasuk task dan diskusi akan dihapus.')) {
            return;
        }

        console.log('Deleting forum:', <?= $forum['forum_id'] ?? '' ?>);

        fetch('<?= base_url('forum') ?>/' + <?= $forum['forum_id'] ?? '' ?>, {
            method: 'DELETE',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            console.log('Delete response status:', response.status);
            return response.json();
        })
        .then(result => {
            console.log('Delete response data:', result);
            if (result.success) {
                alert('Forum berhasil dihapus!');
                window.location.href = '<?= url_to('forum_list') ?>';
            } else {
                alert('Gagal menghapus forum: ' + (result.message || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Terjadi kesalahan saat menghapus forum: ' + err.message);
        });
    }

    // Leave Forum Function
    function leaveForumConfirm() {
        if (!confirm('Apakah Anda yakin ingin keluar dari forum ini? Anda tidak akan bisa mengakses forum ini lagi kecuali bergabung kembali.')) {
            return;
        }

        const forumId = <?= $forum['forum_id'] ?? '' ?>;
        console.log('Leaving forum:', forumId);

        // Tampilkan loading state - cari button dengan onclick yang mengandung leaveForumConfirm
        const btnLeave = document.querySelector('button[onclick*="leaveForumConfirm"]');
        let originalText = '';
        if (btnLeave) {
            originalText = btnLeave.innerHTML;
            btnLeave.disabled = true;
            btnLeave.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Memproses...';
            setTimeout(() => lucide.createIcons(), 50);
        }

        fetch('<?= base_url('forum') ?>/' + forumId + '/leave', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            console.log('Leave response status:', response.status);
            return response.json();
        })
        .then(result => {
            console.log('Leave response data:', result);
            if (result.success) {
                alert('Anda berhasil keluar dari forum!');
                window.location.href = '<?= url_to('forum_list') ?>';
            } else {
                alert('Gagal keluar dari forum: ' + (result.message || 'Unknown error'));
                if (btnLeave) {
                    btnLeave.disabled = false;
                    btnLeave.innerHTML = originalText;
                    setTimeout(() => lucide.createIcons(), 50);
                }
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Terjadi kesalahan saat keluar dari forum: ' + err.message);
            if (btnLeave) {
                btnLeave.disabled = false;
                btnLeave.innerHTML = originalText;
                setTimeout(() => lucide.createIcons(), 50);
            }
        });
    }
</script>

<!-- Floating Discussion Chat -->
<div id="chatbotWidget" class="fixed bottom-6 right-6 z-40">
    <!-- Chat Window -->
    <div id="chatWindow" class="w-[350px] h-[480px] bg-white rounded-xl shadow-2xl flex flex-col hidden mb-4 border border-gray-200 overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-[#7F5A83] to-[#9D6FA5] text-white p-3 flex justify-between items-start">
            <div class="flex-1">
                <div class="flex items-center gap-2 mb-1">
                    <div class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center">
                        <i data-lucide="message-circle" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-bold text-base">Diskusi Forum</h3>
                </div>
                <p class="text-xs opacity-95 ml-8 mb-1"><?= htmlspecialchars($forum['nama'] ?? 'Forum') ?></p>
                <?php if ($forum['private'] && $forum['kode_undangan']): ?>
                    <div class="flex items-center gap-2 ml-8 mt-1">
                        <i data-lucide="lock" class="w-3 h-3 opacity-80"></i>
                        <span class="text-xs opacity-80">Kode:</span>
                        <code class="font-mono font-bold bg-white/25 px-2 py-0.5 rounded-md text-xs"><?= htmlspecialchars($forum['kode_undangan']) ?></code>
                    </div>
                <?php endif; ?>
            </div>
            <button onclick="toggleChatbot()" class="text-white hover:bg-white/20 rounded-full p-1 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Messages Area -->
        <div id="messagesContainer" class="flex-1 overflow-y-auto p-2 space-y-2 bg-gradient-to-b from-gray-50 to-white custom-scrollbar">
            <!-- Messages akan dimuat di sini -->
            <div class="text-center text-gray-400 text-xs py-6">
                <div class="w-12 h-12 mx-auto mb-2 rounded-full bg-gray-100 flex items-center justify-center">
                    <i data-lucide="message-square" class="w-6 h-6 text-gray-400"></i>
                </div>
                <p class="font-medium">Belum ada pesan</p>
                <p class="text-xs mt-1">Mulai diskusi sekarang! 👋</p>
            </div>
        </div>
        
        <style>
        /* Custom Scrollbar untuk messages container */
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        /* Smooth scroll behavior */
        #messagesContainer {
            scroll-behavior: smooth;
        }
        </style>

        <!-- Input Area -->
        <div class="border-t border-gray-200 p-2 bg-white">
            <?php if (!empty($is_preview) && $is_preview && empty($is_creator)): ?>
            <!-- Preview Mode - Disabled Input -->
            <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-center">
                <div class="flex items-center justify-center gap-2 text-amber-700 text-sm">
                    <i data-lucide="lock" class="w-4 h-4"></i>
                    <span>Gabung forum untuk bisa berdiskusi</span>
                </div>
            </div>
            <?php else: ?>
            <div class="flex gap-2 items-end">
                <div class="flex-1 relative">
                    <input type="text" id="chatInput" placeholder="Tulis pesan diskusi..." 
                        class="w-full border-2 border-gray-200 px-3 py-2 rounded-lg text-sm focus:outline-none focus:border-[#7F5A83] focus:ring-2 focus:ring-[#7F5A83]/20 transition-all placeholder:text-gray-400">
                    <div id="replyIndicator" class="hidden absolute -top-8 left-0 right-0 bg-purple-50 border border-[#7F5A83]/20 rounded-lg px-2 py-1 text-xs text-[#7F5A83]">
                        <div class="flex items-center justify-between">
                            <span id="replyText">Balas ke <strong></strong></span>
                            <button onclick="cancelReply()" class="text-[#7F5A83] hover:text-[#0D324D]">
                                <i data-lucide="x" class="w-3 h-3"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <button onclick="sendDiscussionMessage()" 
                    class="bg-gradient-to-r from-[#7F5A83] to-[#9D6FA5] text-white px-4 py-2 rounded-lg hover:shadow-lg hover:scale-105 transition-all flex items-center justify-center min-w-[40px]">
                    <i data-lucide="send" class="w-4 h-4"></i>
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Toggle Button -->
    <button id="chatToggleBtn" onclick="toggleChatbot()" 
        class="bg-gradient-to-r from-[#7F5A83] to-[#9D6FA5] text-white px-6 h-14 rounded-full shadow-lg hover:shadow-xl hover:scale-110 transition-all flex items-center justify-center gap-2 group">
        <i data-lucide="message-circle" class="w-6 h-6 group-hover:scale-110 transition-transform"></i>
        <span class="font-semibold text-sm">Diskusi</span>
    </button>
</div>

<script>
    // Floating Discussion Chat Functions
    let discussionMessages = [];
    const forumId = <?= $forum['forum_id'] ?? 'null' ?>;
    const userName = '<?= session()->get('userName') ?? 'Anonymous' ?>';
    const userId = <?= session()->get('userId') ?? 'null' ?>;
    let replyingTo = null; // ID discussion yang sedang di-reply
    let editingId = null; // ID discussion yang sedang di-edit
    let isEditing = false; // Flag untuk menandai user sedang mengedit
    let autoRefreshInterval = null; // Interval untuk auto-refresh
    let isLoadingMessages = false; // Flag untuk mencegah multiple simultaneous requests
    let lastRefreshTime = 0; // Timestamp terakhir refresh untuk debouncing
    let refreshAbortController = null; // AbortController untuk cancel request yang sedang berjalan

    function toggleChatbot() {
        const chatWindow = document.getElementById('chatWindow');
        const chatToggleBtn = document.getElementById('chatToggleBtn');
        
        if (chatWindow.classList.contains('hidden')) {
            chatWindow.classList.remove('hidden');
            chatToggleBtn.style.display = 'none';
            // Load messages when opening dengan sedikit delay untuk memastikan DOM ready
            setTimeout(() => {
                loadDiscussionMessages(true); // Force scroll untuk initial load
            }, 200);
        } else {
            chatWindow.classList.add('hidden');
            chatToggleBtn.style.display = 'flex';
        }
    }

    function sendDiscussionMessage() {
        const input = document.getElementById('chatInput');
        let message = input.value.trim();
        
        if (!message || !forumId) {
            if (!message) {
                alert('Pesan tidak boleh kosong!');
            }
            return;
        }

        // Disable input dan button saat mengirim
        const sendBtn = input.nextElementSibling;
        const originalBtnHTML = sendBtn.innerHTML;
        input.disabled = true;
        sendBtn.disabled = true;
        sendBtn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>';
        setTimeout(() => lucide.createIcons(), 50);

        console.log('📤 Sending discussion message:', message);
        console.log('📤 Forum ID:', forumId);
        console.log('📤 Replying to:', replyingTo);
        console.log('📤 Editing ID:', editingId);
        
        // Set editing flag saat mengirim (untuk mencegah refresh)
        if (editingId) {
            isEditing = true;
        }

        let url, method, body;
        
        if (editingId) {
            // Update existing message
            url = '<?= base_url('discussion') ?>/' + editingId;
            method = 'POST';
            body = JSON.stringify({
                _method: 'PATCH',
                isi: message,
                message: message
            });
        } else if (replyingTo) {
            // Reply to message
            url = '<?= base_url('discussion') ?>/' + replyingTo + '/reply';
            method = 'POST';
            body = JSON.stringify({
                isi: message,
                message: message
            });
        } else {
            // New message
            url = '<?= base_url('forum') ?>/' + forumId + '/discussion';
            method = 'POST';
            body = JSON.stringify({
                message: message,
                user_name: userName
            });
        }

        // Send to server
        fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: body
        })
        .then(response => {
            console.log('📥 Response status:', response.status);
            console.log('📥 Response headers:', response.headers);
            
            // Check if response is ok
            if (!response.ok) {
                return response.json().then(errData => {
                    throw new Error(errData.message || `HTTP ${response.status}`);
                });
            }
            
            return response.json();
        })
        .then(data => {
            console.log('📥 Response data:', data);
            if (data.success) {
                input.value = '';
                const replyIndicator = document.getElementById('replyIndicator');
                if (replyIndicator) {
                    replyIndicator.classList.add('hidden');
                }
                input.placeholder = 'Tulis pesan diskusi...';
                
                // Reset editing flag setelah sukses
                const wasEditing = editingId !== null;
                replyingTo = null;
                editingId = null;
                isEditing = false;
                
                // Show success message for edit
                if (wasEditing) {
                    console.log('✅ Edit berhasil!');
                }
                
                // Reload messages setelah delay kecil untuk memastikan data sudah tersimpan
                // Force scroll to bottom karena user baru saja mengirim pesan
                setTimeout(() => {
                    loadDiscussionMessages(true); // true = force scroll to bottom
                }, 300);
            } else {
                const errorMsg = data.message || data.error || 'Terjadi kesalahan';
                console.error('❌ Edit failed:', errorMsg, data);
                alert('Gagal mengupdate pesan: ' + errorMsg);
                // Reset editing flag jika gagal
                editingId = null;
                isEditing = false;
            }
        })
        .catch(err => {
            console.error('❌ Error:', err);
            alert('Terjadi kesalahan saat mengupdate pesan: ' + err.message);
            // Reset editing flag jika error
            editingId = null;
            isEditing = false;
        })
        .finally(() => {
            // Enable input dan button kembali
            input.disabled = false;
            sendBtn.disabled = false;
            sendBtn.innerHTML = originalBtnHTML;
            setTimeout(() => lucide.createIcons(), 50);
        });
    }

    function loadDiscussionMessages(forceScrollToBottom = false) {
        if (!forumId) {
            console.warn('Forum ID tidak ditemukan');
            return;
        }
        
        // Prevent multiple simultaneous requests
        if (isLoadingMessages && !forceScrollToBottom) {
            console.log('⏸️ Load already in progress, skipping...');
            return;
        }
        
        // Debouncing: jangan refresh terlalu cepat (min 1500ms antara refresh untuk auto-refresh)
        const now = Date.now();
        const minInterval = forceScrollToBottom ? 300 : 1500; // Lebih ketat untuk auto-refresh
        if (!forceScrollToBottom && (now - lastRefreshTime) < minInterval) {
            console.log('⏸️ Debouncing: too soon since last refresh', now - lastRefreshTime, 'ms');
            return;
        }

        // Set loading flag
        isLoadingMessages = true;
        lastRefreshTime = now;
        
        console.log('📥 Loading discussion messages for forum:', forumId);

        fetch('<?= base_url('forum') ?>/' + forumId + '/discussion', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            console.log('📥 Load messages response status:', response.status);
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log('📥 Load messages response data:', data);
            if (data.success) {
                displayDiscussionMessages(data.messages || [], forceScrollToBottom);
            } else {
                console.error('❌ Failed to load messages:', data.message);
                // Tampilkan pesan error di container
                const container = document.getElementById('messagesContainer');
                if (container) {
                    container.innerHTML = '<div class="text-center text-red-500 text-sm py-4"><p>Gagal memuat pesan: ' + (data.message || 'Terjadi kesalahan') + '</p></div>';
                }
            }
        })
        .catch(err => {
            // AbortError is expected when we cancel a request
            if (err.name === 'AbortError') {
                console.log('⏸️ Request cancelled');
                return;
            }
            console.error('❌ Error loading messages:', err);
            const container = document.getElementById('messagesContainer');
            if (container) {
                container.innerHTML = '<div class="text-center text-red-500 text-sm py-4"><p>Gagal memuat pesan. Silakan refresh halaman.</p></div>';
            }
            // Reset loading flag on error
            isLoadingMessages = false;
            refreshAbortController = null;
        })
        .finally(() => {
            // Reset loading flag setelah selesai (hanya jika bukan abort)
            if (!refreshAbortController || !refreshAbortController.signal.aborted) {
                setTimeout(() => {
                    isLoadingMessages = false;
                    refreshAbortController = null;
                    console.log('✅ Load complete, ready for next request');
                }, 200);
            }
        });
    }

    let isUserScrolling = false;
    let shouldScrollToBottom = false;
    let lastScrollTop = 0;
    
    function displayDiscussionMessages(messages, forceScrollToBottom = false) {
        // Jangan render jika user sedang mengedit (kecuali force scroll dari update sukses)
        if (!forceScrollToBottom && (isEditing || editingId !== null)) {
            return;
        }
        
        const container = document.getElementById('messagesContainer');
        
        if (messages.length === 0) {
            container.innerHTML = `
                <div class="text-center text-gray-400 py-12">
                    <div class="w-20 h-20 mx-auto mb-4 rounded-full bg-gray-100 flex items-center justify-center">
                        <i data-lucide="message-square" class="w-10 h-10 text-gray-400"></i>
                    </div>
                    <p class="font-medium text-gray-500">Belum ada pesan</p>
                    <p class="text-xs mt-1 text-gray-400">Mulai diskusi sekarang! 👋</p>
                </div>
            `;
            setTimeout(() => lucide.createIcons(), 100);
            return;
        }

        // Simpan posisi scroll saat ini
        const currentScrollTop = container.scrollTop;
        const scrollHeight = container.scrollHeight;
        const clientHeight = container.clientHeight;
        const isNearBottom = (scrollHeight - currentScrollTop - clientHeight) < 100; // Dalam 100px dari bottom
        
        // Simpan apakah user sedang scroll ke atas
        const wasScrollingUp = currentScrollTop < lastScrollTop;
        lastScrollTop = currentScrollTop;
        
        // Tentukan apakah harus scroll ke bottom
        // Scroll ke bottom jika:
        // 1. Force scroll (setelah kirim pesan baru)
        // 2. User sudah di bottom sebelum refresh
        // 3. User tidak sedang scroll ke atas
        shouldScrollToBottom = forceScrollToBottom || (isNearBottom && !wasScrollingUp);

        container.innerHTML = '';
        
        // Render messages dengan struktur threaded (parent + replies)
        messages.forEach(msg => {
            if (msg.parent_id) return; // Skip replies, mereka akan di-render di dalam parent
            
            renderMessage(msg, container, 0);
        });
        
        // Restore scroll position atau scroll ke bottom
        if (shouldScrollToBottom) {
            // Scroll ke bottom dengan sedikit delay untuk memastikan DOM sudah di-render
            setTimeout(() => {
                container.scrollTop = container.scrollHeight;
            }, 50);
        } else {
            // Restore posisi scroll sebelumnya
            setTimeout(() => {
                const newScrollHeight = container.scrollHeight;
                const scrollDiff = newScrollHeight - scrollHeight;
                if (scrollDiff > 0) {
                    // Ada pesan baru, adjust scroll position
                    container.scrollTop = currentScrollTop + scrollDiff;
                } else {
                    container.scrollTop = currentScrollTop;
                }
            }, 50);
        }
        
        setTimeout(() => lucide.createIcons(), 100);
    }
    
    // Track scroll behavior - sudah ada di DOMContentLoaded atau window.load
    // Pastikan handler ini tidak duplicate
    const container = document.getElementById('messagesContainer');
    if (container && !container.hasAttribute('data-scroll-tracked')) {
        container.setAttribute('data-scroll-tracked', 'true');
        let scrollTimeout;
        container.addEventListener('scroll', () => {
            clearTimeout(scrollTimeout);
            isUserScrolling = true;
            scrollTimeout = setTimeout(() => {
                isUserScrolling = false;
            }, 150);
        });
    }
    
    function renderMessage(msg, container, indentLevel = 0) {
        const messageEl = document.createElement('div');
        const isCurrentUser = (userId && msg.user_id && String(userId) === String(msg.user_id)) || msg.user_name === userName;
        const isReply = msg.parent_id !== null;
        const marginLeft = indentLevel > 0 ? 'ml-10' : '';
        
        // Format waktu
        const time = formatTime(msg.created_at);
        
        // Get user initial for avatar
        const userInitial = (msg.user_name || 'U').charAt(0).toUpperCase();
        
        // Build action buttons (hanya untuk user yang membuat pesan)
        // Gunakan JSON.stringify lalu escape double quotes untuk HTML attribute
        let actionButtons = '';
        if (isCurrentUser && (msg.can_edit || msg.can_delete)) {
            const safeMessage = JSON.stringify(msg.message || '').replace(/"/g, '&quot;');
            const editBtn = msg.can_edit ? `
                <button onclick="editDiscussion(${msg.discussion_id}, ${safeMessage})" 
                    class="text-xs bg-blue-500 text-white hover:bg-blue-600 flex items-center gap-1 px-2.5 py-1 rounded-md shadow-sm transition" title="Edit">
                    <i data-lucide="edit-2" class="w-3 h-3"></i>
                    <span>Edit</span>
                </button>
            ` : '';
            const deleteBtn = msg.can_delete ? `
                <button onclick="deleteDiscussion(${msg.discussion_id})" 
                    class="text-xs bg-red-500 text-white hover:bg-red-600 flex items-center gap-1 px-2.5 py-1 rounded-md shadow-sm transition" title="Hapus">
                    <i data-lucide="trash-2" class="w-3 h-3"></i>
                    <span>Hapus</span>
                </button>
            ` : '';
            actionButtons = `
                <div class="flex gap-1.5 mt-1.5">
                    ${editBtn}
                    ${deleteBtn}
                </div>
            `;
        }
        
        // Build reply button (untuk semua user)
        // Escape double quotes untuk HTML attribute
        const safeUserName = JSON.stringify(msg.user_name || '').replace(/"/g, '&quot;');
        const replyButton = `
            <button onclick="replyToDiscussion(${msg.discussion_id}, ${safeUserName})" 
                class="text-xs text-[#7F5A83] hover:text-[#0D324D] hover:bg-purple-50 px-2 py-1 rounded transition flex items-center gap-1" title="Balas">
                <i data-lucide="reply" class="w-3 h-3"></i>
            </button>
        `;
        
        if (isCurrentUser) {
            // User message (align right) - dengan background putih dan border ungu agar edit/hapus terlihat jelas
            messageEl.className = `flex justify-end items-end gap-2 ${marginLeft} group`;
            messageEl.innerHTML = `
                <div class="flex flex-col items-end max-w-[65%]">
                    <div class="bg-white text-gray-800 p-2 rounded-lg rounded-tr-sm shadow-sm hover:shadow-md transition-shadow border-2 border-[#7F5A83]">
                        <p class="text-xs font-semibold text-[#7F5A83] mb-0.5">${escapeHtml(msg.user_name)}</p>
                        <p class="text-sm leading-relaxed whitespace-pre-wrap break-words text-gray-700">${escapeHtml(msg.message)}</p>
                        <div class="flex justify-between items-center mt-1.5 pt-1 border-t border-gray-200">
                            <p class="text-xs text-gray-500">${time}</p>
                            <div class="flex items-center gap-2">
                                ${replyButton}
                            </div>
                        </div>
                        ${actionButtons}
                    </div>
                </div>
                <div class="w-7 h-7 rounded-full bg-gradient-to-r from-[#7F5A83] to-[#9D6FA5] flex items-center justify-center text-white text-xs font-bold shadow-sm flex-shrink-0">
                    ${userInitial}
                </div>
            `;
        } else {
            // Other user message (align left) - lebih kecil dan compact
            messageEl.className = `flex justify-start items-end gap-2 ${marginLeft} group`;
            messageEl.innerHTML = `
                <div class="w-7 h-7 rounded-full bg-gray-300 flex items-center justify-center text-gray-700 text-xs font-bold shadow-sm flex-shrink-0">
                    ${userInitial}
                </div>
                <div class="flex flex-col items-start max-w-[65%]">
                    <div class="bg-gray-100 text-gray-800 p-2 rounded-lg rounded-tl-sm shadow-sm border border-gray-300 hover:shadow-md transition-shadow">
                        <p class="text-xs font-semibold text-[#7F5A83] mb-0.5">${escapeHtml(msg.user_name)}</p>
                        <p class="text-sm leading-relaxed whitespace-pre-wrap break-words text-gray-700">${escapeHtml(msg.message)}</p>
                        <div class="flex justify-between items-center mt-1.5 pt-1 border-t border-gray-300">
                            <p class="text-xs text-gray-500">${time}</p>
                            <div class="flex items-center gap-2">
                                ${replyButton}
                            </div>
                        </div>
                        ${actionButtons}
                    </div>
                </div>
            `;
        }
        
        container.appendChild(messageEl);
        
        // Render replies jika ada
        if (msg.replies && msg.replies.length > 0) {
            msg.replies.forEach(reply => {
                renderMessage(reply, container, indentLevel + 1);
            });
        }
    }
    
    function replyToDiscussion(discussionId, userName) {
        replyingTo = discussionId;
        editingId = null;
        const input = document.getElementById('chatInput');
        const replyIndicator = document.getElementById('replyIndicator');
        const replyText = document.getElementById('replyText');
        
        if (replyIndicator && replyText) {
            replyText.innerHTML = `Balas ke <strong>${escapeHtml(userName)}</strong>`;
            replyIndicator.classList.remove('hidden');
        }
        
        input.placeholder = `Balas ke ${userName}...`;
        input.focus();
    }
    
    function cancelReply() {
        replyingTo = null;
        editingId = null;
        isEditing = false; // Reset flag saat cancel
        const input = document.getElementById('chatInput');
        const replyIndicator = document.getElementById('replyIndicator');
        
        if (replyIndicator) {
            replyIndicator.classList.add('hidden');
        }
        
        input.placeholder = 'Tulis pesan diskusi...';
        input.value = '';
    }
    
    function editDiscussion(discussionId, currentMessage) {
        console.log('✏️ Starting edit for discussion:', discussionId, 'Message:', currentMessage);
        editingId = discussionId;
        replyingTo = null;
        isEditing = true; // Set flag saat mulai edit
        const input = document.getElementById('chatInput');
        const replyIndicator = document.getElementById('replyIndicator');
        
        if (replyIndicator) {
            replyIndicator.classList.add('hidden');
        }
        
        // Set input value dan placeholder
        input.value = currentMessage;
        input.placeholder = 'Edit pesan...';
        input.focus();
        
        // Scroll input into view jika perlu
        input.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    
    function deleteDiscussion(discussionId) {
        if (!confirm('Apakah Anda yakin ingin menghapus diskusi ini?')) return;
        
        console.log('🗑️ Deleting discussion:', discussionId);
        
        fetch('<?= base_url('discussion') ?>/' + discussionId, {
            method: 'DELETE',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            console.log('Delete response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Delete response data:', data);
            if (data.success) {
                alert('Diskusi berhasil dihapus!');
                // Reload messages setelah delay kecil untuk memastikan data sudah tersimpan
                // Gunakan forceScroll untuk memastikan refresh dilakukan
                setTimeout(() => {
                    loadDiscussionMessages(false);
                }, 800); // Delay lebih lama untuk memastikan tidak conflict dengan auto-refresh
            } else {
                alert('Gagal menghapus diskusi: ' + (data.message || 'Terjadi kesalahan'));
            }
        })
        .catch(err => {
            console.error('Error deleting discussion:', err);
            alert('Terjadi kesalahan saat menghapus diskusi: ' + err.message);
        });
    }
    

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function formatDate(dateString, includeTime = true) {
        if (!dateString) return '';
        
        try {
            // Handle various date formats from database
            let date;
            
            // Try to parse the date string
            // MySQL format: "YYYY-MM-DD HH:MM:SS" - replace space with T for ISO format
            if (typeof dateString === 'string') {
                // Replace space with T to make it ISO compatible
                const isoString = dateString.replace(' ', 'T');
                date = new Date(isoString);
            } else {
                date = new Date(dateString);
            }
            
            // Check if date is valid
            if (isNaN(date.getTime())) {
                return '';
            }
            
            const options = {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            };
            
            if (includeTime) {
                options.hour = '2-digit';
                options.minute = '2-digit';
            }
            
            return date.toLocaleDateString('id-ID', options);
        } catch (e) {
            console.error('Date format error:', e);
            return '';
        }
    }
    
    function formatTime(dateString) {
        if (!dateString) return '';
        
        try {
            let date;
            if (typeof dateString === 'string') {
                const isoString = dateString.replace(' ', 'T');
                date = new Date(isoString);
            } else {
                date = new Date(dateString);
            }
            
            if (isNaN(date.getTime())) {
                return '';
            }
            
            return date.toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit'
            });
        } catch (e) {
            console.error('Time format error:', e);
            return '';
        }
    }

    // Handle Enter key
    document.addEventListener('keypress', (e) => {
        const chatInput = document.getElementById('chatInput');
        if (chatInput && e.key === 'Enter' && document.activeElement === chatInput) {
            sendDiscussionMessage();
        }
    });

    // Auto-refresh messages setiap 5 detik (diperlambat untuk mengurangi beban)
    // Hanya refresh jika user tidak sedang scroll ke atas dan tidak sedang mengedit
    let autoRefreshStarted = false; // Flag untuk memastikan hanya satu interval
    
    function startAutoRefresh() {
        // Prevent multiple intervals
        if (autoRefreshStarted) {
            console.log('⏸️ Auto-refresh already started, skipping...');
            return;
        }
        
        if (autoRefreshInterval) {
            clearInterval(autoRefreshInterval);
            autoRefreshInterval = null;
        }
        
        autoRefreshStarted = true;
        console.log('🔄 Starting auto-refresh interval');
        
        autoRefreshInterval = setInterval(() => {
            const chatWindow = document.getElementById('chatWindow');
            if (!chatWindow || chatWindow.classList.contains('hidden')) {
                return; // Jangan refresh jika chat window tertutup
            }
            
            // Jangan refresh jika sedang loading atau user sedang mengedit
            if (isLoadingMessages) {
                console.log('⏸️ Skip refresh: already loading');
                return; // Skip jika masih loading request sebelumnya
            }
            
            // Jangan refresh jika user sedang mengedit atau input sedang fokus
            const input = document.getElementById('chatInput');
            if (isEditing || editingId !== null || replyingTo !== null || (input && document.activeElement === input)) {
                console.log('⏸️ Skip refresh: user is editing/replying');
                return;
            }
            
            const container = document.getElementById('messagesContainer');
            if (!container) {
                return;
            }
            
            const currentScrollTop = container.scrollTop;
            const scrollHeight = container.scrollHeight;
            const clientHeight = container.clientHeight;
            const isNearBottom = (scrollHeight - currentScrollTop - clientHeight) < 100;
            
            // Hanya refresh jika user di bottom atau tidak sedang scroll aktif
            if (isNearBottom || !isUserScrolling) {
                console.log('🔄 Auto-refresh triggered');
                // Pastikan tidak ada request yang sedang berjalan
                if (!isLoadingMessages) {
                    loadDiscussionMessages(false); // false = jangan force scroll, biarkan natural behavior
                }
            } else {
                console.log('⏸️ Skip refresh: user is scrolling up');
            }
        }, 6000); // Diperlambat menjadi 6 detik untuk mengurangi beban
    }
    
    // Start auto-refresh setelah DOM ready (hanya sekali)
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(startAutoRefresh, 1000); // Delay 1 detik setelah DOM ready
        });
    } else {
        setTimeout(startAutoRefresh, 1000); // Delay 1 detik untuk memastikan semua sudah loaded
    }
    
    // Handle Escape key to cancel edit
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && (editingId !== null || replyingTo !== null)) {
            cancelReply();
        }
    });

    // Load messages on page load (hanya jika chat window sudah visible)
    // Hapus window.load karena bisa conflict dengan auto-refresh
    // Load akan dilakukan saat chat window dibuka atau oleh auto-refresh
</script>

<?php if (!empty($is_preview) && $is_preview && empty($is_creator)): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle tombol Gabung Forum di preview mode
    const btnGabungPreview = document.getElementById('btnGabungPreview');
    
    if (btnGabungPreview) {
        btnGabungPreview.addEventListener('click', async function(e) {
            e.preventDefault();
            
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
            this.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i> Memproses...';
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
                        alert('Berhasil bergabung dengan forum "' + forumNama + '"!\n\nAnda akan diarahkan ke tab Forum Anda.');
                        window.location.href = '<?= base_url('forum/list?tab=anda') ?>';
                    } else {
                        alert('Gagal: ' + (result.message || 'Gagal bergabung dengan forum'));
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
                alert('Terjadi kesalahan: ' + error.message);
                this.disabled = false;
                this.innerHTML = originalText;
                if (typeof lucide !== 'undefined') {
                    setTimeout(() => lucide.createIcons(), 50);
                }
            }
        });
    }
});
</script>
<?php endif; ?>

<?= $this->endSection(); ?>