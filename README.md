# π PromptIgniter

**The PHP framework you build with prompts.** Made for [Claude Code](https://claude.com/claude-code).

Most frameworks give you modules to install. PromptIgniter gives you a tiny core and a set of Claude skills. Ask for a feature, and Claude writes it into your app as plain PHP that you own and can read.

> This is an experiment, made for fun. Read the code before you put it in front of real users.

## Start an app

You need PHP 8.3+ with SQLite, Composer and Claude Code. Open Claude Code in an empty folder and say:

```
Create a new app called Invoicer using https://github.com/wbhoneywill/PromptIgniter
```

Then keep going:

```
Add an about page that tells our story
Add clients with a name, email and phone number
Add invoices for those clients
Add user accounts, so people only see their own clients and invoices
Let people reset a forgotten password by email
Add an API for clients
Get this ready to go online
```

Run `php ignite serve` to see it, and `php ignite story` to see the prompts that built it.

## Skills

| Skill | What it does | Status |
|---|---|---|
| `pi-new` | Creates an app and gets it running | Ready |
| `pi-page` | Adds a page, its route, menu link and test | Ready |
| `pi-crud` | Adds something to manage, with list, view, add, edit and delete | Ready |
| `pi-auth` | Adds register, login and logout, and keeps each person's records private | Ready |
| `pi-mail` | Sends email, and adds "forgot password" links | Ready |
| `pi-api` | Adds a JSON API with personal access tokens | Ready |
| `pi-deploy` | Puts the app online with Docker, HTTPS and backups | Ready, but its Docker build is untested |

## What's inside

The core is a few hundred lines in [`skeleton/core`](skeleton/core), standing on parts you already know: Symfony's routing, HTTP and console components, Laravel's container, Eloquent and validation, and Twig. It uses SQLite, so there is no database to set up.

## If you're an agent

To create an app, follow [`skills/pi-new/SKILL.md`](skills/pi-new/SKILL.md). To work on an existing app, follow the `CLAUDE.md` in that app and the skills in its `.claude/skills/` folder.

To work on PromptIgniter itself: the framework and starter app live in `skeleton/`. Run `composer install && composer test` there.

## Licence

MIT. Inspired by CodeIgniter, but not affiliated with it, or with Anthropic.
