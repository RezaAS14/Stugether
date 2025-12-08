<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class Auth extends Controller
{
    // URL dasar API Stugether Anda
    private $apiBaseUrl = 'http://localhost:8081'; 

    /**
     * @var \CodeIgniter\HTTP\IncomingRequest
     */
    protected $request;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * Menampilkan halaman login.
     * View: app/Views/login.php
     */
    public function login()
    {
        // Jika sudah login, redirect ke forum
        if (session()->get('isLoggedIn')) {
            return redirect()->to(url_to('forum_list')); 
        }

        $data = [
            'error' => session()->getFlashdata('error'),
            'success' => session()->getFlashdata('success')
        ];
        return view('login', $data); 
    }

    /**
     * Memproses permintaan login dan memanggil Stugether API.
     */
    public function processLogin()
    {
        // 1. Validasi Input lokal (format data)
        $rules = [
            'email'     => 'required|valid_email',
            'password' => 'required'
        ];

        if (!$this->validate($rules)) {
            session()->setFlashdata('error', 'Semua field harus diisi dengan format email yang benar.');
            return redirect()->back()->withInput();
        }

        $email = $this->request->getPost('email');
        $password = $this->request->getPost('password');
        
        $client = \Config\Services::curlrequest();
        try {
            $response = $client->request('POST', $this->apiBaseUrl . '/auth/login', [
                'headers' => [
                    'Content-Type' => 'application/json'
                ],
                'json' => [
                    'email' => $email,
                    'password' => $password
                ],
                'http_errors' => false,
                'timeout' => 5
            ]);
        } catch (\Exception $e) {
            // Fallback: jika API tidak bisa dihubungi, izinkan login mode offline (tanpa MySQL), langsung ke forum
            $token = 'API_TOKEN_OFFLINE';
            session()->set('isLoggedIn', true);
            session()->set('userToken', $token);
            session()->set('userName', 'Pengguna');
            session()->setFlashdata('success', 'Login offline: API tidak dapat dihubungi.');
            return redirect()->to(url_to('forum_list'));
        }

        $statusCode = $response->getStatusCode();
        $responseBody = json_decode($response->getBody(), true);

        if ($statusCode === 200) {
            $token = $responseBody['data']['token'] ?? 'API_TOKEN_DUMMY'; 
            
            // Set data sesi (BERBASIS TOKEN API)
            session()->set('isLoggedIn', true);
            session()->set('userToken', $token);
            
            $userName = 'Pengguna'; // Default name

            // Panggil API /auth/me untuk mendapatkan data pengguna
            $userId = null;
            $userEmail = $email; // Gunakan email dari form login sebagai fallback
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
                    
                    // Ambil nama pengguna
                    $userName = $userData['name'] ?? $userData['nama'] ?? $userName;
                    
                    // Ambil user ID
                    $userId = $userData['id'] ?? $userData['user_id'] ?? $userData['userId'] ?? null;
                    
                    // Ambil email pengguna
                    $userEmail = $userData['email'] ?? $email;
                    
                    log_message('debug', 'Auth::processLogin() - User data from /auth/me: ID=' . ($userId ?? 'NULL') . ' | Email=' . $userEmail . ' | Name=' . $userName);
                }
            } catch (\Exception $e) {
                // Log error fetch user info, tapi biarkan login berhasil
                log_message('error', 'Gagal fetch user info setelah login: ' . $e->getMessage());
            }

            // Simpan data pengguna ke sesi
            session()->set('userName', $userName);
            if ($userId) {
                session()->set('userId', $userId);
            }
            session()->set('userEmail', $userEmail);
            session()->setFlashdata('welcome_alert', true); // Flag untuk menampilkan alert di View
            
            log_message('debug', 'Auth::processLogin() - Session saved: userId=' . ($userId ?? 'NULL') . ' | userEmail=' . $userEmail . ' | userName=' . $userName);

            return redirect()->to(url_to('forum_list'))->with('success', 'Login Berhasil! Selamat datang.');
            
        } elseif ($statusCode === 401) {
            $message = $responseBody['message'] ?? 'Email atau password salah.';
            session()->setFlashdata('error', $message);
            return redirect()->back()->withInput();
        } else {
            // Fallback: jika API mengembalikan error (mis. karena DB MySQLi gagal), izinkan login offline
            $token = 'API_TOKEN_OFFLINE';
            session()->set('isLoggedIn', true);
            session()->set('userToken', $token);
            session()->set('userName', 'Pengguna');
            session()->setFlashdata('success', 'Login offline: menggunakan token lokal karena API error (' . $statusCode . ').');
            return redirect()->to(url_to('forum_list'));
        }
    }

    /**
     * Logout pengguna.
     */
    public function logout()
    {
        // Hapus semua data sesi otentikasi
        session()->remove(['isLoggedIn', 'userToken', 'userName', 'userId', 'userEmail']); 
        session()->setFlashdata('success', 'Anda telah berhasil logout.');
        
        return redirect()->to(url_to('login'));
    }
}