<?php

declare(strict_types=1);

namespace MathPHP\Tests\Evaluation;

use MathPHP\Configuration\EvaluationOptions;
use MathPHP\Function\FunctionDefinition;
use MathPHP\Function\FunctionRegistry;
use MathPHP\Math;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Counts work instead of measuring time: each call node must run once, however
 * deeply the numerically stabilized forms are nested.
 */
final class EvaluationCostTest extends TestCase
{
    private const NESTING = 10;

    #[DataProvider('stabilizedShapes')]
    public function testNestedStabilizedFormsEvaluateEachNodeOnce(string $template): void
    {
        $calls = 0;
        $functions = FunctionRegistry::defaults()->with(new FunctionDefinition(
            'probe',
            1,
            1,
            static function (array $arguments) use (&$calls): int|float {
                ++$calls;

                return $arguments[0];
            },
        ));

        $expression = 'probe(y)';
        for ($level = 0; $level < self::NESTING; ++$level) {
            $expression = \str_replace('#', $expression, $template);
        }

        Math::evaluate(
            $expression,
            ['x' => 1.5, 'y' => 0.3],
            new EvaluationOptions(functions: $functions),
        );

        self::assertSame(1, $calls);
    }

    /** @return iterable<string, array{string}> */
    public static function stabilizedShapes(): iterable
    {
        yield 'nested difference' => ['((x+#*2)-x)'];
        yield 'inverse cosine offset' => ['(1-acos(1-#/99))'];
        yield 'unit function difference' => ['(cosh(#/9)-1)'];
    }

    public function testNestedAdditiveCancellationStaysWithinLinearWork(): void
    {
        $expression = 'y';
        for ($level = 0; $level < 24; ++$level) {
            $expression = '((' . $expression . ')*1+x-x)';
        }

        self::assertSame(0.25, Math::evaluate($expression, ['x' => 1.5, 'y' => 0.25]));
    }
}
