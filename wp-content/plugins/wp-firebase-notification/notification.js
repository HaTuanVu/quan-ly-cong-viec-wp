// Cấu hình Firebase
var firebaseConfig = {
    apiKey: "AIzaSyAZ1ubI017_DuMoMFn7M8ePEM5zoHx2_gY",
    authDomain: "test-4f16e.firebaseapp.com",
    projectId: "test-4f16e",
    storageBucket: "test-4f16e.firebasestorage.app",
    messagingSenderId: "137682724520",
    appId: "1:137682724520:web:5af2363da9221ef289849d"
};

// Khởi tạo Firebase
firebase.initializeApp(firebaseConfig);
var messaging = firebase.messaging();

// Yêu cầu quyền và lấy token
messaging.requestPermission()
  .then(function() {
      return messaging.getToken();
  })
  .then(function(token) {
      console.log('Token nhận được:', token);
      // Gửi token về server qua AJAX để lưu trữ
      var xhr = new XMLHttpRequest();
      xhr.open("POST", "/wp-admin/admin-ajax.php", true);
      xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
      xhr.send("action=save_fcm_token&token=" + encodeURIComponent(token));
  })
  .catch(function(err) {
      console.error('Không thể lấy quyền thông báo:', err);
  });

// Đăng ký Service Worker
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/wp-content/plugins/wp-firebase-notification/firebase-messaging-sw.js')
    .then(function(registration) {
        messaging.useServiceWorker(registration);
        console.log('Service Worker đăng ký thành công:', registration);
    })
    .catch(function(err) {
        console.error('Service Worker đăng ký thất bại:', err);
    });
}
