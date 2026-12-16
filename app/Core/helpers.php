<?php
/**
 * Small template helpers. Not classes, so they are not in the class diagram.
 */

use App\Core\Session;
use App\Core\View;

/** The one Session object of this request. */
function session(): Session
{
    static $session = null;
    return $session ??= new Session();
}

/** Escape for HTML output (XSS). */
function e(?string $text): string
{
    return View::escape($text);
}

/** App URL for a path, works in a sub-folder. */
function url(string $path = '/'): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

/** URL of a file in public/ with a cache-busting version. */
function asset(string $path): string
{
    $file = dirname(__DIR__, 2) . '/public/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return url($path) . '?v=' . $v;
}

/** "250 EGP", or "Free" for 0 (BR-7). */
function price($amount): string
{
    $amount = (float) $amount;
    if ($amount <= 0) {
        return 'Free';
    }
    $text = fmod($amount, 1.0) === 0.0 ? number_format($amount, 0) : number_format($amount, 2);
    return $text . ' EGP';
}

/** "14 Dec 2026, 12:00" */
function fmt_date(?string $datetime, bool $withTime = true): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $withTime ? date('j M Y, H:i', $ts) : date('j M Y', $ts);
}

/** "1 d 3 h left" until a datetime. */
function time_left(string $datetime): string
{
    $seconds = strtotime($datetime) - time();
    if ($seconds <= 0) {
        return 'ending now';
    }
    $d = intdiv($seconds, 86400);
    $h = intdiv($seconds % 86400, 3600);
    $m = intdiv($seconds % 3600, 60);
    if ($d > 0) {
        return "$d d $h h left";
    }
    if ($h > 0) {
        return "$h h $m min left";
    }
    return "$m min left";
}

/** "5 min ago", "3 h ago", "2 d ago" */
function time_ago(string $datetime): string
{
    $s = max(0, time() - strtotime($datetime));
    if ($s < 60) return 'just now';
    if ($s < 3600) return intdiv($s, 60) . ' min ago';
    if ($s < 86400) return intdiv($s, 3600) . ' h ago';
    if ($s < 86400 * 30) return intdiv($s, 86400) . ' d ago';
    return fmt_date($datetime, false);
}

/** "4.6 ★ (12)" or "No ratings yet" */
function rating_text(?float $avg, int $count): string
{
    if ($count === 0 || $avg === null) {
        return 'No ratings yet';
    }
    return number_format($avg, 1) . ' ★ (' . $count . ')';
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(session()->csrfToken()) . '">';
}

/** CSS modifier for a book or hold status badge. */
function status_class(string $status): string
{
    return 'status-' . strtolower(str_replace(' ', '-', $status));
}

/** One of the palette colours, stable per text (used for book card frames). */
function tint_for(string $text): string
{
    $tints = ['sky', 'lilac', 'pink', 'lime', 'coral', 'sun'];
    return $tints[crc32($text) % count($tints)];
}

/** First letter(s) of a name for avatars. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
}

/**
 * Split a title over a 3D book jacket (600 x 820) the way fitTitle() in books3d.js does:
 * the largest size that gives at most 4 lines inside the cover. Returns [lines, size].
 */
function jacket_title(string $title): array
{
    // Advance widths of Bricolage Grotesque 800 for ASCII 32 to 126, in 1/1000 em.
    static $widths = [
        223,303,381,633,647,992,754,187,329,329,456,534,212,359,252,365,670,360,613,611,638,615,662,517,661,658,262,237,534,534,534,425,
        1004,712,692,685,705,632,601,729,730,303,382,697,509,955,790,725,654,726,688,658,579,733,682,1001,719,662,576,329,365,329,585,543,
        283,595,648,571,649,587,408,607,643,286,288,605,283,963,643,612,648,649,446,549,406,634,585,881,587,608,537,347,277,347,534,
    ];
    $width = function (string $text) use ($widths): float {
        $sum = 0;
        foreach (mb_str_split($text) as $char) {
            $sum += $widths[mb_ord($char) - 32] ?? 600;
        }
        return $sum / 1000;
    };
    $max = 510;
    for ($size = 104; $size > 46; $size -= 4) {
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/', trim($title)) as $word) {
            $try = $line === '' ? $word : "$line $word";
            if ($line !== '' && $width($try) * $size > $max) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        $lines[] = $line;
        if (count($lines) <= 4 && max(array_map($width, $lines)) * $size <= $max) {
            break;
        }
    }
    return [array_slice($lines, 0, 4), $size];
}
