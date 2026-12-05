<?php

namespace Tests\Unit;

use App\Models\Team;
use App\Support\PhoneHelper;
use PHPUnit\Framework\TestCase;

class HelpersTest extends TestCase
{
    public function test_phone_helper_normalizes_and_formats(): void
    {
        $this->assertSame('+77011234567', PhoneHelper::normalize('+7 (701) 123-45-67'));
        $this->assertSame('+77011234567', PhoneHelper::normalize('87011234567'));
        $this->assertSame('+77011234567', PhoneHelper::normalize('7 701 123 45 67'));
        $this->assertNull(PhoneHelper::normalize('12345'));
        $this->assertSame('+7 (701) 123-45-67', PhoneHelper::format('+77011234567'));
    }

    public function test_team_name_normalization_collapses_spaces_and_lowercases(): void
    {
        $this->assertSame(
            Team::normalizeName('  Зелёный   патруль '),
            Team::normalizeName('зелёный патруль')
        );
    }
}
