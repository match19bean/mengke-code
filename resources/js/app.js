import '../css/app.css';
import 'flowbite';
import 'material-symbols';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';
import './bootstrap.js';

if ('serviceWorker' in navigator) {
  window.addEventListener('load', async () => {
    const isLocalhost = ['localhost', '127.0.0.1'].includes(window.location.hostname);
    if (!window.isSecureContext && !isLocalhost) {
      console.warn('Service worker skipped: insecure context.');
      return;
    }
    try {
      await navigator.serviceWorker.register('/service-worker.js');
    } catch (error) {
      console.error('Service worker registration failed:', error);
    }
  });
}
