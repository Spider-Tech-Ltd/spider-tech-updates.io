<?php
/**
 * Idempotent Curriculum Seeder for Spider Technologies Online Learning Platform.
 *
 * Curricula provenance:
 * 1. Cybersecurity Foundations (`notebooklm_verified`)
 *    Mapped directly from: https://notebooklm.link.google/mLyR1403zdO3
 * 2. Data Analysis Foundations (`notebooklm_verified`)
 *    Mapped directly from: https://notebooklm.link.google/gIQAwW8T7202
 * 3. Web Development Foundations (`spidertech_odin_aligned`)
 *    Original Spider Technologies 8-week foundations curriculum loaded from
 *    `database/seeders/courses/web_development_course.php`.
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/courses/web_development_course.php';

function seedCoursePackage(PDO $db, array $course): int
{
    $startedTx = false;
    if (!$db->inTransaction()) {
        $db->beginTransaction();
        $startedTx = true;
    }

    try {
        $stmt = $db->prepare("SELECT id, curriculum_source FROM trainings_tb WHERE slug = ? LIMIT 1");
        $stmt->execute([$course['slug']]);
        $existingCourse = $stmt->fetch(PDO::FETCH_ASSOC);
        $existingId = $existingCourse ? (int)$existingCourse['id'] : 0;
        $previousSource = $existingCourse ? (string)($existingCourse['curriculum_source'] ?? '') : '';

        $upgradeFromSources = is_array($course['upgrade_from_sources'] ?? null)
            ? $course['upgrade_from_sources']
            : [];
        $isUpgradeFromLegacy = ($existingId > 0 && $previousSource !== '' && in_array($previousSource, $upgradeFromSources, true));

        if ($existingId > 0) {
            $courseId = $existingId;
            $upd = $db->prepare("
                UPDATE trainings_tb SET
                    training_name = :name,
                    course_status = :status,
                    is_online_course = 1,
                    skill_level = :level,
                    duration_label = :duration,
                    learning_format = :format,
                    prerequisites = :prereq,
                    learning_objectives = :objectives,
                    glossary_json = :glossary,
                    certificate_enabled = :cert,
                    passing_score_percent = :pass_score,
                    curriculum_source = :source,
                    training_description = :desc,
                    training_details = :details,
                    training_icon = :icon,
                    training_image = :image,
                    show_on_home = 1,
                    registration_available = 1
                WHERE id = :id
            ");
            $upd->execute([
                ':name'       => $course['name'],
                ':status'     => $course['status'],
                ':level'      => $course['level'],
                ':duration'   => $course['duration'],
                ':format'     => $course['format'],
                ':prereq'     => $course['prerequisites'],
                ':objectives' => json_encode($course['objectives']),
                ':glossary'   => json_encode($course['glossary']),
                ':cert'       => $course['certificate_enabled'] ? 1 : 0,
                ':pass_score' => $course['passing_score'],
                ':source'     => $course['source'],
                ':desc'       => $course['description'],
                ':details'    => $course['details'],
                ':icon'       => $course['icon'],
                ':image'      => $course['image'],
                ':id'         => $courseId,
            ]);
            if ($isUpgradeFromLegacy) {
                echo "[UPGRADE] Upgraded course '{$course['name']}' (ID {$courseId}) from '{$previousSource}' to '{$course['source']}'.\n";
            } else {
                echo "[UPDATE] Updated course '{$course['name']}' (ID {$courseId}).\n";
            }
        } else {
            $ins = $db->prepare("
                INSERT INTO trainings_tb (
                    training_name, slug, course_status, is_online_course, skill_level,
                    duration_label, learning_format, prerequisites, learning_objectives,
                    glossary_json, certificate_enabled, passing_score_percent, curriculum_source,
                    training_description, training_details, training_icon, training_image,
                    show_on_home, sort_order, registration_available, payments_enabled, payment_amount, certified_count
                ) VALUES (
                    :name, :slug, :status, 1, :level,
                    :duration, :format, :prereq, :objectives,
                    :glossary, :cert, :pass_score, :source,
                    :desc, :details, :icon, :image,
                    1, :sort_order, 1, :pay_enabled, :pay_amount, :certified
                )
            ");
            $ins->execute([
                ':name'        => $course['name'],
                ':slug'        => $course['slug'],
                ':status'      => $course['status'],
                ':level'       => $course['level'],
                ':duration'    => $course['duration'],
                ':format'      => $course['format'],
                ':prereq'      => $course['prerequisites'],
                ':objectives'  => json_encode($course['objectives']),
                ':glossary'    => json_encode($course['glossary']),
                ':cert'        => $course['certificate_enabled'] ? 1 : 0,
                ':pass_score'  => $course['passing_score'],
                ':source'      => $course['source'],
                ':desc'        => $course['description'],
                ':details'     => $course['details'],
                ':icon'        => $course['icon'],
                ':image'       => $course['image'],
                ':sort_order'  => $course['sort_order'],
                ':pay_enabled' => $course['payments_enabled'] ? 1 : 0,
                ':pay_amount'  => $course['payment_amount_kobo'],
                ':certified'   => $course['certified_count'],
            ]);
            $courseId = (int)$db->lastInsertId();
            echo "[CREATE] Inserted course '{$course['name']}' (ID {$courseId}).\n";
        }

        $moduleIdByCode = [];
        $activeLessonSlugs = [];

        // Seed Modules, Lessons, Assessments (idempotent by module_code / lesson slug)
        foreach ($course['modules'] as $mIdx => $mod) {
            $mStmt = $db->prepare("SELECT id FROM course_modules WHERE course_id = ? AND module_code = ? LIMIT 1");
            $mStmt->execute([$courseId, $mod['code']]);
            $modId = $mStmt->fetchColumn();

            if ($modId) {
                $modId = (int)$modId;
                $db->prepare("UPDATE course_modules SET title = ?, summary = ?, instructor_notes = ?, sort_order = ?, is_published = 1 WHERE id = ?")
                   ->execute([$mod['title'], $mod['summary'], $mod['instructor_notes'] ?? null, $mIdx + 1, $modId]);
            } else {
                $db->prepare("INSERT INTO course_modules (course_id, module_code, title, summary, instructor_notes, sort_order, is_published) VALUES (?, ?, ?, ?, ?, ?, 1)")
                   ->execute([$courseId, $mod['code'], $mod['title'], $mod['summary'], $mod['instructor_notes'] ?? null, $mIdx + 1]);
                $modId = (int)$db->lastInsertId();
            }
            $moduleIdByCode[(string)$mod['code']] = $modId;

            foreach ($mod['lessons'] as $lIdx => $lesson) {
                $lessonSlug = $lesson['slug'];
                $activeLessonSlugs[] = $lessonSlug;
                $lStmt = $db->prepare("SELECT id FROM course_lessons WHERE course_id = ? AND slug = ? LIMIT 1");
                $lStmt->execute([$courseId, $lessonSlug]);
                $lessonId = $lStmt->fetchColumn();

                $blocksJson = json_encode(ContentRenderer::sanitizeBlocks($lesson['blocks'] ?? []));

                if ($lessonId) {
                    $lessonId = (int)$lessonId;
                    $db->prepare("
                        UPDATE course_lessons SET
                            module_id = ?, lesson_code = ?, title = ?, lesson_type = ?,
                            duration_minutes = ?, summary = ?, content_blocks = ?,
                            instructor_objective = ?, instructor_prompt = ?, instructor_tip = ?,
                            is_preview = ?, sort_order = ?, is_published = 1
                        WHERE id = ?
                    ")->execute([
                        $modId, $lesson['code'], $lesson['title'], $lesson['type'],
                        $lesson['duration'], $lesson['summary'] ?? '', $blocksJson,
                        $lesson['objective'] ?? null, $lesson['prompt'] ?? null, $lesson['tip'] ?? null,
                        !empty($lesson['is_preview']) ? 1 : 0, $lIdx + 1, $lessonId
                    ]);
                } else {
                    $db->prepare("
                        INSERT INTO course_lessons (
                            module_id, course_id, lesson_code, slug, title, lesson_type,
                            duration_minutes, summary, content_blocks,
                            instructor_objective, instructor_prompt, instructor_tip,
                            is_preview, is_published, sort_order
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)
                    ")->execute([
                        $modId, $courseId, $lesson['code'], $lessonSlug, $lesson['title'], $lesson['type'],
                        $lesson['duration'], $lesson['summary'] ?? '', $blocksJson,
                        $lesson['objective'] ?? null, $lesson['prompt'] ?? null, $lesson['tip'] ?? null,
                        !empty($lesson['is_preview']) ? 1 : 0, $lIdx + 1
                    ]);
                    $lessonId = (int)$db->lastInsertId();
                }

                if (!empty($lesson['assessment'])) {
                    $assess = $lesson['assessment'];
                    $aStmt = $db->prepare("SELECT id FROM course_assessments WHERE course_id = ? AND lesson_id = ? LIMIT 1");
                    $aStmt->execute([$courseId, $lessonId]);
                    $assessId = $aStmt->fetchColumn();

                    if ($assessId) {
                        $assessId = (int)$assessId;
                        $db->prepare("UPDATE course_assessments SET module_id = ?, title = ?, description = ?, assessment_type = ?, passing_score_percent = ?, is_required = 1, is_published = 1 WHERE id = ?")
                           ->execute([$modId, $assess['title'], $assess['description'] ?? '', $assess['type'] ?? 'knowledge_check', $assess['passing_score'] ?? 70, $assessId]);
                    } else {
                        $db->prepare("INSERT INTO course_assessments (course_id, module_id, lesson_id, title, description, assessment_type, passing_score_percent, max_attempts, is_required, is_published) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1, 1)")
                           ->execute([$courseId, $modId, $lessonId, $assess['title'], $assess['description'] ?? '', $assess['type'] ?? 'knowledge_check', $assess['passing_score'] ?? 70]);
                        $assessId = (int)$db->lastInsertId();
                    }

                    // Seed questions if assessment currently has 0 questions (preserves admin edits),
                    // or cleanly resync during an explicit legacy starter upgrade when no attempts exist.
                    $qCountStmt = $db->prepare("SELECT COUNT(*) FROM assessment_questions WHERE assessment_id = ?");
                    $qCountStmt->execute([$assessId]);
                    $qCount = (int)$qCountStmt->fetchColumn();

                    $shouldSeedQuestions = ($qCount === 0);
                    if (!$shouldSeedQuestions && $isUpgradeFromLegacy && !empty($assess['questions']) && $qCount !== count($assess['questions'])) {
                        $attStmt = $db->prepare("SELECT COUNT(*) FROM assessment_attempts WHERE assessment_id = ?");
                        $attStmt->execute([$assessId]);
                        if ((int)$attStmt->fetchColumn() === 0) {
                            $db->prepare("DELETE FROM assessment_questions WHERE assessment_id = ?")->execute([$assessId]);
                            $shouldSeedQuestions = true;
                        }
                    }

                    if ($shouldSeedQuestions && !empty($assess['questions'])) {
                        $qIns = $db->prepare("INSERT INTO assessment_questions (assessment_id, question_text, question_type, options_json, correct_option_index, explanation, points, sort_order) VALUES (?, ?, 'mcq', ?, ?, ?, 1, ?)");
                        foreach ($assess['questions'] as $qIdx => $q) {
                            $qIns->execute([
                                $assessId,
                                $q['question'],
                                json_encode($q['options']),
                                (int)$q['correct_index'],
                                $q['explanation'] ?? '',
                                $qIdx + 1,
                            ]);
                        }
                    } elseif (!$shouldSeedQuestions && !empty($assess['questions']) && $qCount === count($assess['questions'])) {
                        // Sync copy updates in place by sort_order while preserving question IDs for historical attempts
                        $qUpd = $db->prepare("UPDATE assessment_questions SET question_text = ?, options_json = ?, correct_option_index = ?, explanation = ? WHERE assessment_id = ? AND sort_order = ?");
                        foreach ($assess['questions'] as $qIdx => $q) {
                            $qUpd->execute([
                                $q['question'],
                                json_encode($q['options']),
                                (int)$q['correct_index'],
                                $q['explanation'] ?? '',
                                $assessId,
                                $qIdx + 1,
                            ]);
                        }
                    }
                }
            }
        }

        // Enrollment-safe cleanup of explicitly retired starter placeholder lessons & assessments
        $retiredLessonSlugs = array_diff(
            is_array($course['retired_lesson_slugs'] ?? null) ? $course['retired_lesson_slugs'] : [],
            $activeLessonSlugs
        );
        if (!empty($retiredLessonSlugs)) {
            $findRetiredLesson = $db->prepare("SELECT id FROM course_lessons WHERE course_id = ? AND slug = ? LIMIT 1");
            $clearLastLesson = $db->prepare("UPDATE course_enrollments SET last_lesson_id = NULL WHERE course_id = ? AND last_lesson_id = ?");
            $findLinkedAssessments = $db->prepare("SELECT id FROM course_assessments WHERE course_id = ? AND lesson_id = ?");
            $countAssessmentAttempts = $db->prepare("SELECT COUNT(*) FROM assessment_attempts WHERE assessment_id = ?");
            $deleteAssessment = $db->prepare("DELETE FROM course_assessments WHERE id = ?");
            $archiveAssessment = $db->prepare("UPDATE course_assessments SET is_published = 0, is_required = 0, lesson_id = NULL WHERE id = ?");
            $countLessonProgress = $db->prepare("SELECT COUNT(*) FROM lesson_progress WHERE lesson_id = ?");
            $deleteLesson = $db->prepare("DELETE FROM course_lessons WHERE id = ?");
            $archiveLesson = $db->prepare("UPDATE course_lessons SET is_published = 0, is_preview = 0 WHERE id = ?");

            foreach ($retiredLessonSlugs as $retiredSlug) {
                $findRetiredLesson->execute([$courseId, $retiredSlug]);
                $staleLessonId = $findRetiredLesson->fetchColumn();
                if (!$staleLessonId) {
                    continue;
                }
                $staleLessonId = (int)$staleLessonId;

                // Prevent dangling last_lesson_id pointers on existing enrollments
                $clearLastLesson->execute([$courseId, $staleLessonId]);

                // Handle any assessment linked to this retired lesson BEFORE deleting the lesson
                // (prevents ON DELETE SET NULL from leaving an orphaned required assessment)
                $findLinkedAssessments->execute([$courseId, $staleLessonId]);
                $linkedAssessIds = $findLinkedAssessments->fetchAll(PDO::FETCH_COLUMN);
                foreach ($linkedAssessIds as $staleAssessId) {
                    $staleAssessId = (int)$staleAssessId;
                    $countAssessmentAttempts->execute([$staleAssessId]);
                    if ((int)$countAssessmentAttempts->fetchColumn() === 0) {
                        $deleteAssessment->execute([$staleAssessId]);
                    } else {
                        $archiveAssessment->execute([$staleAssessId]);
                    }
                }

                // Delete unused starter placeholder lesson, or archive safely if learner progress exists
                $countLessonProgress->execute([$staleLessonId]);
                if ((int)$countLessonProgress->fetchColumn() === 0) {
                    $deleteLesson->execute([$staleLessonId]);
                } else {
                    $archiveLesson->execute([$staleLessonId]);
                }
            }
        }

        // Also clean up any detached orphaned retired starter assessments (lesson_id IS NULL)
        $retiredAssessmentTitles = is_array($course['retired_assessment_titles'] ?? null)
            ? $course['retired_assessment_titles']
            : [];
        if (!empty($retiredAssessmentTitles)) {
            $findOrphanAssess = $db->prepare("SELECT id FROM course_assessments WHERE course_id = ? AND lesson_id IS NULL AND title = ?");
            $countAttempts = $db->prepare("SELECT COUNT(*) FROM assessment_attempts WHERE assessment_id = ?");
            $deleteAssess = $db->prepare("DELETE FROM course_assessments WHERE id = ?");
            $archiveAssess = $db->prepare("UPDATE course_assessments SET is_published = 0, is_required = 0 WHERE id = ?");
            foreach ($retiredAssessmentTitles as $oldTitle) {
                $findOrphanAssess->execute([$courseId, $oldTitle]);
                foreach ($findOrphanAssess->fetchAll(PDO::FETCH_COLUMN) as $orphanId) {
                    $orphanId = (int)$orphanId;
                    $countAttempts->execute([$orphanId]);
                    if ((int)$countAttempts->fetchColumn() === 0) {
                        $deleteAssess->execute([$orphanId]);
                    } else {
                        $archiveAssess->execute([$orphanId]);
                    }
                }
            }
        }

        // Remove explicitly retired legacy resource URLs (e.g., deprecated MDN /docs/Learn path)
        $retiredResourceUrls = is_array($course['retired_resource_urls'] ?? null)
            ? $course['retired_resource_urls']
            : [];
        if (!empty($retiredResourceUrls)) {
            $delRetiredRes = $db->prepare("DELETE FROM course_resources WHERE course_id = ? AND external_url = ?");
            foreach ($retiredResourceUrls as $oldUrl) {
                $delRetiredRes->execute([$courseId, $oldUrl]);
            }
        }

        // Seed or idempotently sync external reference resources
        if (!empty($course['resources'])) {
            if (!empty($course['sync_resources'])) {
                $findRes = $db->prepare("SELECT id FROM course_resources WHERE course_id = ? AND external_url = ? LIMIT 1");
                $updRes = $db->prepare("UPDATE course_resources SET module_id = ?, title = ?, description = ?, sort_order = ? WHERE id = ?");
                $insRes = $db->prepare("INSERT INTO course_resources (course_id, module_id, title, description, resource_type, external_url, sort_order) VALUES (?, ?, ?, ?, 'link', ?, ?)");
                foreach ($course['resources'] as $rIdx => $res) {
                    $modCode = isset($res['module_code']) ? (string)$res['module_code'] : '';
                    $resModId = ($modCode !== '' && isset($moduleIdByCode[$modCode])) ? $moduleIdByCode[$modCode] : null;
                    $findRes->execute([$courseId, $res['url']]);
                    $existingResId = $findRes->fetchColumn();
                    if ($existingResId) {
                        $updRes->execute([$resModId, $res['title'], $res['description'], $rIdx + 1, (int)$existingResId]);
                    } else {
                        $insRes->execute([$courseId, $resModId, $res['title'], $res['description'], $res['url'], $rIdx + 1]);
                    }
                }
            } else {
                $rCountStmt = $db->prepare("SELECT COUNT(*) FROM course_resources WHERE course_id = ?");
                $rCountStmt->execute([$courseId]);
                $rCount = (int)$rCountStmt->fetchColumn();
                if ($rCount === 0) {
                    $rIns = $db->prepare("INSERT INTO course_resources (course_id, title, description, resource_type, external_url, sort_order) VALUES (?, ?, ?, 'link', ?, ?)");
                    foreach ($course['resources'] as $rIdx => $res) {
                        $rIns->execute([$courseId, $res['title'], $res['description'], $res['url'], $rIdx + 1]);
                    }
                }
            }
        }

        if ($startedTx && $db->inTransaction()) {
            $db->commit();
        }

        return $courseId;
    } catch (Throwable $e) {
        if ($startedTx && $db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

/**
 * Return the three structured course definitions.
 *
 * @return array<int, array<string, mixed>>
 */
