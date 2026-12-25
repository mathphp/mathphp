<?php

declare(strict_types=1);

namespace MathPHP\Tests\Parser;

use MathPHP\Exception\ParseException;
use MathPHP\Math;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PrefixNotationTest extends TestCase
{
    #[DataProvider('functionPowers')]
    public function testReadsPowersBetweenAFunctionAndItsArgument(string $expression, float $expected): void
    {
        self::assertEqualsWithDelta($expected, Math::evaluate($expression), 1e-14);
    }

    /** @return iterable<string, array{string, float}> */
    public static function functionPowers(): iterable
    {
        yield 'caret power' => ['sin^2(0.5)', \sin(0.5) ** 2];
        yield 'superscript power' => ['sin² 0.5', \sin(0.5) ** 2];
        yield 'signed power' => ['sin^+2(1)', \sin(1.0) ** 2];
        yield 'fractional power' => ['sin^2.5(1)', \sin(1.0) ** 2.5];
        yield 'negative power' => ['sin^-2(0.5)', \sin(0.5) ** -2];
        yield 'inside an exponent' => ['2^sin^2(1)', 2.0 ** (\sin(1.0) ** 2)];
        yield 'inverse with a caret' => ['sin^-1(0.5)', \asin(0.5)];
        yield 'inverse with superscripts' => ['sin⁻¹ 0.5', \asin(0.5)];
        yield 'inverse hyperbolic function' => ['sinh^-1(1)', \asinh(1.0)];
        yield 'inverse tangent' => ['tan^-1(1)', \M_PI_4];
        yield 'inverse of the exponential' => ['exp^-1(2)', \log(2.0)];
        yield 'inverse of the logarithm' => ['ln^-1(1)', \M_E];
        yield 'reciprocal without an inverse' => ['abs^-1(4)', 0.25];
    }

    #[DataProvider('radicalsAndArguments')]
    public function testReadsArgumentsWithoutParentheses(string $expression, float $expected): void
    {
        self::assertEqualsWithDelta($expected, Math::evaluate($expression), 1e-14);
    }

    /** @return iterable<string, array{string, float}> */
    public static function radicalsAndArguments(): iterable
    {
        yield 'cube root' => ['³√-27', -3.0];
        yield 'negative index' => ['⁻²√4', 0.5];
        yield 'radical before a quotient' => ['³√8/2', 1.0];
        yield 'function of a radical' => ['sin√4', \sin(2.0)];
        yield 'function of a function' => ['sin cos 1', \sin(\cos(1.0))];
        yield 'function of an absolute value' => ['cos|-1|', \cos(1.0)];
        yield 'function of a signed number' => ['sin -1', -\sin(1.0)];
        yield 'argument ends before a product' => ['sin 2*3', \sin(2.0) * 3.0];
    }

    public function testRejectsAZeroRadicalIndex(): void
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('nonzero integer');
        Math::evaluate('⁰√4');
    }

    public function testRequiresParenthesesAfterSqrtBeforeANumber(): void
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('require parentheses');
        Math::evaluate('sqrt 4');
    }
}
