<?php
/*
Plugin Name: WP Firebase Notification
Description: Plugin tích hợp Firebase Cloud Messaging để nhận token từ client và gửi thông báo cho người dùng bằng Firebase Admin SDK.
Version: 1.1
Author: Tên bạn
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Sử dụng autoload của Composer (đảm bảo bạn đã chạy "composer install" trong thư mục plugin)
require_once __DIR__ . '/vendor/autoload.php';

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

// Enqueue các script cho client (Firebase CDN và file JS của plugin)
function wp_firebase_notification_enqueue_scripts() {
    $plugin_url = plugin_dir_url( __FILE__ );
    
    // Sử dụng Firebase phiên bản 8 (không dùng cú pháp module)
    wp_enqueue_script( 'firebase-app', 'https://www.gstatic.com/firebasejs/8.6.1/firebase-app.js', array(), null, true );
    wp_enqueue_script( 'firebase-messaging', 'https://www.gstatic.com/firebasejs/8.6.1/firebase-messaging.js', array('firebase-app'), null, true );
    
    // Enqueue file script của plugin
    wp_enqueue_script( 'wp-firebase-notification', $plugin_url . 'notification.js', array('firebase-app', 'firebase-messaging'), null, true );
}
add_action( 'wp_enqueue_scripts', 'wp_firebase_notification_enqueue_scripts' );

/**
 * Hàm ví dụ lưu token nhận được từ client.
 * Bạn nên tạo endpoint AJAX để nhận token và lưu vào DB.
 */
function save_fcm_token( $token ) {
    // Ví dụ: Lưu token vào options (không khuyến nghị cho production)
    $tokens = get_option( 'wp_firebase_tokens', array() );
    if ( ! in_array( $token, $tokens ) ) {
        $tokens[] = $token;
        update_option( 'wp_firebase_tokens', $tokens );
    }
}

// Hàm lấy danh sách token đã lưu
function get_all_fcm_tokens() {
    return get_option( 'wp_firebase_tokens', array() );
}

/**
 * Hàm gửi thông báo đến tất cả các token đã lưu, sử dụng Firebase Admin SDK.
 *
 * @param string $message_text Nội dung thông báo.
 */
function wp_send_push_notification( $message_text ) {
    // Đường dẫn đến file service account JSON (đã tải về từ Firebase Console)
    $serviceAccountPath = __DIR__ . '/service-account.json';
    if ( ! file_exists( $serviceAccountPath ) ) {
        error_log('Firebase service account file not found.');
        return;
    }

    // Khởi tạo Firebase Admin SDK với thông tin xác thực
    $factory = (new Factory)
        ->withServiceAccount($serviceAccountPath);
        // ->withDatabaseUri('https://your-project-id.firebaseio.com'); // Nếu cần thiết

    $messaging = $factory->createMessaging();

    // Lấy danh sách token từ cơ sở dữ liệu
    $tokens = get_all_fcm_tokens();
    if ( empty( $tokens ) ) {
        error_log('No tokens found.');
        return;
    }

    // Tạo thông báo
    $notification = Notification::create('Xin chào!', $message_text);
    $message = CloudMessage::new()->withNotification($notification);

    try {
        $report = $messaging->sendMulticast($message, $tokens);
        error_log( $report->successes()->count() . ' notifications sent successfully.' );
        if ($report->failures()->count() > 0) {
            // Log các token thất bại
            foreach ($report->failures()->getItems() as $failure) {
                error_log('Failure: ' . $failure->error()->getMessage());
            }
        }
    } catch (Exception $e) {
        error_log('Error sending notification: ' . $e->getMessage());
    }
}

/**
 * Ví dụ hook để gửi thông báo khi admin kích hoạt hành động (chỉ dùng thử).
 * Bạn có thể gọi wp_send_push_notification() theo điều kiện cụ thể.
 */
function wp_firebase_send_test_notification() {
    if ( isset( $_GET['send_fcm_test'] ) && current_user_can( 'manage_options' ) ) {
        wp_send_push_notification('Đây là thông báo thử từ Admin.');
        echo 'Notification sent. Check your logs.';
        exit;
    }
}
add_action( 'init', 'wp_firebase_send_test_notification' );
// Xử lý AJAX lưu token FCM
function ajax_save_fcm_token() {
    if ( isset( $_POST['token'] ) ) {
        $token = sanitize_text_field( wp_unslash( $_POST['token'] ) );
        save_fcm_token( $token );
        wp_send_json_success( 'Token saved.' );
    } else {
        wp_send_json_error( 'Token missing.' );
    }
}
add_action( 'wp_ajax_save_fcm_token', 'ajax_save_fcm_token' );
add_action( 'wp_ajax_nopriv_save_fcm_token', 'ajax_save_fcm_token' );
