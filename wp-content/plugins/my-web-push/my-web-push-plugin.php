<?php
/**
 * Plugin Name: My Web Push Plugin
 * Description: Ví dụ minimal plugin triển khai Web Push Notification.
 * Version: 1.0
 * Author: Your Name
 * Text Domain: my-web-push
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Chặn truy cập trực tiếp
}

// ===== 1. KHAI BÁO HÀM KHI KÍCH HOẠT/ HỦY KÍCH HOẠT PLUGIN ===== //
register_activation_hook( __FILE__, 'my_web_push_plugin_activate' );
function my_web_push_plugin_activate() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'push_subscriptions';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        endpoint text NOT NULL,
        p256dh text NOT NULL,
        auth text NOT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
}

register_deactivation_hook( __FILE__, 'my_web_push_plugin_deactivate' );
function my_web_push_plugin_deactivate() {
    // Tuỳ chọn: xóa bảng nếu muốn
    // global $wpdb;
    // $table_name = $wpdb->prefix . 'push_subscriptions';
    // $wpdb->query("DROP TABLE IF EXISTS $table_name");
}

// ===== 2. THÊM SERVICE WORKER VÀO TRÌNH DUYỆT ===== //
/**
 * Đăng ký file service-worker.js ở đường dẫn có thể truy cập được.
 * Có nhiều cách, ở đây demo sử dụng rewrite rule để phục vụ file gốc trong plugin.
 */

// Thêm rewrite rule để serve service-worker.js
add_action( 'init', 'my_web_push_rewrite_sw' );
function my_web_push_rewrite_sw() {
    add_rewrite_rule( '^service-worker\.js$', 'index.php?my_web_push_sw=1', 'top' );
}

// Thêm query var
add_filter( 'query_vars', function( $query_vars ) {
    $query_vars[] = 'my_web_push_sw';
    return $query_vars;
});

// Bắt request service-worker.js
add_action( 'template_redirect', 'my_web_push_serve_sw' );
function my_web_push_serve_sw() {
    if ( get_query_var('my_web_push_sw') ) {
        // Gửi file service-worker.js với header content-type javascript
        header( 'Content-Type: application/javascript' );
        readfile( plugin_dir_path( __FILE__ ) . 'service-worker.js' );
        exit;
    }
}

// ===== 3. ENQUEUE SCRIPT Ở FRONT-END ĐỂ ĐĂNG KÝ PUSH ===== //
add_action( 'wp_enqueue_scripts', 'my_web_push_enqueue_scripts' );
function my_web_push_enqueue_scripts() {
    // Tạo file JS để đăng ký push (có thể inline hay tách ra)
    // Ở đây demo inline script
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', async () => {
      if ('serviceWorker' in navigator && 'PushManager' in window) {
        try {
          // Đăng ký Service Worker
          const reg = await navigator.serviceWorker.register('/service-worker.js');

          // Kiểm tra quyền
          let permission = Notification.permission;
          if (permission !== 'granted') {
            permission = await Notification.requestPermission();
          }

          if (permission === 'granted') {
            // Lấy subscription
            const subscribeOptions = {
              userVisibleOnly: true,
              applicationServerKey: '<YOUR_PUBLIC_VAPID_KEY_IN_BASE64>'
            };

            const subscription = await reg.pushManager.subscribe(subscribeOptions);

            // Gửi subscription lên server
            await fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({
                action: 'save_push_subscription',
                subscription: subscription
              })
            });
          }
        } catch (err) {
          console.error('Đăng ký Service Worker / Push thất bại', err);
        }
      } else {
        console.warn('Trình duyệt không hỗ trợ Service Worker/Push.');
      }
    });
    </script>
    <?php
}

