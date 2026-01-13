const banner = document.getElementById('prize-banner');
const statusEl = document.getElementById('stage-status');
const winnerEl = document.getElementById('stage-winner');
const branchEl = document.getElementById('stage-branch');

let lastState = null;

function setRolling(tier) {
  banner.textContent = prizeLabels[tier] ? prizeLabels[tier].toUpperCase() : 'DRAWING';
  banner.classList.add('rolling');
  statusEl.textContent = 'NOW DRAWING...';
  statusEl.classList.add('pulse');
  winnerEl.textContent = '';
  branchEl.textContent = '';
}

function setWinner(winner, tier) {
  banner.textContent = prizeLabels[tier] ? prizeLabels[tier].toUpperCase() : 'WINNER';
  banner.classList.remove('rolling');
  statusEl.textContent = 'WINNER';
  statusEl.classList.remove('pulse');
  winnerEl.textContent = winner.name;
  branchEl.textContent = `${winner.branch} · ${winner.loan}`;
  winnerEl.classList.add('reveal');
  setTimeout(() => winnerEl.classList.remove('reveal'), 1200);
}

function setIdle() {
  banner.textContent = 'READY TO DRAW';
  banner.classList.remove('rolling');
  statusEl.textContent = 'Awaiting next draw';
  statusEl.classList.remove('pulse');
  winnerEl.textContent = '';
  branchEl.textContent = '';
}

async function poll() {
  try {
    const response = await fetch('broadcast.php?mode=status');
    const data = await response.json();
    if (!lastState || data.updated_at !== lastState.updated_at || data.status !== lastState.status) {
      if (data.status === 'rolling') {
        setRolling(data.prize_tier);
      } else if (data.status === 'winner' && data.winner) {
        setWinner(data.winner, data.prize_tier);
      } else {
        setIdle();
      }
      lastState = data;
    }
  } catch (error) {
    console.error(error);
  }
}

poll();
setInterval(poll, 1200);
