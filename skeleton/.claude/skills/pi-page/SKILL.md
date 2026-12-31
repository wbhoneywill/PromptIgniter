---
name: pi-page
description: Add a page to this PromptIgniter app, such as about, pricing, contact details or a landing page. Use when the user wants a new page or screen that doesn't store data.
---

# Add a page

1. **Look first.** Read `igniter.json`, `app/routes.php`, `app/views/layout.twig` and one existing page, so the new one matches. If the path is already taken, ask whether to change that page instead.

2. **Decide the details yourself**: path, route name, title. Ask only for facts you can't know and that the page depends on, such as real prices. Don't invent facts about the user's business, customers or team. Where you need one, write an obvious placeholder like `[Your founding story]` and list the placeholders when you finish.

3. **Write the page** (`About` as the example):
   - `app/Controllers/AboutController.php`, with a `show(View $view): string` method
   - `app/views/about.twig`, extending `layout.twig`, with a `title` block (`About · {{ app_name }}`) and one `<h1>`
   - a route: `$router->get('/about', [AboutController::class, 'show'], 'about');`
   - a link in the layout's `<nav>`, unless the page doesn't belong in the main menu

   Reuse the classes in `public/css/app.css` (`lead`, `card`, `grid`, `button`). Add CSS only when they don't cover it.

4. **Test it.** Add `tests/AboutTest.php`, checking that the page returns 200 and shows its main content. Run `composer test`.

5. **See it.** Request the page from `php ignite serve` and check the response. Take a screenshot if you have a browser tool. Stop the server if you started it.

6. **Record it** in `story` in `igniter.json`, then tell the user the URL and any placeholders left to fill in.

A page with a form that saves something is more than this skill covers: it needs a model, a migration and validation. Follow `CLAUDE.md` for those parts.
