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

namespace Austral\LogBundle\Purge;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Clock\ClockInterface;

/**
 * Austral Antispam Rejection Purger.
 *
 * Deletes the antispam rejections whose day is more than X days ago.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class AntispamRejectionPurger
{
  /**
   * AntispamRejectionPurger constructor
   *
   * @param ManagerRegistry     $doctrine
   * @param string              $rejectionClass
   * @param ClockInterface|null $clock
   */
  public function __construct(
    private readonly ManagerRegistry $doctrine,
    private readonly string $rejectionClass,
    private readonly ?ClockInterface $clock = null,
  ) {
  }

  /**
   * count
   * The rejections that purge() would delete.
   *
   * @param int $afterDays
   *
   * @return int
   */
  public function count(int $afterDays): int
  {
    $builder = $this->manager()->createQueryBuilder()->select('COUNT(rejection.id)')->from($this->rejectionClass, 'rejection');

    return (int) $this->purgeable($builder, $afterDays)->getQuery()->getSingleScalarResult();
  }

  /**
   * purge
   *
   * @param int $afterDays days since the day of the rejections (at least 1)
   *
   * @return int number of rejections deleted
   */
  public function purge(int $afterDays): int
  {
    $builder = $this->manager()->createQueryBuilder()->delete($this->rejectionClass, 'rejection');

    return (int) $this->purgeable($builder, $afterDays)->getQuery()->execute();
  }

  /**
   * purgeable
   *
   * @param QueryBuilder $builder
   * @param int          $afterDays
   *
   * @return QueryBuilder
   *
   * @throws \InvalidArgumentException
   */
  private function purgeable(QueryBuilder $builder, int $afterDays): QueryBuilder
  {
    if ($afterDays < 1)
    {
      throw new \InvalidArgumentException('The antispam rejections are purged at least 1 day after their day.');
    }

    return $builder
      ->where('rejection.day < :before')
      ->setParameter('before', ($this->clock?->now() ?? new \DateTimeImmutable())->modify("-{$afterDays} days"), Types::DATE_IMMUTABLE);
  }

  /**
   * manager
   *
   * @return EntityManagerInterface
   *
   * @throws \LogicException
   */
  private function manager(): EntityManagerInterface
  {
    $manager = $this->doctrine->getManagerForClass($this->rejectionClass);
    if (!$manager instanceof EntityManagerInterface)
    {
      throw new \LogicException(\sprintf('The entity "%s" of log-bundle is not mapped by Doctrine.', $this->rejectionClass));
    }

    return $manager;
  }
}
