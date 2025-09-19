<?php
/**
 * Plugin Name: Quản lý Thời Gian và Công Việc Cá Nhân
 * Description: Plugin giúp người dùng quản lý công việc cá nhân với lịch FullCalendar.
 * Version: 1.3
 * Author: Hà Tuấn Vũ
 */

if (!defined('ABSPATH')) {
    exit; // Ngăn chặn truy cập trực tiếp
}
function ttm_get_user_avatar( $user_id ) {
    // Lấy URL avatar từ user meta
    $avatar_url = get_user_meta( $user_id, 'ttm_avatar', true );
    // Nếu không có avatar custom, dùng avatar mặc định của WordPress
    if ( empty( $avatar_url ) ) {
        $avatar_url = get_avatar_url( $user_id );
    }
    return $avatar_url;
}

// Shortcode tìm kiếm công việc với AJAX
function ttm_search_tasks() {
    ob_start();

    ?>
    <!-- Form Tìm kiếm -->
    <form id="search-form" class="ttm-search-form">
        <input type="text" name="search_title" id="search_title" placeholder="Tên công việc..." />
        <select name="search_color" id="search_color">
            <option value="">Tất cả màu sắc</option>
            <option value="#3498db">Xanh Dương</option>
            <option value="#e74c3c">Đỏ</option>
            <option value="#2ecc71">Xanh Lá</option>
            <option value="#f1c40f">Vàng</option>
            <option value="#9b59b6">Tím</option>
        </select>
        <input type="date" name="search_date" id="search_date" />
        <button type="submit">Tìm kiếm</button>
    </form>

    <!-- Kết quả tìm kiếm sẽ hiển thị tại đây -->
    <div id="ttm-search-results"></div>

    <?php
    // Mã CSS
    echo '<style>
        h2.fc-toolbar-title {
    color: black;
    text-transform: capitalize;
}
    /* Bố cục kết quả tìm kiếm */
    .ttm-search-results {
    margin-top: 20px;
    display: flex
;
    flex-wrap: wrap;
    justify-content: flex-start;
    gap: 10px;
    }

    /* Phần kết quả tìm kiếm */
    .ttm-task-result {
        padding: 8px;
        border-radius: 10px;
        font-size: 16px;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        color: white;
        width: calc(32.33% - 5px); /* Mỗi hàng hiển thị 3 kết quả */
        box-sizing: border-box;
        background-color: #3498db;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s ease, box-shadow 0.3s ease;
		margin-bottom: 7px;
    }

    /* Hiệu ứng hover */
    .ttm-task-result:hover {
        transform: translateY(-5px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
    }

    /* Tên công việc */
    .ttm-task-result .title {
        font-weight: bold;
        font-size: 14px;

    }

    /* Mô tả công việc */
    .ttm-task-result .description {
        font-size: 13px;

        color: #f0f0f0;
        white-space: normal;
        overflow-wrap: break-word;
    }

    /* Thời gian và ngày tháng */
    .ttm-task-result .time-date {
        font-size: 14px;
        color: rgba(255, 255, 255, 0.8);
        margin-top: 10px;
    }

    /* Sắp xếp kết quả theo từng cột */

    .ttm-search-form input[type="date"] {
        width: 150px;
    }

    /* Nút tìm kiếm */
    .ttm-search-form button {
        background-color: #3498db;
        color: white;
        cursor: pointer;
        border: none;
        transition: background-color 0.3s ease;
		border-radius: 10px !important;
    }

    .ttm-search-form button:hover {
        background-color: #2980b9;
    }

    /* Điều chỉnh giao diện cho màn hình nhỏ */
    @media (max-width: 768px) {
        .ttm-task-result {
            width: calc(50% - 5px); /* 2 cột trên màn hình nhỏ */
        }
    }

    @media (max-width: 480px) {
        .ttm-task-result {
            width: 100%; /* 1 cột trên điện thoại */
        }
    }


    </style>';

    // Mã JavaScript
    echo '<script>
        jQuery(document).ready(function($) {
            $("#search-form").on("submit", function(e) {
                e.preventDefault();

                var searchData = {
                    action: "ttm_search_tasks_ajax",
                    search_title: $("#search_title").val(),
                    search_color: $("#search_color").val(),
                    search_date: $("#search_date").val(),
                    nonce: "' . wp_create_nonce("ttm_nonce") . '"
                };

                $.ajax({
                    url: "' . admin_url("admin-ajax.php") . '",
                    method: "GET",
                    data: searchData,
                    success: function(response) {
                        if (response.success) {
                            $("#ttm-search-results").html(response.data);
                        } else {
                            $("#ttm-search-results").html("<p>Không có công việc nào phù hợp với tiêu chí tìm kiếm.</p>");
                        }
                    },
                    error: function() {
                        $("#ttm-search-results").html("<p>Lỗi khi tìm kiếm. Vui lòng thử lại.</p>");
                    }
                });
            });
        });
    </script>';

    return ob_get_clean();
}
add_shortcode('ttm_search_tasks', 'ttm_search_tasks');

// Xử lý tìm kiếm AJAX
// Xử lý tìm kiếm AJAX
function ttm_search_tasks_ajax() {
    // Kiểm tra nonce để bảo mật
    if (!isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'ttm_nonce')) {
        wp_send_json_error(array('message' => 'Lỗi bảo mật.'));
        return;
    }

   // Lấy dữ liệu tìm kiếm từ form
    $search_title = isset($_GET['search_title']) ? sanitize_text_field($_GET['search_title']) : '';
    $search_color = isset($_GET['search_color']) ? sanitize_text_field($_GET['search_color']) : '';
    $search_date  = isset($_GET['search_date']) ? sanitize_text_field($_GET['search_date']) : '';
// Truy vấn cơ sở dữ liệu dựa trên các tham số tìm kiếm
    global $wpdb;
    $table_name = $wpdb->prefix . "ttm_tasks";
    $user_id = get_current_user_id();

    $query = "SELECT * FROM $table_name WHERE user_id = %d";
    $params = array($user_id);

    // Điều kiện tìm kiếm cho tên công việc (tìm kiếm theo từ khóa trong tên công việc)
    if ($search_title) {
        $query .= " AND title LIKE %s";  // Sửa lại để tìm kiếm theo tên công việc
        $params[] = '%' . $wpdb->esc_like($search_title) . '%';
    }

    // Điều kiện tìm kiếm cho màu sắc
    if ($search_color) {
        $query .= " AND color = %s";
        $params[] = $search_color;
    }

    // Điều kiện tìm kiếm cho ngày
    if ($search_date) {
        $query .= " AND start LIKE %s";
        $params[] = '%' . $search_date . '%';
    }

    // Thực thi truy vấn
    $results = $wpdb->get_results($wpdb->prepare($query, ...$params));

    // Hiển thị kết quả
    if ($results) {
        $output = '<div class="ttm-search-results">';
foreach ($results as $task) {
            $formatted_date = date('d/m/Y', strtotime($task->start)); // Ngày
            $formatted_time = date('g:i A', strtotime($task->start)) . ' - ' . date('g:i A', strtotime($task->end)); // Giờ
            $background_color = esc_attr($task->color);

            $output .= '<div class="ttm-task-result" style="background-color: ' . $background_color . ';">';
            $output .= '<div class="title">' . esc_html($task->title) . '</div>';
            if (!empty($task->description)) {
                $output .= '<div class="description">' . esc_html($task->description) . '</div>';
            }
            $output .= '<div class="time time-line time-container"><svg xmlns="http://www.w3.org/2000/svg" id="Capa_1" enable-background="new 0 0 347.442 347.442" height="13" width="10" viewBox="0 0 347.442 347.442" ><g><g><path d="m173.721 347.442c95.919 0 173.721-77.802 173.721-173.721s-77.802-173.721-173.721-173.721-173.721 77.802-173.721 173.721 77.802 173.721 173.721 173.721zm-12.409-272.99c0-6.825 5.584-12.409 12.409-12.409s12.409 5.584 12.409 12.409v93.313l57.39 45.912c5.336 4.281 6.204 12.098 1.923 17.434-2.42 3.04-6.018 4.653-9.679 4.653-2.73 0-5.46-.869-7.755-2.73l-62.043-49.634c-2.916-2.358-4.653-5.894-4.653-9.679v-99.269z"/></g></g></svg>' . esc_html($formatted_time) . '</div>';
            $output .= '<div class="date time-line"> ' . esc_html($formatted_date) . '</div>';
            $output .= '</div>';
        }
        $output .= '</div>';
        wp_send_json_success($output);
    } else {
        wp_send_json_error(array('message' => 'Không có công việc nào phù hợp.'));
    }

    wp_die();
}
add_action('wp_ajax_ttm_search_tasks_ajax', 'ttm_search_tasks_ajax');
add_action('wp_ajax_nopriv_ttm_search_tasks_ajax', 'ttm_search_tasks_ajax');





