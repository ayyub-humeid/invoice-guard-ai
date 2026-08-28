import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Make Pusher available globally for Laravel Echo.
(window as any).Pusher = Pusher;

// Enable pusher logging so you can see websocket connections in the console!
Pusher.logToConsole = true;
console.log('Echo is being initialized in bootstrap.ts!');

/**
 * Laravel Echo configured for Reverb (uses pusher-js transport).
 * Reverb env vars are exposed via Vite (VITE_REVERB_*).
 */
const echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
});

export default echo;
