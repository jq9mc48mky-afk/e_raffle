# E-Raffle

Lightweight PHP + Bootstrap 5.3.8 raffle system for importing participants, controlling draws, and projecting a display-only stage view.

## Features
- CSV import optimized for large participant lists (11k+ entries).
- Prize tiers with enforced ordering and branch-class rules.
- Display-only stage screen with broadcast cues and animations.
- Export winners to Excel-compatible CSV.

## Requirements
- PHP 8+
- SQLite (bundled with PHP)

## Quick Start
1. Start a local PHP server:
   ```bash
   php -S localhost:8000
   ```
2. Open the controller at [http://localhost:8000/index.php](http://localhost:8000/index.php)
3. Open the stage display at [http://localhost:8000/stage.php](http://localhost:8000/stage.php)

## CSV Template
Headers must be exactly:
```
Name,Branch,Loan,E-Raffle ID
```

## Notes
- Major Prize draws Class B first (4 winners), then Class A (6 winners).
- Grand Prize and Major Prize allow previous lower-tier winners to keep the highest prize.
- Lower-tier prizes can be redrawn after the Grand Prize if any slots were vacated.
