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

namespace App\Entity\Austral\LogBundle;

use Austral\LogBundle\Entity\AntispamRejection as BaseAntispamRejection;
use Austral\LogBundle\Repository\AntispamRejectionRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Austral Antispam Rejection Entity.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[ORM\Table(name: 'austral_log_antispam_rejection')]
#[ORM\Index(name: 'austral_log_antispam_rejection_day', columns: ['day'])]
#[ORM\Index(name: 'austral_log_antispam_rejection_last_seen', columns: ['last_seen'])]
#[ORM\Entity(repositoryClass: AntispamRejectionRepository::class)]
class AntispamRejection extends BaseAntispamRejection
{
}
