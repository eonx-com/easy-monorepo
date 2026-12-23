<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\ErrorCodes\Command;

use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class AnalyzeErrorCodesCommandTest extends AbstractApplicationTestCase
{
    /**
     * @see testExecute
     */
    public static function provideExecuteData(): iterable
    {
        yield 'Error codes from enums' => [
            'environment' => 'test',
            'expectedOutput' => <<<'OUTPUT'
                +------------------+------------------------+
                | Error code group | Next error code to use |
                +------------------+------------------------+
                | PaymentCard*     | 206                    |
                | RefundAmountToo* | 103                    |
                | User*            | 302                    |
                +------------------+------------------------+

                The error code for the new group is 400.


                OUTPUT,
        ];

        yield 'Error codes from interface' => [
            'environment' => 'error_codes_interface',
            'expectedOutput' => <<<'OUTPUT'
                +------------------+------------------------+
                | Error code group | Next error code to use |
                +------------------+------------------------+
                | ERROR_ORDER_*    | 24                     |
                | ERROR_PRODUCT_*  | 13                     |
                +------------------+------------------------+

                The error code for the new group is 30.


                OUTPUT,
        ];
    }

    #[DataProvider('provideExecuteData')]
    public function testExecute(string $environment, string $expectedOutput): void
    {
        self::bootKernel(['environment' => $environment]);

        $output = self::executeCommand('easy-error-handler:error-codes:analyze');

        self::assertSame($expectedOutput, $output);
    }
}
