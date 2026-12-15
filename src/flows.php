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

require_once './init.php';

WebPage::singleton()->onlyForLogged();

WebPage::singleton()->setBreadcrumb([_('Flows') => '']);
WebPage::singleton()->addItem(new PageTop(_('Flows')));

$provenance = new \MultiFlexi\Flow\FlowProvenance((new \MultiFlexi\Flow\FlowRepository())->getPdo());
$companyIds = $provenance->visibleCompanyIds((int) \Ease\Shared::user()->getUserID());
$table = new \Ease\TWB4\Table(null, ['class' => 'table table-striped']);
$table->addRowHeaderColumns([_('ID'), _('Name'), _('Enabled'), _('Last run'), _('Status')]);

foreach ($provenance->listFlows($companyIds) as $flow) {
    $table->addRowColumns([
        $flow['id'],
        new \Ease\Html\ATag('flow.php?id='.$flow['id'], htmlspecialchars((string) $flow['name'])),
        $flow['enabled'] ? '✅' : '⏸️',
        $flow['last_run_id'] ? '#'.$flow['last_run_id'] : '—',
        (string) ($flow['last_status'] ?? ''),
    ]);
}

WebPage::singleton()->container->addItem(new \Ease\Html\PTag(_('Flows are designed in Node-RED and executed by multiflexi-eventor.')));
WebPage::singleton()->container->addItem($table);
WebPage::singleton()->addItem(new PageBottom());
WebPage::singleton()->draw();
