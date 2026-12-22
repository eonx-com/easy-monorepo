<?php
declare(strict_types=1);

namespace EonX\EasyBankFiles\Tests\Unit\Parsing\Brf\ValueObject;

use EonX\EasyBankFiles\Parsing\Brf\Exception\InvalidSignFieldException;
use EonX\EasyBankFiles\Parsing\Brf\ValueObject\TrailerRecord;
use EonX\EasyBankFiles\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[CoversClass(TrailerRecord::class)]
final class TrailerRecordTest extends AbstractUnitTestCase
{
    /**
     * @see testShouldReturnAmountForSignCode
     */
    public static function provideSignCodes(): iterable
    {
        yield '{' => [
            'signCode' => '{',
            'expectedAmount' => '120',
            'expectedType' => 'credit',
        ];
        yield 'A' => [
            'signCode' => 'A',
            'expectedAmount' => '121',
            'expectedType' => 'credit',
        ];
        yield 'B' => [
            'signCode' => 'B',
            'expectedAmount' => '122',
            'expectedType' => 'credit',
        ];
        yield 'C' => [
            'signCode' => 'C',
            'expectedAmount' => '123',
            'expectedType' => 'credit',
        ];
        yield 'D' => [
            'signCode' => 'D',
            'expectedAmount' => '124',
            'expectedType' => 'credit',
        ];
        yield 'E' => [
            'signCode' => 'E',
            'expectedAmount' => '125',
            'expectedType' => 'credit',
        ];
        yield 'F' => [
            'signCode' => 'F',
            'expectedAmount' => '126',
            'expectedType' => 'credit',
        ];
        yield 'G' => [
            'signCode' => 'G',
            'expectedAmount' => '127',
            'expectedType' => 'credit',
        ];
        yield 'H' => [
            'signCode' => 'H',
            'expectedAmount' => '128',
            'expectedType' => 'credit',
        ];
        yield 'I' => [
            'signCode' => 'I',
            'expectedAmount' => '129',
            'expectedType' => 'credit',
        ];
        yield '}' => [
            'signCode' => '}',
            'expectedAmount' => '120',
            'expectedType' => 'debit',
        ];
        yield 'J' => [
            'signCode' => 'J',
            'expectedAmount' => '121',
            'expectedType' => 'debit',
        ];
        yield 'K' => [
            'signCode' => 'K',
            'expectedAmount' => '122',
            'expectedType' => 'debit',
        ];
        yield 'L' => [
            'signCode' => 'L',
            'expectedAmount' => '123',
            'expectedType' => 'debit',
        ];
        yield 'M' => [
            'signCode' => 'M',
            'expectedAmount' => '124',
            'expectedType' => 'debit',
        ];
        yield 'N' => [
            'signCode' => 'N',
            'expectedAmount' => '125',
            'expectedType' => 'debit',
        ];
        yield 'O' => [
            'signCode' => 'O',
            'expectedAmount' => '126',
            'expectedType' => 'debit',
        ];
        yield 'P' => [
            'signCode' => 'P',
            'expectedAmount' => '127',
            'expectedType' => 'debit',
        ];
        yield 'Q' => [
            'signCode' => 'Q',
            'expectedAmount' => '128',
            'expectedType' => 'debit',
        ];
        yield 'R' => [
            'signCode' => 'R',
            'expectedAmount' => '129',
            'expectedType' => 'debit',
        ];
    }

    /**
     * @throws \EonX\EasyBankFiles\Parsing\Brf\Exception\InvalidSignFieldException
     */
    #[DataProvider('provideSignCodes')]
    #[Group('Brf-Trailer')]
    public function testShouldReturnAmountForSignCode(
        string $signCode,
        string $expectedAmount,
        string $expectedType,
    ): void {
        $trailer = new TrailerRecord([
            'settlementAmount' => '00000000000012' . $signCode,
        ]);

        self::assertSame([
            'amount' => $expectedAmount,
            'type' => $expectedType,
        ], $trailer->getSettlementAmount());
    }

