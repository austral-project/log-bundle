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

namespace Austral\LogBundle\Tests;

use Austral\LogBundle\AustralLogBundle;
use Austral\LogBundle\DependencyInjection\AustralLogExtension;
use Austral\LogBundle\DependencyInjection\Compiler\LogConnectionPass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The bundle adds its extension and its connection, and its path is the root of the package (modern structure):
 * Symfony looks there for templates/ (Twig namespace @AustralLog) and translations/.
 */
final class BundleTest extends TestCase
{
  public function testTheBundleAddsItsExtensionAndItsConnection(): void
  {
    $bundle = new AustralLogBundle();
    $container = new ContainerBuilder();
    $bundle->build($container);

    self::assertInstanceOf(AustralLogExtension::class, $bundle->getContainerExtension());
    self::assertSame('austral_log', $bundle->getContainerExtension()->getAlias());
    $passes = array_filter($container->getCompilerPassConfig()->getPasses(), static fn ($pass): bool => $pass instanceof LogConnectionPass);
    self::assertCount(1, $passes);
  }

  public function testThePathIsTheRootOfThePackage(): void
  {
    self::assertSame(\dirname(__DIR__), new AustralLogBundle()->getPath());
  }

  /**
   * @return iterable<string, array{string}>
   */
  public static function resourceFiles(): iterable
  {
    foreach (['config/services.yaml', 'config/report.yaml', 'config/bridge/admin.yaml', 'config/bridge/admin_antispam.yaml', 'config/bridge/form.yaml', 'translations/austral.en.yaml', 'translations/austral.fr.yaml', 'templates/admin/error.html.twig', 'templates/email/report.html.twig', 'templates/email/report.txt.twig'] as $file)
    {
      yield $file => [$file];
    }
  }

  #[DataProvider('resourceFiles')]
  public function testTheResourcesAreAtTheRootOfThePackage(string $file): void
  {
    self::assertFileExists(new AustralLogBundle()->getPath().'/'.$file);
  }

  public function testNoResourceIsLeftInTheOldStructure(): void
  {
    self::assertDirectoryDoesNotExist(\dirname(__DIR__).'/src/Resources');
  }
}
