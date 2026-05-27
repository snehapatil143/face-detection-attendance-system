// App helpers: theme toggle and live clock
(function(){
  const root = document.documentElement;
  const THEME_KEY = 'app_theme';
  function applyTheme(t){ root.setAttribute('data-bs-theme', t); }
  function initTheme(){
    const saved = localStorage.getItem(THEME_KEY);
    const t = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    applyTheme(t);
  }
  function toggleTheme(){
    const curr = root.getAttribute('data-bs-theme') || 'light';
    const t = curr === 'light' ? 'dark' : 'light';
    applyTheme(t); localStorage.setItem(THEME_KEY, t);
    const icon = document.querySelector('#themeToggle i');
    if (icon) { icon.className = t === 'dark' ? 'bi bi-sun' : 'bi bi-moon'; }
  }
  document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    const btn = document.getElementById('themeToggle');
    if (btn) btn.addEventListener('click', toggleTheme);

    const clock = document.getElementById('liveClock');
    if (clock) {
      function tick(){
        const d = new Date();
        const hh = String(d.getHours()).padStart(2,'0');
        const mm = String(d.getMinutes()).padStart(2,'0');
        const ss = String(d.getSeconds()).padStart(2,'0');
        clock.textContent = `${hh}:${mm}:${ss}`;
      }
      tick(); setInterval(tick, 1000);
    }
  });
})();

