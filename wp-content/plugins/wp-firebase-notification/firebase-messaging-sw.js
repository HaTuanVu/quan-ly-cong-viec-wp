importScripts('https://www.gstatic.com/firebasejs/8.6.1/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/8.6.1/firebase-messaging.js');

firebase.initializeApp({
  apiKey: "AIzaSyAZ1ubI017_DuMoMFn7M8ePEM5zoHx2_gY",
  authDomain: "test-4f16e.firebaseapp.com",
  projectId: "test-4f16e",
  storageBucket: "test-4f16e.firebasestorage.app",
  messagingSenderId: "137682724520",
  appId: "1:137682724520:web:5af2363da9221ef289849d"
});

const messaging = firebase.messaging();

messaging.setBackgroundMessageHandler(function(payload) {
  console.log('[firebase-messaging-sw.js] Nhận thông báo nền ', payload);
  const notificationTitle = 'Xin chào!';
  const notificationOptions = {
    body: payload.data.message || 'Chào bạn, đây là thông báo liên tục.',
    icon: '/path/to/icon.png' // Cập nhật đường dẫn icon nếu cần
  };
  return self.registration.showNotification(notificationTitle, notificationOptions);
});
