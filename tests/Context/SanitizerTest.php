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

namespace Austral\LogBundle\Tests\Context;

use Austral\LogBundle\Context\Sanitizer;
use Austral\LogBundle\Enum\ErrorStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SanitizerTest extends TestCase
{
  /**
   * @return iterable<string, array{string, bool}>
   */
  public static function keys(): iterable
  {
    foreach (['password', 'plainPassword', '_password', 'pwd', 'client_secret', 'token', '_csrf_token', 'authorization', 'cookie', 'PHPSESSID_session', 'x-api-key', 'apiKey', 'credentials', 'private_key', 'php-auth-pw', 'signature', 'hash', 'routeHash', 'iban', 'card_number', 'cvv'] as $key)
    {
      yield $key => [$key, true];
    }
    foreach (['id', 'email', 'author', 'route', 'page', 'command', 'cardinality', 'level', 'hashtag'] as $key)
    {
      yield $key => [$key, false];
    }
  }

  #[DataProvider('keys')]
  public function testTheSensitiveKeys(string $key, bool $sensitive): void
  {
    self::assertSame($sensitive, new Sanitizer()->isSensitiveKey($key));
  }

  public function testTheSensitiveValuesAreMaskedAtAnyDepth(): void
  {
    $sanitized = new Sanitizer()->sanitize([
      'user' => ['email' => 'jane@austral.dev', 'password' => 'secret', 'tokens' => ['a', 'b']],
      'headers' => ['cookie' => ['PHPSESSID=abc']],
      'id' => 3,
    ]);

    self::assertSame([
      'user' => ['email' => 'jane@austral.dev', 'password' => Sanitizer::MASK, 'tokens' => Sanitizer::MASK],
      'headers' => ['cookie' => Sanitizer::MASK],
      'id' => 3,
    ], $sanitized);
  }

  public function testEveryValueCanBeSavedInJson(): void
  {
    $resource = fopen('php://memory', 'r');
    $sanitized = new Sanitizer()->sanitize([
      'null' => null,
      'bool' => true,
      'float' => 1.5,
      'infinite' => \INF,
      'binary' => "\xff\xfe",
      'date' => new \DateTimeImmutable('2026-11-26 10:00:00+00:00'),
      'enum' => ErrorStatus::New,
      'exception' => new \RuntimeException('Failed'),
      'object' => new \stdClass(),
      'resource' => $resource,
    ]);

    self::assertNull($sanitized['null']);
    self::assertTrue($sanitized['bool']);
    self::assertSame(1.5, $sanitized['float']);
    self::assertSame('INF', $sanitized['infinite']);
    self::assertTrue(mb_check_encoding($sanitized['binary'], 'UTF-8'));
    self::assertSame('2026-11-26T10:00:00+00:00', $sanitized['date']);
    self::assertSame(ErrorStatus::class.'::New', $sanitized['enum']);
    self::assertSame(\RuntimeException::class, $sanitized['exception']);
    self::assertSame('object(stdClass)', $sanitized['object']);
    self::assertSame('resource (stream)', $sanitized['resource']);
    self::assertJson(json_encode($sanitized, \JSON_THROW_ON_ERROR));
  }

  public function testTheSizeIsLimited(): void
  {
    $sanitizer = new Sanitizer(maxDepth: 2, maxItems: 3, maxString: 10);

    self::assertSame(['a' => ['b' => 'array(1)']], $sanitizer->sanitize(['a' => ['b' => ['c' => 1]]]));
    self::assertSame([1, 2, 3, '…' => '2 more items'], $sanitizer->sanitize([1, 2, 3, 4, 5]));
    self::assertSame('0123456789… [5 more characters]', $sanitizer->truncate('012345678901234'));
    self::assertSame('short', $sanitizer->truncate('short'));
  }

  /**
   * @return iterable<string, array{string, string}>
   */
  public static function urls(): iterable
  {
    yield 'query' => ['https://austral.dev/reset?token=SECRET&page=2', 'https://austral.dev/reset?token=***&page=2'];
    yield 'last parameter' => ['https://austral.dev/reset?page=2&token=SECRET', 'https://austral.dev/reset?page=2&token=***'];
    yield 'several parameters' => ['/login?token=SECRET&page=2&password=SECRET&lang=fr', '/login?token=***&page=2&password=***&lang=fr'];
    yield 'nested name' => ['/login?user[token]=SECRET&user[id]=3', '/login?user[token]=***&user[id]=3'];
    yield 'encoded nested name' => ['/login?user%5Btoken%5D=SECRET&user%5Bid%5D=3', '/login?user%5Btoken%5D=***&user%5Bid%5D=3'];
    yield 'list' => ['/login?token[]=SECRET&token[]=SECRET', '/login?token[]=***&token[]=***'];
    yield 'encoded letter' => ['/login?%74oken=SECRET', '/login?%74oken=***'];
    yield 'value with an equals sign' => ['/login?token=SECRET=SECRET==&page=2', '/login?token=***&page=2'];
    yield 'value with a question mark' => ['/login?token=a?b=SECRET&page=2', '/login?token=***&page=2'];
    yield 'empty value' => ['/login?token=&page=2', '/login?token=***&page=2'];
    yield 'fragment' => ['https://austral.dev/callback#access_token=SECRET&state=ok', 'https://austral.dev/callback#access_token=***&state=ok'];
    yield 'query and fragment' => ['/login?token=SECRET#top', '/login?token=***#top'];
    yield 'URL in a parameter' => ['/login?next=/reset?token=SECRET&page=2', '/login?next=/reset?token=***&page=2'];
    yield 'encoded URL in a parameter' => ['/login?next=https%3A%2F%2Faustral.dev%2Freset%3Ftoken%3DSECRET&page=2', '/login?next=https%3A%2F%2Faustral.dev%2Freset%3Ftoken%3D***&page=2'];
    yield 'URLs in a text' => ['From /a?token=SECRET to "/b?token=SECRET" failed', 'From /a?token=*** to "/b?token=***" failed'];
  }

  #[DataProvider('urls')]
  public function testTheSensitiveParametersOfAUrlAreMasked(string $url, string $expected): void
  {
    self::assertSame(['url' => $expected], new Sanitizer()->sanitize(['url' => $url]));
  }

  public function testTheUrlsAreMaskedAtAnyDepth(): void
  {
    $sanitized = new Sanitizer()->sanitize([
      'context' => ['link' => '/reset?token=SECRET'],
      'extra' => ['url' => '/reset?token=SECRET&page=2', 'referrer' => null],
      'urls' => ['/page', '/reset?token=SECRET'],
    ]);

    self::assertSame([
      'context' => ['link' => '/reset?token=***'],
      'extra' => ['url' => '/reset?token=***&page=2', 'referrer' => null],
      'urls' => ['/page', '/reset?token=***'],
    ], $sanitized);
  }

  /**
   * @return iterable<string, array{string}>
   */
  public static function unchanged(): iterable
  {
    yield 'URL without parameter' => ['https://austral.dev/token/reset'];
    yield 'URL without sensitive parameter' => ['https://austral.dev/page?id=3&user%5Bname%5D=J%C3%A9r%C3%B4me+D&empty=&flag#top'];
    yield 'sensitive word as a value' => ['/search?q=token&sort=password'];
    yield 'text' => ['Is the token valid? Yes & no: a = b, #3 = "déjà vu"'];
    yield 'empty' => [''];
  }

  #[DataProvider('unchanged')]
  public function testTheOtherStringsAreNotChanged(string $value): void
  {
    self::assertSame([$value], new Sanitizer()->sanitize([$value]));
  }

  public function testASecretIsMaskedBeforeTheStringIsCut(): void
  {
    $sanitizer = new Sanitizer(maxString: 20);

    self::assertSame(['/reset?token=***'], $sanitizer->sanitize(['/reset?token=SECRET-SECRET-SECRET']));
    self::assertSame(
      ['/reset?token=***&pag… [13 more characters]'],
      $sanitizer->sanitize(['/reset?token=SECRET-SECRET-SECRET&page=2&lang=fr&a']),
    );
  }

  public function testTheGivenTextsAreMaskedAtAnyDepthBeforeTheStringIsCut(): void
  {
    $sanitizer = new Sanitizer(maxString: 20);
    $masks = ['/reset/SECRET-SECRET' => '/reset/***'];

    self::assertSame(
      ['url' => '/reset/***?page=2', 'extra' => ['urls' => ['/reset/***', '/reset/other']], 'cut' => '/reset/***?page=2&la… [5 more characters]'],
      $sanitizer->sanitize(['url' => '/reset/SECRET-SECRET?page=2', 'extra' => ['urls' => ['/reset/SECRET-SECRET', '/reset/other']], 'cut' => '/reset/SECRET-SECRET?page=2&lang=fr'], $masks),
    );
  }

  public function testTheParametersOfAnInvalidUtf8UrlAreMasked(): void
  {
    $sanitized = new Sanitizer()->sanitize([
      'before' => "/\xff?token=SECRET&page=2",
      'name' => "/?\xfftoken=SECRET&page=2",
      'encoded name' => '/?%FFtoken=SECRET&page=2',
      'value' => "/?token=\xffSECRET\xfe&page=2",
    ]);

    self::assertSame([
      'before' => '/??token=***&page=2',
      'name' => '/??token=***&page=2',
      'encoded name' => '/?%FFtoken=***&page=2',
      'value' => '/?token=***&page=2',
    ], $sanitized);
    self::assertJson(json_encode($sanitized, \JSON_THROW_ON_ERROR));
  }
}
