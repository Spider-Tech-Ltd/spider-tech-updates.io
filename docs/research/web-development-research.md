# Spider Technologies Learning Platform — Web Development Foundations Curriculum Research & Restructuring Proposal

**Document ID:** `LMS-M3-RES-001`  
**Milestone:** M3 — Web Development Curriculum Research (Gate 1 Deliverable)  
**Author:** Research Agent (Educational Research Specialist & Curriculum Designer)  
**Date:** 2026-12-09  
**Target Platform:** Spider Technologies Online Learning Platform (`spider_tech_updates` — PHP 8.2+ MVC, MySQL InnoDB, `ContentRenderer` JSON blocks)  
**Primary Reference Researched:** The Odin Project — Foundations Course (`https://www.theodinproject.com/paths/foundations/courses/foundations`) + Authoritative Web Standards (MDN Web Docs, W3C/WCAG 2.2, web.dev, Pro Git, GitHub Docs, OWASP)

---

> **Governance Notice (Verified vs. Proposed Separation):**  
> This document strictly separates:
> - **Verified Repository Baseline & External Research** (Sections 1 & 2, plus cited references throughout) — directly observed in repository files or verified authoritative external sources.
> - **Proposed Curriculum Design & Recommendations** (Sections 3–8) — original Spider Technologies curriculum proposals pending **Gate 1 Stakeholder/Orchestrator Approval** prior to any database seeding or code implementation.
> - **Identified Gaps, Licensing Constraints & Gate 1 Open Decisions** (Section 9) — unresolved scope, licensing, pacing, and pricing decisions requiring explicit sign-off.

---

## Executive Summary & Alignment with Spider Technologies Platform

The Spider Technologies Learning Platform currently ships three seeded online courses in `database/seeders/seed_training_platform_courses.php`: **Cybersecurity Foundations**, **Data Analysis Foundations**, and **Web Development**. While Cybersecurity and Data Analysis are comprehensive, 6-week, multi-module programmes with interactive labs, graded module knowledge checks, and 20–24 term glossaries, the existing **Web Development** track is a minimal placeholder (`curriculum_source: 'starter_curriculum'`) containing only **2 modules, 3 lessons (55 minutes total), 1 external link, 4 glossary terms, and 2 quiz questions** despite being publicly published as an **"8 Weeks"** programme.

This research report establishes a **verified baseline audit** of existing Web Development materials in the repository, synthesizes structural and pedagogical findings from **The Odin Project — Foundations Course** alongside **MDN Web Docs**, **web.dev**, **W3C WCAG 2.2**, **Git/GitHub**, and **OWASP** standards, and proposes a complete, beginner-friendly, industry-relevant **8-Week Web Development Foundations** curriculum tailored natively to Spider Technologies' database schema (`trainings_tb`, `course_modules`, `course_lessons`, `course_resources`, `course_assessments`, `assessment_questions`) and `utils/ContentRenderer.php` safe JSON block engine.

### Key Highlights of the Proposal
- **Original Spider Technologies Authoring (License-Safe):** Respects The Odin Project's `CC BY-NC-SA 4.0` license by synthesizing pedagogical sequencing only and authoring 100% original lesson outlines, hands-on projects, interactive labs, and assessments grounded in open web standards — preserving Spider Technologies' freedom to offer the track either free or paid via Paystack.
- **Balanced 8-Module Architecture:** Expands the starter track from 2 modules / 3 lessons into **8 progressive modules (38 lessons: 13 concept lessons, 12 interactive lab lessons, 5 hands-on portfolio projects/capstone, and 8 assessments totaling 38 MCQ questions)**.
- **Bridges Critical Industry Gaps:** Complements The Odin Project Foundations core (CLI, Git/GitHub, HTML, CSS Box Model, Flexbox, JavaScript, DOM/Events) with beginner-essential topics expected by employers today: **WCAG 2.2 accessibility fundamentals**, **mobile-first responsive design**, **CSS Grid essentials**, **frontend XSS/input-hygiene awareness**, and **live GitHub Pages deployment**.
- **Drop-In Implementation Readiness:** Every proposed lesson maps directly to the verified `course_lessons.lesson_type` enum and `utils/ContentRenderer.php` block types (`heading`, `paragraph`, `callout`, `list`, `table`, `code`, `image`, `video`, `external_link`, `activity`).

---

## Section 1: Verified Existing Repository Baseline & Gap Analysis

> **Status:** **VERIFIED** against repository source files inspected on 2026-12-09.

### 1.1 Exact Repository Inventory of Web Development Assets

| Repository File | Exact Location / Lines | Verified Findings |
|---|---|---|
| `database/seeders/seed_training_platform_courses.php` | Lines 10–11, 1353–1457 | Defines the `$webDevelopment` seed package tagged `curriculum_source = 'starter_curriculum'` (*"Clearly marked starter track awaiting faculty expansion/approval in Admin CMS"*). Currently seeded with `course_status = 'published'`, `slug = 'web-development'`, `duration = '8 Weeks'`, `payments_enabled = false`, `payment_amount_kobo = 0`, `certificate_enabled = true`, `passing_score = 70`, `certified_count = 150`. |
| `database/spider_tech_updated_db.sql` | Lines 403–404, 509, 512, 553–569 | **No legacy Web Development training row exists in `trainings_tb`.** The legacy `trainings_tb` dump (lines 553–569) contains only 1 row: ID `1` (`DIGITAL SKILLS FOR ENTREPRENEURS`). Line 404 is an inquiry inside `messages_tb` (*"Interested in Collaborating on Web Development Projects"*). `services_tb` lists *Software Development* including Web Applications (line 509) and *IT Training* (line 512). |
| `database/migrations/add_training_learning_platform.php` | Lines 32–66, 70–268, 277–286 | Adds LMS columns to `trainings_tb` (`slug`, `course_status`, `is_online_course`, `skill_level`, `duration_label`, `learning_format`, `prerequisites`, `learning_objectives`, `glossary_json`, `certificate_enabled`, `passing_score_percent`, `curriculum_source`), backfills missing slugs, creates 10 normalized LMS tables, and invokes `seed_training_platform_courses.php` when run with `--seed`. |
| `docs/training-platform-audit.md` | Line 103 | Confirms Web Development had no external NotebookLM source and was seeded as an editable starter draft (`curriculum_source = 'starter_curriculum'`). |
| `docs/training-platform-implementation-plan.md` | Lines 62–63 | Confirms Web Development (`slug: web-development`) is tagged `starter_curriculum` with core introductory modules awaiting faculty approval/expansion. |
| `utils/ContentRenderer.php` | Lines 36–206, 229–402 | Supports exactly **10 structured JSON content block types**: `heading` (h2–h4), `paragraph`, `callout` (`info`, `tip`, `warning`, `key_takeaway`), `list` (`unordered`, `ordered`, supports `label`/`detail`), `table`, `code` (`language`, `code`), `image`, `video` (YouTube/Vimeo safe embed), `external_link`, and `activity` (`classifier`, `checklist`, `scenario`, `reflection`). Strictly escapes all HTML/JS. |

### 1.2 Current Seeded Web Development Course Structure (`seed_training_platform_courses.php`, Lines 1354–1457)

- **Course Title / Slug:** `Web Development` / `web-development`
- **Advertised Duration / Status:** `8 Weeks` / `published` (currently visible to learners as a live course!)
- **Learning Objectives (4 items, lines 1373–1378):**
  1. Author semantic, accessible HTML5 pages and responsive CSS3 Flexbox/Grid layouts.
  2. Build interactive client-side interfaces with modern JavaScript (DOM, events, Fetch API).
  3. Develop server-side MVC routes and parameterized MySQL queries safely.
  4. Apply core web security practices (input validation, output escaping, CSRF protection, HTTPS deployment).
- **Modules & Lessons (2 modules, 3 lessons, 55 minutes total):**
  - `wd-m1` — *Module 1: Semantic HTML5 & Responsive CSS3* (lines 1390–1408)
    - `wd-m1-l1` (*Semantic HTML5 Structure & Mobile-First CSS*, `text`, `20 min`, `is_preview: true`): 1 starter-notice callout, 1 paragraph, 1 six-line HTML snippet.
  - `wd-m2` — *Module 2: JavaScript Interactivity & Backend Foundations* (lines 1411–1455)
    - `wd-m2-l1` (*Client Interactivity, Server Validation & Web Security*, `text`, `25 min`): 1 single paragraph block.
    - `wd-m2-q` (*Web Development Foundations Check*, `assessment`, `10 min`): 1 quiz (`Web Development Foundations Quiz`, 70% pass) with **2 MCQ questions** (PDO prepared statements; semantic landmarks).
