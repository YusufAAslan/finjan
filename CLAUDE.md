# CLAUDE.md

@AGENTS.md

## Claude Code specifics

- The import above loads the shared rules on every session. Edit `AGENTS.md`, not this file, when a rule changes for every agent.
- The playbooks in `.claude/skills/` are project skills. They load when a task matches them, or on demand with `/verify-change`, `/new-feature`, `/bilingual-ui` or `/sales-change`. `/release` runs only when the owner types it.
- `.claude/settings.json` is committed and shared:
  - it allows the routine checks without a prompt;
  - it blocks reading `.env` files and other secrets;
  - it asks before `git push`.
- Put personal overrides in `.claude/settings.local.json`, which is gitignored.
- Before you change sales, refunds or loyalty code, read "Business rules agents must not break" in `AGENTS.md` and use the `sales-change` skill.
- Before you change authorization code, read "Roles and access" in `AGENTS.md`.