// ===== 4. XỬ LÝ AJAX LƯU SUBSCRIPTION ===== //
add_action( 'wp_ajax_save_push_subscription', 'my_web_push_save_subscription' );
add_action( 'wp_ajax_nopriv_save_push_subscription', 'my_web_push_save_subscription' );
function my_web_push_save_subscription() {
    if ( !isset( $_POST ) ) {
        wp_die('No POST data');
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'push_subscriptions';
    $user_id    = get_current_user_id(); // hoặc 0 nếu user chưa đăng nhập

    // Lấy JSON post
    $raw_data = file_get_contents('php://input');
    $data = json_decode($raw_data, true);

    if ( empty( $data['subscription'] ) ) {
        wp_die('No subscription found');
    }

    $sub = $data['subscription'];
    $endpoint = isset($sub['endpoint']) ? $sub['endpoint'] : '';
    $p256dh   = isset($sub['keys']['p256dh']) ? $sub['keys']['p256dh'] : '';
    $auth     = isset($sub['keys']['auth']) ? $sub['keys']['auth'] : '';

    // Kiểm tra subscription đã tồn tại chưa
    $row = $wpdb->get_row( $wpdb->prepare(
        "SELECT * FROM $table_name WHERE endpoint = %s LIMIT 1",
        $endpoint
    ) );

    if ( $row ) {
        // Nếu đã có, cập nhật lại
        $wpdb->update(
            $table_name,
            [ 'user_id' => $user_id, 'p256dh' => $p256dh, 'auth' => $auth ],
            [ 'id' => $row->id ]
        );
    } else {
        // Nếu chưa có thì thêm mới
        $wpdb->insert(
            $table_name,
            [
                'user_id'  => $user_id,
                'endpoint' => $endpoint,
                'p256dh'   => $p256dh,
                'auth'     => $auth,
            ]
        );
    }

    wp_die('ok');
}

// ===== 5. HÀM GỬI PUSH TỪ SERVER ===== //
/**
 * Dưới đây là ví dụ hàm gửi push tới tất cả subscription của 1 user nhất định.
 * Bạn có thể tuỳ biến logic này, ví dụ: khi đến giờ task, gọi hàm này để push.
 * Cần cài gói Minishlink/WebPush qua Composer hoặc cách khác, rồi require vào.
 */
function my_web_push_send_notification( $user_id, $title, $message ) {
    // require_once plugin_dir_path( __FILE__ ) . 'vendor/autoload.php'; // nếu có
    
    // use Minishlink\WebPush\WebPush;
    // use Minishlink\WebPush\Subscription;

    global $wpdb;
    $table_name = $wpdb->prefix . 'push_subscriptions';
    $subscriptions = $wpdb->get_results( $wpdb->prepare(
        "SELECT * FROM $table_name WHERE user_id = %d", $user_id
    ) );

    if ( empty( $subscriptions ) ) {
        return; // Không có subscription
    }

    $auth = [
      'VAPID' => [
        'subject' => 'mailto:your_email@example.com',
        'publicKey' => '<YOUR_PUBLIC_VAPID_KEY>',
        'privateKey' => '<YOUR_PRIVATE_VAPID_KEY>',
      ],
    ];

    $webPush = new WebPush($auth);

    // Dữ liệu bạn muốn push
    $payload = json_encode([
        'title' => $title,
        'body'  => $message,
        'icon'  => 'https://www.example.com/icon.png'
    ]);

    foreach ( $subscriptions as $sub ) {
        $subscription = Subscription::create([
            'endpoint' => $sub->endpoint,
            'publicKey' => $sub->p256dh,
            'authToken' => $sub->auth,
            // 'contentEncoding' => 'aesgcm' hoặc 'aes128gcm' (tùy browser)
        ]);
        $webPush->sendOneNotification($subscription, $payload);
    }

    // Xử lý kết quả
    foreach ( $webPush->flush() as $report ) {
        $endpoint = $report->getRequest()->getUri()->__toString();
        if ( $report->isSuccess() ) {
            // Thành công
            // error_log("Gửi thành công: $endpoint");
        } else {
            // Lỗi (VD 404, 410 => subscription invalid => xoá)
            // error_log("Gửi lỗi: $endpoint, lý do: " . $report->getReason());
        }
    }
}
