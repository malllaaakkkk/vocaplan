# SpeakPlan API Notes

SpeakPlan exposes JSON endpoints under `/api/*`. All mutating requests require a valid CSRF token sent as `X-CSRF-TOKEN`.

## Bootstrap

```http
GET /api/bootstrap?date=YYYY-MM-DD
```

Returns the signed-in user, planner, tasks, journal, categories, priorities, themes, weekly summary, and a fresh CSRF token for the selected date.

## AI Task Extraction

```http
POST /api/ai/extract-tasks
Content-Type: application/json
X-CSRF-TOKEN: <token>

{
  "transcript": "Study linear algebra for 1 hour then take edX courses for 2 hours",
  "planner_date": "2026-06-28"
}
```

Uses the configured AI provider to convert a natural language voice note into saved planner tasks. Gemini is the default provider.

Relevant `.env` values:

```env
AI_PROVIDER=gemini
GEMINI_API_KEY=your_gemini_api_key_here
GEMINI_MODEL=gemini-2.5-flash-lite
```

If the provider fails, no local fallback tasks are saved. This prevents inaccurate tasks from being created silently.

## Tasks

```http
POST /api/tasks
PUT /api/tasks/{id}
DELETE /api/tasks/{id}
POST /api/tasks/{id}/move-tomorrow
```

Tasks can include title, description, category, priority, planner date, duration, due time, link, notes, status, and Pomodoro settings.

Past days are read-only for new task creation.

## Journal

```http
PUT /api/journal
```

Saves the journal body, transcript, mood, and date.

After successful AI task creation from the Voice Journal, the frontend clears the journal body and persists it empty for the selected date.

## Attachments

```http
POST /api/tasks/{id}/attachments
```

Uploads an image for a task. Images are limited to 5 MB.

## Search

```http
GET /api/search?q=&category_id=&priority_id=&date=
```

Searches the signed-in user's tasks.

## Theme

```http
POST /api/theme
```

Updates the user's selected theme.