    /**
     * Should return amount of error corrections.
     *
     * @throws \EonX\EasyBankFiles\Parsing\Brf\Exception\InvalidSignFieldException
     */
    #[Group('Brf-Trailer')]
    public function testShouldReturnAmountOfErrorCorrections(): void
    {
        $expected = [
            'amount' => '2000',
            'type' => 'credit',
        ];

        $trailer = new TrailerRecord([
            'amountOfErrorCorrections' => '00000000000200{',
        ]);

        self::assertSame($expected, $trailer->getAmountOfErrorCorrections());
    }

    /**
     * Should return amount of payments.
     *
     * @throws \EonX\EasyBankFiles\Parsing\Brf\Exception\InvalidSignFieldException
     */
    #[Group('Brf-Trailer')]
    public function testShouldReturnAmountOfPayments(): void
    {
        $expected = [
            'amount' => '12015',
            'type' => 'credit',
        ];

        $trailer = new TrailerRecord([
            'amountOfPayments' => '00000000001201E',
        ]);

        self::assertSame($expected, $trailer->getAmountOfPayments());
    }

    /**
     * Should return amount of payments.
     *
     * @throws \EonX\EasyBankFiles\Parsing\Brf\Exception\InvalidSignFieldException
     */
    #[Group('Brf-Trailer')]
    public function testShouldReturnAmountOfReversals(): void
    {
        $expected = [
            'amount' => '12517',
            'type' => 'credit',
        ];

        $trailer = new TrailerRecord([
            'amountOfReversals' => '00000000001251G',
        ]);

        self::assertSame($expected, $trailer->getAmountOfReversals());
    }

    /**
     * Should return number of error corrections.
     *
     * @throws \EonX\EasyBankFiles\Parsing\Brf\Exception\InvalidSignFieldException
     */
    #[Group('Brf-Trailer')]
    public function testShouldReturnNumberOfErrorCorrections(): void
    {
        $expected = [
            'amount' => '10',
            'type' => 'credit',
        ];

        $trailer = new TrailerRecord([
            'numberOfErrorCorrections' => '00000001{',
        ]);

        self::assertCount(2, $trailer->getNumberOfErrorCorrections());
        self::assertSame($expected, $trailer->getNumberOfErrorCorrections());
    }

    /**
     * Should return number of payments.
     *
     * @throws \EonX\EasyBankFiles\Parsing\Brf\Exception\InvalidSignFieldException
     */
    #[Group('Brf-Trailer')]
    public function testShouldReturnNumberOfPayments(): void
    {
        $expected = [
            'amount' => '34',
            'type' => 'credit',
        ];

        $trailer = new TrailerRecord([
            'numberOfPayments' => '00000003D',
        ]);

        self::assertCount(2, $trailer->getNumberOfPayments());
        self::assertSame($expected, $trailer->getNumberOfPayments());
    }

    /**
     * Should return number of reversals.
     *
     * @throws \EonX\EasyBankFiles\Parsing\Brf\Exception\InvalidSignFieldException
     */
    #[Group('Brf-Trailer')]
    public function testShouldReturnNumberOfReversals(): void
    {
        $expected = [
            'amount' => '20',
            'type' => 'credit',
        ];

        $trailer = new TrailerRecord([
            'numberOfReversals' => '00000002{',
        ]);

        self::assertCount(2, $trailer->getNumberOfReversals());
        self::assertSame($expected, $trailer->getNumberOfReversals());
    }

    /**
     * Should throw exception if sign field is not found.
     *
     * @throws \EonX\EasyBankFiles\Parsing\Brf\Exception\InvalidSignFieldException
     */
    #[Group('Brf-Trailer')]
    public function testShouldThrowExceptionIfSignedFileNotFound(): void
    {
        $this->expectException(InvalidSignFieldException::class);

        $trailer = new TrailerRecord([
            'amountOfErrorCorrections' => '00000000000200W',
        ]);

        $trailer->getAmountOfErrorCorrections();
    }
}