// Kích hoạt plugin - Tạo bảng lưu công việc
function ttm_activate() {
    global $wpdb;
    $table_name = $wpdb->prefix . "ttm_tasks";
    
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE $table_name (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id BIGINT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        start DATETIME NOT NULL,
        end DATETIME NOT NULL,
        color VARCHAR(20) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'ttm_activate');

// Nếu cần cập nhật DB (ví dụ thêm cột nếu chưa có)
function ttm_update_db() {
    global $wpdb;
    $table_name = $wpdb->prefix . "ttm_tasks";
    // Ví dụ đã có cột description, giờ thêm cột 'notified'
    $column_exists = $wpdb->get_results("SHOW COLUMNS FROM $table_name LIKE 'notified'");
    if (empty($column_exists)) {
        $wpdb->query("ALTER TABLE $table_name ADD COLUMN notified TINYINT(1) DEFAULT 0;");
    }
}
ttm_update_db();
/* 2. Thêm custom cron interval (mỗi phút) */
function ttm_add_cron_interval($schedules) {
    $schedules['ttm_interval'] = array(
        'interval' => 60, // 60 giây
        'display'  => __('Every Minute')
    );
    return $schedules;
}
add_filter('cron_schedules', 'ttm_add_cron_interval');

/* 3. Lên lịch Cron Job khi plugin chạy */
function ttm_schedule_email_notifications() {
    if (!wp_next_scheduled('ttm_cron_email_notifications')) {
        wp_schedule_event(time(), 'ttm_interval', 'ttm_cron_email_notifications');
    }
}
add_action('wp', 'ttm_schedule_email_notifications');
/* 4. Hàm gửi email thông báo */
function ttm_send_email_notifications() {
    global $wpdb;
    $table_name = $wpdb->prefix . "ttm_tasks";
    
    // Chọn các công việc chưa được thông báo và đã đến thời gian bắt đầu (bạn có thể điều chỉnh khoảng thời gian nếu cần)
    $tasks = $wpdb->get_results("SELECT * FROM $table_name WHERE notified = 0 AND start <= NOW()");
    
    if ($tasks) {
        foreach ($tasks as $task) {
            $user = get_userdata($task->user_id);
            if ($user) {
                $to = $user->user_email;
                $subject = 'Thông báo công việc: ' . $task->title;
                $message  = 'Chào ' . $user->display_name . ",\n\n";
                $message .= 'Bạn có một công việc sắp diễn ra:' . "\n";
                $message .= 'Tiêu đề: ' . $task->title . "\n";
                $message .= 'Thời gian: ' . $task->start . ' - ' . $task->end . "\n";
                $message .= 'Mô tả: ' . $task->description . "\n\n";
                $message .= 'Trân trọng,' . "\n" . get_bloginfo('name');
                
                // Gửi email thông qua wp_mail
                wp_mail($to, $subject, $message);
                
                // Cập nhật trạng thái đã thông báo
                $wpdb->update($table_name, array('notified' => 1), array('id' => $task->id));
            }
        }
    }
}
add_action('ttm_cron_email_notifications', 'ttm_send_email_notifications');

/* 5. Hủy lịch cron khi plugin bị hủy kích hoạt */
function ttm_deactivate() {
    wp_clear_scheduled_hook('ttm_cron_email_notifications');
}
register_deactivation_hook(__FILE__, 'ttm_deactivate');
// Load Scripts & Styles
function ttm_enqueue_scripts() {
    if (is_user_logged_in()) {
        // FullCalendar CSS & JS (bản 6)
        wp_enqueue_style('fullcalendar-css', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css', array(), null);

        // Script chính (Globals)
        wp_enqueue_script('fullcalendar-js', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js', array('jquery'), null, true);

        // Nếu muốn view năm (multi-month) thì enqueue plugin Premium (nếu có)
        // Bỏ nếu bạn không có/bất cần multi-month
        wp_enqueue_script('fullcalendar-multimonth', 'https://cdn.jsdelivr.net/npm/@fullcalendar/multimonth@6.1.8/index.global.min.js', array('fullcalendar-js'), null, true);

        // File CSS custom của plugin (nếu có)
        wp_enqueue_style('ttm-style', plugins_url('style.css', __FILE__));

        // File JS custom của plugin (nếu có)
        wp_enqueue_script('ttm-script', plugins_url('script.js', __FILE__), array('jquery', 'fullcalendar-js'), null, true);

        // Truyền biến AJAX
        wp_localize_script('ttm-script', 'ttm_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('ttm_nonce')
        ));
    }
}
add_action('wp_enqueue_scripts', 'ttm_enqueue_scripts');

// Shortcode Hiển thị Lịch
function ttm_display_calendar() {
    // Kiểm tra nếu chưa đăng nhập
    if (!is_user_logged_in()) {
        return do_shortcode('[login_register]');
    }
    
    // Lấy thông tin tài khoản hiện tại và URL đăng xuất
    $current_user = wp_get_current_user();
    $logout_url   = wp_logout_url(get_permalink());
    
    // Bắt đầu output
    ob_start(); ?>
    <style>
/* ============= BẠN CÓ THỂ TÙY CHỈNH CSS TẠI ĐÂY ============= */

/* Ví dụ layout hiển thị hai dòng (T.2, 17/02) và (08:00 AM => 09:00 AM) */
.time-container {
    display: flex;
    flex-direction: row;
    margin-top: 4px;
    align-items: center;
}
.date-line {
    font-size: 14px;
    font-weight: 500;
	display: none;
}
		.ttm-tooltip {
    background: rgba(0, 0, 0, 0.8);
    color: #fff;
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 12px;
    z-index: 9999;
    pointer-events: none;
    position: absolute;
}

.time-line {
    font-size: 11px;
    font-weight: normal;
	    font-style: italic;

}

/* Các CSS cũ giữ nguyên... */
a.fc-daygrid-event.fc-daygrid-block-event.fc-h-event.fc-event.fc-event-draggable.fc-event-start.fc-event-end{
    width: 97%;
    margin: 7px auto;
}
a.fc-daygrid-event.fc-daygrid-block-event.fc-h-event.fc-event.fc-event-draggable.fc-event-start.fc-event-end.fc-event-past {
    width: 94%;
    margin: 7px auto;
}
span.ttm-edit-icon svg {
    height: 8px;
    width: 8px;
    top: 3px;
    position: absolute;
    right: 3px;
}
span.ttm-edit-icon {
    position: absolute;
    bottom: -7px;
    right: -10px;
    background: white;
    border-radius: 99%;
    border: 1px solid #afafaf;
}
.ttm-delete-icon svg {
    position: absolute;
    top: -7px;
    left: -5px;
    background: white;
    border-radius: 99%;
    border: 1px solid #afafaf;
    height: 14px;
    width: 14px;
}
.ttm-edit-icon {
    color: #0073aa;
    font-size: 16px;
}
.ttm-task-time {
    white-space: normal;
    overflow-wrap: break-word;
    word-break: break-word;
}
img.ttm-delete-icon {
    background: white;
    border-radius: 99%;
    border: 1px solid #a6a6a6;
    position: absolute;
    top: -7px;
    right: -8px;
}
.ttm-delete-icon {
    color: #d54e21;
    font-size: 16px;
}

/* Modal Styles */
.ttm-modal {
    display: none;
    position: fixed;
    z-index: 999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    align-items: center;
    justify-content: center;
}
.ttm-modal-content {
    background-color: #fff;
    margin: 15% auto;
    padding: 20px;
    width: 80%;
    max-width: 480px;
    border-radius: 5px;
    height: max-content;
}
.ttm-close {
    color: #aaa;
    float: right;
    font-size: 28px;
    cursor: pointer;
	position: relative;
	    top: -6px;
    right: 0px;
}
/* Buttons */
.ttm-add-btn {
    background: #4CAF50;
    color: white;
    padding: 0px 10px;
    border: none;
    border-radius: 4px;
    margin: 0;
    font-size: 13px;
}
.ttm-save-btn {
    background: #2196F3;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
	   cursor: pointer;
    height: 24px;
    line-height: 15px;
    margin: 0;
    font-size: 13px;
}
.ttm-delete-btn {
    background: #f44336;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    height: 24px;
    line-height: 19px;
    margin: 0;
    font-size: 13px;
}
.fc-timegrid-slots tr {
    height: 40px;
}
.fc-event-main {
    font-size: 13px;
    padding: 7px 3px !important;
}
/* Inputs */
.ttm-input {
    width: 100%;
    padding: 10px;
    margin: 8px 0;
    border: 1px solid #ddd;
    border-radius: 4px;
    box-sizing: border-box;
    height: auto;
}
.ttm-task-time {
    font-size: 13px;
}
.ttm-task-description {
    font-size: 12px;
}
.fc-daygrid.fc-dayGridMonth-view.fc-view {
    overflow: overlay;
}
.fc-timegrid-event-harness.fc-timegrid-event-harness-inset {
    margin-top: 10px;
}
/* Ẩn thanh cuộn */
.fc-dayGridMonth-view .fc-scroller {
    overflow: hidden; 
}
.fc-view-harness.fc-view-harness-active {
    height: 600px !important;
}
.fc-dayGridMonth-view .fc-scroller::-webkit-scrollbar {
    display: none;
}
/* Hover Effects */
button,
.ttm-add-btn,
.ttm-save-btn,
.ttm-delete-btn,
.ttm-edit-icon,
.ttm-delete-icon,
a {
  cursor: pointer;
  transition: transform 0.1s ease, box-shadow 0.1s ease, background-color 0.2s ease;
}
button:hover,
.ttm-add-btn:hover,
.ttm-save-btn:hover,
.ttm-delete-btn:hover,
.ttm-edit-icon:hover,
.ttm-delete-icon:hover,
a:hover {

}
button:active,
.ttm-add-btn:active,
.ttm-save-btn:active,
.ttm-delete-btn:active,
.ttm-edit-icon:active,
.ttm-delete-icon:active,
a:active {
  transform: scale(0.98);
  box-shadow: none;
}
*:focus {
  outline: 2px solid #0073aa;
  outline-offset: 2px;
}
.ttm-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}
.ttm-header-right {
    display: flex;
    align-items: center;
    flex-direction: row;
}
.fc .fc-toolbar.fc-header-toolbar {
    border-bottom: none;
    padding-bottom: 0;
}
.ttm-logout-btn {
    text-decoration: none;
    color: white;
    border: none;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
    background: #ed7171;
    padding: 1px 7px;
    width: 70px;
}
.ttm-user-name {
    font-size: 16px;
    font-weight: bold;
    display: flex;
    flex-direction: column;
    margin-left: 10px;
}
		
table.fc-col-header {
    margin: 0;
}
.ttm-header-right svg {
    position: relative;
    top: 4px;
    right: 2px;
}
.ttm-delete-icon path, .ttm-edit-icon path{
    fill: #7f7e7e;
}
/* Ẩn nút chỉnh sửa và xóa mặc định, chỉ hiển thị khi hover */
.ttm-edit-icon,
.ttm-delete-icon {
    opacity: 0;
    transition: opacity 0.3s ease;
}
.fc-daygrid-event:hover .ttm-edit-icon,
.fc-daygrid-event:hover .ttm-delete-icon,
.fc-timegrid-event:hover .ttm-edit-icon,
.fc-timegrid-event:hover .ttm-delete-icon {
    opacity: 1;
}
header#header {
    display: none;
}
.absolute-footer.dark.medium-text-center.small-text-center {
    display: none;
}
		input#ttm-task-end {
    width: 47%;
}
		input#ttm-task-start {
    width: 47%;
}
		.ttm-task-times {
    display: flex
;
    align-items: center;
}
		.time-container path {
    fill: white;
}
		.time-container svg {
    position: relative;
    top: 1.2px;
			margin-right: 2px;
}
		.ttm-header-left {
    display: flex
;
}
		    /* Nút Tìm Kiếm */
button.ttm-search-btn {
    margin: 0;
}
button.ttm-search-btn:hover {
    box-shadow: none;
}
button.ttm-search-btn svg {
    position: relative;
    top: 4px;
}
    /* Modal Tìm Kiếm */
    .ttm-modal {
        display: none;
        position: fixed;
        z-index: 999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        align-items: center;
        justify-content: center;
    }


    </style>
    <!-- Modal Quản lý lịch -->
<div id="ttm-calendar-modal" class="ttm-modal">
    <div class="ttm-modal-content">
        <span class="ttm-close" onclick="closeCalendarManagementModal()">&times;</span>
        <?php echo do_shortcode('[ttm_due_and_overdue_tasks]'); ?>
    </div>
