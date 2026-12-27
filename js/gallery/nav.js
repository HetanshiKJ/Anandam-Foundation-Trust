// Mobile menu for gallery pages (js/index.js only works on the homepage).
(() => {
  const button = document.querySelector('.hamburger');
  const menu = document.querySelector('.mobile-menu');
  if (!button || !menu) return;
  let open = false;
  button.addEventListener('click', () => {
    open = !open;
    menu.style.display = open ? 'flex' : 'none';
    button.style.color = open ? 'var(--dpink)' : 'var(--black)';
  });
})();
