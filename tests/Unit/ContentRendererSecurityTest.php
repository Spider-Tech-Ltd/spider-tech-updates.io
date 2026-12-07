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
}
