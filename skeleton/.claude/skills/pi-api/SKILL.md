---
name: pi-api
description: Add a JSON API to this PromptIgniter app, with personal access tokens, for resources it already manages. Use when other programs, scripts or a mobile app need to read or change the app's data.
---

# Add a JSON API

`example/` holds a complete, tested API for "clients". Read all of it first. Copy the token files as they are, and adapt the client files for each resource.

## 1. Look first

Read `igniter.json`, `app/routes.php`, `app/Auth/`, the models and the web controllers.

- **No accounts?** An API needs to know who is asking. Say so, and offer to run `pi-auth` first. The exception is a read-only API of data that is already public.
- **No `$isApi` in `core/App.php`?** This app was made with an older PromptIgniter. Stop and tell the user its core needs updating first.
- **No `actAs()` in `app/Auth/Auth.php`?** Bring `app/Auth/`, `RegisterController.php` and `tests/LogsIn.php` in line with `../pi-auth/example/`, keeping any changes made for this app. Everyone will need to log in again.

If the user didn't say which resources, include all of those people manage in the app, and say so.

## 2. Add tokens (once per app)

| Example | Goes to |
|---|---|
| `2026_01_31_001_create_api_tokens.php` | `app/migrations/`, with today's date |
| `ApiToken.php` | `app/Models/` |
| `RequireToken.php` | `app/Auth/` |
| `ApiTokenController.php` | `app/Controllers/` |
| `api-tokens.twig` | `app/views/auth/` |
| `routes.php` | merged into `app/routes.php` |
| `UsesApi.php` | `tests/` |

Add `apiTokens()` to `User`, returning `$this->hasMany(ApiToken::class)`. Link to `tokens.index` in the menu for logged-in users.

## 3. Add each resource

1. **Share the rules.** Move them out of the web controller into `app/Input/ClientInput.php`, and use it from both: `$this->input->read($request)` to add, `$this->input->read($request, $client)` to edit. Web tests must still pass unchanged.
2. **Write the controller** in `app/Controllers/Api/`. Everything goes through `$this->auth->requireUser()`, exactly as on the web. If the app shares records between everyone, use the model's `query()` as the web controller does.
3. **List the fields** in `present()` by hand. Never return a model or `toArray()`.
4. **Copy the web's safeguards.** If the web page refuses to delete a client that has invoices, the API refuses too, with `throw new HttpException(409, '...')`.
5. **Test it** like `ClientApiTest`, including another person's records.

Money goes in and out as text such as `"19.99"`, matching the forms. Dates are `YYYY-MM-DD`. Say so in the docs.

## How it behaves

- Paths under `/api/` get JSON errors: `{"error": {"message": "...", "fields": {"email": "..."}}}`.
- They never see the browser's login and skip the CSRF check. That is only safe because of the token, so **every `/api/` route goes inside the `RequireToken` guard**, unless it is read-only and public.
- `PATCH` changes only the fields sent.
- Each token gets 120 requests a minute.
- Browser code on other websites can't call it, because no CORS headers are sent. Add those only if the user needs it, for named sites.

## 4. Document it

Write `API.md`: how to get a token, then each address with a `curl` example, its fields and possible errors. Use `$TOKEN` in examples, never a real one.

## 5. Check it

Run `composer test`, then `php ignite backup` and `php ignite migrate`. With `php ignite serve` running, check that `/api/clients` without a token returns 401. Stop the server if you started it.

## 6. Finish

Add to `story` in `igniter.json`. Tell the user where to create a token, one `curl` command to try, and that a token can do anything they can do in the API, so it should be kept private.
