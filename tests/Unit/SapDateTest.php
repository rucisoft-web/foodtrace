<?php

namespace Tests\Unit;

use App\Services\SapImporter;
use PHPUnit\Framework\TestCase;

class SapDateTest extends TestCase
{
    public function test_parses_sap_month_day_year(): void
    {
        $this->assertSame('2027-02-01', SapImporter::date('02/01/2027'));
        $this->assertSame('2026-12-03', SapImporter::date('12/03/2026'));
        $this->assertNull(SapImporter::date(''));
        $this->assertNull(SapImporter::date(null));
    }
}
