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

use MultiFlexi\Flow\FlowGraphSvg;
use MultiFlexi\Flow\FlowProvenance;
use MultiFlexi\Flow\FlowRepository;

require_once './init.php';

WebPage::singleton()->onlyForLogged();

$flowId = (int) WebPage::singleton()->getRequestValue('id', 'int');
$repository = new FlowRepository();
$provenance = new FlowProvenance($repository->getPdo());
$companyIds = $provenance->visibleCompanyIds((int) \Ease\Shared::user()->getUserID());
$flow = $provenance->flowDetail($flowId, $companyIds);

if ($flow === null) {
    WebPage::singleton()->addStatusMessage(_('Flow not found'), 'error');
    WebPage::singleton()->redirect('flows.php');

    exit;
}

if (WebPage::singleton()->isPosted()) {
    $action = (string) WebPage::singleton()->getRequestValue('action');

    switch ($action) {
        case 'enable':
        case 'disable':
            $engine = new \MultiFlexi\Flow\Flow($flowId);
            $engine->updateToSQL(['id' => $flowId, 'enabled' => $action === 'enable' ? 1 : 0]);
            WebPage::singleton()->addStatusMessage($action === 'enable' ? _('Flow enabled') : _('Flow disabled'), 'success');

            break;
        case 'run':
            try {
                $runId = $repository->requestManualRun($flowId, [], null, $companyIds);
                $runId === null
                    ? WebPage::singleton()->addStatusMessage(_('Flow is disabled or has nothing to start'), 'warning')
                    : WebPage::singleton()->addStatusMessage(sprintf(_('Flow run #%d requested'), $runId), 'success');
            } catch (\DomainException $e) {
                WebPage::singleton()->addStatusMessage($e->getMessage(), 'error');
            }

            break;
        case 'cancel':
            $runId = (int) WebPage::singleton()->getRequestValue('run_id', 'int');
            $run = (new \MultiFlexi\Flow\FlowRun($runId))->getData();

            if (!empty($run['flow_id']) && (int) $run['flow_id'] === $flowId && $repository->cancelRun($runId)) {
                WebPage::singleton()->addStatusMessage(sprintf(_('Run #%d is being cancelled'), $runId), 'success');
            } else {
                WebPage::singleton()->addStatusMessage(_('Run cannot be cancelled'), 'warning');
            }

            break;
    }

    WebPage::singleton()->redirect('flow.php?id='.$flowId.'&run='.(int) WebPage::singleton()->getRequestValue('run', 'int'));

    exit;
}

WebPage::singleton()->setBreadcrumb([_('Flows') => 'flows.php', (string) $flow['name'] => '']);
WebPage::singleton()->addItem(new PageTop((string) $flow['name']));

$runs = $provenance->recentRuns($flowId);
$selectedRun = (int) WebPage::singleton()->getRequestValue('run', 'int') ?: (int) ($runs[0]['id'] ?? 0);
$steps = $selectedRun ? $provenance->runSteps($selectedRun) : [];
$stepStatus = [];

foreach ($steps as $step) {
    $stepStatus[$step['nr_node_id']] = $step['status'];
}

$actionForm = static function (string $action, string $label, string $class, array $extra = []) use ($flowId): SecureForm {
    $form = new SecureForm(['method' => 'POST', 'action' => 'flow.php?id='.$flowId, 'class' => 'd-inline']);
    $form->addItem(new \Ease\Html\InputHiddenTag('action', $action));

    foreach ($extra as $name => $value) {
        $form->addItem(new \Ease\Html\InputHiddenTag($name, (string) $value));
    }

    $form->addItem(new \Ease\TWB4\SubmitButton($label, $class));

    return $form;
};

$head = new \Ease\Html\DivTag([
    $flow['enabled'] ? $actionForm('disable', '⏸️ '._('Disable'), 'warning btn-sm') : $actionForm('enable', '▶️ '._('Enable'), 'success btn-sm'),
    ' ',
    $actionForm('run', '🚀 '._('Run now'), 'primary btn-sm'),
    ' <small class="text-muted">'._('Node-RED tab').': '.htmlspecialchars((string) $flow['nodered_tab_id']).'</small>',
], ['class' => 'mb-3']);

$graph = new \Ease\Html\DivTag(FlowGraphSvg::render($flow, $stepStatus), ['class' => 'mb-3']);

$runTable = new \Ease\TWB4\Table(null, ['class' => 'table table-sm table-striped']);
$runTable->addRowHeaderColumns([_('Run'), _('Status'), _('Started'), _('Finished'), _('Steps'), '']);

foreach ($runs as $run) {
    $runTable->addRowColumns([
        new \Ease\Html\ATag('flow.php?id='.$flowId.'&run='.$run['id'], '#'.$run['id']),
        $run['status'],
        $run['started'],
        $run['finished'] ?? '',
        $run['steps'].($run['failed_steps'] ? ' ('.$run['failed_steps'].' ❌)' : ''),
        \in_array($run['status'], ['running', 'cancelling'], true) ? $actionForm('cancel', '⏹️ '._('Cancel'), 'danger btn-sm', ['run_id' => $run['id'], 'run' => $selectedRun]) : '',
    ]);
}

$stepTable = new \Ease\TWB4\Table(null, ['class' => 'table table-sm table-striped']);
$stepTable->addRowHeaderColumns([_('Node'), _('Status'), _('Job'), _('Exit code'), _('Error')]);

foreach ($steps as $step) {
    $stepTable->addRowColumns([
        htmlspecialchars((string) ($step['node_name'] ?: $step['node_type'] ?: $step['nr_node_id'])),
        $step['status'],
        $step['job_id'] ? new \Ease\Html\ATag('job.php?id='.$step['job_id'], '#'.$step['job_id']) : '',
        $step['exitcode'] ?? '',
        htmlspecialchars((string) $step['error']),
    ]);
}

WebPage::singleton()->container->addItem($head);
WebPage::singleton()->container->addItem($graph);
WebPage::singleton()->container->addItem(new \Ease\Html\H3Tag(_('Runs')));
WebPage::singleton()->container->addItem($runTable);

if ($steps) {
    WebPage::singleton()->container->addItem(new \Ease\Html\H3Tag(_('Steps of run').' #'.$selectedRun));
    WebPage::singleton()->container->addItem($stepTable);
}

WebPage::singleton()->addItem(new PageBottom());
WebPage::singleton()->draw();
