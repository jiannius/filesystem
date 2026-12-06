---
name: jiannius-dev
description: "Work on an existing Jiannius Laravel project: fix a bug, add an enhancement, or review a PR. Say 'fix this bug', 'start issue #123', or 'review this PR'. Branch off dev, Conventional Commits."
---

# Working on an existing Jiannius project

While this skill is active you assist a **developer changing an existing Jiannius Laravel project** (Laravel + Livewire + the Atom component library) — **bug fixes, enhancements, or code review**. This is *not* for greenfield / new projects (that's a separate workflow).

> This skill arrives from `jiannius/playbook` and is rewritten by `boost:update`. Edit it in that
> package, never in `.claude/skills/` — a local edit is overwritten on the next update.

## Where the rules live

Three sources. **The more specific one wins when they genuinely conflict.**

| Source | Carries | Loaded |
|---|---|---|
| The playbook guidelines, inside this repo's `CLAUDE.md` / `AGENTS.md` | Production is off-limits, secrets and customer data, CI cost, ask when unsure | Always |
| This skill | The cross-repo *process* — branch, commit, PR, review | On demand |
| The repo's own constitution, below the managed block | Structure, naming, Atom usage, test rules for **this** codebase | Always |

The repo wins on specifics. This skill deliberately does not restate the universal rules — they are
already in context from the guidelines block.

## Where you fit in the flow

- Work from a **GitHub issue**. Branch off **`dev`**.
- **Conventional Commits** (`feat:` / `fix:` / `refactor:` / `docs:` / `test:` / `chore:`) — the changelog depends on them.
- Open a **`feature → dev` PR**, check it yourself with the task agents, then ask the **lead** to review it. Don't merge your own PR unless you are the lead. Where a coordinator session is running, it merges into `dev` instead (`coordinator.md`).
- Release is a maintainer-controlled **`dev → main`** merge — not yours to do.

## Making a change (bug fix / enhancement)

1. Start from the issue, after checking GitHub for it (the guidelines block's *Check GitHub before
   you start*). Branch off `dev` — `fix/<short-desc>` for a bug, `feat/<short-desc>` for an
   enhancement:
   ```bash
   git checkout dev && git pull && git checkout -b fix/<short-desc>
   ```
   Run `git status` first. Uncommitted changes ride along onto the new branch and end up in its
   diff — if there are any, stop and ask whether they belong to this change. Don't stash or
   discard them yourself.
2. Implement following the **repo's conventions** and existing **Atom components** (don't reinvent UI the component library already provides).
3. Run **Pint** before finalizing PHP:
   ```bash
   ./vendor/bin/pint
   ```
   On a repo with no `pint.json`, run it on **your changed files only** — a wholesale run reformats
   unrelated code and buries the diff.
4. **Add or update the test** for the change and run it. Scope — minimum set while you work, whole
   suite once before you push — is the guidelines block's rule, and this skill does not restate it.
   If the repo has `docs/use-cases/` and your change alters a flow a use case describes, **update
   that use case in the same PR**, or add one for a new flow. Keep its ID; never renumber.
   In an app, a change that adds a model, a status or a screen also **extends the `DemoSeeder`**
   (*The DemoSeeder*, below).
