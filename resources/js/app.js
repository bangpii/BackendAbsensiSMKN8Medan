import '../css/app.css';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

// 🔥 SETUP ECHO (REVERB)
window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT,
    forceTLS: false,
    enabledTransports: ['ws'],
});

// 🔥 LOG FUNCTION
function addLog(type, message) {
    const logs = document.getElementById('logs');

    const log = document.createElement('div');

    let color = 'text-green-400';

    if (type === 'POST') color = 'text-yellow-400';
    if (type === 'ERROR') color = 'text-red-500';

    log.className = color;

    log.innerText = `[${new Date().toLocaleTimeString()}] ${type} - ${message}`;

    logs.prepend(log);
}

// 🔥 LISTEN REALTIME EVENT
window.Echo.channel('auth-channel')
    .listen('.auth.event', (e) => {

        let type = 'GET';

        if (e.type === 'login') type = 'POST';
        if (e.type === 'logout') type = 'POST';
        if (e.type === 'online') type = 'GET';
        if (e.type === 'offline') type = 'ERROR';

        addLog(type, `${e.user.name} (${e.type})`);
    });

// 🔥 TEST LOG (biar langsung keliatan)
addLog('GET', 'System Ready...');