</div>
<div id="ttm-search-modal" class="ttm-modal">
    <div class="ttm-modal-content">
        <span class="ttm-close" onclick="closeCalendarManagementModals()">&times;</span>
        <h2>Tìm Kiếm Công Việc</h2>
        <?php echo do_shortcode('[ttm_search_tasks]'); ?> <!-- Hiển thị form tìm kiếm ở đây -->
    </div>
</div>
<script>
    function openCalendarManagementModal() {
        document.getElementById('ttm-calendar-modal').style.display = 'flex';
    }
    function closeCalendarManagementModal() {
        document.getElementById('ttm-calendar-modal').style.display = 'none';
    }
    // Đóng modal khi click ngoài vùng modal (nếu chưa có xử lý cho modal này)
    window.addEventListener('click', function(event) {
        var modal = document.getElementById('ttm-calendar-modal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    });
	    function openCalendarManagementModals() {
        document.getElementById('ttm-search-modal').style.display = 'flex';
    }
    function closeCalendarManagementModals() {
        document.getElementById('ttm-search-modal').style.display = 'none';
    }
    // Đóng modal khi click ngoài vùng modal (nếu chưa có xử lý cho modal này)
    window.addEventListener('click', function(event) {
        var modal = document.getElementById('ttm-search-modal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    });
</script>

    <div class="ttm-container">
            <div class="ttm-header-center">
        <h1 style="margin: 0;">
            Lịch Công Việc Và Học Tập
        </h1>
    </div>
        <!-- Header: bên trái nút thêm công việc, bên phải tên tài khoản & nút đăng xuất -->
        <div class="ttm-header">
    <div class="ttm-header-left">
        <button class="ttm-add-btn" onclick="openTaskModal()">+ Thêm Công Việc</button>
		    <button class="ttm-manage-calendar-btn" style="background: #b13442; color: #fff; border: none; border-radius: 4px; text-transform: math-auto; font-weight: 500; font-size: 16px; margin: 0 10px;" onclick="openCalendarManagementModal()">Quản lý lịch</button>
		<?php if ( current_user_can('administrator') ) : ?>
        <a href="<?php echo site_url('/quan-ly-nguoi-dung'); ?>" class="ttm-manage-users-btn" style=" padding: 7px 12px; background: #f66a42; color: #fff; text-decoration: none; border-radius: 4px;">Quản lý tài khoản</a>
		 <!-- Nút "Quản lý lịch" kích hoạt modal -->
		
    <?php endif; ?>
        <!-- Thêm nút tìm kiếm -->
        <button class="ttm-search-btn" onclick="openCalendarManagementModals()">
<svg id="Capa_1" enable-background="new 0 0 461.516 461.516" height="16" viewBox="0 0 461.516 461.516" width="16" xmlns="http://www.w3.org/2000/svg"><g><path d="m185.746 371.332c41.251.001 81.322-13.762 113.866-39.11l122.778 122.778c9.172 8.858 23.787 8.604 32.645-.568 8.641-8.947 8.641-23.131 0-32.077l-122.778-122.778c62.899-80.968 48.252-197.595-32.716-260.494s-197.594-48.252-260.493 32.716-48.252 197.595 32.716 260.494c32.597 25.323 72.704 39.06 113.982 39.039zm-98.651-284.273c54.484-54.485 142.82-54.486 197.305-.002s54.486 142.82.002 197.305-142.82 54.486-197.305.002c-.001-.001-.001-.001-.002-.002-54.484-54.087-54.805-142.101-.718-196.585.239-.24.478-.479.718-.718z"/></g></svg></button>
    </div>


    <div class="ttm-header-right">
	<?php 
			$current_user_id = get_current_user_id();
$custom_avatar   = get_user_meta( $current_user_id, 'ttm_avatar', true );

if ( ! empty( $custom_avatar ) ) {
    // Nếu tồn tại avatar custom, hiển thị ảnh
    echo '<img width="35" src="' . esc_url( $custom_avatar ) . '" alt="User Avatar">';
} else {
    // Nếu không có avatar custom, hiển thị SVG
    echo '<svg height="30" width="30" id="Capa_1" enable-background="new 0 0 189.524 189.524" viewBox="0 0 189.524 189.524" xmlns="http://www.w3.org/2000/svg">
            <g><g>
                <path clip-rule="evenodd" d="m170.94 151.134c11.678-15.753 18.584-35.256 18.584-56.372 0-52.336-42.427-94.762-94.762-94.762-52.336 0-94.762 42.426-94.762 94.762 0 52.335 42.426 94.762 94.762 94.762 27.458 0 52.188-11.678 69.496-30.339 2.37-2.557 4.602-5.244 6.682-8.051zm-5.254-8.991c9.071-13.552 14.361-29.849 14.361-47.381 0-47.102-38.183-85.286-85.286-85.286-47.101 0-85.285 38.184-85.285 85.286 0 17.533 5.29 33.829 14.362 47.381 11.445-17.098 28.909-29.827 49.361-35.155-9.875-6.843-16.342-18.255-16.342-31.179 0-20.934 16.971-37.905 37.905-37.905s37.905 16.971 37.905 37.905c0 12.923-6.468 24.336-16.342 31.178 20.451 5.329 37.916 18.057 49.361 35.156zm-6.104 8.047c-13.299-21.869-37.353-36.476-64.819-36.476-27.467 0-51.522 14.607-64.821 36.477 15.642 18.275 38.878 29.857 64.82 29.857s49.178-11.583 64.82-29.858zm-64.82-45.952c15.701 0 28.429-12.727 28.429-28.429 0-15.701-12.727-28.429-28.429-28.429s-28.429 12.729-28.429 28.43 12.728 28.428 28.429 28.428z" fill-rule="evenodd"/>
            </g></g>
        </svg>';
}

			?>
<span class="ttm-user-name">
    <a href="<?php echo site_url('quan-ly-tai-khoan'); ?>">
        <?php echo esc_html($current_user->display_name); ?>
    </a>
    <a href="<?php echo esc_url($logout_url); ?>" class="ttm-logout-btn">Đăng xuất</a>
</span>

    </div>
</div>

<script>

</script>

        
        <div id="ttm-calendar"></div>
    </div>
    
    <!-- Modal Thêm/Sửa/Xóa -->
    <div id="ttm-task-modal" class="ttm-modal">
        <div class="ttm-modal-content">
            <span class="ttm-close" onclick="closeTaskModal()">&times;</span>
            <h2 id="ttm-modal-title">Thêm Công Việc</h2>
            <input type="hidden" id="ttm-task-id">
            <input type="text" id="ttm-task-title" placeholder="Tên công việc" class="ttm-input">
            <textarea id="ttm-task-description" placeholder="Mô tả công việc" class="ttm-input"></textarea>
			<div class="ttm-task-times">
				<input type="datetime-local" id="ttm-task-start" class="ttm-input">
				<svg id="Layer_2" height="14" viewBox="0 0 24 24" width="512" xmlns="http://www.w3.org/2000/svg" data-name="Layer 2"><path d="m22.707 11.293-7-7a1 1 0 0 0 -1.414 1.414l5.293 5.293h-17.586a1 1 0 0 0 0 2h17.586l-5.293 5.293a1 1 0 1 0 1.414 1.414l7-7a1 1 0 0 0 0-1.414z"/></svg>
				<input type="datetime-local" id="ttm-task-end" class="ttm-input">
			</div>
            
            
            <select id="ttm-task-color" class="ttm-input">
                <option value="#3498db">Xanh Dương</option>
                <option value="#e74c3c">Đỏ</option>
                <option value="#2ecc71">Xanh Lá</option>
                <option value="#f1c40f">Vàng</option>
                <option value="#9b59b6">Tím</option>
            </select>
            <div class="ttm-modal-btns">
                <button class="ttm-save-btn" onclick="saveTask()">Lưu</button>
                <button class="ttm-delete-btn" onclick="deleteTask()" style="display:none;">Xóa</button>
            </div>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {

        // =========================
        // Các hàm định dạng ngày/giờ theo bố cục "T.2, 17/02" & "08:00 AM => 09:00 AM"
        // =========================
        function getVietnameseDayOfWeek(date) {
            const days = ['CN', 'T.2', 'T.3', 'T.4', 'T.5', 'T.6', 'T.7'];
            return days[date.getDay()];
        }

        function formatVietnameseDate(date) {
            let d = date.getDate();
            let m = date.getMonth() + 1;
            if (d < 10) d = '0' + d;
            if (m < 10) m = '0' + m;
            return d + '/' + m; // VD: 17/02
        }

        function formatAMPM(date) {
            let hours = date.getHours();
            let minutes = date.getMinutes();
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12;
            if (minutes < 10) minutes = '0' + minutes;
            return hours + ':' + minutes + ' ' + ampm; // VD: 08:00 AM
        }
        // =========================

        var calendarEl = document.getElementById('ttm-calendar');
        var calendar = new FullCalendar.Calendar(calendarEl, {
			
	locale: 'vi',
// 	initialDate: '2025-01-01',
    eventDisplay: 'block',
    initialView: 'dayGridMonth',  // Chế độ mặc định là tháng
    headerToolbar: {
        left: 'prev,next today',
        center: 'title',
        right: 'multiMonthYear,dayGridMonth,timeGridWeek,timeGridDay,listWeek'
    },
    views: {
     // Cấu hình view Năm (chỉ dùng được nếu có multiMonthPlugin)
                multiMonthYear: {
                    type: 'multiMonth',
                    duration: { months: 12 },
                    monthsPerRow: 3,
                    buttonText: 'Năm',
					dateAlignment: 'year'
                },
		dayGridMonth: {
		buttonText: 'Tháng'
	},
		timeGridWeek: {
		buttonText: 'Tuần'
},
		timeGridDay: {
		buttonText: 'Ngày'
	},
			listWeek: {
		buttonText: 'Danh Sách'
	}	
    },
            editable: true,
            selectable: true,
			
            allDaySlot: false,
            slotMinTime: "00:00:00",
            slotMaxTime: "23:59:00",
            
            events: function(fetchInfo, successCallback, failureCallback) {
                jQuery.ajax({
                    url: ttm_ajax.ajax_url,
                    data: {
                        action: 'ttm_get_tasks',
                        nonce: ttm_ajax.nonce
                    },
                    success: function(response) {
                        successCallback(response.data);
                    }
                });
            },
            eventClick: function(info) {
                openTaskModal(info.event);
            },
            eventDrop: function(info) {
                updateTaskDate(info.event);
            },
            eventResize: function(info) {
                updateTaskDate(info.event);
            },

            // =========================
            // Tùy biến nội dung hiển thị của sự kiện
            // =========================
           eventContent: function(arg) {
    // Tạo container tổng
    let container = document.createElement('div');
    container.style.display = 'flex';
    container.style.flexDirection = 'column';
    container.style.cursor = 'pointer';
    container.style.padding = '2px';

    // Hàng đầu: tiêu đề công việc + icon
    let nameRow = document.createElement('div');
    nameRow.style.display = 'flex';
    nameRow.style.justifyContent = 'space-between';
    nameRow.style.alignItems = 'center';

    let taskName = document.createElement('div');
    taskName.innerHTML = `<strong class="ttm-task-time">${arg.event.title}</strong>`;

    let iconContainer = document.createElement('div');

    let editIcon = document.createElement('span');
    editIcon.innerHTML = `
    <svg height="512" viewBox="0 0 24 24" width="512" xmlns="http://www.w3.org/2000/svg">
      <g id="Layer_2" data-name="Layer 2">
        <path d="m12.64 5.42-10.29 10.29a2.38 2.38 0 0 0 -.68 1.41l-.41 3.6a1.81 1.81 0 0 0 1.81 2h.21l3.6-.41a2.42 2.42 0 0 0 1.41-.67l10.29-10.3z"/>
        <path d="m22.06 4.55-2.61-2.61a2.35 2.35 0 0 0 -3.33 0l-2.42 2.42 5.94 5.94 2.42-2.42a2.35 2.35 0 0 0 0-3.33z"/>
      </g>
    </svg>`;
    editIcon.classList.add('ttm-edit-icon');
    editIcon.style.cursor = 'pointer';
    editIcon.style.marginRight = '5px';
    editIcon.style.width = '16px';
    editIcon.style.height = '16px';
    editIcon.addEventListener('click', function(e) {
        e.stopPropagation();
        openTaskModal(arg.event);
    });

    let deleteIcon = document.createElement('span');
    deleteIcon.innerHTML = `
    <svg fill="none" height="512" viewBox="0 0 24 24" width="512" xmlns="http://www.w3.org/2000/svg">
      <path clip-rule="evenodd" d="m5.00073 17.5864c-.3905.3906-.39044 1.0237.00012 1.4142s1.02372.3905 1.41421-.0001l5.58524-5.5862 5.5857 5.5857c.3905.3905 1.0237.3905 1.4142 0s.3905-1.0237 0-1.4142l-5.5858-5.5858 5.5854-5.58638c.3904-.39056.3904-1.02372-.0002-1.41421-.3905-.3905-1.0237-.39044-1.4142.00012l-5.5853 5.58627-5.58572-5.58579c-.39052-.39052-1.02369-.39052-1.41421 0-.39053.39053-.39053 1.02369 0 1.41422l5.58593 5.58587z" fill="rgb(0,0,0)" fill-rule="evenodd"/>
    </svg>`;
    deleteIcon.classList.add('ttm-delete-icon');
    deleteIcon.style.cursor = 'pointer';
    deleteIcon.addEventListener('click', function(e) {
        e.stopPropagation();
        deleteTaskFromEvent(arg.event);
    });

    iconContainer.appendChild(editIcon);
    iconContainer.appendChild(deleteIcon);

    nameRow.appendChild(taskName);
    nameRow.appendChild(iconContainer);
    container.appendChild(nameRow);
 if (arg.view.type !== 'dayGridMonth') {
                    let descriptionRow = document.createElement('div');
                    descriptionRow.style.fontSize = '0.9em';
                    descriptionRow.style.marginTop = '2px';
                    descriptionRow.innerHTML = `<small class="ttm-task-description">${arg.event.extendedProps.description || ''}</small>`;
                    container.appendChild(descriptionRow);
                }
    // ===========================
    // Thêm icon vào trước time-line
    // ===========================
    if (arg.event.start && arg.event.end) {
        let dayOfWeek = getVietnameseDayOfWeek(arg.event.start);
        let dateStr = formatVietnameseDate(arg.event.start);
        let startStr = formatAMPM(arg.event.start);
        let endStr = formatAMPM(arg.event.end);

        let timeContainer = document.createElement('div');
        timeContainer.classList.add('time-container');

        // Thêm icon trước "time-line"
        let timeIcon = document.createElement('span');
        timeIcon.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" id="Capa_1" enable-background="new 0 0 347.442 347.442" height="13" width="10" viewBox="0 0 347.442 347.442" ><g><g><path d="m173.721 347.442c95.919 0 173.721-77.802 173.721-173.721s-77.802-173.721-173.721-173.721-173.721 77.802-173.721 173.721 77.802 173.721 173.721 173.721zm-12.409-272.99c0-6.825 5.584-12.409 12.409-12.409s12.409 5.584 12.409 12.409v93.313l57.39 45.912c5.336 4.281 6.204 12.098 1.923 17.434-2.42 3.04-6.018 4.653-9.679 4.653-2.73 0-5.46-.869-7.755-2.73l-62.043-49.634c-2.916-2.358-4.653-5.894-4.653-9.679v-99.269z"/></g></g></svg>`;
        timeIcon.style.marginRight = '2px';
        timeIcon.style.color = '#0073aa'; // You can customize this color
        timeContainer.appendChild(timeIcon);

        let dateLine = document.createElement('div');
        dateLine.classList.add('date-line');
        dateLine.textContent = `${dayOfWeek}, ${dateStr}`;

        let timeLine = document.createElement('div');
        timeLine.classList.add('time-line');
        timeLine.textContent = `${startStr} - ${endStr}`;

        timeContainer.appendChild(dateLine);
        timeContainer.appendChild(timeLine);
        container.appendChild(timeContainer);
    }

    // Trả về DOM node cho FullCalendar
    return { domNodes: [container] };
},
			
            eventDidMount: function(info) {
                let color = info.event.extendedProps.color;
                if (color) {
                    info.el.style.setProperty('background-color', color, 'important');
                    info.el.style.setProperty('border-color', color, 'important');
                }
            }
        });
        calendar.render();
    });

    // Xóa sự kiện từ icon
    function deleteTaskFromEvent(event) {
        if (!confirm('Bạn chắc chắn muốn xóa công việc này?')) return;
        jQuery.ajax({
            url: ttm_ajax.ajax_url,
            method: 'POST',
            data: {
                action: 'ttm_delete_task',
                id: event.id,
                nonce: ttm_ajax.nonce
            },
            success: function() {
                location.reload();
            }
        });
    }

    // Mở Modal (thêm/sửa)
    function openTaskModal(event = null) {
        const modal = document.getElementById('ttm-task-modal');
        if (event) {
            document.getElementById('ttm-modal-title').textContent = 'Sửa Công Việc';
            document.getElementById('ttm-task-id').value = event.id;
            document.getElementById('ttm-task-title').value = event.title;
            document.getElementById('ttm-task-description').value = event.extendedProps.description || '';
            document.getElementById('ttm-task-start').value = formatDateTime(event.start);
            document.getElementById('ttm-task-end').value = formatDateTime(event.end);
            document.getElementById('ttm-task-color').value = event.backgroundColor || '#3498db';
            document.querySelector('.ttm-delete-btn').style.display = 'inline-block';
        } else {
            document.getElementById('ttm-modal-title').textContent = 'Thêm Công Việc';
            document.getElementById('ttm-task-id').value = '';
            document.getElementById('ttm-task-title').value = '';
            document.getElementById('ttm-task-description').value = '';
            document.getElementById('ttm-task-start').value = '';
            document.getElementById('ttm-task-end').value = '';
            document.getElementById('ttm-task-color').value = '#3498db';
            document.querySelector('.ttm-delete-btn').style.display = 'none';
        }
        modal.style.display = 'flex';
    }

    // Đóng Modal
    function closeTaskModal() {
        document.getElementById('ttm-task-modal').style.display = 'none';
    }

    // Lưu công việc (Thêm/Sửa)
  // Lưu công việc (Thêm/Sửa)
function saveTask() {
    const taskData = {
        id: document.getElementById('ttm-task-id').value,
        title: document.getElementById('ttm-task-title').value,
        description: document.getElementById('ttm-task-description').value,
        start: document.getElementById('ttm-task-start').value,
        end: document.getElementById('ttm-task-end').value,
        color: document.getElementById('ttm-task-color').value,
        nonce: ttm_ajax.nonce
    };

    if (!taskData.title || !taskData.start || !taskData.end) {
        alert('Vui lòng điền đầy đủ thông tin!');
        return;
    }

    // Kiểm tra thời gian bắt đầu và kết thúc có cách nhau ít nhất 1 giờ không
    const startDate = new Date(taskData.start);
    const endDate = new Date(taskData.end);
    const timeDiff = (endDate - startDate) / 3600000; // Chuyển đổi từ milliseconds sang giờ

    if (timeDiff < 1) {
        alert('Khoảng cách giữa giờ bắt đầu và kết thúc phải ít nhất 1 giờ!');
        return;
    }

    jQuery.ajax({
        url: ttm_ajax.ajax_url,
        method: 'POST',
        data: {
            action: 'ttm_save_task',
            ...taskData
        },
        success: function() {
            location.reload();
        }
    });
}


    // Xóa công việc từ Modal
    function deleteTask() {
        if (!confirm('Bạn chắc chắn muốn xóa công việc này?')) return;
        const taskId = document.getElementById('ttm-task-id').value;
        jQuery.ajax({
            url: ttm_ajax.ajax_url,
            method: 'POST',
            data: {
                action: 'ttm_delete_task',
                id: taskId,
                nonce: ttm_ajax.nonce
            },
            success: function() {
                location.reload();
            }
        });
    }

    // Cập nhật thời gian khi kéo/thả
    function updateTaskDate(event) {
        let newStart = event.start ? formatDateTime(event.start) : '';
        let newEnd = event.end ? formatDateTime(event.end) : '';

        // Nếu chỉ có dạng YYYY-MM-DD thì thêm giờ mặc định
        if (newStart.length === 10) newStart += "T08:00";
        if (newEnd.length === 10) newEnd += "T09:00";

        jQuery.ajax({
            url: ttm_ajax.ajax_url,
            method: 'POST',
            data: {
                action: 'ttm_update_task_date',
                id: event.id,
                start: newStart,
                end: newEnd,
                nonce: ttm_ajax.nonce
            },
            success: function() {
                // Reload nếu cần
            }
        });
    }

    // Định dạng ngày/giờ cho input type="datetime-local"
    function formatDateTime(date) {
        if (!date) return '';
        function pad(n) { return n < 10 ? '0' + n : n; }
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate()) +
               'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
    }

    // Đóng modal khi click ra ngoài
    window.onclick = function(event) {
        const modal = document.getElementById('ttm-task-modal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('ttm_calendar', 'ttm_display_calendar');

// ======================
// AJAX Handlers
// ======================

// Lưu công việc (Thêm/Sửa)
function ttm_save_task() {
    check_ajax_referer('ttm_nonce', 'nonce');
    
    global $wpdb;
    $table_name = $wpdb->prefix . "ttm_tasks";
    $user_id = get_current_user_id();
    
    $start = sanitize_text_field($_POST['start']);
    $end   = sanitize_text_field($_POST['end']);

    // Nếu chỉ có YYYY-MM-DD thì thêm giờ mặc định
    if (strlen($start) == 10) { 
        $start .= ' 08:00:00';
    } else {
        $start = str_replace('T', ' ', $start) . ':00';
    }
    if (strlen($end) == 10) { 
        $end .= ' 09:00:00';
    } else {
        $end = str_replace('T', ' ', $end) . ':00';
    }

    // Kiểm tra thời gian bắt đầu và kết thúc có cách nhau ít nhất 1 giờ không
    $start_time = strtotime($start);
    $end_time   = strtotime($end);
    $time_diff  = ($end_time - $start_time) / 3600; // chuyển đổi từ giây sang giờ

    if ($time_diff < 1) {
        wp_send_json_error(array('message' => 'Khoảng cách giữa giờ bắt đầu và kết thúc phải ít nhất 1 giờ.'));
        return;
    }

    // Tạo mảng dữ liệu cập nhật
    $data = array(
        'title'       => sanitize_text_field($_POST['title']),
        'description' => sanitize_textarea_field($_POST['description']),
        'start'       => $start,
        'end'         => $end,
        'color'       => sanitize_text_field($_POST['color']),
        'user_id'     => $user_id
    );

    // Nếu có ID => cập nhật, nếu không => insert mới
    if (!empty($_POST['id'])) {
        $task_id = intval($_POST['id']);
        // Lấy ngày giờ bắt đầu hiện tại từ CSDL
        $current_task = $wpdb->get_row($wpdb->prepare("SELECT start FROM $table_name WHERE id = %d", $task_id));
        // Nếu giá trị start mới khác với giá trị cũ thì reset notified về 0
        if ($current_task && $start !== $current_task->start) {
            $data['notified'] = 0;
        }
        $wpdb->update($table_name, $data, array('id' => $task_id));
    } else {
        // Khi insert mới, notified sẽ mặc định là 0 (theo cấu trúc bảng)
        $wpdb->insert($table_name, $data);
    }

    wp_send_json_success();
}



add_action('wp_ajax_ttm_save_task', 'ttm_save_task');

// Xóa công việc
function ttm_delete_task() {
    check_ajax_referer('ttm_nonce', 'nonce');
    
    global $wpdb;
    $table_name = $wpdb->prefix . "ttm_tasks";
    $user_id = get_current_user_id();
    
    $wpdb->delete($table_name, array(
        'id'      => intval($_POST['id']),
        'user_id' => $user_id
    ));

    wp_send_json_success();
}
add_action('wp_ajax_ttm_delete_task', 'ttm_delete_task');

// Cập nhật ngày/giờ khi kéo thả/resize
function ttm_update_task_date() {
    check_ajax_referer('ttm_nonce', 'nonce');
    
    global $wpdb;
    $table_name = $wpdb->prefix . "ttm_tasks";
    $user_id = get_current_user_id();

    $start_str = sanitize_text_field($_POST['start']);
    $end_str   = sanitize_text_field($_POST['end']);

    // Chuyển "T" thành " " và thêm giây nếu chưa có
    $start_str = str_replace('T', ' ', $start_str);
    if (strlen($start_str) == 16) {
        $start_str .= ':00';
    }
    $end_str = str_replace('T', ' ', $end_str);
    if (strlen($end_str) == 16) {
        $end_str .= ':00';
    }

    // Kiểm tra thời gian bắt đầu và kết thúc có cách nhau ít nhất 1 giờ không
    $start_time = strtotime($start_str);
    $end_time = strtotime($end_str);
    $time_diff = ($end_time - $start_time) / 3600; // chuyển đổi từ giây sang giờ

    if ($time_diff < 1) {
        wp_send_json_error(array('message' => 'Khoảng cách giữa giờ bắt đầu và kết thúc phải ít nhất 1 giờ.'));
        return;
    }

    $wpdb->update($table_name, array(
        'start' => $start_str,
        'end'   => $end_str
    ), array(
        'id'      => intval($_POST['id']),
        'user_id' => $user_id
    ));

    wp_send_json_success();
}
add_action('wp_ajax_ttm_update_task_date', 'ttm_update_task_date');

// Lấy danh sách công việc
function ttm_get_tasks() {
    check_ajax_referer('ttm_nonce', 'nonce');
    
    global $wpdb;
    $table_name = $wpdb->prefix . "ttm_tasks";
    $user_id = get_current_user_id();
    
    $tasks = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table_name WHERE user_id = %d",
        $user_id
    ));

    $formatted_tasks = array();
    foreach ($tasks as $task) {
        $formatted_tasks[] = array(
            'id'               => $task->id,
            'title'            => esc_html($task->title),
            'description'      => esc_html($task->description),
            'start'            => $task->start,
            'end'              => $task->end,
            // Trả về backgroundColor & borderColor cho FullCalendar
            'backgroundColor'  => $task->color,
            'borderColor'      => $task->color,
            // Vẫn có thể giữ color trong extendedProps nếu muốn
            'color'            => $task->color 
        );
    }

    wp_send_json_success($formatted_tasks);
}
add_action('wp_ajax_ttm_get_tasks', 'ttm_get_tasks');

// Xử lý AJAX: Lấy danh sách công việc
function ttm_fetch_tasks_ajax() {
    // Kiểm tra đăng nhập
    if ( ! is_user_logged_in() ) {
        echo '<p>Vui lòng đăng nhập để xem công việc.</p>';
        wp_die();
    }
    
    global $wpdb;
    $user_id = get_current_user_id();
    $table_name = $wpdb->prefix . 'ttm_tasks';
    
    // Lấy công việc từ cơ sở dữ liệu, sắp xếp theo thời gian bắt đầu
    $tasks = $wpdb->get_results( $wpdb->prepare(
        "SELECT * FROM $table_name WHERE user_id = %d ORDER BY start ASC", 
        $user_id
    ) );
    
    if ( ! $tasks ) {
        echo '<p>Không có công việc nào.</p>';
        wp_die();
    }
    
    // Tạo HTML hiển thị công việc
    $output  = '<h3 style="margin: 0;">Công việc đến hạn, đang diễn ra và quá hạn:</h3>';
    $output .= '<div class="ttm-task-list">';
    
    foreach ( $tasks as $task ) {
        $formatted_date   = date( 'd/m/Y H:i', strtotime( $task->start ) );
        $current_time     = current_time( 'Y-m-d H:i' );
        $current_timestamp = strtotime( $current_time );
        $start_timestamp   = strtotime( $task->start );
        // Giả sử bảng dữ liệu có cột "end" cho thời gian kết thúc, nếu không có thì dùng thời gian bắt đầu
        $end_timestamp     = isset( $task->end ) ? strtotime( $task->end ) : $start_timestamp;
        
        if ( $start_timestamp <= $current_timestamp && $current_timestamp <= $end_timestamp ) {
            // Công việc đang diễn ra
            $status_text       = 'Lịch đang diễn ra: ';
            $class             = 'in-progress';
            $background_color  = '#2ecc71';
        } elseif ( $current_timestamp > $end_timestamp ) {
            // Công việc đã quá hạn
            $status_text       = 'Lịch hẹn đã trôi qua: ';
            $class             = 'overdue';
            $background_color  = '#e74c3c';
        } else {
            // Công việc chưa đến hạn
            $status_text       = 'Ngày đến hạn: ';
            $class             = 'upcoming';
            $background_color  = '#3498db';
        }
        
        $output .= '<div class="ttm-task-item ' . esc_attr( $class ) . '" data-task-id="' . esc_attr( $task->id ) . '" style="background-color: ' . $background_color . '; color: white;">';
        $output .= '<div class="task-title">' . esc_html( $task->title ) . '</div>';
        $output .= '<div class="task-description">' . esc_html( $task->description ) . '</div>';
        $output .= '<div class="task-date">' . $status_text . $formatted_date . '</div>';
        $output .= '</div>';
    }
    
    $output .= '</div>';
    
    echo $output;
    wp_die();
}
add_action( 'wp_ajax_ttm_fetch_tasks', 'ttm_fetch_tasks_ajax' );
// Nếu bạn muốn cho người chưa đăng nhập xem thì thêm dòng bên dưới
// add_action( 'wp_ajax_nopriv_ttm_fetch_tasks', 'ttm_fetch_tasks_ajax' );


// Shortcode: Hiển thị container chứa công việc và gọi AJAX tự động cập nhật
function ttm_due_and_overdue_tasks() {
    ob_start();
    ?>
    <style>
    .ttm-task-list {
        display: flex;
        gap: 10px;
    }
    .ttm-task-list h3 {
        font-size: 24px;
        font-weight: bold;
        margin-bottom: 20px;
        color: #333;
    }
    .ttm-task-item {
        padding: 15px;
        margin: 10px 0;
        border-radius: 8px;
        font-size: 16px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .ttm-task-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
    }
    .task-title {
        font-weight: bold;
        font-size: 16px;
    }
    .task-description {
        font-size: 14px;
        color: #f0f0f0;
        margin-top: 8px;
    }
    .task-date {
        font-size: 14px;
        color: rgba(255, 255, 255, 0.7);
        margin-top: 10px;
    }
    .ttm-task-item.overdue {
        background-color: #e74c3c;
    }
    .ttm-task-item.upcoming {
        background-color: #3498db;
    }
    .ttm-task-item.in-progress {
        background-color: #2ecc71;
    }
    @media (max-width: 768px) {
        .ttm-task-item {
            padding: 12px;
        }
        .task-title {
            font-size: 16px;
        }
        .task-description {
            font-size: 13px;
        }
    }
    </style>
    <div id="ttm-tasks-container">
         <p>Đang tải công việc...</p>
    </div>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
         // Hàm tải công việc qua AJAX
         function loadTasks() {
             $.ajax({
                 url: "<?php echo admin_url( 'admin-ajax.php' ); ?>",
                 type: 'POST',
                 data: {
                     action: 'ttm_fetch_tasks'
                 },
                 success: function(response) {
                     $('#ttm-tasks-container').html(response);
                 },
                 error: function(xhr, status, error) {
                     $('#ttm-tasks-container').html('<p>Đã có lỗi xảy ra. Vui lòng thử lại sau.</p>');
                 }
             });
         }
         
         // Gọi AJAX ngay khi trang được load
         loadTasks();
         
         // Tự động cập nhật sau mỗi 10 giây (10000 miliseconds)
         setInterval(loadTasks, 10000);
    });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode( 'ttm_due_and_overdue_tasks', 'ttm_due_and_overdue_tasks' );


// Shortcode quản lý tài khoản: đổi tên, email, mật khẩu, avatar và nút quay về trang chủ
function ttm_account_management_shortcode() {
    // Nếu người dùng chưa đăng nhập, yêu cầu đăng nhập
    if ( ! is_user_logged_in() ) {
        return '<p>Bạn cần đăng nhập để cập nhật thông tin tài khoản.</p>';
    }

    $user_id      = get_current_user_id();
    $current_user = wp_get_current_user();
    $display_name = $current_user->display_name;
    $email        = $current_user->user_email;
    // Lấy avatar: nếu có avatar custom đã lưu, dùng avatar đó; nếu không, dùng avatar mặc định của WordPress
    $avatar_url = get_user_meta( $user_id, 'ttm_avatar', true );
    if ( empty( $avatar_url ) ) {
        $avatar_url = get_avatar_url( $user_id );
    }

    $message = '';

    // Xử lý form khi submit
    if ( $_SERVER['REQUEST_METHOD'] == 'POST' && isset( $_POST['ttm_account_update'] ) ) {
        // Kiểm tra nonce để bảo mật
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'ttm_account_update' ) ) {
            return '<p>Nonce không hợp lệ.</p>';
        }

        // Lấy dữ liệu từ form
        $new_display_name = sanitize_text_field( $_POST['display_name'] );
        $new_email        = sanitize_email( $_POST['email'] );
        $new_password     = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        $update_data = array(
            'ID'           => $user_id,
            'display_name' => $new_display_name,
            'user_email'   => $new_email,
        );

        // Nếu nhập mật khẩu mới, kiểm tra xác nhận khớp
        if ( ! empty( $new_password ) ) {
            if ( $new_password === $confirm_password ) {
                $update_data['user_pass'] = $new_password;
            } else {
                $message .= '<div class="error">Mật khẩu mới và xác nhận mật khẩu không khớp.</div>';
            }
        }

        // Cập nhật thông tin người dùng
        $update_result = wp_update_user( $update_data );
        if ( is_wp_error( $update_result ) ) {
            $message .= '<div class="error">Có lỗi khi cập nhật: ' . $update_result->get_error_message() . '</div>';
        } else {
            $message .= '<div class="success">Cập nhật thông tin thành công.</div>';
        }

        // Xử lý upload avatar nếu có file được chọn
        if ( ! empty( $_FILES['avatar']['name'] ) ) {
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            $uploadedfile     = $_FILES['avatar'];
            $upload_overrides = array( 'test_form' => false );
            $movefile         = wp_handle_upload( $uploadedfile, $upload_overrides );
            if ( $movefile && ! isset( $movefile['error'] ) ) {
                update_user_meta( $user_id, 'ttm_avatar', $movefile['url'] );
                $avatar_url = $movefile['url'];
                $message   .= '<div class="success">Avatar cập nhật thành công.</div>';
            } else {
                $error = isset( $movefile['error'] ) ? $movefile['error'] : 'Lỗi không xác định';
                $message .= '<div class="error">Lỗi khi tải lên avatar: ' . $error . '</div>';
            }
        }
    }

    ob_start();
    ?>
    <style>
        .ttm-account-management {
            max-width: 500px;
            margin: 30px auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            font-family: Arial, sans-serif;
        }
        .ttm-account-management h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }

        .ttm-account-management label {
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
            color: #555;
        }
        .ttm-account-management input[type="text"],
        .ttm-account-management input[type="email"],
        .ttm-account-management input[type="password"],
        .ttm-account-management input[type="file"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

		.ttm-account-management input[type="submit"] {
    background: #3498db;
    border: none;
    color: #fff;
    border-radius: 4px;
    cursor: pointer;
    width: 100%;
    font-size: 14px;
    text-transform: capitalize;
    font-weight: 500;
}
        .ttm-account-management input[type="submit"]:hover {
            background: #2980b9;
        }
        .ttm-account-management .error {
            background: #fdecea;
            border: 1px solid #f5c6cb;
            color: #e74c3c;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        .ttm-account-management .success {
            background: #e9f9f0;
            border: 1px solid #c3e6cb;
            color: #2ecc71;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        .ttm-account-management .ttm-back-button {
            display: inline-block;

    background: #db3434;
            color: #fff;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 4px;
            text-align: center;
            width: 100%;
        }
        .ttm-account-management .ttm-back-button:hover {
            background: #2980b9;
        }
    </style>

    <div class="ttm-account-management">
        <?php if ( $message ) { echo $message; } ?>
        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field( 'ttm_account_update', '_wpnonce' ); ?>
            <p>
                <label for="display_name">Tên hiển thị:</label>
                <input type="text" id="display_name" name="display_name" value="<?php echo esc_attr( $display_name ); ?>" required>
            </p>
            <p>
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?php echo esc_attr( $email ); ?>" required>
            </p>
            <p>
                <label for="new_password">Mật khẩu mới:</label>
                <input type="password" id="new_password" name="new_password">
            </p>
            <p>
                <label for="confirm_password">Xác nhận mật khẩu mới:</label>
                <input type="password" id="confirm_password" name="confirm_password">
            </p>
            <p>
                <label for="avatar">Avatar hiện tại:</label>
                <img src="<?php echo esc_url( $avatar_url ); ?>" alt="Avatar" style="max-width: 100px; display: block; margin-bottom: 10px;">
                <label for="avatar">Chọn avatar mới:</label>
                <input type="file" id="avatar" name="avatar" accept="image/*">
            </p>
            <p>
                <input type="submit" name="ttm_account_update" value="Cập nhật thông tin">
            </p>
        </form>
        <p>
            <a href="<?php echo esc_url( home_url() ); ?>" class="ttm-back-button">Quay trở về trang chủ</a>
        </p>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'ttm_account_management', 'ttm_account_management_shortcode' );

// Redirect khi đăng nhập thất bại về trang hiện tại với query string ?login=failed
function custom_login_failed_redirect( $username ) {
    $referrer = wp_get_referer();
    if ( $referrer && !strpos( $referrer, 'wp-login' ) && !strpos( $referrer, 'wp-admin' ) ) {
        wp_redirect( add_query_arg( 'login', 'failed', $referrer ) );
        exit;
    }
}
add_action( 'wp_login_failed', 'custom_login_failed_redirect' );
add_shortcode('login_register', 'show_login_register');
function show_login_register(){
    // Nếu người dùng đã đăng nhập, chuyển hướng về trang chủ
    if( is_user_logged_in() ){
        // Kiểm tra nếu header chưa được gửi, dùng wp_redirect, nếu rồi thì dùng JS
        if ( !headers_sent() ) {
            wp_redirect( home_url() );
            exit;
        } else {
            echo '<script type="text/javascript">window.location.href="' . home_url() . '";</script>';
            exit;
        }
    }

    // Xử lý form đăng ký trước khi xuất HTML
    $error = '';
    if( isset($_POST['task']) && $_POST['task'] == 'register' ){
        if( !isset($_POST['post_nonce_field']) || !wp_verify_nonce($_POST['post_nonce_field'], 'post_nonce') ){
            $error = "Có lỗi bảo mật. Vui lòng thử lại.";
        } else {
            $username = sanitize_user( $_POST['username'] );
            $email    = sanitize_email( $_POST['email'] );
            $pwd1     = $_POST['pwd1'];
            $pwd2     = $_POST['pwd2'];

            if( empty($username) || empty($email) || empty($pwd1) || empty($pwd2) ){
                $error = "Vui lòng điền đầy đủ các thông tin.";
            } elseif( !is_email( $email ) ){
                $error = "Địa chỉ Email không hợp lệ.";
            } elseif( email_exists( $email ) ){
                $error = "Địa chỉ Email đã tồn tại.";
            } elseif( username_exists( $username ) ){
                $error = "Tên đăng nhập đã tồn tại.";
            } elseif( $pwd1 !== $pwd2 ){
                $error = "Mật khẩu không khớp.";
            } else {
                // Tạo role 'khach_hang' nếu chưa tồn tại
                if( !get_role('khach_hang') ){
                    add_role('khach_hang', 'Khách hàng', array(
                        'read' => true,
                    ));
                }

                $user_id = wp_insert_user( array(
                    'user_login' => $username,
                    'user_pass'  => $pwd1,
                    'user_email' => $email,
                    'role'       => 'khach_hang'
                ) );
                if( is_wp_error( $user_id ) ){
                    $error = "Có lỗi khi tạo tài khoản. Vui lòng thử lại.";
                } else {
                    // Đăng nhập tự động sau khi đăng ký thành công
                    wp_set_current_user( $user_id );
                    wp_set_auth_cookie( $user_id );
                    // Kiểm tra xem header đã được gửi chưa
                    if ( !headers_sent() ) {
                        wp_redirect( home_url() );
                        exit;
                    } else {
                        echo '<script type="text/javascript">window.location.href="' . home_url() . '";</script>';
                        exit;
                    }
                }
            }
        }
    }

    // Sử dụng output buffering để đảm bảo không có lỗi "headers already sent" trong nội dung shortcode
    ob_start();
    ?>
    <div class="login-register-container">
        <style>
            .login-register-container {
              max-width: 360px;
              margin: 40px auto;
              padding: 20px;
              background: #fff;
              box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
              border-radius: 8px;
              font-family: 'Roboto', sans-serif;
            }
            /* Thanh tab chuyển đổi */
            .tab-header {
              display: flex;
              margin-bottom: 15px;
              border-bottom: 1px solid #eee;
            }
            .tab-header button {
              flex: 1;
              padding: 8px;
              background: transparent;
              border: none;
              cursor: pointer;
              font-size: 14px;
              color: #555;
              transition: all 0.3s ease;
            }
            .tab-header button.active,
            .tab-header button:hover {
              color: #0073aa;
              border-bottom: 2px solid #0073aa;
            }
            /* Tiêu đề form */
            .login-title h3 {
              text-align: center;
              margin-bottom: 15px;
              font-size: 20px;
              color: #333;
            }
            /* Các ô input */
            .mod-input {
              margin-bottom: 12px;
            }
            .mod-input label {
              display: block;
              margin-bottom: 4px;
              font-size: 12px;
              color: #666;
            }
            .mod-input input {
              width: 100%;
              padding: 8px;
              border: 1px solid #ddd;
              border-radius: 4px;
              font-size: 14px;
              transition: border-color 0.3s ease;
            }
            .mod-input input:focus {
              border-color: #0073aa;
              outline: none;
            }
            /* Nút đăng nhập/đăng ký */
            .mod-login-btn button,
            .next-btn, input#wp-submit {
              background-color: #0073aa;
              color: #fff;
              border: none;
              padding: 10px;
              font-size: 14px;
              border-radius: 4px;
              cursor: pointer;
              width: 100%;
              transition: background-color 0.3s ease;
            }
            .mod-login-btn button:hover,
            .next-btn:hover, input#wp-submit:hover {
              background-color: #005177;
            }
            /* Thông báo lỗi */
            .alert.alert-danger {
              background-color: #fcebea;
              color: #cc1f1a;
              border: 1px solid #f5c6cb;
              padding: 8px;
              border-radius: 4px;
              text-align: center;
              margin-bottom: 12px;
            }
            /* Link Quên mật khẩu */
            .lost-password {
              text-align: center;
              margin-top: 10px;
              font-size: 13px;
            }
            .lost-password a {
              color: #0073aa;
              text-decoration: none;
            }
            .lost-password a:hover {
              text-decoration: underline;
            }
            /* Keyframes chuyển động */
            @keyframes fadeInUp {
              from {
                opacity: 0;
                transform: translateY(20px);
              }
              to {
                opacity: 1;
                transform: translateY(0);
              }
            }
            /* Áp dụng animation cho nội dung tab */
            #loginContent,
            #registerContent {
              animation: fadeInUp 0.5s ease;
            }
            /* Responsive */
            @media (max-width: 400px) {
              .login-register-container {
                max-width: 90%;
                padding: 15px;
              }
            }
        </style>

        <!-- Thanh tab chọn đăng nhập/đăng ký -->
        <div class="tab-header">
            <button id="loginTab" class="active">Đăng nhập</button>
            <button id="registerTab">Đăng ký</button>
        </div>

        <div class="tab-content">
            <!-- Form đăng nhập -->
            <div id="loginContent">
                <div class="login">
                    <div class="login-title">
                        <h3>Đăng nhập</h3>
                        <?php if ( isset($_GET['login']) && $_GET['login'] === 'failed' ) : ?>
                            <div class="alert alert-danger">Sai tên đăng nhập hoặc mật khẩu.</div>
                        <?php endif; ?>
                    </div>
                    <div class="mod-login">
                        <?php 
                        $args = array(
                            'redirect'       => site_url( $_SERVER['REQUEST_URI'] ),
                            'form_id'        => 'loginForm',
                            'label_username' => __('Tên đăng nhập'),
                            'label_password' => __('Mật khẩu'),
                            'label_remember' => __('Ghi nhớ'),
                            'label_log_in'   => __('Đăng nhập'),
                        );
                        wp_login_form( $args );
                        ?>
                    </div>
                    <!-- Bổ sung link Quên mật khẩu -->
                    <p class="lost-password"><a href="<?php echo wp_lostpassword_url(); ?>">Quên mật khẩu?</a></p>
                    <div class="create-account">
                        <button id="showRegisterBtn" class="next-btn">Tạo tài khoản mới</button>
                    </div>
                </div>
            </div>

            <!-- Form đăng ký -->
            <div id="registerContent" style="display: none;">
                <div class="login register">
                    <div class="login-title">
                        <h3>Đăng ký</h3>
                        <?php if( !empty($error) ) : ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mod-login">
                        <form method="post" class="form-horizontal" role="form">
                            <div class="mod-login-col1">
                                <div class="mod-input">
                                    <label>Tên đăng nhập</label>
                                    <input type="text" name="username" placeholder="Tên đăng nhập" required value="<?php echo isset($_POST['username']) ? esc_attr($_POST['username']) : ''; ?>">
                                </div>
                                <div class="mod-input">
                                    <label>Mật khẩu</label>
                                    <input type="password" name="pwd1" placeholder="Mật khẩu" required>
                                </div>
                                <div class="mod-input">
                                    <label>Nhập lại mật khẩu</label>
                                    <input type="password" name="pwd2" placeholder="Nhập lại mật khẩu" required>
                                </div>
                            </div>
                            <div class="mod-login-col2">
                                <div class="mod-input">
                                    <label>Địa chỉ email</label>
                                    <input type="email" name="email" placeholder="Email" required value="<?php echo isset($_POST['email']) ? esc_attr($_POST['email']) : ''; ?>">
                                </div>
                                <div class="mod-login-btn">
                                    <?php wp_nonce_field('post_nonce','post_nonce_field'); ?>
                                    <button type="submit" class="next-btn next-btn-primary next-btn-large">Đăng ký</button>
                                    <input type="hidden" name="task" value="register">
                                </div>
                            </div>
                        </form>
                        <div class="back-to-login">
                            <button id="showLoginBtn" class="next-btn">Quay lại đăng nhập</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript chuyển đổi giữa đăng nhập và đăng ký -->
    <script>
        (function(){
            var loginTab = document.getElementById('loginTab');
            var registerTab = document.getElementById('registerTab');
            var loginContent = document.getElementById('loginContent');
            var registerContent = document.getElementById('registerContent');
            var showRegisterBtn = document.getElementById('showRegisterBtn');
            var showLoginBtn = document.getElementById('showLoginBtn');

            loginTab.addEventListener('click', function(){
                loginTab.classList.add('active');
                registerTab.classList.remove('active');
                loginContent.style.display = 'block';
                registerContent.style.display = 'none';
            });
            registerTab.addEventListener('click', function(){
                registerTab.classList.add('active');
                loginTab.classList.remove('active');
                registerContent.style.display = 'block';
                loginContent.style.display = 'none';
            });
            showRegisterBtn.addEventListener('click', function(){
                registerTab.classList.add('active');
                loginTab.classList.remove('active');
                registerContent.style.display = 'block';
                loginContent.style.display = 'none';
            });
            showLoginBtn.addEventListener('click', function(){
                loginTab.classList.add('active');
                registerTab.classList.remove('active');
                loginContent.style.display = 'block';
                registerContent.style.display = 'none';
            });
        })();
    </script>
    <?php
    return ob_get_clean();
}

