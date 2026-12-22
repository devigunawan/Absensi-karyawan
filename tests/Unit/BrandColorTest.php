<?php

namespace Tests\Unit;

use App\Support\BrandColor;
use PHPUnit\Framework\TestCase;

class BrandColorTest extends TestCase
{
    public function test_light_brand_color_stays_readable(): void
    {
        $yellow = new BrandColor('#ffe600');
        $this->assertSame('#ffe600', $yellow->base());
        $this->assertSame('#000000', $yellow->on());
        $this->assertNotSame('#ffe600', $yellow->ink());
        $this->assertSame(['#000000', '#ffffff'], [(new BrandColor('#000000'))->ink(), (new BrandColor('#000000'))->on()]);
    }
}
