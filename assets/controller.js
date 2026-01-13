document.querySelectorAll('[data-roll-tier]').forEach((button) => {
  button.addEventListener('click', async () => {
    const tier = button.dataset.rollTier;
    button.disabled = true;
    try {
      await fetch(`broadcast.php?mode=start_roll&tier=${encodeURIComponent(tier)}`);
    } catch (error) {
      console.error(error);
    } finally {
      setTimeout(() => {
        button.disabled = false;
      }, 1000);
    }
  });
});
