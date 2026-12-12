<?php
// suggesting the next free cookie id (SKU) when the one typed is taken
class NextSkuTest extends PookiesTestCase
{
    private array $used = ['PK-001', 'PK-002', 'PK-012', 'PK-014', 'GIFT-01'];

    public function testSuggestsTheNumberAfterTheHighestInTheSameSeries(): void
    { $this->assertSame('PK-015', ProductClass::nextSkuFrom($this->used, 'pk-012')); }

    public function testKeepsAnotherSeriesSeparate(): void
    { $this->assertSame('GIFT-002', ProductClass::nextSkuFrom($this->used, 'GIFT-01')); }

    public function testWithNothingTypedUsesTheMostCommonSeries(): void
    { $this->assertSame('PK-015', ProductClass::nextSkuFrom($this->used)); }

    public function testStartsANewSeriesFromAPrefix(): void
    { $this->assertSame('VEG-001', ProductClass::nextSkuFrom($this->used, 'VEG-')); }
}
