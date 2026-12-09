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

namespace Austral\LogBundle\Enum;

/**
 * Austral Error Status.
 *
 * When an error comes back: Resolved and Archived go back to New (regression), the others are kept (an ignored
 * error stays ignored, its counter goes on).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
enum ErrorStatus: string
{
  case New = 'new';
  case InProgress = 'in_progress';
  case Resolved = 'resolved';
  case Ignored = 'ignored';
  case Archived = 'archived';

  public const array PICTOS = [
    self::New->name => 'austral-picto/caution',
    self::InProgress->name => 'austral-picto/clock',
    self::Resolved->name => 'austral-picto/circle-check-out',
    self::Ignored->name => 'austral-picto/eyenot',
    self::Archived->name => 'austral-picto/save',
  ];

  /**
   * regressions
   * The statuses that go back to New when the error comes back.
   *
   * @return list<self>
   */
  public static function regressions(): array
  {
    return [self::Resolved, self::Archived];
  }

  /**
   * isRegressedByRecurrence
   *
   * @return bool
   */
  public function isRegressedByRecurrence(): bool
  {
    return \in_array($this, self::regressions(), true);
  }

  /**
   * afterRecurrence
   * Status of the error when it comes back.
   *
   * @return self
   */
  public function afterRecurrence(): self
  {
    return $this->isRegressedByRecurrence() ? self::New : $this;
  }

  /**
   * picto
   *
   * @return string
   */
  public function picto(): string
  {
    return array_key_exists($this->name, self::PICTOS) ? self::PICTOS[$this->name] : '';
  }
}
