# WordPress Visible-Text Diacritics Guard

A small, sanitized PHP pattern for applying an approved wording correction to
visible text without rewriting structured regions in a rendered WordPress HTML
fragment.

The motivating failure was simple: a blanket replacement corrected visible
copy, but the same byte sequence inside an `href` attribute changed too. The
stored editor content was already correct. The mutation happened while the HTML
was being rendered.

## Boundary

This example treats these regions as opaque:

- HTML tags and their attributes;
- comments;
- `script` blocks, including JSON-LD;
- `style` blocks;
- `code` and `pre` examples.

Only the remaining visible-text segments receive the approved replacement map.
Incomplete opaque regions fail closed and return the original input unchanged.

This is a bounded transformation pattern, not a universal HTML parser,
sanitizer or security filter. Use a real parser and a separate security review
for untrusted, malformed or arbitrary HTML.

## Example

```php
require __DIR__ . '/visible-text-diacritics-guard.php';

$html = '<a href="/tema/?from=tema">Prakticka tema</a>';

$result = example_correct_visible_text($html, [
    'Prakticka tema' => 'Praktická téma',
]);
```

The visible label changes. The `href` and query bytes do not.

## Executable contract

Run:

```bash
php -d error_reporting=E_ALL test-visible-text-diacritics-guard.php
```

The contract checks visible wording and negative preservation assertions for
attributes, URL paths, query strings, JSON-LD, CSS URLs, comments, code examples
and incomplete opaque regions.

The result is technical only. It does not claim crawl, indexation, ranking,
traffic or business impact.
