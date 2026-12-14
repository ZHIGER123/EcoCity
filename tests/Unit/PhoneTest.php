<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Нормализация телефонов п. 5.1 задания. */
class PhoneTest extends TestCase
{
    public static function phoneFormats(): array
    {
        return [
            'со скобками и дефисами' => ['+7 (701) 123-45-67', '+77011234567'],
            'восьмёрка в начале' => ['87011234567', '+77011234567'],
            'семёрка с пробелами' => ['7 701 123 45 67', '+77011234567'],
            'уже нормализованный' => ['+77011234567', '+77011234567'],
            'без кода страны' => ['7011234567', '+77011234567'],
            'с мусорными символами' => ['  +7 (701)-123-45-67  ', '+77011234567'],
        ];
    }

    #[DataProvider('phoneFormats')]
    public function test_formats_reduce_to_normalized_form(string $input, string $expected): void
    {
        $this->assertSame($expected, Phone::normalize($input));
    }

    public function test_invalid_numbers_are_not_normalized(): void
    {
        $this->assertNull(Phone::normalize('12345'));
        $this->assertNull(Phone::normalize('не телефон'));
        $this->assertNull(Phone::normalize('+7 (701) 123-45-678'));
        $this->assertNull(Phone::normalize(null));
    }

    public function test_display_format(): void
    {
        $this->assertSame('+7 (701) 123-45-67', Phone::format('+77011234567'));
    }

    public function test_search_key_matches_any_input_format(): void
    {
        $this->assertSame('77011234567', Phone::searchKey('+7 (701) 123-45-67'));
        $this->assertSame('77011234567', Phone::searchKey('87011234567'));
        $this->assertSame('7011234567', Phone::searchKey('701 123 45 67'));
    }
}
