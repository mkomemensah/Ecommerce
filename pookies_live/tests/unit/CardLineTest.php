<?php
// the one line on shop cards comes from the description if admin doesn't write one
class CardLineTest extends PookiesTestCase
{
    public function testAdminsOwnLineWins(): void
    { $this->assertSame('Crisp and chewy', ProductClass::cardLine('  Crisp and chewy ', 'Something else. More.')); }

    public function testFirstSentenceOfDescriptionIsUsed(): void
    { $this->assertSame('Gooey centre, golden edges.', ProductClass::cardLine('', "Gooey centre, golden edges. Baked\n daily in Accra.")); }

    public function testLongSentencesAreShortenedOnAWordBoundary(): void
    {
        $line = ProductClass::cardLine('', str_repeat('buttery ', 30) . 'end.');
        $this->assertLessThanOrEqual(120, mb_strlen($line));
        $this->assertStringEndsWith('buttery...', $line);
    }

    public function testEmptyDescriptionGivesEmptyLine(): void
    { $this->assertSame('', ProductClass::cardLine('', '   ')); }
}
