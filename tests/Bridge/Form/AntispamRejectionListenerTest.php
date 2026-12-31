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

namespace Austral\LogBundle\Tests\Bridge\Form;

use Austral\FormBundle\Antispam\AntispamLayer;
use Austral\FormBundle\Event\AntispamRejectedEvent;
use Austral\LogBundle\Bridge\Form\Listener\AntispamRejectionListener;
use Austral\LogBundle\Tests\Fixtures\LogKit;
use PHPUnit\Framework\TestCase;

final class AntispamRejectionListenerTest extends TestCase
{
  public function testEveryLayerIsRecordedByDefault(): void
  {
    $kit = new LogKit();
    $listener = new AntispamRejectionListener($kit->rejectionRecorder, [], []);
    foreach (AntispamLayer::cases() as $layer)
    {
      $listener($this->event('contact', $layer));
    }

    self::assertEqualsCanonicalizing(array_column(AntispamLayer::cases(), 'value'), array_map(static fn ($rejection): string => $rejection->getLayer(), $kit->rejections()));
  }

  public function testOnlyTheLayersOfTheConfiguration(): void
  {
    $kit = new LogKit();
    $listener = new AntispamRejectionListener($kit->rejectionRecorder, ['rate_limit'], []);
    $listener($this->event('contact', AntispamLayer::Honeypot));
    self::assertSame([], $kit->rejections());

    $listener($this->event('contact', AntispamLayer::RateLimit));
    self::assertCount(1, $kit->rejections());
  }

  public function testTheExcludedForms(): void
  {
    $kit = new LogKit();
    $listener = new AntispamRejectionListener($kit->rejectionRecorder, [], ['search']);
    $listener($this->event('search', AntispamLayer::Honeypot));
    $listener($this->event('search_advanced', AntispamLayer::Honeypot));

    self::assertCount(1, $kit->rejections());
    self::assertSame('search_advanced', $kit->rejections()[0]->getForm());
  }

  private function event(string $form, AntispamLayer $layer): AntispamRejectedEvent
  {
    return new AntispamRejectedEvent($form, $layer, '192.0.2.0', new \DateTimeImmutable('2026-11-26 10:00:00'));
  }
}
