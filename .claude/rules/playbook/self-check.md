# Every pull request carries a self-check

After you open a pull request, or push to one, and before you tell anyone it is ready or ask for review:

1. Run `pr-reviewer` on it, and fix any "request changes".
   Its report ends `Run gate: clear at <sha>` or `Run gate: hold at <sha> — <files>`. Until `clear` for the PR's current head (a push moves it), do not install, build, migrate or serve the PR, here or through `qa-tester`. On `hold`, show the person the files and wait for their own yes (the coordinator's does not count), then tell `qa-tester` "the person approved running <files> at <sha>".
2. If it touches the UI (views, Livewire, CSS or JS), run `qa-tester`, and fix what it reports.
3. Wait for CI to go green: `gh pr checks <n> --watch`. If it is red, fix it, push and wait again.
   If every job failed in about two seconds with no steps run, and the run's annotation names the billing state (`gh run view <run-id>` shows both), the repo is out of GitHub Actions credit, which is not a red build. Run what CI would have run, locally on a clean checkout of the PR head: the full suite, `vendor/bin/pint --test`, `migrate:fresh --seed`, `php artisan playbook:check` and `composer audit --locked`, plus `npm run build` if the repo builds assets. Don't wait for the monthly credit to reset. A push after the local run means running it again on the new head. If the credit is back before the PR merges, re-run CI on the current head and wait for green.
4. Add a `## Self-check` section to the PR **description**, not a comment: the reviewer's verdict and requirement check, the QA result or "n/a — no UI", "CI green" (or "CI out of credit — full suite green locally at `<sha>`, N tests"), and whether you checked it by hand.

A PR without that section is not ready. Skip the self-check only for a docs-only or config-only PR, or for the release PR (the integration branch into `main`). The full steps are in `jiannius-dev`, step 8.

If you are a task agent (`pr-fixer`, `plan-executor` and so on), do not run the self-check yourself: report back, and the main session runs it.
