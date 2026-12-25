<?php

declare(strict_types=1);

namespace MathPHP\Tests\Ast;

use MathPHP\Ast\Node;
use MathPHP\Ast\RationalLiteral;
use MathPHP\Parser\Lexer;
use MathPHP\Parser\Parser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RationalLiteralTest extends TestCase
{
    #[DataProvider('exactValues')]
    public function testReadsTheExactValue(string $expression, string $numerator, string $denominator): void
    {
        self::assertSame(
            [$numerator, $denominator],
            RationalLiteral::fromNodeAsStrings(self::parse($expression)),
        );
    }

    /**
     * Every value was checked against 80-digit arithmetic.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function exactValues(): iterable
    {
        yield '1/3+2^3' => ['1/3+2^3', '25', '3'];
        yield '-(0.125)' => ['-(0.125)', '-1', '8'];
        yield '2.5e-3*4' => ['2.5e-3*4', '1', '100'];
        yield '7%-3' => ['7%-3', '1', '1'];
        yield '(2/3)^-3' => ['(2/3)^-3', '27', '8'];
        yield '9223372036854775807+1' => ['9223372036854775807+1', '9223372036854775808', '1'];
        yield '1/9223372036854775808' => ['1/9223372036854775808', '1', '9223372036854775808'];
        yield '20!/18!' => ['20!/18!', '380', '1'];
        yield 'hypot(3,4)' => ['hypot(3,4)', '5', '1'];
        yield 'min(2/3,0.7)' => ['min(2/3,0.7)', '2', '3'];
        yield 'max(-1/2,-2/3)' => ['max(-1/2,-2/3)', '-1', '2'];
        yield 'gcd(84,-36)' => ['gcd(84,-36)', '12', '1'];
        yield 'lcm(4,6)' => ['lcm(4,6)', '12', '1'];
        yield 'binomial(10,3)' => ['binomial(10,3)', '120', '1'];
        yield 'permutation(5,2)' => ['permutation(5,2)', '20', '1'];
        yield 'doublefactorial(7)' => ['doublefactorial(7)', '105', '1'];
        yield 'floor(-7/2)' => ['floor(-7/2)', '-4', '1'];
        yield 'ceil(-7/2)' => ['ceil(-7/2)', '-3', '1'];
        yield 'round(-7/2)' => ['round(-7/2)', '-4', '1'];
        yield 'trunc(-7/2)' => ['trunc(-7/2)', '-3', '1'];
        yield 'abs(-2/5)' => ['abs(-2/5)', '2', '5'];
        yield 'sign(-2/5)' => ['sign(-2/5)', '-1', '1'];
        yield 'sqrt(9/4)' => ['sqrt(9/4)', '3', '2'];
        yield 'sqrt(100000000000000000000)' => ['sqrt(100000000000000000000)', '10000000000', '1'];
        yield 'cbrt(-27/8)' => ['cbrt(-27/8)', '-3', '2'];
        yield 'root(16,4)' => ['root(16,4)', '2', '1'];
        yield 'root(-8,-3)' => ['root(-8,-3)', '-1', '2'];
        yield 'sin(pi/6)' => ['sin(pi/6)', '1', '2'];
        yield 'sin(-pi/2)' => ['sin(-pi/2)', '-1', '1'];
        yield 'cos(2*pi/3)' => ['cos(2*pi/3)', '-1', '2'];
        yield 'sec(pi/3)' => ['sec(pi/3)', '2', '1'];
        yield 'csc(-5*pi/6)' => ['csc(-5*pi/6)', '-2', '1'];
        yield 'tan(3*pi/4)' => ['tan(3*pi/4)', '-1', '1'];
        yield 'cot(pi/4)' => ['cot(pi/4)', '1', '1'];
        yield 'sinc(3*pi)' => ['sinc(3*pi)', '0', '1'];
        yield 'exp(ln(7/3))' => ['exp(ln(7/3))', '7', '3'];
        yield 'expm1(ln(7/3))' => ['expm1(ln(7/3))', '4', '3'];
        yield 'sinh(ln(2))' => ['sinh(ln(2))', '3', '4'];
        yield 'cosh(ln(2))' => ['cosh(ln(2))', '5', '4'];
        yield 'tanh(ln(2))' => ['tanh(ln(2))', '3', '5'];
        yield 'sech(ln(2))' => ['sech(ln(2))', '4', '5'];
        yield 'csch(ln(2))' => ['csch(ln(2))', '4', '3'];
        yield 'coth(ln(2))' => ['coth(ln(2))', '5', '3'];
        yield 'ln(exp(5/7))' => ['ln(exp(5/7))', '5', '7'];
        yield 'log2(2^(3/5))' => ['log2(2^(3/5))', '3', '5'];
        yield 'log10(10^-4)' => ['log10(10^-4)', '-4', '1'];
        yield 'log(3^(2/9),3)' => ['log(3^(2/9),3)', '2', '9'];
        yield 'gamma(6)' => ['gamma(6)', '120', '1'];
        yield 'lgamma(2)' => ['lgamma(2)', '0', '1'];
        yield 'zeta(0)' => ['zeta(0)', '-1', '2'];
        yield 'zeta(-3)' => ['zeta(-3)', '1', '120'];
        yield 'zeta(-17)' => ['zeta(-17)', '-43867', '14364'];
        yield 'zeta(-4)' => ['zeta(-4)', '0', '1'];
        yield 'beta(3,4)' => ['beta(3,4)', '1', '60'];
        yield 'beta(2,1/2)' => ['beta(2,1/2)', '4', '3'];
        yield 'besselj(0,0)' => ['besselj(0,0)', '1', '1'];
        yield 'besseli(3,0)' => ['besseli(3,0)', '0', '1'];
        yield 'gammainc(1,ln(4))' => ['gammainc(1,ln(4))', '3', '4'];
        yield 'gammaincc(1,ln(4))' => ['gammaincc(1,ln(4))', '1', '4'];
        yield 'betainc(2,3,1/4)' => ['betainc(2,3,1/4)', '67', '256'];
        yield 'betaincc(2,3,1/4)' => ['betaincc(2,3,1/4)', '189', '256'];
        yield 'betainc(1,3,1/4)' => ['betainc(1,3,1/4)', '37', '64'];
        yield 'betaincinv(2,1,4/9)' => ['betaincinv(2,1,4/9)', '2', '3'];
        yield 'betainccinv(1,2,4/9)' => ['betainccinv(1,2,4/9)', '1', '3'];
        yield 'gammainc(3,gammaincinv(3,2/7))' => ['gammainc(3,gammaincinv(3,2/7))', '2', '7'];
        yield 'gammaincc(3,gammaincinv(3,2/7))' => ['gammaincc(3,gammaincinv(3,2/7))', '5', '7'];
        yield 'betainc(2,5,betaincinv(2,5,2/7))' => ['betainc(2,5,betaincinv(2,5,2/7))', '2', '7'];
        yield 'erf(erfinv(-2/7))' => ['erf(erfinv(-2/7))', '-2', '7'];
        yield 'erfc(erfcinv(9/7))' => ['erfc(erfcinv(9/7))', '9', '7'];
    }

    #[DataProvider('expressionsWithoutAnExactValue')]
    public function testReportsNoExactValue(string $expression): void
    {
        self::assertNull(RationalLiteral::fromNodeAsStrings(self::parse($expression)));
    }

    /** @return iterable<string, array{string}> */
    public static function expressionsWithoutAnExactValue(): iterable
    {
        yield 'cosecant pole' => ['csc(pi)'];
        yield 'secant pole' => ['sec(pi/2)'];
        yield 'cotangent pole' => ['cot(0*pi)'];
        yield 'tangent pole' => ['tan(pi/2)'];
        yield 'division by zero' => ['1/0'];
        yield 'irrational root' => ['sqrt(2)'];
        yield 'irrational call' => ['exp(1)'];
        yield 'constant' => ['pi'];
    }

    /** @param array{bool, bool}|null $parity */
    #[DataProvider('parities')]
    public function testReadsTheReducedParity(string $expression, ?array $parity): void
    {
        self::assertSame($parity, RationalLiteral::reducedParity(self::parse($expression)));
    }

    /** @return iterable<string, array{string, array{bool, bool}|null}> */
    public static function parities(): iterable
    {
        yield 'odd over odd' => ['3/9', [true, true]];
        yield 'even over odd' => ['4/6', [false, true]];
        yield 'odd over even' => ['3/6', [true, false]];
        yield 'zero' => ['0', [false, true]];
        yield 'beyond native integers' => ['18446744073709551616/3', [false, true]];
        yield 'irrational' => ['sqrt(2)', null];
    }

    public function testReadsMultiplesOfAConstantWithAnOffset(): void
    {
        self::assertSame(
            [['-3', '2'], ['1', '4']],
            RationalLiteral::piAffineAsStrings(self::parse('1/4-3*pi/2')),
        );
        self::assertSame(
            [['2', '1'], ['-2', '1']],
            RationalLiteral::eAffineAsStrings(self::parse('2*(e-1)')),
        );
        self::assertSame(
            [['1', '3'], ['0', '1']],
            RationalLiteral::phiAffineAsStrings(self::parse('phi/3')),
        );
    }

    private static function parse(string $expression): Node
    {
        return (new Parser((new Lexer($expression))->tokenize()))->parse();
    }
}
