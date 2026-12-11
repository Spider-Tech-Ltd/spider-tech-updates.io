<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use ContentRenderer;
use Security;

class WebDevelopmentCurriculumTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $course;

    protected function setUp(): void
    {
        require_once ROOT_PATH . '/database/seeders/courses/web_development_course.php';
        $this->course = \getWebDevelopmentCourseSeedData();
    }

    public function testCourseMetadataMatchesApprovedDecisionsD1ToD6(): void
    {
        $this->assertSame('Web Development Foundations', $this->course['name']);
        $this->assertSame('web-development', $this->course['slug']);
        $this->assertSame('published', $this->course['status']);
        $this->assertSame('Beginner', $this->course['level']);
        $this->assertSame('8 Weeks', $this->course['duration']);
        $this->assertSame('spidertech_odin_aligned', $this->course['source']);
        $this->assertFalse($this->course['payments_enabled']);
        $this->assertSame(0, $this->course['payment_amount_kobo']);
        $this->assertTrue($this->course['certificate_enabled']);
        $this->assertSame(70, $this->course['passing_score']);
        $this->assertSame('images/courses/web-development-course.svg', $this->course['image']);
        $this->assertFileExists(ROOT_PATH . '/' . $this->course['image']);
        $this->assertCount(8, $this->course['objectives']);
    }

    public function testCurriculumStructureHasExactModuleLessonPreviewAndDurationCounts(): void
    {
        $modules = $this->course['modules'];
        $this->assertCount(8, $modules);

        $expectedModuleCodes = ['wd-m1', 'wd-m2', 'wd-m3', 'wd-m4', 'wd-m5', 'wd-m6', 'wd-m7', 'wd-m8'];
        $actualModuleCodes = array_column($modules, 'code');
        $this->assertSame($expectedModuleCodes, $actualModuleCodes);

        $lessonSlugs = [];
        $lessonCodes = [];
        $previewCodes = [];
        $typeCounts = [
            'text'        => 0,
            'interactive' => 0,
            'assignment'  => 0,
            'assessment'  => 0,
        ];
        $totalMinutes = 0;
        $totalLessons = 0;

        foreach ($modules as $mod) {
            $this->assertNotEmpty($mod['title']);
            $this->assertNotEmpty($mod['summary']);
            $this->assertNotEmpty($mod['instructor_notes']);

            foreach ($mod['lessons'] as $lesson) {
                $totalLessons++;
                $lessonCodes[] = $lesson['code'];
                $lessonSlugs[] = $lesson['slug'];
                $totalMinutes += (int)$lesson['duration'];

                $this->assertArrayHasKey($lesson['type'], $typeCounts, "Unexpected lesson_type '{$lesson['type']}'");
                $typeCounts[$lesson['type']]++;

                if (!empty($lesson['is_preview'])) {
                    $previewCodes[] = $lesson['code'];
                }

                // Pedagogical metadata populated across all lessons
                $this->assertNotEmpty($lesson['title']);
                $this->assertNotEmpty($lesson['summary']);
                $this->assertNotEmpty($lesson['objective']);
                $this->assertNotEmpty($lesson['prompt']);
                $this->assertNotEmpty($lesson['tip']);
            }
        }

        $this->assertSame(38, $totalLessons);
        $this->assertSame(13, $typeCounts['text']);
        $this->assertSame(12, $typeCounts['interactive']);
        $this->assertSame(5, $typeCounts['assignment']);
        $this->assertSame(8, $typeCounts['assessment']);
        $this->assertSame(1160, $totalMinutes);

        $this->assertSame(['wd-m1-l1', 'wd-m1-l2', 'wd-m3-l1'], $previewCodes);
        $this->assertCount(38, array_unique($lessonCodes), 'Lesson codes must be unique.');
        $this->assertCount(38, array_unique($lessonSlugs), 'Lesson slugs must be unique.');
    }

    public function testInteractiveActivitiesMatchExactCountsAndValidAnswers(): void
    {
        $activityCounts = [
            'classifier' => 0,
            'scenario'   => 0,
            'checklist'  => 0,
            'reflection' => 0,
        ];

        foreach ($this->course['modules'] as $mod) {
            foreach ($mod['lessons'] as $lesson) {
                foreach ($lesson['blocks'] as $block) {
                    if (($block['type'] ?? '') !== 'activity') {
                        continue;
                    }
                    $kind = (string)($block['activity_kind'] ?? '');
                    $this->assertArrayHasKey($kind, $activityCounts);
                    $activityCounts[$kind]++;

                    $this->assertNotEmpty($block['title']);
                    $this->assertNotEmpty($block['items']);

                    foreach ($block['items'] as $item) {
                        $this->assertNotEmpty($item['prompt']);
                        $this->assertNotEmpty($item['explanation']);
                        if (in_array($kind, ['classifier', 'scenario'], true)) {
                            $this->assertGreaterThanOrEqual(2, count($item['options'] ?? []));
                            $this->assertContains(
                                $item['answer'] ?? '',
                                $item['options'] ?? [],
                                "Activity answer must strictly match one of its options in lesson {$lesson['code']}."
                            );
                        }
                    }
                }
            }
        }

        $this->assertSame(6, $activityCounts['classifier']);
        $this->assertSame(4, $activityCounts['scenario']);
        $this->assertSame(7, $activityCounts['checklist']);
        $this->assertSame(17, array_sum($activityCounts));
    }

    public function testAssessmentsContainEightGradedQuizzesAndThirtyEightValidMcqs(): void
    {
        $knowledgeChecks = 0;
        $finalExams = 0;
        $totalMcqs = 0;

        foreach ($this->course['modules'] as $mod) {
            foreach ($mod['lessons'] as $lesson) {
                if (empty($lesson['assessment'])) {
                    continue;
                }
                $assess = $lesson['assessment'];
                $this->assertSame(70, (int)$assess['passing_score']);
                $this->assertNotEmpty($assess['title']);

                $questions = $assess['questions'] ?? [];
                if ($assess['type'] === 'knowledge_check') {
                    $knowledgeChecks++;
                    $this->assertCount(4, $questions, "Knowledge check in {$lesson['code']} must have 4 MCQs.");
                } elseif ($assess['type'] === 'final_exam') {
                    $finalExams++;
                    $this->assertCount(10, $questions, "Final exam in {$lesson['code']} must have 10 MCQs.");
                } else {
                    $this->fail("Unexpected assessment type: {$assess['type']}");
                }

                foreach ($questions as $q) {
                    $totalMcqs++;
                    $this->assertNotEmpty($q['question']);
                    $this->assertGreaterThanOrEqual(2, count($q['options']));
                    $this->assertArrayHasKey($q['correct_index'], $q['options']);
                    $this->assertNotEmpty($q['explanation']);
                }
            }
        }

        $this->assertSame(7, $knowledgeChecks);
        $this->assertSame(1, $finalExams);
        $this->assertSame(38, $totalMcqs);
    }

    public function testGlossaryAndCuratedResourcesAreCompleteAndSafe(): void
    {
        $glossary = $this->course['glossary'];
        $this->assertCount(24, $glossary);

        $categories = [];
        $terms = [];
        foreach ($glossary as $entry) {
            $this->assertNotEmpty($entry['category']);
            $this->assertNotEmpty($entry['term']);
            $this->assertNotEmpty($entry['definition']);
            $categories[$entry['category']] = true;
            $terms[] = $entry['term'];
        }
        $this->assertCount(6, $categories);
        $this->assertCount(24, array_unique($terms));

        $resources = $this->course['resources'];
        $this->assertCount(15, $resources);

        $urls = [];
        foreach ($resources as $res) {
            $this->assertNotEmpty($res['title']);
            $this->assertNotEmpty($res['description']);
            $safeUrl = Security::sanitizeExternalUrl($res['url']);
            $this->assertNotNull($safeUrl, "Invalid resource URL: {$res['url']}");
            $this->assertStringStartsWith('https://', $safeUrl);
            $this->assertNotSame('https://developer.mozilla.org/en-US/docs/Learn', $safeUrl);
            $urls[] = $safeUrl;
        }
        $this->assertCount(count($resources), array_unique($urls), 'Curated resource URLs must be unique.');
    }

    public function testAllLessonBlocksPassSanitizationAndRenderSafelyWithoutDrops(): void
    {
        foreach ($this->course['modules'] as $mod) {
            foreach ($mod['lessons'] as $lesson) {
                $rawBlocks = $lesson['blocks'] ?? [];
                $this->assertNotEmpty($rawBlocks, "Lesson {$lesson['code']} must define content blocks.");

                $sanitized = ContentRenderer::sanitizeBlocks($rawBlocks);
                $this->assertCount(
                    count($rawBlocks),
                    $sanitized,
                    "ContentRenderer::sanitizeBlocks dropped one or more blocks in lesson {$lesson['code']}."
                );

                $html = ContentRenderer::renderHtml($sanitized);
                $this->assertNotSame('', trim($html), "Rendered HTML empty for lesson {$lesson['code']}.");
                $this->assertStringNotContainsString('<script', strtolower($html));
                $this->assertStringNotContainsString('javascript:', strtolower($html));

                // Verify every code sandbox block preserves exact raw source code for Copy button
                foreach ($sanitized as $blk) {
                    if (($blk['type'] ?? '') === 'code') {
                        $codeHtml = ContentRenderer::renderHtml([$blk]);
                        $this->assertStringContainsString('data-copy-code', $codeHtml);
                        $this->assertSame(1, preg_match('/<pre class="lms-code-pre"><code class="language-[^"]+">([\s\S]*?)<\/code><\/pre>/', $codeHtml, $cm));
                        $decoded = html_entity_decode(strip_tags($cm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        $this->assertSame($blk['code'], $decoded, "Code block round-trip mismatch in lesson {$lesson['code']}.");
                    }
                }
            }
        }
    }

    public function testKeyToolAndDocumentationReferencesRenderAsClickableHttpsLinks(): void
    {
        $allRenderedHtml = '';
        foreach ($this->course['modules'] as $mod) {
            foreach ($mod['lessons'] as $lesson) {
                $allRenderedHtml .= ContentRenderer::renderHtml($lesson['blocks'] ?? []);
            }
        }

        $expectedLinks = [
            'https://code.visualstudio.com/',
            'https://git-scm.com/downloads/win',
            'https://github.com/',
            'https://validator.w3.org/',
            'https://jigsaw.w3.org/css-validator/',
            'https://webaim.org/resources/contrastchecker/',
            'https://docs.github.com/en/pages',
            'https://developer.chrome.com/docs/devtools',
        ];

        foreach ($expectedLinks as $url) {
            $this->assertStringContainsString(
                'href="' . $url . '" target="_blank" rel="noopener noreferrer"',
                $allRenderedHtml,
                "Expected clickable HTTPS link for {$url} inside rendered Web Development lessons."
            );
        }
    }
}
