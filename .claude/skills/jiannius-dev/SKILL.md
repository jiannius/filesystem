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
8. **Check it yourself before anyone else does.** For a PR into `dev`, first merge the latest `dev` into the branch and push, so the review, the run gate and the local run all see what `dev` will become; if `dev` moves before you finish, merge again and re-check as under *Re-checks* below. Skip this for a PR that only touches docs or
   config, and for the release PR (the integration branch into `main`). The docs or config skip
   never covers a PR into `dev` that changes a file on the risky list below (`config/` is on it). The always-on rule
   `self-check.md` is the short form of this step.
   - Run **`pr-reviewer`** on the PR. Fix every finding behind a "request changes" verdict, and
     push before going on.
   - If the PR touches the UI — views, Livewire components, CSS or JS — run **`qa-tester`** on it
     too, and fix what it reports. When its report ends `UI changes: yes`, you'll be asked once
     whether to start a UI review (`jiannius-ui-review`, Claude Code only): say yes to look at the
     before/after screenshots on a private page and comment on them. With a coordinator running, the
     coordinator decides instead of asking you.
   - **Check the build. GitHub Actions run only for release PRs**, so where the PR goes decides
     how.
   - **A PR into `dev`: no CI runs.** Run what CI would run, locally on a clean checkout of the
     PR's final head (its own worktree and `DB_DATABASE`, on MySQL when CI uses it): the full
     suite, `vendor/bin/pint --test`, `migrate:fresh --seed`, `php artisan playbook:check`
     (`vendor/bin/testbench playbook:check` in a package) and `composer audit --locked`, plus `npm run build` if the repo builds assets and a `gitleaks`
     scan if you have it. A push after the run means running it again on the new head. If a check
     did run on the PR, it must be green too.
   - **A risky PR into `dev` also gets one GitHub run, started by hand on its final head.** Risky
     means it changes `composer.lock`, `package-lock.json`, a migration, `config/`, a workflow
     under `.github/`, or the PHP or Node version. Run `gh workflow run tests.yml --ref <branch>`
     (the repo's own test workflow, if it has another name). Get the id with
     `gh run list --workflow tests.yml --commit <sha> --event workflow_dispatch` (`<sha>` is the full
     40-character head SHA from `git rev-parse HEAD`; an abbreviated one matches nothing), asking
     again until a run for that head shows, then `gh run watch <run-id> --exit-status`. It catches what the Mac
     can't: Linux's case-sensitive file names, and the CI's PHP and MySQL versions. Record it as
     "CI (by hand, risky PR) green at `<sha>`". A green run GitHub already made on that head counts
     too. If GitHub refuses to start one (`workflow_dispatch` is not yet on the default branch or on
     yours), don't call it green: record "CI by hand: not possible — <reason>" and tell whoever
     merges.
   - **A PR into `main`** (and any PR in a repo without `dev`): **wait for CI to go green** on the
     PR head: `gh pr checks <n> --watch`. If a check is red, fix it, push, and wait again.
   - Don't write the `Self-check` record while any check is pending or red.
   - **Re-checks: after the first full pass, look only at what changed.** A push or a merge of
     `dev` does not start steps 1 to 3 over.
     - *After a fix commit* on a PR that already had a review and QA: run `pr-reviewer` as a delta
       review of the new commits against the last reviewed head (give it that head's SHA); its run
       gate for the new head comes from that. Run `qa-tester` on only the flows the fix touches,
       plus the ones that failed; give it the last tested head and the failed flows, and say it is a
       re-test.
     - *After merging `dev` with no conflicts:* no re-review and no re-QA. Ask `pr-reviewer` for a
       merge check: it confirms the merge brought no conflicts and changed none of the files the
       PR itself changed in the run-gate groups, and re-issues the run gate for the new head. While
       working, run only the tests the merge touched.
     - *After merging `dev` with conflicts:* a delta review of the resolved files only.
     - *A later change that is wording only* (labels, translations, copy, with no layout change) needs no QA,
       only the review.
     - **What does not get lighter:** one full suite plus `pint --test`, `migrate:fresh --seed`,
       `playbook:check` and `composer audit --locked` on the PR's final head, the last push before
       it is called ready, not on every push (a push after that run means running it again); the
       by-hand GitHub run for a risky PR; QA the first time a PR touches the UI; and the person's
       own yes on a `hold` gate. The full suite on the final head is what catches a clean merge of
       `dev` that still breaks behaviour.
     - **The person's yes on a `hold` gate carries over to a later head** when every held file is
       byte-for-byte unchanged (the same git tree entry, mode and blob) since the head they
       approved; a changed held file, or a newly held file, asks again. Give `pr-reviewer` the head
       the person approved and the held files. Its report says whether the yes carries over and at
       which head it was given; you then tell `qa-tester`
       `"the person approved running <files> at <sha>, carried over from <approved sha>"`, with
       `<sha>` the PR's current head.
   - **If the repo is out of GitHub Actions credit**, CI can't go green. The tell: every job
     failed in about two seconds with no steps run and no log, and the run's annotation names the
     billing state; `gh run view <run-id>` shows both. A fast failure without that annotation is a
     real red build. A repo without a paid plan runs on the free monthly credit, so this lasts
     until the reset. Run what CI would have run, locally on a clean checkout of the PR head, the
     same steps as for a PR into `dev` above. A green local run stands in for CI, so don't
     wait for the monthly credit to reset. A push after the local run means running it again on the
     new head. If the credit is back before a PR into `main` merges, re-run CI on the current head
     (step 9).
   - **Recommended:** then click through the change in your own browser. The agents miss what
     only a person notices: whether it looks right, reads clearly and feels quick, on real data
     and at phone width.
   - **Record the results last, in the PR description** (not a comment), under a `## Self-check`
     heading: the `pr-reviewer` verdict and its requirement check, the `qa-tester` result (or
     "n/a — no UI"), the build result, and whether you checked it by hand. Also say which head had the full review and QA and which re-checks were delta. The build result is
     "CI green"; or "CI: none for PRs into dev — full suite green locally at `<sha>`, N tests",
     plus "CI (by hand, risky PR) green at `<sha>`" for a risky one; or
     "CI out of credit — full suite green locally at `<sha>`, N tests". A by-hand run GitHub
     refused is recorded as "CI by hand: not possible — <reason>". The record is the signal
     that the PR is ready. Your reviewer reads it instead of re-running the agents, so a PR without
     it gets checked again from scratch.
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
   - If the Self-check record of a PR into `main` says "CI out of credit" and the credit is back
     by merge time,
     re-run CI on the current head and wait for green before it merges.
   - Confirm the request stuck with `gh pr view <n> --json reviewRequests`. If it's empty, or
     the team has no one to request, ask the developer who should review. Never guess a
     reviewer.

If you changed anything that affects how the guidelines are delivered — a new package, a Boost
config change, an edit to `jiannius/playbook` itself — run `php artisan playbook:check` before
pushing. CI runs it too, from the release PR on, and fails the build when the agent files are stale; the fix is
`php artisan boost:update` and commit the result.

## Working alongside another branch

Mechanical checks are already written down — a fresh-database `migrate:fresh --seed` is in the
self-check's local run and in CI, and CI's base-branch guard turns a PR wrongly aimed at `main` red.
What neither can decide for you:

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
- **Pint-clean**; tests present; the build green on the PR head (read it, don't run the suite): CI for a PR into `main`, the self-check's local run for a PR into `dev`, plus the by-hand GitHub run if it is risky (step 8); `npm run build` covered if Tailwind/JS changed.
- In an app, a PR that adds a model, a status or a screen extends the `DemoSeeder` (*The DemoSeeder*, above).
- A new field, status, type, enum case or column that copies an existing sibling is handled everywhere the sibling is: casts, validation, audits, exports, filters, resources and tests.
- Agent files current — `playbook:check` passes.
- Use cases updated when the PR changes a flow described in `docs/use-cases/`.

## Guardrails (role-specific)

- **Never push to `main`.** Ship via PR → `dev`; the `dev → main` release is maintainer-only.
- Follow the repo's own constitution; don't invent conventions that contradict it.
- The universal rules — production, secrets and customer data, ask when unsure — are in the
  guidelines block of this repo's agent file and apply in addition to the above.
