<?php

namespace App\Support;

class MessageTemplate
{
    /**
     * Fill {name} and {var1}..{varN}, then resolve spintax such as
     * {Halo|Hai|Selamat pagi} so each recipient gets a slightly different text.
     *
     * @param  array<int|string, string>  $vars  positional (var1 = index 0) or keyed values
     */
    public static function render(?string $text, ?string $name = null, array $vars = []): string
    {
        $text = (string) $text;

        $replacements = ['{name}' => (string) $name];
        foreach (array_values($vars) as $i => $value) {
            $replacements['{var'.($i + 1).'}'] = (string) $value;
        }
        foreach ($vars as $key => $value) {
            if (is_string($key)) {
                $replacements['{'.$key.'}'] = (string) $value;
            }
        }
        $text = strtr($text, $replacements);

        return preg_replace_callback('/\{([^{}]*\|[^{}]*)\}/', function ($m) {
            $options = explode('|', $m[1]);

            return $options[array_rand($options)];
        }, $text);
    }
}
