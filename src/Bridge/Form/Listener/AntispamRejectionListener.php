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

namespace Austral\LogBundle\Bridge\Form\Listener;

use Austral\FormBundle\Event\AntispamRejectedEvent;
use Austral\LogBundle\Record\AntispamRejectionRecorder;

/**
 * Austral Antispam Rejection Listener (austral.form.antispam.rejected).
 *
 * Records the submissions refused by the antispam protection of form-bundle, except the layers and the forms left out by
 * "austral_log.antispam".
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class AntispamRejectionListener
{
  /**
   * AntispamRejectionListener constructor
   *
   * @param AntispamRejectionRecorder $recorder
   * @param list<string>              $layers        layers recorded, all of them when empty
   * @param list<string>              $excludedForms names of the forms not recorded
   */
  public function __construct(
    private readonly AntispamRejectionRecorder $recorder,
    private readonly array $layers,
    private readonly array $excludedForms,
  ) {
  }

  /**
   * __invoke
   *
   * @param AntispamRejectedEvent $event
   *
   * @return void
   */
  public function __invoke(AntispamRejectedEvent $event): void
  {
    $layer = $event->getLayer()->value;
    if (\in_array($event->getForm(), $this->excludedForms, true) || ([] !== $this->layers && !\in_array($layer, $this->layers, true)))
    {
      return;
    }
    $this->recorder->record($event->getForm(), $layer, $event->getIp(), $event->getDate());
  }
}
