<?php

/**
 * Safe Structured Lesson Content Renderer.
 * Converts structured JSON content blocks into strictly escaped HTML.
 * Never executes or renders arbitrary admin-submitted HTML or JavaScript.
 */
class ContentRenderer
{
    /**
     * Parse raw JSON string or array into validated content block structures.
     *
     * @param string|array<int, array<string, mixed>>|null $raw
     * @return array<int, array<string, mixed>>
     */
    public static function decodeBlocks(string|array|null $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Validate and normalize an array of blocks before persistence.
     *
     * @param array<int, mixed> $blocks
     * @return array<int, array<string, mixed>>
     */
    public static function sanitizeBlocks(array $blocks): array
    {
        $allowedTypes = [
            'heading', 'paragraph', 'callout', 'list', 'table',
            'code', 'image', 'video', 'activity', 'external_link'
        ];
        $sanitized = [];

        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $type = strtolower(trim((string)($block['type'] ?? 'paragraph')));
            if (!in_array($type, $allowedTypes, true)) {
                continue;
            }

            switch ($type) {
                case 'heading':
                    $level = (int)($block['level'] ?? 3);
                    if ($level < 2 || $level > 4) {
                        $level = 3;
                    }
                    $text = trim((string)($block['text'] ?? ''));
                    if ($text !== '') {
                        $sanitized[] = ['type' => 'heading', 'level' => $level, 'text' => $text];
                    }
                    break;

                case 'paragraph':
                    $text = trim((string)($block['text'] ?? ''));
                    if ($text !== '') {
                        $sanitized[] = ['type' => 'paragraph', 'text' => $text];
                    }
                    break;

                case 'callout':
                    $variant = in_array($block['variant'] ?? '', ['info', 'tip', 'warning', 'key_takeaway'], true)
                        ? (string)$block['variant']
                        : 'info';
                    $title = trim((string)($block['title'] ?? ''));
                    $text = trim((string)($block['text'] ?? ''));
                    if ($title !== '' || $text !== '') {
                        $sanitized[] = [
                            'type'    => 'callout',
                            'variant' => $variant,
                            'title'   => $title,
                            'text'    => $text,
                        ];
                    }
                    break;

                case 'list':
                    $style = ($block['style'] ?? 'unordered') === 'ordered' ? 'ordered' : 'unordered';
                    $items = [];
                    if (isset($block['items']) && is_array($block['items'])) {
                        foreach ($block['items'] as $item) {
                            if (is_array($item)) {
                                $label = trim((string)($item['label'] ?? ''));
                                $detail = trim((string)($item['detail'] ?? ''));
                                if ($label !== '' || $detail !== '') {
                                    $items[] = ['label' => $label, 'detail' => $detail];
                                }
                            } else {
                                $line = trim((string)$item);
                                if ($line !== '') {
                                    $items[] = $line;
                                }
                            }
                        }
                    }
                    if (!empty($items)) {
                        $sanitized[] = ['type' => 'list', 'style' => $style, 'items' => $items];
                    }
                    break;

                case 'table':
                    $headers = [];
                    if (isset($block['headers']) && is_array($block['headers'])) {
                        foreach ($block['headers'] as $h) {
                            $headers[] = trim((string)$h);
                        }
                    }
                    $rows = [];
                    if (isset($block['rows']) && is_array($block['rows'])) {
                        foreach ($block['rows'] as $row) {
                            if (is_array($row)) {
                                $rows[] = array_map(static fn($cell) => trim((string)$cell), $row);
                            }
                        }
                    }
                    if (!empty($headers) || !empty($rows)) {
                        $sanitized[] = ['type' => 'table', 'headers' => $headers, 'rows' => $rows];
                    }
                    break;

                case 'code':
                    $language = preg_replace('/[^a-zA-Z0-9_\-+#]/', '', (string)($block['language'] ?? 'text')) ?? 'text';
                    $code = (string)($block['code'] ?? '');
                    if (trim($code) !== '') {
                        $sanitized[] = ['type' => 'code', 'language' => $language, 'code' => $code];
                    }
                    break;

                case 'image':
                    $src = trim((string)($block['src'] ?? ''));
                    if ($src !== '' && self::isSafeImageSrc($src)) {
                        $sanitized[] = [
                            'type'    => 'image',
                            'src'     => $src,
                            'alt'     => trim((string)($block['alt'] ?? 'Lesson diagram')),
                            'caption' => trim((string)($block['caption'] ?? '')),
                        ];
                    }
                    break;

                case 'video':
                    $embedUrl = self::normalizeSafeVideoEmbed((string)($block['url'] ?? ''));
                    if ($embedUrl !== null) {
                        $sanitized[] = [
                            'type'  => 'video',
                            'url'   => $embedUrl,
                            'title' => trim((string)($block['title'] ?? 'Lesson Video')),
                        ];
                    }
                    break;

                case 'external_link':
                    $safeUrl = Security::sanitizeExternalUrl((string)($block['url'] ?? ''));
                    $label = trim((string)($block['label'] ?? 'External Resource'));
                    if ($safeUrl !== null) {
                        $sanitized[] = [
                            'type'        => 'external_link',
                            'label'       => $label,
                            'url'         => $safeUrl,
                            'description' => trim((string)($block['description'] ?? '')),
                        ];
                    }
                    break;

                case 'activity':
                    $activityKind = in_array($block['activity_kind'] ?? '', ['classifier', 'checklist', 'scenario', 'reflection'], true)
                        ? (string)$block['activity_kind']
                        : 'classifier';
                    $cleanItems = [];
                    if (isset($block['items']) && is_array($block['items'])) {
                        foreach ($block['items'] as $it) {
                            if (!is_array($it)) {
                                continue;
                            }
                            $cleanItems[] = [
                                'prompt'      => trim((string)($it['prompt'] ?? '')),
                                'options'     => isset($it['options']) && is_array($it['options'])
                                    ? array_values(array_map('strval', $it['options']))
                                    : [],
                                'answer'      => trim((string)($it['answer'] ?? '')),
                                'explanation' => trim((string)($it['explanation'] ?? '')),
                            ];
                        }
                    }
                    $sanitized[] = [
                        'type'          => 'activity',
                        'activity_kind' => $activityKind,
                        'title'         => trim((string)($block['title'] ?? 'Interactive Activity')),
                        'instructions'  => trim((string)($block['instructions'] ?? '')),
                        'items'         => $cleanItems,
                    ];
                    break;
            }
        }

        return $sanitized;
    }

