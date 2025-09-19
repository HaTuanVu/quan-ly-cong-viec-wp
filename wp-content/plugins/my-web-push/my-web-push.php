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

// ===== 1. KHI KÍCH HOẠT PLUGIN: TẠO BẢNG SUBSCRIPTION ===== //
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

// ===== 2. KHI HỦY KÍCH HOẠT: (TUỲ CHỌN) XOÁ BẢNG ===== //
// register_deactivation_hook( __FILE__, 'my_web_push_plugin_deactivate' );
// function my_web_push_plugin_deactivate() {
//     global $wpdb;
//     $table_name = $wpdb->prefix . 'push_subscriptions';
//     $wpdb->query("DROP TABLE IF EXISTS $table_name");
// }

// ===== 3. REWRITE ĐỂ LOAD service-worker.js ===== //
add_action( 'init', 'my_web_push_rewrite_sw' );
function my_web_push_rewrite_sw() {
    add_rewrite_rule( '^service-worker\.js$', 'index.php?my_web_push_sw=1', 'top' );
}

add_filter( 'query_vars', function( $query_vars ) {
    $query_vars[] = 'my_web_push_sw';
    return $query_vars;
});

add_action( 'template_redirect', 'my_web_push_serve_sw' );
function my_web_push_serve_sw() {
    if ( get_query_var('my_web_push_sw') ) {
        header( 'Content-Type: application/javascript' );
        // Đọc file service-worker.js từ plugin
        readfile( plugin_dir_path( __FILE__ ) . 'service-worker.js' );
        exit;
    }
}

// ===== 4. THÊM SCRIPT ĐỂ ĐĂNG KÝ PUSH Ở FRONT-END ===== //
add_action( 'wp_enqueue_scripts', 'my_web_push_enqueue_scripts' );
function my_web_push_enqueue_scripts() {
    // Thay publicKey bằng key bạn vừa tạo (cần ở dạng base64/chuỗi)
    // LƯU Ý: Nếu bạn cần chuyển đổi sang Uint8Array, có thể phải code JS chuyển đổi.
    // Ở đây demo truyền trực tiếp publicKey dưới dạng chuỗi.
    $public_key = 'BHFUop18vYzIZRokRnNMCCk1CXujGTladsHKOIX_y6CMiZzoKohb-r7kHoaDLtOkeYUZjSX7lrMgX6LMbrhGeDM';
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', async () => {
      if ('serviceWorker' in navigator && 'PushManager' in window) {
        try {
          // Đăng ký Service Worker
          const reg = await navigator.serviceWorker.register('/service-worker.js');

          // Yêu cầu quyền Notification (nếu chưa cho)
          let permission = Notification.permission;
          if (permission !== 'granted') {
            permission = await Notification.requestPermission();
          }

          if (permission === 'granted') {
            // Thông thường applicationServerKey cần Uint8Array, 
            // nhưng nếu browser chấp nhận base64-chuỗi thì có thể thử trực tiếp.
            // Tối ưu hơn nên convert sang Uint8Array.
            const subscribeOptions = {
              userVisibleOnly: true,
              applicationServerKey: "<?php echo $public_key; ?>"
            };

            const subscription = await reg.pushManager.subscribe(subscribeOptions);

            // Gửi subscription lên server (AJAX)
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

// ===== 5. AJAX LƯU SUBSCRIPTION VÀO DB ===== //
add_action( 'wp_ajax_save_push_subscription', 'my_web_push_save_subscription' );
add_action( 'wp_ajax_nopriv_save_push_subscription', 'my_web_push_save_subscription' );
function my_web_push_save_subscription() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'push_subscriptions';
    $user_id    = get_current_user_id(); // 0 nếu chưa đăng nhập

    $raw_data = file_get_contents('php://input');
    $data = json_decode($raw_data, true);

    if ( empty($data['subscription']) ) {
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
        // Update
        $wpdb->update(
            $table_name,
            [ 'user_id' => $user_id, 'p256dh' => $p256dh, 'auth' => $auth ],
            [ 'id' => $row->id ]
        );
    } else {
        // Insert mới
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

// ===== 6. HÀM GỬI PUSH TỪ SERVER (GỌI KHI CẦN) ===== //
/**
 * Khi cần gửi thông báo (ví dụ cron job, hoặc ngay khi user thêm task...),
 * bạn gọi hàm này, truyền $user_id, $title, $message.
 * 
 * - Bắt buộc site phải chạy HTTPS để push hoạt động trên hầu hết trình duyệt.
 * - Dưới đây dùng cặp VAPID bạn đã tạo.
 */
function my_web_push_send_notification( $user_id, $title, $message ) {
    // Yêu cầu autoload (nếu chưa require ở chỗ khác)
    require_once plugin_dir_path( __FILE__ ) . 'vendor/autoload.php';

    use Minishlink\WebPush\WebPush;
    use Minishlink\WebPush\Subscription;

    global $wpdb;
    $table_name = $wpdb->prefix . 'push_subscriptions';

    $subscriptions = $wpdb->get_results( $wpdb->prepare(
        "SELECT * FROM $table_name WHERE user_id = %d", $user_id
    ) );

    if ( empty( $subscriptions ) ) {
        return; // Không có subscription để gửi
    }

    // === Khóa VAPID của bạn (đã lấy được) ===
    $auth = [
      'VAPID' => [
        'subject' => 'mailto:your_email@example.com',
        'publicKey' => 'BHFUop18vYzIZRokRnNMCCk1CXujGTladsHKOIX_y6CMiZzoKohb-r7kHoaDLtOkeYUZjSX7lrMgX6LMbrhGeDM', // Public key
        'privateKey' => 'HtviRuAYjzbUrjxv16c1smG5pm6Ocvs6gvg2UPNyi_8', // Private key
      ],
    ];

    $webPush = new WebPush($auth);

    // Tạo payload JSON
    $payload = json_encode([
        'title' => $title,
        'body'  => $message,
        'icon'  => 'https://www.example.com/icon.png', // thay icon nếu muốn
    ]);

    // Gửi cho từng subscription
    foreach ( $subscriptions as $sub ) {
        $subscription = Subscription::create([
            'endpoint' => $sub->endpoint,
            'publicKey' => $sub->p256dh,
            'authToken' => $sub->auth,
            // 'contentEncoding' => 'aes128gcm' hoặc 'aesgcm'
        ]);

        $webPush->sendOneNotification($subscription, $payload);
    }

    // Xử lý kết quả
    foreach ( $webPush->flush() as $report ) {
        $endpoint = $report->getRequest()->getUri()->__toString();
        if ( $report->isSuccess() ) {
            // Gửi thành công
            // error_log("[PUSH] Gửi thành công: $endpoint");
        } else {
            // Gửi thất bại, có thể là 404/410 => Subscription invalid => Xoá
            // error_log("[PUSH] Lỗi gửi: $endpoint, lý do: " . $report->getReason());
        }
    }
}
