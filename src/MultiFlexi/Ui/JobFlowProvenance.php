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

use MultiFlexi\Flow\FlowProvenance;

/**
 * Shows which flow started a job, from which job it received data and which jobs it triggered.
 *
 * Renders nothing when the job has no flow / chain relation or the flow tables are missing.
 */
class JobFlowProvenance extends \Ease\Html\DivTag
{
    public function __construct(int $jobId)
    {
        parent::__construct(null, ['class' => 'mb-3']);

        try {
            $info = (new FlowProvenance((new \MultiFlexi\Flow\FlowRepository())->getPdo()))->forJob($jobId);
        } catch (\Throwable $e) {
            return;
        }

        if ($info === null) {
            return;
        }

        $parts = [];

        if ($info['flow_id'] !== null) {
            $node = $info['node_name'] ?? $info['node_id'] ?? '';
            $parts[] = new \Ease\Html\DivTag([
                '🔀 '._('Started by flow').' ',
                new \Ease\Html\ATag('flow.php?id='.$info['flow_id'], htmlspecialchars((string) $info['flow_name'])),
                ' ('._('run').' #'.$info['flow_run_id'].($node !== '' ? ', '._('node').' '.htmlspecialchars((string) $node) : '').')',
            ]);
        }

        if ($info['source_job_id'] !== null) {
            $parts[] = new \Ease\Html\DivTag([
                '⬅️ '._('Received data from job').' ',
                new \Ease\Html\ATag('job.php?id='.$info['source_job_id'], '#'.$info['source_job_id']),
            ]);
        }

        if ($info['passed_to'] !== []) {
            $links = [];

            foreach ($info['passed_to'] as $id) {
                $links[] = new \Ease\Html\ATag('job.php?id='.$id, '#'.$id);
                $links[] = ' ';
            }

            $parts[] = new \Ease\Html\DivTag(array_merge(['➡️ '._('Triggered jobs').': '], $links));
        }

        $this->addItem(new \Ease\TWB4\Alert('info', $parts));
    }
}
