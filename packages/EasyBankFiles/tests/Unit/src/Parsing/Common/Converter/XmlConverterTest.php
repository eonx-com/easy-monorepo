<?php
declare(strict_types=1);

namespace EonX\EasyBankFiles\Tests\Unit\Parsing\Common\Converter;

use EonX\EasyBankFiles\Parsing\Common\Converter\XmlConverter;
use EonX\EasyBankFiles\Parsing\Common\Exception\InvalidXmlException;
use EonX\EasyBankFiles\Parsing\Common\Exception\InvalidXmlTagException;
use EonX\EasyBankFiles\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use UnexpectedValueException;

#[CoversClass(XmlConverter::class)]
final class XmlConverterTest extends AbstractUnitTestCase
{
    private const string SAMPLE_XML = <<<'XML'
<Root type="info">
    <Name code="1"> Some name </Name>
    <Enabled>TRUE</Enabled>
    <Disabled>false</Disabled>
    <Item>first</Item>
    <Item id="2">second</Item>
    <Data><![CDATA[A & B]]></Data>
    <Empty/>
    <Nested id="3">some text<Child>some child</Child></Nested>
</Root>
XML;

    /**
     * @see testArrayToXmlThrowsExceptionOnInvalidName
     */
    public static function provideInvalidNames(): iterable
    {
        yield 'root node' => [
            'array' => [],
            'rootNode' => '1root',
            'expectedMessage' => 'RootNode 1root is not a valid xml tag',
        ];
        yield 'root node in the array' => [
            'array' => [
                '@rootNode' => '1root',
            ],
            'rootNode' => null,
            'expectedMessage' => 'RootNode 1root is not a valid xml tag',
        ];
        yield 'node' => [
            'array' => [
                '1node' => 'some-value',
            ],
            'rootNode' => null,
            'expectedMessage' => 'Node name is invalid for "1node" in node "data"',
        ];
        yield 'attribute' => [
            'array' => [
                'node' => [
                    '@attributes' => [
                        '1attribute' => 'some-value',
                    ],
                ],
            ],
            'rootNode' => null,
            'expectedMessage' => 'Attribute name is invalid for "1attribute" in node "node"',
        ];
    }

    /**
     * @see testXmlToArrayThrowsExceptionOnInvalidXml
     */
    public static function provideInvalidXml(): iterable
    {
        yield 'empty string' => [
            'xml' => '',
            'expectedMessage' => 'XML can not be converted: empty string given',
        ];
        yield 'node without a closing tag' => [
            'xml' => '<Root><Name></Root>',
            'expectedMessage' => 'XML can not be converted: invalid or contains invalid tag',
        ];
    }

    /**
     * @see testArrayToXmlSetsRootNode
     */
    public static function provideRootNodes(): iterable
    {
        yield 'default' => [
            'array' => [],
            'rootNode' => null,
            'expectedRootNode' => 'data',
        ];
        yield 'from the array' => [
            'array' => [
                '@rootNode' => 'array-root',
            ],
            'rootNode' => null,
            'expectedRootNode' => 'array-root',
        ];
        yield 'argument wins over the array' => [
            'array' => [
                '@rootNode' => 'array-root',
            ],
            'rootNode' => 'argument-root',
            'expectedRootNode' => 'argument-root',
        ];
    }

    public function testArrayToXmlConvertsAllValueTypes(): void
    {
        $xml = new XmlConverter()
            ->arrayToXml([
                'enabled' => true,
                'disabled' => false,
                'amount' => 100,
                'rate' => 1.5,
                'name' => 'A & <B>',
                'items' => [
                    'item' => ['first', 'second'],
                ],
                'node' => [
                    '@attributes' => [
                        'id' => 10,
                        'active' => true,
                    ],
                    '@value' => 'some-value',
                ],
                'empty' => [],
            ]);

        $expectedXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<data>
  <enabled>true</enabled>
  <disabled>false</disabled>
  <amount>100</amount>
  <rate>1.5</rate>
  <name><![CDATA[A & <B>]]></name>
  <items>
    <item>first</item>
    <item>second</item>
  </items>
  <node id="10" active="true">some-value</node>
  <empty/>
</data>

XML;
        self::assertSame($expectedXml, $xml);
    }

    #[DataProvider('provideRootNodes')]
    public function testArrayToXmlSetsRootNode(array $array, ?string $rootNode, string $expectedRootNode): void
    {
        $xml = new XmlConverter()
            ->arrayToXml($array, $rootNode);

        self::assertSame("<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<{$expectedRootNode}/>\n", $xml);
    }

    #[DataProvider('provideInvalidNames')]
    public function testArrayToXmlThrowsExceptionOnInvalidName(
        array $array,
        ?string $rootNode,
        string $expectedMessage,
    ): void {
        $this->expectException(InvalidXmlTagException::class);
        $this->expectExceptionMessage($expectedMessage);

        new XmlConverter()
            ->arrayToXml($array, $rootNode);
    }

    public function testArrayToXmlThrowsExceptionOnNonScalarValue(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Value must be scalar.');

        new XmlConverter()
            ->arrayToXml([
                'node' => null,
            ]);
    }

    public function testXmlToArrayReturnsAttributes(): void
    {
        $array = new XmlConverter()
            ->xmlToArray(self::SAMPLE_XML);

        self::assertSame([
            'Name' => [
                '@value' => 'Some name',
                '@attributes' => [
                    'code' => '1',
                ],
            ],
            'Enabled' => [
                '@value' => true,
            ],
            'Disabled' => [
                '@value' => false,
            ],
            'Item' => [
                [
                    '@value' => 'first',
                ],
                [
                    '@value' => 'second',
                    '@attributes' => [
                        'id' => '2',
                    ],
                ],
            ],
            'Data' => [
                '@value' => 'A & B',
            ],
            'Empty' => [
                '@value' => '',
            ],
            'Nested' => [
                '@value' => 'some text',
                'Child' => [
                    '@value' => 'some child',
                ],
                '@attributes' => [
                    'id' => '3',
                ],
            ],
            '@attributes' => [
                'type' => 'info',
            ],
            '@rootNode' => 'Root',
        ], $array);
    }

    public function testXmlToArraySkipsAttributes(): void
    {
        $array = new XmlConverter()
            ->xmlToArray(self::SAMPLE_XML, false);

        self::assertSame([
            'Name' => 'Some name',
            'Enabled' => true,
            'Disabled' => false,
            'Item' => ['first', 'second'],
            'Data' => 'A & B',
            'Empty' => '',
            'Nested' => [
                '@value' => 'some text',
                'Child' => 'some child',
            ],
            '@rootNode' => 'Root',
        ], $array);
    }

    public function testXmlToArraySkipsAttributesOfEmptyRootNode(): void
    {
        $array = new XmlConverter()
            ->xmlToArray('<Root type="info"/>', false);

        self::assertSame([
            '@rootNode' => 'Root',
        ], $array);
    }

    #[DataProvider('provideInvalidXml')]
    public function testXmlToArrayThrowsExceptionOnInvalidXml(string $xml, string $expectedMessage): void
    {
        $this->expectException(InvalidXmlException::class);
        $this->expectExceptionMessage($expectedMessage);

        new XmlConverter()
            ->xmlToArray($xml);
    }
}
