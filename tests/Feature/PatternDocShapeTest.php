<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class PatternDocShapeTest extends TestCase
{
    private const LIST_ITEM_REFS = [
        'contactPattern.md' => ['13.10', '13.15'],
        'filamentPattern.md' => ['39'],
        'thsPattern.md' => ['14'],
    ];

    #[Test]
    public function pattern_docs_keep_a_short_card_and_resolvable_section_refs(): void
    {
        $files = $this->patternFiles();
        $failures = [];

        foreach ($files as $rel => $text) {
            $rules = preg_match_all('/^## Rules\s*$/m', $text);
            $stories = preg_match_all('/^## Story\s*$/m', $text);
            if ($rules !== 1 || $stories !== 1) {
                $failures[] = $rel . ' has ' . $rules . ' Rules and ' . $stories . ' Story';
                continue;
            }
            if (!preg_match('/^## Story\s*$/m', $text, $story, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            $line = substr_count(substr($text, 0, $story[0][1]), "\n") + 1;
            if ($line > 26) {
                $failures[] = $rel . ' Rules card ends at line ' . ($line - 1) . ', past 25';
            }
        }

        $index = $this->headingIndex($files);
        $skill = base_path('.claude/skills/code-reviewer/SKILL.md');
        if (is_file($skill)) {
            $failures = array_merge($failures, $this->unresolvedSectionRefs(file_get_contents($skill), null, $index));
        }
        foreach ($files as $rel => $text) {
            if (!preg_match('/^## Rules\s*$(.*?)^## Story\s*$/ms', $text, $card)) {
                continue;
            }
            $failures = array_merge($failures, $this->unresolvedSectionRefs($card[1], $rel, $index));
            $failures = array_merge($failures, $this->unresolvedCardHeadings($card[1], $rel, $index));
        }

        $failures = array_merge($failures, $this->unresolvedNamedRefs($files, $index));

        $this->assertSame([], $failures, implode("\n", $failures));
    }

    private function unresolvedNamedRefs(array $files, array $index): array
    {
        $miss = [];
        foreach ($files as $rel => $text) {
            preg_match_all('/([A-Za-z]+Pattern)(?:\.md)?`?\s*§\s*(\d+(?:\.\d+)?[a-z]?)/', $text, $refs, PREG_SET_ORDER);
            foreach ($refs as [, $name, $num]) {
                $target = $index['byBase'][strtolower($name) . '.md'] ?? null;
                if ($target === null || isset($index['nums'][$target][strtolower($num)])) {
                    continue;
                }
                $listed = in_array($num, self::LIST_ITEM_REFS[basename($target)] ?? [], true);
                if (!$listed || !$this->isNumberedItem($files[$target], $num)) {
                    $miss[] = $rel . ' -> ' . basename($target) . ' §' . $num;
                }
            }
        }

        return array_values(array_unique($miss));
    }

    private function isNumberedItem(string $text, string $number): bool
    {
        [$section, $item] = array_pad(explode('.', $number, 2), 2, null);

        if ($item === null) {
            return (bool) preg_match('/^(?:\*\*' . preg_quote($section, '/') . '\.|' . preg_quote($section, '/') . '\.\s+\*\*)/m', $text);
        }

        return preg_match('/^## ' . preg_quote($section, '/') . '\.\s.*?(?=^## |\z)/ms', $text, $body)
            && preg_match('/^' . preg_quote($item, '/') . '\.\s/m', $body[0]) === 1;
    }

    private function patternFiles(): array
    {
        $root = base_path();
        $files = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            if (!preg_match('/Pattern\.md$/i', $path) || preg_match('#/(vendor|node_modules)/#', $path)) {
                continue;
            }
            $rel = ltrim(substr($path, strlen(str_replace('\\', '/', $root))), '/');
            $files[$rel] = file_get_contents($file->getPathname());
        }

        return $files;
    }

    private function headingIndex(array $files): array
    {
        $index = ['byBase' => [], 'nums' => [], 'heads' => []];
        foreach ($files as $rel => $text) {
            $index['byBase'][strtolower(basename($rel))] = $rel;
            $index['nums'][$rel] = [];
            $index['heads'][$rel] = [];
            foreach (preg_split('/\R/', $text) as $line) {
                if (!preg_match('/^#{2,4} \s*(.+)$/', $line, $m)) {
                    continue;
                }
                $title = trim($m[1]);
                $index['heads'][$rel][] = $title;
                if (preg_match('/^(\d+(?:\.\d+)?[a-z]?)\b/i', $title, $n)) {
                    $index['nums'][$rel][strtolower($n[1])] = true;
                }
            }
        }

        return $index;
    }

    private function unresolvedSectionRefs(string $text, ?string $self, array $index): array
    {
        $miss = [];
        foreach (preg_split('/\R/', $text) as $line) {
            if (!preg_match_all('/§\s*(\d+(?:\.\d+)?[a-z]?)/i', $line, $hits, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            foreach ($hits[1] as $hit) {
                $before = substr($line, 0, $hit[1]);
                if (preg_match('/([A-Za-z0-9_.\/-]+\.md)(?!.*[A-Za-z0-9_.\/-]+\.md)/', $before, $md) && !preg_match('/Pattern\.md$/i', $md[1])) {
                    continue;
                }
                $target = $self;
                if (preg_match('/([A-Za-z0-9_.\/-]*Pattern(?:\.md)?)(?!.*Pattern)/i', $before, $named)) {
                    $base = strtolower(basename(preg_replace('/\.md$/i', '', $named[1]) . '.md'));
                    $target = $index['byBase'][$base] ?? null;
                }
                if ($target === null) {
                    continue;
                }
                $num = strtolower($hit[0]);
                if (!isset($index['nums'][$target][$num])) {
                    $miss[] = ($self ?? 'skill') . ' -> ' . basename($target) . ' §' . $num;
                }
            }
        }

        return $miss;
    }

    private function unresolvedCardHeadings(string $card, string $rel, array $index): array
    {
        $miss = [];
        preg_match_all('/\b(?:Open|See|follows)\b.*$/m', $card, $pointers);
        preg_match_all('/"([^"]+)"/', implode("\n", $pointers[0]), $names);
        foreach ($names[1] as $quoted) {
            $ok = false;
            foreach ($index['heads'][$rel] as $title) {
                if (stripos($title, $quoted) !== false) {
                    $ok = true;
                    break;
                }
            }
            if (!$ok) {
                $miss[] = $rel . ' card names missing heading "' . $quoted . '"';
            }
        }

        return $miss;
    }
}
