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

use Austral\LogBundle\Context\ContextCollector;
use Austral\LogBundle\Context\Sanitizer;
use Austral\LogBundle\Tests\Fixtures\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class ContextCollectorTest extends TestCase
{
  public function testTheIdOfAnAustralUser(): void
  {
    $tokens = new TokenStorage();
    $collector = new ContextCollector(new Sanitizer(), new RequestStack(), $tokens);
    self::assertNull($collector->userId(), 'Nobody logged in.');

    $user = new User();
    $tokens->setToken(new UsernamePasswordToken($user, 'main', ['ROLE_USER']));
    self::assertSame($user->getId(), $collector->userId());

    $tokens->setToken(new UsernamePasswordToken(new InMemoryUser('jane@austral.dev', null), 'main'));
    self::assertNull($collector->userId(), 'Only the id, never the email of another kind of user.');
  }

  public function testWithoutSecurityAndWithoutRequest(): void
  {
    $collector = new ContextCollector(new Sanitizer());

    self::assertNull($collector->userId());
    self::assertSame(['url' => null, 'method' => null, 'route' => null, 'headers' => []], $collector->request());
  }

  public function testAnUntrustedHostIsNotRead(): void
  {
    Request::setTrustedHosts(['^austral\.dev$']);
    try
    {
      $requests = new RequestStack();
      $requests->push(Request::create('https://evil.example/page'));

      self::assertSame('/page', new ContextCollector(new Sanitizer(), $requests)->request()['url']);
    }
    finally
    {
      Request::setTrustedHosts([]);
    }
  }

  public function testTheSensitiveParametersOfTheUrlsInTheHeadersAreMasked(): void
  {
    $request = Request::create('https://austral.dev/page?next=/reset?token%3DSECRET');
    $request->headers->set('Referer', 'https://austral.dev/reset?token=SECRET&page=2');
    $request->headers->set('X-Original-URL', '/reset?page=2&user%5Btoken%5D=SECRET');
    $requests = new RequestStack();
    $requests->push($request);

    $context = new ContextCollector(new Sanitizer(), $requests)->request();

    self::assertSame(['https://austral.dev/reset?token=***&page=2'], $context['headers']['referer']);
    self::assertSame(['/reset?page=2&user%5Btoken%5D=***'], $context['headers']['x-original-url']);
    self::assertStringNotContainsString('SECRET', (string) json_encode($context));
  }

  /**
   * @return iterable<string, array{string, array<string, mixed>, string}>
   */
  public static function paths(): iterable
  {
    yield 'token' => ['/password/reset/SECRET', ['token' => 'SECRET'], '/password/reset/***'];
    yield 'with a query' => ['/password/reset/SECRET?page=2', ['token' => 'SECRET'], '/password/reset/***?page=2'];
    yield 'in the middle of the path' => ['/reset/SECRET/confirm/3', ['token' => 'SECRET', 'id' => '3'], '/reset/***/confirm/3'];
    yield 'part of a segment' => ['/file-SECRET.pdf', ['token' => 'SECRET', '_format' => 'pdf'], '/file-***.pdf'];
    yield 'encoded value' => ['/reset/SECRET%20a%3ab:c', ['token' => 'SECRET a:b:c'], '/reset/***'];
    yield 'value with a slash' => ['/reset/SECRET/SECRET', ['token' => 'SECRET/SECRET'], '/reset/***'];
    yield 'value that contains another one' => ['/reset/SECRET-1/SECRET', ['token' => 'SECRET', 'apiKey' => 'SECRET-1'], '/reset/***/***'];
    yield 'numeric value' => ['/session/42/edit', ['session' => '42'], '/session/***/edit'];
    yield 'other parameters' => ['/news/d%C3%A9j%C3%A0-vu', ['slug' => 'déjà-vu'], '/news/d%C3%A9j%C3%A0-vu'];
    yield 'default value that is not in the path' => ['/news/a%3ab', ['token' => 'other', 'slug' => 'a:b'], '/news/a%3ab'];
    yield 'parameters without value' => ['/news', ['token' => '', 'secret' => null, 'session' => 3], '/news'];
  }

  /**
   * @param string               $path
   * @param array<string, mixed> $routeParameters
   * @param string               $expected
   *
   * @return void
   */
  #[DataProvider('paths')]
  public function testTheSensitiveRouteParametersOfThePathAreMasked(string $path, array $routeParameters, string $expected): void
  {
    $request = Request::create("https://austral.dev{$path}");
    $request->attributes->set('_route_params', $routeParameters);
    $request->headers->set('Referer', "https://austral.dev{$path}");
    $requests = new RequestStack();
    $requests->push($request);

    $context = new ContextCollector(new Sanitizer(), $requests)->request();

    self::assertSame("https://austral.dev{$expected}", $context['url']);
    self::assertSame(["https://austral.dev{$expected}"], $context['headers']['referer']);
  }

  /**
   * The sub-request of a forward or of an error page has the path of the main request, without its route parameters.
   *
   * @return void
   */
  public function testThePathOfASubRequestIsMasked(): void
  {
    $request = Request::create('https://austral.dev/password/reset/SECRET');
    $request->attributes->set('_route_params', ['token' => 'SECRET']);
    $requests = new RequestStack();
    $requests->push($request);
    $requests->push($request->duplicate(attributes: ['_controller' => 'error_controller']));

    self::assertSame('https://austral.dev/password/reset/***', new ContextCollector(new Sanitizer(), $requests)->request()['url']);
  }

  /**
   * The link of the passwordless login of Symfony: ?user=...&expires=...&hash=...
   *
   * @return void
   */
  public function testTheHashOfALoginLinkIsMasked(): void
  {
    $requests = new RequestStack();
    $requests->push(Request::create('https://austral.dev/login/link/check?user=jane&expires=1798450000&hash=SECRET'));

    $url = (string) new ContextCollector(new Sanitizer(), $requests)->request()['url'];

    self::assertStringContainsString('user=jane&expires=1798450000', $url);
    self::assertStringNotContainsString('SECRET', $url);
  }

  public function testNoMaskWithoutRequest(): void
  {
    self::assertSame([], new ContextCollector(new Sanitizer())->masks());
    self::assertSame([], new ContextCollector(new Sanitizer(), new RequestStack())->masks());
  }
}