function getTrainingPlatformCoursesSeedData(): array
{
    $cybersecurity = [
        'name'                => 'Cybersecurity Foundations',
        'slug'                => 'cybersecurity-foundations',
        'status'              => 'published',
        'level'               => 'Beginner',
        'duration'            => '6 Weeks',
        'format'              => 'Self-Paced Online & Interactive Labs',
        'prerequisites'       => 'No prior technical or coding background required. Everyday familiarity with web browsers, email, and mobile devices is sufficient.',
        'source'              => 'notebooklm_verified',
        'icon'                => 'fas fa-shield-halved',
        'image'               => 'images/courses/cybersecurity-course.svg',
        'sort_order'          => 1,
        'payments_enabled'    => false,
        'payment_amount_kobo' => 0,
        'certified_count'     => 120,
        'certificate_enabled' => true,
        'passing_score'       => 70,
        'sync_resources'      => true,
        'description'         => 'A 6-week interactive program for beginners covering the CIA Triad, malware & phishing defense, network security, NCSC account hygiene, NIST CSF 2.0, log analysis, and responsible disclosure.',
        'details'             => '<p>Grounded in UK NCSC Cyber Aware, NIST CSF 2.0, NIST NICE Workforce Framework, Microsoft Learn, Cloudflare Learning Center, Google Cybersecurity Certificate syllabus, and OWASP Foundation.</p>',
        'objectives'          => [
            'Map real-world cyber incidents to Confidentiality, Integrity, and Availability (CIA Triad).',
            'Distinguish malware propagation mechanisms (virus, worm, trojan) from payloads (ransomware, spyware, backdoor, botnet).',
            'Identify social engineering and phishing cues and apply out-of-band verification.',
            'Explain IP, MAC, DNS, HTTPS/TLS encryption, firewalls, and VPNs in securing data in transit.',
            'Apply UK NCSC account hygiene, MFA, device hardening, and the 3-2-1 backup strategy.',
            'Investigate simplified authentication & firewall logs and apply NIST CSF 2.0 and Defense in Depth.',
            'Practice responsible disclosure and plan entry-level cybersecurity career pathways.'
        ],
        'glossary'            => [
            ['category' => 'Foundations', 'term' => 'Availability', 'definition' => 'Ensuring systems, apps, and data remain accessible and operational when authorized users need them.'],
            ['category' => 'Foundations', 'term' => 'Confidentiality', 'definition' => 'Keeping information accessible only to authorized individuals using passwords, encryption, and access controls.'],
            ['category' => 'Foundations', 'term' => 'Data Breach', 'definition' => 'An incident where protected or sensitive information is accessed, disclosed, or exfiltrated without authorization.'],
            ['category' => 'Foundations', 'term' => 'Integrity', 'definition' => 'Guaranteeing that records, transactions, and files remain accurate and unaltered without permission.'],
            ['category' => 'Threats', 'term' => 'Attack Vector', 'definition' => 'The pathway or entry point an attacker uses to reach a device, account, or network (e.g., email, USB, browser).'],
            ['category' => 'Threats', 'term' => 'Backdoor', 'definition' => 'A hidden mechanism allowing an attacker to bypass normal authentication for persistent remote access.'],
            ['category' => 'Threats', 'term' => 'Botnet', 'definition' => 'A network of compromised devices remotely controlled by an attacker for DDoS attacks or illicit tasks.'],
            ['category' => 'Threats', 'term' => 'Brute-Force Attack', 'definition' => 'Automated trial-and-error login attempts guessing passwords until valid credentials are discovered.'],
            ['category' => 'Threats', 'term' => 'Malware', 'definition' => 'Malicious software designed to disrupt, steal data from, or gain unauthorized control over systems.'],
            ['category' => 'Threats', 'term' => 'Phishing', 'definition' => 'Deceptive messages impersonating trusted brands or colleagues to trick victims into revealing credentials or money.'],
            ['category' => 'Threats', 'term' => 'Ransomware', 'definition' => 'Malware payload that encrypts victim files or systems and demands payment for decryption.'],
            ['category' => 'Networks', 'term' => 'DDoS Attack', 'definition' => 'Distributed Denial-of-Service attack flooding a website or server with traffic to knock it offline.'],
            ['category' => 'Networks', 'term' => 'DNS', 'definition' => 'Domain Name System: the internet phone book that translates human-readable domain names into IP addresses.'],
            ['category' => 'Networks', 'term' => 'Firewall', 'definition' => 'A network security control that inspects and filters allowed versus blocked traffic according to policy rules.'],
            ['category' => 'Networks', 'term' => 'HTTPS / TLS', 'definition' => 'Transport Layer Security encryption scrambling web traffic in transit so eavesdroppers on shared networks cannot read it.'],
            ['category' => 'Networks', 'term' => 'IP Address', 'definition' => 'Logical network address identifying a device on a local network or the internet (e.g., 192.168.1.24).'],
            ['category' => 'Networks', 'term' => 'MAC Address', 'definition' => 'Unique hardware identifier burned into a device network interface for local network communication.'],
            ['category' => 'Hygiene', 'term' => 'Attack Surface', 'definition' => 'The total set of accounts, software, extensions, and network entry points exposed to potential attackers.'],
            ['category' => 'Hygiene', 'term' => 'MFA / 2SV', 'definition' => 'Multi-Factor Authentication requiring two or more independent proof factors (something you know, have, or are).'],
            ['category' => 'Operations', 'term' => 'Defense in Depth', 'definition' => 'Layering multiple independent security controls so that if one control fails, another limits or stops the intrusion.'],
            ['category' => 'Operations', 'term' => 'IDS / IPS', 'definition' => 'Intrusion Detection / Prevention Systems monitoring network traffic for suspicious activity and alerting or blocking threats.'],
            ['category' => 'Operations', 'term' => 'Least Privilege', 'definition' => 'Granting users and applications only the minimum access permissions required to perform their duties.'],
            ['category' => 'Operations', 'term' => 'NIST CSF 2.0', 'definition' => 'Six-function cybersecurity governance framework: Govern, Identify, Protect, Detect, Respond, and Recover.'],
            ['category' => 'Operations', 'term' => 'SIEM', 'definition' => 'Security Information and Event Management platform aggregating logs across systems to detect suspicious patterns.'],
        ],
        'resources'           => [
            ['title' => 'UK NCSC Cyber Aware Guidance', 'description' => 'Practical personal and small-business account, MFA, and backup habits.', 'url' => 'https://www.ncsc.gov.uk/cyberaware/home'],
            ['title' => 'NIST Cybersecurity Framework (CSF) 2.0', 'description' => 'Official six-function framework including Govern, Identify, Protect, Detect, Respond, Recover.', 'url' => 'https://www.nist.gov/cyberframework'],
            ['title' => 'NIST NICE Workforce Framework', 'description' => 'Shared taxonomy of cybersecurity work roles, tasks, and knowledge areas.', 'url' => 'https://niccs.cisa.gov/workforce-development/nice-framework'],
            ['title' => 'OWASP Foundation Security Resources', 'description' => 'Open community standards and web application security awareness.', 'url' => 'https://owasp.org/'],
        ],
        'modules'             => [
            [
                'code'    => 'w1',
                'title'   => 'Week 1: Foundations of Cybersecurity',
                'summary' => 'Core security qualities, how personal and company information differ, and who sits behind cyberattacks.',
                'lessons' => [
                    [
                        'code'       => 'w1-s1',
                        'slug'       => 'intro-cybersecurity-cia-triad',
                        'title'      => 'Introduction to Cybersecurity & The CIA Triad',
                        'type'       => 'interactive',
                        'duration'   => 15,
                        'is_preview' => true,
                        'summary'    => 'Define cybersecurity in plain English and map real-world disruptions to Confidentiality, Integrity, and Availability.',
                        'objective'  => 'Define cybersecurity in plain English and map real disruptions to Confidentiality, Integrity, and Availability.',
                        'prompt'     => 'If your bank app goes offline for two hours versus showing the wrong balance, which feels worse and why?',
                        'tip'        => 'Anchor the CIA Triad to everyday apps like banking, messaging, and photos before introducing technical tools.',
                        'blocks'     => [
                            ['type' => 'heading', 'level' => 3, 'text' => 'What Is Cybersecurity?'],
                            ['type' => 'paragraph', 'text' => 'Cybersecurity is the practice of protecting devices, networks, and information from unauthorized access, theft, tampering, or disruption.'],
                            ['type' => 'heading', 'level' => 3, 'text' => 'The CIA Triad'],
                            ['type' => 'list', 'style' => 'unordered', 'items' => [
                                ['label' => 'Confidentiality', 'detail' => 'Only the right eyes can view sensitive data, enforced through strong passwords, encryption, and access limits.'],
                                ['label' => 'Integrity', 'detail' => 'Data stays accurate and unaltered so bank balances, medical records, and invoices cannot be silently tampered with.'],
                                ['label' => 'Availability', 'detail' => 'Systems and information are ready whenever authorized users need them, backed by resilient servers and tested backups.'],
                            ]],
                            ['type' => 'activity', 'activity_kind' => 'classifier', 'title' => 'Interactive Lab: CIA Breach Classifier', 'instructions' => 'Match each real-world incident to the primary CIA Triad pillar that was compromised.', 'items' => [
                                ['prompt' => "Ransomware encrypts a hospital's appointment system so doctors cannot view schedules for 12 hours.", 'options' => ['Confidentiality', 'Integrity', 'Availability'], 'answer' => 'Availability', 'explanation' => 'Systems and schedules are knocked offline when clinicians need them, causing a primary Availability disruption.'],
                                ['prompt' => 'An attacker views and downloads a spreadsheet of private customer home addresses.', 'options' => ['Confidentiality', 'Integrity', 'Availability'], 'answer' => 'Confidentiality', 'explanation' => 'Unauthorized parties accessed private customer records, which is a Confidentiality breach.'],
                                ['prompt' => 'Someone alters an invoice bank account number inside an accounting system without permission.', 'options' => ['Confidentiality', 'Integrity', 'Availability'], 'answer' => 'Integrity', 'explanation' => 'Financial data was modified without authorization, violating Integrity.'],
                            ]],
                        ],
                    ],
                    [
                        'code'       => 'w1-s2',
                        'slug'       => 'personal-vs-organisational-data',
                        'title'      => 'Personal vs. Organizational Data',
                        'type'       => 'interactive',
                        'duration'   => 12,
                        'is_preview' => true,
                        'summary'    => 'Distinguish between personal data risks and wider organizational data assets and obligations.',
                        'objective'  => 'Distinguish between personal data risks and wider organizational data assets and obligations.',
                        'prompt'     => 'What happens if your personal photo folder leaks compared to a clinic losing 5,000 patient records?',
                        'tip'        => 'Attackers frequently steal personal login details first as a stepping stone into workplace systems.',
                        'blocks'     => [
                            ['type' => 'table', 'headers' => ['Category', 'Typical Examples', 'Impact of Exposure'], 'rows' => [
                                ['Personal / Individual Data', 'Primary email & social logins, bank cards, home address, passport scans, private photos', 'Identity theft, financial loss, account takeover'],
                                ['Organizational Data', 'Customer databases, payroll records, contracts, invoices, IP, admin credentials, cloud keys', 'Operational halt, regulatory fines, loss of customer trust'],
                            ]],
                            ['type' => 'activity', 'activity_kind' => 'classifier', 'title' => 'Interactive Lab: Sensitivity Quick Sorter', 'instructions' => 'Classify each data item by its appropriate sensitivity level.', 'items' => [
                                ['prompt' => 'Company opening hours published on the official website', 'options' => ['Public', 'Personal Sensitive', 'Organizational Restricted'], 'answer' => 'Public', 'explanation' => 'Opening hours are intentionally shared with everyone.'],
                                ['prompt' => 'Your personal online banking password', 'options' => ['Public', 'Personal Sensitive', 'Organizational Restricted'], 'answer' => 'Personal Sensitive', 'explanation' => 'A personal credential protecting your own financial account.'],
                                ['prompt' => 'Employee payroll spreadsheet for 120 staff members', 'options' => ['Public', 'Personal Sensitive', 'Organizational Restricted'], 'answer' => 'Organizational Restricted', 'explanation' => 'Contains protected workplace salary and banking data subject to legal controls.'],
                                ['prompt' => 'Your home Wi-Fi router passphrase', 'options' => ['Public', 'Personal Sensitive', 'Organizational Restricted'], 'answer' => 'Personal Sensitive', 'explanation' => 'Protects private household devices and internet traffic.'],
                            ]],
                        ],
                    ],
                    [
                        'code'     => 'w1-s3',
                        'slug'     => 'threat-actors-and-motivations',
                        'title'    => 'Threat Actors & Motivations',
                        'type'     => 'text',
                        'duration' => 12,
                        'summary'  => 'Identify the main categories of cybercriminals and understand why motivation shapes how attacks look.',
                        'objective'=> 'Identify the main categories of cybercriminals and understand why motivation shapes how attacks look.',
                        'prompt'   => 'How does an unintentional insider (an exhausted staff member clicking a link) differ from a malicious insider?',
                        'tip'      => 'Focus on realistic everyday risks such as financially motivated scams rather than Hollywood hacker stereotypes.',
                        'blocks'   => [
                            ['type' => 'list', 'style' => 'unordered', 'items' => [
                                ['label' => 'Financially Motivated (Individuals & Crime Groups)', 'detail' => 'Run phishing campaigns, ransomware, and payment fraud to extract money quickly.'],
                                ['label' => 'Nation-State Entities (Geopolitical)', 'detail' => 'Well-resourced groups targeting espionage, intellectual property, or critical infrastructure.'],
                                ['label' => 'Hacktivists (Ideological)', 'detail' => 'Use website defacement, leaks, or DDoS to draw attention to political or social causes.'],
                                ['label' => 'Insiders (Accidental or Malicious)', 'detail' => 'Current or former staff. Most insider incidents are accidental mistakes rather than deliberate sabotage.'],
                            ]],
                            ['type' => 'callout', 'variant' => 'key_takeaway', 'title' => 'Core Takeaway', 'text' => 'Basic security habits (unique passwords, MFA, and timely software updates) block the overwhelming majority of opportunistic attacks regardless of who sits behind them.'],
                        ],
                    ],
                    [
                        'code'       => 'w1-s4',
                        'slug'       => 'week-1-knowledge-check',
                        'title'      => 'Week 1 Knowledge Check',
                        'type'       => 'assessment',
                        'duration'   => 10,
                        'summary'    => 'Verify your grasp of the CIA Triad, data classification, and insider risk before moving to threats.',
                        'objective'  => 'Verify learner grasp of the CIA Triad, data classification, and insider risk.',
                        'blocks'     => [
                            ['type' => 'paragraph', 'text' => 'Complete this short assessment to confirm your Week 1 foundations before continuing to Week 2.'],
                        ],
                        'assessment' => [
                            'title'         => 'Week 1 Knowledge Check: Foundations of Cybersecurity',
                            'description'   => 'Test your understanding of the CIA Triad, personal vs. organizational data, and insider threat vectors.',
                            'type'          => 'knowledge_check',
                            'passing_score' => 70,
                            'questions'     => [
                                [
                                    'question'      => 'A company website is knocked offline by automated bot traffic for 3 hours. Which CIA Triad pillar is primarily affected?',
                                    'options'       => ['Confidentiality', 'Integrity', 'Availability', 'Authentication'],
                                    'correct_index' => 2,
                                    'explanation'   => 'Availability ensures systems remain accessible when needed; knocking a site offline disrupts Availability.',
                                ],
                                [
                                    'question'      => 'Why do attackers frequently target a victim\'s primary personal email account first?',
                                    'options'       => [
                                        'Email servers are always unencrypted',
                                        'Password reset links for banking, shopping, and work tools are sent there',
                                        'Email accounts store hardware MAC addresses',
                                        'Email providers do not support strong passwords'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'Compromising primary email lets an attacker trigger password resets across linked financial and workplace accounts.',
                                ],
                                [
                                    'question'      => 'An exhausted employee accidentally clicks a fraudulent invoice link at work. How is this best classified?',
                                    'options'       => [
                                        'A nation-state geopolitical operation',
                                        'An unintentional insider vector',
                                        'A physical hardware failure',
                                        'A legitimate availability test'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'Accidental clicks by staff represent an unintentional insider risk rather than deliberate sabotage.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code'    => 'w2',
                'title'   => 'Week 2: Threats, Malware & Social Engineering',
                'summary' => 'How attackers enter systems, how malware spreads versus what damage it does, and how human manipulation works.',
                'lessons' => [
                    [
                        'code'     => 'w2-s1',
                        'slug'     => 'threat-landscape-attack-vectors',
                        'title'    => 'The Threat Landscape & Attack Vectors',
                        'type'     => 'text',
                        'duration' => 15,
                        'summary'  => 'Map the digital entry points an individual or organization exposes and match each vector to a practical defense.',
                        'objective'=> 'Map the digital entry points an individual or organization exposes and match each vector to a practical defense.',
                        'prompt'   => 'How many internet-connected accounts or devices have you used since waking up this morning?',
                        'tip'      => 'Think of attack vectors like the physical doors and windows in a building.',
                        'blocks'   => [
                            ['type' => 'table', 'headers' => ['Attack Vector', 'Category', 'Common Threat', 'Practical Defense'], 'rows' => [
                                ['Email', 'Most Common', 'Malicious attachments & fake sign-in links', 'Pause, verify out-of-band, enable MFA'],
                                ['Removable Media (USB)', 'Physical Media', 'Infected flash drives & rigged cables', 'Never plug unknown USBs, disable auto-run'],
                                ['Unsecured Wi-Fi', 'Shared Networks', 'Traffic sniffing & spoofed hotspots', 'Verify HTTPS, use a VPN or mobile tethering'],
                                ['Browsers & Extensions', 'Web Entry', 'Malicious sites & rogue add-ons', 'Update browsers, remove unapproved extensions'],
                                ['Cloud Services', 'Remote Infrastructure', 'Weak credentials & open storage buckets', 'Enforce MFA and minimum permissions'],
                                ['Insiders', 'Human Layer', 'Accidental mistakes or rare intentional abuse', 'Security awareness & Principle of Least Privilege'],
                            ]],
                        ],
                    ],
                    [
                        'code'     => 'w2-s2',
                        'slug'     => 'understanding-malware-propagation-payloads',
                        'title'    => 'Understanding Malware: Propagation vs Payloads',
                        'type'     => 'interactive',
                        'duration' => 15,
                        'summary'  => 'Separate how malicious software spreads (propagation) from the harm it performs once installed (payload).',
                        'objective'=> 'Separate how malicious software spreads (propagation) from the harm it performs once installed (payload).',
                        'prompt'   => 'Why is a worm different from a virus, and can a trojan deliver ransomware?',
                        'tip'      => 'Use the delivery van (propagation) vs parcel contents (payload) analogy.',
                        'blocks'   => [
                            ['type' => 'heading', 'level' => 3, 'text' => 'How It Spreads (Propagation)'],
                            ['type' => 'list', 'style' => 'unordered', 'items' => [
                                ['label' => 'Virus', 'detail' => 'Attaches to a file and requires user action (opening an infected document or USB) to run.'],
                                ['label' => 'Worm', 'detail' => 'Self-propagates automatically across unpatched networks with zero user clicks.'],
                                ['label' => 'Trojan', 'detail' => 'Disguises itself as a useful or legitimate application to trick the user into installing it.'],
                            ]],
                            ['type' => 'heading', 'level' => 3, 'text' => 'What Harm It Does (Payload)'],
                            ['type' => 'list', 'style' => 'unordered', 'items' => [
                                ['label' => 'Ransomware', 'detail' => 'Encrypts files and demands payment for decryption keys.'],
                                ['label' => 'Spyware', 'detail' => 'Silently logs keystrokes, captures credentials, or monitors screens.'],
                                ['label' => 'Backdoor', 'detail' => 'Opens hidden remote access bypassing normal login controls.'],
                                ['label' => 'Botnet', 'detail' => 'Recruits the device into a remote zombie network for DDoS or crypto-mining.'],
                            ]],
                        ],
                    ],
                    [
                        'code'     => 'w2-s3',
                        'slug'     => 'social-engineering-phishing-tactics',
                        'title'    => 'Social Engineering & Phishing Tactics',
                        'type'     => 'interactive',
                        'duration' => 15,
                        'summary'  => 'Spot psychological urgency, spoofed domains, and AI-enhanced impersonation attempts.',
                        'objective'=> 'Train learners to spot psychological urgency, spoofed domains, and AI-enhanced impersonation attempts.',
                        'prompt'   => 'Why do attackers no longer make obvious spelling mistakes in phishing emails?',
                        'tip'      => 'Golden out-of-band rule: verify unexpected requests for money or passwords using a separate trusted phone number or channel.',
                        'blocks'   => [
                            ['type' => 'callout', 'variant' => 'warning', 'title' => 'Sample Phishing Email Under Inspection', 'text' => "From: helpdesk@company-secure-portal.com\nSubject: URGENT: Account suspended in 45 minutes\nLink: http://login-verify.company-secure-portal.com/reset"],
                            ['type' => 'activity', 'activity_kind' => 'classifier', 'title' => 'Spot the Phishing Clues', 'instructions' => 'Identify the red flag demonstrated by each clue from the email above.', 'items' => [
                                ['prompt' => 'Sender address uses company-secure-portal.com instead of the official company domain.', 'options' => ['Spoofed Sender Domain', 'Encrypted TLS Channel', 'Authorized Maintenance'], 'answer' => 'Spoofed Sender Domain', 'explanation' => 'Look-alike domains mimic legitimate organizations to fool quick readers.'],
                                ['prompt' => 'Message threatens account lockout within 45 minutes unless you act immediately.', 'options' => ['Routine Policy Reminder', 'Artificial Urgency', 'Multi-Factor Prompt'], 'answer' => 'Artificial Urgency', 'explanation' => 'Urgency pressures victims to skip verification and click blindly.'],
                                ['prompt' => 'Sign-in link starts with unencrypted http:// and points to an external look-alike host.', 'options' => ['Verified SSO Portal', 'Suspicious Unencrypted Link', 'Safe Internal Intranet'], 'answer' => 'Suspicious Unencrypted Link', 'explanation' => 'Legitimate login portals use HTTPS on the organization\'s real domain.'],
                            ]],
                        ],
                    ],
                    [
                        'code'       => 'w2-s4',
                        'slug'       => 'week-2-knowledge-check',
                        'title'      => 'Week 2 Knowledge Check',
                        'type'       => 'assessment',
                        'duration'   => 10,
                        'summary'    => 'Confirm you can distinguish viruses from worms, identify payloads, and apply out-of-band verification.',
                        'blocks'     => [['type' => 'paragraph', 'text' => 'Verify your Week 2 mastery of malware and social engineering defenses.']],
                        'assessment' => [
                            'title'         => 'Week 2 Knowledge Check: Threats, Malware & Social Engineering',
                            'type'          => 'knowledge_check',
                            'passing_score' => 70,
                            'questions'     => [
                                [
                                    'question'      => 'Which type of malware self-propagates across unpatched network devices without requiring anyone to click a file?',
                                    'options'       => ['Virus', 'Worm', 'Adware', 'Cookie'],
                                    'correct_index' => 1,
                                    'explanation'   => 'A worm exploits network vulnerabilities to spread automatically without user interaction.',
                                ],
                                [
                                    'question'      => 'A user downloads a "free PDF converter" that secretly records every keystroke they type. What combination is this?',
                                    'options'       => ['Worm delivering DDoS', 'Trojan delivering Spyware', 'Firewall delivering Ransomware', 'Backdoor delivering DNS'],
                                    'correct_index' => 1,
                                    'explanation'   => 'Disguising as a legitimate app is a Trojan; silently logging keystrokes is a Spyware payload.',
                                ],
                                [
                                    'question'      => 'You receive a fluent voice message sounding like your manager demanding an urgent bank transfer. What should you do first?',
                                    'options'       => [
                                        'Process the transfer immediately to avoid delay',
                                        'Reply directly to the same voice thread asking if it is real',
                                        'Verify the request via a separate, trusted phone number or channel',
                                        'Forward the message to an external personal email'
                                    ],
                                    'correct_index' => 2,
                                    'explanation'   => 'AI voice cloning makes audio convincing, so always verify financial requests out-of-band via a known trusted channel.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code'    => 'w3',
                'title'   => 'Week 3: Networks & Securing Data in Transit',
                'summary' => 'How devices find each other online, why unencrypted Wi-Fi exposes traffic, and how TLS, VPNs, and firewalls defend traffic.',
                'lessons' => [
                    [
                        'code'     => 'w3-s1',
                        'slug'     => 'network-fundamentals-ip-mac-dns-packets',
                        'title'    => 'Network Fundamentals: IP, MAC, DNS & Packets',
                        'type'     => 'text',
                        'duration' => 15,
                        'summary'  => 'Demystify how web requests travel in small packets from a device to a server using MAC, IP, and DNS.',
                        'objective'=> 'Demystify how web requests travel in small packets from a device to a server using MAC, IP, and DNS.',
                        'prompt'   => 'Why do we need both a postcode (IP) and a contact name in a phone book (DNS)?',
                        'blocks'   => [
                            ['type' => 'list', 'style' => 'unordered', 'items' => [
                                ['label' => 'MAC Address', 'detail' => 'Local hardware identifier on your network card.'],
                                ['label' => 'IP Address', 'detail' => 'Network address routing packets across networks (e.g., 192.168.1.24).'],
                                ['label' => 'DNS', 'detail' => 'Internet phone book translating domain names like spidertech.com.ng into IP addresses.'],
                                ['label' => 'Packets', 'detail' => 'Small numbered data chunks reassembled at the destination server.'],
                            ]],
                            ['type' => 'callout', 'variant' => 'info', 'title' => 'Packet Journey', 'text' => '1. Browser requests URL -> 2. DNS Lookup resolves IP -> 3. Router Hops forward packets -> 4. Web Server replies.'],
                        ],
                    ],
                    [
                        'code'     => 'w3-s2',
                        'slug'     => 'data-in-transit-https-wifi-mitm',
                        'title'    => 'Data in Transit: HTTPS, Public Wi-Fi & MitM',
                        'type'     => 'text',
                        'duration' => 12,
                        'summary'  => 'Explain why HTTPS (TLS encryption) protects logins and messages on shared networks against eavesdropping.',
                        'objective'=> 'Explain why HTTPS (TLS encryption) protects logins and messages on shared networks.',
                        'prompt'   => 'What does the padlock icon in a browser confirm, and what does it NOT confirm?',
                        'blocks'   => [
                            ['type' => 'paragraph', 'text' => 'On shared cafe or airport Wi-Fi, an attacker positioned between you and the router can attempt a Man-in-the-Middle (MitM) attack. Unencrypted HTTP sends POST /login credentials in plain text, whereas HTTPS uses TLS encryption to scramble data in transit.'],
                            ['type' => 'callout', 'variant' => 'tip', 'title' => 'What HTTPS Does & Does Not Guarantee', 'text' => 'HTTPS guarantees your connection to the site is encrypted in transit, but it does NOT guarantee that the website itself is trustworthy or safe from phishing. Always inspect the domain name too.'],
                        ],
                    ],
                    [
                        'code'     => 'w3-s3',
                        'slug'     => 'perimeter-defences-firewalls-vpns',
                        'title'    => 'Perimeter Defenses: Firewalls & VPNs',
                        'type'     => 'interactive',
                        'duration' => 12,
                        'summary'  => 'Compare what a firewall does (filtering allowed traffic) with what a VPN does (creating an encrypted tunnel).',
                        'objective'=> 'Compare firewall filtering with VPN encrypted tunnels.',
                        'prompt'   => 'Does a VPN stop phishing or malware if you click a bad link?',
                        'blocks'   => [
                            ['type' => 'paragraph', 'text' => 'A firewall enforces network rules that allow or block specific ports and IP addresses. A VPN creates an encrypted tunnel protecting traffic over untrusted networks, but neither stops you from typing credentials into a phishing site.'],
                            ['type' => 'activity', 'activity_kind' => 'classifier', 'title' => 'Interactive Lab: Mini Firewall Simulator', 'instructions' => 'Policy: ALLOW Port 443 (HTTPS), BLOCK Port 23 (Telnet) and blocklisted IP 203.0.113.99.', 'items' => [
                                ['prompt' => 'Packet A: 198.51.100.12 -> Port 443 (HTTPS)', 'options' => ['Allow', 'Block'], 'answer' => 'Allow', 'explanation' => 'Clean source IP targeting permitted Port 443.'],
                                ['prompt' => 'Packet B: 198.51.100.40 -> Port 23 (Telnet)', 'options' => ['Allow', 'Block'], 'answer' => 'Block', 'explanation' => 'Insecure plaintext Telnet (Port 23) is blocked by policy.'],
                                ['prompt' => 'Packet C: 203.0.113.99 -> Port 443 (HTTPS)', 'options' => ['Allow', 'Block'], 'answer' => 'Block', 'explanation' => 'Source IP 203.0.113.99 is explicitly blocklisted even on Port 443.'],
                            ]],
                        ],
                    ],
                    [
                        'code'       => 'w3-s4',
                        'slug'       => 'week-3-knowledge-check',
                        'title'      => 'Week 3 Knowledge Check',
                        'type'       => 'assessment',
                        'duration'   => 10,
                        'summary'    => 'Check understanding of DNS, TLS encryption, and the distinct roles of firewalls and VPNs.',
                        'blocks'     => [['type' => 'paragraph', 'text' => 'Confirm your understanding of network fundamentals and securing data in transit.']],
                        'assessment' => [
                            'title'         => 'Week 3 Knowledge Check: Networks & Data in Transit',
                            'type'          => 'knowledge_check',
                            'passing_score' => 70,
                            'questions'     => [
                                [
                                    'question'      => 'Which system translates human-readable domain names into numerical IP addresses?',
                                    'options'       => ['MAC', 'DNS', 'VPN', 'SIEM'],
                                    'correct_index' => 1,
                                    'explanation'   => 'DNS (Domain Name System) maps domain names to IP addresses.',
                                ],
                                [
                                    'question'      => 'What protects the contents of your login form while browsing on public cafe Wi-Fi?',
                                    'options'       => ['Plain HTTP', 'HTTPS using TLS encryption', 'Knowing your MAC address', 'Disabling browser updates'],
                                    'correct_index' => 1,
                                    'explanation'   => 'HTTPS encrypts web traffic in transit via TLS.',
                                ],
                                [
                                    'question'      => 'What is the core difference between a firewall and a VPN?',
                                    'options'       => [
                                        'Firewalls only work on phones; VPNs only work on servers',
                                        'A firewall filters allowed vs blocked network traffic; a VPN creates an encrypted tunnel for traffic',
                                        'A VPN replaces antivirus software completely',
                                        'There is no difference'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'Firewalls enforce allow/block traffic rules, whereas VPNs encrypt traffic through a secure tunnel.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code'    => 'w4',
                'title'   => 'Week 4: Account, Device & Data Hygiene',
                'summary' => 'Practical personal habits recommended by the UK NCSC: 3 random words, password managers, MFA, patching, and 3-2-1 backups.',
                'lessons' => [
                    [
                        'code'     => 'w4-s1',
                        'slug'     => 'account-defence-passphrases-mfa',
                        'title'    => 'Account Defense: Passphrases, Managers & MFA',
                        'type'     => 'text',
                        'duration' => 15,
                        'summary'  => 'Equip yourself with practical account habits: unique email passwords, 3 random words, password managers, and MFA.',
                        'objective'=> 'Apply UK NCSC account hygiene: unique email passwords, 3 random words, password managers, and MFA.',
                        'prompt'   => 'Why does the UK NCSC say your email password is the most important one to keep separate?',
                        'blocks'   => [
                            ['type' => 'list', 'style' => 'unordered', 'items' => [
                                ['label' => 'Three Random Words', 'detail' => 'Combine three unrelated words (e.g., MangoRiverPencil!) for memorable length and strength.'],
                                ['label' => 'Password Manager', 'detail' => 'Generates and stores a unique password for every single website so one breach cannot cascade.'],
                                ['label' => 'Multi-Factor Authentication (MFA)', 'detail' => 'Combines independent factors: Something you Know (password) + Something you Have (authenticator app/hardware key) or Are (biometric).'],
                            ]],
                        ],
                    ],
                    [
                        'code'     => 'w4-s2',
                        'slug'     => 'device-hygiene-browser-hardening',
                        'title'    => 'Device Hygiene, Browser Controls & Hardening',
                        'type'     => 'interactive',
                        'duration' => 12,
                        'summary'  => 'Show how updates, browser restrictions, and reducing unused software shrink the attack surface.',
                        'objective'=> 'Shrink your personal and workplace attack surface using practical device hardening controls.',
                        'blocks'   => [
                            ['type' => 'activity', 'activity_kind' => 'checklist', 'title' => '5-Item Device Hardening Checklist', 'instructions' => 'Review and verify each essential hardening habit on your own laptop or phone.', 'items' => [
                                ['prompt' => 'Enable automatic OS and application updates', 'explanation' => 'Patches known vulnerabilities before worms or exploit kits can abuse them.'],
                                ['prompt' => 'Remove unused or unverified browser extensions', 'explanation' => 'Extensions can read web pages and steal session cookies if compromised.'],
                                ['prompt' => 'Turn on browser safe-browsing / phishing filters', 'explanation' => 'Warns you before visiting known malicious or spoofed domains.'],
                                ['prompt' => 'Set short automatic screen locking with PIN/biometrics', 'explanation' => 'Protects unlocked devices from opportunistic physical access.'],
                                ['prompt' => 'Uninstall unused apps and disable unneeded services', 'explanation' => 'Less installed software means a smaller attack surface.'],
                            ]],
                        ],
                    ],
                    [
                        'code'     => 'w4-s3',
                        'slug'     => 'data-protection-321-backup-rule',
                        'title'    => 'Data Protection & The 3-2-1 Backup Rule',
                        'type'     => 'text',
                        'duration' => 12,
                        'summary'  => 'Understand why sync folders alone are not backups, and how the 3-2-1 rule protects against theft, hardware failure, and ransomware.',
                        'blocks'   => [
                            ['type' => 'list', 'style' => 'ordered', 'items' => [
                                ['label' => '3 Copies of Important Data', 'detail' => 'Your primary working copy plus two separate backup copies.'],
                                ['label' => '2 Different Storage Media', 'detail' => 'For example, your laptop SSD plus an unplugged external USB drive.'],
                                ['label' => '1 Offsite / Offline Copy', 'detail' => 'Versioned cloud backup or physically disconnected drive protected from fire, theft, and ransomware encryption.'],
                            ]],
                        ],
                    ],
                    [
                        'code'       => 'w4-s4',
                        'slug'       => 'week-4-knowledge-check',
                        'title'      => 'Week 4 Knowledge Check',
                        'type'       => 'assessment',
                        'duration'   => 10,
                        'summary'    => 'Ensure you understand MFA factor categories, browser hardening, and the 3-2-1 backup rule.',
                        'blocks'     => [['type' => 'paragraph', 'text' => 'Test your mastery of Week 4 account, device, and backup hygiene.']],
                        'assessment' => [
                            'title'         => 'Week 4 Knowledge Check: Account, Device & Data Hygiene',
                            'type'          => 'knowledge_check',
                            'passing_score' => 70,
                            'questions'     => [
                                [
                                    'question'      => 'Which password strategy does the UK NCSC recommend for creating strong, memorable passwords?',
                                    'options'       => ['Reuse one complex password everywhere', 'Combine three random words', 'Use your birth year and surname', 'Write passwords on sticky notes'],
                                    'correct_index' => 1,
                                    'explanation'   => 'Combining three random words produces long passphrases that are hard to crack yet easy to remember.',
                                ],
                                [
                                    'question'      => 'Which of the following is a genuine Multi-Factor Authentication (MFA) combination?',
                                    'options'       => [
                                        'A password plus a second secret security question',
                                        'A password (something you know) plus a code from an authenticator app on your phone (something you have)',
                                        'Typing the same password twice',
                                        'Using your email address as your username'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'True MFA combines two distinct factor categories (Knowledge + Possession).',
                                ],
                                [
                                    'question'      => 'Why does the 3-2-1 backup rule require at least 1 offsite or offline copy?',
                                    'options'       => [
                                        'To make everyday file syncing faster',
                                        'It protects against local theft, fire, and ransomware encrypting connected drives',
                                        'Because USB drives cannot store more than 1 file',
                                        'It removes the need for passwords'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'Ransomware encrypts mounted/connected drives; an offline or offsite versioned copy ensures clean recovery.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code'    => 'w5',
                'title'   => 'Week 5: Defense in Depth, Frameworks & Detection',
                'summary' => 'Layered security, NIST CSF 2.0, security logs and SIEM basics, and an interactive log investigation lab.',
                'lessons' => [
                    [
                        'code'     => 'w5-s1',
                        'slug'     => 'defence-in-depth-layered-security',
                        'title'    => 'Defense in Depth & Layered Security',
                        'type'     => 'text',
                        'duration' => 12,
                        'summary'  => 'Explain why relying on a single security tool fails and how overlapping layers slow down and stop intrusions.',
                        'blocks'   => [
                            ['type' => 'paragraph', 'text' => 'No single control is infallible. Defense in Depth stacks independent layers (awareness training, email filtering, MFA, endpoint patching, firewall rules, monitoring logs, and offline backups) so a breach of one layer is caught or contained by the next.'],
                        ],
                    ],
                    [
                        'code'     => 'w5-s2',
                        'slug'     => 'nist-cybersecurity-framework-2',
                        'title'    => 'NIST Cybersecurity Framework (CSF) 2.0',
                        'type'     => 'text',
                        'duration' => 15,
                        'summary'  => 'Introduce the six core functions of NIST CSF 2.0, including the newly elevated Govern function.',
                        'blocks'   => [
                            ['type' => 'list', 'style' => 'ordered', 'items' => [
                                ['label' => 'Govern', 'detail' => 'Central strategy, roles, policies, and oversight steering all other functions.'],
                                ['label' => 'Identify', 'detail' => 'Inventory assets, systems, data, and organizational risks.'],
                                ['label' => 'Protect', 'detail' => 'Deploy safeguards like MFA, training, patching, and encryption.'],
                                ['label' => 'Detect', 'detail' => 'Monitor logs, alerts, and anomalies to spot incidents quickly.'],
                                ['label' => 'Respond', 'detail' => 'Contain, investigate, and communicate during an active security event.'],
                                ['label' => 'Recover', 'detail' => 'Restore services cleanly from verified backups and apply lessons learned.'],
                            ]],
                        ],
                    ],
                    [
                        'code'     => 'w5-s3',
                        'slug'     => 'monitoring-detection-logs-ids-siem',
                        'title'    => 'Monitoring & Detection: Logs, IDS/IPS & SIEM',
                        'type'     => 'text',
                        'duration' => 12,
                        'summary'  => 'Explain how organizations see attacks in progress using system logs, intrusion detection, and SIEM dashboards.',
                        'blocks'   => [
                            ['type' => 'paragraph', 'text' => 'System logs record who logged in, when, and from what IP address. An IDS/IPS watches network traffic for malicious signatures, while a SIEM gathers logs from servers, firewalls, and cloud apps into a single dashboard to correlate suspicious patterns.'],
                        ],
                    ],
                    [
                        'code'     => 'w5-s4',
                        'slug'     => 'incident-response-interactive-log-lab',
                        'title'    => 'Incident Response & Interactive Log Lab',
                        'type'     => 'interactive',
                        'duration' => 15,
                        'summary'  => 'Hands-on practice reading simplified authentication and firewall logs to spot anomalies and pick the first containment step.',
                        'blocks'   => [
                            ['type' => 'table', 'headers' => ['Event ID', 'Timestamp', 'Event Summary'], 'rows' => [
                                ['l1', '09:05:12', 'Normal office login: sarah.hr from office IP 192.0.2.15'],
                                ['l2', '14:22:40', 'Scheduled nightly backup completed successfully'],
                                ['l3', '02:14:09', '42 failed logins for admin.accounts from external IP 198.51.100.77'],
                                ['l4', '02:18:31', 'Successful login for admin.accounts from 198.51.100.77'],
                                ['l5', '02:21:05', '4.8 GB outbound transfer of client_archive.zip to 203.0.113.88'],
                                ['l6', '08:55:00', 'Routine antivirus signature update applied'],
                            ]],
                            ['type' => 'activity', 'activity_kind' => 'scenario', 'title' => 'Incident Log Investigation Lab', 'instructions' => 'Analyze the 6 simulated log entries above and select the accurate findings and immediate containment action.', 'items' => [
                                ['prompt' => 'Which sequence of log events represents a brute-force compromise followed by data exfiltration?', 'options' => ['l1, l2, l6', 'l3, l4, l5', 'l2, l3, l6'], 'answer' => 'l3, l4, l5', 'explanation' => '42 failed logins (l3), sudden 02:18 login success (l4), and a 4.8 GB archive exfiltration (l5) indicate account takeover.'],
                                ['prompt' => 'What is the safest immediate containment step once you confirm events l3 to l5?', 'options' => ['Wait until morning to email the user', 'Disable the account, revoke active sessions, and block the external IP', 'Delete all log files to free disk space'], 'answer' => 'Disable the account, revoke active sessions, and block the external IP', 'explanation' => 'Immediate containment cuts off ongoing exfiltration while preserving logs for investigation.'],
                            ]],
                        ],
                    ],
                    [
                        'code'       => 'w5-s5',
                        'slug'       => 'week-5-knowledge-check',
                        'title'      => 'Week 5 Knowledge Check',
                        'type'       => 'assessment',
                        'duration'   => 10,
                        'summary'    => 'Confirm understanding of Defense in Depth, NIST CSF 2.0 functions, and SIEM/IDS concepts.',
                        'blocks'     => [['type' => 'paragraph', 'text' => 'Verify your Week 5 knowledge before entering the final Capstone week.']],
                        'assessment' => [
                            'title'         => 'Week 5 Knowledge Check: Frameworks & Detection',
                            'type'          => 'knowledge_check',
                            'passing_score' => 70,
                            'questions'     => [
                                [
                                    'question'      => 'Why do organizations implement Defense in Depth?',
                                    'options'       => [
                                        'To replace staff awareness training',
                                        'So that if one control is bypassed, additional layers catch or limit the attack',
                                        'To allow passwords to be shared safely',
                                        'To avoid taking data backups'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'Layered controls eliminate single points of failure.',
                                ],
                                [
                                    'question'      => 'Which function sits at the center of NIST CSF 2.0 guiding all other functions?',
                                    'options'       => ['Encrypt', 'Govern', 'Patch', 'Scan'],
                                    'correct_index' => 1,
                                    'explanation'   => 'NIST CSF 2.0 elevated Govern as the central function overseeing Identify, Protect, Detect, Respond, and Recover.',
                                ],
                                [
                                    'question'      => 'What does a SIEM primarily do?',
                                    'options'       => [
                                        'Manufacture hardware routers',
                                        'Gather logs from multiple systems into one place to detect suspicious patterns',
                                        'Encrypt personal USB sticks',
                                        'Replace HTTPS certificates'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'SIEM centralizes logs across infrastructure to correlate and alert on anomalies.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code'    => 'w6',
                'title'   => 'Week 6: Ethics, Careers & Capstone',
                'summary' => 'Responsible disclosure, privacy ethics, entry-level career pathways, a small-business capstone scenario, and final assessment.',
                'lessons' => [
                    [
                        'code'     => 'w6-s1',
                        'slug'     => 'ethics-privacy-responsible-disclosure',
                        'title'    => 'Ethics, Privacy & Responsible Disclosure',
                        'type'     => 'text',
                        'duration' => 12,
                        'summary'  => 'Establish the legal and ethical boundary between authorized security testing and unlawful access.',
                        'blocks'   => [
                            ['type' => 'paragraph', 'text' => 'Never test, scan, or access systems without explicit written permission. If you discover a vulnerability accidentally, practice responsible disclosure: report the flaw privately to the organization without exploiting or copying sensitive data.'],
                        ],
                    ],
                    [
                        'code'     => 'w6-s2',
                        'slug'     => 'career-pathways-industry-frameworks',
                        'title'    => 'Career Pathways & Industry Frameworks',
                        'type'     => 'text',
                        'duration' => 12,
                        'summary'  => 'Explore entry-level cybersecurity roles, respected credentials, and the NIST NICE Framework.',
                        'blocks'   => [
                            ['type' => 'list', 'style' => 'unordered', 'items' => [
                                ['label' => 'Entry-Level Roles', 'detail' => 'SOC / Junior Cybersecurity Analyst, IT & Security Support Technician, GRC Coordinator.'],
                                ['label' => 'Foundational Credentials', 'detail' => 'Google Cybersecurity Certificate, CompTIA Security+, Microsoft SC-900.'],
                                ['label' => 'NIST NICE Workforce Framework', 'detail' => 'Industry-standard vocabulary mapping cybersecurity work roles, tasks, and skills.'],
                            ]],
                        ],
                    ],
                    [
                        'code'     => 'w6-s3',
                        'slug'     => 'capstone-securing-harbour-press',
                        'title'    => 'Capstone Scenario: Securing Harbour Press',
                        'type'     => 'interactive',
                        'duration' => 15,
                        'summary'  => 'Apply all six weeks of learning to prioritize practical, high-impact fixes for a 12-person small business.',
                        'blocks'   => [
                            ['type' => 'paragraph', 'text' => 'Harbour Press is a 12-person publishing studio with zero full-time IT staff, shared logins, no MFA, and no offline backups. Prioritize their highest-impact immediate security actions.'],
                            ['type' => 'activity', 'activity_kind' => 'classifier', 'title' => 'Capstone Priority Review: Harbour Press', 'instructions' => 'Classify each proposed action as a Top 3 Immediate Priority or Not an Immediate Priority.', 'items' => [
                                ['prompt' => 'Turn on MFA and give every staff member individual logins', 'options' => ['Top 3 Immediate Priority', 'Not Immediate Priority'], 'answer' => 'Top 3 Immediate Priority', 'explanation' => 'Eliminates shared credentials and blocks account takeover immediately at minimal cost.'],
                                ['prompt' => 'Set up 3-2-1 backups with an offline/versioned copy', 'options' => ['Top 3 Immediate Priority', 'Not Immediate Priority'], 'answer' => 'Top 3 Immediate Priority', 'explanation' => 'Protects Harbour Press from ransomware and hardware loss.'],
                                ['prompt' => 'Enable automatic updates and 10-minute phishing verification rules', 'options' => ['Top 3 Immediate Priority', 'Not Immediate Priority'], 'answer' => 'Top 3 Immediate Priority', 'explanation' => 'Closes common software vulnerabilities and prevents invoice fraud.'],
                                ['prompt' => 'Purchase a £15,000 enterprise AI threat-hunting platform first', 'options' => ['Top 3 Immediate Priority', 'Not Immediate Priority'], 'answer' => 'Not Immediate Priority', 'explanation' => 'Complex enterprise tooling without basic MFA, patching, and backups wastes budget.'],
                            ]],
                        ],
                    ],
                    [
                        'code'       => 'w6-s4',
                        'slug'       => 'course-review-final-assessment',
                        'title'      => 'Course Review & Final Assessment',
                        'type'       => 'assessment',
                        'duration'   => 15,
                        'summary'    => 'Assess end-to-end understanding across CIA Triad, threats, networks, hygiene, frameworks, and ethics.',
                        'blocks'     => [['type' => 'paragraph', 'text' => 'Complete the 6-question final assessment (70% passing score) to earn your Cybersecurity Foundations completion certificate.']],
                        'assessment' => [
                            'title'         => 'Cybersecurity Foundations: Final Assessment',
                            'type'          => 'final_exam',
                            'passing_score' => 70,
                            'questions'     => [
                                [
                                    'question'      => 'Changing an employee\'s payroll bank details without permission violates which pillar of the CIA Triad?',
                                    'options'       => ['Confidentiality', 'Integrity', 'Availability', 'Governance'],
                                    'correct_index' => 1,
                                    'explanation'   => 'Unauthorized modification of financial records compromises Integrity.',
                                ],
                                [
                                    'question'      => 'A fake parcel delivery SMS urges you to click a link and enter card details. What attack is this?',
                                    'options'       => ['Social engineering / phishing', 'DDoS attack', 'Firewall rule violation', 'DNS caching'],
                                    'correct_index' => 0,
                                    'explanation'   => 'Deceptive messages tricking victims into revealing payment details are phishing (specifically smishing).',
                                ],
                                [
                                    'question'      => 'Which browser habit best reduces exposure to malicious add-ons?',
                                    'options'       => [
                                        'Install every productivity extension available',
                                        'Allow only trusted extensions and keep the browser updated',
                                        'Disable HTTPS warnings',
                                        'Turn off automatic updates'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'Minimizing extensions and patching browsers shrinks your web attack surface.',
                                ],
                                [
                                    'question'      => 'What is the ethical action under responsible disclosure when you spot a security flaw on a company website?',
                                    'options'       => [
                                        'Download customer data to prove the flaw exists',
                                        'Post exploit steps publicly on social media immediately',
                                        'Report the flaw privately to the organization without exploiting or copying sensitive data',
                                        'Sell the vulnerability to an anonymous broker'
                                    ],
                                    'correct_index' => 2,
                                    'explanation'   => 'Responsible disclosure protects users by notifying the owner privately without accessing private data.',
                                ],
                                [
                                    'question'      => 'Which framework provides a shared vocabulary for cybersecurity work roles and skills?',
                                    'options'       => ['3-2-1 Backup Rule', 'NIST NICE Workforce Framework', 'HTTP/TLS Standard', 'DNS Resolver'],
                                    'correct_index' => 1,
                                    'explanation'   => 'The NIST NICE Workforce Framework standardizes cybersecurity roles, tasks, and skill paths.',
                                ],
                                [
                                    'question'      => 'Which three immediate steps deliver the highest security impact for a small business with zero IT staff?',
                                    'options'       => [
                                        'MFA on key accounts, automatic updates, and 3-2-1 backups',
                                        'Banning laptops, disabling Wi-Fi, and printing all emails',
                                        'Buying a £15,000 SIEM before enabling passwords',
                                        'Sharing one administrator login across the team'
                                    ],
                                    'correct_index' => 0,
                                    'explanation'   => 'MFA, automatic updates, and 3-2-1 backups block the majority of real-world small-business incidents.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $dataAnalysis = [
        'name'                => 'Data Analysis Foundations',
        'slug'                => 'data-analysis-foundations',
        'status'              => 'published',
        'level'               => 'Beginner',
        'duration'            => '6 Weeks',
        'format'              => 'Self-Paced Online & Guided Labs',
        'prerequisites'       => 'Built for complete beginners with zero coding or spreadsheet experience.',
        'source'              => 'notebooklm_verified',
        'icon'                => 'fas fa-chart-line',
        'image'               => 'images/courses/data-analysis-course.svg',
        'sort_order'          => 2,
        'payments_enabled'    => false,
        'payment_amount_kobo' => 0,
        'certified_count'     => 95,
        'certificate_enabled' => true,
        'passing_score'       => 70,
        'sync_resources'      => true,
        'description'         => 'From messy rows to business decisions in 6 weeks: Data Analysis Lifecycle, Excel formulas & PivotTables, data cleaning, descriptive statistics & SQL, honest data visualization, and Python Pandas capstone.',
        'details'             => '<p>Grounded in Google Data Analytics Professional Certificate curriculum, Microsoft Excel & PivotTable documentation, Cisco Networking Academy Data Analytics Essentials, Kaggle Intro to SQL, SQLBolt, From Data to Viz, and pandas documentation.</p>',
        'objectives'          => [
            'Frame SMART business questions and apply all six stages of the Data Analysis Lifecycle (Ask, Prepare, Process, Analyze, Share, Act).',
            'Spot sampling bias, confirmation bias, and PII privacy risks across structured and unstructured data.',
            'Build clean spreadsheet models using Ctrl+T Tables, SUM, AVERAGE, IF, absolute references ($B$4), XLOOKUP, and PivotTables.',
            'Scrub dirty datasets by fixing duplicates, blank cells, inconsistent text/dates, and investigating IQR outliers.',
            'Compare Mean vs. Median under skewed distributions and query relational databases with SELECT, WHERE, GROUP BY, and JOIN.',
            'Choose honest chart types without truncated axes and complete an end-to-end Python Pandas sales audit capstone.'
        ],
        'glossary'            => [
            ['category' => 'Lifecycle', 'term' => 'Ask / Prepare / Process / Analyze / Share / Act', 'definition' => 'The six-stage data analysis lifecycle moving from business questions to measurable decisions.'],
            ['category' => 'Lifecycle', 'term' => 'Structured Data', 'definition' => 'Tabular data organized in fixed rows and columns such as POS CSV exports or SQL tables.'],
            ['category' => 'Lifecycle', 'term' => 'Unstructured Data', 'definition' => 'Non-tabular information such as voice notes, free-form emails, or storefront photos.'],
            ['category' => 'Lifecycle', 'term' => 'Sampling Bias', 'definition' => 'Skewed conclusions caused when a sample excludes key groups (e.g., polling only Saturday shoppers about weekday offers).'],
            ['category' => 'Spreadsheets', 'term' => 'Absolute Reference ($B$4)', 'definition' => 'Dollar signs locking a row and column cell reference when dragging a formula down rows.'],
            ['category' => 'Spreadsheets', 'term' => 'COUNTBLANK', 'definition' => 'Spreadsheet function revealing missing cells that could create "(blank)" groups or skew averages.'],
            ['category' => 'Spreadsheets', 'term' => 'XLOOKUP', 'definition' => 'Modern lookup formula matching a value in one column and returning the corresponding entry from another.'],
            ['category' => 'Spreadsheets', 'term' => 'Pivot Table', 'definition' => 'Interactive spreadsheet summarization tool aggregating rows by SUM, COUNT, or AVERAGE.'],
            ['category' => 'Spreadsheets', 'term' => 'Slicer', 'definition' => 'Visual filter buttons attached to Tables or PivotTables for rapid interactive slicing.'],
            ['category' => 'Spreadsheets', 'term' => 'Flash Fill', 'definition' => 'Pattern-based spreadsheet tool splitting or reformatting text values automatically.'],
            ['category' => 'Spreadsheets', 'term' => 'Deduplication', 'definition' => 'Removing repeated transaction rows so totals and averages are not inflated.'],
            ['category' => 'Stats & SQL', 'term' => 'Outlier', 'definition' => 'An extreme value far from the rest of the dataset that must be investigated as either a typo or a real event spike.'],
            ['category' => 'Stats & SQL', 'term' => 'Mean vs. Median', 'definition' => 'Mean is the arithmetic average (pulled by extreme outliers); Median is the middle value (robust to skew).'],
            ['category' => 'Stats & SQL', 'term' => 'Standard Deviation', 'definition' => 'Measures how widely values spread around the average.'],
            ['category' => 'Stats & SQL', 'term' => 'SELECT / WHERE', 'definition' => 'SQL clauses choosing output columns and filtering rows matching specific criteria.'],
            ['category' => 'Stats & SQL', 'term' => 'GROUP BY / JOIN', 'definition' => 'SQL clauses aggregating rows into categories and combining related tables by keys.'],
            ['category' => 'Viz & Pandas', 'term' => 'Zero Baseline', 'definition' => 'Starting bar chart Y-axes at zero so visual bar lengths accurately reflect relative magnitudes.'],
            ['category' => 'Viz & Pandas', 'term' => 'DataFrame', 'definition' => 'Two-dimensional labeled tabular structure in Python pandas analogous to a spreadsheet table.'],
            ['category' => 'Viz & Pandas', 'term' => 'Boolean Indexing', 'definition' => 'Filtering DataFrame rows using a logical condition such as df[df[\'status\'] == \'paid\'].'],
            ['category' => 'Viz & Pandas', 'term' => 'groupby()', 'definition' => 'Pandas method grouping rows by category to compute aggregations such as .sum() or .mean().'],
        ],
        'resources'           => [
            ['title' => 'Microsoft Excel Formulas & PivotTables Docs', 'description' => 'Official reference for XLOOKUP, IF, structured Tables, and PivotTables.', 'url' => 'https://support.microsoft.com/en-us/excel'],
            ['title' => 'SQLBolt Interactive SQL Lessons', 'description' => 'Hands-on exercises for SELECT, WHERE, GROUP BY, and JOIN queries.', 'url' => 'https://sqlbolt.com/'],
            ['title' => 'From Data to Viz', 'description' => 'Decision tree for choosing honest, effective visualizations by data type.', 'url' => 'https://www.data-to-viz.com/'],
            ['title' => 'Pandas Official Documentation', 'description' => 'User guide for DataFrames, filtering, derived columns, and groupby().', 'url' => 'https://pandas.pydata.org/docs/'],
        ],
        'modules'             => [
            [
                'code'    => 'da-w1',
                'title'   => 'Week 1: Data Literacy, Lifecycle & Ethics',
                'summary' => 'Six-stage Data Analysis Lifecycle, SMART questions, structured vs. unstructured data, bias, and PII privacy.',
                'lessons' => [
                    [
                        'code'       => 'da-w1-l1',
                        'slug'       => 'data-lifecycle-smart-questions-ethics',
                        'title'      => 'The Six-Stage Lifecycle, SMART Questions & Data Ethics',
                        'type'       => 'interactive',
                        'duration'   => 25,
                        'is_preview' => true,
                        'summary'    => 'Walk through Ask -> Prepare -> Process -> Analyze -> Share -> Act and practice sorting data types and ethical risks.',
                        'blocks'     => [
                            ['type' => 'list', 'style' => 'ordered', 'items' => [
                                ['label' => 'Ask', 'detail' => 'Frame SMART questions (Specific, Measurable, Action-oriented, Relevant, Time-bound).'],
                                ['label' => 'Prepare', 'detail' => 'Collect and store structured & unstructured data ethically without leaking PII.'],
                                ['label' => 'Process', 'detail' => 'Clean blank cells, duplicate rows, and inconsistent text/date formats.'],
                                ['label' => 'Analyze', 'detail' => 'Sort, filter, aggregate, and test hypotheses for patterns.'],
                                ['label' => 'Share', 'detail' => 'Visualize findings honestly without misleading scales.'],
                                ['label' => 'Act', 'detail' => 'Translate insights into concrete operational decisions.'],
                            ]],
                            ['type' => 'activity', 'activity_kind' => 'classifier', 'title' => 'Lab 1B: Data Type & Bias Sorter', 'instructions' => 'Classify each dataset source by structure and key risk.', 'items' => [
                                ['prompt' => 'POS Till Export (Order_ID, Date, £ Total)', 'options' => ['Structured / Complete Log', 'Unstructured / PII Risk', 'Structured / Sampling Bias'], 'answer' => 'Structured / Complete Log', 'explanation' => 'Clean tabular operational data with fixed columns and low selection bias.'],
                                ['prompt' => 'Poll sent only to Saturday 11am shoppers to decide weekday commuter offers', 'options' => ['Structured / Complete Log', 'Unstructured / PII Risk', 'Structured / Sampling Bias'], 'answer' => 'Structured / Sampling Bias', 'explanation' => 'Excludes weekday commuters entirely, which is classic sampling bias.'],
                                ['prompt' => 'Support inbox emails containing customer home addresses', 'options' => ['Structured / Complete Log', 'Unstructured / PII Risk', 'Structured / Sampling Bias'], 'answer' => 'Unstructured / PII Risk', 'explanation' => 'Free-text emails are unstructured and contain sensitive PII requiring privacy safeguards.'],
                            ]],
                        ],
                    ],
                    [
                        'code'       => 'da-w1-q',
                        'slug'       => 'da-week-1-knowledge-check',
                        'title'      => 'Week 1 Knowledge Check',
                        'type'       => 'assessment',
                        'duration'   => 10,
                        'summary'    => 'Verify your grasp of sampling bias and structured vs unstructured data.',
                        'blocks'     => [['type' => 'paragraph', 'text' => 'Complete this quick check on Week 1 data literacy concepts.']],
                        'assessment' => [
                            'title'         => 'Week 1 Knowledge Check: Data Literacy & Ethics',
                            'type'          => 'knowledge_check',
                            'passing_score' => 70,
                            'questions'     => [
                                [
                                    'question'      => 'A cafe polls only Saturday 11:00am customers to design a weekday commuter discount. What bias is this?',
                                    'options'       => ['Confirmation bias', 'Sampling bias', 'Outlier distortion', 'Zero-baseline error'],
                                    'correct_index' => 1,
                                    'explanation'   => 'The sample systematically excludes the target weekday commuter population.',
                                ],
                                [
                                    'question'      => 'Which of the following is an example of Unstructured data?',
                                    'options'       => ['An Excel table of daily revenue', 'A SQL orders table', 'Customer voice-note feedback and storefront photos', 'A CSV export with Order_ID and Date'],
                                    'correct_index' => 2,
                                    'explanation'   => 'Audio recordings and images do not fit neatly into fixed tabular rows and columns.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code'    => 'da-w2',
                'title'   => 'Week 2: Spreadsheets, Formulas & Pivot Tables',
                'summary' => 'Table hygiene (Ctrl+T), SUM, AVERAGE, IF, $B$4 absolute references, XLOOKUP, and PivotTable aggregations.',
                'lessons' => [
                    [
                        'code'       => 'da-w2-l1',
                        'slug'       => 'spreadsheets-formulas-pivot-tables',
                        'title'      => 'Spreadsheet Hygiene, Core Formulas & Pivot Tables',
                        'type'       => 'interactive',
                        'duration'   => 30,
                        'is_preview' => true,
                        'summary'    => 'Master structured Ctrl+T Tables, SUM, IF, XLOOKUP, and PivotTables with Slicers.',
                        'blocks'     => [
                            ['type' => 'code', 'language' => 'excel', 'code' => "Total Revenue:   =SUM(E2:E6)                              -> 1825\nGoal Check:      =IF(E6>=350,\"Met\",\"Low\")                 -> \"Low\"\nLookup Price:    =XLOOKUP(\"Matcha Latte\",B2:B6,C2:C6)     -> 4.50\nLocked Target:   =IF(E2>=\$B\$4,\"Above\",\"Below\")"],
                            ['type' => 'callout', 'variant' => 'tip', 'title' => 'Why Ctrl+T First?', 'text' => 'Converting your raw range into an Excel Table (Ctrl+T) before creating a PivotTable ensures clicking Refresh automatically captures newly added rows.'],
                        ],
                    ],
                    [
                        'code'       => 'da-w2-q',
                        'slug'       => 'da-week-2-knowledge-check',
                        'title'      => 'Week 2 Knowledge Check',
                        'type'       => 'assessment',
                        'duration'   => 10,
                        'summary'    => 'Confirm understanding of Ctrl+T Tables and absolute cell references.',
                        'blocks'     => [['type' => 'paragraph', 'text' => 'Verify your Week 2 spreadsheet formula skills.']],
                        'assessment' => [
                            'title'         => 'Week 2 Knowledge Check: Spreadsheets & Pivot Tables',
                            'type'          => 'knowledge_check',
                            'passing_score' => 70,
                            'questions'     => [
                                [
                                    'question'      => 'Why should you format raw data as a Table (Ctrl+T) before inserting a PivotTable?',
                                    'options'       => [
                                        'It converts all numbers into text',
                                        'Clicking Refresh on the PivotTable automatically includes newly added table rows',
                                        'It deletes duplicate formulas automatically',
                                        'PivotTables cannot run on numeric columns otherwise'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'Structured tables expand dynamically as new rows are appended.',
                                ],
                                [
                                    'question'      => 'What do the dollar signs in $B$4 accomplish inside a spreadsheet formula?',
                                    'options'       => [
                                        'Format the number as US Dollars',
                                        'Lock the reference to cell B4 when dragging the formula down rows',
                                        'Hide the formula from other users',
                                        'Convert the cell into an average'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'Absolute references prevent the row and column coordinates from shifting when copied.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code'    => 'da-w3',
                'title'   => 'Week 3: Data Cleaning & Preparation',
                'summary' => 'Eliminating the four silent data wreckers: duplicates, nulls, inconsistent text/dates, and typos vs real outliers.',
                'lessons' => [
                    [
                        'code'     => 'da-w3-l1',
                        'slug'     => 'dirty-dataset-scrubber-and-outliers',
                        'title'    => 'Scrubbing Dirty Datasets & Outlier Investigation',
                        'type'     => 'interactive',
                        'duration' => 30,
                        'summary'  => 'Hands-on cleaning of duplicates, whitespace, swapped dates, blank prices, and distinguishing decimal typos from event spikes.',
                        'blocks'   => [
                            ['type' => 'activity', 'activity_kind' => 'classifier', 'title' => 'Lab 3A & 3B: Dirty Data & Outlier Decisions', 'instructions' => 'Select the right cleaning action for each data issue.', 'items' => [
                                ['prompt' => 'City column contains "  bristol " alongside "Bristol".', 'options' => ['Trim spaces & Title Case to "Bristol"', 'Delete the entire row', 'Leave as-is'], 'answer' => 'Trim spaces & Title Case to "Bristol"', 'explanation' => 'Inconsistent spacing/casing splits one city into multiple categories in PivotTables.'],
                                ['prompt' => 'Thursday daily revenue shows £4,850 vs a normal £410 Tuesday average (decimal typo suspected).', 'options' => ['Investigate till decimal typo (£48.50)', 'Automatically delete all Thursday rows', 'Multiply other days by 10'], 'answer' => 'Investigate till decimal typo (£48.50)', 'explanation' => 'Extreme anomalies should always be verified against source receipts before editing or deleting.'],
                                ['prompt' => 'Saturday revenue jumped to £910 during the documented Street Market Day.', 'options' => ['Delete as a bad outlier', 'Keep and annotate it as a real event spike', 'Replace with £0'], 'answer' => 'Keep and annotate it as a real event spike', 'explanation' => 'Genuine business spikes carry real signal and must never be silently erased.'],
                            ]],
                        ],
                    ],
                    [
                        'code'       => 'da-w3-q',
                        'slug'       => 'da-week-3-knowledge-check',
                        'title'      => 'Week 3 Knowledge Check',
                        'type'       => 'assessment',
                        'duration'   => 10,
                        'summary'    => 'Test your data cleaning judgment on COUNTBLANK and anomalous revenue figures.',
                        'blocks'     => [['type' => 'paragraph', 'text' => 'Verify your Week 3 data preparation habits.']],
                        'assessment' => [
                            'title'         => 'Week 3 Knowledge Check: Data Cleaning',
                            'type'          => 'knowledge_check',
                            'passing_score' => 70,
                            'questions'     => [
                                [
                                    'question'      => 'Why is =COUNTBLANK(A2:I40) useful during the Process phase?',
                                    'options'       => [
                                        'It calculates total profit',
                                        'It reveals missing values that would create "(blank)" groups or skew averages',
                                        'It sorts rows alphabetically',
                                        'It creates a chart automatically'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'Detecting blanks early avoids hidden "(blank)" buckets and distorted summary metrics.',
                                ],
                                [
                                    'question'      => 'You spot daily revenue of £4,850 compared to a typical £410 day. What is the right first step?',
                                    'options'       => [
                                        'Delete the row immediately without checking',
                                        'Investigate whether it is a till decimal typo or a documented special event',
                                        'Ignore it because spreadsheets are always right',
                                        'Overwrite it with the median without logging'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'Always investigate outliers to distinguish data entry errors from real business events.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code'    => 'da-w4',
                'title'   => 'Week 4: Descriptive Statistics & SQL Basics',
                'summary' => 'Mean vs Median under skew, Standard Deviation, and relational SQL queries (SELECT, WHERE, GROUP BY, JOIN).',
                'lessons' => [
                    [
                        'code'     => 'da-w4-l1',
                        'slug'     => 'descriptive-statistics-and-sql-basics',
                        'title'    => 'Descriptive Statistics & Relational SQL Queries',
                        'type'     => 'text',
                        'duration' => 30,
                        'summary'  => 'Choose Median over Mean for skewed baskets and write foundational SQL aggregations and joins.',
                        'blocks'   => [
                            ['type' => 'paragraph', 'text' => 'When nine student bookshop orders average £25 and one corporate bulk order is £350, the arithmetic Mean jumps upward sharply while the Median remains faithful to a typical student basket.'],
                            ['type' => 'code', 'language' => 'sql', 'code' => "-- Mission 1: Filter high-value orders\nSELECT * FROM orders WHERE total >= 40;\n\n-- Mission 2: Total revenue per category\nSELECT category, SUM(total) AS category_total\nFROM orders\nGROUP BY category;\n\n-- Mission 3: Revenue by customer city using JOIN\nSELECT c.city, SUM(o.total) AS city_revenue\nFROM orders o\nJOIN customers c ON o.customer_id = c.id\nGROUP BY c.city\nORDER BY city_revenue DESC;"],
                        ],
                    ],
                    [
                        'code'       => 'da-w4-q',
                        'slug'       => 'da-week-4-knowledge-check',
                        'title'      => 'Week 4 Knowledge Check',
                        'type'       => 'assessment',
                        'duration'   => 10,
                        'summary'    => 'Confirm your grasp of Mean vs Median and SQL GROUP BY.',
                        'blocks'     => [['type' => 'paragraph', 'text' => 'Complete this short check on descriptive statistics and SQL.']],
                        'assessment' => [
                            'title'         => 'Week 4 Knowledge Check: Statistics & SQL',
                            'type'          => 'knowledge_check',
                            'passing_score' => 70,
                            'questions'     => [
                                [
                                    'question'      => 'A dataset has nine orders around £25 and one corporate order of £400. Which measure best represents a typical order?',
                                    'options'       => ['Mean', 'Median', 'Range', 'Sum'],
                                    'correct_index' => 1,
                                    'explanation'   => 'The Median is resistant to extreme outliers.',
                                ],
                                [
                                    'question'      => 'Which SQL clause groups rows so SUM() computes totals per category?',
                                    'options'       => ['ORDER BY', 'WHERE', 'GROUP BY', 'LIMIT'],
                                    'correct_index' => 2,
                                    'explanation'   => 'GROUP BY buckets rows by shared column values for aggregate functions.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code'    => 'da-w5',
                'title'   => 'Week 5: Data Visualization & Storytelling',
                'summary' => 'Selecting honest charts with From Data to Viz, avoiding truncated bar axes, and executive KPI reporting.',
                'lessons' => [
                    [
                        'code'     => 'da-w5-l1',
                        'slug'     => 'honest-visualisation-chart-selection',
                        'title'    => 'Chart Selection & Visual Honesty',
                        'type'     => 'interactive',
                        'duration' => 25,
                        'summary'  => 'Match data types to optimal charts and recognize misleading truncated Y-axes.',
                        'blocks'   => [
                            ['type' => 'activity', 'activity_kind' => 'classifier', 'title' => 'Lab 5A: Chart Selector Challenge', 'instructions' => 'Pick the best visualization for each analytical question.', 'items' => [
                                ['prompt' => 'Monthly cafe revenue tracked over 18 months', 'options' => ['Line Chart', 'Pie Chart', 'Scatter Plot', 'Histogram'], 'answer' => 'Line Chart', 'explanation' => 'Line charts show ordered trends over time clearly.'],
                                ['prompt' => 'Sales share across 9 coffee bean origins', 'options' => ['Sorted Horizontal Bar Chart', '9-Slice Pie Chart', 'Scatter Plot', 'Line Chart'], 'answer' => 'Sorted Horizontal Bar Chart', 'explanation' => 'Sorted bars compare 9 categories far more accurately than cluttered pie slices.'],
                                ['prompt' => 'Ad spend (£) vs daily store visits across 40 days', 'options' => ['Pie Chart', 'Scatter Plot', 'Histogram', 'Stacked Bar'], 'answer' => 'Scatter Plot', 'explanation' => 'Scatter plots reveal correlation between two continuous numeric variables.'],
                                ['prompt' => 'Distribution of 200 delivery wait times', 'options' => ['Histogram', 'Pie Chart', 'Line Chart', 'KPI Card'], 'answer' => 'Histogram', 'explanation' => 'Histograms show frequency distribution of a single numeric variable.'],
                            ]],
                        ],
                    ],
                    [
                        'code'       => 'da-w5-q',
                        'slug'       => 'da-week-5-knowledge-check',
                        'title'      => 'Week 5 Knowledge Check',
                        'type'       => 'assessment',
                        'duration'   => 10,
                        'summary'    => 'Check understanding of zero baselines and scatter plots.',
                        'blocks'     => [['type' => 'paragraph', 'text' => 'Verify your Week 5 data visualization principles.']],
                        'assessment' => [
                            'title'         => 'Week 5 Knowledge Check: Data Visualization',
                            'type'          => 'knowledge_check',
                            'passing_score' => 70,
                            'questions'     => [
                                [
                                    'question'      => 'Why is starting a bar chart Y-axis at £95 instead of £0 misleading?',
                                    'options'       => [
                                        'It hides axis labels completely',
                                        'It makes a tiny 3% difference look twice as large visually',
                                        'Bar charts cannot display currency values',
                                        'It turns the chart into a histogram'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'Humans judge bar charts by bar height; truncating the baseline exaggerates small gaps.',
                                ],
                                [
                                    'question'      => 'Which chart is best suited to explore the relationship between two continuous numeric variables?',
                                    'options'       => ['Pie chart', 'Scatter plot', 'Checklist', 'Word cloud'],
                                    'correct_index' => 1,
                                    'explanation'   => 'Scatter plots plot paired numeric observations on X and Y axes.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code'    => 'da-w6',
                'title'   => 'Week 6: Python & Pandas, Portfolio & Capstone',
                'summary' => 'Transition from spreadsheets and SQL to Python Pandas DataFrames and complete the Oak & Bean Roastery Sales Audit capstone.',
                'lessons' => [
                    [
                        'code'     => 'da-w6-l1',
                        'slug'     => 'python-pandas-and-capstone-audit',
                        'title'    => 'Python Pandas Essentials & Oak & Bean Roastery Capstone',
                        'type'     => 'interactive',
                        'duration' => 35,
                        'summary'  => 'Write Pandas filtering and groupby aggregations and audit the Oak & Bean Roastery dataset.',
                        'blocks'   => [
                            ['type' => 'code', 'language' => 'python', 'code' => "import pandas as pd\n\ndf = pd.read_csv('orders.csv')\npaid = df[df['status'] == 'paid'].copy()\npaid['revenue'] = paid['units'] * paid['price']\nsummary = paid.groupby('category')['revenue'].sum()\nprint(summary)"],
                            ['type' => 'table', 'headers' => ['Batch', 'City', 'Category', 'Sales (£)', 'Audit Note'], 'rows' => [
                                ['B01', 'Leeds', 'Whole Bean', '420', 'Valid'],
                                ['B02', 'Leeds', 'Brew Gear', '180', 'Valid'],
                                ['B02', 'Leeds', 'Brew Gear', '180', 'Duplicate of B02 (remove)'],
                                ['B03', 'Bristol', 'Whole Bean', '610', 'Valid'],
                                ['B04', 'Bristol', 'Brew Gear', '290', 'Valid'],
                            ]],
                            ['type' => 'activity', 'activity_kind' => 'scenario', 'title' => 'Lab 6B: Oak & Bean Roastery Sales Audit', 'instructions' => 'Deduplicate batch B02 and verify the audit findings.', 'items' => [
                                ['prompt' => 'What is the true Net Sales figure after removing duplicate row B02?', 'options' => ['£1,680', '£1,500', '£1,320'], 'answer' => '£1,500', 'explanation' => '420 + 180 + 610 + 290 = £1,500 after deduplicating B02.'],
                                ['prompt' => 'Which category leads total revenue?', 'options' => ['Whole Bean (£1,030)', 'Brew Gear (£470)'], 'answer' => 'Whole Bean (£1,030)', 'explanation' => 'Leeds £420 + Bristol £610 = £1,030 for Whole Bean.'],
                            ]],
                        ],
                    ],
                    [
                        'code'       => 'da-w6-q',
                        'slug'       => 'da-week-6-final-assessment',
                        'title'      => 'Week 6 Knowledge Check & Capstone Verification',
                        'type'       => 'assessment',
                        'duration'   => 15,
                        'summary'    => 'Confirm Python Pandas syntax and portfolio storytelling standards.',
                        'blocks'     => [['type' => 'paragraph', 'text' => 'Complete the final check to unlock your Data Analysis Foundations certificate.']],
                        'assessment' => [
                            'title'         => 'Data Analysis Foundations: Final Knowledge Check',
                            'type'          => 'final_exam',
                            'passing_score' => 70,
                            'questions'     => [
                                [
                                    'question'      => 'Which Python pandas expression matches SQL GROUP BY category with SUM(revenue)?',
                                    'options'       => [
                                        "df.sort('category').sum()",
                                        "df.groupby('category')['revenue'].sum()",
                                        "df.where('category' == 'revenue')",
                                        "pd.read_csv('category')"
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => "df.groupby('category')['revenue'].sum() groups rows and sums the revenue column.",
                                ],
                                [
                                    'question'      => 'What makes an entry-level data analytics portfolio capstone persuasive to hiring managers?',
                                    'options'       => [
                                        'Using as many rainbow 3D pie charts as possible',
                                        'Connecting a clear business question, clean data steps, visual evidence, and a concrete action',
                                        'Showing raw uncleaned CSV files with no summary',
                                        'Hiding data assumptions and limitations'
                                    ],
                                    'correct_index' => 1,
                                    'explanation'   => 'Great capstones trace the full lifecycle from business question to actionable recommendation.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    // Web Development Foundations: full 8-week curriculum loaded from modular definition file
    $webDevelopment = getWebDevelopmentCourseSeedData();

    return [$cybersecurity, $dataAnalysis, $webDevelopment];
}

// Run when executed directly from CLI (case-insensitive path check for Windows compatibility)
if (
    PHP_SAPI === 'cli' &&
    strcasecmp((string)(realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ''), (string)(realpath(__FILE__) ?: __FILE__)) === 0
) {
    try {
        $db = (new Database())->getConnection();
        if (!$db) {
            throw new Exception('Database connection failed.');
        }
        foreach (getTrainingPlatformCoursesSeedData() as $course) {
            seedCoursePackage($db, $course);
        }
        echo "\nAll initial training platform courses seeded successfully!\n";
    } catch (Throwable $e) {
        echo "[ERROR] Seeding failed: " . $e->getMessage() . "\n";
        exit(1);
    }
}
