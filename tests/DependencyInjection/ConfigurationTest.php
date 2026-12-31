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

namespace Austral\LogBundle\Tests\DependencyInjection;

use Austral\FormBundle\Antispam\AntispamLayer;
use Austral\LogBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

final class ConfigurationTest extends TestCase
{
  public function testTheDefaultValues(): void
  {
    self::assertSame([
      'enabled' => true,
      'level' => 'error',
      'capture_client_errors' => [],
      'connection' => 'default',
      'occurrences_limit' => 50,
      'purge' => [
        'after_days' => 90,
        'statuses' => ['resolved', 'archived'],
      ],
      'antispam' => [
        'enabled' => true,
        'retention_days' => 30,
        'layers' => [],
        'excluded_forms' => [],
      ],
      'report' => [
        'enabled' => false,
        'frequency' => 'daily',
        'recipients' => [],
        'from' => null,
        'subject' => 'Errors of the site',
        'limit' => 50,
      ],
      'entities' => [
        'error' => 'App\Entity\Austral\LogBundle\ErrorLog',
        'occurrence' => 'App\Entity\Austral\LogBundle\ErrorOccurrence',
        'antispam_rejection' => 'App\Entity\Austral\LogBundle\AntispamRejection',
      ],
    ], $this->process([]));
  }

  public function testTheValuesOfTheApplication(): void
  {
    $config = $this->process([
      'enabled' => false,
      'level' => 'critical',
      'capture_client_errors' => [404, 403, 404],
      'connection' => 'logs',
      'occurrences_limit' => 10,
      'entities' => ['error' => 'App\Entity\Error'],
    ]);

    self::assertFalse($config['enabled']);
    self::assertSame('critical', $config['level']);
    self::assertSame([404, 403], $config['capture_client_errors'], 'Each code once.');
    self::assertSame('logs', $config['connection']);
    self::assertSame(10, $config['occurrences_limit']);
    self::assertSame('App\Entity\Error', $config['entities']['error']);
    self::assertSame('App\Entity\Austral\LogBundle\ErrorOccurrence', $config['entities']['occurrence']);
  }

  public function testALevelLowerThanErrorIsRefused(): void
  {
    $this->expectException(InvalidConfigurationException::class);
    $this->process(['level' => 'warning']);
  }

  /**
   * @return iterable<string, array{int}>
   */
  public static function notClientErrors(): iterable
  {
    yield '3xx' => [302];
    yield '5xx' => [500];
  }

  #[DataProvider('notClientErrors')]
  public function testOnlyClientErrorCodes(int $code): void
  {
    $this->expectException(InvalidConfigurationException::class);
    $this->process(['capture_client_errors' => [$code]]);
  }

  public function testThePurge(): void
  {
    self::assertSame(['after_days' => 0, 'statuses' => ['archived']], $this->process(['purge' => ['after_days' => 0, 'statuses' => ['archived', 'archived']]])['purge']);
  }

  /**
   * @return iterable<string, array{array<string, mixed>}>
   */
  public static function invalidPurges(): iterable
  {
    yield 'ignored' => [['statuses' => ['ignored']]];
    yield 'new' => [['statuses' => ['new']]];
    yield 'no status' => [['statuses' => []]];
    yield 'negative days' => [['after_days' => -1]];
  }

  /**
   * @param array<string, mixed> $purge
   */
  #[DataProvider('invalidPurges')]
  public function testTheNewInProgressAndIgnoredErrorsAreNeverPurged(array $purge): void
  {
    $this->expectException(InvalidConfigurationException::class);
    $this->process(['purge' => $purge]);
  }

  public function testTheAntispam(): void
  {
    self::assertSame(
      ['enabled' => false, 'retention_days' => 0, 'layers' => ['honeypot', 'rate_limit'], 'excluded_forms' => ['search']],
      $this->process(['antispam' => ['enabled' => false, 'retention_days' => 0, 'layers' => ['honeypot', 'rate_limit', 'honeypot'], 'excluded_forms' => ['search']]])['antispam'],
    );
  }

  /**
   * form-bundle is optional: the configuration does not read its enum.
   */
  public function testTheLayersAreThoseOfFormBundle(): void
  {
    self::assertSame(array_column(AntispamLayer::cases(), 'value'), Configuration::ANTISPAM_LAYERS);
  }

  /**
   * @return iterable<string, array{array<string, mixed>}>
   */
  public static function invalidAntispams(): iterable
  {
    yield 'unknown layer' => [['layers' => ['captcha']]];
    yield 'negative days' => [['retention_days' => -1]];
    yield 'form without name' => [['excluded_forms' => ['']]];
  }

  /**
   * @param array<string, mixed> $antispam
   */
  #[DataProvider('invalidAntispams')]
  public function testAnInvalidAntispamIsRefused(array $antispam): void
  {
    $this->expectException(InvalidConfigurationException::class);
    $this->process(['antispam' => $antispam]);
  }

  public function testTheReport(): void
  {
    $report = $this->process(['report' => ['enabled' => true, 'frequency' => 'hourly', 'recipients' => ['dev@austral.dev'], 'from' => 'no-reply@austral.dev', 'limit' => 10]])['report'];

    self::assertTrue($report['enabled']);
    self::assertSame('hourly', $report['frequency']);
    self::assertSame(['dev@austral.dev'], $report['recipients']);
    self::assertSame('no-reply@austral.dev', $report['from']);
    self::assertSame(10, $report['limit']);
  }

  /**
   * @return iterable<string, array{array<string, mixed>}>
   */
  public static function invalidReports(): iterable
  {
    yield 'no recipient' => [['enabled' => true, 'from' => 'no-reply@austral.dev']];
    yield 'no sender' => [['enabled' => true, 'recipients' => ['dev@austral.dev']]];
    yield 'monthly' => [['frequency' => 'monthly']];
    yield 'no limit' => [['limit' => 0]];
  }

  /**
   * @param array<string, mixed> $report
   */
  #[DataProvider('invalidReports')]
  public function testAnInvalidReportIsRefused(array $report): void
  {
    $this->expectException(InvalidConfigurationException::class);
    $this->process(['report' => $report]);
  }

  public function testAtLeastOneOccurrenceIsKept(): void
  {
    $this->expectException(InvalidConfigurationException::class);
    $this->process(['occurrences_limit' => 0]);
  }

  /**
   * @param array<string, mixed> $config
   *
   * @return array<string, mixed>
   */
  private function process(array $config): array
  {
    return new Processor()->processConfiguration(new Configuration(), [$config]);
  }
}
