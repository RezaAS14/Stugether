<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class Forum extends Controller
{
    private $apiBaseUrl = 'http://localhost:8081'; 
    private $perPage = 5; // Pagination muncul jika data lebih dari 5 

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        
        // Cek otentikasi: Dipertahankan, redirect ke login jika belum login
        if (!session()->get('isLoggedIn')) {
            session()->setFlashdata('error', 'Anda harus login untuk mengakses halaman forum.');
            return redirect()->to(url_to('login'))->withHeaders(['Location' => url_to('login')]);
        }
    }

    /**
     * Helper untuk highlight hasil pencarian
     */
    private function highlight_search_term($text, $search_term) { 
        if (empty($search_term)) { 
            return $text; 
        } 
        
        $pattern = '/(' . preg_quote($search_term, '/') . ')/i'; 
        return preg_replace($pattern, '<span class="search-highlight">$1</span>', $text); 
    } 

    /**
     * FUNGSI: Menghasilkan HTML Pagination
     */
    private function generate_pagination_html($current_page, $total_pages, $build_url)
    {
        if ($total_pages <= 1) {
            return '';
        }

        $html = '<div class="flex justify-center items-center gap-2 mt-8">';
        
        // Tombol Sebelumnya
        if ($current_page > 1) {
            $prev_url = $build_url($current_page - 1);
            $html .= '<a href="' . $prev_url . '" class="w-10 h-10 flex items-center justify-center rounded-full bg-[#7F5A83] text-white hover:opacity-90 transition">';
            $html .= '<i data-lucide="chevron-left" class="w-5 h-5"></i>';
            $html .= '</a>';
        }

        $start_page = max(1, $current_page - 1); 
        $end_page = min($total_pages, $current_page + 1); 
        
        // Tampilkan halaman pertama jika tidak termasuk range 
        if ($start_page > 1) {
            $first_url = $build_url(1);
            $html .= '<a href="' . $first_url . '" class="w-10 h-10 flex items-center justify-center rounded-full bg-[#7F5A83] text-white hover:opacity-90 transition">';
            $html .= '1';
            $html .= '</a>';
            if ($start_page > 2) {
                $html .= '<span class="text-gray-500">...</span>';
            }
        }

        // Tampilkan halaman di sekitar halaman saat ini
        for ($i = $start_page; $i <= $end_page; $i++) {
            $page_url = $build_url($i);
            $class = ($i == $current_page) ? 'bg-[#0D324D] text-white' : 'bg-[#7F5A83] text-white hover:opacity-90';
            $html .= '<a href="' . $page_url . '" class="w-10 h-10 flex items-center justify-center rounded-full ' . $class . ' transition">';
            $html .= $i;
            $html .= '</a>';
        }

        // Tampilkan halaman terakhir jika tidak termasuk range
        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) {
                $html .= '<span class="text-gray-500">...</span>';
            }
            $last_url = $build_url($total_pages);
            $html .= '<a href="' . $last_url . '" class="w-10 h-10 flex items-center justify-center rounded-full bg-[#7F5A83] text-white hover:opacity-90 transition">';
            $html .= $total_pages;
            $html .= '</a>';
        }

        // Tombol Selanjutnya
        if ($current_page < $total_pages) {
            $next_url = $build_url($current_page + 1);
            $html .= '<a href="' . $next_url . '" class="w-10 h-10 flex items-center justify-center rounded-full bg-[#7F5A83] text-white hover:opacity-90 transition">';
            $html .= '<i data-lucide="chevron-right" class="w-5 h-5"></i>';
            $html .= '</a>';
        }

        $html .= '</div>';
        return $html;
    }


    // =========================================================
    // Aksi: Tampilkan Daftar Forum
    // =========================================================
    public function list()
    {
        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        $request = service('request');

        $tab = $request->getGet('tab') ?? 'rekomendasi';
        $search = trim($request->getGet('search') ?? '');
        $current_page = (int)($request->getGet('page') ?? 1);
        $current_page = max(1, $current_page);

        $data = [
            'tab' => $tab,
            'search' => $search,
            'total_hasil' => 0,
            'forums_paginated' => [],
            'total_pages' => 1,
            'current_page' => $current_page,
            
            // Ambil flag alert dari sesi (FLASH DATA)
            'welcome_alert' => session()->getFlashdata('welcome_alert'), 
            // Ambil nama pengguna dari sesi (REGULAR DATA)
            'user_name' => session()->get('userName'), 
            // Judul halaman untuk navbar
            'page_subtitle' => 'Forum Diskusi',
            
            'success_message' => session()->getFlashdata('success_message'),
            'error' => session()->getFlashdata('error'),
            'pesan_gabung' => session()->getFlashdata('pesan_gabung'),
        ];
        
        $endpoint = '/forums';
        // Sesuaikan parameter sesuai spesifikasi endpoint /forums di API (scope, q, per_page, page)
        $apiParams = [
            'page' => $current_page,
            'per_page' => $this->perPage,
        ];

        // Mapping tab ke scope API
        if ($tab === 'anda') {
            $apiParams['scope'] = 'mine';
        } elseif ($tab === 'rekomendasi') {
            $apiParams['scope'] = 'public';
        } else {
            $apiParams['scope'] = 'all';
        }

        if (!empty($search)) {
            // API menggunakan parameter 'q' untuk pencarian
            $apiParams['q'] = $search;
        }

        try {
            $forumResponse = $client->request('GET', $this->apiBaseUrl . $endpoint, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json'
                ],
                'query' => $apiParams,
                'http_errors' => false,
                'timeout' => 5
            ]);
            
            if ($forumResponse->getStatusCode() === 200) {
                $responseBody = json_decode($forumResponse->getBody(), true);
                $forumData = $responseBody['data'] ?? [];
                
                log_message('debug', 'Forum List - Total data received: ' . count($forumData));
                log_message('debug', 'Forum List - Tab: ' . $tab . ' | Scope: ' . $apiParams['scope']);
                
                $processedForums = array_map(function($f) use ($search, $apiParams) {
                    $jenisForum = $f['jenis_forum'] ?? 'publik';
                    $isPrivate = ($jenisForum === 'privat');
                    $nama_aman = htmlspecialchars($f['nama'] ?? '');
                    $deskripsi_aman = htmlspecialchars($f['deskripsi'] ?? '');
                    
                    // Tangani berbagai kemungkinan nama field untuk jumlah anggota
                    $jumlahAnggota = $f['jumlah_anggota'] ?? $f['members_count'] ?? $f['anggota'] ?? 0;
                    
                    // Gunakan is_member dari API jika tersedia, fallback ke scope logic
                    $isMember = isset($f['is_member']) ? (bool)$f['is_member'] : (($apiParams['scope'] === 'mine') ? true : false);
                    
                    return [
                        'forum_id' => $f['forum_id'] ?? null,
                        'nama' => $nama_aman, // Sudah di-escape, akan di-highlight di view
                        'deskripsi' => $deskripsi_aman, // Sudah di-escape, akan di-highlight di view
                        'kode_undangan' => $f['kode_undangan'] ?? null,
                        'private' => $isPrivate,
                        // Gunakan status keanggotaan dari API
                        'is_member' => $isMember,
                        'jumlah_anggota' => (int)$jumlahAnggota,
                        'anggota' => (int)$jumlahAnggota, // Untuk kompatibilitas dengan view
                    ];
                }, $forumData);

                // Dengan penggunaan scope di API, kita tidak perlu filter tambahan; API sudah memfilter.
                $data['forums_paginated'] = array_values($processedForums);
                // Meta dari API mungkin berbeda; fallback ke count
                $data['total_hasil'] = $responseBody['meta']['total'] ?? count($forumData);
                $data['total_pages'] = $responseBody['meta']['total_pages'] ?? ($responseBody['meta']['pages'] ?? 1);
                
            } else {
                $errorBody = json_decode($forumResponse->getBody(), true);
                $errorMessage = $errorBody['message'] ?? 'Gagal mengambil data forum: Kode ' . $forumResponse->getStatusCode();
                session()->setFlashdata('error', $errorMessage);
            }
        } catch (\Exception $e) {
            session()->setFlashdata('error', 'Gagal terhubung ke API (Daftar Forum): ' . $e->getMessage());
        }
        
        // Closure untuk membangun URL pagination - pass ke view
        $data['build_pagination_url'] = function($page) use ($tab, $search) {
            $query = ['tab' => $tab, 'page' => $page];
            if (!empty($search)) {
                $query['search'] = $search;
            }
            return url_to('forum_list') . '?' . http_build_query($query);
        };

        // Pass fungsi highlight ke view juga
        $data['highlight_search_term'] = function($text, $search_term) {
            return $this->highlight_search_term($text, $search_term);
        };
        
        return view('forum', $data);
    }
    
    // =========================================================
    // Aksi: Buat Forum Baru (Modal "Buat Forum")
    // =========================================================
    public function createForum()
    {
        // Check method - support both POST and detect AJAX
        $method = $this->request->getMethod();
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        
        if (strtolower($method) !== 'post') {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Metode request tidak valid.'
                ]);
            }
            session()->setFlashdata('error', 'Metode request tidak valid.');
            return redirect()->to(url_to('forum_list'));
        }

        // Validasi input
        $nama = trim($this->request->getPost('nama') ?? '');
        $deskripsi = trim($this->request->getPost('deskripsi') ?? '');
        $jenis = $this->request->getPost('jenis') ?? 'publik';
        $upload = $this->request->getPost('upload') ?? 'ya';

        if (empty($nama)) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Nama forum harus diisi.'
                ]);
            }
            session()->setFlashdata('error', 'Nama forum harus diisi.');
            return redirect()->to(url_to('forum_list'));
        }

        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        
        if (empty($token)) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda harus login untuk membuat forum.'
                ]);
            }
            session()->setFlashdata('error', 'Anda harus login untuk membuat forum.');
            return redirect()->to(url_to('login'));
        }
        
        $isPublic = ($jenis === 'publik');
        $allowMedia = ($upload === 'ya') ? 1 : 0;

        $payload = [
            'nama' => $nama,
            'deskripsi' => $deskripsi,
            'jenis_forum' => $isPublic ? 'publik' : 'privat',
            'allow_media_upload' => $allowMedia,
        ];

        log_message('debug', 'Forum::createForum() - Payload: ' . json_encode($payload));
        log_message('debug', 'Forum::createForum() - API URL: ' . $this->apiBaseUrl . '/forums');

        try {
            $response = $client->request('POST', $this->apiBaseUrl . '/forums', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ],
                'json' => $payload,
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = json_decode($response->getBody(), true);

            log_message('debug', 'Forum::createForum() - Status: ' . $statusCode . ' | Response: ' . json_encode($responseBody));

            if ($statusCode === 201) {
                $forumData = $responseBody['data'] ?? [];
                $kodeUndangan = $forumData['kode_undangan'] ?? null;
                
                // Buat pesan sukses yang berbeda untuk forum privat dan publik
                if (!$isPublic) {
                    $pesan = 'Forum Privat Berhasil Dibuat!';
                } else {
                    $pesan = 'Forum Publik Berhasil Dibuat!';
                }
                
                log_message('debug', 'Forum::createForum() - Forum created successfully. ID: ' . ($forumData['forum_id'] ?? 'N/A') . ' | Nama: ' . ($forumData['nama'] ?? 'N/A'));
                
                // Handle AJAX response
                if ($isAjax) {
                session()->setFlashdata('success_message', $pesan);
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => $pesan,
                        'data' => $forumData,
                        'redirect_url' => url_to('forum_list') . '?tab=anda&page=1&_t=' . time()
                    ]);
                }
                
                session()->setFlashdata('success_message', $pesan);
                // Redirect ke tab "Forum Anda" agar forum yang baru dibuat langsung terlihat
                return redirect()->to(url_to('forum_list') . '?tab=anda&page=1&_t=' . time());
            } else {
                // Handle error response structure: API returns {'error': {'message': '...'}} or {'message': '...'}
                $pesan = $responseBody['error']['message'] ?? $responseBody['message'] ?? 'Gagal membuat forum baru: Kode ' . $statusCode;
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $pesan
                    ]);
                }
                
                session()->setFlashdata('error', $pesan);
                log_message('error', 'Forum creation failed: ' . $pesan . ' | Response: ' . json_encode($responseBody));
                return redirect()->to(url_to('forum_list'));
            }
        } catch (\Exception $e) {
            $errorMsg = 'Gagal terhubung ke API Buat Forum: ' . $e->getMessage();
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
            
            session()->setFlashdata('error', $errorMsg);
            log_message('error', 'Forum::createForum() - Exception: ' . $e->getMessage());
            return redirect()->to(url_to('forum_list'));
        }
    }

    // =========================================================
    // Aksi: Gabung Forum (Menggunakan Kode Undangan dari Modal)
    // Rute: POST /forum/join/code
    // =========================================================
    public function joinForum()
    {
        log_message('debug', '=== JOIN FORUM WITH CODE ===');
        log_message('debug', 'Request Method: ' . $this->request->getMethod());
        log_message('debug', 'POST Data: ' . json_encode($this->request->getPost()));
        log_message('debug', 'All Request: ' . json_encode($this->request->getVar()));
        
        // Check method - support both POST and detect AJAX
        $method = $this->request->getMethod();
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        
        if (strtolower($method) !== 'post') {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Metode request tidak valid.'
                ]);
            }
            log_message('error', 'joinForum - Invalid method: ' . $method);
            return redirect()->to(url_to('forum_list'))->with('pesan_gabung', 'Gagal: Metode tidak valid.');
        }

        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        
        if (empty($token)) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda harus login untuk bergabung dengan forum.'
                ]);
            }
            session()->setFlashdata('error', 'Anda harus login untuk bergabung dengan forum.');
            return redirect()->to(url_to('login'));
        }
        
        // Input dari modal Gabung dengan Kode
        $kode_undangan = $this->request->getPost('kode_forum'); 
        $current_tab = $this->request->getPost('current_tab') ?? 'rekomendasi';
        
        if (empty($kode_undangan)) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Kode undangan tidak boleh kosong.'
                ]);
            }
            return redirect()->to(url_to('forum_list') . '?tab=' . $current_tab)->with('pesan_gabung', 'Gagal: Kode undangan tidak boleh kosong.');
        }
        
        try {
            // Gunakan endpoint /join/forum yang mencari forum berdasarkan kode_undangan dan langsung join
            $response = $client->request('POST', $this->apiBaseUrl . '/join/forum', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ],
                'json' => [
                    'kode_undangan' => $kode_undangan 
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = json_decode($response->getBody(), true);

            log_message('debug', 'Join Forum Response - Status: ' . $statusCode . ' | Body: ' . json_encode($responseBody));

            if ($statusCode === 200 || $statusCode === 201) {
                // Ambil data forum dari response
                $responseData = $responseBody['data'] ?? [];
                $forumId = $responseData['forum_id'] ?? ($responseData['forum']['forum_id'] ?? null);
                
                // Ambil nama forum dari berbagai kemungkinan struktur response
                $forumNama = $responseData['nama'] ?? 
                            $responseData['forum']['nama'] ?? 
                            $responseData['forum_name'] ?? 
                            null;
                
                log_message('debug', 'Forum ID from response: ' . ($forumId ?? 'NULL'));
                log_message('debug', 'Forum Nama from response: ' . ($forumNama ?? 'NULL'));
                
                // Jika nama forum tidak ada di response, fetch dari detail forum
                if (empty($forumNama) && $forumId) {
                    try {
                        $detailResponse = $client->request('GET', $this->apiBaseUrl . '/forums/' . $forumId, [
                            'headers' => [
                                'Authorization' => 'Bearer ' . $token,
                                'Accept' => 'application/json'
                            ],
                            'http_errors' => false,
                            'timeout' => 5
                        ]);
                        
                        if ($detailResponse->getStatusCode() === 200) {
                            $detailBody = json_decode($detailResponse->getBody(), true);
                            $detailData = $detailBody['data'] ?? [];
                            $forumNama = $detailData['nama'] ?? null;
                            log_message('debug', 'Forum Nama from detail API: ' . ($forumNama ?? 'NULL'));
                        }
                    } catch (\Exception $e) {
                        log_message('warning', 'Failed to fetch forum detail for name: ' . $e->getMessage());
                    }
                }
                
                // Buat pesan sukses dengan nama forum
                if ($forumNama) {
                    $pesan = 'Anda berhasil bergabung dengan forum ' . htmlspecialchars($forumNama) . '!';
                } else {
                    $pesan = $responseBody['message'] ?? 'Berhasil bergabung dengan forum menggunakan kode!';
                }
                
                // Handle AJAX response - selalu redirect ke forum list dulu (tab "Forum Anda")
                if ($isAjax) {
                    session()->setFlashdata('success_message', $pesan);
                    
                    // Simpan forum_id di session untuk bisa diakses nanti jika perlu
                    if ($forumId) {
                        session()->setFlashdata('joined_forum_id', $forumId);
                    }
                    
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => $pesan,
                        'forum_id' => $forumId,
                        'forum_nama' => $forumNama,
                        'redirect_url' => url_to('forum_list') . '?tab=anda&_t=' . time()
                    ]);
                }
                
                // Normal form submission - selalu redirect ke forum list dulu
                session()->setFlashdata('success_message', $pesan);
                
                // Simpan forum_id di session untuk bisa diakses nanti
                if ($forumId) {
                    session()->setFlashdata('joined_forum_id', $forumId);
                }
                
                // Redirect ke tab "Forum Anda" untuk menampilkan forum yang baru digabung
                return redirect()->to(url_to('forum_list') . '?tab=anda&_t=' . time());
            } else {
                $pesan = $responseBody['error']['message'] ?? $responseBody['message'] ?? 'Gagal bergabung. Kode ' . $statusCode;
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $pesan
                    ]);
                }
                
                session()->setFlashdata('pesan_gabung', 'Gagal: ' . $pesan);
                log_message('error', 'Join Forum Failed - Status: ' . $statusCode . ' | Message: ' . $pesan);
            }
        } catch (\Exception $e) {
            $errorMsg = 'Terjadi kesalahan saat terhubung ke API Gabung Forum. ' . $e->getMessage();
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
            
            log_message('error', 'Join Forum Exception: ' . $e->getMessage());
            session()->setFlashdata('pesan_gabung', 'Gagal: ' . $errorMsg);
        }

        return redirect()->to(url_to('forum_list') . '?tab=' . $current_tab);
    }
    
    // =========================================================
    // Aksi: Gabung Forum (Langsung/Publik dari Tombol List)
    // Rute: GET /forum/join/(:num)
    // =========================================================
    public function joinForumPublic($forum_id)
    {
        // Check if AJAX request
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        
        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        
        if (empty($token)) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda harus login untuk bergabung dengan forum.'
                ]);
            }
            session()->setFlashdata('error', 'Anda harus login untuk bergabung dengan forum.');
            return redirect()->to(url_to('login'));
        }
        
        try {
            log_message('debug', 'Forum::joinForumPublic() - Forum ID: ' . $forum_id . ' | API URL: ' . $this->apiBaseUrl . '/forums/' . $forum_id . '/join');
            
            // Ambil detail forum dulu untuk cek jenis forum (publik/privat)
            $forumDetailResponse = $client->request('GET', $this->apiBaseUrl . '/forums/' . $forum_id, [
                 'headers' => [
                     'Authorization' => 'Bearer ' . $token,
                     'Accept' => 'application/json'
                 ],
                 'http_errors' => false,
                 'timeout' => 5
                ]);
            
            $isPublic = false;
            $kodeUndangan = null;
            
            if ($forumDetailResponse->getStatusCode() === 200) {
                $forumDetailBody = json_decode($forumDetailResponse->getBody(), true);
                $forumDetailData = $forumDetailBody['data'] ?? [];
                $forumDetail = $forumDetailData['forum'] ?? $forumDetailData;
                
                $jenisForum = $forumDetail['jenis_forum'] ?? 'publik';
                $isPublic = ($jenisForum === 'publik');
                $kodeUndangan = $forumDetail['kode_undangan'] ?? null;
                
                log_message('debug', 'Forum::joinForumPublic() - Forum type: ' . $jenisForum . ' | Is Public: ' . ($isPublic ? 'YES' : 'NO'));
            }
            
            // Endpoint API untuk join forum (POST /forums/{id}/join)
            // Untuk forum publik, tidak perlu kode_undangan
            // Untuk forum privat, kirim kode_undangan jika ada
            $requestOptions = [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json'
                ],
                'http_errors' => false,
                'timeout' => 10
            ];
            
            // Hanya kirim kode_undangan jika forum privat dan kode tersedia
            if (!$isPublic && $kodeUndangan) {
                $requestOptions['headers']['Content-Type'] = 'application/json';
                $requestOptions['json'] = [
                    'kode_undangan' => $kodeUndangan
                ];
                log_message('debug', 'Forum::joinForumPublic() - Sending with kode_undangan for private forum');
            } else {
                log_message('debug', 'Forum::joinForumPublic() - Joining public forum without kode_undangan');
            }
            
            $response = $client->request('POST', $this->apiBaseUrl . '/forums/' . $forum_id . '/join', $requestOptions);

            $statusCode = $response->getStatusCode();
            $responseBody = json_decode($response->getBody(), true);
            
            log_message('debug', 'Forum::joinForumPublic() - Status: ' . $statusCode . ' | Response: ' . json_encode($responseBody));

            if ($statusCode === 200 || $statusCode === 201) {
                // Ambil nama forum dari response API
                $forumNama = $responseBody['data']['forum_nama'] ?? $responseBody['data']['forum']['nama'] ?? 'forum';
                $pesan = 'Selamat! Anda berhasil bergabung dengan forum "' . htmlspecialchars($forumNama) . '"';
                
                log_message('debug', 'Forum::joinForumPublic() - Success: ' . $pesan . ' | Redirecting to forum_list tab=anda');
                
                // Handle AJAX response - redirect ke tab "Forum Anda"
                if ($isAjax) {
                    session()->setFlashdata('success_message', $pesan);
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => $pesan,
                        'redirect_url' => url_to('forum_list') . '?tab=anda'
                    ]);
                }
                
                session()->setFlashdata('success_message', $pesan);
                return redirect()->to(url_to('forum_list') . '?tab=anda');
            } else {
                // Jika error karena kode_undangan required untuk forum publik, tetap redirect ke detail
                $pesan = $responseBody['error']['message'] ?? $responseBody['message'] ?? 'Gagal bergabung. Kode ' . $statusCode;
                
                // Untuk forum publik, jika error karena kode_undangan, tetap bisa akses detail
                if ($isPublic && (strpos(strtolower($pesan), 'kode_undangan') !== false || $statusCode === 400 || $statusCode === 422)) {
                    log_message('debug', 'Forum::joinForumPublic() - Public forum, redirecting to detail despite join error');
                    
                    if ($isAjax) {
                        return $this->response->setJSON([
                            'success' => true,
                            'message' => 'Forum publik dapat diakses langsung',
                            'redirect_url' => url_to('forum_detail', $forum_id)
                        ]);
                    }
                    
                    return redirect()->to(url_to('forum_detail', $forum_id));
                }
                
                log_message('error', 'Forum::joinForumPublic() - Failed: ' . $pesan);
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $pesan
                    ]);
                }
                
                session()->setFlashdata('pesan_gabung', 'Gagal: ' . $pesan);
            }
        } catch (\Exception $e) {
            $errorMsg = 'Terjadi kesalahan saat terhubung ke API Gabung Forum: ' . $e->getMessage();
            
            log_message('error', 'Forum::joinForumPublic() - Exception: ' . $e->getMessage());
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
            
            session()->setFlashdata('pesan_gabung', 'Gagal: ' . $errorMsg);
        }
        
        return redirect()->to(url_to('forum_list'));
    }
    
    // =========================================================
    // Aksi: Tampilkan Detail Forum
    // Rute: GET /forum/(:num)
    // =========================================================
    public function detail($forum_id)
    {
        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        
        // Cek apakah ini preview mode (dari rekomendasi forum)
        $is_preview = $this->request->getGet('preview') === '1';
        
        $data = [
            'forum' => [],
            'topik' => [],
            'tasks' => [],
            'total_topik' => 0,
            'error' => '',
            'success_message' => session()->getFlashdata('success_message'),
            'is_creator' => false,
            'can_add_task' => false,
            'is_member' => false,
            'is_preview' => $is_preview,
            'join_method' => null,
            'project_name' => '',
            'project_desc' => '',
            'user_name' => session()->get('userName'),
            'page_subtitle' => 'Detail Forum',
        ];
        
        try {
            // Ambil detail forum
            $forumResponse = $client->request('GET', $this->apiBaseUrl . '/forums/' . $forum_id, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json'
                ],
                'http_errors' => false,
                'timeout' => 5
            ]);
            
            if ($forumResponse->getStatusCode() === 200) {
                $forumBody = json_decode($forumResponse->getBody(), true);
                
                // Handle struktur response API: data.forum atau data langsung
                $responseData = $forumBody['data'] ?? [];
                $forumDetail = $responseData['forum'] ?? $responseData;
                $counts = $responseData['counts'] ?? [];
                
                log_message('debug', 'Forum Detail - Response structure: ' . json_encode($forumBody));
                log_message('debug', 'Forum Detail - Forum data: ' . json_encode($forumDetail));
                log_message('debug', 'Forum Detail - Counts: ' . json_encode($counts));
                
                // Cek apakah current user adalah pembuat forum
                $currentUserId = session()->get('userId') ?? null;
                $currentUserEmail = session()->get('userEmail') ?? '';
                
                // Jika userId tidak ada di session, coba ambil dari API /auth/me
                if (!$currentUserId && $token) {
                    try {
                        $meResponse = $client->request('GET', $this->apiBaseUrl . '/auth/me', [
                            'headers' => [
                                'Authorization' => 'Bearer ' . $token,
                                'Accept' => 'application/json'
                            ],
                            'http_errors' => false,
                            'timeout' => 3
                        ]);
                        
                        if ($meResponse->getStatusCode() === 200) {
                            $meBody = json_decode($meResponse->getBody(), true);
                            $userData = $meBody['data'] ?? [];
                            
                            $currentUserId = $userData['id'] ?? $userData['user_id'] ?? $userData['userId'] ?? null;
                            $currentUserEmail = $userData['email'] ?? $currentUserEmail;
                            
                            // Simpan ke session untuk penggunaan selanjutnya
                            if ($currentUserId) {
                                session()->set('userId', $currentUserId);
                            }
                            if ($currentUserEmail) {
                                session()->set('userEmail', $currentUserEmail);
                            }
                            
                            log_message('debug', 'Forum Detail - Fetched user data from /auth/me: userId=' . ($currentUserId ?? 'NULL') . ' | email=' . $currentUserEmail);
                        }
                    } catch (\Exception $e) {
                        log_message('error', 'Forum Detail - Failed to fetch user data from /auth/me: ' . $e->getMessage());
                    }
                }
                
                $adminId = $forumDetail['admin_id'] ?? null;
                $creatorEmail = $forumDetail['pembuat_email'] ?? $forumDetail['creator_email'] ?? '';
                
                // Debug: Log semua nilai untuk troubleshooting
                log_message('debug', 'Forum Detail - Creator Check: CurrentUserId=' . ($currentUserId ?? 'NULL') . ' | AdminId=' . ($adminId ?? 'NULL') . ' | CurrentEmail=' . ($currentUserEmail ?? 'NULL') . ' | CreatorEmail=' . ($creatorEmail ?? 'NULL'));
                
                // Cek creator berdasarkan admin_id atau email
                $is_creator = false;
                if ($currentUserId && $adminId) {
                    // Convert ke string untuk perbandingan yang lebih aman
                    $is_creator = (strval($currentUserId) === strval($adminId));
                    log_message('debug', 'Forum Detail - Checking creator by ID: Current=' . $currentUserId . ' | Admin=' . $adminId . ' | Is Creator=' . ($is_creator ? 'YES' : 'NO'));
                } elseif ($currentUserEmail && $creatorEmail) {
                    // Perbandingan email case-insensitive
                    $is_creator = (strtolower(trim($currentUserEmail)) === strtolower(trim($creatorEmail)));
                    log_message('debug', 'Forum Detail - Checking creator by Email: Current=' . $currentUserEmail . ' | Creator=' . $creatorEmail . ' | Is Creator=' . ($is_creator ? 'YES' : 'NO'));
                } else {
                    log_message('debug', 'Forum Detail - Cannot determine creator: CurrentUserId=' . ($currentUserId ?? 'NULL') . ' | AdminId=' . ($adminId ?? 'NULL') . ' | CurrentEmail=' . ($currentUserEmail ?? 'NULL') . ' | CreatorEmail=' . ($creatorEmail ?? 'NULL'));
                }
                
                // Jika masih false, coba cek dari field lain
                if (!$is_creator) {
                    // Cek dari user_id jika ada
                    $userIdFromForum = $forumDetail['user_id'] ?? $forumDetail['created_by'] ?? null;
                    if ($currentUserId && $userIdFromForum) {
                        $is_creator = (strval($currentUserId) === strval($userIdFromForum));
                        log_message('debug', 'Forum Detail - Checking creator by user_id: Current=' . $currentUserId . ' | ForumUserId=' . $userIdFromForum . ' | Is Creator=' . ($is_creator ? 'YES' : 'NO'));
                    }
                }
                
                // Handle created_at format (bisa object atau string)
                $createdAt = $forumDetail['created_at'] ?? date('Y-m-d H:i:s');
                if (is_array($createdAt) && isset($createdAt['date'])) {
                    $createdAt = $createdAt['date'];
                }
                
                // Ambil nama pembuat dari berbagai kemungkinan field
                $pembuatNama = $forumDetail['pembuat'] ?? 
                              $forumDetail['admin_name'] ?? 
                              $forumDetail['creator_name'] ?? 
                              $forumDetail['admin']['nama'] ?? 
                              $forumDetail['admin']['name'] ?? 
                              $forumDetail['creator']['nama'] ?? 
                              $forumDetail['creator']['name'] ?? 
                              null;
                
                // Jika masih null dan ada admin_id, coba fetch dari API users
                if (empty($pembuatNama) && !empty($forumDetail['admin_id'])) {
                    try {
                        $userResponse = $client->request('GET', $this->apiBaseUrl . '/users/' . $forumDetail['admin_id'], [
                            'headers' => [
                                'Authorization' => 'Bearer ' . $token,
                                'Accept' => 'application/json'
                            ],
                            'http_errors' => false,
                            'timeout' => 3
                        ]);
                        
                        if ($userResponse->getStatusCode() === 200) {
                            $userBody = json_decode($userResponse->getBody(), true);
                            $userData = $userBody['data'] ?? [];
                            $pembuatNama = $userData['nama'] ?? $userData['name'] ?? null;
                        }
                    } catch (\Exception $e) {
                        log_message('warning', 'Failed to fetch admin user: ' . $e->getMessage());
                    }
                }
                
                // Fallback ke nama dari session jika admin_id sama dengan current user
                if (empty($pembuatNama) && $currentUserId && $adminId && $currentUserId == $adminId) {
                    $pembuatNama = session()->get('userName') ?? null;
                }
                
                // Ambil nama forum dari berbagai kemungkinan field
                $forumNama = $forumDetail['nama'] ?? 
                            $forumDetail['title'] ?? 
                            $forumDetail['forum_name'] ?? 
                            $forumDetail['name'] ?? 
                            '';
                
                // Ambil deskripsi forum dari berbagai kemungkinan field
                $forumDeskripsi = $forumDetail['deskripsi'] ?? 
                                 $forumDetail['description'] ?? 
                                 $forumDetail['desc'] ?? 
                                 '';
                
                $data['forum'] = [
                    'forum_id' => $forumDetail['forum_id'] ?? $forum_id,
                    'admin_id' => $forumDetail['admin_id'] ?? null,
                    'nama' => htmlspecialchars($forumNama),
                    'deskripsi' => htmlspecialchars($forumDeskripsi),
                    'jenis_forum' => $forumDetail['jenis_forum'] ?? 'publik',
                    'private' => ($forumDetail['jenis_forum'] ?? 'publik') === 'privat',
                    'is_public' => $forumDetail['is_public'] ?? ($forumDetail['jenis_forum'] ?? 'publik') === 'publik' ? '1' : '0',
                    'kode_undangan' => $forumDetail['kode_undangan'] ?? null,
                    'allow_media_upload' => $forumDetail['allow_media_upload'] ?? 0,
                    'jumlah_anggota' => $counts['members'] ?? $forumDetail['jumlah_anggota'] ?? $forumDetail['members_count'] ?? 0,
                    'pembuat' => htmlspecialchars($pembuatNama ?? 'Unknown'),
                    'pembuat_email' => $forumDetail['pembuat_email'] ?? $forumDetail['creator_email'] ?? $forumDetail['admin']['email'] ?? '',
                    'created_at' => $createdAt,
                    'updated_at' => is_array($forumDetail['updated_at'] ?? null) && isset($forumDetail['updated_at']['date']) 
                        ? $forumDetail['updated_at']['date'] 
                        : ($forumDetail['updated_at'] ?? $createdAt),
                ];

                // Project section (if available from API)
                if (!empty($forumDetail['project'])) {
                    $data['project_name'] = $forumDetail['project']['name'] ?? '';
                    $data['project_desc'] = $forumDetail['project']['desc'] ?? '';
                }

                $data['is_creator'] = $is_creator;
                
                // Default can_add_task to is_creator
                $data['can_add_task'] = $is_creator;
                
                // Check membership status untuk menentukan akses fitur tambah tugas
                // User dapat menambah tugas jika:
                // 1. User adalah creator forum
                // 2. User bergabung via invitation_code
                if (!empty($token)) {
                    try {
                        $membershipResponse = $client->request('GET', $this->apiBaseUrl . '/forums/' . $forum_id . '/membership', [
                            'headers' => [
                                'Authorization' => 'Bearer ' . $token,
                                'Accept' => 'application/json'
                            ],
                            'http_errors' => false,
                            'timeout' => 3
                        ]);
                        
                        if ($membershipResponse->getStatusCode() === 200) {
                            $membershipBody = json_decode($membershipResponse->getBody(), true);
                            $membershipData = $membershipBody['data'] ?? [];
                            
                            // Set is_member jika user adalah anggota forum
                            $data['is_member'] = $membershipData['is_member'] ?? !empty($membershipData['join_method']) ?? $is_creator;
                            
                            // Jika preview mode, disable can_add_task meskipun user sudah member
                            // User harus gabung secara eksplisit untuk bisa menambah tugas
                            if ($is_preview && !$is_creator) {
                                $data['can_add_task'] = false;
                            } else {
                                // Set can_add_task dari API response
                                $data['can_add_task'] = $membershipData['can_add_task'] ?? $is_creator;
                            }
                            $data['join_method'] = $membershipData['join_method'] ?? null;
                            
                            log_message('debug', 'Forum Membership - Forum ID: ' . $forum_id . ' | Join Method: ' . ($data['join_method'] ?? 'NULL') . ' | Is Member: ' . ($data['is_member'] ? 'YES' : 'NO') . ' | Can Add Task: ' . ($data['can_add_task'] ? 'YES' : 'NO') . ' | Is Preview: ' . ($is_preview ? 'YES' : 'NO'));
                        } else {
                            // User bukan member forum
                            $data['is_member'] = $is_creator;
                        }
                    } catch (\Exception $e) {
                        log_message('error', 'Forum Membership - Error fetching membership: ' . $e->getMessage());
                        // Fallback to is_creator if membership check fails
                    }
                }
                
                log_message('debug', 'Forum Detail - Forum ID: ' . $forum_id . ' | Nama: ' . $data['forum']['nama'] . ' | Is Creator: ' . ($is_creator ? 'YES' : 'NO') . ' | Members: ' . $data['forum']['jumlah_anggota']);
                
                // Update page_subtitle dengan nama forum
                $data['page_subtitle'] = $data['forum']['nama'] ?? 'Detail Forum';
            } else {
                $errorBody = json_decode($forumResponse->getBody(), true);
                $data['error'] = $errorBody['message'] ?? 'Gagal mengambil detail forum';
                log_message('error', 'Forum Detail Error: ' . $data['error']);
            }
            
            // Ambil tasks untuk kanban board (untuk forum publik dan privat)
            // Initialize tasks array dulu
            $data['tasks'] = [];
            
            // Siapkan headers untuk request tasks
            $tasksHeaders = [
                    'Accept' => 'application/json'
            ];
            
            // Tambahkan Authorization header jika token ada (untuk forum privat atau jika user sudah login)
            if (!empty($token)) {
                $tasksHeaders['Authorization'] = 'Bearer ' . $token;
            }
            
            log_message('debug', 'Forum Tasks - Fetching tasks for forum ID: ' . $forum_id . ' | Has Token: ' . (!empty($token) ? 'YES' : 'NO'));
            
            $tasksResponse = $client->request('GET', $this->apiBaseUrl . '/forums/' . $forum_id . '/tasks', [
                'headers' => $tasksHeaders,
                'query' => [
                    'page' => 1,
                    'per_page' => 100,
                ],
                'http_errors' => false,
                'timeout' => 5
            ]);
            
            $tasksStatusCode = $tasksResponse->getStatusCode();
            $tasksResponseBody = $tasksResponse->getBody();
            
            log_message('debug', 'Forum Tasks - Forum ID: ' . $forum_id . ' | Status Code: ' . $tasksStatusCode);
            log_message('debug', 'Forum Tasks - Response Body: ' . $tasksResponseBody);
            
            if ($tasksStatusCode === 200) {
                $tasksBody = json_decode($tasksResponseBody, true);
                
                // Log struktur response untuk debugging
                log_message('debug', 'Forum Tasks - Full Response Body: ' . json_encode($tasksBody));
                
                // Handle berbagai struktur response API
                $tasksData = [];
                
                // Cek apakah response memiliki struktur data
                // Prioritas: data.tasks > data (array) > tasks > array langsung
                if (isset($tasksBody['data']['tasks']) && is_array($tasksBody['data']['tasks'])) {
                    // Format: {data: {tasks: [...]}}
                    $tasksData = $tasksBody['data']['tasks'];
                    log_message('debug', 'Forum Tasks - Using structure: data.tasks');
                } elseif (isset($tasksBody['data']) && is_array($tasksBody['data'])) {
                    // Format: {data: [{...}, {...}]}
                    $tasksData = $tasksBody['data'];
                    log_message('debug', 'Forum Tasks - Using structure: data (array)');
                } elseif (isset($tasksBody['tasks']) && is_array($tasksBody['tasks'])) {
                    // Format: {tasks: [...]}
                    $tasksData = $tasksBody['tasks'];
                    log_message('debug', 'Forum Tasks - Using structure: tasks');
                } elseif (is_array($tasksBody) && !empty($tasksBody) && isset($tasksBody[0]) && is_array($tasksBody[0])) {
                    // Format: [{...}, {...}] (array langsung)
                    $tasksData = $tasksBody;
                    log_message('debug', 'Forum Tasks - Using structure: array directly');
                } else {
                    // Jika tidak ada struktur yang cocok, coba ambil semua kemungkinan
                    $tasksData = [];
                    log_message('warning', 'Forum Tasks - Unknown response structure, trying to extract data');
                    log_message('warning', 'Forum Tasks - Response keys: ' . json_encode(array_keys($tasksBody ?? [])));
                }
                
                log_message('debug', 'Forum Tasks - Parsed Tasks Data: ' . json_encode($tasksData));
                log_message('debug', 'Forum Tasks - Tasks Count: ' . count($tasksData));
                log_message('debug', 'Forum Tasks - Is Array: ' . (is_array($tasksData) ? 'YES' : 'NO'));
                
                if (!empty($tasksData) && is_array($tasksData)) {
                $data['tasks'] = array_map(function($t) {
                    return [
                            'task_id' => $t['kanban_id'] ?? $t['task_id'] ?? null,
                            'kanban_id' => $t['kanban_id'] ?? $t['task_id'] ?? null,
                            'forum_id' => $t['forum_id'] ?? null,
                            'title' => htmlspecialchars($t['judul'] ?? $t['title'] ?? ''),
                            'judul' => htmlspecialchars($t['judul'] ?? $t['title'] ?? ''),
                            'description' => htmlspecialchars($t['deskripsi'] ?? $t['description'] ?? ''),
                            'deskripsi' => htmlspecialchars($t['deskripsi'] ?? $t['description'] ?? ''),
                            'tenggat_waktu' => $t['tenggat_waktu'] ?? $t['deadline'] ?? null,
                            'file_url' => $t['file_url'] ?? $t['attachment_url'] ?? null,
                        'status' => $t['status'] ?? 'todo',
                            'created_by' => $t['created_by'] ?? $t['user_id'] ?? null,
                        'created_at' => $t['created_at'] ?? date('Y-m-d H:i:s'),
                            'updated_at' => $t['updated_at'] ?? date('Y-m-d H:i:s'),
                    ];
                }, $tasksData);
                
                    log_message('debug', 'Forum Tasks - Mapped Tasks Count: ' . count($data['tasks']));
                    if (!empty($data['tasks'])) {
                        log_message('debug', 'Forum Tasks - Mapped Data Sample: ' . json_encode(array_slice($data['tasks'], 0, 2)));
                    }
                } else {
                    log_message('debug', 'Forum Tasks - No tasks found for forum ID: ' . $forum_id . ' | TasksData is empty or not array');
                    log_message('debug', 'Forum Tasks - TasksData type: ' . gettype($tasksData));
                    log_message('debug', 'Forum Tasks - TasksData value: ' . var_export($tasksData, true));
                }
            } else {
                // Log error jika status code bukan 200
                $errorBody = json_decode($tasksResponseBody, true);
                $errorMsg = $errorBody['error']['message'] ?? $errorBody['message'] ?? 'Unknown error';
                log_message('error', 'Forum Tasks - Failed to fetch tasks: Status ' . $tasksStatusCode . ' | Error: ' . $errorMsg);
                log_message('error', 'Forum Tasks - Full Error Response: ' . $tasksResponseBody);
                $data['tasks'] = []; // Set empty array jika error
            }
            
            // Pastikan tasks selalu array (jika belum di-set)
            if (!isset($data['tasks']) || !is_array($data['tasks'])) {
                $data['tasks'] = [];
                log_message('debug', 'Forum Tasks - Tasks not set or not array, initializing as empty array');
            }
            
            // Final check: Log final tasks count untuk debugging
            log_message('debug', 'Forum Tasks - Final tasks count for forum ID ' . $forum_id . ': ' . count($data['tasks']));
            if (!empty($data['tasks'])) {
                log_message('debug', 'Forum Tasks - Final tasks data: ' . json_encode($data['tasks']));
            }
            
            // Ambil reminder untuk setiap task
            if (!empty($data['tasks']) && !empty($token)) {
                try {
                    // Ambil semua reminders user
                    $remindersResponse = $client->request('GET', $this->apiBaseUrl . '/reminders', [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $token,
                            'Accept' => 'application/json'
                        ],
                        'http_errors' => false,
                        'timeout' => 5
                    ]);
                    
                    if ($remindersResponse->getStatusCode() === 200) {
                        $remindersBody = json_decode($remindersResponse->getBody(), true);
                        $remindersData = $remindersBody['data'] ?? $remindersBody ?? [];
                        
                        // Buat mapping reminder berdasarkan kanban_id
                        $remindersMap = [];
                        foreach ($remindersData as $reminder) {
                            $kanbanId = $reminder['kanban_id'] ?? null;
                            if ($kanbanId) {
                                $remindersMap[$kanbanId] = [
                                    'reminder_id' => $reminder['reminder_id'] ?? null,
                                    'title' => $reminder['title'] ?? '',
                                    'waktu' => $reminder['waktu'] ?? null,
                                ];
                            }
                        }
                        
                        // Tambahkan reminder data ke setiap task
                        foreach ($data['tasks'] as &$task) {
                            $taskId = $task['kanban_id'] ?? $task['task_id'] ?? null;
                            if ($taskId && isset($remindersMap[$taskId])) {
                                $task['reminder'] = $remindersMap[$taskId];
                            }
                        }
                        unset($task); // Unset reference
                        
                        log_message('debug', 'Forum Reminders - Loaded ' . count($remindersMap) . ' reminders for tasks');
                    }
                } catch (\Exception $e) {
                    log_message('error', 'Forum Reminders - Error fetching reminders: ' . $e->getMessage());
                    // Continue without reminders
                }
            }
            
            // Ambil discussions/topik forum (untuk forum publik dan privat)
            // Endpoint: GET /forums/{id}/discussions (sesuai dokumentasi API)
            $topikResponse = $client->request('GET', $this->apiBaseUrl . '/forums/' . $forum_id . '/discussions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json'
                ],
                'query' => [
                    'page' => 1,
                    'per_page' => 10,
                ],
                'http_errors' => false,
                'timeout' => 5
            ]);
            
            if ($topikResponse->getStatusCode() === 200) {
                $topikBody = json_decode($topikResponse->getBody(), true);
                $topikData = $topikBody['data'] ?? [];
                
                $data['topik'] = array_map(function($t) {
                    return [
                        'topik_id' => $t['topik_id'] ?? null,
                        'judul' => htmlspecialchars($t['judul'] ?? ''),
                        'isi' => htmlspecialchars(substr($t['isi'] ?? '', 0, 150)) . '...',
                        'penulis' => htmlspecialchars($t['penulis'] ?? 'Anonymous'),
                        'jumlah_balasan' => $t['jumlah_balasan'] ?? $t['replies_count'] ?? 0,
                        'created_at' => $t['created_at'] ?? date('Y-m-d H:i:s'),
                    ];
                }, $topikData);
                
                $data['total_topik'] = $topikBody['meta']['total'] ?? count($topikData);
                log_message('debug', 'Forum Topics - Total: ' . $data['total_topik']);
            }
        } catch (\Exception $e) {
            $data['error'] = 'Gagal terhubung ke API: ' . $e->getMessage();
            log_message('error', 'Forum Detail Exception: ' . $e->getMessage());
        }
        
        return view('forum_detail', $data);
    }

    /**
     * CREATE TOPIC: Membuat topik baru di forum
     */
    public function createTopic($forum_id)
    {
        // Validasi input
        $judul = $this->request->getPost('judul');
        $isi = $this->request->getPost('isi');

        if (empty($judul) || empty($isi)) {
            session()->setFlashdata('error', 'Judul dan isi topik harus diisi.');
            return redirect()->back();
        }

        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');

        try {
            log_message('debug', "Creating topic in forum: {$forum_id}");

            // Endpoint: POST /forums/{id}/discussions (sesuai dokumentasi API)
            $response = $client->post("{$this->apiBaseUrl}/forums/{$forum_id}/discussions", [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'judul' => $judul,
                    'isi' => $isi,
                ],
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = json_decode($response->getBody(), true);

            log_message('debug', "Create Topic Response - Status: {$statusCode}, Data: " . json_encode($responseBody));

            if ($statusCode == 201 || $statusCode == 200) {
                session()->setFlashdata('success_message', 'Topik berhasil dibuat!');
            } else {
                $errorMsg = $responseBody['message'] ?? 'Gagal membuat topik';
                session()->setFlashdata('error', $errorMsg);
                log_message('error', "Create Topic Failed: {$errorMsg}");
            }
        } catch (\Exception $e) {
            session()->setFlashdata('error', 'Gagal terhubung ke API: ' . $e->getMessage());
            log_message('error', 'Create Topic Exception: ' . $e->getMessage());
        }

        return redirect()->to(url_to('forum_detail', $forum_id));
    }

    /**
     * CREATE TASK: Membuat task baru di forum
     */
    public function createTask($forum_id)
    {
        // Cek apakah request adalah AJAX atau POST
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $method = strtolower($this->request->getMethod());
        
        // Set response type ke JSON untuk AJAX request
        if ($isAjax) {
            $this->response->setContentType('application/json');
        }
        
        if ($method !== 'post') {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Metode request tidak valid']);
            }
            return redirect()->back();
        }

        $title = $this->request->getPost('title');
        $description = $this->request->getPost('description');
        $status = $this->request->getPost('status') ?? 'todo';
        $tenggatWaktu = $this->request->getPost('tenggat_waktu') ?? null;
        
        // Handle file upload
        $fileUrl = null;
        $file = $this->request->getFile('file_tugas');
        
        if ($file && $file->isValid() && !$file->hasMoved()) {
            // Pastikan folder uploads/tugas ada di public directory
            $uploadPath = FCPATH . 'uploads/tugas/';
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }
            
            // Generate unique filename
            $newName = $file->getRandomName();
            if ($file->move($uploadPath, $newName)) {
                // Set file URL - gunakan base_url untuk membuat full URL
                $fileUrl = base_url('uploads/tugas/' . $newName);
                log_message('debug', "File uploaded successfully: {$fileUrl}");
            } else {
                log_message('error', "Failed to move uploaded file: " . $file->getErrorString());
            }
        }

        if (empty($title)) {
            $errorResponse = ['success' => false, 'message' => 'Judul tugas harus diisi'];
            if ($isAjax) {
                return $this->response->setJSON($errorResponse);
            }
            session()->setFlashdata('error', $errorResponse['message']);
            return redirect()->back();
        }

        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        
        if (empty($token)) {
            $errorResponse = ['success' => false, 'message' => 'Anda harus login untuk membuat tugas'];
            if ($isAjax) {
                return $this->response->setJSON($errorResponse);
            }
            session()->setFlashdata('error', $errorResponse['message']);
            return redirect()->to(url_to('login'));
        }

        try {
            log_message('debug', "Creating task in forum: {$forum_id}");

            // Siapkan payload untuk API
            // Note: API selalu set status ke 'todo' saat create, jadi kita tidak perlu kirim status
            // Status akan diupdate setelah create jika diperlukan
            $payload = [
                'judul' => $title,
            ];
            
            // Tambahkan deskripsi jika ada
            if (!empty($description)) {
                $payload['deskripsi'] = $description;
            }
            
            // Tambahkan tenggat_waktu jika ada (format: YYYY-MM-DDTHH:mm -> convert ke format API)
            if (!empty($tenggatWaktu)) {
                // Convert datetime-local format (YYYY-MM-DDTHH:mm) ke format API (YYYY-MM-DD HH:mm:ss)
                // Detik default 00 (bukan detik saat ini)
                // Contoh: "2025-12-06T11:43" -> "2025-12-06 11:43:00" (detik: 00)
                $dateTime = new \DateTime($tenggatWaktu);
                $dateTime->setTime($dateTime->format('H'), $dateTime->format('i'), 0); // Detik 00
                $tenggatWaktuFormatted = $dateTime->format('Y-m-d H:i:s');
                $payload['tenggat_waktu'] = $tenggatWaktuFormatted;
                log_message('debug', "Tenggat waktu converted: {$tenggatWaktu} -> {$tenggatWaktuFormatted} (detik: 00)");
            }
            
            // Tambahkan file_url jika ada file yang diupload
            // API memerlukan valid_url, jadi pastikan menggunakan full URL
            if (!empty($fileUrl)) {
                // Jika file_url belum full URL, tambahkan base_url
                if (strpos($fileUrl, 'http') !== 0) {
                    $fileUrl = base_url($fileUrl);
                }
                $payload['file_url'] = $fileUrl;
                log_message('debug', "File URL added to payload: {$fileUrl}");
            }
            
            log_message('debug', "Create Task Payload: " . json_encode($payload));
            log_message('debug', "Create Task - Forum ID: {$forum_id}, Selected Status: {$status}");
            log_message('debug', "Create Task - API URL: {$this->apiBaseUrl}/forums/{$forum_id}/tasks");
            log_message('debug', "Create Task - Token: " . (empty($token) ? 'EMPTY' : substr($token, 0, 20) . '...'));

            // API menggunakan field 'judul' dan 'deskripsi' bukan 'title' dan 'description'
            $response = $client->post("{$this->apiBaseUrl}/forums/{$forum_id}/tasks", [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => $payload,
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBodyRaw = $response->getBody();
            $responseBody = json_decode($responseBodyRaw, true);

            log_message('debug', "Create Task Response - Status: {$statusCode}");
            log_message('debug', "Create Task Response - Raw Body: " . $responseBodyRaw);
            log_message('debug', "Create Task Response - Parsed Data: " . json_encode($responseBody));

            if ($statusCode == 201 || $statusCode == 200) {
                // Ekstrak task ID dari response
                $taskId = null;
                // Prioritas: data.kanban_id (sesuai response API yang benar)
                if (isset($responseBody['data']['kanban_id'])) {
                    $taskId = $responseBody['data']['kanban_id'];
                    log_message('info', "✅ Found kanban_id in response data: {$taskId}");
                } elseif (isset($responseBody['data']['task_id'])) {
                    $taskId = $responseBody['data']['task_id'];
                    log_message('info', "✅ Found task_id in response data: {$taskId}");
                } elseif (isset($responseBody['kanban_id'])) {
                    $taskId = $responseBody['kanban_id'];
                    log_message('info', "✅ Found kanban_id in root: {$taskId}");
                } elseif (isset($responseBody['task_id'])) {
                    $taskId = $responseBody['task_id'];
                    log_message('info', "✅ Found task_id in root: {$taskId}");
                } else {
                    log_message('warning', "⚠️ Task ID not found in response. Full response structure: " . json_encode($responseBody, JSON_PRETTY_PRINT));
                }
                
                // API selalu set status ke 'todo' saat create, jadi kita perlu update jika status bukan 'todo'
                if ($status !== 'todo' && $taskId) {
                    try {
                        log_message('debug', "Updating task status to: {$status} for task ID: {$taskId}");
                        $updateResponse = $client->patch("{$this->apiBaseUrl}/tasks/{$taskId}", [
                            'headers' => [
                                'Authorization' => "Bearer {$token}",
                                'Content-Type' => 'application/json',
                                'Accept' => 'application/json',
                            ],
                            'json' => ['status' => $status],
                            'http_errors' => false,
                            'timeout' => 10
                        ]);
                        $updateStatusCode = $updateResponse->getStatusCode();
                        $updateResponseBody = $updateResponse->getBody();
                        log_message('debug', "Update Task Status Response - Status: {$updateStatusCode}");
                        log_message('debug', "Update Task Status Response - Body: " . $updateResponseBody);
                        if ($updateStatusCode !== 200) {
                            log_message('error', "Failed to update task status: " . $updateResponseBody);
                        } else {
                            log_message('debug', "Task status successfully updated to: {$status}");
                        }
                    } catch (\Exception $e) {
                        log_message('error', "Exception updating task status: " . $e->getMessage());
                        log_message('error', "Exception trace: " . $e->getTraceAsString());
                        // Continue anyway, task sudah dibuat dengan status 'todo'
                    }
                } else {
                    log_message('debug', "Status is 'todo', no need to update");
                }
                
                // Buat reminder otomatis jika ada tenggat_waktu dan taskId berhasil diekstrak
                if (!empty($tenggatWaktu) && $taskId) {
                    try {
                        // Gunakan tenggat_waktu yang sudah diformat jika ada, atau format dari input
                        $deadlineDateTime = null;
                        if (isset($tenggatWaktuFormatted) && !empty($tenggatWaktuFormatted)) {
                            $deadlineDateTime = new \DateTime($tenggatWaktuFormatted);
                        } else {
                            // Format datetime-local ke format API
                            $dateTime = new \DateTime($tenggatWaktu);
                            $dateTime->setTime($dateTime->format('H'), $dateTime->format('i'), 0);
                            $deadlineDateTime = $dateTime;
                        }
                        
                        // Set reminder 1 hari sebelum deadline untuk memberikan waktu persiapan
                        $reminderDateTime = clone $deadlineDateTime;
                        $reminderDateTime->modify('-1 day');
                        
                        // Jika reminder waktu sudah lewat, gunakan tenggat_waktu langsung
                        $now = new \DateTime();
                        if ($reminderDateTime < $now) {
                            $reminderDateTime = $deadlineDateTime;
                            log_message('debug', "Reminder waktu sudah lewat, menggunakan tenggat_waktu langsung");
                        }
                        
                        // Format waktu sesuai dengan validation rule API: Y-m-d H:i:s
                        // Validation rule di Validation.php reminderStore mengharapkan format ini
                        $reminderWaktu = $reminderDateTime->format('Y-m-d H:i:s');
                        
                        $reminderTitle = "Reminder: " . $title;
                        
                        log_message('info', "🔄 Creating reminder for task ID: {$taskId}");
                        log_message('info', "   Reminder Title: {$reminderTitle}");
                        log_message('info', "   Reminder Waktu: {$reminderWaktu}");
                        log_message('info', "   API Endpoint: {$this->apiBaseUrl}/tasks/{$taskId}/reminder");
                        
                        $reminderResponse = $client->post("{$this->apiBaseUrl}/tasks/{$taskId}/reminder", [
                            'headers' => [
                                'Authorization' => "Bearer {$token}",
                                'Content-Type' => 'application/json',
                                'Accept' => 'application/json',
                            ],
                            'json' => [
                                'title' => $reminderTitle,
                                'waktu' => $reminderWaktu
                            ],
                            'http_errors' => false,
                            'timeout' => 10
                        ]);
                        
                        $reminderStatusCode = $reminderResponse->getStatusCode();
                        $reminderResponseBody = $reminderResponse->getBody();
                        $reminderResponseData = json_decode($reminderResponseBody, true);
                        log_message('info', "📥 Reminder API Response - Status: {$reminderStatusCode}");
                        log_message('info', "   Response Body: " . $reminderResponseBody);
                        if ($reminderResponseData) {
                            log_message('info', "   Parsed Response: " . json_encode($reminderResponseData, JSON_PRETTY_PRINT));
                        }
                        
                        if ($reminderStatusCode == 201 || $reminderStatusCode == 200) {
                            log_message('info', "✅ Reminder successfully created for task ID: {$taskId}");
                            log_message('info', "   Reminder Title: {$reminderTitle}");
                            log_message('info', "   Reminder Waktu: {$reminderWaktu}");
                        } elseif ($reminderStatusCode == 409) {
                            log_message('info', "ℹ️ Reminder already exists for this task (ID: {$taskId})");
                        } else {
                            log_message('error', "❌ Failed to create reminder for task ID: {$taskId}");
                            log_message('error', "   Status Code: {$reminderStatusCode}");
                            log_message('error', "   Response: {$reminderResponseBody}");
                            log_message('error', "   Request Data - Title: {$reminderTitle}, Waktu: {$reminderWaktu}");
                            // Continue anyway, task sudah dibuat
                        }
                    } catch (\Exception $e) {
                        log_message('error', "Exception creating reminder: " . $e->getMessage());
                        log_message('error', "Exception trace: " . $e->getTraceAsString());
                        // Continue anyway, task sudah dibuat
                    }
                } else {
                    if (empty($tenggatWaktu)) {
                        log_message('debug', "No tenggat_waktu provided, skipping reminder creation");
                    } elseif (!$taskId) {
                        log_message('warning', "Task ID not found in response, cannot create reminder. Response structure: " . json_encode($responseBody));
                    }
                }
                
                // Return JSON untuk AJAX request
                if ($isAjax) {
                    $this->response->setContentType('application/json');
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Tugas berhasil dibuat!'
                    ]);
                }
                session()->setFlashdata('success_message', 'Tugas berhasil dibuat!');
                return redirect()->to(url_to('forum_detail', $forum_id));
            } else {
                // Parse error message dari berbagai kemungkinan struktur response
                $errorMsg = 'Gagal membuat tugas';
                if (isset($responseBody['error']['message'])) {
                    $errorMsg = $responseBody['error']['message'];
                } elseif (isset($responseBody['message'])) {
                    $errorMsg = $responseBody['message'];
                } elseif (isset($responseBody['errors'])) {
                    // Jika ada validation errors
                    if (is_array($responseBody['errors'])) {
                        $errorMsg = implode(', ', array_values($responseBody['errors']));
                    } else {
                        $errorMsg = $responseBody['errors'];
                    }
                }
                
                log_message('error', "Create Task Failed - Status: {$statusCode}");
                log_message('error', "Create Task Failed - Error Message: {$errorMsg}");
                log_message('error', "Create Task Failed - Full Response: " . $responseBodyRaw);
                
                // Return JSON untuk AJAX request
                if ($isAjax) {
                    $this->response->setContentType('application/json');
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $errorMsg
                    ]);
                }
                session()->setFlashdata('error', $errorMsg);
                return redirect()->back();
            }
        } catch (\Exception $e) {
            $errorMsg = 'Gagal terhubung ke API: ' . $e->getMessage();
            log_message('error', 'Create Task Exception: ' . $e->getMessage());
            
            // Return JSON untuk AJAX request
            if ($this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
            
            session()->setFlashdata('error', $errorMsg);
            return redirect()->back();
        }
    }

    /**
     * UPDATE TASK: Update task
     */
    public function updateTask($forum_id, $task_id)
    {
        // Terima POST dengan method override atau PATCH langsung
        $method = strtolower($this->request->getMethod());
        $postMethod = $this->request->getPost('_method');
        $isPatch = ($method === 'patch') || ($method === 'post' && strtoupper($postMethod) === 'PATCH');
        
        if (!$isPatch && $method !== 'post') {
            return redirect()->back();
        }

        $title = $this->request->getPost('title');
        $description = $this->request->getPost('description');
        $status = $this->request->getPost('status') ?? 'todo';
        $tenggatWaktu = $this->request->getPost('tenggat_waktu') ?? null;
        
        // Handle file upload
        $fileUrl = null;
        $file = $this->request->getFile('file_tugas');
        
        if ($file && $file->isValid() && !$file->hasMoved()) {
            // Pastikan folder uploads/tugas ada di public directory
            $uploadPath = FCPATH . 'uploads/tugas/';
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }
            
            // Generate unique filename
            $newName = $file->getRandomName();
            if ($file->move($uploadPath, $newName)) {
                // Set file URL - gunakan base_url untuk membuat full URL
                $fileUrl = base_url('uploads/tugas/' . $newName);
                log_message('debug', "File uploaded for update successfully: {$fileUrl}");
            } else {
                log_message('error', "Failed to move uploaded file: " . $file->getErrorString());
            }
        }

        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');

        try {
            // Siapkan payload untuk API
            $payload = [
                'judul' => $title,
                'deskripsi' => $description,
                'status' => $status,
            ];
            
            // Tambahkan tenggat_waktu jika ada (format: YYYY-MM-DDTHH:mm -> convert ke format API)
            if (!empty($tenggatWaktu)) {
                // Convert datetime-local format (YYYY-MM-DDTHH:mm) ke format API (YYYY-MM-DD HH:mm:ss)
                // Detik default 00 (bukan detik saat ini)
                // Contoh: "2025-12-06T11:43" -> "2025-12-06 11:43:00" (detik: 00)
                $dateTime = new \DateTime($tenggatWaktu);
                $dateTime->setTime($dateTime->format('H'), $dateTime->format('i'), 0); // Detik 00
                $tenggatWaktuFormatted = $dateTime->format('Y-m-d H:i:s');
                $payload['tenggat_waktu'] = $tenggatWaktuFormatted;
                log_message('debug', "Tenggat waktu converted: {$tenggatWaktu} -> {$tenggatWaktuFormatted} (detik: 00)");
            }
            
            // Tambahkan file_url jika ada file yang diupload
            // API memerlukan valid_url, jadi pastikan menggunakan full URL
            if (!empty($fileUrl)) {
                // Jika file_url belum full URL, tambahkan base_url
                if (strpos($fileUrl, 'http') !== 0) {
                    $fileUrl = base_url($fileUrl);
                }
                $payload['file_url'] = $fileUrl;
                log_message('debug', "File URL added to payload: {$fileUrl}");
            }

            // API endpoint untuk update task: PATCH /tasks/{id} (bukan /forums/{id}/tasks/{id})
            log_message('debug', "Update Task Payload: " . json_encode($payload));
            log_message('debug', "Update Task - Task ID: {$task_id}, Forum ID: {$forum_id}");
            log_message('debug', "Update Task - API URL: {$this->apiBaseUrl}/tasks/{$task_id}");
            
            $response = $client->patch("{$this->apiBaseUrl}/tasks/{$task_id}", [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => $payload,
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBodyRaw = $response->getBody();
            $responseBody = json_decode($responseBodyRaw, true);

            log_message('debug', "Update Task Response - Status: {$statusCode}");
            log_message('debug', "Update Task Response - Raw Body: " . $responseBodyRaw);
            log_message('debug', "Update Task Response - Parsed Data: " . json_encode($responseBody));

            $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
            
            if ($statusCode == 200) {
                // Return JSON untuk AJAX request
                if ($isAjax) {
                    $this->response->setContentType('application/json');
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Tugas berhasil diupdate!'
                    ]);
                }
                session()->setFlashdata('success_message', 'Tugas berhasil diupdate!');
                return redirect()->to(url_to('forum_detail', $forum_id));
            } else {
                // Parse error message dari berbagai kemungkinan struktur response
                $errorMsg = 'Gagal mengupdate tugas';
                if (isset($responseBody['error']['message'])) {
                    $errorMsg = $responseBody['error']['message'];
                } elseif (isset($responseBody['message'])) {
                    $errorMsg = $responseBody['message'];
                } elseif (isset($responseBody['errors'])) {
                    // Jika ada validation errors
                    if (is_array($responseBody['errors'])) {
                        $errorMsg = implode(', ', array_values($responseBody['errors']));
                    } else {
                        $errorMsg = $responseBody['errors'];
                    }
                }
                
                log_message('error', "Update Task Failed - Status: {$statusCode}");
                log_message('error', "Update Task Failed - Error Message: {$errorMsg}");
                log_message('error', "Update Task Failed - Full Response: " . $responseBodyRaw);
                
                // Return JSON untuk AJAX request
                if ($isAjax) {
                    $this->response->setContentType('application/json');
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $errorMsg
                    ]);
                }
                session()->setFlashdata('error', $errorMsg);
                return redirect()->back();
            }
        } catch (\Exception $e) {
            $errorMsg = 'Gagal terhubung ke API: ' . $e->getMessage();
            // Return JSON untuk AJAX request
            if ($this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
            session()->setFlashdata('error', $errorMsg);
            log_message('error', 'Update Task Exception: ' . $e->getMessage());
        }

        // Redirect hanya untuk non-AJAX request
        if (!$this->request->isAJAX() && $this->request->getHeaderLine('X-Requested-With') !== 'XMLHttpRequest') {
        return redirect()->to(url_to('forum_detail', $forum_id));
        }
    }

    /**
     * UPDATE TASK STATUS: Update status task via drag-drop
     */
    public function updateTaskStatus($forum_id, $task_id)
    {
        // Terima request AJAX dengan method PATCH atau POST
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $method = strtolower($this->request->getMethod());
        
        log_message('debug', 'UpdateTaskStatus - Method: ' . $method . ' | IsAjax: ' . ($isAjax ? 'YES' : 'NO') . ' | Forum ID: ' . $forum_id . ' | Task ID: ' . $task_id);
        log_message('debug', 'UpdateTaskStatus - Request URI: ' . $this->request->getUri()->getPath());
        log_message('debug', 'UpdateTaskStatus - Full URL: ' . (string)$this->request->getUri());
        log_message('debug', 'UpdateTaskStatus - Request Headers: ' . json_encode($this->request->getHeaders()));
        
        // Validasi parameter
        if (empty($forum_id) || empty($task_id)) {
            log_message('error', 'UpdateTaskStatus - Missing parameters: forum_id=' . ($forum_id ?? 'NULL') . ' | task_id=' . ($task_id ?? 'NULL'));
            return $this->response->setJSON(['success' => false, 'message' => 'Missing forum_id or task_id']);
        }
        
        // Terima PATCH atau POST dengan X-HTTP-Method-Override atau _method
        // Untuk JSON body, perlu parse dulu
        $jsonData = $this->request->getJSON(true);
        $postMethod = $jsonData['_method'] ?? $this->request->getPost('_method');
        $methodOverride = $this->request->getHeaderLine('X-HTTP-Method-Override');
        $isPatch = ($method === 'patch') || 
                   ($method === 'post' && ($methodOverride === 'PATCH' || strtoupper($postMethod) === 'PATCH'));
        
        if (!$isAjax) {
            log_message('error', 'UpdateTaskStatus - Not an AJAX request');
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request - must be AJAX']);
        }
        
        if (!$isPatch) {
            log_message('error', 'UpdateTaskStatus - Invalid method: ' . $method . ' | Override: ' . $methodOverride . ' | Post Method: ' . $postMethod);
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request method. Expected PATCH, got ' . $method]);
        }

        // Ambil data dari JSON body atau POST
        $data = $this->request->getJSON(true);
        if (empty($data)) {
            $data = $this->request->getPost();
        }
        $status = $data['status'] ?? 'todo';

        // Validasi status
        if (!in_array($status, ['todo', 'doing', 'done'])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid status']);
        }

        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        
        if (!$token) {
            return $this->response->setJSON(['success' => false, 'message' => 'User token tidak ditemukan']);
        }

        try {
            // $task_id bisa berupa task_id atau kanban_id (tergantung dari data-task-id di view)
            // API endpoint: PATCH /tasks/{id} (bukan /forums/{id}/tasks/{id}/status)
            log_message('debug', "Updating task status - Forum: {$forum_id}, Task ID: {$task_id}, Status: {$status}");
            
            // API endpoint menggunakan format: /tasks/{id} dengan body {status: "todo|doing|done"}
            $apiUrl = "{$this->apiBaseUrl}/tasks/{$task_id}";
            log_message('debug', "UpdateTaskStatus - Calling API: {$apiUrl}");
            log_message('debug', "UpdateTaskStatus - Request Body: " . json_encode(['status' => $status]));
            
            $response = $client->request('PATCH', $apiUrl, [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ],
                'json' => ['status' => $status],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = json_decode($response->getBody(), true);
            
            log_message('debug', "Update Task Status Response - Status: {$statusCode}, Body: " . json_encode($responseBody));

            if ($statusCode == 200 || $statusCode == 201) {
                return $this->response->setJSON([
                    'success' => true, 
                    'message' => $responseBody['message'] ?? 'Status berhasil diupdate'
                ]);
            } else {
                $errorMsg = $responseBody['error']['message'] ?? $responseBody['message'] ?? 'Gagal mengupdate status';
                log_message('error', "Update Task Status Failed: {$errorMsg} | Status Code: {$statusCode}");
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Update Task Status Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false, 
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * DELETE TASK: Hapus task
     */
    public function deleteTask($forum_id, $task_id)
    {
        // Cek apakah request adalah AJAX atau DELETE
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $method = strtolower($this->request->getMethod());
        
        // Set response type ke JSON untuk AJAX request
        if ($isAjax) {
            $this->response->setContentType('application/json');
        }
        
        if ($method !== 'delete') {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Metode request tidak valid']);
            }
            return redirect()->back();
        }

        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        
        if (empty($token)) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Anda harus login untuk menghapus tugas']);
            }
            session()->setFlashdata('error', 'Anda harus login untuk menghapus tugas');
            return redirect()->to(url_to('login'));
        }

        try {
            // API endpoint untuk delete task: DELETE /tasks/{id} (bukan /forums/{id}/tasks/{id})
            log_message('debug', "Delete Task - Task ID: {$task_id}, Forum ID: {$forum_id}");
            log_message('debug', "Delete Task - API URL: {$this->apiBaseUrl}/tasks/{$task_id}");
            
            $response = $client->delete("{$this->apiBaseUrl}/tasks/{$task_id}", [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Accept' => 'application/json',
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBodyRaw = $response->getBody();
            $responseBody = json_decode($responseBodyRaw, true);

            log_message('debug', "Delete Task Response - Status: {$statusCode}");
            log_message('debug', "Delete Task Response - Raw Body: " . $responseBodyRaw);
            log_message('debug', "Delete Task Response - Parsed Data: " . json_encode($responseBody));

            if ($statusCode == 200) {
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Tugas berhasil dihapus!'
                    ]);
                }
                session()->setFlashdata('success_message', 'Tugas berhasil dihapus!');
                return redirect()->to(url_to('forum_detail', $forum_id));
            } else {
                // Parse error message dari berbagai kemungkinan struktur response
                $errorMsg = 'Gagal menghapus tugas';
                if (isset($responseBody['error']['message'])) {
                    $errorMsg = $responseBody['error']['message'];
                } elseif (isset($responseBody['message'])) {
                    $errorMsg = $responseBody['message'];
                }
                
                log_message('error', "Delete Task Failed - Status: {$statusCode}");
                log_message('error', "Delete Task Failed - Error Message: {$errorMsg}");
                log_message('error', "Delete Task Failed - Full Response: " . $responseBodyRaw);
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $errorMsg
                    ]);
                }
                session()->setFlashdata('error', $errorMsg);
                return redirect()->back();
            }
        } catch (\Exception $e) {
            $errorMsg = 'Gagal terhubung ke API: ' . $e->getMessage();
            log_message('error', 'Delete Task Exception: ' . $e->getMessage());
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
            session()->setFlashdata('error', $errorMsg);
            return redirect()->back();
        }
    }

    /**
     * SEND DISCUSSION MESSAGE: Kirim pesan diskusi
     */
    public function sendDiscussionMessage($forum_id)
    {
        // Always set JSON content type for this endpoint (used for AJAX)
        $this->response->setContentType('application/json');
        
        $method = strtolower($this->request->getMethod());
        
        if ($method !== 'post') {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request method. Expected POST']);
        }

        // Parse JSON data dengan berbagai cara
        $jsonData = $this->request->getJSON(true);
        $postData = $this->request->getPost();
        
        // Try to get raw input and parse as JSON if getJSON fails
        if (empty($jsonData)) {
            $rawInput = $this->request->getRawInput();
            if (!empty($rawInput)) {
                $decoded = json_decode($rawInput, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $jsonData = $decoded;
                }
            }
        }
        
        $data = $jsonData ?? $postData;
        
        // Handle both array and object format
        if (is_object($data)) {
            $message = trim($data->message ?? '');
        } else {
            $message = trim($data['message'] ?? '');
        }
        
        $user_name = session()->get('userName') ?? 'Anonymous';

        if (empty($message)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Pesan tidak boleh kosong']);
        }

        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        
        if (empty($token)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Anda harus login untuk mengirim pesan. Silakan refresh halaman dan login kembali.'
            ]);
        }

        try {
            // API endpoint: POST /forums/{id}/discussions (plural, bukan singular)
            // API menggunakan field 'isi' bukan 'message'
            // user_name tidak perlu dikirim karena diambil dari JWT token
            log_message('debug', "Send Discussion Message - Forum ID: {$forum_id}");
            log_message('debug', "Send Discussion Message - API URL: {$this->apiBaseUrl}/forums/{$forum_id}/discussions");
            log_message('debug', "Send Discussion Message - Message: " . substr($message, 0, 50) . '...');
            
            $response = $client->post("{$this->apiBaseUrl}/forums/{$forum_id}/discussions", [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => [
                    'isi' => $message, // API menggunakan 'isi' bukan 'message'
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBodyRaw = $response->getBody();
            $responseBody = json_decode($responseBodyRaw, true);

            log_message('debug', "Send Discussion Message Response - Status: {$statusCode}");
            log_message('debug', "Send Discussion Message Response - Raw Body: " . $responseBodyRaw);
            log_message('debug', "Send Discussion Message Response - Parsed Data: " . json_encode($responseBody));

            if ($statusCode == 201 || $statusCode == 200) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Pesan berhasil dikirim',
                    'data' => $responseBody['data'] ?? null
                ]);
            } else {
                // Parse error message dari berbagai kemungkinan struktur response
                $errorMsg = 'Gagal mengirim pesan';
                if (isset($responseBody['error']['message'])) {
                    $errorMsg = $responseBody['error']['message'];
                } elseif (isset($responseBody['message'])) {
                    $errorMsg = $responseBody['message'];
                } elseif (isset($responseBody['errors'])) {
                    if (is_array($responseBody['errors'])) {
                        $errorMsg = implode(', ', array_values($responseBody['errors']));
                    } else {
                        $errorMsg = $responseBody['errors'];
                    }
                }
                
                log_message('error', "Send Discussion Message Failed - Status: {$statusCode}");
                log_message('error', "Send Discussion Message Failed - Error Message: {$errorMsg}");
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
        } catch (\Exception $e) {
            $errorMsg = 'Gagal terhubung ke API: ' . $e->getMessage();
            log_message('error', 'Send Discussion Message Exception: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => $errorMsg
            ]);
        }
    }

    /**
     * GET DISCUSSION MESSAGES: Ambil pesan diskusi forum
     */
    public function getDiscussionMessages($forum_id)
    {
        // Cek apakah request adalah AJAX atau GET
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $method = strtolower($this->request->getMethod());
        
        // Set response type ke JSON untuk AJAX request
        if ($isAjax) {
            $this->response->setContentType('application/json');
        }
        
        if ($method !== 'get') {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Metode request tidak valid']);
            }
            return redirect()->back();
        }

        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        
        if (empty($token)) {
            return $this->response->setJSON([
                'success' => false,
                'messages' => [],
                'message' => 'Anda harus login untuk melihat pesan'
            ]);
        }

        try {
            // API endpoint: GET /forums/{id}/discussions (plural, bukan singular)
            // threaded=false untuk mendapatkan flat list (bukan nested)
            log_message('debug', "Get Discussion Messages - Forum ID: {$forum_id}");
            log_message('debug', "Get Discussion Messages - API URL: {$this->apiBaseUrl}/forums/{$forum_id}/discussions");
            
            $response = $client->get("{$this->apiBaseUrl}/forums/{$forum_id}/discussions", [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Accept' => 'application/json'
                ],
                'query' => [
                    'threaded' => 'true', // Get threaded structure (parent + replies)
                    'page' => 1,
                    'per_page' => 100, // Get more messages
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBodyRaw = $response->getBody();
            $responseBody = json_decode($responseBodyRaw, true);

            log_message('debug', "Get Discussion Messages Response - Status: {$statusCode}");
            log_message('debug', "Get Discussion Messages Response - Raw Body: " . $responseBodyRaw);
            log_message('debug', "Get Discussion Messages Response - Parsed Data: " . json_encode($responseBody));

            if ($statusCode == 200) {
                // API mengembalikan data dalam struktur yang berbeda
                // Bisa berupa array langsung atau dalam 'data' key
                $messages = [];
                if (isset($responseBody['data']) && is_array($responseBody['data'])) {
                    $messages = $responseBody['data'];
                } elseif (is_array($responseBody)) {
                    $messages = $responseBody;
                }
                
                // Ambil userId dan userEmail dari session untuk menentukan apakah user bisa edit/delete
                $userId = session()->get('userId');
                $userEmail = session()->get('userEmail');
                
                // Map response untuk frontend dengan struktur threaded (parent + replies)
                // Jika API tidak mengembalikan user data, kita perlu fetch dari API /users/{id}
                $mappedMessages = [];
                foreach ($messages as $msg) {
                    // Extract user information dengan berbagai kemungkinan struktur
                    $userName = null;
                    $userIdFromMsg = null;
                    
                    // Cek berbagai kemungkinan struktur user data
                    if (isset($msg['user']) && is_array($msg['user'])) {
                        $userName = $msg['user']['nama'] ?? $msg['user']['name'] ?? $msg['user']['user_name'] ?? null;
                        $userIdFromMsg = $msg['user']['user_id'] ?? $msg['user']['id'] ?? null;
                    } elseif (isset($msg['user_name'])) {
                        $userName = $msg['user_name'];
                    } elseif (isset($msg['nama'])) {
                        $userName = $msg['nama'];
                    }
                    
                    // Ambil user_id dari berbagai kemungkinan lokasi
                    if (isset($msg['user_id'])) {
                        $userIdFromMsg = $msg['user_id'];
                    } elseif (isset($msg['user']['user_id'])) {
                        $userIdFromMsg = $msg['user']['user_id'];
                    } elseif (isset($msg['user']['id'])) {
                        $userIdFromMsg = $msg['user']['id'];
                    }
                    
                    // WAJIB fetch dari API jika user_name masih null/kosong dan ada user_id
                    if (empty($userName) && $userIdFromMsg && !empty($token)) {
                        try {
                            $userResponse = $client->get("{$this->apiBaseUrl}/users/{$userIdFromMsg}", [
                                'headers' => [
                                    'Authorization' => "Bearer {$token}",
                                    'Accept' => 'application/json',
                                ],
                                'http_errors' => false,
                                'timeout' => 5
                            ]);
                            
                            if ($userResponse->getStatusCode() == 200) {
                                $userData = json_decode($userResponse->getBody(), true);
                                if (isset($userData['data'])) {
                                    $userName = $userData['data']['nama'] ?? $userData['data']['name'] ?? null;
                                }
                            }
                        } catch (\Exception $e) {
                            log_message('error', "Failed to fetch user data for user_id {$userIdFromMsg}: " . $e->getMessage());
                        }
                    }
                    
                    // Jika masih kosong, gunakan fallback (tapi seharusnya tidak terjadi)
                    if (empty($userName)) {
                        // Coba ambil dari session jika user_id sama dengan current user
                        if ($userId && $userIdFromMsg && strval($userId) === strval($userIdFromMsg)) {
                            $userName = session()->get('userName') ?? 'User';
                        } else {
                            $userName = 'User #' . ($userIdFromMsg ?? 'Unknown');
                        }
                        log_message('warning', "User name not found for user_id {$userIdFromMsg}, using fallback: {$userName}");
                    }
                    
                    // Map message utama
                    $mappedMsg = [
                        'discussion_id' => $msg['discussion_id'] ?? $msg['id'] ?? null,
                        'isi' => $msg['isi'] ?? '',
                        'message' => $msg['isi'] ?? '', // Support both 'isi' and 'message' for frontend
                        'user_name' => $userName,
                        'user_id' => $userIdFromMsg,
                        'created_at' => $msg['created_at'] ?? date('Y-m-d H:i:s'),
                        'parent_id' => $msg['parent_id'] ?? null,
                        'replies' => [],
                        'can_edit' => false,
                        'can_delete' => false,
                    ];
                    
                    // Cek apakah user bisa edit/delete (hanya creator atau admin forum)
                    if ($userId && $mappedMsg['user_id']) {
                        $mappedMsg['can_edit'] = (strval($userId) === strval($mappedMsg['user_id']));
                        $mappedMsg['can_delete'] = (strval($userId) === strval($mappedMsg['user_id']));
                    }
                    
                    // Jika ada replies (dalam struktur 'children' atau 'replies'), map juga
                    $replies = $msg['replies'] ?? $msg['children'] ?? [];
                    if (is_array($replies) && !empty($replies)) {
                        foreach ($replies as $reply) {
                            // Extract user information untuk reply
                            $replyUserName = null;
                            $replyUserId = null;
                            
                            // Cek berbagai kemungkinan struktur user data
                            if (isset($reply['user']) && is_array($reply['user'])) {
                                $replyUserName = $reply['user']['nama'] ?? $reply['user']['name'] ?? $reply['user']['user_name'] ?? null;
                                $replyUserId = $reply['user']['user_id'] ?? $reply['user']['id'] ?? null;
                            } elseif (isset($reply['user_name'])) {
                                $replyUserName = $reply['user_name'];
                            } elseif (isset($reply['nama'])) {
                                $replyUserName = $reply['nama'];
                            }
                            
                            // Ambil user_id dari berbagai kemungkinan lokasi
                            if (isset($reply['user_id'])) {
                                $replyUserId = $reply['user_id'];
                            } elseif (isset($reply['user']['user_id'])) {
                                $replyUserId = $reply['user']['user_id'];
                            } elseif (isset($reply['user']['id'])) {
                                $replyUserId = $reply['user']['id'];
                            }
                            
                            // WAJIB fetch dari API jika user_name masih null/kosong dan ada user_id
                            if (empty($replyUserName) && $replyUserId && !empty($token)) {
                                try {
                                    $userResponse = $client->get("{$this->apiBaseUrl}/users/{$replyUserId}", [
                                        'headers' => [
                                            'Authorization' => "Bearer {$token}",
                                            'Accept' => 'application/json',
                                        ],
                                        'http_errors' => false,
                                        'timeout' => 5
                                    ]);
                                    
                                    if ($userResponse->getStatusCode() == 200) {
                                        $userData = json_decode($userResponse->getBody(), true);
                                        if (isset($userData['data'])) {
                                            $replyUserName = $userData['data']['nama'] ?? $userData['data']['name'] ?? null;
                                        }
                                    }
                                } catch (\Exception $e) {
                                    log_message('error', "Failed to fetch user data for reply user_id {$replyUserId}: " . $e->getMessage());
                                }
                            }
                            
                            // Jika masih kosong, gunakan fallback
                            if (empty($replyUserName)) {
                                // Coba ambil dari session jika user_id sama dengan current user
                                if ($userId && $replyUserId && strval($userId) === strval($replyUserId)) {
                                    $replyUserName = session()->get('userName') ?? 'User';
                                } else {
                                    $replyUserName = 'User #' . ($replyUserId ?? 'Unknown');
                                }
                                log_message('warning', "Reply user name not found for user_id {$replyUserId}, using fallback: {$replyUserName}");
                            }
                            
                            $mappedReply = [
                                'discussion_id' => $reply['discussion_id'] ?? $reply['id'] ?? null,
                                'isi' => $reply['isi'] ?? '',
                                'message' => $reply['isi'] ?? '',
                                'user_name' => $replyUserName,
                                'user_id' => $replyUserId,
                                'created_at' => $reply['created_at'] ?? date('Y-m-d H:i:s'),
                                'parent_id' => $reply['parent_id'] ?? $mappedMsg['discussion_id'],
                                'replies' => [],
                                'can_edit' => false,
                                'can_delete' => false,
                            ];
                            
                            // Cek apakah user bisa edit/delete reply
                            if ($userId && $mappedReply['user_id']) {
                                $mappedReply['can_edit'] = (strval($userId) === strval($mappedReply['user_id']));
                                $mappedReply['can_delete'] = (strval($userId) === strval($mappedReply['user_id']));
                            }
                            
                            $mappedMsg['replies'][] = $mappedReply;
                        }
                    }
                    
                    // Hanya tambahkan message utama (replies sudah di dalam)
                    $mappedMessages[] = $mappedMsg;
                }
                
                // Sort messages by created_at ascending (oldest first)
                usort($mappedMessages, function($a, $b) {
                    $timeA = isset($a['created_at']) ? strtotime($a['created_at']) : 0;
                    $timeB = isset($b['created_at']) ? strtotime($b['created_at']) : 0;
                    return $timeA - $timeB;
                });

                return $this->response->setJSON([
                    'success' => true,
                    'messages' => $mappedMessages
                ]);
            } else {
                // Parse error message
                $errorMsg = 'Gagal memuat pesan';
                if (isset($responseBody['error']['message'])) {
                    $errorMsg = $responseBody['error']['message'];
                } elseif (isset($responseBody['message'])) {
                    $errorMsg = $responseBody['message'];
                }
                
                log_message('error', "Get Discussion Messages Failed - Status: {$statusCode}");
                log_message('error', "Get Discussion Messages Failed - Error Message: {$errorMsg}");
                
                return $this->response->setJSON([
                    'success' => false,
                    'messages' => [],
                    'message' => $errorMsg
                ]);
            }
        } catch (\Exception $e) {
            $errorMsg = 'Gagal terhubung ke API: ' . $e->getMessage();
            log_message('error', 'Get Discussion Messages Exception: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'messages' => [],
                'message' => $errorMsg
            ]);
        }
    }

    /**
     * FUNGSI: Edit Forum
     * Method: POST (frontend) -> PATCH (API)
     * Endpoint API: PATCH /forums/{id}
     */
    public function editForum($forum_id)
    {
        // Hanya terima request AJAX
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $userToken = session()->get('userToken');
        
        if (!$userToken) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User token tidak ditemukan. Silakan login ulang.'
            ]);
        }

        // Validasi: Hanya creator yang bisa edit forum
        try {
            // Ambil detail forum untuk cek apakah user adalah creator
            $client = \Config\Services::curlrequest();
            $forumResponse = $client->request('GET', $this->apiBaseUrl . '/forums/' . $forum_id, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken,
                    'Accept' => 'application/json'
                ],
                'http_errors' => false,
                'timeout' => 5
            ]);
            
            if ($forumResponse->getStatusCode() !== 200) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Forum tidak ditemukan'
                ]);
            }
            
            $forumBody = json_decode($forumResponse->getBody(), true);
            $responseData = $forumBody['data'] ?? [];
            $forumDetail = $responseData['forum'] ?? $responseData;
            
            // Cek apakah current user adalah creator
            $currentUserId = session()->get('userId') ?? null;
            $adminId = $forumDetail['admin_id'] ?? null;
            $currentUserEmail = session()->get('userEmail') ?? '';
            $creatorEmail = $forumDetail['pembuat_email'] ?? $forumDetail['creator_email'] ?? '';
            
            $is_creator = false;
            if ($currentUserId && $adminId) {
                $is_creator = ($currentUserId == $adminId);
            } elseif ($currentUserEmail && $creatorEmail) {
                $is_creator = ($currentUserEmail === $creatorEmail);
            }
            
            if (!$is_creator) {
                log_message('warning', 'Forum::editForum() - Unauthorized attempt by user: ' . ($currentUserId ?? $currentUserEmail));
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin untuk mengedit forum ini. Hanya pembuat forum yang dapat mengedit.'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Forum::editForum() - Error checking creator: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal memverifikasi izin: ' . $e->getMessage()
            ]);
        }

        try {
            $requestData = $this->request->getJSON(true);
            
            // Validasi input
            if (empty($requestData['nama']) || empty($requestData['deskripsi'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Nama dan deskripsi forum harus diisi'
                ]);
            }
            
            // Mapping jenis_forum dari frontend ke API (publik/privat)
            $jenisForum = $requestData['jenis_forum'] ?? 'publik';
            if ($jenisForum === 'public') {
                $jenisForum = 'publik';
            } elseif ($jenisForum === 'private') {
                $jenisForum = 'privat';
            }
            
            // Payload sesuai API documentation: hanya nama, deskripsi, jenis_forum
            $payload = [
                'nama' => trim($requestData['nama']),
                'deskripsi' => trim($requestData['deskripsi']),
                'jenis_forum' => $jenisForum
            ];

            log_message('debug', 'Forum::editForum() - Forum ID: ' . $forum_id . ' | Payload: ' . json_encode($payload));

            // Gunakan PATCH sesuai dengan API documentation
            $response = $client->request('PATCH', $this->apiBaseUrl . "/forums/{$forum_id}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ],
                'json' => $payload,
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = json_decode($response->getBody(), true);
            
            log_message('debug', 'Forum::editForum() - Status: ' . $statusCode . ' | Response: ' . json_encode($responseBody));

            if ($statusCode == 200) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $responseBody['message'] ?? 'Forum berhasil diperbarui',
                    'data' => $responseBody['data'] ?? []
                ]);
            } else {
                $errorMsg = $responseBody['error']['message'] ?? $responseBody['message'] ?? 'Gagal memperbarui forum';
                log_message('error', 'Forum::editForum() - Failed: ' . $errorMsg);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Forum::editForum() - Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * FUNGSI: Leave Forum
     * Method: POST
     * Endpoint API: POST /forums/{id}/leave
     */
    public function leaveForum($forum_id)
    {
        // Hanya terima request AJAX
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $userToken = session()->get('userToken');
        
        if (!$userToken) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User token tidak ditemukan. Silakan login ulang.'
            ]);
        }

        try {
            log_message('debug', 'Forum::leaveForum() - Forum ID: ' . $forum_id . ' | API URL: ' . $this->apiBaseUrl . '/forums/' . $forum_id . '/leave');
            
            $client = \Config\Services::curlrequest();
            $response = $client->request('POST', $this->apiBaseUrl . "/forums/{$forum_id}/leave", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken,
                    'Accept' => 'application/json'
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = json_decode($response->getBody(), true);
            
            log_message('debug', 'Forum::leaveForum() - Status: ' . $statusCode . ' | Response: ' . json_encode($responseBody));

            if ($statusCode == 200) {
                // Response format: {"data": {"ok": true}, "message": "Left forum"}
                $message = $responseBody['message'] ?? 'Berhasil keluar dari forum';
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $message
                ]);
            } else {
                $errorMsg = $responseBody['error']['message'] ?? $responseBody['message'] ?? 'Gagal keluar dari forum';
                log_message('error', 'Forum::leaveForum() - Failed: ' . $errorMsg);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Forum::leaveForum() - Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * FUNGSI: Delete Forum
     * Method: DELETE
     * Endpoint API: DELETE /forums/{id}
     */
    public function deleteForum($forum_id)
    {
        // Hanya terima request AJAX
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $userToken = session()->get('userToken');
        
        if (!$userToken) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User token tidak ditemukan. Silakan login ulang.'
            ]);
        }

        // Validasi: Hanya creator yang bisa delete forum
        try {
            // Ambil detail forum untuk cek apakah user adalah creator
            $client = \Config\Services::curlrequest();
            $forumResponse = $client->request('GET', $this->apiBaseUrl . '/forums/' . $forum_id, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken,
                    'Accept' => 'application/json'
                ],
                'http_errors' => false,
                'timeout' => 5
            ]);
            
            if ($forumResponse->getStatusCode() !== 200) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Forum tidak ditemukan'
                ]);
            }
            
            $forumBody = json_decode($forumResponse->getBody(), true);
            $responseData = $forumBody['data'] ?? [];
            $forumDetail = $responseData['forum'] ?? $responseData;
            
            // Cek apakah current user adalah creator
            $currentUserId = session()->get('userId') ?? null;
            $adminId = $forumDetail['admin_id'] ?? null;
            $currentUserEmail = session()->get('userEmail') ?? '';
            $creatorEmail = $forumDetail['pembuat_email'] ?? $forumDetail['creator_email'] ?? '';
            
            $is_creator = false;
            if ($currentUserId && $adminId) {
                $is_creator = ($currentUserId == $adminId);
            } elseif ($currentUserEmail && $creatorEmail) {
                $is_creator = ($currentUserEmail === $creatorEmail);
            }
            
            if (!$is_creator) {
                log_message('warning', 'Forum::deleteForum() - Unauthorized attempt by user: ' . ($currentUserId ?? $currentUserEmail));
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin untuk menghapus forum ini. Hanya pembuat forum yang dapat menghapus.'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Forum::deleteForum() - Error checking creator: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal memverifikasi izin: ' . $e->getMessage()
            ]);
        }

        try {
            log_message('debug', 'Forum::deleteForum() - Forum ID: ' . $forum_id . ' | API URL: ' . $this->apiBaseUrl . '/forums/' . $forum_id);
            
            $client = \Config\Services::curlrequest();
            $response = $client->request('DELETE', $this->apiBaseUrl . "/forums/{$forum_id}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken,
                    'Accept' => 'application/json'
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = json_decode($response->getBody(), true);
            
            log_message('debug', 'Forum::deleteForum() - Status: ' . $statusCode . ' | Response: ' . json_encode($responseBody));

            if ($statusCode == 200) {
                // Response format: {"data": {"ok": true}, "message": "Deleted"}
                $message = $responseBody['message'] ?? 'Forum berhasil dihapus';
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $message
                ]);
            } else {
                $errorMsg = $responseBody['error']['message'] ?? $responseBody['message'] ?? 'Gagal menghapus forum';
                log_message('error', 'Forum::deleteForum() - Failed: ' . $errorMsg);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Forum::deleteForum() - Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * FUNGSI: Get Forum Members
     * Method: GET
     * Endpoint API: GET /forums/{id}/members
     */
    public function getForumMembers($forum_id)
    {
        // Hanya terima request AJAX
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $userToken = session()->get('userToken');
        
        if (!$userToken) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User token tidak ditemukan. Silakan login ulang.'
            ]);
        }

        try {
            $client = \Config\Services::curlrequest();
            $response = $client->request('GET', $this->apiBaseUrl . "/forums/{$forum_id}/members", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = json_decode($response->getBody(), true);

            if ($statusCode == 200) {
                $membersData = $responseBody['data'] ?? [];
                
                // Filter duplikat berdasarkan email atau user_id
                $uniqueMembers = [];
                $seenEmails = [];
                $seenIds = [];
                
                foreach ($membersData as $member) {
                    $email = strtolower(trim($member['email'] ?? $member['user_email'] ?? ''));
                    $userId = $member['user_id'] ?? $member['id'] ?? $member['userId'] ?? null;
                    
                    // Cek duplikat berdasarkan email atau ID
                    $isDuplicate = false;
                    if ($email && in_array($email, $seenEmails)) {
                        $isDuplicate = true;
                    } elseif ($userId && in_array($userId, $seenIds)) {
                        $isDuplicate = true;
                    }
                    
                    if (!$isDuplicate) {
                        if ($email) $seenEmails[] = $email;
                        if ($userId) $seenIds[] = $userId;
                        $uniqueMembers[] = $member;
                    }
                }
                
                log_message('debug', 'Forum::getForumMembers() - Total members: ' . count($membersData) . ' | Unique: ' . count($uniqueMembers));
                
                return $this->response->setJSON([
                    'success' => true,
                    'members' => $uniqueMembers
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $responseBody['message'] ?? 'Gagal memuat data anggota',
                    'members' => []
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'members' => []
            ]);
        }
    }

    /**
     * FUNGSI: Forum Media Gallery Page
     * Method: GET
     * Endpoint API: GET /forums/{id}/media
     */
    /**
     * FUNGSI: Media & Notes Combined View
     * Method: GET
     * Endpoint API: GET /forums/{id}/media, GET /forums/{id}/notes
     */
    public function mediaNotes($forum_id)
    {
        $userToken = session()->get('userToken');
        
        if (!$userToken) {
            return redirect()->to('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $data = [
            'forum' => [],
            'media' => [],
            'notes' => [],
            'is_creator' => false,
            'can_upload' => false,
            'total_media' => 0,
            'total_notes' => 0,
            'total_pages' => 1,
            'notes_total_pages' => 1,
            'current_page' => 1,
            'notes_current_page' => 1,
            'current_tab' => 'media',
            'user_name' => session()->get('userName'),
            'page_subtitle' => 'Media & Catatan',
        ];

        try {
            $client = \Config\Services::curlrequest();
            $page = (int)($this->request->getGet('page') ?? 1);
            $perPage = 12;
            $currentTab = $this->request->getGet('tab') ?? 'media';
            $data['current_tab'] = $currentTab;
            
            // Get forum detail
            $forumResponse = $client->request('GET', $this->apiBaseUrl . '/forums/' . $forum_id, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken,
                    'Accept' => 'application/json'
                ],
                'http_errors' => false,
                'timeout' => 5
            ]);

            if ($forumResponse->getStatusCode() === 200) {
                $forumBody = json_decode($forumResponse->getBody(), true);
                $forumDetail = $forumBody['data'] ?? [];
                
                $currentUserEmail = session()->get('userEmail') ?? '';
                $creatorEmail = $forumDetail['pembuat_email'] ?? $forumDetail['creator_email'] ?? '';
                $is_creator = ($currentUserEmail === $creatorEmail);
                
                $data['forum'] = [
                    'forum_id' => $forumDetail['forum_id'] ?? $forum_id,
                    'nama' => $forumDetail['nama'] ?? '',
                    'deskripsi' => $forumDetail['deskripsi'] ?? '',
                    'allow_media_upload' => $forumDetail['allow_media_upload'] ?? 0,
                ];

                $data['is_creator'] = $is_creator;
                
                // Check membership status untuk menentukan akses upload
                // User dapat upload media/catatan jika:
                // 1. User adalah creator forum
                // 2. User sudah bergabung dengan forum (is_member = true)
                $is_member = false;
                try {
                    $membershipResponse = $client->request('GET', $this->apiBaseUrl . '/forums/' . $forum_id . '/membership', [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $userToken,
                            'Accept' => 'application/json'
                        ],
                        'http_errors' => false,
                        'timeout' => 3
                    ]);
                    
                    if ($membershipResponse->getStatusCode() === 200) {
                        $membershipBody = json_decode($membershipResponse->getBody(), true);
                        $membershipData = $membershipBody['data'] ?? [];
                        $is_member = $membershipData['is_member'] ?? !empty($membershipData['join_method']) ?? false;
                    }
                } catch (\Exception $e) {
                    log_message('error', 'MediaNotes Membership Check Error: ' . $e->getMessage());
                }
                
                $data['is_member'] = $is_member;
                // Creator atau member yang sudah gabung bisa upload
                $data['can_upload'] = $is_creator || $is_member;
                
                // Update page_subtitle dengan nama forum
                $forumNama = $forumDetail['nama'] ?? 'Forum';
                $data['page_subtitle'] = $forumNama . ' - Media & Catatan';
            }

            // Get media list from API
            $mediaResponse = $client->request('GET', $this->apiBaseUrl . '/forums/' . $forum_id . '/media', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken,
                    'Accept' => 'application/json'
                ],
                'query' => [
                    'page' => $page,
                    'per_page' => $perPage
                ],
                'http_errors' => false,
                'timeout' => 5
            ]);

            if ($mediaResponse->getStatusCode() === 200) {
                $mediaBody = json_decode($mediaResponse->getBody(), true);
                
                // Handle different response structures from API
                $mediaList = [];
                if (isset($mediaBody['data']) && is_array($mediaBody['data'])) {
                    $mediaList = $mediaBody['data'];
                } elseif (is_array($mediaBody) && !isset($mediaBody['data'])) {
                    $mediaList = $mediaBody;
                }
                
                // Process media data
                $processedMedia = [];
                foreach ($mediaList as $media) {
                    // Extract file name from file_url
                    $fileUrl = $media['file_url'] ?? '';
                    $fileName = '';
                    if ($fileUrl) {
                        $pathParts = explode('/', $fileUrl);
                        $fileName = end($pathParts);
                        if (preg_match('/^[a-f0-9]{13}_(.+)$/', $fileName, $matches)) {
                            $fileName = $matches[1];
                        }
                    }
                    
                    // Get user name from user_id
                    $uploaderName = 'Unknown';
                    $userId = $media['user_id'] ?? null;
                    if ($userId) {
                        try {
                            $userResponse = $client->request('GET', $this->apiBaseUrl . '/users/' . $userId, [
                                'headers' => [
                                    'Authorization' => 'Bearer ' . $userToken,
                                    'Accept' => 'application/json'
                                ],
                                'http_errors' => false,
                                'timeout' => 3
                            ]);
                            
                            if ($userResponse->getStatusCode() === 200) {
                                $userBody = json_decode($userResponse->getBody(), true);
                                $userData = $userBody['data'] ?? [];
                                $uploaderName = $userData['nama'] ?? $userData['name'] ?? 'Unknown';
                            }
                        } catch (\Exception $e) {
                            log_message('warning', 'Failed to fetch user name for media: ' . $e->getMessage());
                        }
                    }
                    
                    // Format created_at
                    $createdAt = $media['created_at'] ?? date('Y-m-d H:i:s');
                    if (is_array($createdAt) && isset($createdAt['date'])) {
                        $createdAt = $createdAt['date'];
                    }
                    
                    $processedMedia[] = [
                        'media_id' => $media['media_id'] ?? null,
                        'user_id' => $userId,
                        'forum_id' => $media['forum_id'] ?? $forum_id,
                        'file_url' => $fileUrl,
                        'file_name' => $fileName ?: 'file',
                        'uploader_name' => htmlspecialchars($uploaderName),
                        'created_at' => $createdAt,
                    ];
                }
                
                $data['media'] = $processedMedia;
                
                // Calculate pagination from API meta or count
                if (isset($mediaBody['meta']['total'])) {
                    $total = (int)$mediaBody['meta']['total'];
                } elseif (isset($mediaBody['total'])) {
                    $total = (int)$mediaBody['total'];
                } else {
                    $total = count($processedMedia);
                }
                $data['total_pages'] = max(1, ceil($total / $perPage));
                $data['total_media'] = $total;
                $data['current_page'] = $page;
            } else {
                log_message('warning', 'Media Notes - Failed to fetch media. Status: ' . $mediaResponse->getStatusCode());
                $data['media'] = [];
                $data['total_pages'] = 1;
                $data['total_media'] = 0;
            }

            // Get notes list from API
            $notesResponse = $client->request('GET', $this->apiBaseUrl . '/forums/' . $forum_id . '/notes', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken,
                    'Accept' => 'application/json'
                ],
                'query' => [
                    'page' => $page,
                    'per_page' => $perPage
                ],
                'http_errors' => false,
                'timeout' => 5
            ]);

            if ($notesResponse->getStatusCode() === 200) {
                $notesBody = json_decode($notesResponse->getBody(), true);
                
                // Handle different response structures from API
                $notesList = [];
                if (isset($notesBody['data']) && is_array($notesBody['data'])) {
                    $notesList = $notesBody['data'];
                } elseif (is_array($notesBody) && !isset($notesBody['data'])) {
                    $notesList = $notesBody;
                }
                
                // Process notes data
                $processedNotes = [];
                foreach ($notesList as $note) {
                    // Get user name from user_id
                    $authorName = 'Unknown';
                    $userId = $note['user_id'] ?? null;
                    if ($userId) {
                        try {
                            $userResponse = $client->request('GET', $this->apiBaseUrl . '/users/' . $userId, [
                                'headers' => [
                                    'Authorization' => 'Bearer ' . $userToken,
                                    'Accept' => 'application/json'
                                ],
                                'http_errors' => false,
                                'timeout' => 3
                            ]);
                            
                            if ($userResponse->getStatusCode() === 200) {
                                $userBody = json_decode($userResponse->getBody(), true);
                                $userData = $userBody['data'] ?? [];
                                $authorName = $userData['nama'] ?? $userData['name'] ?? 'Unknown';
                            }
                        } catch (\Exception $e) {
                            log_message('warning', 'Failed to fetch user name for note: ' . $e->getMessage());
                        }
                    }
                    
                    // Format created_at
                    $createdAt = $note['created_at'] ?? date('Y-m-d H:i:s');
                    if (is_array($createdAt) && isset($createdAt['date'])) {
                        $createdAt = $createdAt['date'];
                    }
                    
                    $processedNotes[] = [
                        'note_id' => $note['note_id'] ?? null,
                        'user_id' => $userId,
                        'forum_id' => $note['forum_id'] ?? $forum_id,
                        'judul' => htmlspecialchars($note['judul'] ?? 'Untitled'),
                        'kategori' => htmlspecialchars($note['kategori'] ?? ''),
                        'mata_kuliah' => htmlspecialchars($note['mata_kuliah'] ?? ''),
                        'deskripsi' => htmlspecialchars($note['deskripsi'] ?? ''),
                        'author_name' => htmlspecialchars($authorName),
                        'created_at' => $createdAt,
                        'updated_at' => $note['updated_at'] ?? $createdAt,
                    ];
                }
                
                $data['notes'] = $processedNotes;
                
                // Calculate notes pagination from API meta or count
                if (isset($notesBody['meta']['total'])) {
                    $notesTotal = (int)$notesBody['meta']['total'];
                } elseif (isset($notesBody['total'])) {
                    $notesTotal = (int)$notesBody['total'];
                } else {
                    $notesTotal = count($processedNotes);
                }
                $data['notes_total_pages'] = max(1, ceil($notesTotal / $perPage));
                $data['total_notes'] = $notesTotal;
                $data['notes_current_page'] = $page;
            } else {
                log_message('warning', 'Media Notes - Failed to fetch notes. Status: ' . $notesResponse->getStatusCode());
                $data['notes'] = [];
                $data['notes_total_pages'] = 1;
                $data['total_notes'] = 0;
            }

        } catch (\Exception $e) {
            log_message('error', 'Forum Media Notes Error: ' . $e->getMessage());
        }

        return view('forum_media_notes', $data);
    }

    /**
     * FUNGSI: Upload Media
     * Method: POST
     * Endpoint API: POST /media
     */
    public function uploadMedia($forum_id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $userToken = session()->get('userToken');
        
        if (!$userToken) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User token tidak ditemukan. Silakan login ulang.'
            ]);
        }

        try {
            $file = $this->request->getFile('file');

            if (!$file || !$file->isValid()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'File tidak valid atau tidak dipilih'
                ]);
            }

            // Prepare multipart form data for API using native cURL
            // CodeIgniter's CURLRequest multipart doesn't preserve field names properly
            
            log_message('debug', 'Upload Media - Forum ID: ' . $forum_id . ' | API URL: ' . $this->apiBaseUrl . '/media');

            // Build form data with CURLFile for proper multipart handling
            $postData = [
                'forum_id' => (string)$forum_id,
                'file' => new \CURLFile($file->getTempName(), $file->getMimeType(), $file->getClientName())
            ];

            // Optional: note_id and ref_id if provided
            $noteId = $this->request->getPost('note_id');
            if ($noteId) {
                $postData['note_id'] = (string)$noteId;
            }

            $refId = $this->request->getPost('ref_id');
            if ($refId) {
                $postData['ref_id'] = (string)$refId;
            }

            // Use native cURL for proper multipart/form-data
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $this->apiBaseUrl . "/media",
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postData,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 60,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $userToken,
                    'Accept: application/json'
                ]
            ]);
            
            $responseBody = curl_exec($ch);
            $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                log_message('error', 'Upload Media cURL Error: ' . $curlError);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Connection error: ' . $curlError
                ]);
            }

            $responseBody = json_decode($responseBody, true);

            log_message('debug', 'Upload Media Response - Status: ' . $statusCode . ' | Body: ' . json_encode($responseBody));

            if ($statusCode == 200 || $statusCode == 201) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Media berhasil diupload',
                    'data' => $responseBody['data'] ?? $responseBody
                ]);
            } else {
                $errorMessage = $responseBody['message'] ?? ($responseBody['error'] ?? 'Gagal upload media');
                if (is_array($errorMessage)) {
                    $errorMessage = implode(', ', $errorMessage);
                }
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMessage
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Upload Media Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * FUNGSI: Get Media Detail
     * Method: GET
     * Endpoint API: GET /media/{id}
     */
    public function getMediaDetail($forum_id, $media_id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $userToken = session()->get('userToken');
        
        if (!$userToken) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User token tidak ditemukan.'
            ]);
        }

        try {
            $client = \Config\Services::curlrequest();
            $response = $client->request('GET', $this->apiBaseUrl . "/media/{$media_id}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken,
                    'Accept' => 'application/json'
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            if ($response->getStatusCode() === 200) {
                $responseBody = json_decode($response->getBody(), true);
                $mediaData = $responseBody['data'] ?? [];
                
                // Extract file name from file_url
                $fileUrl = $mediaData['file_url'] ?? '';
                $fileName = '';
                if ($fileUrl) {
                    $pathParts = explode('/', $fileUrl);
                    $fileName = end($pathParts);
                    if (preg_match('/^[a-f0-9]{13}_(.+)$/', $fileName, $matches)) {
                        $fileName = $matches[1];
                    }
                }
                
                // Get uploader name
                $uploaderName = 'Unknown';
                $userId = $mediaData['user_id'] ?? null;
                if ($userId) {
                    try {
                        $userResponse = $client->request('GET', $this->apiBaseUrl . '/users/' . $userId, [
                            'headers' => [
                                'Authorization' => 'Bearer ' . $userToken,
                                'Accept' => 'application/json'
                            ],
                            'http_errors' => false,
                            'timeout' => 3
                        ]);
                        
                        if ($userResponse->getStatusCode() === 200) {
                            $userBody = json_decode($userResponse->getBody(), true);
                            $userData = $userBody['data'] ?? [];
                            $uploaderName = $userData['nama'] ?? $userData['name'] ?? 'Unknown';
                        }
                    } catch (\Exception $e) {
                        log_message('warning', 'Failed to fetch user name for media: ' . $e->getMessage());
                    }
                }
                
                $mediaData['file_name'] = $fileName ?: 'file';
                $mediaData['uploader_name'] = $uploaderName;
                
                return $this->response->setJSON([
                    'success' => true,
                    'data' => $mediaData
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal memuat detail media'
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * REPLY DISCUSSION: Balas diskusi
     */
    public function replyDiscussion($discussion_id)
    {
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $method = strtolower($this->request->getMethod());
        
        if ($isAjax) {
            $this->response->setContentType('application/json');
        }
        
        if ($method !== 'post') {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Metode request tidak valid']);
            }
            return redirect()->back();
        }

        $data = $this->request->getJSON(true) ?? $this->request->getPost();
        $isi = trim($data['isi'] ?? $data['message'] ?? '');

        if (empty($isi)) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Pesan tidak boleh kosong']);
            }
            session()->setFlashdata('error', 'Pesan tidak boleh kosong');
            return redirect()->back();
        }

        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        
        if (empty($token)) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Anda harus login untuk membalas diskusi']);
            }
            session()->setFlashdata('error', 'Anda harus login untuk membalas diskusi');
            return redirect()->to(url_to('login'));
        }

        try {
            // API endpoint: POST /discussions/{id}/replies
            log_message('debug', "Reply Discussion - Discussion ID: {$discussion_id}");
            log_message('debug', "Reply Discussion - API URL: {$this->apiBaseUrl}/discussions/{$discussion_id}/replies");
            
            $response = $client->post("{$this->apiBaseUrl}/discussions/{$discussion_id}/replies", [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => [
                    'isi' => $isi,
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBodyRaw = $response->getBody();
            $responseBody = json_decode($responseBodyRaw, true);

            log_message('debug', "Reply Discussion Response - Status: {$statusCode}");

            if ($statusCode == 201 || $statusCode == 200) {
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Balasan berhasil dikirim',
                        'data' => $responseBody['data'] ?? null
                    ]);
                }
                session()->setFlashdata('success_message', 'Balasan berhasil dikirim');
                return redirect()->back();
            } else {
                $errorMsg = 'Gagal mengirim balasan';
                if (isset($responseBody['error']['message'])) {
                    $errorMsg = $responseBody['error']['message'];
                } elseif (isset($responseBody['message'])) {
                    $errorMsg = $responseBody['message'];
                }
                
                log_message('error', "Reply Discussion Failed - Status: {$statusCode}, Message: {$errorMsg}");
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $errorMsg
                    ]);
                }
                session()->setFlashdata('error', $errorMsg);
                return redirect()->back();
            }
        } catch (\Exception $e) {
            $errorMsg = 'Gagal terhubung ke API: ' . $e->getMessage();
            log_message('error', 'Reply Discussion Exception: ' . $e->getMessage());
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
            session()->setFlashdata('error', $errorMsg);
            return redirect()->back();
        }
    }

    /**
     * UPDATE DISCUSSION: Update diskusi
     */
    public function updateDiscussion($discussion_id)
    {
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $method = strtolower($this->request->getMethod());
        
        // Get data first to check _method in JSON or POST
        $jsonData = $this->request->getJSON(true);
        $postData = $this->request->getPost();
        $data = $jsonData ?? $postData;
        
        // Check _method from both sources (JSON takes priority)
        $postMethod = null;
        if (!empty($jsonData) && isset($jsonData['_method'])) {
            $postMethod = $jsonData['_method'];
        } elseif (!empty($postData) && isset($postData['_method'])) {
            $postMethod = $postData['_method'];
        }
        
        $isPatch = ($method === 'patch') || ($method === 'post' && $postMethod && strtoupper($postMethod) === 'PATCH');
        
        if ($isAjax) {
            $this->response->setContentType('application/json');
        }
        
        // Allow PATCH method or POST with _method='PATCH'
        if (!$isPatch) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false, 
                    'message' => 'Metode request tidak valid. Gunakan PATCH atau POST dengan _method=PATCH',
                    'debug' => [
                        'method' => $method,
                        '_method' => $postMethod,
                        'isPatch' => $isPatch
                    ]
                ]);
            }
            return redirect()->back();
        }
        
        $isi = trim($data['isi'] ?? $data['message'] ?? '');

        if (empty($isi)) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Pesan tidak boleh kosong']);
            }
            session()->setFlashdata('error', 'Pesan tidak boleh kosong');
            return redirect()->back();
        }

        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        
        if (empty($token)) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Anda harus login untuk mengupdate diskusi']);
            }
            session()->setFlashdata('error', 'Anda harus login untuk mengupdate diskusi');
            return redirect()->to(url_to('login'));
        }

        try {
            // API endpoint: PATCH /discussions/{id}
            log_message('debug', "Update Discussion - Discussion ID: {$discussion_id}");
            log_message('debug', "Update Discussion - API URL: {$this->apiBaseUrl}/discussions/{$discussion_id}");
            
            $response = $client->patch("{$this->apiBaseUrl}/discussions/{$discussion_id}", [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => [
                    'isi' => $isi,
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBodyRaw = $response->getBody();
            $responseBody = json_decode($responseBodyRaw, true);

            log_message('debug', "Update Discussion Response - Status: {$statusCode}");

            if ($statusCode == 200) {
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Diskusi berhasil diupdate',
                        'data' => $responseBody['data'] ?? null
                    ]);
                }
                session()->setFlashdata('success_message', 'Diskusi berhasil diupdate');
                return redirect()->back();
            } else {
                $errorMsg = 'Gagal mengupdate diskusi';
                if (isset($responseBody['error']['message'])) {
                    $errorMsg = $responseBody['error']['message'];
                } elseif (isset($responseBody['message'])) {
                    $errorMsg = $responseBody['message'];
                }
                
                log_message('error', "Update Discussion Failed - Status: {$statusCode}, Message: {$errorMsg}");
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $errorMsg
                    ]);
                }
                session()->setFlashdata('error', $errorMsg);
                return redirect()->back();
            }
        } catch (\Exception $e) {
            $errorMsg = 'Gagal terhubung ke API: ' . $e->getMessage();
            log_message('error', 'Update Discussion Exception: ' . $e->getMessage());
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
            session()->setFlashdata('error', $errorMsg);
            return redirect()->back();
        }
    }

    /**
     * DELETE DISCUSSION: Hapus diskusi
     */
    public function deleteDiscussion($discussion_id)
    {
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $method = strtolower($this->request->getMethod());
        
        if ($isAjax) {
            $this->response->setContentType('application/json');
        }
        
        if ($method !== 'delete') {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Metode request tidak valid']);
            }
            return redirect()->back();
        }

        $client = \Config\Services::curlrequest();
        $token = session()->get('userToken');
        
        if (empty($token)) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Anda harus login untuk menghapus diskusi']);
            }
            session()->setFlashdata('error', 'Anda harus login untuk menghapus diskusi');
            return redirect()->to(url_to('login'));
        }

        try {
            // API endpoint: DELETE /discussions/{id}
            log_message('debug', "Delete Discussion - Discussion ID: {$discussion_id}");
            log_message('debug', "Delete Discussion - API URL: {$this->apiBaseUrl}/discussions/{$discussion_id}");
            
            $response = $client->delete("{$this->apiBaseUrl}/discussions/{$discussion_id}", [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Accept' => 'application/json',
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBodyRaw = $response->getBody();
            $responseBody = json_decode($responseBodyRaw, true);

            log_message('debug', "Delete Discussion Response - Status: {$statusCode}");

            if ($statusCode == 200) {
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Diskusi berhasil dihapus'
                    ]);
                }
                session()->setFlashdata('success_message', 'Diskusi berhasil dihapus');
                return redirect()->back();
            } else {
                $errorMsg = 'Gagal menghapus diskusi';
                if (isset($responseBody['error']['message'])) {
                    $errorMsg = $responseBody['error']['message'];
                } elseif (isset($responseBody['message'])) {
                    $errorMsg = $responseBody['message'];
                }
                
                log_message('error', "Delete Discussion Failed - Status: {$statusCode}, Message: {$errorMsg}");
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $errorMsg
                    ]);
                }
                session()->setFlashdata('error', $errorMsg);
                return redirect()->back();
            }
        } catch (\Exception $e) {
            $errorMsg = 'Gagal terhubung ke API: ' . $e->getMessage();
            log_message('error', 'Delete Discussion Exception: ' . $e->getMessage());
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMsg
                ]);
            }
            session()->setFlashdata('error', $errorMsg);
            return redirect()->back();
        }
    }

    /**
     * FUNGSI: Get Note Detail
     * Method: GET
     * Endpoint API: GET /notes/{id}
     */
    public function getNoteDetail($forum_id, $note_id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $userToken = session()->get('userToken');
        
        if (!$userToken) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User token tidak ditemukan.'
            ]);
        }

        try {
            $client = \Config\Services::curlrequest();
            $response = $client->request('GET', $this->apiBaseUrl . "/notes/{$note_id}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken,
                    'Accept' => 'application/json'
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            if ($response->getStatusCode() === 200) {
                $responseBody = json_decode($response->getBody(), true);
                $noteData = $responseBody['data'] ?? [];
                
                // Get author name
                $authorName = 'Unknown';
                $userId = $noteData['user_id'] ?? null;
                if ($userId) {
                    try {
                        $userResponse = $client->request('GET', $this->apiBaseUrl . '/users/' . $userId, [
                            'headers' => [
                                'Authorization' => 'Bearer ' . $userToken,
                                'Accept' => 'application/json'
                            ],
                            'http_errors' => false,
                            'timeout' => 3
                        ]);
                        
                        if ($userResponse->getStatusCode() === 200) {
                            $userBody = json_decode($userResponse->getBody(), true);
                            $userData = $userBody['data'] ?? [];
                            $authorName = $userData['nama'] ?? $userData['name'] ?? 'Unknown';
                        }
                    } catch (\Exception $e) {
                        log_message('warning', 'Failed to fetch user name for note: ' . $e->getMessage());
                    }
                }
                
                $noteData['author_name'] = $authorName;
                
                return $this->response->setJSON([
                    'success' => true,
                    'data' => $noteData
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal memuat detail catatan'
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * FUNGSI: Create/Update Note
     * Method: POST (with method override for update)
     * Endpoint API: POST /forums/{id}/notes or PATCH /notes/{id}
     */
    public function saveNote($forum_id, $note_id = null)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $userToken = session()->get('userToken');
        
        if (!$userToken) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User token tidak ditemukan.'
            ]);
        }

        try {
            $data = $this->request->getJSON(true) ?? $this->request->getPost();
            $method = $this->request->getHeaderLine('X-HTTP-Method-Override') ?? 'POST';
            
            $client = \Config\Services::curlrequest();
            
            if ($note_id && $method === 'PATCH') {
                // Update existing note
                $response = $client->request('PATCH', $this->apiBaseUrl . "/notes/{$note_id}", [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $userToken,
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json'
                    ],
                    'json' => $data,
                    'http_errors' => false,
                    'timeout' => 10
                ]);
            } else {
                // Create new note
                $response = $client->request('POST', $this->apiBaseUrl . "/forums/{$forum_id}/notes", [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $userToken,
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json'
                    ],
                    'json' => $data,
                    'http_errors' => false,
                    'timeout' => 10
                ]);
            }

            $statusCode = $response->getStatusCode();
            $responseBody = json_decode($response->getBody(), true);

            log_message('debug', 'Save Note Response - Status: ' . $statusCode . ' | Body: ' . json_encode($responseBody));

            if ($statusCode == 200 || $statusCode == 201) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $note_id ? 'Catatan berhasil diperbarui' : 'Catatan berhasil dibuat',
                    'data' => $responseBody['data'] ?? $responseBody
                ]);
            } else {
                $errorMessage = $responseBody['message'] ?? ($responseBody['error'] ?? ($note_id ? 'Gagal memperbarui catatan' : 'Gagal membuat catatan'));
                if (is_array($errorMessage)) {
                    $errorMessage = implode(', ', $errorMessage);
                }
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $errorMessage
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Save Note Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * FUNGSI: Delete Media
     * Method: DELETE
     * Endpoint API: DELETE /media/{id}
     */
    public function deleteMedia($forum_id, $media_id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $userToken = session()->get('userToken');
        
        if (!$userToken) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User token tidak ditemukan.'
            ]);
        }

        try {
            $client = \Config\Services::curlrequest();
            $response = $client->request('DELETE', $this->apiBaseUrl . "/media/{$media_id}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken,
                    'Accept' => 'application/json'
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = json_decode($response->getBody(), true);

            if ($statusCode == 200) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Media berhasil dihapus',
                    'data' => $responseBody['data'] ?? []
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $responseBody['message'] ?? 'Gagal menghapus media'
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * FUNGSI: Delete Note
     * Method: DELETE
     * Endpoint API: DELETE /notes/{id}
     */
    public function deleteNote($forum_id, $note_id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $userToken = session()->get('userToken');
        
        if (!$userToken) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User token tidak ditemukan.'
            ]);
        }

        try {
            $client = \Config\Services::curlrequest();
            $response = $client->request('DELETE', $this->apiBaseUrl . "/notes/{$note_id}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $userToken,
                    'Accept' => 'application/json'
                ],
                'http_errors' => false,
                'timeout' => 10
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = json_decode($response->getBody(), true);

            if ($statusCode == 200) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Catatan berhasil dihapus',
                    'data' => $responseBody['data'] ?? []
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $responseBody['message'] ?? 'Gagal menghapus catatan'
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }
}
