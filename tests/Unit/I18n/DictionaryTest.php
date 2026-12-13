<?php

declare(strict_types=1);

namespace Only\Tests\Unit\I18n;

use PHPUnit\Framework\TestCase;

final class DictionaryTest extends TestCase
{
    public function testRuAndEnHaveIdenticalLeafPaths(): void
    {
        $ru = $this->flatten($this->dictionary('ru'));
        $en = $this->flatten($this->dictionary('en'));

        $onlyInRu = array_diff(array_keys($ru), array_keys($en));
        $onlyInEn = array_diff(array_keys($en), array_keys($ru));

        self::assertSame([], $onlyInRu, 'Paths missing from en');
        self::assertSame([], $onlyInEn, 'Paths missing from ru');
    }

    public function testEveryReferencedKeyExists(): void
    {
        $keys = $this->flatten($this->dictionary('ru'));
        $missing = [];

        foreach ($this->referencedKeys() as $file => $used) {
            if (!isset($keys[$used])) {
                $missing[] = "{$file}: {$used}";
            }
        }

        self::assertSame([], $missing);
    }

    private function referencedKeys(): array
    {
        $root = dirname(__DIR__, 3);
        $result = [];

        foreach (['src', 'templates'] as $dir) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $dir));

            foreach ($iterator as $file) {
                $path = (string) $file;

                if (!str_ends_with($path, '.php')) {
                    continue;
                }

                $source = file_get_contents($path);

                if ($source === false) {
                    continue;
                }

                if (preg_match_all("/(?<![A-Za-z_\$])t\('([^']+)'/", $source, $matches) > 0) {
                    foreach ($matches[1] as $key) {
                        $result[$path . ':' . $key] = $key;
                    }
                }
            }
        }

        return $result;
    }

    private function flatten(array $tree, string $prefix = ''): array
    {
        $flat = [];

        foreach ($tree as $name => $value) {
            $path = $prefix === '' ? (string) $name : $prefix . '.' . $name;

            if (is_array($value)) {
                $flat += $this->flatten($value, $path);
            } else {
                $flat[$path] = $value;
            }
        }

        return $flat;
    }

    private function dictionary(string $locale): array
    {
        $raw = file_get_contents(dirname(__DIR__, 3) . '/src/I18n/dict/' . $locale . '.json');
        $decoded = $raw === false ? null : json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