    /**
     * Render structured blocks to strictly escaped HTML.
     *
     * @param string|array<int, array<string, mixed>>|null $blocksRaw
     */
    public static function renderHtml(string|array|null $blocksRaw): string
    {
        $blocks = self::decodeBlocks($blocksRaw);
        if (empty($blocks)) {
            return '';
        }

        $html = [];
        $activityIndex = 0;

        foreach ($blocks as $block) {
            if (!is_array($block) || empty($block['type'])) {
                continue;
            }
            $type = (string)$block['type'];

            switch ($type) {
                case 'heading':
                    $level = max(2, min(4, (int)($block['level'] ?? 3)));
                    $text = self::esc((string)($block['text'] ?? ''));
                    $html[] = "<h{$level} class=\"lesson-block-heading\">{$text}</h{$level}>";
                    break;

                case 'paragraph':
                    $text = nl2br(self::esc((string)($block['text'] ?? '')));
                    $html[] = "<p class=\"lesson-block-paragraph\">{$text}</p>";
                    break;

                case 'callout':
                    $variant = in_array($block['variant'] ?? '', ['info', 'tip', 'warning', 'key_takeaway'], true)
                        ? (string)$block['variant']
                        : 'info';
                    $iconMap = [
                        'info'         => 'info',
                        'tip'          => 'lightbulb',
                        'warning'      => 'warning',
                        'key_takeaway' => 'verified',
                    ];
                    $icon = $iconMap[$variant] ?? 'info';
                    $title = self::esc((string)($block['title'] ?? ''));
                    $body = nl2br(self::esc((string)($block['text'] ?? '')));
                    $titleHtml = $title !== '' ? "<div class=\"callout-title\">{$title}</div>" : '';
                    $html[] = "<div class=\"lesson-callout callout-{$variant}\">"
                        . "<span class=\"material-symbols-outlined callout-icon\" aria-hidden=\"true\">{$icon}</span>"
                        . "<div class=\"callout-body\">{$titleHtml}<div class=\"callout-text\">{$body}</div></div>"
                        . "</div>";
                    break;

                case 'list':
                    $tag = (($block['style'] ?? 'unordered') === 'ordered') ? 'ol' : 'ul';
                    $itemsHtml = [];
                    foreach ((array)($block['items'] ?? []) as $item) {
                        if (is_array($item)) {
                            $lbl = self::esc((string)($item['label'] ?? ''));
                            $det = self::esc((string)($item['detail'] ?? ''));
                            $itemsHtml[] = "<li>" . ($lbl !== '' ? "<strong>{$lbl}:</strong> " : '') . "{$det}</li>";
                        } else {
                            $itemsHtml[] = '<li>' . self::esc((string)$item) . '</li>';
                        }
                    }
                    if (!empty($itemsHtml)) {
                        $html[] = "<{$tag} class=\"lesson-block-list\">" . implode('', $itemsHtml) . "</{$tag}>";
                    }
                    break;

                case 'table':
                    $headers = (array)($block['headers'] ?? []);
                    $rows = (array)($block['rows'] ?? []);
                    $thead = '';
                    if (!empty($headers)) {
                        $ths = array_map(static fn($h) => '<th>' . self::esc((string)$h) . '</th>', $headers);
                        $thead = '<thead><tr>' . implode('', $ths) . '</tr></thead>';
                    }
                    $tbodyRows = [];
                    foreach ($rows as $r) {
                        if (!is_array($r)) {
                            continue;
                        }
                        $tds = array_map(static fn($c) => '<td>' . self::esc((string)$c) . '</td>', $r);
                        $tbodyRows[] = '<tr>' . implode('', $tds) . '</tr>';
                    }
                    $html[] = '<div class="lesson-table-wrap"><table class="lesson-block-table">'
                        . $thead . '<tbody>' . implode('', $tbodyRows) . '</tbody></table></div>';
                    break;

                case 'code':
                    $lang = self::esc((string)($block['language'] ?? 'text'));
                    $code = self::esc((string)($block['code'] ?? ''));
                    $html[] = "<div class=\"lesson-code-block\"><div class=\"code-lang-bar\">{$lang}</div><pre><code>{$code}</code></pre></div>";
                    break;

                case 'image':
                    $src = trim((string)($block['src'] ?? ''));
                    if ($src !== '' && self::isSafeImageSrc($src)) {
                        $resolved = function_exists('resolvePath') ? resolvePath($src) : $src;
                        $alt = self::esc((string)($block['alt'] ?? 'Lesson illustration'));
                        $cap = self::esc((string)($block['caption'] ?? ''));
                        $capHtml = $cap !== '' ? "<figcaption>{$cap}</figcaption>" : '';
                        $html[] = '<figure class="lesson-figure"><img src="' . self::esc($resolved) . '" alt="' . $alt . '" loading="lazy">' . $capHtml . '</figure>';
                    }
                    break;

                case 'video':
                    $embedUrl = self::normalizeSafeVideoEmbed((string)($block['url'] ?? ''));
                    if ($embedUrl !== null) {
                        $title = self::esc((string)($block['title'] ?? 'Lesson Video'));
                        $html[] = '<div class="lesson-video-wrap"><iframe src="' . self::esc($embedUrl) . '" title="' . $title . '" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>';
                    }
                    break;

                case 'external_link':
                    $safeUrl = Security::sanitizeExternalUrl((string)($block['url'] ?? ''));
                    if ($safeUrl !== null) {
                        $label = self::esc((string)($block['label'] ?? $safeUrl));
                        $desc = self::esc((string)($block['description'] ?? ''));
                        $descHtml = $desc !== '' ? "<span class=\"ext-link-desc\">{$desc}</span>" : '';
                        $html[] = '<a href="' . self::esc($safeUrl) . '" target="_blank" rel="noopener noreferrer" class="lesson-external-link">'
                            . '<span class="material-symbols-outlined" aria-hidden="true">open_in_new</span>'
                            . '<span class="ext-link-body"><strong>' . $label . '</strong>' . $descHtml . '</span></a>';
                    }
                    break;

                case 'activity':
                    $activityIndex++;
                    $html[] = self::renderActivityBlock($block, $activityIndex);
                    break;
            }
        }

        return implode("\n", $html);
    }

