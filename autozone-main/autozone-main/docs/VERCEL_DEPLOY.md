# Deploying This Project To Vercel

This repository can run on Vercel using the community PHP runtime plus a single front-controller function.

## What was added

- `vercel.json` for runtime/build/routing config
- `api/index.php` as the Vercel serverless entrypoint
- Environment-variable support in `config/app.php`

## 1) Prerequisites

- Vercel account
- A managed MySQL/MariaDB database reachable from the public internet
  - Examples: PlanetScale, Aiven MySQL, Railway MySQL, Neon with MySQL-compatible proxy

## 2) Push repository

Push this repository to GitHub, then import it in Vercel.

## 3) Project settings (Build)

The repository includes these defaults in `vercel.json`:

- Install command: `pnpm install --frozen-lockfile`
- Build command: `pnpm build`

This compiles Vite assets into `public/build` during deployment.

## 4) Add environment variables in Vercel

Set these in Project Settings -> Environment Variables:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://your-domain.vercel.app` (or your custom domain)
- `DB_HOST=...`
- `DB_PORT=3306` (or your provider's port)
- `DB_USER=...`
- `DB_PASS=...`
- `DB_NAME=...`
- `DB_CHARSET=utf8mb4`

Optional (if used by your app):

- `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM`, `SMTP_FROM_NAME`, `SMTP_SECURE`
- `PAYMONGO_SECRET_KEY`, `PAYMONGO_PUBLIC_KEY`, `PAYMONGO_WEBHOOK_SECRET`

## 5) Run database migrations

Do not run migrations from Vercel runtime requests.

Run migrations once from your local machine or CI against the same hosted DB:

```powershell
pnpm db:sync
```

or

```powershell
C:\xampp\php\php.exe migrate.php up
```

## 6) Deploy

After setting env vars, trigger a deployment from Vercel.

## Important serverless notes

- Local file writes are ephemeral/read-only except `/tmp`.
- Feature impact in this codebase:
  - Profile image uploads currently target `assets/images/staff_profiles/...` and will fail on Vercel unless moved to object storage.
  - Recommended fix: store uploads in S3, Cloudinary, or Vercel Blob and save only URLs in DB.

## Local verification with Vercel CLI

```powershell
vercel login
vercel dev
```

Then open the local URL shown by Vercel CLI.
