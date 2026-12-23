// "Enroll Now" scrolls to the joining section and highlights it.
document.addEventListener('DOMContentLoaded', () => {
  const button = document.querySelector('.cp-btn--pink');
  const join = document.getElementById('join');
  if (!button || !join) return;

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  button.addEventListener('click', (event) => {
    event.preventDefault();
    join.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
    join.classList.remove('is-highlighted');
    void join.offsetWidth; // restarts the animation on repeat clicks
    join.classList.add('is-highlighted');
    join.querySelector('a').focus({ preventScroll: true });
  });
});
