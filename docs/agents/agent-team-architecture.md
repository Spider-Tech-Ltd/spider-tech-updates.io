# Spider Technologies Learning Platform — Multi-Agent Team Architecture

**Repository:** `spider_tech_updates`  
**Platform:** Google Antigravity Native Custom Subagents & Agent Skills (verified against Antigravity CLI `1.4.0`)  
**Architecture Pattern:** Hub-and-Spoke Orchestrator with Least-Privilege Specialist Subagents

---

## 1. Hierarchy Overview

The engineering team is structured as a disciplined, four-agent hierarchy using Antigravity's native workspace customization directories (`.agents/agents/` and `.agents/skills/`). No external orchestration framework or custom Python runtime is introduced.

```mermaid
flowchart TD
    User["User / Product Owner"]
    Orch["learning-platform-orchestrator<br/>(Primary Agent · mainAgent: true)"]
    Res["research-agent<br/>(Subagent · docs/research/ only)"]
    Code["code-agent<br/>(Subagent · Application Source & Tests)"]
    QA["qa-agent<br/>(Subagent · Independent QA & Security · docs/qa/ only)"]
    Docs["Shared Repository Source of Truth<br/>docs/agents/ · docs/research/ · docs/qa/"]

    User <--> Orch
    Orch <-->|"Gate 1: Curriculum & Sources"| Res
    Orch <-->|"Gate 2: Implementation & Fixes"| Code
    Orch <-->|"Gate 3: Verification & Retest"| QA
    Orch --- Docs
    Res --- Docs
    Code --- Docs
    QA --- Docs
```

---

## 2. Agent Inventory & Configuration Summary

| Agent Name | File Path | Role | `mainAgent` | `subagent` | `model` | Execution Policy |
| :--- | :--- | :--- | :---: | :---: | :---: | :--- |
| `learning-platform-orchestrator` | `.agents/agents/learning-platform-orchestrator.md` | Technical PM, Architect & Coordinator | `true` | `false` | `inherit` | `sandbox` |
| `research-agent` | `.agents/agents/research-agent.md` | Educational Research & Curriculum Designer | `false` | `true` | `inherit` | *(no shell tool)* |
| `code-agent` | `.agents/agents/code-agent.md` | Senior Software Engineer & Architect | `false` | `true` | `inherit` | `sandbox` |
| `qa-agent` | `.agents/agents/qa-agent.md` | Independent QA & Security Reviewer | `false` | `true` | `inherit` | `sandbox` |

### Reusable Workflow Skill

- **Path:** `.agents/skills/learning-platform-development/SKILL.md`
- **Slash Command:** `/learning-platform-development`
- **Format Rationale:** Legacy `.agents/workflows/*.md` files are officially deprecated in Antigravity in favor of Agent Skills (`.agents/skills/<name>/SKILL.md`), which support slash commands, progressive context loading, and direct attachment to `learning-platform-orchestrator` via its `skills:` frontmatter property.

---

## 3. Tool Permission Matrix (Least Privilege)

Every agent is restricted to the exact native Antigravity tools required for its responsibilities:

| Tool | `learning-platform-orchestrator` | `research-agent` | `code-agent` | `qa-agent` |
| :--- | :---: | :---: | :---: | :---: |
| `read_file` | Yes | Yes | Yes | Yes |
| `write_file` | Yes *(status/orchestration docs only)* | Yes *(`docs/research/` only)* | Yes *(app code, migrations, tests)* | Yes *(`docs/qa/` only)* |
| `edit_file` | Yes *(status/orchestration docs only)* | Yes *(`docs/research/` only)* | Yes *(app code, migrations, tests)* | Yes *(`docs/qa/` only)* |
| `run_command` | Yes *(read-only git/evidence verification)* | **No** | Yes *(tests, lint, PHPStan, git)* | Yes *(non-destructive QA/security checks)* |
| `manage_task` | **No** | **No** | Yes | Yes |
| `search_web` | **No** | Yes | **No** | **No** |
| `invoke_subagent` | Yes | **No** | **No** | **No** |
| `manage_subagents` | Yes | **No** | **No** | **No** |
| `send_message` | Yes | Yes | Yes | Yes |
| `ask_question` | Yes | **No** | **No** | **No** |

### Why These Boundaries Matter
- Only `learning-platform-orchestrator` can spawn subagents (`invoke_subagent`) or manage them (`manage_subagents`), enforcing single-point coordination and preventing uncontrolled subagent trees.
- `research-agent` has **no shell access** (`run_command` omitted) and is the only agent granted `search_web`, ensuring research stays isolated from code execution.
- `code-agent` is the **sole specialist** authorized to modify application source code, database migrations, frontend assets, and test suites.
- `qa-agent` runs independently from `code-agent`, has no web-authoring or delegation rights, and is strictly forbidden from modifying application code.

---

## 4. Integration with Existing Spider Technologies Repository

This multi-agent configuration preserves all existing project artifacts and conventions:

- **Preserved Customizations:** Existing workspace skills `.agents/skills/enhance-prompt/` and `.agents/skills/stitch-design/` remain intact and untouched.
- **Preserved Architecture:** Custom PHP 8.2+ MVC (`index.php`, `controllers/`, `models/`, `views/`, `utils/`, `config/`), PDO MySQL InnoDB (`trainings_tb`, `training_cohorts`, `members`, `payment_transactions`, `admin_tb`), Bootstrap + jQuery + Alpine.js 3, PHPMailer, Dompdf, and pure-cURL Paystack integration.
- **Preserved CI/CD & Deployment:** `.github/workflows/ci.yml` (`Verify` job + `Deploy to Production` SSH cPanel job), `.githooks/pre-commit`, and `.rsync-exclude` (which already excludes `.agents/` and `docs/` from production cPanel syncs, ensuring agent configs never deploy to public webroot).

---

## 5. Shared Repository Documentation Layout

```text
.agents/
├── agents/
│   ├── learning-platform-orchestrator.md
│   ├── research-agent.md
│   ├── code-agent.md
│   └── qa-agent.md
└── skills/
    ├── enhance-prompt/                   # Preserved existing skill
    ├── stitch-design/                    # Preserved existing skill
    └── learning-platform-development/
        └── SKILL.md                      # Reusable end-to-end workflow skill

docs/
├── agents/
│   ├── agent-team-architecture.md        # This file
│   ├── agent-responsibilities.md         # Role charters & hard boundaries
│   ├── agent-workflow.md                 # Workflow paths, gates, Git/CI rules
│   ├── delegation-protocol.md            # Context-passing & 8-field reporting contract
│   └── project-task-status.md            # Live milestone & approval-gate ledger
├── research/                             # Populated by research-agent during milestones
│   ├── cybersecurity-research.md
│   ├── data-analysis-research.md
│   ├── web-development-research.md
│   ├── curriculum-mapping.md
│   └── learning-resources.md
└── qa/                                   # Populated by qa-agent during milestones
    ├── test-plan.md
    ├── functional-test-report.md
    ├── security-review.md
    ├── regression-report.md
    └── release-readiness.md
```
