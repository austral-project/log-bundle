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

namespace Austral\LogBundle\Entity;

use Austral\EntityBundle\Entity\Entity;
use Austral\LogBundle\Entity\Interfaces\AntispamRejectionInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Austral Antispam Rejection.
 *
 * One line by form, layer, masked IP and day: the submissions refused by the antispam protection of form-bundle are
 * counted, nothing of what was sent is kept. The rows are written by the AntispamRejectionRecorder (DBAL), so the names
 * of the columns are fixed: an application can add columns, not rename these.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @extends Entity<object>
 */
#[ORM\MappedSuperclass]
abstract class AntispamRejection extends Entity implements AntispamRejectionInterface
{
  /**
   * Length of the column of the name of the form.
   */
  public const int FORM_LENGTH = 255;

  /**
   * @var string
   */
  #[ORM\Column(name: 'id', type: Types::STRING, length: 40)]
  #[ORM\Id]
  protected string $id;

  /**
   * Hash of the form, the layer, the IP and the day: a unique key on these columns would accept twice a null IP.
   *
   * @var string
   */
  #[ORM\Column(name: 'fingerprint', type: Types::STRING, length: 64, unique: true)]
  protected string $fingerprint = '';

  /**
   * @var string
   */
  #[ORM\Column(name: 'form', type: Types::STRING, length: self::FORM_LENGTH)]
  protected string $form = '';

  /**
   * @var string
   */
  #[ORM\Column(name: 'layer', type: Types::STRING, length: 20)]
  protected string $layer = '';

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'ip', type: Types::STRING, length: 45, nullable: true)]
  protected ?string $ip = null;

  /**
   * @var \DateTimeImmutable
   */
  #[ORM\Column(name: 'day', type: Types::DATE_IMMUTABLE)]
  protected \DateTimeImmutable $day;

  /**
   * @var int
   */
  #[ORM\Column(name: 'count', type: Types::INTEGER)]
  protected int $count = 0;

  /**
   * @var \DateTimeImmutable
   */
  #[ORM\Column(name: 'first_seen', type: Types::DATETIME_IMMUTABLE)]
  protected \DateTimeImmutable $firstSeen;

  /**
   * @var \DateTimeImmutable
   */
  #[ORM\Column(name: 'last_seen', type: Types::DATETIME_IMMUTABLE)]
  protected \DateTimeImmutable $lastSeen;

  /**
   * AntispamRejection constructor
   */
  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::v7()->toRfc4122();
    $this->firstSeen = new \DateTimeImmutable();
    $this->lastSeen = $this->firstSeen;
    $this->day = $this->firstSeen->setTime(0, 0);
  }

  /**
   * {@inheritDoc}
   */
  public function __toString(): string
  {
    return $this->form;
  }

  /**
   * arrayObject
   *
   * @return array<string, mixed>
   */
  public function arrayObject(): array
  {
    return [
      'id' => $this->getId(),
      'form' => $this->form,
      'layer' => $this->layer,
      'ip' => $this->ip,
      'day' => $this->day->format('Y-m-d'),
      'count' => $this->count,
      'firstSeen' => $this->firstSeen->format(\DATE_ATOM),
      'lastSeen' => $this->lastSeen->format(\DATE_ATOM),
    ];
  }

  /**
   * {@inheritDoc}
   */
  public function getFingerprint(): string
  {
    return $this->fingerprint;
  }

  /**
   * {@inheritDoc}
   */
  public function getForm(): string
  {
    return $this->form;
  }

  /**
   * {@inheritDoc}
   */
  public function getLayer(): string
  {
    return $this->layer;
  }

  /**
   * {@inheritDoc}
   */
  public function getIp(): ?string
  {
    return $this->ip;
  }

  /**
   * {@inheritDoc}
   */
  public function getDay(): \DateTimeImmutable
  {
    return $this->day;
  }

  /**
   * {@inheritDoc}
   */
  public function getCount(): int
  {
    return $this->count;
  }

  /**
   * {@inheritDoc}
   */
  public function getFirstSeen(): \DateTimeImmutable
  {
    return $this->firstSeen;
  }

  /**
   * {@inheritDoc}
   */
  public function getLastSeen(): \DateTimeImmutable
  {
    return $this->lastSeen;
  }
}
