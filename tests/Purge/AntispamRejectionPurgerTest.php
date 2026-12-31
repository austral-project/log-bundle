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

namespace Austral\LogBundle\Tests\Purge;

use Austral\LogBundle\Tests\Fixtures\LogKit;
use PHPUnit\Framework\TestCase;

final class AntispamRejectionPurgerTest extends TestCase
{
  public function testTheOldRejectionsAreDeleted(): void
  {
    // Today: 2026-11-26
    $kit = new LogKit();
    foreach (['2026-10-01 10:00:00', '2026-10-26 23:59:59', '2026-10-27 00:00:00', '2026-11-26 09:00:00'] as $date)
    {
      self::assertTrue($kit->rejectionRecorder->record('contact', 'honeypot', '192.0.2.0', new \DateTimeImmutable($date)));
    }

    self::assertSame(2, $kit->rejectionPurger->count(30));
    self::assertCount(4, $kit->rejections(), 'Counted, not deleted.');
    self::assertSame(2, $kit->rejectionPurger->purge(30));
    self::assertSame(['2026-11-26', '2026-10-27'], array_map(static fn ($rejection): string => $rejection->getDay()->format('Y-m-d'), $kit->rejections()));
    self::assertSame(0, $kit->rejectionPurger->purge(30));
  }

  public function testAtLeastOneDay(): void
  {
    $this->expectException(\InvalidArgumentException::class);
    new LogKit()->rejectionPurger->purge(0);
  }
}
