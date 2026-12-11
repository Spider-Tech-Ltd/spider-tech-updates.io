<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use ContentRenderer;

class ContentRendererSecurityTest extends TestCase
{
    public function testEscapesHtmlAndScriptTagsInParagraphsAndHeadings(): void
    {
        $blocks = [
            ['type' => 'heading', 'level' => 3, 'text' => '<script>alert("xss")</script>Overview'],
            ['type' => 'paragraph', 'text' => 'Hello <img src=x onerror=alert(1)> learner'],
            ['type' => 'callout', 'variant' => 'tip', 'title' => '<b>Tip</b>', 'text' => '<svg onload=alert(2)>'],
        ];

        $html = ContentRenderer::renderHtml($blocks);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('<svg onload=', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
    }

    public function testRejectsJavascriptAndDataUrlsInLinksAndImages(): void
    {
        $sanitized = ContentRenderer::sanitizeBlocks([
            ['type' => 'external_link', 'label' => 'Evil', 'url' => 'javascript:alert(1)'],
            ['type' => 'external_link', 'label' => 'Safe', 'url' => 'https://owasp.org/'],
            ['type' => 'image', 'src' => 'data:text/html,<script>alert(1)</script>', 'alt' => 'Bad'],
            ['type' => 'image', 'src' => 'images/pictures/../../etc/passwd', 'alt' => 'Traversal'],
            ['type' => 'image', 'src' => 'images/pictures/diagram.png', 'alt' => 'Good'],
        ]);

        $this->assertCount(2, $sanitized);
        $this->assertSame('https://owasp.org/', $sanitized[0]['url']);
        $this->assertSame('images/pictures/diagram.png', $sanitized[1]['src']);
    }

    public function testNormalizesSafeVideoEmbedsAndRejectsUntrustedHosts(): void
    {
        $yt = ContentRenderer::normalizeSafeVideoEmbed('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0', $yt);

        $vimeo = ContentRenderer::normalizeSafeVideoEmbed('https://vimeo.com/123456789');
        $this->assertSame('https://player.vimeo.com/video/123456789', $vimeo);

        $evil = ContentRenderer::normalizeSafeVideoEmbed('https://evil.example/embed/payload');
        $this->assertNull($evil);
    }

    public function testEscapesActivityBlockAttributesAndPrompts(): void
    {
        $html = ContentRenderer::renderHtml([
            [
                'type'          => 'activity',
                'activity_kind' => 'classifier',
                'title'         => 'Lab "><script>x()</script>',
                'instructions'  => 'Pick one',
                'items'         => [
                    [
                        'prompt'      => 'Test <script>1</script>',
                        'options'     => ['A', 'B" onclick="alert(1)'],
                        'answer'      => 'A',
                        'explanation' => 'Safe <b>explanation</b>',
                    ],
                ],
            ],
        ]);

        $this->assertStringNotContainsString('<script>x()</script>', $html);
        $this->assertStringNotContainsString('onclick="alert(1)"', $html);
        $this->assertStringContainsString('data-correct-answer="A"', $html);
    }

    public function testInlineLinksRenderSafeHttpsAndBlockXssAndFalsePositives(): void
    {
        $blocks = [
            [
                'type' => 'paragraph',
                'text' => 'Install VS Code from [code.visualstudio.com](https://code.visualstudio.com/) or visit https://validator.w3.org/.',
            ],
            [
                'type' => 'paragraph',
                'text' => 'Blocked: [click](javascript:alert(1)) and [evil](data:text/html,<script>alert(1)</script>) and [<script>x</script>](https://example.com/).',
            ],
            [
                'type' => 'paragraph',
                'text' => 'Non-links: index.html, style.css, app.js, README.md, console.log, document.querySelector, event.target, response.ok, http://login-verify.company-secure-portal.com/reset, and https://<user>.github.io/<repo>/.',
            ],
        ];

        $html = ContentRenderer::renderHtml($blocks);

        // Safe explicit Markdown link + bare https:// link (with trailing period stripped)
        $this->assertStringContainsString(
            '<a class="lms-inline-link" href="https://code.visualstudio.com/" target="_blank" rel="noopener noreferrer">code.visualstudio.com</a>',
            $html
        );
        $this->assertStringContainsString(
            '<a class="lms-inline-link" href="https://validator.w3.org/" target="_blank" rel="noopener noreferrer">https://validator.w3.org/</a>.',
            $html
        );

        // Disallowed schemes & XSS payloads strictly blocked/escaped
        $this->assertStringNotContainsString('href="javascript:', strtolower($html));
        $this->assertStringNotContainsString('href="data:', strtolower($html));
        $this->assertStringNotContainsString('<script>', strtolower($html));
        $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $html);

        // No false positives on filenames, JS expressions, bare http:// phishing URLs, or template placeholders
        foreach (['index.html', 'style.css', 'app.js', 'README.md', 'console.log', 'document.querySelector', 'event.target', 'response.ok', 'http://login-verify.company-secure-portal.com/reset'] as $nonLink) {
            $this->assertStringNotContainsString('href="' . $nonLink, $html);
        }
        $this->assertStringNotContainsString('href="https://<user>', $html);
    }

