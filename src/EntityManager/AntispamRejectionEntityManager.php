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

namespace Austral\LogBundle\EntityManager;

use Austral\EntityBundle\EntityManager\EntityManager;
use Austral\LogBundle\Repository\AntispamRejectionRepository;

/**
 * Austral Antispam Rejection Entity Manager.
 *
 * The rejections are created by the AntispamRejectionRecorder, never by this manager: it reads and deletes them.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @extends EntityManager<object>
 */
class AntispamRejectionEntityManager extends EntityManager
{
  /**
   * {@inheritDoc}
   */
  public function getRepository(?string $entity = null): ?AntispamRejectionRepository
  {
    return $this->repository instanceof AntispamRejectionRepository ? $this->repository : null;
  }
}
