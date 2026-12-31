---
name: pi-auth
description: Add user accounts to this PromptIgniter app, with register, login and logout, and put pages behind the login. Use for authentication, sign-up, members-only pages, or making records private to each user.
---

# Add user accounts

`example/` holds a complete, tested set of files. This is security code: read all of it, then copy the files as they are. Change them only where the user's request needs it.

## 1. Look first

Read `igniter.json`, `app/routes.php`, `app/boot.php`, `app/views/layout.twig` and the models. If `app/Auth/Auth.php` exists, accounts are already set up: skip to the part the user is asking for.

## 2. Settle two things

Work these out from the request and the app. If either is unclear, ask both together, because a wrong guess exposes someone's data.

- **Who can register?** Anyone, as in a SaaS app, or only the owner, as in a private admin tool.
- **Who sees which records?** Each person sees only their own, or everyone logged in shares them all. If anyone can register, records should be private to each person.

## 3. Copy the files

| Example | Goes to |
|---|---|
| `2026_01_31_001_create_users.php` | `app/migrations/`, with today's date |
| `User.php` | `app/Models/` |
| `Auth.php`, `RequireLogin.php`, `GuestsOnly.php` | `app/Auth/` |
| `LoginController.php`, `RegisterController.php` | `app/Controllers/` |
| `login.twig`, `register.twig` | `app/views/auth/` |
| `LogsIn.php`, `AuthTest.php` | `tests/` |
| `boot.php`, `routes.php`, `nav.twig` | merged into `app/boot.php`, `app/routes.php` and the `<nav>` in `layout.twig` |

**If only the owner can register:** at the start of both methods in `RegisterController`, add `if (User::query()->exists()) { throw new HttpException(403, 'Registration is closed.'); }`. Remove the register links from the menu and login page, and test it. Tell the user to register before the app goes online, because the first person to do so becomes the owner.

## 4. Put pages behind the login

Move their routes inside the `RequireLogin` guard, and move their menu links inside `{% if user() %}`. Protect every route for a resource, not only its list. Leave the home page and marketing pages public.

Existing tests for those pages now need `use LogsIn;` and `$this->logIn();`.

## 5. Make records private to each person

Skip this if everyone shares the records. Otherwise, for **every** resource:

1. **Migration:** add the owner, and make "unique" mean unique for that person:
   ```php
   $schema->table('clients', function (Blueprint $table): void {
       $table->foreignId('user_id')->nullable()->constrained();
       $table->dropUnique(['email']);
       $table->unique(['user_id', 'email']);
   });
   ```
2. **User model:** add `clients()` returning `$this->hasMany(Client::class)`.
3. **Controller:** take `private Auth $auth` in the constructor, and replace every `Client::query()` with `$this->auth->requireUser()->clients()`. That covers reading, creating, editing and deleting.
4. **Rules:** add `->where('user_id', $this->auth->requireUser()->id)` to every `Rule::unique` and `Rule::exists`. Replace `exists:clients,id` with `Rule::exists('clients', 'id')->where(...)`, or someone could attach an invoice to another person's client.
5. **Choices** in select boxes come from the user's own records too.
6. **Never** put `user_id` in `$fillable` or read it from a form.
7. **Test:** adapt `OwnershipTest.php` to cover every resource.

Finish by searching the controllers for `::query()`. Each one left needs a reason.

Records that existed before now have no owner, so nobody sees them. Tell the user how many there are and offer to assign them to an account. Don't assign them without asking.

## 6. Check it

1. Run `composer test`.
2. If `storage/app.sqlite` has data in it, copy it to `storage/app.backup.sqlite` before running `php ignite migrate`.
3. With `php ignite serve` running, check that a protected page redirects to `/login`. Don't create accounts in the user's database. Stop the server if you started it.

## 7. Finish

Add to `story` in `igniter.json`. Tell the user which pages need a login, who can see what, and these limits:

- There is no "forgot password" yet, because the app can't send email. It also doesn't check that an email address belongs to the person registering.
- Online, the app must run over HTTPS. Behind a proxy or load balancer, trusted proxies also need setting up in `public/index.php` with `Request::setTrustedProxies()`; without it, login limits treat all visitors as one address.