    /**
     * Render an interactive learning activity block using safe data attributes + Alpine.js.
     *
     * @param array<string, mixed> $block
     */
    private static function renderActivityBlock(array $block, int $index): string
    {
        $title = self::esc((string)($block['title'] ?? 'Interactive Practice'));
        $instructions = self::esc((string)($block['instructions'] ?? ''));
        $kind = (string)($block['activity_kind'] ?? 'classifier');
        $items = isset($block['items']) && is_array($block['items']) ? $block['items'] : [];

        $out = "<div class=\"lesson-activity-card\" data-activity-index=\"{$index}\" data-activity-kind=\"" . self::esc($kind) . "\">";
        $out .= "<div class=\"activity-header\">"
            . "<span class=\"activity-badge\"><span class=\"material-symbols-outlined\" aria-hidden=\"true\">science</span> Interactive Lab</span>"
            . "<h4>{$title}</h4>"
            . ($instructions !== '' ? "<p>{$instructions}</p>" : '')
            . "</div>";

        if ($kind === 'checklist') {
            $out .= '<div class="activity-checklist">';
            foreach ($items as $idx => $item) {
                $prompt = self::esc((string)($item['prompt'] ?? ''));
                $expl = self::esc((string)($item['explanation'] ?? ''));
                $id = "act_{$index}_chk_{$idx}";
                $out .= "<label class=\"activity-check-item\" for=\"{$id}\">"
                    . "<input type=\"checkbox\" id=\"{$id}\" class=\"activity-check-input\">"
                    . "<span><strong>{$prompt}</strong>" . ($expl !== '' ? "<small>{$expl}</small>" : '') . "</span>"
                    . "</label>";
            }
            $out .= '</div>';
        } else {
            $out .= '<div class="activity-items">';
            foreach ($items as $idx => $item) {
                $prompt = self::esc((string)($item['prompt'] ?? ''));
                $answer = self::esc((string)($item['answer'] ?? ''));
                $expl = self::esc((string)($item['explanation'] ?? ''));
                $options = isset($item['options']) && is_array($item['options']) ? $item['options'] : [];

                $out .= "<div class=\"activity-question-row\" data-correct-answer=\"{$answer}\">";
                $out .= "<div class=\"activity-prompt\"><span class=\"activity-num\">" . ($idx + 1) . "</span><span>{$prompt}</span></div>";
                if (!empty($options)) {
                    $out .= '<div class="activity-options">';
                    foreach ($options as $opt) {
                        $optEsc = self::esc((string)$opt);
                        $out .= "<button type=\"button\" class=\"activity-option-btn\" data-option=\"{$optEsc}\">{$optEsc}</button>";
                    }
                    $out .= '</div>';
                }
                $out .= "<div class=\"activity-feedback\" hidden data-explanation=\"{$expl}\"></div>";
                $out .= '</div>';
            }
            $out .= '</div>';
        }

        $out .= '</div>';
        return $out;
    }

    /**
     * Allow only local relative image paths or safe http(s) URLs.
     */
    public static function isSafeImageSrc(string $src): bool
    {
        if (preg_match('#^(images/|img/|uploads/|assets/)[a-zA-Z0-9/_\.\-]+$#', $src)) {
            return !str_contains($src, '..');
        }
        return Security::sanitizeExternalUrl($src) !== null;
    }

    /**
     * Convert YouTube / Vimeo URLs into strict embed URLs; reject all other hosts/schemes.
     */
    public static function normalizeSafeVideoEmbed(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([a-zA-Z0-9_-]{11})%i', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0';
        }
        if (preg_match('%vimeo\.com/(?:video/)?([0-9]{6,12})%i', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1];
        }
        return null;
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
