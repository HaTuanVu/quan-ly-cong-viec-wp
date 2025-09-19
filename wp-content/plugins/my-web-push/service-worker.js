self.addEventListener('push', function(event) {
    // Dữ liệu gửi từ server sẽ nằm trong event.data
    const data = event.data ? event.data.json() : {};
    const title = data.title || "Thông báo mới";
    const options = {
        body: data.body || "",
        icon: data.icon || ""
    };

    // Hiển thị thông báo
    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

// Xử lý sự kiện click vào notification
self.addEventListener('notificationclick', function(event) {
    event.notification.close();
    event.waitUntil(
        // Ví dụ mở 1 URL
        clients.openWindow('https://your-website.com')
    );
});
