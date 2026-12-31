---
name: pi-mail
description: Let this PromptIgniter app send email, and add "forgot password" links if it has user accounts. Use for password resets, email setup, or sending notifications, receipts or invoices by email.
---

# Send email

`example/` holds a complete, tested set of files. Read all of it, then copy the files as they are.

## 1. Look first

Read `igniter.json`, `config.php`, `app/routes.php` and `app/Auth/` if it exists. If `app/Mail/Mailer.php` exists, email is already set up: skip to "Sending something else".

If `core/App.php` has no `loadEnvironment` method, this app was made with an older PromptIgniter. Stop and tell the user its core needs updating first.

## 2. Set up email

1. Run `composer require symfony/mailer`.
2. Copy `Mailer.php` to `app/Mail/` and `FakeMailer.php` to `tests/`.
3. Merge `config.php` into `config.php`, and add `env.example` to the end of `.env.example`.

There is nothing to configure yet. Under `php ignite serve`, emails are saved as text files in `storage/mail`.

## 3. Add "forgot password"

Do this if the app has accounts, unless the user only wanted something else.

First check that `app/Auth/Auth.php` has `mark()` and `changePassword()`, and that `app/Auth/PasswordRules.php` exists. If not, bring `app/Auth/`, `RegisterController.php` and `tests/LogsIn.php` in line with `../pi-auth/example/`, keeping any changes made for this app. Everyone will need to log in again.

| Example | Goes to |
|---|---|
| `2026_01_31_001_create_password_resets.php` | `app/migrations/`, with today's date, after the users migration |
| `PasswordReset.php` | `app/Auth/` |
| `PasswordResetController.php` | `app/Controllers/` |
| `forgot-password.twig`, `reset-password.twig` | `app/views/auth/` |
| `reset-password.txt.twig` | `app/views/emails/` |
| `routes.php` | merged into `app/routes.php` |
| `PasswordResetTest.php` | `tests/` |

Add a "Forgot your password?" link to `password.forgot` in `app/views/auth/login.twig`.

## Sending something else

Write the email as `app/views/emails/<name>.txt.twig`, then call `$mailer->send($to, $subject, '<name>', $data)`.

- Link with `full_url('route.name')`. `url()` gives a path, which doesn't work in an email.
- Send only from a POST, never because someone opened a page.
- Sending can fail. Catch the error, log it, and tell the person their email wasn't sent. Save their work first, so a mail problem never loses it.
- Only send to an address the user owns or chose. If visitors can type any address, limit how often, or the app becomes a way to send spam.
- The page waits while an email sends. For more than a few at once, tell the user this needs a queue, which PromptIgniter doesn't have.
- Test with `FakeMailer`: who it went to, and what it said.

## 4. Check it

1. Run `composer test`, then `php ignite backup` and `php ignite migrate`.
2. With `php ignite serve` running, load the pages you added. Stop the server if you started it.
3. Don't send a real email unless the user asks you to and gives you the address.

## 5. Finish

Add to `story` in `igniter.json`. Tell the user:

- where to read emails while developing (`storage/mail`)
- that sending for real needs an account with an email provider. They put its details in `.env` as `MAILER_DSN` and `MAIL_FROM`. Ask them to type the password into `.env` themselves, not into the chat
- that providers need the sending domain verified, or emails land in spam
- that `APP_URL` must be right on the live site, or the links in emails won't work
