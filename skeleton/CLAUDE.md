# PromptIgniter app

A small PHP app, built by prompting. `core/` is the framework, `app/` is this project. It is all plain PHP that belongs to the user.

## Commands

- `php ignite serve`: run it locally (add `--port=8001` if 8000 is taken)
- `php ignite migrate`: run new migrations
- `php ignite backup`: copy the database to `storage/backups`; run it before migrating real data
- `php ignite check`: look for problems before going online
- `php ignite routes`: list routes
- `php ignite story`: show the prompts that built the app
- `composer test`: run the tests

## Where things go

| What | Where |
|---|---|
| Routes | `app/routes.php`, every route named |
| Per-request setup | `app/boot.php` |
| Controllers | `app/Controllers/`, one per page or resource |
| Models | `app/Models/`, extending `PromptIgniter\Model` (Eloquent) |
| Migrations | `app/migrations/YYYY_MM_DD_NNN_what_it_does.php` |
| Templates | `app/views/`, Twig, extending `layout.twig` |
| Styles | `public/css/app.css`, reusing its variables and classes |
| Tests | `tests/`, extending `Tests\TestCase` |

## How it works

- Controller methods get what they type-hint (`View`, `Request`, `SessionInterface`, your own classes). Route placeholders arrive by name.
- Return a string for HTML, an array for JSON, or a Symfony `Response`. After a successful POST, `return $redirect->to('clients.show', ['id' => 1], 'Client added.')`; the layout shows the message once.
- `$data = $validator->validate($request, ['email' => 'required|email'])` uses Laravel's rules. If it fails, the visitor goes back to the form with errors and their input. This works because a form always posts to the URL that shows it: `GET /clients/new` and `POST /clients/new`.
- Build form fields with the macros in `app/views/forms.twig`. They handle labels, errors and refilling.
- `$router->guard(SomeGuard::class, function (Router $router): void { ... })` protects the routes inside it. The guard's `check()` returns null to continue or a `Response` to stop.
- Paths under `/api/` get JSON errors, a parsed JSON body, no browser session and no CSRF check. Protect them with a token guard; `pi-api` sets that up.
- Settings that differ between machines are environment variables, read only in `config.php`. Locally they can go in `.env`; list each one in `.env.example`.
- `full_url('name')` gives a complete address for emails. Templates named `*.txt.twig` are plain text.
- Constrain placeholders: `/posts/{id<\d+>}`.
- `throw new HttpException(403, 'Message')` shows an error page. `findOrFail()` gives a 404.
- A migration returns a function: `return fn (Builder $schema) => $schema->create('posts', function (Blueprint $table) { ... });`

## Rules

- Every POST form contains `{{ csrf_field() }}`. Never bypass the check.
- Leave Twig escaping on. Don't use `|raw` on anything a user could have typed.
- Never commit `.env`, or put a password or key anywhere else in the project.
- Validate input with `Validator` and save only what it returns. Query through Eloquent or bound parameters.
- If the app has accounts, new routes go behind `RequireLogin` unless they are meant to be public, and records with an owner are only ever reached through that user.
- Link with `url('route.name')`, not hard-coded paths.
- Don't edit `core/` to add a feature. If a feature truly needs it, tell the user why first.
- Don't edit a migration that has already run; add a new one.
- Prefer what is here to a new package.
- A feature is finished when it has a test and `composer test` passes.

## The story

`igniter.json` records how the app was built. Read it before adding a feature, so new work fits what is there. After finishing one, append to `story`:

```json
{
    "date": "2026-01-31",
    "skill": "pi-page",
    "prompt": "Add an about page",
    "result": "About page at /about, linked in the main menu"
}
```

`prompt` is the user's own words. This file gets published with the code, so leave out passwords, keys and private details. Use `"skill": "none"` when no skill was involved.
