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
                    $text = self::formatInlineText((string)($block['text'] ?? ''), true);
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
                    $body = self::formatInlineText((string)($block['text'] ?? ''), true);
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
                            $det = self::formatInlineText((string)($item['detail'] ?? ''));
                            $itemsHtml[] = "<li>" . ($lbl !== '' ? "<strong>{$lbl}:</strong> " : '') . "{$det}</li>";
                        } else {
                            $itemsHtml[] = '<li>' . self::formatInlineText((string)$item) . '</li>';
                        }
                    }
                    if (!empty($itemsHtml)) {
                        $html[] = "<{$tag} class=\"lesson-block-list\">" . implode('', $itemsHtml) . "</{$tag}>";
                    }
                    break;

                case 'table':
                    $headers = array_values((array)($block['headers'] ?? []));
                    $rows = (array)($block['rows'] ?? []);
                    $hasHeaders = !empty($headers);
                    $thead = '';
                    if ($hasHeaders) {
                        $ths = array_map(static fn($h) => '<th>' . self::esc((string)$h) . '</th>', $headers);
                        $thead = '<thead><tr>' . implode('', $ths) . '</tr></thead>';
                    }
                    $tbodyRows = [];
                    foreach ($rows as $r) {
                        if (!is_array($r)) {
                            continue;
                        }
                        $tds = [];
                        foreach (array_values($r) as $colIdx => $cell) {
                            $labelAttr = ($hasHeaders && array_key_exists($colIdx, $headers) && trim((string)$headers[$colIdx]) !== '')
                                ? ' data-label="' . self::esc((string)$headers[$colIdx]) . '"'
                                : '';
                            $tds[] = '<td' . $labelAttr . '>' . self::formatInlineText((string)$cell) . '</td>';
                        }
                        $tbodyRows[] = '<tr>' . implode('', $tds) . '</tr>';
                    }
                    $wrapClass = $hasHeaders ? 'lesson-table-wrap lesson-table-wrap--labeled' : 'lesson-table-wrap';
                    $tableClass = $hasHeaders ? 'lesson-block-table lesson-block-table--labeled' : 'lesson-block-table';
                    $html[] = '<div class="' . $wrapClass . '"><table class="' . $tableClass . '">'
                        . $thead . '<tbody>' . implode('', $tbodyRows) . '</tbody></table></div>';
                    break;

                case 'code':
                    $html[] = self::renderCodeSandbox($block);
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
     * Render an interactive learning activity block using safe data attributes.
     *
     * @param array<string, mixed> $block
     */
    private static function renderActivityBlock(array $block, int $index): string
    {
        $title = self::esc((string)($block['title'] ?? 'Interactive Practice'));
        $instructions = self::formatInlineText((string)($block['instructions'] ?? ''));
        $kind = (string)($block['activity_kind'] ?? 'classifier');
        $items = isset($block['items']) && is_array($block['items']) ? array_values($block['items']) : [];
        $totalSteps = count($items);
        $isStepper = ($kind !== 'checklist' && $totalSteps > 0);

        $cardClasses = $isStepper ? 'lesson-activity-card lesson-activity-card--stepper' : 'lesson-activity-card';
        $totalStepsAttr = $isStepper ? ' data-total-steps="' . $totalSteps . '"' : '';

        $out = "<div class=\"{$cardClasses}\" data-activity-index=\"{$index}\" data-activity-kind=\"" . self::esc($kind) . "\"{$totalStepsAttr}>";

        if ($isStepper) {
            $out .= '<div class="activity-header">'
                . '<div class="activity-header-top">'
                . '<span class="activity-badge"><span class="material-symbols-outlined" aria-hidden="true">science</span> Interactive Lab</span>'
                . '<span class="activity-step-counter" aria-live="polite">1 / ' . $totalSteps . '</span>'
                . '</div>'
                . "<h4>{$title}</h4>"
                . ($instructions !== '' ? "<p>{$instructions}</p>" : '')
                . '</div>';
            $out .= '<div class="activity-progress-track" role="progressbar" aria-label="' . self::esc('Interactive lab progress') . '" aria-valuemin="0" aria-valuemax="' . $totalSteps . '" aria-valuenow="0">'
                . '<div class="activity-progress-fill" style="width:0%;"></div>'
                . '</div>';
        } else {
            $out .= "<div class=\"activity-header\">"
                . "<span class=\"activity-badge\"><span class=\"material-symbols-outlined\" aria-hidden=\"true\">science</span> Interactive Lab</span>"
                . "<h4>{$title}</h4>"
                . ($instructions !== '' ? "<p>{$instructions}</p>" : '')
                . "</div>";
        }

        if ($kind === 'checklist') {
            $out .= '<div class="activity-checklist">';
            foreach ($items as $idx => $item) {
                $prompt = self::formatInlineText((string)($item['prompt'] ?? ''));
                $expl = self::formatInlineText((string)($item['explanation'] ?? ''));
                $id = "act_{$index}_chk_{$idx}";
                $out .= "<label class=\"activity-check-item\" for=\"{$id}\">"
                    . "<input type=\"checkbox\" id=\"{$id}\" class=\"activity-check-input\">"
                    . "<span><strong>{$prompt}</strong>" . ($expl !== '' ? "<small>{$expl}</small>" : '') . "</span>"
                    . "</label>";
            }
            $out .= '</div>';
        } elseif ($isStepper) {
            $out .= '<div class="activity-items activity-stage">';
            foreach ($items as $idx => $item) {
                $prompt = self::formatInlineText((string)($item['prompt'] ?? ''));
                $answer = self::esc((string)($item['answer'] ?? ''));
                $expl = self::esc((string)($item['explanation'] ?? ''));
                $options = isset($item['options']) && is_array($item['options']) ? $item['options'] : [];
                $rowClass = ($idx === 0) ? 'activity-question-row is-active' : 'activity-question-row';
                $hiddenAttr = ($idx === 0) ? '' : ' hidden';

                $out .= "<div class=\"{$rowClass}\" data-step-index=\"{$idx}\" data-correct-answer=\"{$answer}\"{$hiddenAttr}>";
                $out .= "<div class=\"activity-prompt\"><span class=\"activity-num\">" . ($idx + 1) . "</span><span>{$prompt}</span></div>";
                if (!empty($options)) {
                    $out .= '<div class="activity-options">';
                    foreach ($options as $opt) {
                        $optEsc = self::esc((string)$opt);
                        $out .= "<button type=\"button\" class=\"activity-option-btn\" data-option=\"{$optEsc}\">{$optEsc}</button>";
                    }
                    $out .= '</div>';
                }
                $out .= "<div class=\"activity-feedback\" hidden aria-live=\"polite\" data-explanation=\"{$expl}\"></div>";
                $out .= '</div>';
            }
            $out .= '</div>';

            $out .= '<div class="activity-summary" hidden aria-live="polite">'
                . '<div class="activity-summary-main">'
                . '<span class="activity-summary-icon" aria-hidden="true"><span class="material-symbols-outlined">emoji_events</span></span>'
                . '<div class="activity-summary-copy">'
                . '<div class="activity-summary-title">Lab Complete!</div>'
                . '<div class="activity-summary-score">0 of ' . $totalSteps . ' correct</div>'
                . '</div>'
                . '</div>'
                . '<div class="activity-summary-actions">'
                . '<button type="button" class="activity-summary-btn activity-review-btn"><span class="material-symbols-outlined" aria-hidden="true">visibility</span><span>Review Answers</span></button>'
                . '<button type="button" class="activity-summary-btn activity-retry-btn"><span class="material-symbols-outlined" aria-hidden="true">replay</span><span>Try Again</span></button>'
                . '</div>'
                . '</div>';

            $out .= '<div class="activity-footer">';
            $out .= '<div class="activity-dots" role="group" aria-label="' . self::esc('Lab questions') . '">';
            for ($dotIdx = 0; $dotIdx < $totalSteps; $dotIdx++) {
                $dotClass = ($dotIdx === 0) ? 'activity-dot is-active' : 'activity-dot';
                $ariaCurrent = ($dotIdx === 0) ? ' aria-current="step"' : '';
                $dotLabel = self::esc('Go to question ' . ($dotIdx + 1));
                $out .= "<button type=\"button\" class=\"{$dotClass}\" data-step-target=\"{$dotIdx}\" aria-label=\"{$dotLabel}\"{$ariaCurrent}></button>";
            }
            $out .= '</div>';
            $nextDisabled = ($totalSteps <= 1) ? ' disabled' : '';
            $out .= '<div class="activity-nav">'
                . '<button type="button" class="activity-nav-btn activity-prev-btn" disabled aria-label="' . self::esc('Previous question') . '"><span class="material-symbols-outlined" aria-hidden="true">chevron_left</span><span>Prev</span></button>'
                . '<button type="button" class="activity-nav-btn activity-next-btn"' . $nextDisabled . ' aria-label="' . self::esc('Next question') . '"><span>Next</span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></button>'
                . '</div>';
            $out .= '</div>';
        } else {
            $out .= '<div class="activity-items"></div>';
        }

        $out .= '</div>';
        return $out;
    }

    /**
     * Format inline prose safely in a single pass over raw text:
     * - Escapes all raw HTML/script payloads strictly.
     * - Renders inline backtick code spans (`code`) as `<code class="lms-inline-code">`.
     * - Converts explicit Markdown links `[Label](https://...)` validated via Security::sanitizeExternalUrl().
     * - Auto-linkifies bare `https://...` URLs (never bare `http://` or plain filenames/expressions).
     */
    public static function formatInlineText(string $text, bool $preserveLineBreaks = false): string
    {
        if ($text === '') {
            return '';
        }

        $pattern = '/(`[^`\r\n]+`)|(\[[^\[\]\r\n]+\]\([^()\s\r\n]+\))|((?<![a-zA-Z0-9])https:\/\/[^\s<>"\'\)\]]+)/';
        if (!preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
            $escaped = self::esc($text);
            return $preserveLineBreaks ? nl2br($escaped) : $escaped;
        }

        $out = '';
        $cursor = 0;
        $textLen = strlen($text);

        foreach ($matches[0] as $idx => $fullMatch) {
            $rawToken = (string)$fullMatch[0];
            $offset = (int)$fullMatch[1];

            if ($offset > $cursor) {
                $plainSlice = self::esc(substr($text, $cursor, $offset - $cursor));
                $out .= $preserveLineBreaks ? nl2br($plainSlice) : $plainSlice;
            }

            if ($matches[1][$idx][1] !== -1) {
                // Inline backtick code span
                $inner = substr($rawToken, 1, -1);
                $out .= '<code class="lms-inline-code">' . self::esc($inner) . '</code>';
            } elseif ($matches[2][$idx][1] !== -1) {
                // Explicit Markdown link: [Label](URL)
                if (preg_match('/^\[([^\[\]\r\n]+)\]\(([^()\s\r\n]+)\)$/', $rawToken, $lm)) {
                    $label = $lm[1];
                    $safeUrl = Security::sanitizeExternalUrl($lm[2]);
                    if ($safeUrl !== null) {
                        $out .= '<a class="lms-inline-link" href="' . self::esc($safeUrl)
                            . '" target="_blank" rel="noopener noreferrer">' . self::esc($label) . '</a>';
                    } else {
                        $out .= self::esc($rawToken);
                    }
                } else {
                    $out .= self::esc($rawToken);
                }
            } else {
                // Bare https:// URL (skip template placeholders like https://<user>.github.io/)
                $afterPos = $offset + strlen($rawToken);
                $nextChar = ($afterPos < $textLen) ? $text[$afterPos] : '';
                if ($nextChar === '<') {
                    $out .= self::esc($rawToken);
                } else {
                    $candidate = $rawToken;
                    $trailing = '';
                    while ($candidate !== '' && preg_match('/[.,;:!?]$/', $candidate)) {
                        $trailing = substr($candidate, -1) . $trailing;
                        $candidate = substr($candidate, 0, -1);
                    }
                    $safeUrl = Security::sanitizeExternalUrl($candidate);
                    if ($safeUrl !== null) {
                        $out .= '<a class="lms-inline-link" href="' . self::esc($safeUrl)
                            . '" target="_blank" rel="noopener noreferrer">' . self::esc($safeUrl) . '</a>'
                            . self::esc($trailing);
                    } else {
                        $out .= self::esc($rawToken);
                    }
                }
            }

            $cursor = $offset + strlen($rawToken);
        }

        if ($cursor < $textLen) {
            $tail = self::esc(substr($text, $cursor));
            $out .= $preserveLineBreaks ? nl2br($tail) : $tail;
        }

        return $out;
    }

    /**
     * Render a syntax-highlighted code sandbox with header bar and one-click Copy button.
     *
     * @param array<string, mixed> $block
     */
    private static function renderCodeSandbox(array $block): string
    {
        $rawLang = strtolower(trim((string)($block['language'] ?? 'text')));
        $langSlug = preg_replace('/[^a-z0-9_\-+#]/', '', $rawLang) ?? 'text';
        if ($langSlug === '') {
            $langSlug = 'text';
        }

        $labelMap = [
            'html'       => 'HTML',
            'xml'        => 'XML',
            'css'        => 'CSS',
            'javascript' => 'JavaScript',
            'js'         => 'JavaScript',
            'bash'       => 'Bash / Terminal',
            'sh'         => 'Shell',
            'shell'      => 'Shell',
            'zsh'        => 'Shell',
            'sql'        => 'SQL',
            'python'     => 'Python',
            'py'         => 'Python',
            'php'        => 'PHP',
            'json'       => 'JSON',
            'text'       => 'Code',
        ];
        $displayLang = $labelMap[$langSlug] ?? strtoupper($langSlug);

        $rawCode = (string)($block['code'] ?? '');
        $highlighted = self::highlightCode($rawCode, $langSlug);

        $langSlugEsc = self::esc($langSlug);
        $displayLangEsc = self::esc($displayLang);
        $ariaLabelEsc = self::esc("Copy {$displayLang} code to clipboard");

        return "<div class=\"lesson-code-block lms-code-sandbox\" data-code-lang=\"{$langSlugEsc}\">"
            . "<div class=\"code-lang-bar lms-code-header\">"
            . "<div class=\"lms-code-header-left\">"
            . "<span class=\"lms-code-dots\" aria-hidden=\"true\">"
            . "<span class=\"dot dot-red\"></span><span class=\"dot dot-amber\"></span><span class=\"dot dot-green\"></span>"
            . "</span>"
            . "<span class=\"lms-code-lang-badge\">{$displayLangEsc}</span>"
            . "</div>"
            . "<button type=\"button\" class=\"lms-code-copy-btn\" data-copy-code aria-label=\"{$ariaLabelEsc}\">"
            . "<span class=\"material-symbols-outlined lms-copy-icon\" aria-hidden=\"true\">content_copy</span>"
            . "<span class=\"lms-copy-label\">Copy</span>"
            . "</button>"
            . "</div>"
            . "<pre class=\"lms-code-pre\"><code class=\"language-{$langSlugEsc}\">{$highlighted}</code></pre>"
            . "</div>";
    }

    /**
     * Zero-dependency, XSS-safe single-pass syntax highlighter.
     * Escapes every character slice via htmlspecialchars before wrapping in `<span class="lms-tok-...">`,
     * guaranteeing lossless raw-code copy fidelity via `codeElement.textContent`.
     */
    public static function highlightCode(string $rawCode, string $language): string
    {
        if ($rawCode === '') {
            return '';
        }

        $lang = strtolower(trim($language));

        if ($lang === 'html' || $lang === 'xml') {
            return self::highlightHtmlCode($rawCode);
        }

        $rules = match ($lang) {
            'css' => [
                'comment'  => '\/\*[\s\S]*?\*\/',
                'string'   => '"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'',
                'keyword'  => '@[a-zA-Z-]+',
                'variable' => '--[a-zA-Z0-9_-]+',
                'property' => '[a-zA-Z-]+(?=\s*:[^:{}\r\n]+;)',
                'number'   => '#[0-9a-fA-F]{3,8}\b|\b\d+(?:\.\d+)?(?:px|rem|em|%|vh|vw|ch|fr|s|ms|deg)?\b',
                'function' => '\b[a-zA-Z-]+(?=\()',
            ],
            'javascript', 'js' => [
                'comment'  => '\/\/[^\r\n]*|\/\*[\s\S]*?\*\/',
                'string'   => '`(?:\\\\.|[^`\\\\])*`|"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'',
                'keyword'  => '\b(?:const|let|var|function|return|if|else|for|of|in|while|try|catch|finally|throw|async|await|new|true|false|null|undefined|typeof|class|import|export|from|default|switch|case|break)\b',
                'number'   => '\b\d+(?:\.\d+)?\b',
                'function' => '\b[a-zA-Z_$][a-zA-Z0-9_$]*(?=\s*\()',
            ],
            'bash', 'sh', 'shell', 'zsh' => [
                'comment'  => '#[^\r\n]*',
                'string'   => '"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'',
                'variable' => '\$[a-zA-Z_][a-zA-Z0-9_]*|\$\{[^}]+\}',
                'attr'     => '(?<=\s)--?[a-zA-Z0-9-]+',
                'keyword'  => '\b(?:git|cd|ls|pwd|mkdir|touch|cp|mv|rm|echo|cat|npm|npx|node|php|composer|curl|ssh|rsync|chmod|export)\b',
            ],
            'sql' => [
                'comment' => '--[^\r\n]*|\/\*[\s\S]*?\*\/',
                'string'  => '\'(?:\'\'|[^\'])*\'',
                'keyword' => '\b(?:SELECT|FROM|WHERE|JOIN|LEFT|RIGHT|INNER|OUTER|ON|GROUP|BY|ORDER|ASC|DESC|LIMIT|INSERT|INTO|VALUES|UPDATE|SET|DELETE|CREATE|TABLE|AS|AND|OR|NOT|NULL|DISTINCT|COUNT|SUM|AVG|MAX|MIN|HAVING|CASE|WHEN|THEN|ELSE|END)\b',
                'number'  => '\b\d+(?:\.\d+)?\b',
            ],
            'python', 'py' => [
                'comment'  => '#[^\r\n]*',
                'string'   => '"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'',
                'keyword'  => '\b(?:import|from|as|def|return|if|elif|else|for|in|while|with|try|except|finally|class|True|False|None|and|or|not|lambda|pass|print)\b',
                'number'   => '\b\d+(?:\.\d+)?\b',
                'function' => '\b[a-zA-Z_][a-zA-Z0-9_]*(?=\s*\()',
            ],
            'json' => [
                'property' => '"(?:\\\\.|[^"\\\\])*"(?=\s*:)',
                'string'   => '"(?:\\\\.|[^"\\\\])*"',
                'keyword'  => '\b(?:true|false|null)\b',
                'number'   => '-?\b\d+(?:\.\d+)?\b',
            ],
            'php' => [
                'comment'  => '\/\/[^\r\n]*|\/\*[\s\S]*?\*\/|#[^\r\n]*',
                'string'   => '"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'',
                'variable' => '\$[a-zA-Z_][a-zA-Z0-9_]*',
                'keyword'  => '\b(?:php|function|return|if|else|elseif|foreach|for|while|class|public|private|protected|static|new|try|catch|throw|echo|use|namespace|true|false|null|array|match)\b',
                'number'   => '\b\d+(?:\.\d+)?\b',
            ],
            default => [],
        };

        if (empty($rules)) {
            return self::esc($rawCode);
        }

        $groupNames = array_keys($rules);
        $parts = [];
        foreach ($rules as $tokPattern) {
            $parts[] = '(' . $tokPattern . ')';
        }
        $modifiers = ($lang === 'sql') ? 'i' : '';
        $regex = '/' . implode('|', $parts) . '/' . $modifiers;

        if (!preg_match_all($regex, $rawCode, $matches, PREG_OFFSET_CAPTURE)) {
            return self::esc($rawCode);
        }

        $out = '';
        $cursor = 0;
        foreach ($matches[0] as $idx => $full) {
            $tokText = (string)$full[0];
            $offset = (int)$full[1];
            if ($offset > $cursor) {
                $out .= self::esc(substr($rawCode, $cursor, $offset - $cursor));
            }
            $tokClass = null;
            foreach ($groupNames as $gIdx => $name) {
                if ($matches[$gIdx + 1][$idx][1] !== -1) {
                    $tokClass = $name;
                    break;
                }
            }
            if ($tokClass !== null) {
                $out .= '<span class="lms-tok-' . $tokClass . '">' . self::esc($tokText) . '</span>';
            } else {
                $out .= self::esc($tokText);
            }
            $cursor = $offset + strlen($tokText);
        }
        if ($cursor < strlen($rawCode)) {
            $out .= self::esc(substr($rawCode, $cursor));
        }

        return $out;
    }

    /**
     * Single-pass HTML/XML syntax highlighter preserving exact raw characters.
     */
    private static function highlightHtmlCode(string $rawCode): string
    {
        $pattern = '/(<!--[\s\S]*?-->)|(<!DOCTYPE[^>]*>)|(<\/?[a-zA-Z][a-zA-Z0-9:-]*(?:\s+[^<>]*)?\/?>)/i';
        if (!preg_match_all($pattern, $rawCode, $matches, PREG_OFFSET_CAPTURE)) {
            return self::esc($rawCode);
        }

        $out = '';
        $cursor = 0;
        foreach ($matches[0] as $idx => $full) {
            $token = (string)$full[0];
            $offset = (int)$full[1];
            if ($offset > $cursor) {
                $out .= self::esc(substr($rawCode, $cursor, $offset - $cursor));
            }

            if ($matches[1][$idx][1] !== -1) {
                $out .= '<span class="lms-tok-comment">' . self::esc($token) . '</span>';
            } elseif ($matches[2][$idx][1] !== -1) {
                $out .= '<span class="lms-tok-keyword">' . self::esc($token) . '</span>';
            } else {
                $out .= self::highlightHtmlTag($token);
            }

            $cursor = $offset + strlen($token);
        }
        if ($cursor < strlen($rawCode)) {
            $out .= self::esc(substr($rawCode, $cursor));
        }

        return $out;
    }

    /**
     * Highlight a single raw HTML tag into tag name, attributes, and quoted values safely.
     */
    private static function highlightHtmlTag(string $rawTag): string
    {
        if (!preg_match('/^(<\/?)([a-zA-Z][a-zA-Z0-9:-]*)([\s\S]*?)(\/?>)$/', $rawTag, $m)) {
            return self::esc($rawTag);
        }

        $open = '<span class="lms-tok-punctuation">' . self::esc($m[1]) . '</span>'
            . '<span class="lms-tok-tag">' . self::esc($m[2]) . '</span>';
        $attrsRaw = $m[3];
        $close = '<span class="lms-tok-punctuation">' . self::esc($m[4]) . '</span>';

        if ($attrsRaw === '') {
            return $open . $close;
        }

        $attrPattern = '/([a-zA-Z_:][a-zA-Z0-9_.:-]*)(=)("[^"]*"|\'[^\']*\'|[^\s>]+)|([a-zA-Z_:][a-zA-Z0-9_.:-]*)/';
        if (!preg_match_all($attrPattern, $attrsRaw, $am, PREG_OFFSET_CAPTURE)) {
            return $open . self::esc($attrsRaw) . $close;
        }

        $attrOut = '';
        $cursor = 0;
        foreach ($am[0] as $idx => $full) {
            $tok = (string)$full[0];
            $offset = (int)$full[1];
            if ($offset > $cursor) {
                $attrOut .= self::esc(substr($attrsRaw, $cursor, $offset - $cursor));
            }
            if ($am[1][$idx][1] !== -1) {
                $attrOut .= '<span class="lms-tok-attr">' . self::esc((string)$am[1][$idx][0]) . '</span>'
                    . '<span class="lms-tok-punctuation">' . self::esc((string)$am[2][$idx][0]) . '</span>'
                    . '<span class="lms-tok-string">' . self::esc((string)$am[3][$idx][0]) . '</span>';
            } else {
                $attrOut .= '<span class="lms-tok-attr">' . self::esc($tok) . '</span>';
            }
            $cursor = $offset + strlen($tok);
        }
        if ($cursor < strlen($attrsRaw)) {
            $attrOut .= self::esc(substr($attrsRaw, $cursor));
        }

        return $open . $attrOut . $close;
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
