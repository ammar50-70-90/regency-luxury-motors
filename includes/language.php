<?php
/**
 * English and Arabic.
 *
 * Pages are written in English. t() with a text returns the Arabic from
 * includes/lang/ar.php when the visitor has chosen Arabic, and the English
 * text itself when there is no translation.
 */

declare(strict_types=1);

const LANGUAGES = [
    'en' => ['name' => 'English', 'dir' => 'ltr'],
    'ar' => ['name' => 'العربية', 'dir' => 'rtl'],
];

/** Current language: ?lang= in the address, else the remembered choice, else English. */
function lang(): string
{
    static $lang = null;
    if (defined('ENGLISH_ONLY')) {
        return 'en';
    }
    if ($lang !== null) {
        return $lang;
    }
    $asked = $_GET['lang'] ?? null;
    if (is_string($asked) && isset(LANGUAGES[$asked])) {
        if (!headers_sent()) {
            setcookie('lang', $asked, [
                'expires'  => time() + 365 * 24 * 3600,
                'path'     => '/',
                'samesite' => 'Lax',
                'httponly' => true,
                'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            ]);
        }
        return $lang = $asked;
    }
    $saved = $_COOKIE['lang'] ?? '';
    return $lang = is_string($saved) && isset(LANGUAGES[$saved]) ? $saved : 'en';
}

function lang_dir(): string
{
    return LANGUAGES[lang()]['dir'];
}

function is_arabic(): bool
{
    return lang() === 'ar';
}

/** All translations of the current language: English text => translation. */
function translations(): array
{
    static $texts = null;
    return $texts ??= lang() === 'en' ? [] : require __DIR__ . '/lang/' . lang() . '.php';
}

/** Translate a text. Further arguments fill its %s places. */
function t(string $text, string|int|float ...$values): string
{
    $text = translations()[$text] ?? $text;
    return $values ? vsprintf($text, $values) : $text;
}

/** A car's own text (story, colours, highlights) in the current language, English when missing. */
function car_text(array $car, string $field): mixed
{
    $translated = is_arabic() ? ($car['ar'][$field] ?? null) : null;
    return $translated === null || $translated === '' || $translated === [] ? $car[$field] : $translated;
}

/** Address of the present page in another language, keeping its other parameters. */
function lang_url(string $lang): string
{
    $query = array_filter($_GET, 'is_string');
    $query['lang'] = $lang;
    return basename($_SERVER['SCRIPT_NAME'] ?? 'index.php') . '?' . http_build_query($query);
}

/** Counted nouns. Arabic uses one, two, 3 to 10, and 11 or more. */
function count_label(int $count, string $one, string $many): string
{
    if (!is_arabic()) {
        return $count . ' ' . ($count === 1 ? $one : $many);
    }
    [$single, $double, $few, $more] = explode('|', t($many));
    return match (true) {
        $count === 1                => $single,
        $count === 2                => $double,
        $count >= 3 && $count <= 10 => "$count $few",
        default                     => "$count $more",
    };
}

/**
 * The translations used by the scripts, as JSON for the footer.
 * A text is included when it appears between single quotes in a file in /js.
 */
function js_texts(): string
{
    $used = [];
    foreach (array_merge(glob(__DIR__ . '/../js/*.js') ?: [], [__DIR__ . '/../js/studio/page.js']) as $file) {
        preg_match_all("/'((?:[^'\\\\\n]|\\\\.)+)'/", (string) file_get_contents($file), $matches);
        foreach ($matches[1] as $text) {
            $text = strtr($text, ['\\n' => "\n", "\\'" => "'"]);
            if (isset(translations()[$text])) {
                $used[$text] = translations()[$text];
            }
        }
    }
    return json_encode($used, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
}
