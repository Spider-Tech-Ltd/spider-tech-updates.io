# Spider Technologies Learning Platform — Shared Agent Delegation & Reporting Protocol

Because Antigravity subagents execute in **isolated context windows** and do **not** inherit the Orchestrator's conversation history, every delegation and status report must follow this standardized contract. Repository Markdown files serve as the shared source of truth.

---

## 1. Mandatory Delegation Brief Template (Orchestrator -> Specialist)

Every `invoke_subagent` call from `learning-platform-orchestrator` MUST include all 10 sections below:

```markdown
TASK ID:
<Unique identifier, e.g., LMS-M1-RES-001, LMS-M1-CODE-002, LMS-M1-QA-003>

OBJECTIVE:
<Clear, single-purpose statement of what the specialist must accomplish>

PROJECT CONTEXT:
<Relevant architecture facts, active Git branch, current milestone state, and prior approved decisions>

RELEVANT DOCUMENTATION PATHS:
- <Exact repository file paths the specialist must read before acting>

SCOPE OF RESPONSIBILITY:
- <Explicit list of files, directories, or verification areas included in this task>

EXPLICIT RESTRICTIONS:
- <Explicit boundaries: forbidden paths, read-only rules, no-fabrication rules, Git/CI constraints>

EXPECTED DELIVERABLES:
- <Exact file paths to create/update, or "Inline structured report only (read-only task)">

ACCEPTANCE CRITERIA:
- <Objective, verifiable criteria the Orchestrator will check at the approval gate>

DEPENDENCIES:
- <Upstream tasks, approved docs, or environment prerequisites; or "None">

REQUIRED REPORTING FORMAT:
Return your final response using the 8-section standard reporting template (TASK, STATUS, ACTIONS, FILES, FINDINGS, TESTS, ISSUES, NEXT ACTION).
```

---

## 2. Mandatory Specialist Reporting Template (Specialist -> Orchestrator)

Every specialist (`research-agent`, `code-agent`, `qa-agent`) MUST end its task by returning this exact 8-section report:

```markdown
TASK:
<Task ID and brief restatement of what was assigned>

STATUS:
<Not started | In progress | Blocked | Completed>

ACTIONS:
- <Concrete steps performed during this assignment>

FILES:
- <Exact paths of documentation or code files created/modified, or "None (read-only)">

FINDINGS:
- <Key discoveries, verified evidence, design notes, or defects found>

TESTS:
- <Exact verification steps/commands executed and real outputs; explicitly state any tests not executed and why>

ISSUES:
- <Unresolved blockers, defects, missing sources, or environment constraints; or "None">

NEXT ACTION:
- <Recommended next step for the Orchestrator (e.g., Gate review, handoff to next agent, or remediation)>
```

---

## 3. Handoff Rules Between Phases

1. **Research -> Code Handoff:**
   - The Orchestrator must explicitly pass the exact paths of Gate-1-approved `docs/research/*.md` files to `code-agent`.
   - `code-agent` must never assume unapproved draft research is ready for implementation.
2. **Code -> QA Handoff:**
   - The Orchestrator must explicitly pass the exact list of files modified by `code-agent`, the active Git branch, and the milestone acceptance criteria to `qa-agent`.
   - The Orchestrator must NOT instruct `qa-agent` to "trust" `code-agent`'s test summary; `qa-agent` must independently re-verify.
3. **QA -> Code Remediation Handoff:**
   - When defects are found, the Orchestrator passes the exact `docs/qa/*.md` report path and defect IDs (`DEFECT-XXX`) to `code-agent`.
4. **Code -> QA Retest Handoff:**
   - After `code-agent` fixes defects, the Orchestrator passes the remediation diff and fixed defect IDs back to `qa-agent` for independent retesting.
5. **Resuming Existing Subagents:**
   - When continuing closely related follow-up work within the same milestone (e.g., QA retesting after remediation), the Orchestrator may message the existing idle subagent via `send_message` using its `conversationId`, supplying updated file paths and diff summaries so context stays accurate.

---

## 4. Conflict Resolution Rule

When two specialists produce conflicting conclusions (for example, `code-agent` considers a behavior acceptable while `qa-agent` flags a security or functional defect):
1. The Orchestrator inspects the relevant repository files and command evidence directly.
2. **Security-first tie-breaker:** Verified security or data-integrity risks take precedence over convenience or schedule.
3. Architectural consistency with `docs/training-platform-audit.md`, `docs/training-platform-database-design.md`, `docs/training-platform-security-plan.md`, and `docs/CICD.md` governs design disputes.
4. Any unresolved scope or product-policy trade-off is escalated to the user via `ask_question`.
