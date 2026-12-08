<?php

namespace Tests\Unit;

use App\Services\Anthropometry\GrowthCategory;
use PHPUnit\Framework\TestCase;

class GrowthCategoryTest extends TestCase
{
    public function test_berat_menurut_umur(): void
    {
        $this->assertSame('Berat badan sangat kurang', GrowthCategory::tentukan('BB_U', -3.01));
        $this->assertSame('Berat badan kurang', GrowthCategory::tentukan('BB_U', -3.0));
        $this->assertSame('Berat badan kurang', GrowthCategory::tentukan('BB_U', -2.01));
        $this->assertSame('Berat badan normal', GrowthCategory::tentukan('BB_U', -2.0));
        $this->assertSame('Berat badan normal', GrowthCategory::tentukan('BB_U', 1.0));
        $this->assertSame('Risiko berat badan lebih', GrowthCategory::tentukan('BB_U', 1.01));
    }

    public function test_panjang_tinggi_menurut_umur(): void
    {
        $this->assertSame('Sangat pendek', GrowthCategory::tentukan('PB_U', -3.01));
        $this->assertSame('Pendek', GrowthCategory::tentukan('TB_U', -2.5));
        $this->assertSame('Normal', GrowthCategory::tentukan('TB_U', -2.0));
        $this->assertSame('Normal', GrowthCategory::tentukan('PB_U', 3.0));
        $this->assertSame('Tinggi', GrowthCategory::tentukan('PB_U', 3.01));
    }

    public function test_berat_menurut_panjang_tinggi(): void
    {
        $this->assertSame('Gizi buruk', GrowthCategory::tentukan('BB_PB', -3.5));
        $this->assertSame('Gizi kurang', GrowthCategory::tentukan('BB_TB', -2.5));
        $this->assertSame('Gizi baik', GrowthCategory::tentukan('BB_PB', 0.0));
        $this->assertSame('Gizi baik', GrowthCategory::tentukan('BB_PB', 1.0));
        $this->assertSame('Berisiko gizi lebih', GrowthCategory::tentukan('BB_PB', 1.5));
        $this->assertSame('Gizi lebih', GrowthCategory::tentukan('BB_TB', 2.5));
        $this->assertSame('Obesitas', GrowthCategory::tentukan('BB_TB', 3.5));
    }

    public function test_indikator_tidak_dikenal_ditolak(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        GrowthCategory::tentukan('XYZ', 0.0);
    }
}
