<?php

namespace App\Actions\Moderation;

use Illuminate\Support\Str;

/**
 * Detecta termos bloqueados e links em textos enviados ao mural.
 */
class ContentFilter
{
    /** @var array<string, true>|null */
    private ?array $blocked = null;

    public function isOffensive(?string ...$texts): bool
    {
        foreach ($texts as $text) {
            if (blank($text)) {
                continue;
            }

            if (config('moderation.block_links') && $this->hasLink($text)) {
                return true;
            }

            foreach ($this->tokens($text) as $token) {
                if (isset($this->blockedWords()[$token])) {
                    return true;
                }
            }
        }

        return false;
    }

    private function hasLink(string $text): bool
    {
        return (bool) preg_match('~(https?://|www\.|\b[a-z0-9-]+\.(com|net|org|br|io|me|ly|xyz|site|online|link)\b)~i', $text);
    }

    /** @return list<string> */
    private function tokens(string $text): array
    {
        preg_match_all('/[a-z0-9]+/', $this->normalize($text), $matches);

        return $matches[0];
    }

    /**
     * "M3rdaaa!" → "merda": minúsculas, sem acentos, números como letras,
     * letras repetidas reduzidas a uma.
     */
    private function normalize(string $text): string
    {
        $text = Str::lower(Str::ascii($text));
        $text = strtr($text, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's']);

        return (string) preg_replace('/([a-z])\1+/', '$1', $text);
    }

    /** @return array<string, true> */
    private function blockedWords(): array
    {
        if ($this->blocked === null) {
            $this->blocked = [];

            /** @var list<string> $words */
            $words = config('moderation.blocked_words', []);
            foreach ($words as $word) {
                $this->blocked[$this->normalize($word)] = true;
            }
        }

        return $this->blocked;
    }
}
