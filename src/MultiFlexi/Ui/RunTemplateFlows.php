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
 * Lists the flows a RunTemplate is part of, with its neighbours.
 *
 * Renders nothing when the RunTemplate is not used in any flow.
 */
class RunTemplateFlows extends \Ease\Html\DivTag
{
    public function __construct(int $runtemplateId)
    {
        parent::__construct(null, ['class' => 'mb-3']);

        try {
            $flows = (new FlowProvenance((new \MultiFlexi\Flow\FlowRepository())->getPdo()))->flowsForRunTemplate($runtemplateId);
        } catch (\Throwable $e) {
            return;
        }

        if ($flows === []) {
            return;
        }

        $list = new \Ease\Html\UlTag(null, ['class' => 'mb-0']);

        foreach ($flows as $flow) {
            $line = [
                new \Ease\Html\ATag('flow.php?id='.$flow['flow_id'], htmlspecialchars($flow['name'])),
                $flow['enabled'] ? '' : ' ('._('disabled').')',
                $flow['trigger'] ? ' ⚡ '._('trigger') : '',
            ];

            if ($flow['predecessors'] !== []) {
                $line[] = ' — '._('after').' '.implode(', ', array_map(static fn ($id) => '#'.$id, $flow['predecessors']));
            }

            if ($flow['successors'] !== []) {
                $line[] = ' — '._('then').' '.implode(', ', array_map(static fn ($id) => '#'.$id, $flow['successors']));
            }

            $list->addItem(new \Ease\Html\LiTag($line));
        }

        $this->addItem(new \Ease\TWB4\Panel('🔀 '._('Part of flows'), 'info', $list));
    }
}