function current_time_shortcode() {
    ob_start();
    ?>
    <div id="current-time"></div>
    <script type="text/javascript">
        function updateTime() {
            var currentTime = new Date(); // Lấy thời gian hiện tại từ trình duyệt
            var hours = currentTime.getHours().toString().padStart(2, '0');
            var minutes = currentTime.getMinutes().toString().padStart(2, '0');
            var seconds = currentTime.getSeconds().toString().padStart(2, '0');
            document.getElementById('current-time').innerText = "Giờ hiện tại là: " + hours + ":" + minutes + ":" + seconds;
        }
        setInterval(updateTime, 1000); // Cập nhật mỗi giây
        updateTime(); // Hiển thị thời gian ngay khi tải trang
    </script>
    <?php
    return ob_get_clean();
}

add_shortcode('current_time', 'current_time_shortcode');

/**
 * --- PHẦN MỞ RỘNG QUẢN LÝ TÀI KHOẢN NGƯỜI DÙNG (CHỈ ADMIN XEM) ---
 */

/* 1. Thêm nút “Quản lý Tài Khoản Người Dùng” bên cạnh nút “Thêm Công Việc”
   Chỉ xuất hiện nếu người dùng hiện tại có quyền admin.
   Bạn có thể chèn thêm dòng HTML này vào phần header trong shortcode [ttm_calendar].
   Ví dụ: sửa hàm ttm_display_calendar() như sau:
*/
function ttm_display_calendar_modified() {
    // Nếu chưa đăng nhập, hiển thị form đăng nhập
    if (!is_user_logged_in()) {
        return do_shortcode('[login_register]');
    }
    $current_user = wp_get_current_user();
    $logout_url   = wp_logout_url(get_permalink());
    ob_start();
    ?>
    <style>
    /* Nếu cần thêm CSS riêng cho nút quản lý user */
    .ttm-user-management-btn {
        background: #ed8a00;
        color: #fff;
        border: none;
        border-radius: 4px;
        padding: 5px 10px;
        margin-left: 10px;
        cursor: pointer;
    }
    </style>
    <div class="ttm-container">
        <div class="ttm-header">
            <div class="ttm-header-left">
                <button class="ttm-add-btn" onclick="openTaskModal()">+ Thêm Công Việc</button>
                <?php if ( current_user_can('manage_options') ) : ?>
                    <button class="ttm-user-management-btn" onclick="window.location.href='<?php echo site_url('/quan-ly-nguoi-dung'); ?>'">Quản lý Tài Khoản Người Dùng</button>
                <?php endif; ?>
                <!-- Nút tìm kiếm nếu có -->
                <button class="ttm-search-btn" onclick="openSearchModal()">
                    <svg id="Capa_1" enable-background="new 0 0 461.516 461.516" height="16" viewBox="0 0 461.516 461.516" width="16" xmlns="http://www.w3.org/2000/svg">
                        <g>
                            <path d="m185.746 371.332c41.251.001 81.322-13.762 113.866-39.11l122.778 122.778c9.172 8.858 23.787 8.604 32.645-.568 8.641-8.947 8.641-23.131 0-32.077l-122.778-122.778c62.899-80.968 48.252-197.595-32.716-260.494s-197.594-48.252-260.493 32.716-48.252 197.595 32.716 260.494c32.597 25.323 72.704 39.06 113.982 39.039zm-98.651-284.273c54.484-54.485 142.82-54.486 197.305-.002s54.486 142.82.002 197.305-142.82 54.486-197.305.002c-.001-.001-.001-.001-.002-.002-54.484-54.087-54.805-142.101-.718-196.585.239-.24.478-.479.718-.718z"/>
                        </g>
                    </svg>
                </button>
            </div>
            <div class="ttm-header-center">
                <h1 style="margin: 0;">Lịch Công Việc Và Học Tập</h1>
            </div>
            <div class="ttm-header-right">
                <svg height="30" width="30" id="Capa_1" enable-background="new 0 0 189.524 189.524" viewBox="0 0 189.524 189.524" xmlns="http://www.w3.org/2000/svg">
                    <g>
                        <path clip-rule="evenodd" d="m170.94 151.134c11.678-15.753 18.584-35.256 18.584-56.372 0-52.336-42.427-94.762-94.762-94.762-52.336 0-94.762 42.426-94.762 94.762 0 52.335 42.426 94.762 94.762 94.762 27.458 0 52.188-11.678 69.496-30.339 2.37-2.557 4.602-5.244 6.682-8.051zm-5.254-8.991c9.071-13.552 14.361-29.849 14.361-47.381 0-47.102-38.183-85.286-85.286-85.286-47.101 0-85.285 38.184-85.285 85.286 0 17.533 5.29 33.829 14.362 47.381 11.445-17.098 28.909-29.827 49.361-35.155-9.875-6.843-16.342-18.255-16.342-31.179 0-20.934 16.971-37.905 37.905-37.905s37.905 16.971 37.905 37.905c0 12.923-6.468 24.336-16.342 31.178 20.451 5.329 37.916 18.057 49.361 35.156zm-6.104 8.047c-13.299-21.869-37.353-36.476-64.819-36.476-27.467 0-51.522 14.607-64.821 36.477 15.642 18.275 38.878 29.857 64.82 29.857s49.178-11.583 64.82-29.858zm-64.82-45.952c15.701 0 28.429-12.727 28.429-28.429 0-15.701-12.727-28.429-28.429-28.429s-28.429 12.729-28.429 28.43 12.728 28.428 28.429 28.428z" fill-rule="evenodd"/>
                    </g>
                </svg>
                <span class="ttm-user-name">
                    <?php echo esc_html($current_user->display_name); ?>
                    <a href="<?php echo esc_url($logout_url); ?>" class="ttm-logout-btn">Đăng xuất</a>
                </span>
            </div>
        </div>
        <!-- Phần còn lại của giao diện lịch (modal, lịch,...) giữ nguyên như cũ -->
        <div id="ttm-calendar"></div>
    </div>
    <?php
    return ob_get_clean();
}
// Nếu bạn đã dùng hàm ttm_display_calendar() trước đó, hãy thay thế hoặc sử dụng tên hàm mới trong shortcode, ví dụ:
// add_shortcode('ttm_calendar', 'ttm_display_calendar_modified');


