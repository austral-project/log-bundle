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

namespace Austral\LogBundle\Tests\Bridge\Admin;

use Austral\LogBundle\Record\AntispamRejectionRecorder;
use Austral\LogBundle\Tests\Fixtures\Entity\AntispamRejection;

/**
 * The module log/antispam of the bridge, as root, then as an editor who only sees the list.
 */
final class AntispamModuleTest extends AdminWebTestCase
{
  private const string LIST = '/austral-admin/log/antispam';

  protected static function editorRoles(): array
  {
    return ['ROLE_LOG', 'ROLE_LOG_ANTISPAM'];
  }

  public function testTheModuleIsInTheAdmin(): void
  {
    $this->login('root');
    $crawler = $this->client->request('GET', '/austral-admin/log');

    self::assertResponseIsSuccessful();
    $modules = array_values(array_unique($crawler->filter('a[href*="/austral-admin/log/"]')->each(static fn ($link): string => basename((string) $link->attr('href')))));
    self::assertSame(['errors', 'antispam'], $modules, 'After the errors.');
  }

  public function testTheListOfTheRejections(): void
  {
    $this->rejections();
    $this->login('root');

    $crawler = $this->client->request('GET', self::LIST);

    self::assertResponseIsSuccessful();
    self::assertStringContainsString('Antispam rejections', $crawler->text());
    $rows = $crawler->filter('tbody tr')->each(static fn ($row): string => $row->text());
    self::assertCount(2, $rows);
    self::assertStringContainsString('newsletter', $rows[0], 'The last rejection first.');
    self::assertStringContainsString('Too many submissions', $rows[0]);
    self::assertStringContainsString('contact', $rows[1]);
    self::assertStringContainsString('Honeypot', $rows[1]);
    self::assertStringContainsString('192.0.2.0', $rows[1]);
    self::assertCount(1, $crawler->filter('tbody tr')->eq(1)->filter('td')->reduce(static fn ($cell): bool => '3' === trim($cell->text())), 'Three submissions refused.');
    self::assertSame(0, $crawler->filter('a[href$="/new"], a[href$="/edit"], a[href$="/show"]')->count(), 'No creation, no form, no page.');
    self::assertCount(2, $crawler->filter('button[data-confirm-url$="/delete"]'));
  }

  public function testTheFilters(): void
  {
    $this->rejections();
    $this->login('root');

    foreach (['layer]=honeypot' => 'contact', 'layer]=rate_limit' => 'newsletter', 'search]=NEWS' => 'newsletter', 'search]=192.0.2' => 'contact', 'lastSeen]=today' => 'newsletter'] as $filter => $form)
    {
      $crawler = $this->client->request('GET', self::LIST."?filters[default][{$filter}");
      self::assertResponseIsSuccessful();
      self::assertCount(1, $crawler->filter('tbody tr'), $filter);
      self::assertStringContainsString($form, $crawler->filter('tbody')->text(), $filter);
    }
  }

  public function testTheExport(): void
  {
    $this->rejections();
    $this->login('root');

    $this->client->request('GET', self::LIST.'/export.csv');
    self::assertResponseIsSuccessful();
    $csv = (string) $this->client->getInternalResponse()->getContent();
    self::assertStringContainsString('192.0.2.0', $csv);
    self::assertStringContainsString('newsletter', $csv);

    $this->client->request('GET', self::LIST.'/export.json');
    self::assertResponseIsSuccessful();
    self::assertCount(2, (array) json_decode((string) $this->client->getInternalResponse()->getContent(), true));
  }

  public function testTheDeletions(): void
  {
    $this->rejections();
    $rejection = $this->doctrine()->getRepository(AntispamRejection::class)->findOneBy(['form' => 'contact']);
    self::assertInstanceOf(AntispamRejection::class, $rejection);
    $this->login('root');
    $token = $this->csrfToken(self::LIST);

    $this->client->request('POST', self::LIST.'/'.$rejection->getId().'/delete', ['_token' => $token]);
    self::assertResponseRedirects();
    self::assertSame(1, $this->doctrine()->getRepository(AntispamRejection::class)->count([]));

    $this->client->request('POST', self::LIST.'/delete-all', ['_token' => $token]);
    self::assertResponseRedirects();
    self::assertSame(0, $this->doctrine()->getRepository(AntispamRejection::class)->count([]));
  }

  public function testTheEditorOnlySeesTheList(): void
  {
    $this->rejections();
    $this->login('editor');

    $crawler = $this->client->request('GET', self::LIST);
    self::assertResponseIsSuccessful();
    self::assertCount(2, $crawler->filter('tbody tr'));
    self::assertCount(0, $crawler->filter('button[data-confirm-url$="/delete"]'));

    $this->client->request('POST', self::LIST.'/delete-all', ['_token' => $this->csrfToken(self::LIST)]);
    self::assertResponseStatusCodeSame(403);
    $this->client->request('GET', self::LIST.'/export.csv');
    self::assertResponseStatusCodeSame(403);
    $this->client->request('GET', '/austral-admin/log/errors');
    self::assertResponseStatusCodeSame(403);
  }

  public function testTheConfigurationCheckOfTheTable(): void
  {
    $this->login('root');
    $title = 'Table of the antispam rejections';

    self::assertStringNotContainsString($title, $this->client->request('GET', '/austral-admin/status-configuration')->text());

    $this->doctrine()->getConnection()->executeStatement('DROP TABLE austral_log_antispam_rejection');
    $page = $this->client->request('GET', '/austral-admin/status-configuration')->text();
    self::assertResponseIsSuccessful();
    self::assertStringContainsString($title, $page);
    self::assertStringContainsString('New errors', $page, 'The checks of the errors do not change.');
  }

  /**
   * Three rejections of a contact form two days ago, one of a newsletter now.
   */
  private function rejections(): void
  {
    $recorder = static::getContainer()->get(AntispamRejectionRecorder::class);
    self::assertInstanceOf(AntispamRejectionRecorder::class, $recorder);
    for ($i = 0; $i < 3; ++$i)
    {
      self::assertTrue($recorder->record('contact', 'honeypot', '192.0.2.0', new \DateTimeImmutable('-2 days')));
    }
    self::assertTrue($recorder->record('newsletter', 'rate_limit', '198.51.100.0', new \DateTimeImmutable()));
  }
}
