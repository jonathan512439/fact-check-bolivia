import './bootstrap';

// JS global de la app
console.log('App JS cargado');

// Honeypot timestamp: set on load for any form using _hp_ts
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('input[name="_hp_ts"]').forEach(el => {
    if (!el.value) el.value = Math.floor(Date.now() / 1000);
  });
});
