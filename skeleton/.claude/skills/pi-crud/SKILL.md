---
name: pi-crud
description: Add something this PromptIgniter app stores and manages, such as clients, invoices, products or bookings, with list, view, add, edit and delete screens. Also use to add fields to one that exists.
---

# Add something the app manages

`example/` holds a complete, tested set of files for "clients". Read all of it before you write anything, then produce the same shape for what the user asked for. If this app already has a resource, match that where the two differ.

## 1. Look first

Read `igniter.json`, `app/routes.php`, `app/views/layout.twig` and the models in `app/Models/`. Look for things the new one should link to: if clients exist and the user asks for invoices, an invoice almost certainly belongs to a client.

If the resource already exists, this is a change: see "Adding fields later".

## 2. Choose the fields

Use the fields the user gave. If they gave none, pick a small sensible set, build it, and say what you picked. Ask first only when a wrong guess would be expensive to undo, such as what belongs to what.

| Kind of value | Column | Rule | Notes |
|---|---|---|---|
| Short text | `string` | `string\|max:255` | |
| Long text | `text` | `string\|max:5000` | `form.textarea` |
| Money | `integer`, in pence or cents | `numeric\|decimal:0,2\|min:0\|max:9999999` | Convert with `(int) round($value * 100)`. Never store it as a float. Fill the form with `(invoice.amount / 100)\|number_format(2, '.', '')` |
| Date | `date` | `date_format:Y-m-d` | Cast to `date:Y-m-d`, input `type: 'date'` |
| Fixed choices | `string` | `Rule::in(array_keys(Invoice::STATUSES))` | Keep `['draft' => 'Draft', ...]` as a constant on the model |
| Belongs to | `foreignId('client_id')->constrained()` | `required\|integer\|exists:clients,id` | See "Links between things" |

Start every rule with `required` or `nullable`, and make the column nullable to match. Give `validate()` a third argument to name fields people wouldn't recognise in an error: `['client_id' => 'client', 'due_on' => 'due date']`.

## 3. Write the files

| Example | Goes to |
|---|---|
| `2026_01_31_001_create_clients.php` | `app/migrations/`, with today's date |
| `Client.php` | `app/Models/` |
| `ClientController.php` | `app/Controllers/` |
| `routes.php` | lines added to `app/routes.php` |
| `index.twig`, `show.twig`, `form.twig` | `app/views/clients/` |
| `ClientTest.php` | `tests/` |

Also add the list page to the `<nav>` in `layout.twig`. Leave out screens the user said they don't want.

## Links between things

For "an invoice belongs to a client":

- Add `client()` to `Invoice` returning `$this->belongsTo(Client::class)`, and `invoices()` to `Client` returning `$this->hasMany(Invoice::class)`.
- Load links up front in lists: `Invoice::query()->with('client')`. In development, a list that forgets this throws an error.
- Offer the choice with `form.select('client_id', 'Client', clients, invoice.client_id)`, passing `Client::query()->orderBy('name')->pluck('name', 'id')->all()`.
- Show a client's invoices on the client's page.
- The database refuses to delete a client that has invoices. In `ClientController::delete`, check first and redirect back to the client with a message saying why. Don't delete the invoices along with it unless the user asks.
- If there are no clients yet, the invoice form should say so and link to adding one.

## If the app has accounts

When `app/Auth/Auth.php` exists, put the new routes inside the `RequireLogin` guard and the menu link inside `{% if user() %}`. If other resources belong to a user, this one does too: follow "Make records private to each person" in `../pi-auth/SKILL.md`, with `user_id` in the first migration and not nullable, and add an ownership test.

## Twig traps

- An empty date passed to `|date` prints today. Write `invoice.due_on ? invoice.due_on|date('j M Y') : '–'`.
- Model methods need brackets: `{{ invoice.isOverdue() }}`.

## 4. Check it

1. Test each screen as `ClientTest` does: listing, adding, a mistake, editing, deleting. Put at least two rows in the list test, or a missing `with()` goes unnoticed. Test anything special you added, such as money conversion or a refused delete.
2. Run `composer test`, then `php ignite backup` and `php ignite migrate`.
3. With `php ignite serve` running, load the list and the add form. Don't leave made-up records in the user's database. Stop the server if you started it.

## 5. Finish

Add to `story` in `igniter.json`. Tell the user the URL, the fields you chose and anything you assumed.

If the app has no login yet, say plainly that anyone who can open it can see and change these records, so it needs one before going online. `pi-auth` adds it.

## Adding fields later

Write a new migration using `$schema->table(...)`; never edit one that has run. New columns must be nullable or have a default, because rows may already exist. Then update `$fillable`, the rules, the form, the show page, the list if it helps, and the test.
