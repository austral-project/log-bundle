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

use Doctrine\DBAL\Connection;

/**
 * A connection where another process inserts the same row just before the insert of the test.
 */
final class RacingConnection extends Connection
{
  /**
   * {@inheritDoc}
   */
  public function insert(string $table, array $data, array $types = []): int|string
  {
    parent::insert($table, ['id' => 'other-process'] + $data, $types);

    return parent::insert($table, $data, $types);
  }
}
