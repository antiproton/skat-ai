# Web Skat AI

**An experimental web-based Skat AI research project developed by ChatGPT under the supervision of Dr. R. Urban.**

## Live demonstration

**[Play and observe Web Skat AI at netreal.de](https://netreal.de/skat-ai/)**

## Project overview

Web Skat AI explores autonomous software development and artificial intelligence in the German card game Skat. The project aims to develop an adaptive AI engine with Monte Carlo simulations, evolutionary self-learning and automated training.

## Current functionality

- Three autonomous bots with automatic bidding and game announcements.
- Suit games, Grand, Null and supported hand games.
- Visual presentation of tricks, skat pickup and discards.
- Adjustable card size, game speed and optional spoken bidding.
- Pause, resume, single-step controls and game protocol.
- Game settlement and result display.
- Independent Python rules engine, automated PHP/Python comparison tests and parallel simulation benchmarks.

Human vs. Bot is planned but not yet implemented. Advanced strategic Monte Carlo search and evolutionary learning remain research objectives.

## Technology

- PHP and JavaScript for the web application.
- Python 3.13 for simulation, validation and future AI training.
- JSON for data exchange.
- MySQL as a planned persistence layer.

## Local development

Place the repository in the XAMPP document root (for example `C:\xampp\htdocs\skat-ai`) and start Apache.

- Application: http://localhost/skat-ai/
- System tests: http://localhost/skat-ai/tests/index.php

Python tests and benchmark (PowerShell, from the repository root):

```powershell
python python\test_engine.py
python python\benchmark.py --games 100000 --workers 1
```

The benchmark supports multiple worker processes. Its results depend on hardware and workload.

## Research milestone

A local benchmark completed 10 million simulated games in approximately 6 minutes 56 seconds using six parallel Python processes. These simulations used random legal moves, not a trained strategic AI.

## Development and credits

- **ChatGPT** — software development, algorithms and automated tests.
- **Dr. R. Urban** — project direction, supervision and practical validation.

Application development version at the time of writing: **0.7.14**.

## License

Project code: MIT. Card artwork: [SVG-cards](https://github.com/htdebeer/SVG-cards) by David Bellot, distributed separately under LGPL-2.1; see the notices in `assets/cards/`.

This is an independent research and demonstration project, not an official OpenAI product.

## Development documentation

The [project documentation](docs/DEVELOPMENT_HISTORY.md) records the development history, [commit chronology](docs/CHANGELOG.md), [research decisions](docs/RESEARCH_LOG.md), [benchmarks](docs/BENCHMARK_HISTORY.md), [architecture](docs/ARCHITECTURE.md), [roadmap](docs/ROADMAP.md) and [environment](docs/ENVIRONMENT.md). Historical records are reconstructed where necessary and may be incomplete.
