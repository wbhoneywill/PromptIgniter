---
name: pi-deploy
description: Put this PromptIgniter app online, or update one that already is. Use for deployment, hosting, going live, domains and HTTPS, or backups of the live site.
---

# Put the app online

The default is one server running Docker. The web server inside the container gets its own HTTPS certificate, and the database is a file on that server. It suits a first launch, and most small apps after that.

**Never touch a server, buy anything, change DNS or publish code without the user agreeing to that specific step.** Preparing files here is fine.

## 1. Look first

Read `igniter.json`, `config.php` and `.env.example`. If `compose.yaml` exists, skip to "Updating a live app" or whatever was asked.

If `php ignite list` doesn't show `backup` and `check`, this app was made with an older PromptIgniter. Stop and tell the user its core needs updating first.

Find out where it is going:

- **A server of their own, or nowhere chosen yet:** use this skill. They need a small Linux server with Docker, and a domain name.
- **A platform that runs containers:** the `Dockerfile` works, but `/app/storage` must be a persistent disk the `app` user can write to. Without one, every deployment erases the database. The platform usually handles HTTPS: set `DOMAIN` to `:80` or the port it gives you, and set `TRUSTED_PROXIES`. Read its current documentation.
- **Shared PHP hosting:** possible if it has PHP 8.3+, lets you point the domain at the `public` folder, and gives you SSH. If the domain can't point at `public`, don't use it: the database would be downloadable.
- **Serverless hosting:** not suitable. SQLite needs a disk that stays.

## 2. Check the app is ready

1. Run `composer test`.
2. If anyone can change data without logging in, say so clearly and suggest `pi-auth` before going further.
3. Make sure `composer.lock` is committed and `.env` isn't. Search the Git history for passwords and keys if the code will be public.

## 3. Add the files

Copy `Dockerfile`, `start.sh`, `Caddyfile` and `compose.yaml` to the project's top folder. Copy `dockerignore` to `.dockerignore`, and add `env.example` to the end of `.env.example`.

Set `PHP_VERSION` in the `Dockerfile` to the version here: `php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;'`

If Docker is on this machine, run `docker compose build` and fix anything that fails. If it isn't, say the build is untested.

## 4. Go live

Give the user these steps, or do them over SSH if they ask you to and agree to each one:

1. Point the domain's DNS `A` record at the server. Wait until it resolves, or the certificate request fails.
2. Open ports 80 and 443, and keep SSH open.
3. Put the code on the server with `git clone`.
4. Create `.env` beside `compose.yaml` with `DOMAIN` and `APP_URL`, plus `MAILER_DSN` and `MAIL_FROM` if the app sends email. The user types the secrets in. Run `chmod 600 .env`. Don't set `APP_DEBUG`.
5. Run `docker compose up -d --build`.

## 5. Check the live site

- `docker compose logs app` shows `Ready.` and no errors
- `https://` loads, and `http://` redirects to it
- `/.env`, `/igniter.json` and `/storage/app.sqlite` all return 404
- a missing page shows the plain error page, with no code in it
- registering and logging in work, if the app has accounts. If only the owner can register, they do it now

## Updating a live app

On the server: `git pull && docker compose up -d --build`. It backs up the database, runs new migrations and restarts, with a few seconds offline.

To undo an update, go back to the previous commit and rebuild. If a migration changed the data, the backup made at startup has to be restored too, which loses anything saved since. Confirm with the user first.

**Never run `docker compose down -v`.** The `-v` deletes the database and every backup.

## Backups

Each start makes a backup, and so does `docker compose exec app php ignite backup`. The newest 14 are kept. Offer a daily cron job for it.

These sit on the same server, so they don't survive losing it. Tell the user to copy them elsewhere regularly:
`docker compose cp app:/app/storage/backups ./backups`

## Finish

Add to `story` in `igniter.json`, without server addresses or other private details. Tell the user the address, how to update, how to see the logs, and that copying backups off the server is up to them.
