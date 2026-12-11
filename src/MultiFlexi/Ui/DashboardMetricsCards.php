<?php

declare(strict_types=1);

/**
 * This file is part of the MultiFlexi package
 *
 * https://multiflexi.eu/
 *
 * (c) Vítězslav Dvořák <http://vitexsoftware.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace MultiFlexi\Ui;

/**
 * Dashboard metrics cards widget.
 *
 * @author Vítězslav Dvořák <info@vitexsoftware.cz>
 * @copyright 2023-2024 Vitex Software
 */
class DashboardMetricsCards extends \Ease\TWB4\Row
{
    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $jobber = new \MultiFlexi\Job();
        $apper = new \MultiFlexi\Application();
        $companyer = new \MultiFlexi\Company();
        $runtempler = new \MultiFlexi\RunTemplate();

        // Metriky pro karty
        $totalJobs = $jobber->listingQuery()->count();
        $totalApps = $apper->listingQuery()->where('enabled', 1)->count();
        $totalCompanies = $companyer->listingQuery()->where('enabled', 1)->count();
        $totalRunTemplates = $runtempler->listingQuery()->count();

        // Celkem jobů
        $card1 = new \Ease\TWB4\Card(null, ['class' => 'metric-card metric-card-primary']);
        $card1Body = new \Ease\Html\DivTag(null, ['class' => 'card-body text-center']);
        $card1Body->addItem(new \Ease\Html\DivTag(_('Total Jobs'), ['class' => 'metric-label']));
        $card1Body->addItem(new \Ease\Html\H2Tag($totalJobs, ['class' => 'display-4 mb-3']));
        $card1Body->addItem(new \Ease\Html\ATag('jobs.php', '<i class="fas fa-search" aria-hidden="true"></i>&nbsp;'._('View Jobs'), ['class' => 'btn btn-light btn-sm', 'title' => _('View all jobs'), 'id' => 'viewjobsbutton']));
        $card1->addItem($card1Body);
        $this->addColumn(3, $card1);

        // Aktivní aplikace
        $card2 = new \Ease\TWB4\Card(null, ['class' => 'metric-card metric-card-info']);
        $card2Body = new \Ease\Html\DivTag(null, ['class' => 'card-body text-center']);
        $card2Body->addItem(new \Ease\Html\DivTag(_('Active Applications'), ['class' => 'metric-label']));
        $card2Body->addItem(new \Ease\Html\H2Tag($totalApps, ['class' => 'display-4 mb-3']));
        $card2Body->addItem(new \Ease\Html\ATag('apps.php', '<i class="fas fa-box" aria-hidden="true"></i>&nbsp;'._('View Apps'), ['class' => 'btn btn-light btn-sm', 'title' => _('View all applications'), 'id' => 'viewappsbutton']));
        $card2->addItem($card2Body);
        $this->addColumn(3, $card2);

        // Aktivní firmy
        $card3 = new \Ease\TWB4\Card(null, ['class' => 'metric-card metric-card-ok']);
        $card3Body = new \Ease\Html\DivTag(null, ['class' => 'card-body text-center']);
        $card3Body->addItem(new \Ease\Html\DivTag(_('Active Companies'), ['class' => 'metric-label']));
        $card3Body->addItem(new \Ease\Html\H2Tag($totalCompanies, ['class' => 'display-4 mb-3']));
        $card3Body->addItem(new \Ease\Html\ATag('companies.php', '<i class="fas fa-building" aria-hidden="true"></i>&nbsp;'._('View Companies'), ['class' => 'btn btn-light btn-sm', 'title' => _('View all companies'), 'id' => 'viewcompaniesbutton']));
        $card3->addItem($card3Body);
        $this->addColumn(3, $card3);

        // RunTemplates
        $card4 = new \Ease\TWB4\Card(null, ['class' => 'metric-card metric-card-warn']);
        $card4Body = new \Ease\Html\DivTag(null, ['class' => 'card-body text-center']);
        $card4Body->addItem(new \Ease\Html\DivTag(_('Run Templates'), ['class' => 'metric-label']));
        $card4Body->addItem(new \Ease\Html\H2Tag($totalRunTemplates, ['class' => 'display-4 mb-3']));
        $card4Body->addItem(new \Ease\Html\ATag('runtemplates.php', '<i class="fas fa-cog" aria-hidden="true"></i>&nbsp;'._('View Templates'), ['class' => 'btn btn-light btn-sm', 'title' => _('View all run templates'), 'id' => 'viewruntemplatesbutton']));
        $card4->addItem($card4Body);
        $this->addColumn(3, $card4);
    }
}
