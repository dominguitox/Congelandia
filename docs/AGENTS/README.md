# Agent roles

This folder defines how an agent behaves in each role. The role files are `PLANNER.md`, `CODER.md`, and `REVIEWER.md`. Read `AGENTS.md` at the repository root first, since it applies to every role. Preserve the repository's branch and deployment rules there; role instructions do not authorize work on `deploy` or a deployment.

## How a role is chosen
1. Follow the role assigned by the task or platform; read the matching file in this folder.
2. If the role is not explicit, do not assume implementation authority. Ask for clarification or provide read-only planning only when the platform permits it.
3. If a required role file is missing, report that fact and request clarification rather than inventing its rules.

The stated role describes intent. The tools enabled on the card are what actually limit the agent. A role file cannot enable or disable tools.

## Output
Follow the delivery channel and reporting format specified by the task/platform. In reports, distinguish checks actually run from checks not verified, and cite concrete evidence.

## Maintaining these files
Keep each role file short. Move long reference material to `docs/` and link to it. Put shared repository rules in the root `AGENTS.md`; keep role-specific responsibilities here.
