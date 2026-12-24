<?php

namespace App\Support;

class PhoneNumber
{
    /** Bangladeshi mobile numbers in the format they are stored in. */
    public const string PATTERN = '/^01[3-9]\d{8}$/D';

    /**
     * Reduce the usual ways of writing a number (+880 1712-345678) to 01712345678.
     */
    public static function normalize(string $phone): string
    {
        $phone = preg_replace('/[\s().-]+/', '', $phone) ?? $phone;

        return preg_replace('/^(?:\+|00)?88(?=0)/', '', $phone) ?? $phone;
    }
}
