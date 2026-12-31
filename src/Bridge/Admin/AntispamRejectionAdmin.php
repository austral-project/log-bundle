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

namespace Austral\LogBundle\Bridge\Admin;

use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Event\FilterAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\AdminBundle\Event\QueryAdminEvent;
use Austral\FilterBundle\Filter\EnumFilter;
use Austral\FilterBundle\Filter\PeriodFilter;
use Austral\FilterBundle\Filter\SearchFilter;
use Austral\FormBundle\Antispam\AntispamLayer;
use Austral\ListBundle\Column\ChoicesColumn;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\ValueColumn;

/**
 * Austral Antispam Rejection Admin.
 *
 * Module log/antispam of admin-bundle: the list of the submissions refused by the antispam protection of form-bundle, one
 * line by form, layer, masked IP and day (filters on the layer and the last date, search in the form and the IP). The
 * rejections are written by the recorder only: no creation, no form and no page.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class AntispamRejectionAdmin extends Admin
{
  /**
   * {@inheritDoc}
   */
  public function configureQuery(QueryAdminEvent $event): void
  {
    if ($event->is(QueryAdminEvent::CONTEXT_LIST) || $event->is(QueryAdminEvent::CONTEXT_EXPORT))
    {
      $event->getQueryBuilder()->orderBy($event->getRootAlias().'.lastSeen', 'DESC');
    }
  }

  /**
   * {@inheritDoc}
   */
  public function configureListMapper(ListAdminEvent $event): void
  {
    $layers = [];
    foreach (AntispamLayer::cases() as $layer)
    {
      $layers[$layer->value] = "log.antispam.layers.{$layer->value}";
    }
    $event->getMapper()
      ->add(new DateColumn('lastSeen', ['label' => 'log.fields.lastSeen']))
      ->add(new ValueColumn('form', ['label' => 'log.fields.form', 'size' => 'col--wrap']))
      ->add(new ChoicesColumn('layer', ['label' => 'log.fields.layer', 'choices' => $layers]))
      ->add(new ValueColumn('ip', ['label' => 'log.fields.ip']))
      ->add(new ValueColumn('count', ['label' => 'log.fields.count', 'align' => 'right']));
  }

  /**
   * {@inheritDoc}
   */
  public function configureFilterMapper(FilterAdminEvent $event): void
  {
    $event->getMapper()->filter()
      ->add(new SearchFilter('search', ['label' => 'log.fields.search', 'properties' => ['form', 'ip']]))
      ->add(new EnumFilter('layer', ['label' => 'log.fields.layer', 'enum' => AntispamLayer::class, 'label_prefix' => 'log.antispam.layers.']))
      ->add(new PeriodFilter('lastSeen', ['label' => 'log.fields.lastSeen']));
  }
}
