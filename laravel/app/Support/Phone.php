<?php

namespace App\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/** Parses, formats and masks phone numbers from any country, stored as E.164 (+923001234567). */
final class Phone
{
    /** Number types that can receive SMS or WhatsApp. Some countries (US, Canada) don't tell mobiles from landlines. */
    private const TEXTABLE = [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE];

    /**
     * @param  string  $defaultRegion  ISO country (e.g. "PK") used when the number has no +country code
     * @return string|null the E.164 form, or null when the input is not a valid mobile number
     */
    public static function normalize(string $input, string $defaultRegion = 'PK'): ?string
    {
        $input = trim($input);
        if ($input === '' || preg_match('/[a-z]/i', $input) === 1) {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();
        try {
            $number = $util->parse($input, strtoupper($defaultRegion));
        } catch (NumberParseException) {
            return null;
        }

        if (! $util->isValidNumber($number) || ! in_array($util->getNumberType($number), self::TEXTABLE, true)) {
            return null;
        }

        return $util->format($number, PhoneNumberFormat::E164);
    }

    /** "+923001234567" → "923001234567", the form wa.me and whatsapp:// links expect. */
    public static function digits(string $e164): string
    {
        return preg_replace('/\D/', '', $e164);
    }

    /** "+92 300 1234567" */
    public static function format(string $e164): string
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->format($util->parse($e164), PhoneNumberFormat::INTERNATIONAL);
        } catch (NumberParseException) {
            return $e164;
        }
    }

    /** "+92 3XX XXXX567": keeps the country code, first digit and last three digits. */
    public static function mask(string $e164): string
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            $number = $util->parse($e164);
        } catch (NumberParseException) {
            return $e164;
        }

        $prefix = '+'.$number->getCountryCode().' ';
        $national = substr($util->format($number, PhoneNumberFormat::INTERNATIONAL), strlen($prefix));
        $digitCount = preg_match_all('/\d/', $national);
        $seen = 0;

        $masked = preg_replace_callback('/\d/', function (array $match) use (&$seen, $digitCount): string {
            $seen++;

            return $seen === 1 || $seen > $digitCount - 3 ? $match[0] : 'X';
        }, $national);

        return $prefix.$masked;
    }

    /** The calling code for an ISO country, e.g. "PK" → 92. */
    public static function callingCode(string $region): int
    {
        return PhoneNumberUtil::getInstance()->getCountryCodeForRegion(strtoupper($region));
    }

    /** @return list<string> ISO countries libphonenumber knows how to dial */
    public static function regions(): array
    {
        $regions = PhoneNumberUtil::getInstance()->getSupportedRegions();
        sort($regions);

        return $regions;
    }
}
