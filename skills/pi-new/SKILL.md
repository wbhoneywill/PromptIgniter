---
name: pi-new
description: Create a new PromptIgniter app. Use when someone asks for a new app, site or project using PromptIgniter or its GitHub repo.
---

# Create a new PromptIgniter app

1. **Settle the name and folder.** Take the name from the request. Use the current folder if it is empty (`.git` and `.claude` don't count); otherwise use a new subfolder named after the app. Ask only if there is no name.

2. **Get PromptIgniter.** If you are not already inside a copy of the repo, clone it to a temporary folder outside the project:

   ```
   git clone --depth 1 https://github.com/wbhoneywill/PromptIgniter <temp folder>
   ```

3. **Create the app.** The script is short; read it first if you want to know what it does.

   ```
   php <temp folder>/skills/pi-new/create.php <app folder> "<App name>"
   ```

   It needs PHP 8.3+ with `pdo_sqlite`, and Composer. If one is missing, tell the user and suggest how to install it. Don't change their PHP setup without asking.

   If it reports existing files, show the user the list and ask what to do. Don't delete anything to make room.

4. **Record the prompt.** Add the first entry to `story` in the app's `igniter.json`. The format is in the app's `CLAUDE.md`.

5. **Check it runs.** Start `php ignite serve` in the background, request the home page, confirm it returns 200 and contains the app name, then stop the server you started.

6. **Hand over.** Tell the user the app is ready, that `php ignite serve` starts it, and one or two things they could ask for next. If you created a subfolder, tell them to open Claude Code there so the app's skills load.

If the first request also describes features ("a new app called Invoicer with an about page"), carry on: read the new app's `CLAUDE.md` and the matching `SKILL.md` in its `.claude/skills/` folder, and follow them.
