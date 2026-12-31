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

namespace Austral\LogBundle\Repository;

use Austral\EntityBundle\Repository\EntityRepository;
use Austral\LogBundle\Entity\Interfaces\AntispamRejectionInterface;

/**
 * Austral Antispam Rejection Repository.
 *
 * @extends EntityRepository<AntispamRejectionInterface>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class AntispamRejectionRepository extends EntityRepository
{
}