- **Glossary (lines 1379–1384):** 4 terms (`Semantic HTML`, `Responsive Design`, `Prepared Statement`, `Output Escaping`).
- **Resources (lines 1385–1387):** 1 link (`https://developer.mozilla.org/en-US/docs/Learn` — legacy URL that redirects to MDN's reorganized `Learn_web_development` hub).

### 1.3 Cross-Track Depth Comparison & Verified Gap Analysis

| Dimension | Cybersecurity Foundations (`seed`, L217–945) | Data Analysis Foundations (`seed`, L947–1351) | Current Web Development (`seed`, L1354–1457) | Identified Gap |
|---|---|---|---|---|
| **Curriculum Source** | `notebooklm_verified` | `notebooklm_verified` | `starter_curriculum` | Unreviewed placeholder published live |
| **Advertised Duration** | `6 Weeks` | `6 Weeks` | `8 Weeks` | Severe mismatch: 55 mins of content advertised as 8 weeks |
| **Modules** | 6 (`w1`–`w6`) | 6 (`da-w1`–`da-w6`) | **2** (`wd-m1`, `wd-m2`) | Missing structured weekly/thematic progression |
| **Total Lessons** | 25 (incl. 6 assessments)* | 12 (incl. 6 assessments) | **3** (incl. 1 assessment) | 85–90% content deficit compared to sibling tracks |
| **Interactive Labs (`activity` blocks)** | 7 interactive lessons (classifiers, checklists, log scenario, capstone) | 5 interactive lessons (sorters, scrubber, chart selector, capstone) | **0** | No interactive learning experience |
| **Hands-On Projects / Capstone** | Harbour Press capstone scenario | Oak & Bean Roastery sales audit capstone | **0** | No portfolio artifacts despite `"Hands-On Projects"` format label |
| **Graded Assessments / MCQs** | 6 assessments / 21 MCQs (incl. 6-Q `final_exam`) | 6 assessments / 12 MCQs (incl. `final_exam`) | **1 quiz / 2 MCQs** (no `final_exam`) | Certificate can currently be earned in ~5 minutes by answering 2 questions |
| **Instructor Metadata (`objective`, `prompt`, `tip`)** | Populated across core lessons | Minimal | **None populated** | Missing pedagogical guidance for facilitators |
| **Glossary Terms** | 24 terms (5 categories) | 20 terms (4 categories) | **4 terms** (3 categories) | Underdeveloped terminology reference |
| **Curated Resources** | 4 authoritative URLs | 4 authoritative URLs | **1 URL** (legacy MDN path) | Insufficient self-study reference library |
| **Scope Coherence** | Tightly scoped beginner fundamentals | Tightly scoped beginner lifecycle -> Pandas | Claims full-stack HTML + CSS + JS + Fetch + PHP MVC + MySQL + Security in 2 lessons | Over-promised full-stack scope with zero foundational scaffolding (no CLI, Git, DevTools, JS fundamentals, or CSS Box Model) |

*\*Note on Cybersecurity count: `docs/training-platform-audit.md` (line 101) and `docs/training-platform-implementation-plan.md` (line 59) summarize 23 lessons/assessments, whereas the implemented array in `database/seeders/seed_training_platform_courses.php` (lines 278–944) contains 25 lesson entries (4+4+4+4+5+4).*

### 1.4 Technical Seeding & Platform Constraints Verified for Future Implementation
1. **Seeder Idempotency Quirk (`seed_training_platform_courses.php`, lines 179–180 & 199–200):** `seedCoursePackage()` only inserts `assessment_questions` if `COUNT(*) === 0` and only inserts `course_resources` if `COUNT(*) === 0`. Furthermore, it updates/inserts modules and lessons by `module_code` and `slug` without pruning retired placeholder slugs (`wd-m1-l1`, `wd-m2-l1`, `wd-m2-q`). `code-agent` will need a clean migration/seeder strategy (explicitly retiring or remapping legacy starter records safely without breaking existing enrollments).
2. **`ContentRenderer` Activity Rendering (`utils/ContentRenderer.php`, lines 364–398):**
   - `activity_kind = 'checklist'` renders interactive checkboxes with explanations.
   - `activity_kind = 'classifier'` and `'scenario'` render interactive multiple-choice option buttons with `data-correct-answer` and `data-explanation`.
   - `activity_kind = 'reflection'` renders numbered prompts without option buttons (best paired with a callout or open reflection exercise).
3. **Database Schema Constraints (`database/migrations/add_training_learning_platform.php`):**
   - `course_lessons.lesson_type` ENUM supports: `'text'`, `'video'`, `'interactive'`, `'assessment'`, `'resource'`, `'assignment'`.
   - `course_assessments.assessment_type` ENUM supports: `'quiz'`, `'knowledge_check'`, `'final_exam'`, `'assignment'`.
   - `assessment_questions.question_type` ENUM supports: `'mcq'`, `'true_false'`.
   - `course_resources.resource_type` ENUM supports: `'pdf'`, `'file'`, `'link'`, `'diagram'`, `'dataset'` and supports optional `module_id` and `lesson_id` foreign keys (though the current seeder only populates course-level links at line 201).

---

## Section 2: Verified Reference Research — The Odin Project Foundations & Industry Standards

> **Status:** **VERIFIED** via web research on 2026-12-09. No external pages were fabricated; limitations are explicitly noted below.

### 2.1 The Odin Project — Foundations Course Analysis

**Reference URL:** `https://www.theodinproject.com/paths/foundations/courses/foundations`  
**Source Repository:** `https://github.com/TheOdinProject/curriculum`

The Odin Project (TOP) Foundations course is a widely respected, project-based beginner web development curriculum designed to take absolute beginners from zero coding knowledge to building working, version-controlled, interactive browser applications before choosing a specialized full-stack track (Full Stack JavaScript or Full Stack Ruby on Rails).

#### Verified Section & Lesson Sequence (8 Sections, 5 Core Projects)

| # | TOP Section | Verified Lessons | Embedded Hands-On Projects |
|---|---|---|---|
| 1 | **Introduction** | How This Course Will Work; Introduction to Web Development; Motivation and Mindset; Asking For Help; Join the Odin Community | — |
| 2 | **Prerequisites** | How Does the Web Work?; Installations; Text Editors (VS Code); Command Line Basics; Setting up Git | — |
| 3 | **Git Basics** | Introduction to Git; Git Basics (staging, committing, pushing to GitHub) | — |
| 4 | **HTML Foundations** | Introduction to HTML and CSS; Elements and Tags; HTML Boilerplate; Working with Text; Lists; Links and Images; Commit Messages | **Project: Recipes** (multi-page semantic HTML site pushed to GitHub & deployed via GitHub Pages) |
| 5 | **CSS Foundations** | Intro to CSS; The Cascade; Inspecting HTML and CSS (DevTools); The Box Model; Block and Inline | — |
| 6 | **Flexbox** | Introduction to Flexbox; Growing and Shrinking; Axes; Alignment | **Project: Landing Page** (multi-section layout styled from scratch with Flexbox) |
| 7 | **JavaScript Basics** | Variables and Operators; Installing Node.js; Data Types and Conditionals; JavaScript Developer Tools; Function Basics; Problem Solving; Understanding Errors; Clean Code; Loops and Arrays; DOM Manipulation and Events; Revisiting Rock Paper Scissors; Object Basics | **Project: Rock Paper Scissors** (console version, then revisited with DOM UI); **Project: Etch-a-Sketch** (dynamic DOM grid + events); **Project: Calculator** (stateful arithmetic UI app) |
| 8 | **Conclusion** | Choose Your Path Forward (Full Stack JavaScript vs. Full Stack Ruby on Rails) | — |

#### Verified Pedagogical Strengths Worth Adopting
1. **Tooling Before Syntax:** Introduces how the web works, terminal navigation, VS Code, and Git/GitHub *before* writing code so learners build real developer habits from Day 1.
2. **Iterative Project Escalation:** Each concept culminates in a tangible browser project (HTML multi-page site -> Flexbox landing page -> console JS logic -> interactive DOM UI -> stateful web app), preventing passive "tutorial hell."
3. **Problem-Solving & Debugging Metacognition:** Explicitly teaches *Problem Solving*, *Understanding Errors*, *Clean Code*, and *DevTools inspection* as first-class skills rather than assuming beginners absorb them automatically.
4. **Early Live Deployment:** Introduces GitHub Pages early so learners publish live URLs they can share in a portfolio.

#### Verified Scope Gaps in TOP Foundations (Relative to Standalone Beginner Readiness)
Verified against TOP's broader curriculum map (`theodinproject.com` Intermediate & Advanced HTML/CSS paths) and the **MDN Web Docs Front-End Curriculum**:
1. **Responsive Design & Media Queries:** Deferred in TOP until *Advanced HTML and CSS*; however, standalone beginner graduates in 2026 must build mobile-friendly pages immediately (mobile-first design is critical in Nigeria/global mobile-dominant markets).
2. **CSS Grid:** Deferred in TOP until *Intermediate HTML and CSS*; an introductory overview of 2D CSS Grid alongside Flexbox helps learners choose the right layout tool early.
3. **Accessibility (WCAG 2.2 / Semantic Landmarks / Contrast / Forms):** Deferred in TOP until *Advanced HTML and CSS*; MDN Curriculum and `web.dev` treat accessibility and semantic forms as core foundational skills from Module 1.
4. **HTML Forms:** Not covered in TOP Foundations; essential for any practical website (contact forms, registration forms, interactive inputs).
5. **Basic Web Security Hygiene:** TOP Foundations focuses purely on client-side mechanics; introducing beginner web security hygiene (`textContent` vs. `innerHTML` XSS prevention, HTTPS awareness, client vs. server validation boundaries) creates strong cross-track synergy with Spider Technologies' **Cybersecurity Foundations** course.
6. **OS Setup Friction:** TOP recommends Linux/WSL virtual machines in *Installations*, which creates high drop-off risk for Windows beginners on modest laptops. Spider Technologies should offer a streamlined Windows/macOS/Linux browser + VS Code + Git Bash setup path (with optional WSL/Node.js guidance).

### 2.2 Licensing & Attribution Analysis (Critical Compliance Finding)

- **Verified License:** The Odin Project curriculum repository (`github.com/TheOdinProject/curriculum`) is licensed under **Creative Commons Attribution-NonCommercial-ShareAlike 4.0 International (`CC BY-NC-SA 4.0`)**.
- **Compliance Implication:**
  - `CC BY-NC-SA 4.0` prohibits **commercial use** (`NC`) and requires **ShareAlike** (`SA`) on derivative works.
  - Because Spider Technologies operates a commercial training platform with optional **Paystack paid enrollments** (`trainings_tb.payments_enabled`), Spider Technologies **MUST NOT copy, paraphrase, or create derivative text/exercises from The Odin Project's copyrighted lesson prose or project specifications**.
  - **Safe Path Adopted Here:** High-level curriculum concepts, topic ordering, and standard industry skills (HTML, CSS, Flexbox, JS, Git) are not copyrightable. Spider Technologies must author **100% original lesson content, original code snippets, original interactive labs, original project briefs, and original MCQ banks** grounded in open web standards (W3C, WHATWG, MDN, web.dev), while transparently attributing The Odin Project Foundations as an inspirational reference for pedagogical sequencing.

### 2.3 Complementary Authoritative Industry Standards Researched

| Authority / Platform | Verified URL | Role in Spider Technologies Curriculum |
|---|---|---|
| **MDN Web Docs — Learn Web Development & MDN Curriculum** | `https://developer.mozilla.org/en-US/docs/Learn_web_development` | Canonical front-end baseline covering Web Standards, Semantic HTML, CSS Fundamentals & Layout, JavaScript Fundamentals, Accessibility, Design basics, and Git/GitHub. |
| **Google web.dev — Learn Courses** | `https://web.dev/learn/html/`, `https://web.dev/learn/css/`, `https://web.dev/learn/javascript/`, `https://web.dev/learn/accessibility/`, `https://web.dev/learn/design/` | Modern, evergreen standards-based guides for HTML, CSS, JS, responsive design, and inclusive accessibility. |
| **W3C — WCAG 2.2 Recommendation** | `https://www.w3.org/TR/WCAG22/` | International web accessibility standard (color contrast, keyboard focus appearance, target sizing, semantic structure). |
| **W3C Markup & CSS Validators** | `https://validator.w3.org/` & `https://jigsaw.w3.org/css-validator/` | Free official validation tools for beginner code quality checks. |
| **Pro Git Book (Official Git Docs)** | `https://git-scm.com/book/` | Authoritative open reference for Git commits, branching, and remotes. |
| **GitHub Pages Documentation** | `https://docs.github.com/en/pages` | Official static site deployment workflow for student portfolios. |
| **The Modern JavaScript Tutorial** | `https://javascript.info/` | Beginner-to-intermediate ES6+ JavaScript, DOM, and browser API reference. |
| **VS Code & Chrome DevTools Docs** | `https://code.visualstudio.com/docs` & `https://developer.chrome.com/docs/devtools` | Official editor and browser debugging/Lighthouse documentation. |
| **OWASP Top Ten** | `https://owasp.org/www-project-top-ten/` | Authoritative awareness baseline for XSS, injection, and secure web development habits. |

### 2.4 Research Access Limitations (Transparent Disclosure)
- Direct raw HTML fetching of individual sub-lesson pages on `theodinproject.com` was not performed; curriculum structure, section ordering, lesson titles, project titles, and repository licensing (`CC BY-NC-SA 4.0`) were verified via Google-grounded web search results indexing `theodinproject.com` and `github.com/TheOdinProject/curriculum`. No unverified lesson prose was assumed or copied.

---

## Section 3: Proposed Restructured Web Development Course Overview

> **Status:** **PROPOSED RECOMMENDATION** — Pending Gate 1 Stakeholder Approval.

### 3.1 Course Metadata Proposal (`trainings_tb` Alignment)

| `trainings_tb` Field | Current Starter Value | Proposed Restructured Value | Rationale |
|---|---|---|---|
| `training_name` | `Web Development` | **`Web Development Foundations`** *(or retain `Web Development` — see Gate 1 Decision D2)* | Aligns naming convention with *Cybersecurity Foundations* and *Data Analysis Foundations* while signaling a clear Foundations -> Full Stack pathway. |
| `slug` | `web-development` | **`web-development`** *(keep unchanged)* | Preserves existing URLs (`/trainings/web-development`), bookmarks, and any existing `course_enrollments`. |
| `course_status` | `published` | **`draft` during build -> `published` after Gate 3 QA** *(or update atomically via seeded release)* | Prevents learners from seeing half-migrated content during implementation. |
| `skill_level` | `Beginner` | **`Beginner`** | Zero prior coding background required. |
| `duration_label` | `8 Weeks` | **`8 Weeks (Approx. 4–6 hrs/week)`** *(or `8 Weeks`)* | Realistically matches 38 lessons, 17 interactive activity blocks, 5 projects, and 8 assessments (~19.3 hrs guided + ~15–25 hrs independent project build). |
| `learning_format` | `Self-Paced Online & Hands-On Projects` | **`Self-Paced Online & Portfolio Projects`** | Emphasizes tangible deployed GitHub Pages portfolio outcomes. |
| `prerequisites` | `Basic computer literacy. No prior programming experience required.` | **`Everyday computer literacy (managing files, installing apps, using a web browser). No prior programming or design experience required.`** | Clarifies exact starting point without intimidating beginners. |
| `curriculum_source` | `starter_curriculum` | **`spidertech_odin_aligned`** *(or `faculty_reviewed`)* | Replaces starter placeholder tag once approved at Gate 1 and implemented. |
| `certificate_enabled` | `1` (`true`) | **`1` (`true`)** | Earned upon completing all published lessons and passing all 8 required assessments (>= 70%). |
| `passing_score_percent` | `70` | **`70`** | Consistent with Cybersecurity and Data Analysis tracks. |
| `payments_enabled` | `0` (`false`) | **Pending Gate 1 Decision D4** (currently Free / `0` kobo) | Preserves current free access unless leadership approves a Paystack fee tier. |

### 3.2 Target Audience & Learner Persona
- **Complete Beginners & Career Switchers:** Students, graduates, entrepreneurs, and professionals with zero coding background seeking a structured entry into software/web engineering.
- **Digital Creators & SMEs:** Learners from Spider Technologies' digital skills ecosystem who want to move beyond no-code builders to build, customize, and deploy fast, accessible websites.
- **Prerequisite Feeder for Advanced Tracks:** Prepares learners for future Spider Technologies intermediate courses (e.g., *Full-Stack PHP & MySQL Web Applications* or *Modern JavaScript & Frontend Frameworks*).

### 3.3 Proposed Course-Level Measurable Learning Objectives (`trainings_tb.learning_objectives`)
By the end of **Web Development Foundations**, learners will be able to:
1. **Explain** how the web operates (browsers, DNS, HTTP/HTTPS, client-server request/response cycles) and navigate a local project workspace using the command line, VS Code, and browser DevTools.
2. **Manage** code history and collaborate reliably using Git (`init`, `status`, `add`, `commit`, `branch`) and GitHub remote repositories with clear commit conventions.
3. **Author** valid, semantic, accessible HTML5 pages and forms aligned with W3C HTML standards and WCAG 2.2 baseline practices.
4. **Style** responsive, mobile-first web layouts using the CSS Box Model, Cascade/Specificity, Flexbox, introductory CSS Grid, fluid units, and media queries.
5. **Write** clean, modular modern JavaScript (ES6+) using variables, conditionals, functions, arrays, loops, objects, and structured debugging techniques.
6. **Build** interactive browser interfaces using DOM manipulation, event handling, client-side state (`localStorage`), and introductory JSON/`fetch()` API concepts.
7. **Apply** foundational frontend web security hygiene (HTTPS awareness, safe DOM rendering with `textContent` vs. `innerHTML`, and distinguishing client-side UX validation from server-side security).
8. **Validate, audit, and deploy** a portfolio of live static web projects to GitHub Pages using W3C Validators and Chrome Lighthouse.

---

## Section 4: Proposed Curriculum Architecture — Courses -> Modules -> Lessons

> **Status:** **PROPOSED RECOMMENDATION** — Designed natively for `course_modules`, `course_lessons`, and `utils/ContentRenderer.php`.

### 4.1 Curriculum Progression Overview (8 Modules, 38 Lessons)

| Module Code | Week / Module Title | Concept (`text`) | Interactive Labs (`interactive`) | Projects (`assignment`) | Quizzes (`assessment`) | Total Lessons | Est. Guided Time |
|---|---|---:|---:|---:|---:|---:|---:|
| `wd-m1` | Week 1: How the Web Works & Developer Setup | 1 | 2 | 0 | 1 | 4 | 80 min |
| `wd-m2` | Week 2: Version Control with Git & GitHub | 2 | 1 | 0 | 1 | 4 | 85 min |
| `wd-m3` | Week 3: Semantic HTML5, Forms & Accessibility | 2 | 1 | 1 | 1 | 5 | 150 min |
| `wd-m4` | Week 4: CSS3 Foundations, Cascade & Box Model | 1 | 2 | 0 | 1 | 4 | 90 min |
| `wd-m5` | Week 5: Flexbox, CSS Grid Intro & Responsive Design | 2 | 1 | 1 | 1 | 5 | 180 min |
| `wd-m6` | Week 6: JavaScript Programming & Problem Solving | 2 | 2 | 1 | 1 | 6 | 180 min |
| `wd-m7` | Week 7: DOM Manipulation, Events & Web APIs | 2 | 1 | 1 | 1 | 5 | 185 min |
| `wd-m8` | Week 8: Security, Deployment, Capstone & Next Steps | 1 | 2 | 1 | 1 | 5 | 210 min |
| **Total** | **8 Modules (8-Week Foundations Track)** | **13** | **12** | **5** | **8** | **38** | **1,160 min (~19.3 hrs guided + ~15–25 hrs project build)** |

*Preview Lessons Included:* 3 free preview lessons (`wd-m1-l1`, `wd-m1-l2`, `wd-m3-l1`) to allow prospective learners to inspect lesson quality before enrolling.

---

### 4.2 Detailed Module & Lesson Outlines (Mapped to `ContentRenderer` JSON Blocks)

#### Module 1 (`wd-m1`): Week 1 — How the Web Works & Developer Environment Setup
- **Module Summary:** Demystify what happens when you type a URL, configure a reliable beginner developer toolkit (VS Code, Chrome DevTools, terminal), and practise essential command-line navigation.
- **Module Learning Objectives:**
  - Trace a web page request from browser to DNS, server, and rendered HTML/CSS/JS response.
  - Configure VS Code, a clean project folder structure, and Browser DevTools on Windows, macOS, or Linux.
  - Execute essential terminal commands (`pwd`, `ls`, `cd`, `mkdir`, `touch`, `mv`, `rm`) safely.

| Code | Slug | Lesson Title | Type | Min | Preview | Measurable Lesson Objective | Recommended `ContentRenderer` JSON Blocks |
|---|---|---|---|---:|:---:|---|---|
| `wd-m1-l1` | `how-the-web-works-clients-servers` | How the Web Works: Browsers, DNS, HTTP & Client-Server Basics | `text` | 20 | **Yes** | Diagram the request-response lifecycle linking URLs, DNS, HTTP/HTTPS, and HTML/CSS/JS files. | `heading`, `paragraph`, `list` (ordered 5-step request flow), `table` (Frontend vs Backend responsibilities), `callout` (`key_takeaway`), `external_link` (MDN: How the Web Works) |
| `wd-m1-l2` | `developer-toolkit-vscode-devtools` | Setting Up Your Developer Toolkit: VS Code & Browser DevTools | `interactive` | 25 | **Yes** | Install VS Code, configure recommended formatting/live-preview extensions, and open Browser DevTools Elements & Console panels. | `heading`, `paragraph`, `list` (Windows/macOS/Linux setup steps), `callout` (`tip`: clean folder naming conventions without spaces), `activity` (`checklist`: 6-item environment readiness checklist) |
| `wd-m1-l3` | `command-line-basics-for-web-dev` | Command Line Essentials for Web Developers | `interactive` | 25 | No | Navigate directories and create, inspect, move, and safely remove project files from the terminal. | `heading`, `table` (Core CLI commands: `pwd`, `ls`, `cd`, `mkdir`, `touch`, `cp`, `mv`), `code` (`bash`: starter project folder creation), `callout` (`warning`: irreversible `rm -rf`), `activity` (`classifier`: match 5 tasks to the right CLI command) |
| `wd-m1-q` | `wd-module-1-knowledge-check` | Module 1 Knowledge Check | `assessment` | 10 | No | Verify understanding of HTTP/DNS, client vs. server roles, and safe CLI navigation. | `paragraph` + `course_assessments` (`knowledge_check`, 4 MCQs, 70% pass) |

- **Instructor Notes / Prompts:** Ask learners to open DevTools (`F12`) on `spidertech.com.ng` and inspect the Network tab to observe live HTML, CSS, JS, and image requests.

---

#### Module 2 (`wd-m2`): Week 2 — Version Control with Git & GitHub Workflows
- **Module Summary:** Learn why professional developers never rely on `final_v2_final.zip`, master local Git snapshots and clear commit messages, and sync repositories with GitHub.
- **Module Learning Objectives:**
  - Differentiate between working directory, staging area, local repository, and remote repository (GitHub).
  - Execute the atomic Git workflow (`git init`, `git status`, `git add`, `git commit`, `git log`) with descriptive commit messages.
  - Push local repositories to GitHub and explain how branches isolate feature work safely.

| Code | Slug | Lesson Title | Type | Min | Preview | Measurable Lesson Objective | Recommended `ContentRenderer` JSON Blocks |
|---|---|---|---|---:|:---:|---|---|
| `wd-m2-l1` | `intro-version-control-git-concepts` | Why Version Control Matters: Git Architecture & Snapshots | `text` | 20 | No | Explain the three Git states (Modified, Staged, Committed) and why version control protects team and solo projects. | `heading`, `paragraph`, `list` (3 Git file states), `table` (Git vs GitHub comparison), `callout` (`info`: Git vs GitHub distinction) |
| `wd-m2-l2` | `git-core-workflow-and-commit-messages` | Essential Git Workflow & Writing Clear Commit Messages | `interactive` | 30 | No | Stage specific files, record atomic commits, inspect history, and write concise imperative commit subjects. | `code` (`bash`: `git config`, `init`, `status`, `add`, `commit -m`, `log --oneline`), `table` (Weak vs Strong commit messages), `activity` (`scenario`: 4 Git workflow troubleshooting decisions) |
| `wd-m2-l3` | `github-remotes-branches-pull-requests` | Syncing with GitHub: Remotes, Push/Pull & Introductory Branching | `text` | 25 | No | Connect a local Git repository to GitHub via HTTPS/SSH, push commits, and create a safe feature branch. | `heading`, `code` (`bash`: `git remote add`, `git push -u origin main`, `git switch -c`), `callout` (`warning`: never commit passwords, `.env`, or API keys), `external_link` (Pro Git Book) |
| `wd-m2-q` | `wd-module-2-knowledge-check` | Module 2 Knowledge Check | `assessment` | 10 | No | Confirm mastery of staging vs. committing, Git vs. GitHub, and safe secret hygiene. | `paragraph` + `course_assessments` (`knowledge_check`, 4 MCQs, 70% pass) |

---

#### Module 3 (`wd-m3`): Week 3 — Semantic HTML5, Forms & Web Accessibility Foundations
- **Module Summary:** Build the accessible structural backbone of modern web pages using valid HTML5 boilerplate, semantic landmarks, media, forms, and WCAG 2.2 accessibility practices.
- **Module Learning Objectives:**
  - Author a valid HTML5 document boilerplate (`<!DOCTYPE html>`, `lang`, `charset`, `viewport`, `<title>`).
  - Structure web content using semantic landmarks (`<header>`, `<nav>`, `<main>`, `<article>`, `<section>`, `<footer>`) and proper heading hierarchy (`<h1>`–`<h6>`).
  - Construct accessible links, lists, images (with descriptive `alt` text), and HTML forms with explicit `<label>` bindings and native validation attributes.

| Code | Slug | Lesson Title | Type | Min | Preview | Measurable Lesson Objective | Recommended `ContentRenderer` JSON Blocks |
|---|---|---|---|---:|:---:|---|---|
| `wd-m3-l1` | `html5-boilerplate-elements-text` | HTML5 Boilerplate, Elements, Attributes & Text Hierarchy | `text` | 25 | **Yes** | Create a valid HTML5 page with well-nested elements, heading hierarchy, paragraphs, and emphasized text. | `heading`, `code` (`html`: clean HTML5 boilerplate), `list` (Anatomy of an HTML element: opening tag, attributes, content, closing tag), `callout` (`tip`: one `<h1>` per page; never choose headings for font size) |
| `wd-m3-l2` | `semantic-landmarks-links-images-a11y` | Semantic Landmarks, Lists, Links, Images & Accessibility Basics | `interactive` | 30 | No | Replace generic `<div>` soup with semantic HTML5 elements, relative/absolute links, and WCAG-compliant image `alt` attributes. | `table` (Non-semantic vs Semantic equivalents & assistive tech benefits), `code` (`html`: semantic page skeleton + `<a rel="noopener noreferrer">` + `<img alt>`), `activity` (`classifier`: pick the best semantic tag or `alt` attribute for 5 real-world snippets) |
| `wd-m3-l3` | `accessible-html-forms-and-validation` | Building Accessible HTML Forms & Native Input Validation | `text` | 25 | No | Build structured forms using `<form>`, `<label for>`, semantic `<input>` types (`email`, `tel`, `date`), `<fieldset>`, and HTML5 validation attributes (`required`, `minlength`). | `heading`, `code` (`html`: accessible contact/registration form), `callout` (`warning`: HTML5 validation aids UX only — never replaces server-side checks), `external_link` (W3C Markup Validator) |
| `wd-m3-p1` | `project-1-recipe-resource-directory` | Hands-On Project 1: Multi-Page Recipe & Local Cuisine Directory | `assignment` | 60 | No | Build and commit a 4-page valid, semantic, accessible HTML-only website linking an index page to 3 detailed recipe pages. | `heading`, `paragraph` (Original project brief), `list` (ordered step-by-step deliverables), `activity` (`checklist`: 6-point W3C & accessibility self-review rubric), `callout` (`tip`: commit after each page) |
| `wd-m3-q` | `wd-module-3-knowledge-check` | Module 3 Knowledge Check | `assessment` | 10 | No | Verify mastery of HTML5 boilerplate, semantic landmarks, relative paths, and form accessibility. | `paragraph` + `course_assessments` (`knowledge_check`, 4 MCQs, 70% pass) |

---

#### Module 4 (`wd-m4`): Week 4 — CSS3 Foundations, The Cascade & Box Model
- **Module Summary:** Transform plain HTML documents into polished visual interfaces by mastering CSS selectors, specificity, inheritance, the Box Model, typography, and WCAG color contrast.
- **Module Learning Objectives:**
  - Predict which CSS rule wins using Cascade origin, Specificity weights, and source order.
  - Control element spacing accurately using the CSS Box Model (`content`, `padding`, `border`, `margin`) and `box-sizing: border-box`.
  - Inspect, debug, and refine typography, colors, and contrast ratios using Browser DevTools.

| Code | Slug | Lesson Title | Type | Min | Preview | Measurable Lesson Objective | Recommended `ContentRenderer` JSON Blocks |
|---|---|---|---|---:|:---:|---|---|
| `wd-m4-l1` | `css-selectors-cascade-specificity` | CSS Selectors, Inheritance, Specificity & The Cascade | `interactive` | 30 | No | Link external stylesheets, write clean class-based selectors, and calculate selector specificity accurately. | `heading`, `code` (`css`: element, class, ID, descendant, pseudo-class `:hover`/`:focus-visible`), `table` (Specificity hierarchy: inline > ID > class > element), `callout` (`warning`: avoid overusing `!important`), `activity` (`classifier`: determine which CSS rule wins in 4 cascade puzzles) |
| `wd-m4-l2` | `css-box-model-block-inline` | The CSS Box Model, `border-box` Sizing & Display Modes | `text` | 25 | No | Calculate rendered element dimensions under `content-box` vs. `border-box` and distinguish `block`, `inline`, and `inline-block`. | `heading`, `paragraph`, `code` (`css`: universal `box-sizing: border-box` reset + spacing example), `table` (`block` vs `inline` vs `inline-block` behavior), `callout` (`key_takeaway`: margin vs padding mental model) |
| `wd-m4-l3` | `typography-color-contrast-devtools` | Web Typography, WCAG Color Contrast & CSS Debugging in DevTools | `interactive` | 25 | No | Apply readable typography scales (`rem`, `line-height`), verify WCAG AA contrast (>= 4.5:1), and inspect live Box Model diagrams in DevTools. | `heading`, `list` (Typography & contrast best practices), `code` (`css`: CSS custom properties `--brand-primary`, `--ink-dark`), `activity` (`scenario`: diagnose 4 common CSS layout/contrast bugs using DevTools clues) |
| `wd-m4-q` | `wd-module-4-knowledge-check` | Module 4 Knowledge Check | `assessment` | 10 | No | Confirm understanding of specificity, `box-sizing: border-box`, display modes, and color contrast. | `paragraph` + `course_assessments` (`knowledge_check`, 4 MCQs, 70% pass) |

---

#### Module 5 (`wd-m5`): Week 5 — Modern Layouts: Flexbox, CSS Grid Intro & Responsive Design
- **Module Summary:** Build modern, multi-device web layouts using CSS Flexbox for one-dimensional alignment, introductory CSS Grid for two-dimensional page sections, and mobile-first media queries.
- **Module Learning Objectives:**
  - Arrange navigation bars, card rows, and centered hero sections using Flexbox (`flex-direction`, `justify-content`, `align-items`, `gap`, `flex-wrap`, `flex`).
  - Construct responsive multi-column grids using CSS Grid (`grid-template-columns`, `fr`, `repeat(auto-fit, minmax(...))`) and decide when to use Flexbox vs. Grid.
  - Adapt page layouts cleanly from 360px smartphones to desktop viewports using fluid units (`%`, `rem`, `clamp()`) and mobile-first `@media` queries.

| Code | Slug | Lesson Title | Type | Min | Preview | Measurable Lesson Objective | Recommended `ContentRenderer` JSON Blocks |
|---|---|---|---|---:|:---:|---|---|
| `wd-m5-l1` | `css-flexbox-axes-alignment-sizing` | Mastering CSS Flexbox: Axes, Alignment, Growing & Shrinking | `interactive` | 30 | No | Control main-axis and cross-axis alignment and flexible item sizing with `display: flex`. | `heading`, `table` (Flex container vs Flex item properties), `code` (`css`: responsive navbar + 3-card row), `callout` (`tip`: how `flex-direction: column` swaps main and cross axes), `activity` (`classifier`: pick the Flexbox property that achieves 5 layout goals) |
| `wd-m5-l2` | `css-grid-intro-flexbox-vs-grid` | Introduction to CSS Grid & Choosing Flexbox vs. Grid | `text` | 25 | No | Build a two-dimensional card grid using `display: grid` and `minmax()`, and select Flexbox (1D) vs. Grid (2D) appropriately. | `heading`, `code` (`css`: responsive auto-fit card grid), `table` (Flexbox vs CSS Grid decision matrix), `external_link` (web.dev Learn CSS Layout) |
| `wd-m5-l3` | `mobile-first-responsive-design` | Mobile-First Responsive Design: Fluid Units & Media Queries | `text` | 25 | No | Author mobile-first stylesheets with responsive images (`max-width: 100%`) and `@media (min-width: ...)` breakpoints. | `heading`, `code` (`css`: mobile-first breakpoint progression), `list` (5 responsive testing viewports in DevTools), `callout` (`key_takeaway`: design for 375px first, then enhance upward) |
| `wd-m5-p2` | `project-2-responsive-business-landing-page` | Hands-On Project 2: Responsive Small-Business Landing Page | `assignment` | 90 | No | Design, code, and commit a 5-section responsive landing page (header/nav, hero, feature cards, testimonial/quote, CTA + footer) using Flexbox and Grid. | `heading`, `paragraph` (Original SME landing page brief), `list` (ordered section specs & responsive criteria), `activity` (`checklist`: 7-point layout, responsive & accessibility self-audit) |
| `wd-m5-q` | `wd-module-5-knowledge-check` | Module 5 Knowledge Check | `assessment` | 10 | No | Verify mastery of Flexbox axes, CSS Grid use cases, and mobile-first media queries. | `paragraph` + `course_assessments` (`knowledge_check`, 4 MCQs, 70% pass) |

---

#### Module 6 (`wd-m6`): Week 6 — JavaScript Core Programming & Problem Solving
- **Module Summary:** Transition from static styling to real programming logic using modern ES6+ JavaScript, structured problem-solving techniques, error reading, and clean code habits.
- **Module Learning Objectives:**
  - Declare variables with `const` and `let`, manipulate primitive types, and evaluate conditional expressions using strict equality (`===`).
  - Write reusable functions, transform collections using arrays/loops (`for...of`, `map`, `filter`), and model structured records with JavaScript objects.
  - Break unfamiliar programming tasks into pseudocode and diagnose `SyntaxError`, `ReferenceError`, and `TypeError` messages in DevTools.

| Code | Slug | Lesson Title | Type | Min | Preview | Measurable Lesson Objective | Recommended `ContentRenderer` JSON Blocks |
|---|---|---|---|---:|:---:|---|---|
| `wd-m6-l1` | `js-variables-data-types-operators` | JavaScript Basics: `const`/`let`, Data Types & Operators | `text` | 25 | No | Declare scoped variables, use template literals, and avoid common type-coercion pitfalls (`==` vs `===`). | `heading`, `code` (`javascript`: `const`/`let`, strings, numbers, booleans, template literals), `table` (Primitive data types & `typeof`), `callout` (`tip`: default to `const`, use `let` only when reassigning, avoid `var`) |
| `wd-m6-l2` | `js-conditionals-functions-clean-code` | Conditionals, Functions & Clean Code Habits | `interactive` | 30 | No | Write clear `if/else` branching, reusable pure functions, and readable camelCase identifiers. | `heading`, `code` (`javascript`: function declarations, arrow functions, early returns), `list` (Clean code guidelines for beginners), `activity` (`scenario`: trace output & refactor 4 logic snippets) |
| `wd-m6-l3` | `js-arrays-loops-objects-problem-solving` | Arrays, Loops, Objects & Programmer Problem Solving | `text` | 30 | No | Iterate over arrays, model structured data as objects, and apply a 4-step problem-solving framework (Understand -> Plan/Pseudocode -> Divide -> Test). | `heading`, `code` (`javascript`: arrays, `for...of`, `.filter()`, `.map()`, object properties/methods), `list` (ordered 4-step problem-solving workflow), `external_link` (javascript.info) |
| `wd-m6-l4` | `js-understanding-errors-devtools-debugging` | Understanding JavaScript Errors & Debugging in DevTools | `interactive` | 25 | No | Read browser console stack traces, distinguish common JS error types, and inspect runtime values with `console.log()` and breakpoints. | `table` (`SyntaxError`, `ReferenceError`, `TypeError` causes & fixes), `code` (`javascript`: buggy snippet + stack trace walkthrough), `activity` (`classifier`: diagnose 4 console error messages) |
| `wd-m6-p3` | `project-3-console-rock-paper-scissors` | Hands-On Project 3: Browser Console Game — Rock, Paper, Scissors | `assignment` | 60 | No | Plan with pseudocode and implement a 5-round Rock, Paper, Scissors game with score tracking, case-insensitive input handling, and helper functions. | `heading`, `paragraph` (Original game brief), `list` (ordered functional milestones), `activity` (`checklist`: 6-point logic & edge-case verification checklist) |
| `wd-m6-q` | `wd-module-6-knowledge-check` | Module 6 Knowledge Check | `assessment` | 10 | No | Confirm understanding of `const`/`let`, strict equality, functions, arrays/objects, and error types. | `paragraph` + `course_assessments` (`knowledge_check`, 4 MCQs, 70% pass) |

---

#### Module 7 (`wd-m7`): Week 7 — DOM Manipulation, Events & Interactive Web Interfaces
- **Module Summary:** Connect JavaScript to live HTML and CSS through the Document Object Model (DOM), handle user events cleanly, persist data with `localStorage`, and introduce asynchronous JSON/`fetch()` requests.
- **Module Learning Objectives:**
  - Query, create, update, and remove DOM nodes safely using `querySelector`, `createElement`, `textContent`, and `classList`.
  - Attach `addEventListener` callbacks, prevent default form submission when appropriate, and apply event delegation for dynamic UI lists.
  - Persist simple browser state with JSON/`localStorage` and explain how `fetch()` retrieves JSON data from external APIs.

| Code | Slug | Lesson Title | Type | Min | Preview | Measurable Lesson Objective | Recommended `ContentRenderer` JSON Blocks |
|---|---|---|---|---:|:---:|---|---|
| `wd-m7-l1` | `dom-tree-selecting-updating-safely` | The DOM Tree: Selecting, Creating & Updating Elements Safely | `text` | 30 | No | Traverse and modify DOM nodes while preferring `textContent` over `innerHTML` for untrusted user text. | `heading`, `code` (`javascript`: `querySelector`, `createElement`, `textContent`, `classList.toggle`, `append`), `callout` (`warning`: XSS risk of injecting user input into `innerHTML`), `external_link` (MDN: Introduction to the DOM) |
| `wd-m7-l2` | `events-listeners-forms-delegation` | Events, Event Delegation & Interactive UI State | `interactive` | 30 | No | Handle `click`, `input`, `submit`, and `keydown` events cleanly and upgrade console logic into an interactive webpage UI. | `heading`, `code` (`javascript`: `addEventListener`, `event.preventDefault()`, event delegation with `event.target.closest()`), `callout` (`tip`: revisit Project 3 by adding buttons and a live scoreboard in the DOM!), `activity` (`scenario`: choose the right event pattern for 4 interactive UI situations) |
| `wd-m7-l3` | `json-localstorage-fetch-api-intro` | JSON, Browser `localStorage` & Introduction to `fetch()` | `text` | 25 | No | Serialize/parse JSON with `localStorage` and read a basic asynchronous `fetch()` + `async/await` request with error handling. | `heading`, `code` (`javascript`: `JSON.stringify`/`parse`, `localStorage`, and a minimal `async`/`await` `fetch()` with `try/catch` and `response.ok`), `callout` (`info`: why `localStorage` is for non-sensitive UI preferences only, never passwords/tokens) |
| `wd-m7-p4` | `project-4-interactive-dom-app` | Hands-On Project 4: Interactive Browser App (Sketchpad Grid *or* Calculator) | `assignment` | 90 | No | Build a responsive, keyboard-accessible interactive browser application combining clean CSS layout, modular JS state, and DOM event handling. | `heading`, `paragraph` (Choice of two structured builds: Option A — Dynamic Pixel Sketchpad; Option B — Four-Function Keyboard-Friendly Calculator), `list` (ordered functional specs & edge cases such as divide-by-zero), `activity` (`checklist`: 7-point UI, keyboard & state-bug self-audit) |
| `wd-m7-q` | `wd-module-7-knowledge-check` | Module 7 Knowledge Check | `assessment` | 10 | No | Verify mastery of DOM selection/creation, `textContent` safety, event delegation, and JSON/`fetch()` basics. | `paragraph` + `course_assessments` (`knowledge_check`, 4 MCQs, 70% pass) |

---

#### Module 8 (`wd-m8`): Week 8 — Web Security Basics, Deployment, Portfolio Capstone & Next Steps
- **Module Summary:** Harden beginner web projects with foundational web security habits, audit quality with W3C Validators and Chrome Lighthouse, deploy a live portfolio to GitHub Pages, and chart next steps into full-stack engineering.
- **Module Learning Objectives:**
  - Identify common beginner web security risks (XSS via `innerHTML`, plaintext HTTP, exposed secrets in Git, trusting client-side validation) and apply safe mitigations.
  - Validate HTML/CSS, run Chrome Lighthouse Accessibility/Performance audits, and publish live repositories via GitHub Pages.
  - Deliver a live, responsive personal developer portfolio showcasing course projects and explain next pathways (Backend PHP/MySQL, Node.js, or Frontend Frameworks).

| Code | Slug | Lesson Title | Type | Min | Preview | Measurable Lesson Objective | Recommended `ContentRenderer` JSON Blocks |
|---|---|---|---|---:|:---:|---|---|
| `wd-m8-l1` | `web-security-essentials-for-developers` | Web Security Essentials for Beginners: HTTPS, Validation & XSS Hygiene | `interactive` | 25 | No | Distinguish client-side UX validation from server-side security and prevent basic DOM XSS and accidental secret leaks in Git. | `heading`, `table` (4 beginner web risks: DOM XSS, Client-Only Validation, Exposed Secrets in Git, Unencrypted HTTP -> Practical Developer Fix), `callout` (`key_takeaway`: connects directly to Spider Technologies' Cybersecurity Foundations track), `activity` (`classifier`: classify 5 coding practices as Secure Habit vs. Security Risk) |
| `wd-m8-l2` | `validation-lighthouse-github-pages-deploy` | Code Validation, Lighthouse Audits & Deploying to GitHub Pages | `interactive` | 25 | No | Validate markup/CSS with W3C tools, interpret Lighthouse scores, and deploy a static website live on GitHub Pages (`https://<user>.github.io/<repo>/`). | `heading`, `list` (ordered GitHub Pages deployment steps), `callout` (`tip`: verify relative asset paths `./css/style.css` so images and CSS load on GitHub Pages subpaths), `activity` (`checklist`: 6-item pre-launch quality & deployment checklist), `external_link` (GitHub Pages Docs) |
| `wd-m8-p5` | `capstone-live-developer-portfolio` | Capstone Project: Live Responsive Personal Developer Portfolio | `assignment` | 120 | No | Design, build, validate, and deploy a live personal portfolio website featuring About, Skills, 3+ course project cards with live GitHub Pages links, and an accessible contact/theme-toggle interaction. | `heading`, `paragraph` (Capstone brief + portfolio storytelling guidance), `table` (Capstone grading rubric across 5 dimensions), `activity` (`checklist`: 8-point capstone launch & portfolio readiness checklist) |
| `wd-m8-l3` | `next-steps-backend-frameworks-careers` | Choosing Your Path Forward: Full-Stack Backend (PHP/MySQL, Node.js) & Career Pathways | `text` | 20 | No | Compare frontend specialization vs. backend/full-stack tracks (including PHP/MySQL MVC & Node.js) and plan a 90-day post-course portfolio roadmap. | `heading`, `table` (Pathways: Frontend Engineer, Full-Stack PHP/MySQL, Full-Stack JavaScript/Node.js, UI/Accessibility Specialist), `callout` (`tip`: how to write standout GitHub READMEs with screenshots and live demo links) |
| `wd-m8-final` | `wd-final-comprehensive-assessment` | Web Development Foundations — Final Assessment | `assessment` | 20 | No | Demonstrate end-to-end mastery across Web/CLI, Git, Semantic HTML, CSS/Responsive Layout, JavaScript, DOM/Events, Security, and Deployment. | `paragraph` + `course_assessments` (`final_exam`, 10 MCQs, 70% pass threshold to unlock completion certificate) |

---

## Section 5: Practical Projects, Hands-On Labs & Portfolio Capstone

> **Status:** **PROPOSED RECOMMENDATION** — Original Spider Technologies project sequence inspired by project-based foundations pedagogy (no verbatim third-party briefs).

### 5.1 Progressive Project Ladder (5 Portfolio Artifacts)

| Project | Module | Estimated Effort | Core Skills Practiced | Concrete Deliverables | Live Deployment |
|---|---|---|---|---|---|
| **Project 1: Multi-Page Recipe & Local Cuisine Directory** | Module 3 (`wd-m3-p1`) | 60–90 min | HTML5 boilerplate, semantic landmarks, lists, relative links, accessible images (`alt`), Git commits | GitHub repo with `index.html` + 3 linked recipe pages, zero W3C HTML errors, >= 4 clean Git commits | Optional GitHub Pages preview |
| **Project 2: Responsive Small-Business Landing Page** | Module 5 (`wd-m5-p2`) | 90–120 min | Box Model, CSS custom properties, Flexbox, CSS Grid card section, mobile-first media queries, WCAG AA contrast | Responsive 5-section landing page (e.g., local bakery, clinic, or tech studio) clean at 375px, 768px, and 1280px with zero horizontal scroll | **Deployed to GitHub Pages** |
| **Project 3: Browser Console Game — Rock, Paper, Scissors** | Module 6 (`wd-m6-p3`) | 60–90 min | Pseudocode planning, `const`/`let`, functions, conditionals, loops, case-insensitive validation, console debugging | Modular JS script playing 5 rounds with score tracking and winner announcement *(upgraded to a clickable DOM UI during Module 7 Lesson 2)* | GitHub repo + optional DOM UI update |
| **Project 4: Interactive Browser App (Sketchpad Grid *or* Calculator)** | Module 7 (`wd-m7-p4`) | 90–150 min | Dynamic DOM creation, event listeners/delegation, application state management, edge-case handling, keyboard accessibility | Fully interactive single-page browser utility (dynamic resizable grid + color/reset controls OR 4-operation calculator handling decimals, chaining, and divide-by-zero cleanly) | **Deployed to GitHub Pages** |
| **Project 5 (Capstone): Live Personal Developer Portfolio** | Module 8 (`wd-m8-p5`) | 2–4 hrs | End-to-end synthesis: Semantic HTML, responsive Flexbox/Grid, interactive JS (mobile nav drawer + theme preference persisted in `localStorage` or project category filter), Lighthouse audit, GitHub Pages | Live portfolio website linking Projects 1–4 with screenshots, repository links, concise `README.md` documentation, and Lighthouse Accessibility >= 90 | **Deployed to GitHub Pages (`<user>.github.io`)** |

### 5.2 In-Browser Interactive Labs & Checklists (17 `activity` Blocks Inside LMS)
Every module integrates zero-setup interactive `activity` blocks rendered natively via `utils/ContentRenderer.php` (12 dedicated `interactive` lessons + 5 project self-audit checklists inside `assignment` lessons; persisted in `lesson_progress.activity_state_json`):
- **Checklists (`activity_kind: 'checklist'` — 7 total):** Dev Environment Setup (M1), Project Self-Review Rubrics (M3, M5, M6, M7, M8), Pre-Launch Deployment Checklist (M8).
- **Classifiers (`activity_kind: 'classifier'` — 6 total):** CLI Command Matcher (M1), Semantic HTML & `alt` Text Sorter (M3), CSS Specificity Winner Puzzle (M4), Flexbox Property Selector (M5), JS Error Type Diagnoser (M6), Secure Habit vs. Security Risk Classifier (M8).
- **Scenarios (`activity_kind: 'scenario'` — 4 total):** Git Workflow Troubleshooting (M2), DevTools CSS/Contrast Bug Hunt (M4), JS Output & Refactoring Trace (M6), DOM Event Pattern Chooser (M7).

---

## Section 6: Required Developer Tools & Environment Setup

> **Status:** **PROPOSED RECOMMENDATION** — Beginner-friendly, 100% free, cross-platform toolchain (Windows, macOS, Linux).

| Tool Category | Recommended Tool | Cost | Where Introduced | Why Selected for Beginners |
|---|---|---|---|---|
| **Code Editor** | **Visual Studio Code (VS Code)** + *Live Server* & *Prettier* extensions | Free | Module 1 | Industry-standard editor with built-in terminal, syntax highlighting, and Emmet abbreviations; runs smoothly on modest Windows/macOS/Linux laptops. |
| **Web Browser & Debugger** | **Google Chrome** or **Mozilla Firefox** (with built-in **DevTools** & **Lighthouse**) | Free | Module 1 (expanded in M4, M6, M8) | Essential for inspecting live HTML/CSS Box Model, responsive viewport emulation, JS Console/Breakpoints, and Accessibility/Performance audits. |
| **Command-Line Terminal** | **Git Bash** (Windows) / **Terminal** (macOS/Linux) | Free | Module 1 | Gives Windows learners Unix-style commands (`ls`, `pwd`, `mkdir`, `touch`) without requiring heavy VM/Linux dual-boot installation in Week 1. |
| **Version Control & Hosting** | **Git** + **GitHub** + **GitHub Pages** | Free | Module 2 & Module 8 | Universal industry workflow for source history, public portfolio hosting, and free HTTPS static deployment. |
| **JavaScript Runtime (Optional)** | **Node.js (LTS)** | Free | Module 6 (optional extension) | Allows running JS scripts in the terminal alongside browser DevTools; clearly marked optional in Foundations if learners only use Browser Console. |
| **Code Quality & Accessibility Validators** | **W3C Markup Validator**, **W3C CSS Validator**, **WebAIM Contrast Checker**, **Chrome Lighthouse** | Free | Modules 3, 4, 8 | Builds objective verification habits rather than relying on "it looks fine on my screen." |

*Hardware Baseline:* Any Windows 10/11, macOS, or Linux laptop with 4 GB+ RAM and periodic internet connectivity (learners can code offline in VS Code and push to GitHub when online — an important consideration for learners in bandwidth-constrained environments).

---

## Section 7: Assessment & Quiz Strategy

> **Status:** **PROPOSED RECOMMENDATION** — Fully aligned with `course_assessments`, `assessment_questions`, `assessment_attempts`, and `course_certificates`.

### 7.1 Multi-Layered Assessment Model
1. **Formative In-Lesson Checks (Unscored / Instant Feedback):** 17 interactive `ContentRenderer` `activity` blocks (`6 classifier`, `4 scenario`, `7 checklist`) embedded across 12 interactive lessons and 5 project briefs to build mastery before quizzes.
2. **Module Knowledge Checks (`assessment_type: 'knowledge_check'`):** 7 required module quizzes (4 MCQs each = **28 questions**), unlimited attempts (`max_attempts = 0`), **70% passing threshold**, rich per-question `explanation` shown after submission.
3. **Final Comprehensive Assessment (`assessment_type: 'final_exam'`):** 1 required capstone exam in Module 8 (**10 MCQs** spanning all 8 modules), **70% passing threshold** — required alongside lesson completion to automatically issue a verifiable `course_certificates` credential (`SPT-CERT-...`).
4. **Portfolio Project Self-Audit & Optional Cohort Rubric:** Since the current LMS `assessment_questions` engine grades `mcq` and `true_false` automatically (no file/URL submission grading queue yet), each `assignment` lesson includes an explicit structured deliverable list and an interactive `checklist` self-audit, plus a clear rubric for instructor-led cohorts or future peer-review features.

### 7.2 Assessment Blueprint Table (38 Total Graded Questions)

| Assessment Code | Module | Type (`course_assessments.assessment_type`) | Question Count | Passing Score | Core Competencies Assessed |
|---|---|---|---:|---:|---|
| `wd-m1-q` | M1 | `knowledge_check` | 4 | 70% | DNS/HTTP client-server flow, DevTools purpose, safe CLI commands |
| `wd-m2-q` | M2 | `knowledge_check` | 4 | 70% | Staging vs. committing, Git vs. GitHub, atomic commits, secret hygiene |
| `wd-m3-q` | M3 | `knowledge_check` | 4 | 70% | HTML5 boilerplate, semantic landmarks, `alt` text, accessible `<label>` forms |
| `wd-m4-q` | M4 | `knowledge_check` | 4 | 70% | CSS specificity/cascade, `box-sizing: border-box`, block vs. inline, WCAG contrast |
| `wd-m5-q` | M5 | `knowledge_check` | 4 | 70% | Flexbox main/cross axis, Flexbox vs. Grid, mobile-first media queries, viewport meta |
| `wd-m6-q` | M6 | `knowledge_check` | 4 | 70% | `const`/`let`, `===` vs `==`, function returns, array/object access, JS error types |
| `wd-m7-q` | M7 | `knowledge_check` | 4 | 70% | `querySelector`, `textContent` vs `innerHTML`, `preventDefault()`, event delegation, JSON |
| `wd-m8-final` | M8 | `final_exam` | 10 | 70% | Integrated scenario questions covering all 8 modules + security hygiene + GitHub Pages deployment |

### 7.3 Sample Assessment Questions (Demonstrating Schema-Ready Format)
*(Illustrative Gate 1 samples showing exact alignment with `assessment_questions` fields: `question`, `options`, `correct_index`, `explanation`)*

1. **Module 3 (Semantic HTML & Accessibility):**  
   *Question:* Which HTML pattern correctly associates a form label with an email input so screen readers announce it and clicking the label focuses the field?  
   *Options:* `["<p>Email</p><input type='email'>", "<label for='user-email'>Email</label><input id='user-email' type='email'>", "<input type='email' placeholder='Email'>", "<div id='email'>Email</div><input type='text'>"]`  
   *Correct Index:* `1`  
   *Explanation:* Matching `<label for="...">` to the input's `id` creates an explicit programmatic association required for accessibility and usability.

2. **Module 4 (CSS Box Model):**  
   *Question:* An element has `width: 200px`, `padding: 20px`, `border: 5px solid #110f0d`, and `box-sizing: border-box`. What is its total rendered width (excluding margin)?  
   *Options:* `["250px", "240px", "200px", "150px"]`  
   *Correct Index:* `2`  
   *Explanation:* Under `box-sizing: border-box`, padding and border are absorbed inside the declared `200px` width.

3. **Module 7 / 8 (DOM Safety & Web Security):**  
   *Question:* Why should you display user-submitted comment text using `element.textContent` instead of `element.innerHTML`?  
   *Options:* `["textContent automatically styles the font", "innerHTML does not work in Chrome", "textContent inserts plain text safely without parsing malicious HTML/script tags (preventing DOM XSS)", "textContent saves the data to MySQL automatically"]`  
   *Correct Index:* `2`  
   *Explanation:* Assigning untrusted input to `innerHTML` can execute injected HTML/JavaScript (Cross-Site Scripting); `textContent` renders raw text safely.

### 7.4 Capstone Portfolio Evaluation Rubric (For Self-Audit & Instructor-Led Cohorts)

| Criterion | Weight | Meets Expectations (Pass) | Exceeds Expectations (Distinction) |
|---|---:|---|---|
| **Semantic HTML & Accessibility** | 25% | Valid HTML5 (0 W3C errors), semantic landmarks, single `<h1>`, descriptive `alt` text, keyboard focus visible, Lighthouse Accessibility >= 90 | Full WCAG 2.2 AA contrast, skip-to-content link, thoughtful ARIA only where native HTML falls short |
| **Responsive Layout & Visual Polish** | 25% | Clean Flexbox/Grid layout with zero horizontal overflow at 375px, 768px, and 1280px; cohesive color & typography system | Fluid `clamp()` typography, subtle accessible motion respecting `prefers-reduced-motion` |
| **JavaScript Interactivity & Hygiene** | 20% | Working interactive feature (e.g., mobile menu toggle, project filter, or persisted theme switch), zero console errors, safe `textContent` usage | Clean modular functions, `localStorage` persistence with graceful fallback, full keyboard support |
| **Git Workflow & Documentation** | 15% | Public GitHub repository with meaningful incremental commits and a clear `README.md` | `README.md` includes project overview, screenshots, live demo link, and lessons learned |
| **Live Deployment** | 15% | Deployed live on GitHub Pages with all relative CSS/JS/image paths working over HTTPS | All 3+ linked showcase projects also deployed live with verified URLs |

---

## Section 8: Curated Learning Resources & Glossary Candidates

> **Status:** **VERIFIED URLs** (checked via web search 2026-12-09) mapped as **PROPOSED** `course_resources` and `trainings_tb.glossary_json` entries.

### 8.1 Curated Authoritative Resources (`course_resources` Candidates)

| Sort | Module Mapping | Resource Title | Verified URL | Description |
|---:|---|---|---|---|
| 1 | Course-Wide / M1 | **MDN Web Docs — Learn Web Development** | `https://developer.mozilla.org/en-US/docs/Learn_web_development` | Canonical beginner-to-core front-end reference covering web standards, HTML, CSS, JavaScript, and accessibility. *(Replaces legacy `/docs/Learn` URL.)* |
| 2 | Reference / Pedagogy | **The Odin Project — Foundations Course (Open Reference)** | `https://www.theodinproject.com/paths/foundations/courses/foundations` | Open-source project-based foundations path referenced for curriculum sequencing (licensed CC BY-NC-SA 4.0). |
| 3 | M1 | **Visual Studio Code Official Documentation** | `https://code.visualstudio.com/docs` | Setup guides, shortcuts, integrated terminal, and recommended extensions for VS Code. |
| 4 | M1, M4, M6, M8 | **Chrome DevTools Documentation** | `https://developer.chrome.com/docs/devtools` | Official guide to DOM/CSS inspection, responsive device emulation, JS debugging, and Lighthouse audits. |
| 5 | M2 | **Pro Git Book (Official Git Reference)** | `https://git-scm.com/book/` | Free authoritative book covering Git snapshots, branching, commits, and remote workflows. |
| 6 | M3 | **web.dev — Learn HTML** | `https://web.dev/learn/html/` | Modern structured guide to semantic HTML, document metadata, and accessible markup. |
| 7 | M3, M8 | **W3C Markup Validation Service** | `https://validator.w3.org/` | Official free validator for checking HTML5 syntax and structural compliance. |
| 8 | M3, M4, M8 | **W3C WCAG 2.2 Guidelines & web.dev Learn Accessibility** | `https://www.w3.org/TR/WCAG22/` and `https://web.dev/learn/accessibility/` | International web accessibility standard and practical developer guide to inclusive design. |
| 9 | M4, M5 | **web.dev — Learn CSS & Learn Design** | `https://web.dev/learn/css/` and `https://web.dev/learn/design/` | Evergreen references for the Cascade, Box Model, Flexbox, Grid, and responsive web design. |
| 10 | M4, M8 | **W3C CSS Validation Service** | `https://jigsaw.w3.org/css-validator/` | Official W3C tool for validating CSS syntax and properties. |
| 11 | M6, M7 | **The Modern JavaScript Tutorial (`javascript.info`)** | `https://javascript.info/` | Clear, structured ES6+ JavaScript, DOM, events, and async `fetch()` tutorial reference. |
| 12 | M8 | **GitHub Pages Documentation & OWASP Top Ten** | `https://docs.github.com/en/pages` and `https://owasp.org/www-project-top-ten/` | Static site HTTPS deployment docs and authoritative web application security awareness guide. |

### 8.2 Proposed 24-Term Glossary (`trainings_tb.glossary_json` Candidates)
*(Matches the 24-term structured depth of Cybersecurity Foundations; organized across 6 categories.)*

| Category | Term | Concise Beginner-Friendly Definition |
|---|---|---|
| **Web & Tools** | `HTTP / HTTPS` | Protocols governing browser-to-server requests and responses; HTTPS encrypts traffic in transit using TLS. |
| **Web & Tools** | `Client & Server` | The client (browser) requests and renders web pages; the server stores assets/data and returns responses. |
| **Web & Tools** | `CLI (Command Line Interface)` | Text-based terminal for navigating folders, managing files, and running developer tools like Git. |
| **Web & Tools** | `DevTools` | Built-in browser developer panel for inspecting HTML/CSS, testing responsive screens, debugging JavaScript, and running Lighthouse audits. |
| **Git & Workflow** | `Version Control (Git)` | A system that records snapshots of project files over time so developers can track changes, branch safely, and revert mistakes. |
| **Git & Workflow** | `Commit` | A saved, timestamped snapshot of staged code changes accompanied by a descriptive message. |
| **Git & Workflow** | `Repository (Repo)` | A project folder tracked by Git, stored locally on your machine or remotely on platforms like GitHub. |
| **Git & Workflow** | `Branch` | An independent line of development allowing you to build or test changes without breaking the main codebase. |
| **HTML & Accessibility** | `Semantic HTML` | Meaningful elements (`<header>`, `<nav>`, `<main>`, `<article>`, `<footer>`) that describe content structure for browsers, assistive tech, and SEO. |
| **HTML & Accessibility** | `Accessibility (a11y) / WCAG` | Designing and coding websites usable by everyone, including people using keyboards or screen readers, guided by W3C WCAG 2.2. |
| **HTML & Accessibility** | `HTML Attribute` | Key-value metadata added to an opening HTML tag (such as `href`, `src`, `alt`, `id`, `for`) that modifies element behavior or accessibility. |
| **HTML & Accessibility** | `Relative vs Absolute Path` | A relative path locates a file from the current folder (`./images/logo.png`); an absolute URL specifies the full web address (`https://...`). |
| **CSS & Layout** | `The Cascade & Specificity` | Browser rules that resolve conflicting CSS declarations based on importance, selector specificity (ID > class > element), and source order. |
| **CSS & Layout** | `Box Model` | The rectangular layout model wrapping every HTML element: content area, inner padding, border, and outer margin. |
| **CSS & Layout** | `Flexbox` | A one-dimensional CSS layout module (`display: flex`) for aligning and distributing space across items in a row or column. |
| **CSS & Layout** | `CSS Grid` | A two-dimensional CSS layout module (`display: grid`) for organizing items across both rows and columns simultaneously. |
| **CSS & Layout** | `Responsive Design` | Building flexible layouts using fluid units and media queries so websites adapt smoothly from small phones to large monitors. |
| **JavaScript & DOM** | `DOM (Document Object Model)` | The live, tree-structured representation of an HTML document in browser memory that JavaScript can read and modify. |
| **JavaScript & DOM** | `Event Listener` | A JavaScript function registered via `addEventListener()` that runs when a user or browser triggers an event (e.g., `click`, `submit`, `keydown`). |
| **JavaScript & DOM** | `JSON` | JavaScript Object Notation — a lightweight text format for storing structured data and exchanging payloads with web APIs. |
| **JavaScript & DOM** | `Fetch API` | Built-in browser interface for making asynchronous HTTP requests to retrieve or send data (such as JSON) without reloading the page. |
| **Security & Deployment** | `DOM XSS (Cross-Site Scripting)` | A vulnerability occurring when untrusted user input is injected as raw HTML/JavaScript (e.g., via `innerHTML`) instead of safe `textContent`. |
| **Security & Deployment** | `Client vs Server Validation` | Client-side checks give instant UX feedback in the browser; server-side validation enforces real security because browser code can be bypassed. |
| **Security & Deployment** | `Static Site Deployment` | Publishing HTML, CSS, and client-side JavaScript files to an HTTPS web host (such as GitHub Pages) so anyone can visit via a live URL. |

---

## Section 9: Explicit Separation of Verified Research vs. Proposed Recommendations & Gate 1 Open Decisions

### 9.1 Strict Classification Summary

| Classification | Items Covered in This Document |
|---|---|
| **Verified Repository Baseline** | Current `$webDevelopment` seed (`starter_curriculum`, `published`, `8 Weeks`, 2 modules, 3 lessons / 55 min, 1 link, 4 glossary terms, 2 MCQs in `database/seeders/seed_training_platform_courses.php` L1354–1457); absence of legacy Web Development row in `database/spider_tech_updated_db.sql` (`trainings_tb` L553–569); exact LMS schema in `database/migrations/add_training_learning_platform.php`; exact 10 block types & 4 activity kinds in `utils/ContentRenderer.php`. |
| **Verified External Research** | The Odin Project Foundations 8-section / 5-project progression (`theodinproject.com/paths/foundations/courses/foundations`); `CC BY-NC-SA 4.0` curriculum license on `github.com/TheOdinProject/curriculum`; deferral of CSS Grid, Responsive Design, and Accessibility to post-Foundations TOP tracks; MDN Learn Web Development / Curriculum structure; web.dev Learn tracks; W3C WCAG 2.2, Validators, Pro Git, GitHub Pages, javascript.info, VS Code, Chrome DevTools, and OWASP Top Ten URLs. |
| **Proposed Recommendations (Pending Gate 1)** | Renaming/positioning as *Web Development Foundations* (keeping slug `web-development`); 8-module / 38-lesson / 5-project / 38-MCQ architecture; original Spider Technologies lesson content outlines & `ContentRenderer` JSON block mappings; 12 curated resources; 24-term glossary; capstone evaluation rubric. |
| **Identified Gaps & Constraints** | (1) Commercial licensing conflict if TOP text were copied (`CC BY-NC-SA 4.0`) — mitigated by 100% original authoring. (2) Current starter course is publicly `published` with a 2-question certificate loophole. (3) Current LMS has no project URL/file submission queue yet (mitigated via structured `assignment` checklists + self-audit rubrics, or optional future enhancement). (4) Existing seeder does not prune deprecated starter lesson slugs or replace non-empty resource/question lists automatically — requires careful migration/seeder handling by `code-agent`. |

### 9.2 Open Decisions Required from User / Orchestrator at Gate 1

Before delegating implementation to `code-agent`, please confirm the following **6 Gate 1 decisions**:

| ID | Decision Point | Options | Research Agent Recommendation |
|---|---|---|---|
| **D1** | **Scope Boundary (Foundations-Only vs. Full-Stack PHP/MySQL Intro)** | **Option A:** Pure Web Development Foundations (Web/CLI, Git/GitHub, HTML5/a11y, CSS/Flexbox/Grid/Responsive, JavaScript, DOM/Events/JSON/`fetch()`, Web Security Hygiene, GitHub Pages Deployment).<br>**Option B:** Keep backend PHP/MySQL MVC & prepared statements inside this beginner course (as listed in the old starter description). | **Recommend Option A** for an 8-week zero-experience beginner track (matches The Odin Project Foundations & MDN Core Curriculum), keeping PHP/MySQL MVC as a clean follow-up *Intermediate Full-Stack Web Development* course. |
| **D2** | **Course Display Name** | **Option A:** Rename display title to **`Web Development Foundations`** (keep slug `web-development`).<br>**Option B:** Keep display title **`Web Development`** (slug `web-development`). | **Recommend Option A** for visual and academic consistency with *Cybersecurity Foundations* and *Data Analysis Foundations* while preserving URL compatibility. |
| **D3** | **Duration & Pacing Label** | **Option A:** `8 Weeks` (8 weekly modules, ~4–6 hrs/week).<br>**Option B:** `6 Weeks` (compress Modules 1+2 and 4+5 to match Cybersecurity/Data Analysis length). | **Recommend Option A (`8 Weeks`)** — matches existing course metadata and gives beginners realistic breathing room for hands-on JavaScript and DOM projects. |
| **D4** | **Pricing & Enrollment Fee (`payments_enabled`)** | **Option A:** Keep **Free** (`payments_enabled = 0`, matching Cybersecurity & Data Analysis).<br>**Option B:** Enable **Paid Paystack enrollment** (specify fee in NGN/kobo). | **Recommend Option A (Free)** for the Foundations flagship catalogue unless business leadership has an approved fee schedule. *(Note: Original Spider Technologies authoring keeps Option B 100% legally safe regarding TOP's `CC BY-NC-SA 4.0` license.)* |
| **D5** | **Rollout Visibility (`course_status`)** | **Option A:** Implement & verify locally/staging and seed directly as **`published`** after Gate 3 QA passes.<br>**Option B:** Seed initially as **`draft`** for Admin Curriculum Studio review before manual publish. | **Recommend Option A** once Gate 1 curriculum approval + Gate 3 QA verification are complete, replacing the weak starter course cleanly. |
| **D6** | **Migration Handling of Existing Starter Slugs** | **Option A:** Replace old starter modules/lessons (`wd-m1-l1`, `wd-m2-l1`, `wd-m2-q`) cleanly in an idempotent update script/seeder (checking for zero active production enrollments first, or archiving old rows cleanly).<br>**Option B:** Keep old starter slugs intact and only append new modules. | **Recommend Option A** (clean replacement of starter placeholder modules/lessons/2-question quiz with safe enrollment-aware migration logic) so learners do not see duplicate/placeholder starter notices. |

---

### 9.3 Implementation Handoff Notes for `code-agent` (Post-Gate 1 Approval Only)
Once Gate 1 decisions D1–D6 are approved by the user:
1. Author full, original structured JSON `content_blocks` for all 38 lessons (strictly using `ContentRenderer::sanitizeBlocks()` verified block types) and all 38 MCQ questions with detailed explanations.
2. Update `course_resources` seeding so Web Development receives its curated authoritative resource list (and consider supporting module-linked resources already supported by `course_resources.module_id`).
3. Ensure idempotent re-seeding safely upgrades existing `starter_curriculum` rows (including replacing the 2-question placeholder quiz and 1 legacy MDN link) without breaking foreign keys or existing enrollments.
4. Keep `images/courses/web-development-course.svg` (or verify asset presence) and ensure full PHP 8.2 syntax, PHPStan Level 1, and PHPUnit test parity.
