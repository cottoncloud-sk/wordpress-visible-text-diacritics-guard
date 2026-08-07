<?php

declare(strict_types=1);

/**
 * Apply a static, approved replacement map only to visible-text segments.
 *
 * This reduced example is intentionally not a universal parser or sanitizer.
 * Incomplete opaque regions fail closed by returning the original input.
 *
 * @param array<string,string> $replacements
 */
function example_correct_visible_text(string $html, array $replacements): string
{
    if ($html === '' || $replacements === []) {
        return $html;
    }

    if (example_has_incomplete_opaque_region($html)) {
        return $html;
    }

    $opaque = '(?:'
        . '<!--.*?-->'
        . '|<script\b[^>]*>.*?</script\s*>'
        . '|<style\b[^>]*>.*?</style\s*>'
        . '|<code\b[^>]*>.*?</code\s*>'
        . '|<pre\b[^>]*>.*?</pre\s*>'
        . '|<[^>]+>'
        . ')';

    $segments = preg_split(
        '~(' . $opaque . ')~is',
        $html,
        -1,
        PREG_SPLIT_DELIM_CAPTURE
    );

    if ($segments === false) {
        return $html;
    }

    $result = '';

    foreach ($segments as $segment) {
        if ($segment === '') {
            continue;
        }

        if (preg_match('~\A' . $opaque . '\z~is', $segment) === 1) {
            $result .= $segment;
            continue;
        }

        $result .= strtr($segment, $replacements);
    }

    return $result;
}

function example_has_incomplete_opaque_region(string $html): bool
{
    if (substr_count($html, '<!--') !== substr_count($html, '-->')) {
        return true;
    }

    foreach (['script', 'style', 'code', 'pre'] as $tag) {
        $openCount = preg_match_all('~<' . $tag . '\b[^>]*>~i', $html);
        $closeCount = preg_match_all('~</' . $tag . '\s*>~i', $html);

        if ($openCount === false || $closeCount === false || $openCount !== $closeCount) {
            return true;
        }
    }

    return false;
}
