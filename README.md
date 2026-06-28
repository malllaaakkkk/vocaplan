# VocaPlan

VocaPlan is an AI-assisted daily planning web application built with PHP, MySQL, and vanilla JavaScript. It helps users turn natural voice notes into structured daily tasks, track progress, manage timers, attach images, review history, and export planner data.

## Demo

![VocaPlan demo](docs/demo/vocaplan-demo.gif)

<details>
<summary>View screenshots</summary>

![Dashboard progress](docs/demo/screenshots/01-dashboard-progress.png)

![Task attachments](docs/demo/screenshots/02-task-attachments.png)

![Edit task](docs/demo/screenshots/03-edit-task.png)

![Calendar](docs/demo/screenshots/04-calendar.png)

![Search](docs/demo/screenshots/05-search.png)

![Profile](docs/demo/screenshots/06-profile.png)

![Voice Journal](docs/demo/screenshots/07-voice-journal.png)

</details>

## Overview

The application is designed around a simple workflow:

1. Select a planner date.
2. Type or record a voice note in the Voice Journal.
3. Click **Make Tasks**.
4. Gemini converts the note into organized planner tasks.
5. The journal is cleared after successful task creation so the next plan starts cleanly.

VocaPlan focuses on day-by-day planning. Past days are treated as history and are protected from accidental new task creation.

## Key Features

- User authentication: register, login, logout, remember me, forgot password, and email verification flow.
- Daily planner: separate tasks and journal for each date.
- Voice Journal: Web Speech API dictation with live text updates.
- AI task extraction: Google Gemini API converts natural language into structured tasks.
- Task management: create, edit, delete, complete, move to next day, set status, priority, category, duration, due time, notes, and links.
- Task attachments: image upload support with validation.
- Timer and Pomodoro: task timers for the current day only.
- Dashboard analytics: progress, study time, active category, upcoming tasks, notifications, and weekly summary chart.
- Calendar, history, and search: browse saved days and find tasks by keyword, category, date, or priority.
- Exports: CSV and Excel-compatible XLS task exports.
- Themes: multiple saved visual themes per user.

## AI Provider

VocaPlan uses Gemini by default.

```env
AI_PROVIDER=gemini
GEMINI_API_KEY=your_gemini_api_key_here
GEMINI_MODEL=gemini-2.5-flash-lite
```

OpenAI support is still available as an optional provider in the codebase, but it is not required for the default setup.

```env
AI_PROVIDER=openai
OPENAI_API_KEY=your_openai_api_key_here
OPENAI_MODEL=gpt-4.1-mini
```

Never commit real API keys. Use `.env` locally and keep `.env.example` as a safe template.

## Tech Stack

- Backend: PHP 8.2, custom MVC architecture
- Database: MySQL, PDO prepared statements
- Frontend: HTML, CSS, vanilla JavaScript
- Browser APIs: Web Speech API, Notifications API
- Libraries: Chart.js, FullCalendar, Lucide icons
- AI: Google Gemini API, optional OpenAI provider
- Security: password hashing, CSRF protection, server-side ownership checks, escaped output, and prepared SQL queries

## Project Structure

```text
vocaplan/
  app/
    Controllers/
    Core/
    Models/
    Services/
    Views/
  database/
    schema.sql
    seed.sql
  docs/
    API.md
  public/
    assets/
      css/styles.css
      js/app.js
    uploads/
    index.php
  routes/
    web.php
  scripts/
    lint.php
  storage/
  .env.example
  .gitignore
  composer.json
  README.md
```

## Installation

### Requirements

- PHP 8.2 or newer
- MySQL
- PHP extensions: `pdo`, `fileinfo`, `curl`
- Composer is optional, but useful for running scripts

### Setup

1. Clone the repository.

```bash
git clone https://github.com/malllaaakkkk/vocaplan.git
cd vocaplan
```

2. Create the local environment file.

```bash
cp .env.example .env
```

3. Update `.env` with your database credentials and Gemini API key.

```env
DB_DATABASE=vocaplan
DB_USERNAME=root
DB_PASSWORD=
GEMINI_API_KEY=your_gemini_api_key_here
```

4. Create and seed the database.

```bash
mysql -u root -p < database/schema.sql
mysql -u root -p vocaplan < database/seed.sql
```

If your MySQL root user has no password, omit `-p`.

5. Start the local server.

```bash
php -S 127.0.0.1:8080 -t public
```

Or use Composer:

```bash
composer run serve
```

6. Open the app.

```text
http://127.0.0.1:8080/login
```

## Useful Commands

Run PHP lint checks:

```bash
composer run lint
```

Run JavaScript syntax check:

```bash
node --check public/assets/js/app.js
```

## Security Notes

The following files and folders must not be committed:

- `.env`
- runtime logs
- session files
- uploaded user files
- local editor/system files

The repository includes `.gitignore` rules to keep these files out of Git.

If an API key is ever shared publicly, revoke it and create a new one.

## Current Status

- Gemini task extraction is working.
- Voice Journal clears after successful task creation.
- Past days are protected from new task creation.
- PDF export and weekly planning form were removed.
- CSV and Excel exports are available.

## License

MIT
