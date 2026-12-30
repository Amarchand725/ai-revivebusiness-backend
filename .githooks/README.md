# Git hooks

Repo-local hooks that block the editor-autorun + disguised-payload attack class
seen in this project in Sep 2026.

| File | Role |
| --- | --- |
| `pre-commit` | Hook entry point. Runs the scanner over the staged set. |
| `security-scan.sh` | The scanner. Also runnable by hand over the whole repo. |

## Why this needs enabling at all

Git reads hooks from `.git/hooks/`, which is **not** version controlled. A
fresh clone therefore has no hooks and every commit passes unchecked. Pointing
git at this directory instead takes one setting:

```bash
git config core.hooksPath .githooks
```

That setting lives in `.git/config`, which is per clone and never pushed — so
it is needed again on every clone, every machine, every teammate.

Git cannot do this for you at clone time, and that is deliberate: if `git
clone` ran repo-supplied code, cloning any repo would be remote code
execution. There is no clone-time hook. `post-checkout` does fire after a
clone, but it reads from the empty `.git/hooks/`, so it cannot bootstrap
itself.

What you *can* do is attach the setting to the first command a developer runs
after cloning anyway. Pick the section matching your project type.

## Auto-enabling — Composer / PHP projects

**Already configured in this repo.** `composer.json` carries:

```json
"post-install-cmd": [
    "@php -r \"exec('git config core.hooksPath .githooks');\""
]
```

`composer install` is the mandatory first step after cloning a Laravel
project, so the hooks switch themselves on there. Nothing else to do.

Two caveats worth knowing:

- This also runs on deploy targets. Harmless — a `core.hooksPath` pointing at
  a directory that is absent or never committed to simply finds no hooks.
- Some shared hosts disable PHP's `exec()`. There the line is a silent no-op,
  so the hooks stay off. Run the `git config` command by hand on such a box.

Do **not** use `post-root-package-install` for this — it only fires on
`composer create-project`, not on clone-then-install.

## Auto-enabling — frontend / npm projects

Use npm's `prepare` lifecycle script, which runs automatically on a plain
`npm install`. This is the same mechanism husky uses.

```json
"scripts": {
    "prepare": "git config core.hooksPath .githooks || true"
}
```

The `|| true` matters: `prepare` also runs in CI images and Docker builds that
may have no git binary or no `.git` directory, and without it a failure there
breaks the install.

This repo has no `package.json`, so nothing is wired up on the npm side.

## Auto-enabling — plain projects (no package manager)

With no install step to attach to, there is no fully automatic option. In
rough order of preference:

**1. A committed bootstrap script**, documented as step one in the project
README:

```bash
# setup.sh
#!/usr/bin/env bash
git config core.hooksPath .githooks
echo "hooks enabled"
```

**2. A `Makefile` target** (`make setup`), if the project already has one — it
puts the step somewhere people already look.

**3. Global `init.templateDir`** — the only genuinely hands-off route. A
template directory can carry a `config` file, and git copies it into every
repo you clone:

```bash
mkdir -p ~/.git-template
printf '[core]\n\thooksPath = .githooks\n' > ~/.git-template/config
git config --global init.templateDir ~/.git-template
```

> **Think before using this one.** It is machine-wide: *every* repo you clone
> afterwards gets `core.hooksPath = .githooks`. Clone someone else's repo that
> ships a malicious `.githooks/pre-commit`, and your first commit executes it.
> That is precisely the attack class this scanner exists to catch, so enabling
> it globally re-opens the door the hook is guarding. Repos without a
> `.githooks` directory are unaffected — a missing hook path is a harmless
> no-op.

## Verifying

```bash
git config --get core.hooksPath
```

If that prints nothing, the hooks are inert. Check it first whenever a commit
you expected to be blocked went through.

## Running the scanner by hand

```bash
.githooks/security-scan.sh            # every tracked file
.githooks/security-scan.sh --staged   # only what is staged (what the hook does)
```

Exit code is `0` when clean and `1` when anything failed, so it drops straight
into CI. `node_modules/` and `vendor/` are skipped in both modes.

## What it checks

1. **`folderOpen` autorun tasks** — any `tasks.json` declaring
   `"runOn": "folderOpen"`, which executes the moment the folder is opened.
2. **`task.allowAutomaticTasks: true`** — the setting in `settings.json` that
   lets those tasks run without a prompt. Must stay a user-level decision, so
   the repo may never ship it enabled. Merely mentioning it, or turning it
   off, is fine.
3. **Script hidden in a binary extension** — a `.woff2`, `.png`, `.ttf` etc.
   whose magic bytes say it is plain text or script. Image-to-image
   mislabelling and empty placeholders are ignored; only script-in-binary
   fails.
4. **Ignore rules that hide executables** — a `.gitignore` line covering
   `.bat`, `.cmd`, `.ps1`, `.vbs` or `.scr`. A dropped payload of that type
   would never show up in `git status`.

## Not covered

The scanner has **no secrets or `.env` rule**. Committing credentials is not
blocked by anything here. Keep `.env` out of the index yourself, and remember
that `.gitignore` has no effect on a file that is already tracked.

## Bypassing

```bash
git commit --no-verify
```

Skips the hook entirely. Every local hook can be bypassed this way, so these
checks are a guard rail, not enforcement. If you need something that cannot be
skipped, run `security-scan.sh` in CI as well.