/* 2. Tạo shortcode [ttm_user_management] cho trang quản lý người dùng (chỉ admin) */
function ttm_user_management_shortcode() {
    if (!current_user_can('manage_options')) {
        return '<p>Bạn không có quyền truy cập trang này.</p>';
    }
    ob_start();
    $users = get_users();
    ?>
    <div class="ttm-um-container">
        <h2>Quản Lý Tài Khoản Người Dùng</h2>
        <button id="ttm-um-add-user-btn">Thêm Tài Khoản Người Dùng</button>
        <button id="ttm-um-back-home-btn" onclick="window.location.href='<?php echo site_url(); ?>'">Quay Về Trang Chủ</button>
        <table id="ttm-um-user-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên đăng nhập</th>
                    <th>Email</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $user): ?>
                <tr data-user-id="<?php echo esc_attr($user->ID); ?>">
                    <td><?php echo esc_html($user->ID); ?></td>
                    <td><?php echo esc_html($user->user_login); ?></td>
                    <td><?php echo esc_html($user->user_email); ?></td>
                    <td>
                        <button class="ttm-um-edit-btn" data-user-id="<?php echo esc_attr($user->ID); ?>">Sửa</button>
                        <?php if($user->ID != get_current_user_id()): ?>
                        <button class="ttm-um-delete-btn" data-user-id="<?php echo esc_attr($user->ID); ?>">Xóa</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Modal cho thêm/sửa tài khoản -->
        <div id="ttm-um-modal" class="ttm-um-modal">
            <div class="ttm-um-modal-content">
                <span class="ttm-um-close">&times;</span>
                <h3 id="ttm-um-modal-title">Thêm Tài Khoản Người Dùng</h3>
                <form id="ttm-um-user-form">
                    <input type="hidden" id="ttm-um-user-id" name="user_id" value="">
                    <label for="ttm-um-username">Tên đăng nhập:</label>
                    <input type="text" id="ttm-um-username" name="username" required>
                    <label for="ttm-um-email">Email:</label>
                    <input type="email" id="ttm-um-email" name="email" required>
                    <label for="ttm-um-password">Mật khẩu: <small>(Để trống nếu không thay đổi khi sửa)</small></label>
                    <input type="password" id="ttm-um-password" name="password">
                    <button type="submit" id="ttm-um-save-btn">Lưu</button>
                </form>
            </div>
        </div>
    </div>
    <style>
    /* CSS cho quản lý user */
		button#ttm-um-save-btn {
    background: #2196F3;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    height: 24px;
    line-height: 15px;
    margin: 0;
    font-size: 13px;
}
		button#ttm-um-add-user-btn {
    background: #4CAF50;
    color: white;
    padding: 0px 10px;
    border: none;
    border-radius: 4px;
    margin: 0;
    font-size: 13px;
}
		button.ttm-um-edit-btn {
    background: #2196F3;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    height: 24px;
    line-height: 15px;
    margin: 0;
    font-size: 13px;
}
		button.ttm-um-delete-btn {
    background: #f32121;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    height: 24px;
    line-height: 15px;
    margin: 0 0 0 7px;
    font-size: 13px;
}
		button#ttm-um-back-home-btn {
    background: #f64242;
    color: white;
    padding: 0px 10px;
    border: none;
    border-radius: 4px;
    margin: 0;
    font-size: 13px;
}
		input#ttm-um-username, input#ttm-um-email, input#ttm-um-password {
    width: 100%;
    padding: 10px;
    margin: 8px 0;
    border: 1px solid #ddd;
    border-radius: 4px;
    box-sizing: border-box;
    height: auto;
}
		
    .ttm-um-container { padding: 20px; }
    #ttm-um-user-table { width: 100%; border-collapse: collapse; margin-top: 20px;     color: black;}
    #ttm-um-user-table th, #ttm-um-user-table td { border: 1px solid #ddd; padding: 8px; }
    #ttm-um-user-table th { background-color: #f2f2f2; }
    .ttm-um-modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); 
        align-items: center; justify-content: center; }
    .ttm-um-modal-content {
    background: #fff;
    padding: 20px;
    border-radius: 5px;
    width: 400px;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
}
    .ttm-um-close { float: right; cursor: pointer; }
    </style>
    <script>
    jQuery(document).ready(function($) {
        var modal = $('#ttm-um-modal');
        var form = $('#ttm-um-user-form');

        // Mở modal để thêm tài khoản mới
        $('#ttm-um-add-user-btn').click(function(){
            $('#ttm-um-modal-title').text('Thêm Tài Khoản Người Dùng');
            $('#ttm-um-user-id').val('');
            $('#ttm-um-username').prop('disabled', false).val('');
            $('#ttm-um-email').val('');
            $('#ttm-um-password').val('');
            modal.show();
        });

        // Mở modal để sửa tài khoản (username không cho thay đổi)
        $('.ttm-um-edit-btn').click(function(){
            var userId = $(this).data('user-id');
            var row = $('tr[data-user-id="'+userId+'"]');
            var username = row.find('td:nth-child(2)').text();
            var email = row.find('td:nth-child(3)').text();
            $('#ttm-um-modal-title').text('Sửa Tài Khoản Người Dùng');
            $('#ttm-um-user-id').val(userId);
            $('#ttm-um-username').val(username).prop('disabled', true);
            $('#ttm-um-email').val(email);
            $('#ttm-um-password').val('');
            modal.show();
        });

        // Đóng modal
        $('.ttm-um-close').click(function(){
            modal.hide();
        });

        // Gửi dữ liệu khi lưu (thêm hoặc sửa)
        form.submit(function(e){
            e.preventDefault();
            var userId = $('#ttm-um-user-id').val();
            var action = userId ? 'ttm_um_update_user' : 'ttm_um_add_user';
            var data = {
                action: action,
                user_id: userId,
                username: $('#ttm-um-username').val(),
                email: $('#ttm-um-email').val(),
                password: $('#ttm-um-password').val(),
                nonce: '<?php echo wp_create_nonce("ttm_um_nonce"); ?>'
            };
            $.post('<?php echo admin_url("admin-ajax.php"); ?>', data, function(response){
                if(response.success){
                    alert('Lưu thành công.');
                    location.reload();
                } else {
                    alert(response.data ? response.data : 'Có lỗi xảy ra.');
                }
            });
        });

        // Xóa tài khoản
        $('.ttm-um-delete-btn').click(function(){
            if(!confirm('Bạn có chắc chắn muốn xóa tài khoản này?')) return;
            var userId = $(this).data('user-id');
            $.post('<?php echo admin_url("admin-ajax.php"); ?>', {
                action: 'ttm_um_delete_user',
                user_id: userId,
                nonce: '<?php echo wp_create_nonce("ttm_um_nonce"); ?>'
            }, function(response){
                if(response.success){
                    alert('Xóa thành công.');
                    location.reload();
                } else {
                    alert(response.data ? response.data : 'Có lỗi xảy ra.');
                }
            });
        });

        // Đóng modal khi click ngoài khu vực modal-content
        $(window).click(function(e){
            if ($(e.target).is(modal)) {
                modal.hide();
            }
        });
    });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('ttm_user_management', 'ttm_user_management_shortcode');


