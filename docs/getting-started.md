# Getting started

Goal: clone the repo and land on a working local Throughline with a ranked job feed.

You need Git and Docker (Docker Desktop 4.30+) or Podman with Compose. PHP, Node, Postgres, Redis and Poppler run in containers.

## Start it

```bash
git clone https://github.com/digitalseraph/throughline.git
cd throughline
docker compose up
```

The first start downloads the packages. Then open http://localhost:8000 and sign in with the login at the top of `compose.yaml`. A made-up job search is already there.

This starts the PHP server, Vite with live reload (5173), the queue listener, Reverb for real-time updates (8080), Postgres with pgvector and Redis.

## Add your API keys

Resumes are parsed and jobs are ranked only with keys of your own. `.env` is not used. Create `compose.override.yaml`, which git ignores:

```yaml
services:
  app:
    environment:
      OPENAI_API_KEY: sk-...your-key...
      ANTHROPIC_API_KEY: sk-ant-...your-key...
```

Then run `docker compose up` again, and turn on `rerank_enabled` under Admin > Settings. See the [external accounts guide](external-accounts-setup.md) if you haven't obtained the keys yet.

## First run: create an account

1. Click **Register** (or use the Google / GitHub OAuth buttons if you've configured those — see [external accounts](external-accounts-setup.md)).
2. Fill in name / email / password. The local owner is already an **admin**, which you need for the admin UI.
3. You're redirected to the dashboard.

## Sanity check: full flow

1. Navigate to **Resumes** in the left nav. Upload a PDF or DOCX of your resume.
2. Wait a moment — the page surfaces "Ready to match" when parsing + embedding complete (Reverb pushes the update; if you're running without Reverb for some reason, a 30-second fallback poll also catches it).
3. Navigate to **Search profiles** → **New profile**. Pick the resume, give the profile a name, set `remote_mode`, save.
4. Navigate to **Admin → Sources** (as the local owner). Click "Fetch now" on one of the seeded Greenhouse boards (Stripe is safe). Wait ~30 seconds for the ingestion pipeline to pull jobs.
5. Go back to your profile's feed via the **View feed** link. You should see ranked job cards with Claude-generated rationale, fit scores, and gap chips.
6. Click **Save** on a card. Open **Applications** in the nav. The saved job appears in the Saved column of the kanban.

If everything works, you're all set.

## Running tests

```bash
docker compose run --rm test          # build and all PHP tests
docker compose run --rm test <file>   # only some PHP tests
docker compose run --rm e2e           # the browser test
```

The spec drives the full happy path: register → upload resume → create profile → view feed with stage-2 assertions → save to kanban → admin dashboard smoke.

## What if something doesn't work?

- **A port is in use** - choose others: `WEB_PORT=8001 VITE_PORT=5174 WS_PORT=8081 docker compose up`.
- **Parsing never completes** - it needs both API keys, see above. `docker compose logs app` shows the queue.
- **Feed empty** — confirm you seeded `job_sources`, fetched at least one source manually via the admin UI, and waited for the embed + fan-out queue jobs to complete.

More troubleshooting lives in the [operations doc](operations.md) runbook section.

## Next steps

- Read the [user guide](user-guide.md) to learn what every feature does.
- Read the [admin guide](admin-guide.md) to see what `/admin` gives you.
- For full functionality (OAuth sign-in, all 8 ingestion drivers, email reminders), walk through the [external accounts guide](external-accounts-setup.md).
