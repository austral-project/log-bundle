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

namespace Austral\LogBundle\Entity\Interfaces;

use Austral\Contracts\Entity\EntityInterface;

/**
 * Austral Antispam Rejection Interface.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @extends EntityInterface<object>
 */
interface AntispamRejectionInterface extends EntityInterface
{
  /**
   * getFingerprint
   *
   * @return string
   */
  public function getFingerprint(): string;

  /**
   * getForm
   * Name of the form, or the block prefix of its type when it has no name.
   *
   * @return string
   */
  public function getForm(): string;

  /**
   * getLayer
   * Layer of the protection that refused the submissions (value of AntispamLayer of form-bundle).
   *
   * @return string
   */
  public function getLayer(): string;

  /**
   * getIp
   * IP of the visitor, masked by form-bundle; null when it is unknown.
   *
   * @return string|null
   */
  public function getIp(): ?string;

  /**
   * getDay
   *
   * @return \DateTimeImmutable
   */
  public function getDay(): \DateTimeImmutable;

  /**
   * getCount
   * Number of submissions refused in the day.
   *
   * @return int
   */
  public function getCount(): int;

  /**
   * getFirstSeen
   *
   * @return \DateTimeImmutable
   */
  public function getFirstSeen(): \DateTimeImmutable;

  /**
   * getLastSeen
   *
   * @return \DateTimeImmutable
   */
  public function getLastSeen(): \DateTimeImmutable;
}