/* 3. AJAX Handlers cho quản lý tài khoản người dùng (chỉ admin) */

// Cập nhật thông tin người dùng (email và mật khẩu)
function ttm_um_update_user() {
    check_ajax_referer('ttm_um_nonce', 'nonce');
    if ( !current_user_can('manage_options') ) {
        wp_send_json_error('Không có quyền.');
    }
    $user_id  = intval($_POST['user_id']);
    $email    = sanitize_email($_POST['email']);
    $password = sanitize_text_field($_POST['password']);
    $userdata = array(
        'ID'         => $user_id,
        'user_email' => $email,
    );
    if( !empty($password) ) {
        $userdata['user_pass'] = $password;
    }
    $result = wp_update_user($userdata);
    if(is_wp_error($result)){
        wp_send_json_error($result->get_error_message());
    }
    wp_send_json_success();
}
add_action('wp_ajax_ttm_um_update_user', 'ttm_um_update_user');

// Xóa người dùng (không cho admin xóa chính họ)
function ttm_um_delete_user() {
    check_ajax_referer('ttm_um_nonce', 'nonce');
    if ( !current_user_can('manage_options') ) {
        wp_send_json_error('Không có quyền.');
    }
    $user_id = intval($_POST['user_id']);
    if($user_id == get_current_user_id()){
        wp_send_json_error('Không thể xóa tài khoản hiện tại.');
    }
    $result = wp_delete_user($user_id);
    if(!$result){
        wp_send_json_error('Có lỗi xảy ra khi xóa.');
    }
    wp_send_json_success();
}
add_action('wp_ajax_ttm_um_delete_user', 'ttm_um_delete_user');

// Thêm người dùng mới
function ttm_um_add_user() {
    check_ajax_referer('ttm_um_nonce', 'nonce');
    if ( !current_user_can('manage_options') ) {
        wp_send_json_error('Không có quyền.');
    }
    $username = sanitize_user($_POST['username']);
    $email    = sanitize_email($_POST['email']);
    $password = sanitize_text_field($_POST['password']);
    if(empty($username) || empty($email) || empty($password)){
        wp_send_json_error('Vui lòng điền đầy đủ thông tin.');
    }
    if(username_exists($username)){
        wp_send_json_error('Tên đăng nhập đã tồn tại.');
    }
    if(email_exists($email)){
        wp_send_json_error('Email đã tồn tại.');
    }
    $user_id = wp_create_user($username, $password, $email);
    if(is_wp_error($user_id)){
        wp_send_json_error($user_id->get_error_message());
    }
    wp_send_json_success();
}
add_action('wp_ajax_ttm_um_add_user', 'ttm_um_add_user');