<?php

namespace Config;

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

$routes = Services::routes();

// ... (Pengaturan default lainnya)

// Basic routes for Auth + Forum
$routes->get('/', 'Auth::login', ['as' => 'login']);
$routes->get('login', 'Auth::login', ['as' => 'login']);
$routes->post('process-login', 'Auth::processLogin', ['as' => 'process_login']);
$routes->get('logout', 'Auth::logout', ['as' => 'logout']);

// Forum listing 
$routes->get('forum', 'Forum::list', ['as' => 'forum']);
$routes->get('forum/list', 'Forum::list', ['as' => 'forum_list']);

// **Rute Baru untuk Aksi Forum**
// Untuk modal Buat Forum
$routes->post('forum/create', 'Forum::createForum', ['as' => 'forum_create']); 
// Untuk modal Gabung dengan Kode
$routes->post('forum/join/code', 'Forum::joinForum', ['as' => 'forum_join_code']); 
// Untuk gabung langsung forum (dari tombol di list)
$routes->post('forum/join/(:num)', 'Forum::joinForumPublic/$1', ['as' => 'forum_join_public']);
// Untuk detail forum
$routes->get('forum/(:num)', 'Forum::detail/$1', ['as' => 'forum_detail']);
// Untuk edit dan delete forum
$routes->post('forum/(:num)/edit', 'Forum::editForum/$1', ['as' => 'forum_edit']);
$routes->delete('forum/(:num)', 'Forum::deleteForum/$1', ['as' => 'forum_delete']);
// Untuk leave forum
$routes->post('forum/(:num)/leave', 'Forum::leaveForum/$1', ['as' => 'forum_leave']);
// Untuk get members
$routes->get('forum/(:num)/members', 'Forum::getForumMembers/$1', ['as' => 'forum_get_members']);
// Untuk media gallery
$routes->get('forum/(:num)/media-notes', 'Forum::mediaNotes/$1', ['as' => 'forum_media_notes']);
$routes->post('forum/(:num)/media/upload', 'Forum::uploadMedia/$1', ['as' => 'forum_upload_media']);
$routes->get('forum/(:num)/media/(:num)', 'Forum::getMediaDetail/$1/$2', ['as' => 'forum_media_detail']);
$routes->delete('forum/(:num)/media/(:num)', 'Forum::deleteMedia/$1/$2', ['as' => 'forum_delete_media']);
// Untuk notes management
$routes->get('forum/(:num)/notes/(:num)', 'Forum::getNoteDetail/$1/$2', ['as' => 'forum_note_detail']);
$routes->post('forum/(:num)/notes', 'Forum::saveNote/$1', ['as' => 'forum_create_note']);
$routes->post('forum/(:num)/notes/(:num)', 'Forum::saveNote/$1/$2', ['as' => 'forum_update_note']);
$routes->delete('forum/(:num)/notes/(:num)', 'Forum::deleteNote/$1/$2', ['as' => 'forum_delete_note']);
// Untuk create topic di forum
$routes->post('forum/(:num)/topic', 'Forum::createTopic/$1', ['as' => 'forum_create_topic']);
// Untuk task management
// Route untuk status harus didefinisikan SEBELUM route task/(:num) yang lebih umum
$routes->patch('forum/(:num)/task/(:num)/status', 'Forum::updateTaskStatus/$1/$2', ['as' => 'forum_update_task_status']);
$routes->post('forum/(:num)/task/(:num)/status', 'Forum::updateTaskStatus/$1/$2', ['as' => 'forum_update_task_status_post']);
$routes->post('forum/(:num)/task', 'Forum::createTask/$1', ['as' => 'forum_create_task']);
$routes->post('forum/(:num)/task/(:num)', 'Forum::updateTask/$1/$2', ['as' => 'forum_update_task']);
$routes->patch('forum/(:num)/task/(:num)', 'Forum::updateTask/$1/$2', ['as' => 'forum_update_task']);
$routes->delete('forum/(:num)/task/(:num)', 'Forum::deleteTask/$1/$2', ['as' => 'forum_delete_task']);
// Untuk discussion messages
$routes->post('forum/(:num)/discussion', 'Forum::sendDiscussionMessage/$1', ['as' => 'forum_send_discussion']);
$routes->get('forum/(:num)/discussion', 'Forum::getDiscussionMessages/$1', ['as' => 'forum_get_discussion']);
// Untuk reply, update, dan delete discussion
$routes->post('discussion/(:num)/reply', 'Forum::replyDiscussion/$1', ['as' => 'discussion_reply']);
$routes->post('discussion/(:num)', 'Forum::updateDiscussion/$1', ['as' => 'discussion_update']);
$routes->patch('discussion/(:num)', 'Forum::updateDiscussion/$1', ['as' => 'discussion_update']);
$routes->delete('discussion/(:num)', 'Forum::deleteDiscussion/$1', ['as' => 'discussion_delete']);