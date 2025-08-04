<?php declare(strict_types=1);

namespace Mike4Git\ChainBundle\Tests\Executor;

use Mike4Git\ChainBundle\Executor\ChainExecutor;
use Mike4Git\ChainBundle\Registry\ChainHandlerRegistry;
use Mike4Git\ChainBundle\Handler\ChainHandlerInterface;
use Mike4Git\ChainBundle\Handler\Context\ChainHandlerContext;
use Mike4Git\ChainBundle\Tests\Handler\Context\SampleContext;
use PHPUnit\Framework\TestCase;

class ChainExecutorContextPropagationTest extends TestCase
{
    public function testContextFromHandlerIsPassedToNextHandler(): void
    {
        $registry = new ChainHandlerRegistry();
        $registry->addHandler('example', new class() implements ChainHandlerInterface {
            public function supports(ChainHandlerContext $context): bool
            {
                return $context instanceof SampleContext;
            }

            public function handle(ChainHandlerContext $context): ChainHandlerContext
            {
                return new SampleContext(strtoupper($context->getValue()));
            }
        }, 100);

        $registry->addHandler('example', new class() implements ChainHandlerInterface {
            public function supports(ChainHandlerContext $context): bool
            {
                return $context instanceof SampleContext && $context->getValue() === strtoupper($context->getValue());
            }

            public function handle(ChainHandlerContext $context): ChainHandlerContext
            {
                \assert($context instanceof SampleContext);
                $context->setValue($context->getValue() . ' APPENDED');

                return $context;
            }
        }, 50);

        $executor = new ChainExecutor($registry);
        $result = $executor->execute('example', new SampleContext('handle me'), false);

        self::assertSame('HANDLE ME APPENDED', $result->getValue());
    }
}
