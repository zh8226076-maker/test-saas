// Scripts for firebase and firebase messaging
importScripts('https://www.gstatic.com/firebasejs/10.13.2/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.13.2/firebase-messaging-compat.js');

// Initialize the Firebase app in the service worker by passing the generated config
firebase.initializeApp({
  apiKey: "AIzaSyDIUlZ_qALJFrElFpDPCyG7I6G5L82JDtY",
  authDomain: "guidemee-80e0f.firebaseapp.com",
  projectId: "guidemee-80e0f",
  storageBucket: "guidemee-80e0f.firebasestorage.app",
  messagingSenderId: "690745867339",
  appId: "1:690745867339:web:2d23da7fdddeee7f0c61ce",
  measurementId: "G-05G83SXWL1"
});

// Retrieve firebase messaging
const messaging = firebase.messaging();

// Notification click event handler
self.addEventListener('notificationclick', (event) => {
  console.log('[firebase-messaging-sw.js] Notification click received.', event.notification.data);
  event.notification.close();

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      for (const client of clientList) {
        if (client.url === event.notification.data.click_action && 'focus' in client) {
          return client.focus();
        }
      }
      if (clients.openWindow) {
        return clients.openWindow(event.notification.data.click_action);
      }
    })
  );
});

// Background message handler
messaging.onBackgroundMessage(function (payload) {
  console.log('[firebase-messaging-sw.js] Received background message:', payload);

  // Customize notification here
  const notificationTitle = payload.notification?.title || '通知';
  const notificationOptions = {
    body: payload.notification?.body || '您有新的通知',
    icon: payload.notification?.icon || '/logo.png',
    data: {
      click_action: payload.notification?.click_action || '/store/login',
      ...payload.data
    }
  };

  // self.registration.showNotification(notificationTitle, notificationOptions);
});

// Foreground message handler
messaging.onMessage(function (payload) {
  console.log('[firebase-messaging-sw.js] Foreground message received:', payload);

  const notificationTitle = payload.notification?.title || '通知';
  const notificationOptions = {
    body: payload.notification?.body || '您有新的通知',
    icon: payload.notification?.icon || '/logo.png',
    data: {
      click_action: payload.notification?.click_action || '/',
      ...payload.data
    }
  };

  // Show notification
  if (Notification.permission === 'granted') {
    self.registration.showNotification(notificationTitle, notificationOptions);
  }
});
