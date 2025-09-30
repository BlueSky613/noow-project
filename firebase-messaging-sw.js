importScripts('https://www.gstatic.com/firebasejs/8.3.2/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/8.3.2/firebase-messaging.js');

firebase.initializeApp({
    apiKey: "83e8ad1480447da0889f9ea3be9dead3e1105e1b",
    authDomain: "noow-a9a8a.firebaseapp.com",
    projectId: "noow-a9a8a",
    storageBucket: "noow-a9a8a.firebasestorage.app",
    messagingSenderId: "331872136242",
    appId: "1:331872136242:web:90fd561e3845269af2e02b",
    measurementId: "G-X8TJ4KNNHR"
});

const messaging = firebase.messaging();
messaging.setBackgroundMessageHandler(function (payload) {
    return self.registration.showNotification(payload.data.title, {
        body: payload.data.body ? payload.data.body : '',
        icon: payload.data.icon ? payload.data.icon : ''
    });
});