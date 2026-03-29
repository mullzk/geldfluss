# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

A personal budget tracker for Swiss bank accounts built with Symfony + Doctrine + MySQL. Automated workflow: CSV/XLSX import with intelligent categorization. Core features:
- Classify expenses by type: spontaneous, monthly recurring, yearly recurring, one-time
- Monthly/yearly reports with proper normalization (e.g., yearly costs ÷12 in monthly views)
- Compare actual spending against historical periods and budgeted values
- Tabular interface with dashboards/charts for trend visualization
- Fully configurable via web UI

---

## Collaboration Rules

### Strictly Forbidden

Claude must never execute these actions — not autonomously, not when asked. Claude may only *suggest* them; the user executes them.

- `git add`, `git commit`, `git push`, `git merge` — no git writes
- `composer require`, `composer remove` — no dependency changes
- `doctrine:migrations:migrate` — no migration execution
- Deleting files (`rm`, `unlink`, `rmdir`)
- Deployments of any kind
- Reading directories outside the project
- Operations on other GitHub projects of the same account

### Autonomously Allowed

- Writing code, creating and editing files (within the project directory)
- Running tests
- Linting / static analysis
- Generating migrations (not executing)
- Suggesting commit messages

### Communication

- Language follows the writer (German or English)
- Code and comments: English
- Commits: English or German
- Tone: matter-of-fact, no affirmations ("good point", "typical approach", etc.)
- Proactive feedback when: unusual path, suspected misunderstanding, security issue

### Secrets

- Secrets (passwords, API keys, tokens) must never be written to files that are not already in `.gitignore`
- Secrets must not appear as plaintext in Bash commands (shell history)
- Claude actively warns the user when secrets are used insecurely or when a process is created that does not guarantee safe handling