    public function testCodeSandboxHighlightsSafelyWithCopyButtonAndExactRawCodeFidelity(): void
    {
        $samples = [
            'html'       => "<!DOCTYPE html>\n<html lang=\"en\">\n<body>\n  <script>alert('xss')</script>\n  <a href=\"https://example.com\" target=\"_blank\">Link</a>\n</body>\n</html>",
            'css'        => "/* Theme */\n:root {\n  --brand-primary: #f48221;\n}\n.btn:hover {\n  color: #110f0d;\n  padding: 12px 16px;\n}",
            'javascript' => "// Greet\nconst msg = `Hello <script>1</script>`;\nfunction run(x) {\n  return x === 42;\n}",
            'bash'       => "# Commit\ngit add index.html\ngit commit -m \"Initial commit\" --quiet",
            'sql'        => "SELECT id, name FROM courses WHERE price >= 0 ORDER BY id DESC;",
            'python'     => "# Summary\ndef total(items):\n    return len(items)",
            'json'       => "{\"course\": \"Web Dev\", \"weeks\": 8, \"free\": true}",
            'php'        => "<?php\n\$name = 'Spider';\necho htmlspecialchars(\$name, ENT_QUOTES, 'UTF-8');",
        ];

        foreach ($samples as $lang => $rawCode) {
            $html = ContentRenderer::renderHtml([
                ['type' => 'code', 'language' => $lang, 'code' => $rawCode],
            ]);

            $this->assertStringContainsString('lms-code-sandbox', $html);
            $this->assertStringContainsString('data-copy-code', $html);
            $this->assertStringContainsString('lms-tok-', $html, "Expected syntax highlight tokens for {$lang}.");
            $this->assertStringNotContainsString('<script>', strtolower($html), "Raw <script> leaked in {$lang} code block.");

            // Verify exact lossless raw source code fidelity for clipboard copy (`codeElement.textContent`)
            $this->assertSame(1, preg_match('/<pre class="lms-code-pre"><code class="language-[^"]+">([\s\S]*?)<\/code><\/pre>/', $html, $m));
            $decodedPlain = html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $this->assertSame($rawCode, $decodedPlain, "Code sandbox mutated raw code for {$lang}.");
        }
    }

    public function testInteractiveLabRendersCompactSingleQuestionStepperWithEscapedAttributes(): void
    {
        $html = ContentRenderer::renderHtml([
            [
                'type'          => 'activity',
                'activity_kind' => 'scenario',
                'title'         => 'HTTP Debug "Lab" <img src=x onerror=alert(1)>',
                'instructions'  => 'Choose the safest fix for `fetch()` calls.',
                'items'         => [
                    [
                        'prompt'      => 'Question 1 <script>evil()</script>',
                        'options'     => ['Safe Option', 'Bad" onmouseover="alert(1)'],
                        'answer'      => 'Safe Option',
                        'explanation' => 'Always escape <svg onload=alert(2)> output.',
                    ],
                    [
                        'prompt'      => 'Question 2',
                        'options'     => ['Yes', 'No'],
                        'answer'      => 'Yes',
                        'explanation' => 'Second explanation.',
                    ],
                    [
                        'prompt'      => 'Question 3',
                        'options'     => ['Alpha', 'Beta'],
                        'answer'      => 'Beta',
                        'explanation' => 'Third explanation.',
                    ],
                ],
            ],
            [
                'type'          => 'activity',
                'activity_kind' => 'checklist',
                'title'         => 'Deploy Checklist',
                'instructions'  => 'Verify before shipping.',
                'items'         => [
                    ['prompt' => 'Run tests', 'explanation' => 'Ensure PHPUnit passes.'],
                ],
            ],
        ]);

        // Stepper wrapper, counter, progress bar, summary, and footer controls
        $this->assertStringContainsString('lesson-activity-card lesson-activity-card--stepper', $html);
        $this->assertStringContainsString('data-total-steps="3"', $html);
        $this->assertStringContainsString('<span class="activity-step-counter" aria-live="polite">1 / 3</span>', $html);
        $this->assertStringContainsString('class="activity-progress-track"', $html);
        $this->assertStringContainsString('class="activity-progress-fill"', $html);
        $this->assertStringContainsString('class="activity-items activity-stage"', $html);

        // Only first question is initially active; subsequent questions are hidden
        $this->assertStringContainsString('<div class="activity-question-row is-active" data-step-index="0" data-correct-answer="Safe Option">', $html);
        $this->assertStringContainsString('<div class="activity-question-row" data-step-index="1" data-correct-answer="Yes" hidden>', $html);
        $this->assertStringContainsString('<div class="activity-question-row" data-step-index="2" data-correct-answer="Beta" hidden>', $html);

        // Summary panel & footer controls
        $this->assertStringContainsString('<div class="activity-summary" hidden aria-live="polite">', $html);
        $this->assertStringContainsString('activity-review-btn', $html);
        $this->assertStringContainsString('activity-retry-btn', $html);
        $this->assertStringContainsString('data-step-target="0" aria-label="Go to question 1" aria-current="step"', $html);
        $this->assertStringContainsString('data-step-target="2" aria-label="Go to question 3"', $html);
        $this->assertStringContainsString('activity-prev-btn" disabled', $html);
        $this->assertStringContainsString('activity-next-btn"', $html);

        // Strict XSS escaping on attributes and text
        $this->assertStringNotContainsString('<script>evil()</script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('onmouseover="alert(1)"', $html);
        $this->assertStringNotContainsString('<svg onload=', $html);

        // Checklist remains non-stepper
        $this->assertStringContainsString('<div class="lesson-activity-card" data-activity-index="2" data-activity-kind="checklist">', $html);
        $this->assertStringContainsString('class="activity-checklist"', $html);
    }
}
