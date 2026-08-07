<?php

declare(strict_types=1);

require __DIR__ . '/visible-text-diacritics-guard.php';

$assertions = 0;

function contract_same(string $label, string $expected, string $actual): void
{
    global $assertions;
    ++$assertions;

    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL {$label}\nExpected: {$expected}\nActual:   {$actual}\n");
        exit(1);
    }
}

$map = [
    'Prakticka tema' => 'Praktická téma',
    'Dalsia tema' => 'Ďalšia téma',
];

$input = <<<'HTML'
<article data-topic="Prakticka tema">
  <!-- Prakticka tema must remain unchanged here. -->
  <h2>Prakticka tema</h2>
  <a href="/prakticka-tema/?from=Prakticka%20tema" title="Prakticka tema">Dalsia tema</a>
  <script type="application/ld+json">{"name":"Prakticka tema","url":"/prakticka-tema/"}</script>
  <style>.card{background-image:url('/Prakticka-tema.webp')}</style>
  <code>&lt;a href="/prakticka-tema/"&gt;Prakticka tema&lt;/a&gt;</code>
  <pre>Prakticka tema /prakticka-tema/</pre>
</article>
HTML;

$actual = example_correct_visible_text($input, $map);

$expected = <<<'HTML'
<article data-topic="Prakticka tema">
  <!-- Prakticka tema must remain unchanged here. -->
  <h2>Praktická téma</h2>
  <a href="/prakticka-tema/?from=Prakticka%20tema" title="Prakticka tema">Ďalšia téma</a>
  <script type="application/ld+json">{"name":"Prakticka tema","url":"/prakticka-tema/"}</script>
  <style>.card{background-image:url('/Prakticka-tema.webp')}</style>
  <code>&lt;a href="/prakticka-tema/"&gt;Prakticka tema&lt;/a&gt;</code>
  <pre>Prakticka tema /prakticka-tema/</pre>
</article>
HTML;

contract_same('visible h2 corrected', '1', (string) substr_count($actual, '<h2>Praktická téma</h2>'));
contract_same('visible anchor label corrected', '1', (string) substr_count($actual, '>Ďalšia téma</a>'));
contract_same(
    'real anchor opening tag preserved',
    '1',
    (string) substr_count(
        $actual,
        '<a href="/prakticka-tema/?from=Prakticka%20tema" title="Prakticka tema">'
    )
);
contract_same('query preserved', '1', (string) substr_count($actual, '?from=Prakticka%20tema'));
contract_same('title attribute preserved', '1', (string) substr_count($actual, 'title="Prakticka tema"'));
contract_same('data attribute preserved', '1', (string) substr_count($actual, 'data-topic="Prakticka tema"'));
contract_same('comment preserved', '1', (string) substr_count($actual, '<!-- Prakticka tema must remain unchanged here. -->'));
contract_same('JSON-LD name preserved', '1', (string) substr_count($actual, '"name":"Prakticka tema"'));
contract_same('JSON-LD URL preserved', '1', (string) substr_count($actual, '"url":"/prakticka-tema/"'));
contract_same('CSS URL preserved', '1', (string) substr_count($actual, "url('/Prakticka-tema.webp')"));
contract_same('code example preserved', '1', (string) substr_count($actual, '&gt;Prakticka tema&lt;/a&gt;'));
contract_same('pre example preserved', '1', (string) substr_count($actual, '<pre>Prakticka tema /prakticka-tema/</pre>'));
contract_same('full output changes visible text only', $expected, $actual);

contract_same(
    'empty map is unchanged',
    $input,
    example_correct_visible_text($input, [])
);

$incompleteScript = '<p>Prakticka tema</p><script>const label = "Prakticka tema";';
contract_same(
    'incomplete script fails closed',
    $incompleteScript,
    example_correct_visible_text($incompleteScript, $map)
);

$incompleteComment = '<p>Prakticka tema</p><!-- Prakticka tema';
contract_same(
    'incomplete comment fails closed',
    $incompleteComment,
    example_correct_visible_text($incompleteComment, $map)
);

$unrelated = '<p>Already correct copy</p><a href="/stable/">Stable</a>';
contract_same(
    'unrelated input is unchanged',
    $unrelated,
    example_correct_visible_text($unrelated, $map)
);

contract_same('assertion count before self-check', '17', (string) $assertions);

printf("visible text diacritics guard contract: PASS (%d assertions)\n", $assertions);