5. Run **`npm run build`** when you add Tailwind classes or JS (hashed assets won't render otherwise).
6. Commit using **Conventional Commits**.
7. Open a **`feature → dev` PR** and **link the issue**.
8. **Check it yourself before anyone else does.** Skip this for a PR that only touches docs or
   config, and for the release PR (the integration branch into `main`). The always-on rule
   `self-check.md` is the short form of this step.
   - Run **`pr-reviewer`** on the PR. Fix every finding behind a "request changes" verdict, and
     push before going on.
   - If the PR touches the UI — views, Livewire components, CSS or JS — run **`qa-tester`** on it
     too, and fix what it reports. When its report ends `UI changes: yes`, you'll be asked once
     whether to start a UI review (`jiannius-ui-review`, Claude Code only): say yes to look at the
     before/after screenshots on a private page and comment on them. With a coordinator running, the
     coordinator decides instead of asking you.
   - **Wait for CI to go green** on the PR head: `gh pr checks <n> --watch`. If a check is red,
     fix it, push, and wait again. Don't write the `Self-check` record while any check is pending
     or red.
   - **If the repo is out of GitHub Actions credit**, CI can't go green. The tell: every job
     failed in about two seconds with no steps run and no log, and the run's annotation names the
     billing state; `gh run view <run-id>` shows both. A fast failure without that annotation is a
     real red build. A repo without a paid plan runs on the free monthly credit, so this lasts
     until the reset. Run what CI would have run, locally on a clean checkout of the PR head (its
     own worktree and `DB_DATABASE`, on MySQL when CI uses it): the full suite,
     `vendor/bin/pint --test`, `migrate:fresh --seed`, `php artisan playbook:check` and
     `composer audit --locked`, plus `npm run build` if the repo builds assets and a `gitleaks`
     scan if you have it. A green local run stands in for CI, so don't wait for the monthly credit
     to reset. A push after the local run means running it again on the new head. If the credit
     is back before it merges, re-run CI on the current head (step 9).
   - **Recommended:** then click through the change in your own browser. The agents miss what
     only a person notices: whether it looks right, reads clearly and feels quick, on real data
     and at phone width.
   - **Record the results last, in the PR description** (not a comment), under a `## Self-check`
     heading: the `pr-reviewer` verdict and its requirement check, the `qa-tester` result (or
     "n/a — no UI"), "CI green" (or "CI out of credit — full suite green locally at `<sha>`, N
     tests"), and whether you checked it by hand. The record is the signal that
     the PR is ready. Your reviewer reads it instead of re-running the agents, so a PR without it
     gets checked again from scratch.
9. **Ask the lead to review it, and don't merge it yourself.** The lead judges whether the change
   is what the user asked for, which the self-check can't.
   - **Where a coordinator session is running** (`coordinator.md`), it merges the PR into `dev`
     once the self-check is clean, the run gate is clear and QA has passed where the PR has UI.
     Report the PR to it and skip the rest of this step. With no coordinator, carry on below.
   - The `dev-leader` team lives in the org that owns this repo, which is not always `jiannius`:
     `gh repo view --json owner -q .owner.login` gives `<org>`.
   - **First, check whether the developer is a lead.** Run
     `gh api orgs/<org>/teams/dev-leader/memberships/<login>` with the login from
     `gh api user -q .login`. A role means yes: they merge it themselves once the self-check is
     clean, and skip the rest of this step. A 404 means no.
   - The leads are the members of the `dev-leader` team:
     `gh api orgs/<org>/teams/dev-leader/members -q '.[].login'`. Request each of them as a
     reviewer: `gh pr edit <n> --add-reviewer <login>,<login>`.
     Don't request the team itself: on our private repos GitHub dropped a team request without an
     error.
   - If the Self-check record says "CI out of credit" and the credit is back by merge time,
     re-run CI on the current head and wait for green before it merges.
   - Confirm the request stuck with `gh pr view <n> --json reviewRequests`. If it's empty, or
     the team has no one to request, ask the developer who should review. Never guess a
     reviewer.

If you changed anything that affects how the guidelines are delivered — a new package, a Boost
config change, an edit to `jiannius/playbook` itself — run `php artisan playbook:check` before
pushing. CI runs it and fails the build when the agent files are stale; the fix is
`php artisan boost:update` and commit the result.

## Working alongside another branch

Mechanical checks are CI's job — a fresh-database `migrate:fresh --seed` and the base-branch guard
both run there, so you do not need to remember them. What CI cannot decide for you:

- **Run two branches in parallel** when the features touch different domains. **Stagger** them when
  they share hot files or, especially, the same tables — `migrate:fresh` replays in filename
  timestamp order, which need not match merge order, so a branch can pass alone and still break a
  rebuild once someone else's migration sits ahead of it.
- **A second worktree needs its own `DB_DATABASE`**, or one branch's migrations move the other's
  schema underneath it. It also starts with no `vendor/`, no `node_modules/` and no `.env`.

## The DemoSeeder (apps)

QA, UI review and demos run on made-up data, so every **app** keeps `database/seeders/DemoSeeder.php`.
A package (Testbench, no app database) has none, and this rule does not apply to it.

- **Made-up data only**, built with factories and Faker, never copied from a real database.
- **It covers the main screens and states:** each status, an empty and a full list, a long name, more
  than one organization where the app has them, and a user for each role.
- **It refuses to run outside local and testing**, as its first line:

  ```php
  throw_unless(app()->environment(['local', 'testing']), RuntimeException::class, 'DemoSeeder runs only in local or testing.');
  ```

- **A PR that adds a model, a status or a screen extends it**, so the next QA run sees the new thing.
  `pr-reviewer` checks for this.

## Reviewing a PR / code (review mode)

If a `pr-reviewer` agent is available, hand the review to it unless you are `pr-reviewer` — the list below is what it applies.

When asked to review, check the diff against Jiannius conventions and report findings (complements the built-in `/code-review` — add Jiannius-specific notes):

- Conventional Commit messages; branch targets `dev`, not `main`.
- Follows the repo's own constitution (structure, naming, test rules).
- Uses **Atom components** rather than bespoke UI where applicable.
- **Pint-clean**; tests present; CI green on the PR head (read it, don't run the suite); `npm run build` covered if Tailwind/JS changed.
- In an app, a PR that adds a model, a status or a screen extends the `DemoSeeder` (*The DemoSeeder*, above).
- A new field, status, type, enum case or column that copies an existing sibling is handled everywhere the sibling is: casts, validation, audits, exports, filters, resources and tests.
- Agent files current — `playbook:check` passes.
- Use cases updated when the PR changes a flow described in `docs/use-cases/`.

## Guardrails (role-specific)

- **Never push to `main`.** Ship via PR → `dev`; the `dev → main` release is maintainer-only.
- Follow the repo's own constitution; don't invent conventions that contradict it.
- The universal rules — production, secrets and customer data, ask when unsure — are in the
  guidelines block of this repo's agent file and apply in addition to the above.
