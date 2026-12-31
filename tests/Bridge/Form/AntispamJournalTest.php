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

use Austral\LogBundle\Tests\Bridge\Admin\AdminWebTestCase;
use Austral\LogBundle\Tests\Fixtures\Entity\AntispamRejection;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * A form protected by form-bundle, in the test application: its refused submissions are in the journal.
 */
final class AntispamJournalTest extends AdminWebTestCase
{
  public function testARefusedFormIsRecordedThenCounted(): void
  {
    self::assertFalse($this->submit()->isValid());
    self::assertFalse($this->submit()->isValid());

    $rejections = $this->doctrine()->getRepository(AntispamRejection::class)->findAll();
    self::assertCount(1, $rejections);
    self::assertSame('contact', $rejections[0]->getForm());
    self::assertSame('honeypot', $rejections[0]->getLayer());
    self::assertSame('192.0.2.0', $rejections[0]->getIp(), 'The IP is masked.');
    self::assertSame(2, $rejections[0]->getCount());
  }

  public function testAMissingTableChangesNothingForTheForm(): void
  {
    $expected = (string) $this->submit()->getErrors();
    $this->doctrine()->getConnection()->executeStatement('DROP TABLE austral_log_antispam_rejection');

    $form = $this->submit();

    self::assertFalse($form->isValid());
    self::assertSame($expected, (string) $form->getErrors());
    self::assertSame('Jane', $form->get('name')->getData());
  }

  /**
   * A robot fills the honeypot.
   *
   * @return FormInterface<mixed>
   */
  private function submit(): FormInterface
  {
    $factory = static::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $requestStack = static::getContainer()->get('request_stack');
    self::assertInstanceOf(RequestStack::class, $requestStack);
    $request = Request::create('https://www.austral.test/contact', 'POST', ['contact' => ['name' => 'Jane', 'website_url' => 'https://spam.example']], server: ['REMOTE_ADDR' => '192.0.2.44']);
    $requestStack->push($request);
    $form = $factory->createNamedBuilder('contact', FormType::class, null, ['antispam' => 'low', 'csrf_protection' => false])
      ->add('name', TextType::class)
      ->getForm();
    $form->handleRequest($request);
    $requestStack->pop();

    return $form;
  }
}
