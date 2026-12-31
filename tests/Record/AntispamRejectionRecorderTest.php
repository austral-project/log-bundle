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

namespace Austral\LogBundle\Tests\Record;

use Austral\LogBundle\Entity\AntispamRejection as BaseAntispamRejection;
use Austral\LogBundle\Record\AntispamRejectionRecorder;
use Austral\LogBundle\Tests\Fixtures\Entity\AntispamRejection;
use Austral\LogBundle\Tests\Fixtures\LogKit;
use Austral\LogBundle\Tests\Fixtures\MemoryLogger;
use Austral\LogBundle\Tests\Fixtures\RacingConnection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;

final class AntispamRejectionRecorderTest extends TestCase
{
  public function testTheRejectionsOfADayAreCounted(): void
  {
    $kit = new LogKit();
    self::assertTrue($kit->rejectionRecorder->record('contact', 'honeypot', '192.0.2.0', new \DateTimeImmutable('2026-11-26 10:00:00')));
    self::assertTrue($kit->rejectionRecorder->record('contact', 'honeypot', '192.0.2.0', new \DateTimeImmutable('2026-11-26 11:00:00')));
    self::assertTrue($kit->rejectionRecorder->record('contact', 'honeypot', '192.0.2.0', new \DateTimeImmutable('2026-11-26 12:30:00')));

    self::assertCount(1, $kit->rejections());
    $rejection = $kit->rejections()[0];
    self::assertSame('contact', $rejection->getForm());
    self::assertSame('honeypot', $rejection->getLayer());
    self::assertSame('192.0.2.0', $rejection->getIp());
    self::assertSame('2026-11-26', $rejection->getDay()->format('Y-m-d'));
    self::assertSame(3, $rejection->getCount());
    self::assertSame('2026-11-26 10:00:00', $rejection->getFirstSeen()->format('Y-m-d H:i:s'));
    self::assertSame('2026-11-26 12:30:00', $rejection->getLastSeen()->format('Y-m-d H:i:s'));
    self::assertSame(['id', 'form', 'layer', 'ip', 'day', 'count', 'firstSeen', 'lastSeen'], array_keys($rejection->arrayObject()));
  }

  public function testOneLineByFormLayerIpAndDay(): void
  {
    $kit = new LogKit();
    $day = new \DateTimeImmutable('2026-11-26 10:00:00');
    $kit->rejectionRecorder->record('contact', 'honeypot', '192.0.2.0', $day);
    $kit->rejectionRecorder->record('newsletter', 'honeypot', '192.0.2.0', $day);
    $kit->rejectionRecorder->record('contact', 'token', '192.0.2.0', $day);
    $kit->rejectionRecorder->record('contact', 'honeypot', '198.51.100.0', $day);
    $kit->rejectionRecorder->record('contact', 'honeypot', '192.0.2.0', $day->modify('+1 day'));

    self::assertCount(5, $kit->rejections());
  }

  public function testTheRejectionsWithoutIpAreCountedTogether(): void
  {
    $kit = new LogKit();
    $kit->rejectionRecorder->record('contact', 'honeypot', null, new \DateTimeImmutable('2026-11-26 10:00:00'));
    $kit->rejectionRecorder->record('contact', 'honeypot', null, new \DateTimeImmutable('2026-11-26 11:00:00'));

    self::assertCount(1, $kit->rejections());
    self::assertNull($kit->rejections()[0]->getIp());
    self::assertSame(2, $kit->rejections()[0]->getCount());
  }

  public function testTheNameOfTheFormIsCut(): void
  {
    $kit = new LogKit();
    $kit->rejectionRecorder->record(str_repeat('é', 300), 'honeypot', null, new \DateTimeImmutable());
    $kit->rejectionRecorder->record(str_repeat('é', 300), 'honeypot', null, new \DateTimeImmutable());

    self::assertCount(1, $kit->rejections());
    self::assertSame(str_repeat('é', BaseAntispamRejection::FORM_LENGTH), $kit->rejections()[0]->getForm());
  }

  public function testTheRejectionIsSavedWhenTheTransactionOfTheApplicationIsRolledBack(): void
  {
    $kit = new LogKit();
    $connection = $kit->doctrine->getConnection();
    $connection->beginTransaction();
    // A transaction of SQLite takes its lock with its first write only
    $kit->rejectionRecorder->record('contact', 'honeypot', null, new \DateTimeImmutable());
    $connection->rollBack();

    self::assertCount(1, $kit->rejections());
  }

  public function testTheSameRejectionInsertedByAnotherProcessIsUpdated(): void
  {
    $kit = new LogKit();
    $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $kit->path, 'wrapperClass' => RacingConnection::class]);
    $recorder = new AntispamRejectionRecorder($connection, $kit->registry, AntispamRejection::class);

    self::assertTrue($recorder->record('contact', 'honeypot', '192.0.2.0', new \DateTimeImmutable()));
    self::assertCount(1, $kit->rejections());
    self::assertSame('other-process', $kit->rejections()[0]->getId());
    self::assertSame(2, $kit->rejections()[0]->getCount());
    $connection->close();
  }

  public function testAMissingTableIsLoggedAndNotThrown(): void
  {
    $kit = new LogKit(withSchema: false);
    $logger = new MemoryLogger();
    $recorder = new AntispamRejectionRecorder($kit->logConnection, $kit->registry, AntispamRejection::class, $logger);

    self::assertFalse($recorder->record('contact', 'honeypot', '192.0.2.0', new \DateTimeImmutable()));
    self::assertCount(1, $logger->records);
    self::assertSame('error', $logger->records[0]['level']);
    self::assertInstanceOf(\Throwable::class, $logger->records[0]['context']['exception']);
    self::assertStringNotContainsString('192.0.2.0', $logger->records[0]['message'].$logger->records[0]['context']['exception']->getMessage());
    self::assertFalse($kit->rejectionRecorder->record('contact', 'honeypot', null, new \DateTimeImmutable()), 'Without logger.');
  }

  public function testAnEntityNotMappedIsNotThrown(): void
  {
    $kit = new LogKit();
    $recorder = new AntispamRejectionRecorder($kit->logConnection, $kit->registry, self::class);

    self::assertFalse($recorder->record('contact', 'honeypot', null, new \DateTimeImmutable()));
  }
}
