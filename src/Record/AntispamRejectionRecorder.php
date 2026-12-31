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

namespace Austral\LogBundle\Record;

use Austral\LogBundle\Entity\AntispamRejection;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Austral Antispam Rejection Recorder.
 *
 * Counts a refused submission with plain SQL on the connection of the ErrorRecorder (austral.log.connection), out of the
 * transaction of the application: the row of the form, the layer, the IP and the day is updated; if there is none, it is
 * inserted (two processes that insert it at the same time: the second one updates it).
 *
 * It never throws: when the row is not saved (missing table, database down...), the reason is logged and the form
 * answers as usual.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class AntispamRejectionRecorder
{
  /**
   * AntispamRejectionRecorder constructor
   *
   * @param Connection           $connection     austral.log.connection
   * @param ManagerRegistry      $doctrine
   * @param string               $rejectionClass
   * @param LoggerInterface|null $logger
   */
  public function __construct(
    private readonly Connection $connection,
    private readonly ManagerRegistry $doctrine,
    private readonly string $rejectionClass,
    private readonly ?LoggerInterface $logger = null,
  ) {
  }

  /**
   * record
   *
   * @param string             $form
   * @param string             $layer
   * @param string|null        $ip    already masked
   * @param \DateTimeImmutable $date
   *
   * @return bool false when nothing was saved
   */
  public function record(string $form, string $layer, ?string $ip, \DateTimeImmutable $date): bool
  {
    try
    {
      $this->write(mb_substr($form, 0, AntispamRejection::FORM_LENGTH), $layer, $ip, $date);

      return true;
    }
    catch (\Throwable $exception)
    {
      $this->logger?->error('The antispam rejection was not saved in the database.', ['exception' => $exception]);

      return false;
    }
  }

  /**
   * write
   *
   * @param string             $form
   * @param string             $layer
   * @param string|null        $ip
   * @param \DateTimeImmutable $date
   *
   * @return void
   *
   * @throws \LogicException
   */
  private function write(string $form, string $layer, ?string $ip, \DateTimeImmutable $date): void
  {
    $table = $this->table();
    $fingerprint = hash('sha256', implode("\0", [$form, $layer, $ip ?? '', $date->format('Y-m-d')]));
    if ($this->update($table, $fingerprint, $date))
    {
      return;
    }
    try
    {
      $this->connection->insert($table, [
        'id' => Uuid::v7()->toRfc4122(),
        'fingerprint' => $fingerprint,
        'form' => $form,
        'layer' => $layer,
        'ip' => $ip,
        'day' => $date,
        'count' => 1,
        'first_seen' => $date,
        'last_seen' => $date,
      ], [
        'day' => Types::DATE_IMMUTABLE,
        'count' => ParameterType::INTEGER,
        'first_seen' => Types::DATETIME_IMMUTABLE,
        'last_seen' => Types::DATETIME_IMMUTABLE,
      ]);
    }
    catch (UniqueConstraintViolationException)
    {
      if (!$this->update($table, $fingerprint, $date))
      {
        throw new \LogicException('The antispam rejection inserted by another process was not found.');
      }
    }
  }

  /**
   * update
   * One more submission in the row, if it exists.
   *
   * @param string             $table
   * @param string             $fingerprint
   * @param \DateTimeImmutable $date
   *
   * @return bool
   *
   * @phpstan-impure
   */
  private function update(string $table, string $fingerprint, \DateTimeImmutable $date): bool
  {
    return 0 !== $this->connection->executeStatement(
      "UPDATE {$table} SET count = count + 1, last_seen = :date WHERE fingerprint = :fingerprint",
      ['date' => $date, 'fingerprint' => $fingerprint],
      ['date' => Types::DATETIME_IMMUTABLE],
    );
  }

  /**
   * table
   * The table of the entity of the application, read from its mapping.
   *
   * @return string
   *
   * @throws \LogicException
   */
  private function table(): string
  {
    $manager = $this->doctrine->getManagerForClass($this->rejectionClass);
    if (!$manager instanceof EntityManagerInterface)
    {
      throw new \LogicException(\sprintf('The entity "%s" of log-bundle is not mapped by Doctrine.', $this->rejectionClass));
    }

    return $manager->getConfiguration()->getQuoteStrategy()->getTableName($manager->getClassMetadata($this->rejectionClass), $this->connection->getDatabasePlatform());
  }
}
