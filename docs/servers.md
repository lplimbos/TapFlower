# Servers, environments and older setups

Moved out of CLAUDE.md on 2026-12-15. How staging and production sit on Hostinger, how to reach them, and how the work was set up before the repo moved to the Unraid server. Setup and release steps are in `docs/deploy.md`.

## Environments

| | Staging | Production |
|---|---|---|
| Folder | `~/domains/marketingsunflower.com/tapflower-staging/` | `~/domains/marketingsunflower.com/tapflower-prod/` |
| Served at | tap-staging.marketingsunflower.com (root `public_html/tap/staging` → `tapflower-prod/public/staging` symlink → staging `public/`) | tap.marketingsunflower.com (root `public_html/tap`, a symlink to `tapflower-prod/public`) |
| Database | `u304710597_tapstaging` | `u304710597_tapprod` |
| Cron | yes (hPanel) | yes (added 2026-12-05 with the connector) |
| Mail | SMTP | SMTP |
| Admin key | owner's `.deploy/staging-admin.txt` | production `.env` only |
| Data | Tuna Azul + test data (messages marked "PRUEBA"); 3 WP1 placeholder waiters/cards deactivated; Food Park sample (`/foodpark`), Brasero, static Tuk Tuk page (`public/tuktuk/`, untracked) | Tuna Azul + batch `tunaazul-1` (20 cards), Brasero. No Food Park / Tuk Tuk (owner, 2026-12-05) |

Both live outside `public_html`, have no `.git`, and keep secrets only in their own `.env` (mode 600).

## Server and access

- SSH: 82.198.236.22, port 65002, user u304710597. Key: `.deploy/tapflower_deploy` in the owner's TapFlower folder (git-ignored; public half added in hPanel). Host `tf`: defined in `~/.ssh/config` wherever Claude works. The Unraid server sessions have run tests and releases with it since 2026-12-12 (where their key file sits isn't recorded here: check `~/.ssh/config` on the server). On the Windows PC it is `~/.ssh/config` there; in the Claude Desktop sandbox `.deploy/ssh_config` (see "Older setups" below).
- `~/domains/marketingsunflower.com/public_html` is a git checkout of the live marketing site with `tap/` untracked; before go-live the tap pages were plain HTML in `public_html/tap/` (tunaazul/, foodpark/, tuktuk/); since 2026-12-05 `public_html/tap` is a symlink to `tapflower-prod/public` and the old static site sits in `~/domains/marketingsunflower.com/tap-static-old/` (not served). **Never run `git clean` there and don't modify that repo.**
- 8 other live domains share this account (incl. menu.tunaazul.mx). Don't touch them (searching them is also blocked).
- The Hostinger connector can manage databases, mailboxes, PHP settings, **cron jobs** (`hosting_cron-jobs_*`) and subdomains. Its File Browser keys (`hosting_files_generate-upload-url`) reach all of `~/domains/marketingsunflower.com/` (incl. `tapflower-prod`/`-staging`): upload over TUS to `{base}/api/tus/<path>`, read with `{base}/api/raw/<path>`. Ask the owner before destructive calls.
- **Without SSH (Unraid code-server session, 2026-12-05):** `~/domains/marketingsunflower.com/tf-ops/runner.sh` runs each uploaded `tf-ops/queue/*.sh` once (logs in `tf-ops/logs/`, scripts moved to `tf-ops/done/`). Add a temporary connector cron `* * * * * /bin/bash …/tf-ops/runner.sh`, upload a job, read its log a minute later, and delete the cron afterwards (it was deleted after go-live). Never put secrets in jobs; read them from `.env` on the server.

## Older setups (before the Unraid server)

- **Claude Code on the owner's Windows PC** (the main way until the repo moved to the Unraid server, December 2026; the folder is still there). Repo at `C:\Users\limbos\Desktop\TapFlower`; Git Bash and PowerShell. `C:\Users\limbos\.ssh\config` defines host `tf` with Windows paths to the key and `known_hosts` in `.deploy/`, so `ssh tf` works directly (both shells). GitHub: `gh` CLI (`C:\Program Files\GitHub CLI\gh.exe`) signed in as lplimbos with `gh auth setup-git`, so `git push` works. Repo-local git author: Victor Riobo <lplimbos@gmail.com>.
- **Claude Desktop device shell (`device_bash`).** Folder at `$HOME/mnt/TapFlower`. Each session: `mkdir -p ~/.ssh && cp $HOME/mnt/TapFlower/.deploy/ssh_config ~/.ssh/config && chmod 600 ~/.ssh/config`, then `ssh tf` (`.deploy/ssh_config` has that sandbox's paths). Needs the account's full network access setting ("Use the internet while making files") on, or SSH fails with "Network is unreachable". No GitHub push credentials there: push from a session clone with write access, then `git pull` in the owner's folder.
