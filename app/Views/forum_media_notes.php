<?= $this->extend('layout/template'); ?> 
<?= $this->section('forum'); ?>

<div class="min-h-screen bg-gradient-to-br from-gray-50 via-white to-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-12">
        <!-- Header Section with Gradient Background -->
        <div class="mb-8">
            <a href="<?= base_url('forum/' . ($forum['forum_id'] ?? '')) ?>" 
               class="inline-flex items-center gap-2 text-[#7F5A83] hover:text-[#0D324D] font-semibold mb-6 transition-all group">
                <i data-lucide="chevron-left" class="w-5 h-5 group-hover:-translate-x-1 transition-transform"></i> 
                <span>Kembali ke Forum</span>
            </a>
            
            <!-- Header Card -->
            <div class="bg-gradient-to-r from-[#7F5A83] via-[#9D6FA5] to-[#0D324D] rounded-2xl shadow-2xl p-8 mb-8 text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full -mr-32 -mt-32 blur-3xl"></div>
                <div class="absolute bottom-0 left-0 w-48 h-48 bg-white/10 rounded-full -ml-24 -mb-24 blur-3xl"></div>
                <div class="relative z-10">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                        <div>
                            <h1 class="text-4xl md:text-5xl font-bold mb-3 drop-shadow-lg">Media & Catatan</h1>
                            <p class="text-white/90 text-base md:text-lg">Kelola media dan catatan forum Anda dengan mudah</p>
                        </div>
                        <?php if ($is_creator || $can_upload): ?>
                        <div class="flex flex-wrap gap-3">
                            <button onclick="openUploadModal()" 
                                    class="bg-white/20 backdrop-blur-md text-white px-6 py-3 rounded-xl font-semibold text-base flex items-center gap-2 hover:bg-white/30 hover:shadow-xl hover:scale-105 transition-all border border-white/30 shadow-lg">
                                <i data-lucide="upload" class="w-5 h-5"></i> 
                                <span>Upload Media</span>
                            </button>
                            <button onclick="openCreateNoteModal()" 
                                    class="bg-white text-[#0D324D] px-6 py-3 rounded-xl font-semibold text-base flex items-center gap-2 hover:bg-gray-100 hover:shadow-xl hover:scale-105 transition-all shadow-lg">
                                <i data-lucide="file-plus" class="w-5 h-5"></i> 
                                <span>Buat Catatan</span>
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs with Modern Design -->
        <div class="mb-8 bg-white rounded-2xl shadow-lg border border-gray-200 overflow-hidden">
            <div class="flex gap-2 p-2 bg-gray-50">
                <button onclick="switchTab('media')" 
                        id="tab-media" 
                        class="flex-1 px-6 py-4 font-bold text-base border-2 border-[#7F5A83] text-[#7F5A83] bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl transition-all flex items-center justify-center gap-2 shadow-md">
                    <i data-lucide="image" class="w-5 h-5"></i> 
                    <span>Media</span>
                    <?php if (isset($total_media) && $total_media > 0): ?>
                        <span class="bg-[#7F5A83] text-white text-xs px-2.5 py-1 rounded-full font-bold shadow-sm"><?= $total_media ?></span>
                    <?php elseif (!empty($media) && count($media) > 0): ?>
                        <span class="bg-[#7F5A83] text-white text-xs px-2.5 py-1 rounded-full font-bold shadow-sm"><?= count($media) ?></span>
                    <?php endif; ?>
                </button>
                <button onclick="switchTab('notes')" 
                        id="tab-notes" 
                        class="flex-1 px-6 py-4 font-bold text-base border-2 border-transparent text-gray-600 hover:text-[#0D324D] hover:bg-gray-100 rounded-xl transition-all flex items-center justify-center gap-2">
                    <i data-lucide="file-text" class="w-5 h-5"></i> 
                    <span>Catatan</span>
                    <?php if (isset($total_notes) && $total_notes > 0): ?>
                        <span class="bg-[#0D324D] text-white text-xs px-2.5 py-1 rounded-full font-bold shadow-sm"><?= $total_notes ?></span>
                    <?php elseif (!empty($notes) && count($notes) > 0): ?>
                        <span class="bg-[#0D324D] text-white text-xs px-2.5 py-1 rounded-full font-bold shadow-sm"><?= count($notes) ?></span>
                    <?php endif; ?>
                </button>
            </div>
        </div>

    <!-- Media Tab Content -->
    <div id="content-media" class="tab-content">
    <?php if (!empty($media) && is_array($media) && count($media) > 0): ?>
        <div id="media-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 mb-8">
            <?php foreach ($media as $index => $item): ?>
                <?php 
                $mediaId = $item['media_id'] ?? 0;
                $fileUrl = $item['file_url'] ?? '';
                $fileName = $item['file_name'] ?? 'file';
                $uploaderName = $item['uploader_name'] ?? 'Unknown';
                $createdAt = $item['created_at'] ?? '';
                
                // Determine file type
                $fileExt = strtolower(pathinfo($fileUrl, PATHINFO_EXTENSION));
                $isImage = in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
                $isVideo = in_array($fileExt, ['mp4', 'webm', 'ogg', 'mov', 'avi']);
                ?>
                <div class="media-item bg-white border-2 border-gray-200 rounded-xl shadow-md hover:shadow-2xl transition-all duration-300 group overflow-hidden" data-index="<?= $index ?>">
                    <!-- Media Preview -->
                    <div class="bg-gradient-to-br from-gray-100 to-gray-200 rounded-t-xl h-56 flex items-center justify-center overflow-hidden relative cursor-pointer" onclick="viewMedia(<?= $mediaId ?>)">
                        <?php if ($isImage && $fileUrl): ?>
                            <img src="<?= htmlspecialchars($fileUrl) ?>" 
                                 alt="<?= htmlspecialchars($fileName) ?>" 
                                 class="w-full h-full object-cover group-hover/preview:scale-110 transition-transform duration-500"
                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'text-gray-500 text-center p-4\'><i data-lucide=\'image-off\' class=\'w-16 h-16 mx-auto mb-2 text-gray-400\'></i><p class=\'text-sm text-gray-600\'>Gambar tidak dapat dimuat</p></div>'; lucide.createIcons();">
                            <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-all duration-300 flex items-center justify-center">
                                <i data-lucide="eye" class="w-8 h-8 text-white opacity-0 group-hover:opacity-100 transition-opacity"></i>
                            </div>
                        <?php elseif ($isVideo && $fileUrl): ?>
                            <div class="relative w-full h-full">
                                <video src="<?= htmlspecialchars($fileUrl) ?>" class="w-full h-full object-cover" muted></video>
                                <div class="absolute inset-0 bg-black/30 flex items-center justify-center group-hover:bg-black/40 transition-all">
                                    <div class="bg-white/20 backdrop-blur-sm rounded-full p-4 group-hover:scale-110 transition-transform">
                                        <i data-lucide="play" class="w-12 h-12 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-gray-500 text-center p-4">
                                <div class="bg-gradient-to-br from-[#7F5A83] to-[#0D324D] rounded-full w-20 h-20 mx-auto mb-3 flex items-center justify-center">
                                    <i data-lucide="file" class="w-10 h-10 text-white"></i>
                                </div>
                                <p class="text-sm font-semibold text-gray-700"><?= strtoupper($fileExt ?: 'FILE') ?></p>
                                <p class="text-xs mt-1 truncate px-2 text-gray-600"><?= htmlspecialchars($fileName) ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <!-- File Type Badge -->
                        <div class="absolute top-3 right-3 bg-gradient-to-r from-[#7F5A83] to-[#0D324D] text-white text-xs font-bold px-3 py-1.5 rounded-full shadow-lg backdrop-blur-sm border border-white/20">
                            <?= strtoupper($fileExt ?: 'FILE') ?>
                        </div>
                    </div>

                    <!-- Media Info -->
                    <div class="p-5 bg-white">
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <div class="flex-1 min-w-0">
                                <h3 class="font-bold text-gray-800 text-sm mb-2 truncate group-hover:text-[#7F5A83] transition-colors" title="<?= htmlspecialchars($fileName) ?>">
                                    <?= htmlspecialchars($fileName) ?>
                                </h3>
                            </div>
                            <div class="flex gap-1.5">
                                <button onclick="event.stopPropagation(); viewMediaFullscreen(<?= $mediaId ?>)" 
                                        class="text-gray-400 hover:text-[#7F5A83] hover:bg-purple-50 p-2 rounded-lg transition-all flex-shrink-0" 
                                        title="Lihat Fullscreen">
                                    <i data-lucide="maximize-2" class="w-4 h-4"></i>
                                </button>
                                <?php if ($is_creator || ($item['user_id'] ?? null) == (session()->get('userId') ?? null)): ?>
                                    <button onclick="event.stopPropagation(); deleteMedia(<?= $mediaId ?>)" 
                                            class="text-gray-400 hover:text-red-600 hover:bg-red-50 p-2 rounded-lg transition-all flex-shrink-0" 
                                            title="Hapus Media">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="space-y-2 pt-3 border-t border-gray-100">
                            <div class="flex items-center gap-2 text-xs text-gray-600 bg-gray-50 px-3 py-2 rounded-lg">
                                <div class="w-6 h-6 rounded-full bg-gradient-to-r from-[#7F5A83] to-[#9D6FA5] flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                                    <?= strtoupper(substr($uploaderName, 0, 1)) ?>
                                </div>
                                <span class="truncate font-medium" title="<?= htmlspecialchars($uploaderName) ?>"><?= htmlspecialchars($uploaderName) ?></span>
                            </div>
                            <?php if ($createdAt): ?>
                                <div class="flex items-center gap-2 text-xs text-gray-500 bg-gray-50 px-3 py-2 rounded-lg">
                                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#0D324D] flex-shrink-0"></i>
                                    <span><?= date('d M Y', strtotime($createdAt)) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Media Pagination (Client-side) -->
        <?php if (count($media) > 8): ?>
            <div id="media-pagination" class="flex justify-center items-center gap-2 mt-8">
                <!-- Pagination will be generated by JavaScript -->
            </div>
        <?php endif; ?>
    <?php else: ?>
        <!-- Empty State for Media -->
        <div id="empty-media" class="text-center py-24 bg-gradient-to-br from-white via-gray-50 to-gray-100 rounded-2xl border-2 border-dashed border-gray-300 shadow-inner">
            <div class="max-w-md mx-auto">
                <div class="bg-gradient-to-br from-[#7F5A83] to-[#0D324D] rounded-full w-28 h-28 mx-auto mb-6 flex items-center justify-center shadow-2xl transform hover:scale-110 transition-transform">
                    <i data-lucide="image-off" class="w-14 h-14 text-white"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">Belum Ada Media</h3>
                <p class="text-gray-600 mb-8 text-base">Mulai dengan mengupload media pertama Anda untuk berbagi dengan anggota forum</p>
                <?php if ($is_creator || $can_upload): ?>
                    <button onclick="openUploadModal()" 
                            class="bg-gradient-to-r from-[#7F5A83] to-[#9D6FA5] text-white px-8 py-4 rounded-xl font-bold text-base hover:shadow-2xl hover:scale-105 transition-all flex items-center gap-2 mx-auto shadow-lg">
                        <i data-lucide="upload" class="w-5 h-5"></i>
                        Upload Media Pertama
                    </button>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    </div>

    <!-- Notes Tab Content -->
    <div id="content-notes" class="tab-content hidden">
        <?php if (!empty($notes) && is_array($notes) && count($notes) > 0): ?>
            <div id="notes-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                <?php foreach ($notes as $noteIndex => $note): ?>
                    <?php 
                    $noteId = $note['note_id'] ?? 0;
                    $judul = $note['judul'] ?? 'Untitled';
                    $kategori = $note['kategori'] ?? '';
                    $mataKuliah = $note['mata_kuliah'] ?? '';
                    $deskripsi = $note['deskripsi'] ?? '';
                    $authorName = $note['author_name'] ?? 'Unknown';
                    $createdAt = $note['created_at'] ?? '';
                    ?>
                    <div class="note-item bg-white border-2 border-gray-200 rounded-2xl p-6 shadow-lg hover:shadow-2xl transition-all duration-300 group overflow-hidden transform hover:-translate-y-1 relative" data-index="<?= $noteIndex ?>">
                        <!-- Decorative gradient corner -->
                        <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-[#7F5A83]/10 to-transparent rounded-bl-full opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        
                        <!-- Note Header -->
                        <div class="flex items-start justify-between mb-4 relative z-10">
                            <div class="flex-1">
                                <h3 class="font-bold text-xl text-[#0D324D] mb-3 group-hover:text-[#7F5A83] transition line-clamp-2 cursor-pointer" onclick="viewNote(<?= $noteId ?>)">
                                    <?= htmlspecialchars($judul) ?>
                                </h3>
                                <div class="flex flex-wrap gap-2 mb-3">
                                    <?php if ($kategori): ?>
                                        <span class="inline-flex items-center gap-1.5 bg-gradient-to-r from-purple-100 to-purple-50 text-purple-700 text-xs font-bold px-3 py-1.5 rounded-full border border-purple-200 shadow-sm">
                                            <i data-lucide="tag" class="w-3.5 h-3.5"></i>
                                            <?= htmlspecialchars($kategori) ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($mataKuliah): ?>
                                        <span class="inline-flex items-center gap-1.5 bg-gradient-to-r from-blue-100 to-blue-50 text-blue-700 text-xs font-bold px-3 py-1.5 rounded-full border border-blue-200 shadow-sm">
                                            <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                                            <?= htmlspecialchars($mataKuliah) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="flex gap-1.5">
                                <button onclick="event.stopPropagation(); editNote(<?= $noteId ?>)" 
                                        class="text-gray-400 hover:text-[#7F5A83] hover:bg-purple-50 p-2.5 rounded-lg transition-all flex-shrink-0 shadow-sm hover:shadow-md" 
                                        title="Edit Catatan">
                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                </button>
                                <?php if ($is_creator || ($note['user_id'] ?? null) == (session()->get('userId') ?? null)): ?>
                                    <button onclick="event.stopPropagation(); deleteNote(<?= $noteId ?>)" 
                                            class="text-gray-400 hover:text-red-600 hover:bg-red-50 p-2.5 rounded-lg transition-all flex-shrink-0 shadow-sm hover:shadow-md" 
                                            title="Hapus Catatan">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Note Description -->
                        <div class="mb-5 cursor-pointer relative z-10" onclick="viewNote(<?= $noteId ?>)">
                            <?php if ($deskripsi): ?>
                                <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl p-4 border border-gray-100">
                                    <p class="text-gray-700 text-sm leading-relaxed line-clamp-3">
                                        <?= htmlspecialchars($deskripsi) ?>
                                    </p>
                                </div>
                            <?php else: ?>
                                <div class="bg-gray-50 rounded-xl p-4 border border-gray-100 text-center">
                                    <p class="text-gray-400 text-sm italic">Tidak ada deskripsi</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Note Footer -->
                        <div class="flex items-center justify-between pt-4 border-t border-gray-100 relative z-10">
                            <div class="flex items-center gap-2.5 text-xs text-gray-600 bg-gray-50 px-3 py-2 rounded-lg">
                                <div class="w-7 h-7 rounded-full bg-gradient-to-r from-[#7F5A83] to-[#0D324D] flex items-center justify-center text-white text-xs font-bold shadow-sm">
                                    <?= strtoupper(substr($authorName, 0, 1)) ?>
                                </div>
                                <span class="font-semibold"><?= htmlspecialchars($authorName) ?></span>
                            </div>
                            <?php if ($createdAt): ?>
                                <div class="flex items-center gap-1.5 text-xs text-gray-500 bg-gray-50 px-3 py-2 rounded-lg">
                                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#0D324D]"></i>
                                    <span class="font-medium"><?= date('d M Y', strtotime($createdAt)) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Notes Pagination (Client-side) -->
            <?php if (count($notes) > 6): ?>
                <div id="notes-pagination" class="flex justify-center items-center gap-2 mt-8">
                    <!-- Pagination will be generated by JavaScript -->
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="text-center py-24 bg-gradient-to-br from-white via-gray-50 to-gray-100 rounded-2xl border-2 border-dashed border-gray-300 shadow-inner">
                <div class="max-w-md mx-auto">
                    <div class="bg-gradient-to-br from-[#0D324D] to-[#7F5A83] rounded-full w-28 h-28 mx-auto mb-6 flex items-center justify-center shadow-2xl transform hover:scale-110 transition-transform">
                        <i data-lucide="file-text" class="w-14 h-14 text-white"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-800 mb-3">Belum Ada Catatan</h3>
                    <p class="text-gray-600 mb-8 text-base">Buat catatan pertama untuk forum ini dan bagikan pengetahuan Anda</p>
                    <?php if ($is_creator || $can_upload): ?>
                        <button onclick="openCreateNoteModal()" 
                                class="bg-gradient-to-r from-[#0D324D] to-[#1a4a5c] text-white px-8 py-4 rounded-xl font-bold text-base hover:shadow-2xl hover:scale-105 transition-all flex items-center gap-2 mx-auto shadow-lg">
                            <i data-lucide="file-plus" class="w-5 h-5"></i>
                            Buat Catatan Pertama
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    </div>
</div>

<!-- Modal Upload Media -->
<div id="modalUploadMedia" class="fixed inset-0 bg-black/60 flex items-center justify-center hidden z-50 backdrop-blur-md">
    <div class="bg-white w-[90%] max-w-[600px] rounded-2xl shadow-2xl overflow-hidden transform transition-all">
        <div class="bg-gradient-to-r from-[#7F5A83] via-[#9D6FA5] to-[#7F5A83] text-white px-6 py-5 flex justify-between items-center relative overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-r from-[#7F5A83] via-[#9D6FA5] to-[#0D324D] animate-pulse"></div>
            <h2 class="text-xl font-bold flex items-center gap-2 relative z-10">
                <i data-lucide="upload" class="w-6 h-6"></i>
                Upload Media
            </h2>
            <button onclick="closeUploadModal()" 
                    class="text-white hover:text-gray-200 hover:bg-white/20 p-2 rounded-lg transition-all relative z-10">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        <form id="formUploadMedia" class="p-6 space-y-5 bg-gradient-to-br from-gray-50 to-white">
            <?= csrf_field() ?>
            
            <!-- Info Box -->
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded-lg">
                <div class="flex items-start gap-3">
                    <i data-lucide="info" class="w-5 h-5 text-blue-600 mt-0.5 flex-shrink-0"></i>
                    <div>
                        <p class="text-sm font-semibold text-blue-900 mb-1">Cara Upload Media:</p>
                        <ul class="text-sm text-blue-800 space-y-1 list-disc list-inside">
                            <li>Klik tombol "Pilih File" di bawah ini</li>
                            <li>Pilih file dari komputer Anda (gambar, video, PDF, atau dokumen)</li>
                            <li>Maksimal ukuran file: 50MB</li>
                            <li>Klik tombol "Upload" untuk mengirim file</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 border-2 border-gray-200 shadow-sm hover:border-[#7F5A83] transition-colors">
                <label class="block font-bold mb-3 text-gray-700 flex items-center gap-2">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-[#7F5A83] to-[#9D6FA5] flex items-center justify-center">
                        <i data-lucide="file" class="w-5 h-5 text-white"></i>
                    </div>
                    <span>Pilih File <span class="text-red-500">*</span></span>
                </label>
                <input type="file" id="fileInput" name="file" required accept="image/*,video/*,.pdf,.doc,.docx" 
                       class="w-full border-2 border-gray-300 px-4 py-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7F5A83] focus:border-[#7F5A83] transition file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-[#7F5A83] file:text-white hover:file:bg-[#9D6FA5]">
                <p class="text-xs text-gray-500 mt-2">Format yang didukung: Gambar (JPG, PNG, GIF), Video (MP4, WebM), PDF, Dokumen (DOC, DOCX)</p>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                <button type="button" onclick="closeUploadModal()" 
                        class="bg-gray-200 text-gray-700 px-6 py-3 rounded-xl hover:bg-gray-300 hover:shadow-md transition-all font-semibold flex items-center gap-2">
                    <i data-lucide="x" class="w-4 h-4"></i>
                    Batal
                </button>
                <button type="submit" id="btnUploadMedia" 
                        class="bg-gradient-to-r from-[#7F5A83] to-[#9D6FA5] text-white px-6 py-3 rounded-xl hover:shadow-xl hover:scale-105 transition-all font-bold flex items-center gap-2 shadow-lg">
                    <i data-lucide="upload" class="w-4 h-4"></i>
                    Upload
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal View Media -->
<div id="modalViewMedia" class="fixed inset-0 bg-black/95 flex items-center justify-center hidden z-50 backdrop-blur-sm">
    <div class="bg-white w-[95vw] max-w-6xl rounded-2xl shadow-2xl overflow-hidden max-h-[95vh] overflow-y-auto transform transition-all">
        <div class="bg-gradient-to-r from-[#7F5A83] via-[#9D6FA5] to-[#0D324D] text-white px-6 py-5 flex justify-between items-center sticky top-0 z-20">
            <h2 class="text-2xl font-bold flex items-center gap-2">
                <i data-lucide="image" class="w-6 h-6"></i>
                Detail Media
            </h2>
            <button onclick="closeViewModal()" 
                    class="text-white hover:text-gray-200 hover:bg-white/20 p-2 rounded-lg transition-all">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        <div id="viewMediaContent" class="bg-gradient-to-br from-gray-50 to-white p-8">
            <!-- Media content will be loaded here -->
        </div>
    </div>
</div>

<!-- Modal Create/Edit Note -->
<div id="modalNote" class="fixed inset-0 bg-black/60 flex items-center justify-center hidden z-50 backdrop-blur-md">
    <div class="bg-white w-[90%] max-w-[700px] rounded-2xl shadow-2xl overflow-hidden max-h-[90vh] overflow-y-auto transform transition-all">
        <div class="bg-gradient-to-r from-[#7F5A83] via-[#9D6FA5] to-[#0D324D] text-white px-6 py-5 flex justify-between items-center relative overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/10 to-transparent animate-pulse"></div>
            <h2 class="text-xl font-bold flex items-center gap-2 relative z-10">
                <i data-lucide="file-text" class="w-6 h-6"></i>
                <span id="modalNoteTitle">Buat Catatan</span>
            </h2>
            <button onclick="closeNoteModal()" 
                    class="text-white hover:text-gray-200 hover:bg-white/20 p-2 rounded-lg transition-all relative z-10">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        <form id="formNote" class="p-6 space-y-5 bg-gradient-to-br from-gray-50 to-white">
            <?= csrf_field() ?>
            <input type="hidden" id="noteId" name="note_id" value="">
            
            <!-- Info Box -->
            <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-lg">
                <div class="flex items-start gap-3">
                    <i data-lucide="info" class="w-5 h-5 text-green-600 mt-0.5 flex-shrink-0"></i>
                    <div>
                        <p class="text-sm font-semibold text-green-900 mb-1">Cara Membuat Catatan:</p>
                        <ul class="text-sm text-green-800 space-y-1 list-disc list-inside">
                            <li>Isi <strong>Judul Catatan</strong> (wajib) - berikan judul yang jelas</li>
                            <li>Isi <strong>Kategori</strong> (opsional) - misalnya: Tugas, Materi, Ringkasan</li>
                            <li>Isi <strong>Mata Kuliah</strong> (opsional) - nama mata kuliah terkait</li>
                            <li>Isi <strong>Deskripsi</strong> (opsional) - detail atau isi catatan Anda</li>
                            <li>Klik tombol "Simpan" untuk menyimpan catatan</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 border-2 border-gray-200 shadow-sm hover:border-[#0D324D] transition-colors">
                <label class="block font-bold mb-3 text-gray-700 flex items-center gap-2">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-[#0D324D] to-[#1a4a5c] flex items-center justify-center">
                        <i data-lucide="type" class="w-5 h-5 text-white"></i>
                    </div>
                    <span>Judul Catatan <span class="text-red-500">*</span></span>
                </label>
                <input type="text" id="noteJudul" name="judul" required 
                       placeholder="Masukkan judul catatan..." 
                       class="w-full border-2 border-gray-300 px-4 py-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#0D324D] focus:border-[#0D324D] transition">
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white rounded-xl p-5 border-2 border-gray-200 shadow-sm hover:border-purple-500 transition-colors">
                    <label class="block font-bold mb-3 text-gray-700 flex items-center gap-2">
                        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-purple-500 to-purple-600 flex items-center justify-center">
                            <i data-lucide="tag" class="w-5 h-5 text-white"></i>
                        </div>
                        <span>Kategori</span>
                    </label>
                    <input type="text" id="noteKategori" name="kategori" 
                           placeholder="Contoh: Tugas, Materi, dll" 
                           class="w-full border-2 border-gray-300 px-4 py-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition">
                </div>
                <div class="bg-white rounded-xl p-5 border-2 border-gray-200 shadow-sm hover:border-blue-500 transition-colors">
                    <label class="block font-bold mb-3 text-gray-700 flex items-center gap-2">
                        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center">
                            <i data-lucide="book-open" class="w-5 h-5 text-white"></i>
                        </div>
                        <span>Mata Kuliah</span>
                    </label>
                    <input type="text" id="noteMataKuliah" name="mata_kuliah" 
                           placeholder="Nama mata kuliah" 
                           class="w-full border-2 border-gray-300 px-4 py-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                </div>
            </div>

            <div class="bg-white rounded-xl p-5 border-2 border-gray-200 shadow-sm hover:border-[#0D324D] transition-colors">
                <label class="block font-bold mb-3 text-gray-700 flex items-center gap-2">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-[#0D324D] to-[#1a4a5c] flex items-center justify-center">
                        <i data-lucide="align-left" class="w-5 h-5 text-white"></i>
                    </div>
                    <span>Deskripsi</span>
                </label>
                <textarea id="noteDeskripsi" name="deskripsi" rows="6" 
                          placeholder="Tambahkan deskripsi catatan..." 
                          class="w-full border-2 border-gray-300 px-4 py-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#0D324D] focus:border-[#0D324D] transition resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                <button type="button" onclick="closeNoteModal()" 
                        class="bg-gray-200 text-gray-700 px-6 py-3 rounded-xl hover:bg-gray-300 hover:shadow-md transition-all font-semibold flex items-center gap-2">
                    <i data-lucide="x" class="w-4 h-4"></i>
                    Batal
                </button>
                <button type="submit" id="btnSubmitNote" 
                        class="bg-gradient-to-r from-[#0D324D] to-[#1a4a5c] text-white px-6 py-3 rounded-xl hover:shadow-xl hover:scale-105 transition-all font-bold flex items-center gap-2 shadow-lg">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal View Note -->
<div id="modalViewNote" class="fixed inset-0 bg-black/60 flex items-center justify-center hidden z-50 backdrop-blur-md">
    <div class="bg-white w-[90%] max-w-[800px] rounded-2xl shadow-2xl overflow-hidden max-h-[90vh] overflow-y-auto transform transition-all">
        <div class="bg-gradient-to-r from-[#0D324D] via-[#1a4a5c] to-[#7F5A83] text-white px-6 py-5 flex justify-between items-center sticky top-0 z-20 relative overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/10 to-transparent animate-pulse"></div>
            <h2 class="text-2xl font-bold relative z-10" id="viewNoteTitle">Detail Catatan</h2>
            <button onclick="closeViewNoteModal()" 
                    class="text-white hover:text-gray-200 hover:bg-white/20 p-2 rounded-lg transition-all relative z-10">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        <div id="viewNoteContent" class="p-8 bg-gradient-to-br from-gray-50 to-white">
            <!-- Note content will be loaded here -->
        </div>
    </div>
</div>

<script>
    lucide.createIcons();

    const forumId = <?= $forum['forum_id'] ?? 'null' ?>;
    let currentTab = '<?= htmlspecialchars($current_tab ?? 'media') ?>';

    // Tab Switching Functions
    function switchTab(tab) {
        currentTab = tab;
        
        const tabMedia = document.getElementById('tab-media');
        const tabNotes = document.getElementById('tab-notes');
        const contentMedia = document.getElementById('content-media');
        const contentNotes = document.getElementById('content-notes');
        const emptyMedia = document.getElementById('empty-media');
        
        if (tab === 'media') {
            tabMedia.classList.remove('border-transparent', 'text-gray-600', 'hover:text-[#0D324D]', 'hover:bg-gray-100');
            tabMedia.classList.add('border-2', 'border-[#7F5A83]', 'text-[#7F5A83]', 'bg-gradient-to-br', 'from-purple-50', 'to-purple-100', 'shadow-md');
            
            tabNotes.classList.remove('border-2', 'border-[#0D324D]', 'text-[#0D324D]', 'bg-gradient-to-br', 'from-gray-50', 'to-gray-100', 'shadow-md');
            tabNotes.classList.add('border-2', 'border-transparent', 'text-gray-600', 'hover:text-[#0D324D]', 'hover:bg-gray-100');
            
            contentMedia.classList.remove('hidden');
            contentNotes.classList.add('hidden');
            if (emptyMedia) {
                emptyMedia.classList.remove('hidden');
            }
        } else {
            tabNotes.classList.remove('border-transparent', 'text-gray-600', 'hover:text-[#0D324D]', 'hover:bg-gray-100');
            tabNotes.classList.add('border-2', 'border-[#0D324D]', 'text-[#0D324D]', 'bg-gradient-to-br', 'from-gray-50', 'to-gray-100', 'shadow-md');
            
            tabMedia.classList.remove('border-2', 'border-[#7F5A83]', 'text-[#7F5A83]', 'bg-gradient-to-br', 'from-purple-50', 'to-purple-100', 'shadow-md');
            tabMedia.classList.add('border-2', 'border-transparent', 'text-gray-600', 'hover:text-[#0D324D]', 'hover:bg-gray-100');
            
            contentMedia.classList.add('hidden');
            contentNotes.classList.remove('hidden');
            if (emptyMedia) {
                emptyMedia.classList.add('hidden');
            }
        }
    }

    // Initialize tab on page load
    document.addEventListener('DOMContentLoaded', () => {
        if (currentTab === 'notes') {
            switchTab('notes');
        } else {
            switchTab('media');
        }
    });

    // Media Modal Functions
    function openUploadModal() {
        // Check permission before opening (optional - backend will also validate)
        const modal = document.getElementById('modalUploadMedia');
        if (modal) {
            modal.classList.remove('hidden');
            // Focus on file input
            setTimeout(() => {
                const fileInput = document.getElementById('fileInput');
                if (fileInput) {
                    fileInput.focus();
                }
            }, 100);
        } else {
            alert('Modal upload tidak ditemukan. Silakan refresh halaman.');
        }
    }

    function closeUploadModal() {
        document.getElementById('modalUploadMedia').classList.add('hidden');
        document.getElementById('formUploadMedia').reset();
    }

    function viewMedia(mediaId) {
        viewMediaFullscreen(mediaId);
    }

    async function viewMediaFullscreen(mediaId) {
        const modal = document.getElementById('modalViewMedia');
        const container = document.getElementById('viewMediaContent');
        
        modal.classList.remove('hidden');
        container.innerHTML = '<div class="text-center py-8"><i data-lucide="loader-2" class="w-8 h-8 mx-auto animate-spin text-gray-400"></i><p class="mt-2 text-gray-500">Memuat media...</p></div>';
        setTimeout(() => lucide.createIcons(), 50);
        
        try {
            const response = await fetch('<?= base_url('forum') ?>/' + forumId + '/media/' + mediaId, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            
            let result;
            try {
                result = await response.json();
            } catch (parseError) {
                console.error('JSON Parse Error:', parseError);
                const text = await response.text();
                console.error('Response Text:', text);
                throw new Error('Invalid response from server');
            }
            
            if (result.success && result.data) {
                displayMediaDetail(result.data);
            } else {
                const errorMsg = result.message || result.error || 'Unknown error';
                const errorText = typeof errorMsg === 'object' ? JSON.stringify(errorMsg) : errorMsg;
                container.innerHTML = '<div class="text-center py-8 text-red-500"><p>Gagal memuat media: ' + escapeHtml(errorText) + '</p></div>';
            }
        } catch (err) {
            console.error('View Media Error:', err);
            container.innerHTML = '<div class="text-center py-8 text-red-500"><p>Terjadi kesalahan saat memuat media: ' + escapeHtml(err.message || 'Unknown error') + '</p></div>';
        }
    }

    function displayMediaDetail(media) {
        const container = document.getElementById('viewMediaContent');
        const fileUrl = media.file_url || '';
        const fileExt = fileUrl ? fileUrl.split('.').pop().toLowerCase() : '';
        const fileName = media.file_name || media.file_url?.split('/').pop() || 'file';
        const uploaderName = media.uploader_name || 'Unknown';
        const createdAt = formatDate(media.created_at, true);
        
        let mediaHTML = '';
        const isImage = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(fileExt);
        const isVideo = ['mp4', 'webm', 'ogg', 'mov', 'avi'].includes(fileExt);
        
        if (isImage && fileUrl) {
            mediaHTML = `
                <div class="bg-gray-100 rounded-xl p-4 mb-4">
                    <img src="${escapeHtml(fileUrl)}" alt="${escapeHtml(fileName)}" 
                         class="w-full max-h-[70vh] object-contain rounded-lg shadow-lg mx-auto"
                         onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'text-center py-12\'><i data-lucide=\'image-off\' class=\'w-20 h-20 mx-auto mb-4 text-gray-400\'></i><p class=\'text-gray-600\'>Gambar tidak dapat dimuat</p></div>'; lucide.createIcons();">
                </div>
            `;
        } else if (isVideo && fileUrl) {
            mediaHTML = `
                <div class="bg-gray-100 rounded-xl p-4 mb-4">
                    <video src="${escapeHtml(fileUrl)}" controls class="w-full max-h-[70vh] rounded-lg shadow-lg mx-auto"></video>
                </div>
            `;
        } else {
            mediaHTML = `
                <div class="text-center py-12 bg-gradient-to-br from-gray-100 to-gray-200 rounded-xl mb-4">
                    <div class="bg-white rounded-full w-24 h-24 mx-auto mb-4 flex items-center justify-center shadow-lg">
                        <i data-lucide="file" class="w-12 h-12 text-gray-400"></i>
                    </div>
                    <p class="text-lg font-semibold text-gray-700">${escapeHtml(fileName)}</p>
                    <p class="text-sm text-gray-500 mt-2">Format: ${fileExt.toUpperCase() || 'FILE'}</p>
                </div>
            `;
        }
        
        container.innerHTML = `
            ${mediaHTML}
            <div class="bg-white rounded-xl p-6 border border-gray-200">
                <h3 class="text-2xl font-bold mb-4 text-gray-800">${escapeHtml(fileName)}</h3>
                <div class="space-y-3 text-gray-600 mb-6">
                    <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-r from-[#7F5A83] to-[#9D6FA5] flex items-center justify-center text-white font-bold">
                            ${escapeHtml(uploaderName.charAt(0).toUpperCase())}
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Diupload oleh</p>
                            <p class="font-semibold text-gray-800">${escapeHtml(uploaderName)}</p>
                        </div>
                    </div>
                    ${createdAt ? `
                        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                            <i data-lucide="calendar" class="w-5 h-5 text-[#0D324D]"></i>
                            <div>
                                <p class="text-xs text-gray-500">Diupload pada</p>
                                <p class="font-semibold text-gray-800">${createdAt}</p>
                            </div>
                        </div>
                    ` : ''}
                </div>
                ${fileUrl ? `
                    <div class="flex gap-3 pt-4 border-t border-gray-200">
                        <a href="${escapeHtml(fileUrl)}" download="${escapeHtml(fileName)}" 
                           class="flex-1 inline-flex items-center justify-center gap-2 bg-gradient-to-r from-[#7F5A83] to-[#9D6FA5] text-white px-6 py-3 rounded-lg hover:shadow-lg hover:scale-105 transition-all font-semibold">
                            <i data-lucide="download" class="w-5 h-5"></i> Download
                        </a>
                        <a href="${escapeHtml(fileUrl)}" target="_blank" 
                           class="flex-1 inline-flex items-center justify-center gap-2 bg-gray-200 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-300 hover:shadow-lg transition-all font-semibold">
                            <i data-lucide="external-link" class="w-5 h-5"></i> Buka di Tab Baru
                        </a>
                    </div>
                ` : ''}
            </div>
        `;
        
        setTimeout(() => lucide.createIcons(), 50);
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

    function closeViewModal() {
        document.getElementById('modalViewMedia').classList.add('hidden');
    }

    // Note Modal Functions
    function openCreateNoteModal() {
        // Check permission before opening (optional - backend will also validate)
        const modal = document.getElementById('modalNote');
        if (modal) {
            document.getElementById('modalNoteTitle').textContent = 'Buat Catatan';
            document.getElementById('formNote').reset();
            document.getElementById('noteId').value = '';
            modal.classList.remove('hidden');
            // Focus on judul input
            setTimeout(() => {
                const judulInput = document.getElementById('noteJudul');
                if (judulInput) {
                    judulInput.focus();
                }
            }, 100);
        } else {
            alert('Modal catatan tidak ditemukan. Silakan refresh halaman.');
        }
    }

    function closeNoteModal() {
        document.getElementById('modalNote').classList.add('hidden');
        document.getElementById('formNote').reset();
        document.getElementById('noteId').value = '';
    }

    async function editNote(noteId) {
        try {
            const response = await fetch('<?= base_url('forum') ?>/' + forumId + '/notes/' + noteId, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            
            let result;
            try {
                result = await response.json();
            } catch (parseError) {
                console.error('JSON Parse Error:', parseError);
                const text = await response.text();
                console.error('Response Text:', text);
                throw new Error('Invalid response from server');
            }
            
            if (result.success && result.data) {
                const note = result.data;
                document.getElementById('modalNoteTitle').textContent = 'Edit Catatan';
                document.getElementById('noteId').value = note.note_id || noteId;
                document.getElementById('noteJudul').value = note.judul || '';
                document.getElementById('noteKategori').value = note.kategori || '';
                document.getElementById('noteMataKuliah').value = note.mata_kuliah || '';
                document.getElementById('noteDeskripsi').value = note.deskripsi || '';
                document.getElementById('modalNote').classList.remove('hidden');
            } else {
                const errorMsg = result.message || result.error || 'Unknown error';
                const errorText = typeof errorMsg === 'object' ? JSON.stringify(errorMsg) : errorMsg;
                alert('Gagal memuat data catatan: ' + errorText);
            }
        } catch (err) {
            console.error('Edit Note Error:', err);
            alert('Terjadi kesalahan saat memuat data catatan: ' + (err.message || 'Unknown error'));
        }
    }

    async function viewNote(noteId) {
        document.getElementById('modalViewNote').classList.remove('hidden');
        const container = document.getElementById('viewNoteContent');
        container.innerHTML = '<div class="text-center py-8"><i data-lucide="loader-2" class="w-8 h-8 mx-auto animate-spin text-gray-400"></i><p class="mt-2 text-gray-500">Memuat catatan...</p></div>';
        setTimeout(() => lucide.createIcons(), 50);

        try {
            const response = await fetch('<?= base_url('forum') ?>/' + forumId + '/notes/' + noteId, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            
            let result;
            try {
                result = await response.json();
            } catch (parseError) {
                console.error('JSON Parse Error:', parseError);
                const text = await response.text();
                console.error('Response Text:', text);
                throw new Error('Invalid response from server');
            }
            
            if (result.success && result.data) {
                displayNoteDetail(result.data);
            } else {
                const errorMsg = result.message || result.error || 'Unknown error';
                const errorText = typeof errorMsg === 'object' ? JSON.stringify(errorMsg) : errorMsg;
                container.innerHTML = '<div class="text-center py-8 text-red-500"><p>Gagal memuat catatan: ' + escapeHtml(errorText) + '</p></div>';
            }
        } catch (err) {
            console.error('View Note Error:', err);
            container.innerHTML = '<div class="text-center py-8 text-red-500"><p>Terjadi kesalahan saat memuat catatan: ' + escapeHtml(err.message || 'Unknown error') + '</p></div>';
        }
    }

    function displayNoteDetail(note) {
        const container = document.getElementById('viewNoteContent');
        const title = document.getElementById('viewNoteTitle');
        
        title.textContent = note.judul || 'Detail Catatan';
        
        const createdAt = formatDate(note.created_at, true);
        const updatedAt = formatDate(note.updated_at, true);
        
        container.innerHTML = `
            <div class="space-y-6">
                <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl p-6 border border-gray-200">
                    <h3 class="text-3xl font-bold text-[#0D324D] mb-4">${escapeHtml(note.judul || 'Untitled')}</h3>
                    <div class="flex flex-wrap gap-2 mb-4">
                        ${note.kategori ? `
                            <span class="inline-flex items-center gap-1.5 bg-gradient-to-r from-purple-100 to-purple-50 text-purple-700 text-sm font-semibold px-4 py-2 rounded-full border border-purple-200">
                                <i data-lucide="tag" class="w-4 h-4"></i>
                                ${escapeHtml(note.kategori)}
                            </span>
                        ` : ''}
                        ${note.mata_kuliah ? `
                            <span class="inline-flex items-center gap-1.5 bg-gradient-to-r from-blue-100 to-blue-50 text-blue-700 text-sm font-semibold px-4 py-2 rounded-full border border-blue-200">
                                <i data-lucide="book-open" class="w-4 h-4"></i>
                                ${escapeHtml(note.mata_kuliah)}
                            </span>
                        ` : ''}
                    </div>
                </div>
                
                ${note.deskripsi ? `
                    <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
                        <h4 class="font-bold text-gray-800 mb-3 flex items-center gap-2">
                            <i data-lucide="file-text" class="w-5 h-5 text-[#0D324D]"></i>
                            Deskripsi
                        </h4>
                        <div class="prose max-w-none">
                            <p class="text-gray-700 leading-relaxed whitespace-pre-wrap">${escapeHtml(note.deskripsi)}</p>
                        </div>
                    </div>
                ` : `
                    <div class="bg-gray-50 rounded-xl p-6 border border-gray-200 text-center">
                        <i data-lucide="file-text" class="w-12 h-12 mx-auto mb-3 text-gray-400"></i>
                        <p class="text-gray-500 italic">Tidak ada deskripsi</p>
                    </div>
                `}
                
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex items-center gap-3 p-4 bg-gray-50 rounded-lg">
                            <div class="w-12 h-12 rounded-full bg-gradient-to-r from-[#7F5A83] to-[#9D6FA5] flex items-center justify-center text-white font-bold text-lg">
                                ${escapeHtml((note.author_name || 'U').charAt(0).toUpperCase())}
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Dibuat oleh</p>
                                <p class="font-semibold text-gray-800">${escapeHtml(note.author_name || 'Unknown')}</p>
                            </div>
                        </div>
                        ${createdAt ? `
                            <div class="flex items-center gap-3 p-4 bg-gray-50 rounded-lg">
                                <div class="w-12 h-12 rounded-full bg-gradient-to-r from-[#0D324D] to-[#1a4a5c] flex items-center justify-center">
                                    <i data-lucide="calendar" class="w-6 h-6 text-white"></i>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 mb-1">Dibuat pada</p>
                                    <p class="font-semibold text-gray-800">${createdAt}</p>
                                </div>
                            </div>
                        ` : ''}
                        ${updatedAt && updatedAt !== createdAt ? `
                            <div class="flex items-center gap-3 p-4 bg-gray-50 rounded-lg">
                                <div class="w-12 h-12 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center">
                                    <i data-lucide="edit" class="w-6 h-6 text-white"></i>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 mb-1">Diperbarui pada</p>
                                    <p class="font-semibold text-gray-800">${updatedAt}</p>
                                </div>
                            </div>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
        
        setTimeout(() => lucide.createIcons(), 50);
    }

    function closeViewNoteModal() {
        document.getElementById('modalViewNote').classList.add('hidden');
    }

    // Handle Media Upload Form
    document.getElementById('formUploadMedia').addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const form = e.target;
        const fileInput = document.getElementById('fileInput');
        const file = fileInput.files[0];
        
        // Validate file
        if (!file) {
            alert('Silakan pilih file terlebih dahulu!');
            return;
        }
        
        // Check file size (max 50MB)
        const maxSize = 50 * 1024 * 1024; // 50MB
        if (file.size > maxSize) {
            alert('Ukuran file terlalu besar! Maksimal 50MB.');
            return;
        }
        
        const formData = new FormData(form);
        formData.append('forum_id', forumId);
        
        const submitBtn = document.getElementById('btnUploadMedia');
        const originalBtnText = submitBtn.innerHTML;
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin inline"></i> Mengupload...';
        setTimeout(() => lucide.createIcons(), 50);
        
        try {
            const response = await fetch('<?= base_url('forum') ?>/' + forumId + '/media/upload', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            });
            
            let result;
            try {
                result = await response.json();
            } catch (parseError) {
                console.error('JSON Parse Error:', parseError);
                const text = await response.text();
                console.error('Response Text:', text);
                throw new Error('Invalid response from server');
            }
            
            if (result.success || (response.ok && (response.status === 200 || response.status === 201))) {
                // Show success notification
                const successMsg = document.createElement('div');
                successMsg.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center gap-2 animate-fade-in';
                successMsg.innerHTML = `
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                    <span>Media berhasil diupload!</span>
                `;
                document.body.appendChild(successMsg);
                setTimeout(() => lucide.createIcons(), 50);
                
                setTimeout(() => {
                    successMsg.remove();
                    closeUploadModal();
                    // Reload dan tetap di tab Media
                    window.location.href = '<?= base_url('forum/' . ($forum['forum_id'] ?? '') . '/media-notes') ?>?tab=media';
                }, 1500);
            } else {
                const errorMsg = result.message || result.error || 'Unknown error';
                if (typeof errorMsg === 'object') {
                    alert('Gagal upload media: ' + JSON.stringify(errorMsg));
                } else {
                    alert('Gagal upload media: ' + errorMsg);
                }
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
                setTimeout(() => lucide.createIcons(), 50);
            }
        } catch (err) {
            console.error('Error:', err);
            alert('Terjadi kesalahan saat upload media: ' + err.message);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
            setTimeout(() => lucide.createIcons(), 50);
        }
    });

    // Handle Note Form Submit
    document.getElementById('formNote').addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const noteId = document.getElementById('noteId').value;
        const isEdit = noteId !== '';
        
        const submitBtn = document.getElementById('btnSubmitNote');
        const originalBtnText = submitBtn.innerHTML;
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin inline"></i> Menyimpan...';
        setTimeout(() => lucide.createIcons(), 50);
        
        try {
            const judul = formData.get('judul')?.trim();
            if (!judul) {
                alert('Judul catatan harus diisi!');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
                setTimeout(() => lucide.createIcons(), 50);
                return;
            }
            
            const data = {
                judul: judul,
                kategori: formData.get('kategori')?.trim() || null,
                mata_kuliah: formData.get('mata_kuliah')?.trim() || null,
                deskripsi: formData.get('deskripsi')?.trim() || null
            };
            
            let url = '<?= base_url('forum') ?>/' + forumId + '/notes';
            if (isEdit) {
                url += '/' + noteId;
            }
            
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-HTTP-Method-Override': isEdit ? 'PATCH' : 'POST'
                },
                body: JSON.stringify(data)
            });
            
            let result;
            try {
                result = await response.json();
            } catch (parseError) {
                console.error('JSON Parse Error:', parseError);
                const text = await response.text();
                console.error('Response Text:', text);
                throw new Error('Invalid response from server');
            }
            
            if (result.success || (response.ok && (response.status === 200 || response.status === 201))) {
                const successMsg = document.createElement('div');
                successMsg.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center gap-2';
                successMsg.innerHTML = `
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                    <span>Catatan berhasil ${isEdit ? 'diperbarui' : 'dibuat'}!</span>
                `;
                document.body.appendChild(successMsg);
                setTimeout(() => lucide.createIcons(), 50);
                
                setTimeout(() => {
                    successMsg.remove();
                    closeNoteModal();
                    // Reload dan tetap di tab Catatan
                    window.location.href = '<?= base_url('forum/' . ($forum['forum_id'] ?? '') . '/media-notes') ?>?tab=notes';
                }, 1500);
            } else {
                const errorMsg = result.message || result.error || 'Unknown error';
                const errorText = typeof errorMsg === 'object' ? JSON.stringify(errorMsg) : errorMsg;
                alert('Gagal menyimpan catatan: ' + errorText);
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
                setTimeout(() => lucide.createIcons(), 50);
            }
        } catch (err) {
            console.error('Save Note Error:', err);
            alert('Terjadi kesalahan saat menyimpan catatan: ' + (err.message || 'Unknown error'));
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
            setTimeout(() => lucide.createIcons(), 50);
        }
    });

    // Delete Media Function
    async function deleteMedia(mediaId) {
        if (!confirm('Apakah Anda yakin ingin menghapus media ini?')) {
            return;
        }
        
        try {
            const response = await fetch('<?= base_url('forum') ?>/' + forumId + '/media/' + mediaId, {
                method: 'DELETE',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            
            let result;
            try {
                result = await response.json();
            } catch (parseError) {
                console.error('JSON Parse Error:', parseError);
                const text = await response.text();
                console.error('Response Text:', text);
                throw new Error('Invalid response from server');
            }
            
            if (result.success || (response.ok && response.status === 200)) {
                // Show success notification
                const successMsg = document.createElement('div');
                successMsg.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center gap-2';
                successMsg.innerHTML = `
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                    <span>Media berhasil dihapus!</span>
                `;
                document.body.appendChild(successMsg);
                setTimeout(() => lucide.createIcons(), 50);
                
                setTimeout(() => {
                    successMsg.remove();
                    // Reload dan tetap di tab Media
                    window.location.href = '<?= base_url('forum/' . ($forum['forum_id'] ?? '') . '/media-notes') ?>?tab=media';
                }, 1500);
            } else {
                const errorMsg = result.message || result.error || 'Unknown error';
                const errorText = typeof errorMsg === 'object' ? JSON.stringify(errorMsg) : errorMsg;
                alert('Gagal menghapus media: ' + errorText);
            }
        } catch (err) {
            console.error('Delete Media Error:', err);
            alert('Terjadi kesalahan saat menghapus media: ' + (err.message || 'Unknown error'));
        }
    }

    // Delete Note Function
    async function deleteNote(noteId) {
        if (!confirm('Apakah Anda yakin ingin menghapus catatan ini?')) {
            return;
        }
        
        try {
            const response = await fetch('<?= base_url('forum') ?>/' + forumId + '/notes/' + noteId, {
                method: 'DELETE',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            
            let result;
            try {
                result = await response.json();
            } catch (parseError) {
                console.error('JSON Parse Error:', parseError);
                const text = await response.text();
                console.error('Response Text:', text);
                throw new Error('Invalid response from server');
            }
            
            if (result.success || (response.ok && response.status === 200)) {
                // Show success notification
                const successMsg = document.createElement('div');
                successMsg.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center gap-2';
                successMsg.innerHTML = `
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                    <span>Catatan berhasil dihapus!</span>
                `;
                document.body.appendChild(successMsg);
                setTimeout(() => lucide.createIcons(), 50);
                
                setTimeout(() => {
                    successMsg.remove();
                    // Reload dan tetap di tab Catatan
                    window.location.href = '<?= base_url('forum/' . ($forum['forum_id'] ?? '') . '/media-notes') ?>?tab=notes';
                }, 1500);
            } else {
                const errorMsg = result.message || result.error || 'Unknown error';
                const errorText = typeof errorMsg === 'object' ? JSON.stringify(errorMsg) : errorMsg;
                alert('Gagal menghapus catatan: ' + errorText);
            }
        } catch (err) {
            console.error('Delete Note Error:', err);
            alert('Terjadi kesalahan saat menghapus catatan: ' + (err.message || 'Unknown error'));
        }
    }

    // Close modals when clicking outside
    document.getElementById('modalUploadMedia').addEventListener('click', (e) => {
        if (e.target.id === 'modalUploadMedia') {
            closeUploadModal();
        }
    });

    document.getElementById('modalNote').addEventListener('click', (e) => {
        if (e.target.id === 'modalNote') {
            closeNoteModal();
        }
    });

    document.getElementById('modalViewNote').addEventListener('click', (e) => {
        if (e.target.id === 'modalViewNote') {
            closeViewNoteModal();
        }
    });

    document.getElementById('modalViewMedia').addEventListener('click', (e) => {
        if (e.target.id === 'modalViewMedia') {
            closeViewModal();
        }
    });

    // Close modal with Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeViewModal();
            closeUploadModal();
            closeNoteModal();
            closeViewNoteModal();
        }
    });

    // ==================== CLIENT-SIDE PAGINATION ====================
    
    // Pagination Configuration
    const MEDIA_PER_PAGE = 8;
    const NOTES_PER_PAGE = 6;
    
    let mediaCurrentPage = 1;
    let notesCurrentPage = 1;
    
    // Initialize pagination on page load
    document.addEventListener('DOMContentLoaded', () => {
        initMediaPagination();
        initNotesPagination();
    });
    
    // Media Pagination Functions
    function initMediaPagination() {
        const mediaItems = document.querySelectorAll('.media-item');
        const totalMedia = mediaItems.length;
        
        if (totalMedia > MEDIA_PER_PAGE) {
            showMediaPage(1);
            renderMediaPagination();
        }
    }
    
    function showMediaPage(page) {
        const mediaItems = document.querySelectorAll('.media-item');
        const totalMedia = mediaItems.length;
        const totalPages = Math.ceil(totalMedia / MEDIA_PER_PAGE);
        
        mediaCurrentPage = page;
        
        const startIndex = (page - 1) * MEDIA_PER_PAGE;
        const endIndex = startIndex + MEDIA_PER_PAGE;
        
        mediaItems.forEach((item, index) => {
            if (index >= startIndex && index < endIndex) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
        
        renderMediaPagination();
        
        // Scroll to top of media section
        const mediaGrid = document.getElementById('media-grid');
        if (mediaGrid) {
            mediaGrid.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
    
    function renderMediaPagination() {
        const paginationContainer = document.getElementById('media-pagination');
        if (!paginationContainer) return;
        
        const mediaItems = document.querySelectorAll('.media-item');
        const totalMedia = mediaItems.length;
        const totalPages = Math.ceil(totalMedia / MEDIA_PER_PAGE);
        
        if (totalPages <= 1) {
            paginationContainer.innerHTML = '';
            return;
        }
        
        let html = '';
        
        // Previous button
        if (mediaCurrentPage > 1) {
            html += `
                <button onclick="showMediaPage(${mediaCurrentPage - 1})" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#7F5A83]/80 text-white hover:bg-[#7F5A83] transition shadow-sm">
                    <i data-lucide="chevron-left" class="w-5 h-5"></i>
                </button>
            `;
        }
        
        // Calculate page range
        let startPage = Math.max(1, mediaCurrentPage - 1);
        let endPage = Math.min(totalPages, mediaCurrentPage + 1);
        
        // Show first page if not in range
        if (startPage > 1) {
            html += `
                <button onclick="showMediaPage(1)" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#7F5A83]/80 text-white font-medium hover:bg-[#7F5A83] transition shadow-sm">
                    1
                </button>
            `;
            if (startPage > 2) {
                html += `<span class="text-gray-400 px-1">...</span>`;
            }
        }
        
        // Page numbers
        for (let i = startPage; i <= endPage; i++) {
            const isActive = i === mediaCurrentPage;
            html += `
                <button onclick="showMediaPage(${i})" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg font-medium transition shadow-sm ${isActive ? 'bg-[#5a3d5c] text-white ring-2 ring-[#7F5A83]/50' : 'bg-[#7F5A83]/80 text-white hover:bg-[#7F5A83]'}">
                    ${i}
                </button>
            `;
        }
        
        // Show last page if not in range
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                html += `<span class="text-gray-400 px-1">...</span>`;
            }
            html += `
                <button onclick="showMediaPage(${totalPages})" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#7F5A83]/80 text-white font-medium hover:bg-[#7F5A83] transition shadow-sm">
                    ${totalPages}
                </button>
            `;
        }
        
        // Next button
        if (mediaCurrentPage < totalPages) {
            html += `
                <button onclick="showMediaPage(${mediaCurrentPage + 1})" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#7F5A83]/80 text-white hover:bg-[#7F5A83] transition shadow-sm">
                    <i data-lucide="chevron-right" class="w-5 h-5"></i>
                </button>
            `;
        }
        
        paginationContainer.innerHTML = html;
        setTimeout(() => lucide.createIcons(), 50);
    }
    
    // Notes Pagination Functions
    function initNotesPagination() {
        const noteItems = document.querySelectorAll('.note-item');
        const totalNotes = noteItems.length;
        
        if (totalNotes > NOTES_PER_PAGE) {
            showNotesPage(1);
            renderNotesPagination();
        }
    }
    
    function showNotesPage(page) {
        const noteItems = document.querySelectorAll('.note-item');
        const totalNotes = noteItems.length;
        const totalPages = Math.ceil(totalNotes / NOTES_PER_PAGE);
        
        notesCurrentPage = page;
        
        const startIndex = (page - 1) * NOTES_PER_PAGE;
        const endIndex = startIndex + NOTES_PER_PAGE;
        
        noteItems.forEach((item, index) => {
            if (index >= startIndex && index < endIndex) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
        
        renderNotesPagination();
        
        // Scroll to top of notes section
        const notesGrid = document.getElementById('notes-grid');
        if (notesGrid) {
            notesGrid.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
    
    function renderNotesPagination() {
        const paginationContainer = document.getElementById('notes-pagination');
        if (!paginationContainer) return;
        
        const noteItems = document.querySelectorAll('.note-item');
        const totalNotes = noteItems.length;
        const totalPages = Math.ceil(totalNotes / NOTES_PER_PAGE);
        
        if (totalPages <= 1) {
            paginationContainer.innerHTML = '';
            return;
        }
        
        let html = '';
        
        // Previous button
        if (notesCurrentPage > 1) {
            html += `
                <button onclick="showNotesPage(${notesCurrentPage - 1})" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#7F5A83]/80 text-white hover:bg-[#7F5A83] transition shadow-sm">
                    <i data-lucide="chevron-left" class="w-5 h-5"></i>
                </button>
            `;
        }
        
        // Calculate page range
        let startPage = Math.max(1, notesCurrentPage - 1);
        let endPage = Math.min(totalPages, notesCurrentPage + 1);
        
        // Show first page if not in range
        if (startPage > 1) {
            html += `
                <button onclick="showNotesPage(1)" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#7F5A83]/80 text-white font-medium hover:bg-[#7F5A83] transition shadow-sm">
                    1
                </button>
            `;
            if (startPage > 2) {
                html += `<span class="text-gray-400 px-1">...</span>`;
            }
        }
        
        // Page numbers
        for (let i = startPage; i <= endPage; i++) {
            const isActive = i === notesCurrentPage;
            html += `
                <button onclick="showNotesPage(${i})" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg font-medium transition shadow-sm ${isActive ? 'bg-[#5a3d5c] text-white ring-2 ring-[#7F5A83]/50' : 'bg-[#7F5A83]/80 text-white hover:bg-[#7F5A83]'}">
                    ${i}
                </button>
            `;
        }
        
        // Show last page if not in range
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                html += `<span class="text-gray-400 px-1">...</span>`;
            }
            html += `
                <button onclick="showNotesPage(${totalPages})" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#7F5A83]/80 text-white font-medium hover:bg-[#7F5A83] transition shadow-sm">
                    ${totalPages}
                </button>
            `;
        }
        
        // Next button
        if (notesCurrentPage < totalPages) {
            html += `
                <button onclick="showNotesPage(${notesCurrentPage + 1})" 
                    class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#7F5A83]/80 text-white hover:bg-[#7F5A83] transition shadow-sm">
                    <i data-lucide="chevron-right" class="w-5 h-5"></i>
                </button>
            `;
        }
        
        paginationContainer.innerHTML = html;
        setTimeout(() => lucide.createIcons(), 50);
    }
</script>

<?= $this->endSection(); ?>
