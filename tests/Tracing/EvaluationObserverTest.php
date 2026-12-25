<?php

declare(strict_types=1);

namespace MathPHP\Tests\Tracing;

use MathPHP\Ast\Node;
use MathPHP\Configuration\EvaluationOptions;
use MathPHP\Exception\EvaluationException;
use MathPHP\Function\FunctionDefinition;
use MathPHP\Function\FunctionRegistry;
use MathPHP\Math;
use MathPHP\Tracing\EvaluationObserver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EvaluationObserverTest extends TestCase
{
    public function testDefaultEvaluationDoesNotRequireAnObserver(): void
    {
        self::assertSame(20, Math::evaluate('(5*2)*2'));
    }

    public function testObserverCanBePassedWithoutVariables(): void
    {
        $observer = new class implements EvaluationObserver {
            public function evaluated(Node $node, int|float $result, int $depth): void
            {
            }
        };

        self::assertSame(20, Math::evaluateWithObserver('(5*2)*2', $observer));
    }

    public function testObserverIsStillRequired(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Math::evaluateWithObserver('1');
    }

    public function testObserverReceivesDeterministicPostOrderWithDepth(): void
    {
        $events = [];
        $observer = new class ($events) implements EvaluationObserver {
            /** @var list<array{expression: string, result: int|float, depth: int}> */
            private array $events;

            /** @param list<array{expression: string, result: int|float, depth: int}> $events */
            public function __construct(array &$events)
            {
                $this->events =& $events;
            }

            public function evaluated(Node $node, int|float $result, int $depth): void
            {
                $this->events[] = [
                    'expression' => $node instanceof \MathPHP\Ast\NumberNode
                        ? $node->literal
                        : 'span:' . $node->span()->start . '-' . $node->span()->end,
                    'result' => $result,
                    'depth' => $depth,
                ];
            }

            /** @return list<array{expression: string, result: int|float, depth: int}> */
            public function events(): array
            {
                return $this->events;
            }
        };

        self::assertSame(20, Math::evaluateWithObserver('(5*2)*2', [], $observer));
        $recordedEvents = $observer->events();
        self::assertSame(
            [5, 2, 10, 10, 2, 20],
            array_column($recordedEvents, 'result'),
        );
        self::assertSame(0, $recordedEvents[5]['depth']);
    }

    #[DataProvider('stabilizedExpressions')]
    public function testObservedResultIsIdenticalToEvaluate(string $expression): void
    {
        $variables = ['a' => 1.0E16, 'b' => 1.0];
        $observer = $this->recordingObserver();

        $expected = Math::evaluate($expression, $variables);

        self::assertSame($expected, Math::evaluateWithObserver($expression, $variables, $observer));
        self::assertSame($expected, \array_slice($observer->results, -1)[0] ?? null);
    }

    /** @return iterable<string, array{string}> */
    public static function stabilizedExpressions(): iterable
    {
        yield 'small cosh difference' => ['cosh(1e-9)-1'];
        yield 'small cosine difference' => ['1-cos(1e-9)'];
        yield 'small exponential difference' => ['exp(1e-12)-1'];
        yield 'additive cancellation' => ['(a+b)-a'];
        yield 'cancelled overflow' => ['1e308+1e308-1e308'];
        yield 'scaled quotient' => ['(1e308*10)/(1e308*10)'];
        yield 'scaled exponential quotient' => ['exp(800)/exp(799)'];
        yield 'logarithm near one' => ['log(1+1e-15,1+2e-15)'];
        yield 'inverse cosine near one' => ['acos(1-1e-18)'];
        yield 'scaled atan2' => ['atan2(1e308*10,1e308*10)'];
    }

    public function testObserverIsNotifiedOncePerEvaluatedNode(): void
    {
        $observer = $this->recordingObserver();

        Math::evaluateWithObserver('(a+b)-a', ['a' => 4, 'b' => 3], $observer);

        self::assertSame([4, 3, 7, 7, 4, 3], $observer->results);
    }

    public function testObserverSeesNodesCompletedBeforeAnError(): void
    {
        $observer = $this->recordingObserver();

        try {
            Math::evaluateWithObserver('(1+2)+missing+4', $observer);
            self::fail('Expected an unknown variable error.');
        } catch (EvaluationException $error) {
            self::assertSame('eval.unknown_variable', $error->errorCode());
        }

        self::assertSame([1, 2, 3, 3], $observer->results);
    }

    public function testCustomFunctionRunsOncePerCallNode(): void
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

        $result = Math::evaluateWithObserver(
            'cosh(probe(2))-1',
            [],
            $this->recordingObserver(),
            new EvaluationOptions(functions: $functions),
        );

        self::assertEqualsWithDelta(\cosh(2.0) - 1.0, $result, 1.0E-14);
        self::assertSame(1, $calls);
    }

    /** @return EvaluationObserver&object{results: list<int|float>} */
    private function recordingObserver(): EvaluationObserver
    {
        return new class implements EvaluationObserver {
            /** @var list<int|float> */
            public array $results = [];

            public function evaluated(Node $node, int|float $result, int $depth): void
            {
                $this->results[] = $result;
            }
        };
    }

    /** ERR-005: resolution and arity are checked before any argument runs. */
    #[DataProvider('rejectedCalls')]
    public function testArgumentsOfARejectedCallAreNeitherRunNorReported(string $expression, string $code): void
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
        $observer = $this->recordingObserver();

        try {
            Math::evaluateWithObserver($expression, [], $observer, new EvaluationOptions(functions: $functions));
            self::fail('The call must be rejected.');
        } catch (EvaluationException $error) {
            self::assertSame($code, $error->errorCode());
        }

        self::assertSame(0, $calls);
        self::assertSame([], $observer->results);
    }

    /** @return iterable<string, array{string, string}> */
    public static function rejectedCalls(): iterable
    {
        yield 'unknown function' => ['nope(probe(1))', 'eval.unknown_function'];
        yield 'wrong arity' => ['sin(probe(1), 2)', 'eval.arity'];
        yield 'nested in a rejected call' => ['sin(cos(probe(1)), 2)', 'eval.arity'];
    }
}
