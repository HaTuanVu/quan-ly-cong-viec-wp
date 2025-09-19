// sw.js
self.addEventListener('push', function(event) {
    if (event.data) {
        const data = event.data.json();
        event.waitUntil(
            self.registration.showNotification(data.title, {
                body: data.body,
                icon: data.icon || '/icon.png',
                data: data
            })
        );
    }
});

// Khi người dùng click vào notification
self.addEventListener('notificationclick', function(event) {
    event.notification.close();
    event.waitUntil(
        clients.matchAll({ type: 'window' }).then(function(clientList) {
            if (clients.openWindow) {
                return clients.openWindow('/');
            }
        })
    );
});
