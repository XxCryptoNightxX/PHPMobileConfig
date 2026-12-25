<?php
/** Serialize raw text once, preserving literal entities and rejecting invalid input. */
final class ProfileXmlText
{
    public static function port($value)
    {
        if (is_int($value)) {
            if ($value >= 1 && $value <= 65535) return $value;
        } elseif (is_string($value) && preg_match('/\A[0-9]+\z/D', $value) === 1) {
            $decimal = ltrim($value, '0');
            if ($decimal !== '' && strlen($decimal) <= 5 && (strlen($decimal) < 5 || strcmp($decimal, '65535') <= 0)) {
                return (int) $decimal;
            }
        }
        throw new InvalidArgumentException('Profile port must be a decimal integer between 1 and 65535.');
    }

    public static function encode($value)
    {
        if (!is_string($value)) {
            if (!is_scalar($value) && $value !== null) {
                throw new InvalidArgumentException('Profile XML text must be scalar.');
            }
            $value = (string) $value;
        }
        if (preg_match('/\A[\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]*\z/u', $value) !== 1) {
            throw new InvalidArgumentException('Profile text contains invalid UTF-8 or XML 1.0 characters.');
        }
        $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8', true);
        // XML parsers normalize literal CRs; character references preserve them.
        return str_replace("\r", '&#13;', $escaped);
    }
}
