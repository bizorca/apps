// PLYC Helm: copy buttons and confirm prompts. Everything else works without JavaScript.
document.addEventListener('click', async (ev) => {
  const b = ev.target.closest('button.copy[data-copy]');
  if (b) {
    const el = document.getElementById(b.dataset.copy);
    if (!el) return;
    try {
      await navigator.clipboard.writeText(el.value);
    } catch (e) {
      el.select();
      document.execCommand('copy');
    }
    const t = b.textContent;
    b.textContent = 'Copied';
    setTimeout(() => { b.textContent = t; }, 1400);
    return;
  }
  const c = ev.target.closest('[data-confirm]');
  if (c && !confirm(c.dataset.confirm)) ev.preventDefault();
});
