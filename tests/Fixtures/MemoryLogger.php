<?php

/*
 * This file is part of the Austral Log Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Austral\LogBundle\Tests\Fixtures;

use Psr\Log\AbstractLogger;

/**
 * A logger that keeps its records.
 */
final class MemoryLogger extends AbstractLogger
{
  /**
   * @var list<array{level: mixed, message: string, context: array<string, mixed>}>
   */
  public array $records = [];

  /**
   * @param mixed                $level
   * @param string|\Stringable   $message
   * @param array<string, mixed> $context
   */
  public function log($level, string|\Stringable $message, array $context = []): void
  {
    $this->records[] = ['level' => $level, 'message' => (string) $message, 'context' => $context];
  }
}
