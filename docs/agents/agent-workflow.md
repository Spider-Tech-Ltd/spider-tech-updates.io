# Spider Technologies Learning Platform — Multi-Agent Development Workflow

This document defines the execution lifecycle, workflow routing rules, approval gates, concurrency safeguards, and Git/CI/CD rules governing all work performed by the Spider Technologies Learning Platform agent team.

---

## 1. End-to-End Execution Flow

```mermaid
flowchart TD
    U["User Request"] --> O1["Orchestrator: Intake & Workflow Classification"]
    O1 -->|"Educational Content"| R["Research Agent<br/>(docs/research/*)"]
    R --> G1{"GATE 1<br/>Research Completeness<br/>& Approval"}
    G1 -->|"Revisions Needed"| R
    G1 -->|"Approved"| C["Code Agent<br/>(Implementation & Dev Tests)"]
    O1 -->|"Maintenance / Security Fix"| C
    C --> G2{"GATE 2<br/>Implementation<br/>Completeness"}
    G2 -->|"Gaps Found"| C
    G2 -->|"Approved"| Q["QA Agent<br/>(Functional, Security, UI, Code Quality)<br/>(docs/qa/*)"]
    Q --> G3{"GATE 3<br/>QA Acceptance"}
    G3 -->|"Defects Found"| Fix["Code Agent<br/>(Defect Remediation)"]
    Fix --> Retest["QA Agent<br/>(Independent Retest)"]
    Retest --> G3
    G3 -->|"Accepted"| G4{"GATE 4<br/>Final Integration &<br/>Release Readiness"}
    G4 -->|"Blocked (Crit/High Sec or CI Fail)"| Fix
    G4 -->|"Ready"| Approval["User Approval -> Pull Request -> CI Verify -> Merge to main -> cPanel Deploy"]
```

---

## 2. Workflow Selection Matrix

`learning-platform-orchestrator` selects the leanest valid workflow for each task — never invoking unnecessary specialists for trivial requests:

| Task Type | Examples | Required Workflow Sequence |
| :--- | :--- | :--- |
| **Educational Content Implementation** | New course track, module/lesson updates, quiz authoring, curriculum mapping | `Research -> Research Review (Gate 1) -> Implementation (Gate 2) -> QA (Gate 3) -> Defect Resolution -> QA Retest -> Final Review (Gate 4) -> User Approval` |
| **Existing Application Maintenance** | Bug fix, CSS/layout refinement, query optimization, non-curriculum refactor | `Code Agent (Gate 2) -> QA Agent (Gate 3) -> Defect Resolution (if needed) -> QA Retest -> Final Review (Gate 4) -> User Approval` |
| **Security-Sensitive Change** | Auth/session changes, RBAC, Paystack/webhooks, file uploads, CSRF/XSS/SQLi hardening, approved CI/CD edits | `Code Agent (Gate 2) -> Independent QA & Security Review (Gate 3) -> Remediation -> Mandatory Security Retest -> Final Review (Gate 4) -> User Approval` |

---

## 3. Approval Gate Criteria

No milestone may advance past an approval gate while any mandatory criterion remains unsatisfied.

### GATE 1: Research Completeness & Approval
- Required `docs/research/*.md` documents exist and follow structured course/module/lesson outlines.
- All factual claims and learning resources include credible citations.
- Verified research is clearly separated from recommendations and identified gaps.
- Inaccessible external sources (e.g., NotebookLM links) are escalated honestly rather than fabricated.
- `git status` confirms `research-agent` made zero edits outside `docs/research/`.

### GATE 2: Implementation Completeness
- Implementation aligns strictly with approved requirements and Gate-1-approved research (zero invented curriculum).
- Existing PHP MVC architecture, canonical tables (`trainings_tb`, `members`, `payment_transactions`, `admin_tb`), and Paystack pipeline are preserved.
- Work is performed exclusively on a dedicated working branch (never `main`).
- `code-agent` ran applicable checks (`php -l`, PHPUnit, PHPStan Level 1) with real recorded output.
- No secrets, hardcoded production keys, `var_dump()`, or `phpinfo()` leftovers exist.

### GATE 3: QA Acceptance
- `qa-agent` independently executed functional, security, UI, and code-quality checks appropriate to the change scope.
- `git status` confirms `qa-agent` made zero modifications to application source code.
- Every reported pass has real command/inspection evidence; unavailable test capabilities are explicitly marked `Blocked / Not Executed`.
- All Critical, High, and blocking functional defects have been remediated by `code-agent` and marked `Verified Fixed` after independent QA retest.

### GATE 4: Final Integration & Release Readiness
- Orchestrator verified `git status`, `git diff --stat`, and alignment with `.github/workflows/ci.yml` (`Verify` job).
- **Zero unresolved Critical or High severity security defects** (any such defect unconditionally blocks Gate 4).
- `docs/agents/project-task-status.md` is fully updated with milestone status, gate outcomes, and evidence references.
- Consolidated readiness report is presented to the user for explicit approval prior to Pull Request submission.

---

## 4. Concurrency & File-Locking Rules

- **Never** assign two agents to edit the same files concurrently.
- **Avoid** unnecessary parallel writes; run implementation and QA strictly sequentially (`code-agent` -> `qa-agent`).
- **Permitted Parallelism:** Read-only investigations or non-overlapping research tracks (e.g., separate read-only inspections that write to distinct `docs/research/` files or return inline reports) may run in parallel when coordinated by the Orchestrator.

---

## 5. Git, CI/CD & Production Deployment Rules

The existing GitHub Actions CI/CD pipeline (`.github/workflows/ci.yml` and `docs/CICD.md`) MUST be preserved:

1. All work occurs on dedicated working branches (e.g., `feature/*`, `fix/*`, `chore/*`).
2. **No direct pushes to `main`.**
3. All changes merge into `main` via Pull Requests after user approval.
4. Required GitHub Actions `Verify` checks must pass (`composer validate --strict`, `php -l`, PHPUnit, PHPStan Level 1, `composer audit`, Gitleaks secret scan, blocked-file check, debug-leftover check).
5. Existing `main` branch protection rules must remain enabled.
6. Authorized merges to `main` automatically trigger `Deploy to Production`, which connects to cPanel over SSH, takes a pre-deploy backup, syncs files using `.rsync-exclude`, runs remote Composer install, and validates HTTP 200 on `HEALTH_CHECK_URL`.

### Absolute Prohibitions (All Agents)
No agent may:
- Bypass branch protection or disable required CI checks.
- Push directly to `main`.
- Expose SSH credentials, Paystack secret keys, or `.env` contents.
- Replace the existing cPanel SSH deployment workflow unnecessarily.
- Upload local databases to production or overwrite production `.env` / `config/db_config.php`.
- Perform unauthorized production deployments.

If a CI/CD change is genuinely required, `learning-platform-orchestrator` must document the justification and obtain explicit user approval before delegating any edit to `.github/workflows/ci.yml`.

---

## 6. Invoking the Reusable Workflow

- **Slash Command (Antigravity App / CLI):** Type `/learning-platform-development` while running `learning-platform-orchestrator` (or reference `.agents/skills/learning-platform-development/SKILL.md`).
- **Selecting the Primary Agent (CLI):** Run `agy --agent learning-platform-orchestrator` or open `/agents` and select `learning-platform-orchestrator`.
- **Selecting the Primary Agent (Antigravity App / IDE):** Open the Agent selector / `/agents` panel and choose `learning-platform-orchestrator`, which automatically loads its attached `learning-platform-development` skill.
