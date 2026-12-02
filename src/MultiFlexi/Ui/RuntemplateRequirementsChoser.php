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
 * Description of RequirementsChoser.
 *
 * @author Vitex <info@vitexsoftware.cz>
 *
 * @no-named-arguments
 */
class RuntemplateRequirementsChoser extends \Ease\Html\DivTag
{
    private array $providers;
    private array $credTypes;
    private array $assigned;
    private array $assignedCredentials = [];

    public function __construct(\MultiFlexi\RunTemplate $runtemplater, $properties = [])
    {
        parent::__construct([], $properties);
        $this->addTagClass('card-group');

        $runtemplater->getAssignedCredentials();
        $this->providers = \MultiFlexi\Requirement::getCredentialProviders();
        $this->credTypes = \MultiFlexi\Requirement::getCredentialTypes($runtemplater->getCompany());
        $this->assigned = \MultiFlexi\Requirement::getCredentials($runtemplater->getCompany());

        $this->assignedCredentials = $runtemplater->getCredentialsAssigned();

        foreach ($runtemplater->getRequirements() as $requirement) {
            $this->addItem($this->requirementPanel($requirement, $runtemplater));
        }
    }

    public function requirementPanel(string $requirement, \MultiFlexi\RunTemplate $runtemplate)
    {
        $state = 'default';
        $companyId = $runtemplate->getDataValue('company_id');
        $adders = new \Ease\Html\DivTag(null, ['class' => 'd-flex flex-column']);
        $widget = new \Ease\Html\DivTag();

        $credProtoHelper = new \MultiFlexi\CredentialProtoType();
        $protoData = $credProtoHelper->listingQuery()->where('code', $requirement)->fetch();
        $protoLogo = $protoData && !empty($protoData['logo']) ? 'logoimage.php?file='.rawurlencode((string) $protoData['logo']) : '';

        if (\array_key_exists($requirement, $this->providers)) {
            if (\array_key_exists($requirement, $this->credTypes)) {
                $state = 'success';
                $widget->addItem(new CredentialSelect('credential['.$requirement.']', $companyId, $requirement, \array_key_exists($requirement, $this->assignedCredentials) ? (string) $this->assignedCredentials[$requirement]['credentials_id'] : ''));

                if (\array_key_exists($requirement, $this->assignedCredentials)) {
                    $credId = (int) $this->assignedCredentials[$requirement]['credentials_id'];
                    $adders->addItem(new \Ease\TWB4\LinkButton('credential.php?id='.$credId, '✏️ '.sprintf(_('Edit credential %s'), $requirement), 'secondary btn-sm btn-block text-wrap mb-1'));

                    $cred = new \MultiFlexi\Credential($credId);
                    $prototype = $cred->getCredentialType()?->getPrototype();

                    if ($prototype) {
                        // Shared cache: the live check runs only after the stored
                        // result's ttl expired, not on every render (spoje#20887).
                        $result = (new \MultiFlexi\CredentialAvailabilityCache())->check($cred);
                        $badgeStyle = match ($result->state) {
                            \MultiFlexi\CredentialState::Available => 'success',
                            \MultiFlexi\CredentialState::Degraded => 'warning',
                            \MultiFlexi\CredentialState::Unavailable => 'danger',
                            \MultiFlexi\CredentialState::Misconfigured => 'danger',
                            \MultiFlexi\CredentialState::Unknown => 'info',
                        };
                        $badgeIcon = match ($result->state) {
                            \MultiFlexi\CredentialState::Available => '✅',
                            \MultiFlexi\CredentialState::Degraded => '⚠️',
                            \MultiFlexi\CredentialState::Unavailable => '🔴',
                            \MultiFlexi\CredentialState::Misconfigured => '🚫',
                            \MultiFlexi\CredentialState::Unknown => 'ℹ️',
                        };
                        $widget->addItem(new \Ease\Html\SpanTag(
                            $badgeIcon.' '.$result->state->value,
                            ['class' => 'badge badge-'.$badgeStyle.' mt-1', 'title' => ($result->message ?: $result->state->value).($result->checkedAt ? ' ('.date('Y-m-d H:i', $result->checkedAt).')' : '')],
                        ));
                    }
                }

                $helper = new \MultiFlexi\CredentialType();
                $credTypes = $helper->listingQuery()->where('company_id', $companyId)->where('prototype', $requirement);

                foreach ($credTypes as $myCredType) {
                    $adders->addItem(new \Ease\TWB4\LinkButton('credential.php?company_id='.$companyId.'&credential_type_id='.$myCredType['id'], '➕ 🔐 '.sprintf(_('Create credential based on %s type'), $myCredType['name']), 'info btn-sm btn-block text-wrap mb-1'));
                }

                if (\array_key_exists($requirement, $this->assignedCredentials) === false) {
                    $runtemplate->addStatusMessage(sprintf(_('Choose credential handling %s'), $requirement));
                }
            } else {
                $state = 'warning';
                $adders->addItem(new \Ease\TWB4\LinkButton('credentialtype.php?company_id='.$companyId.'&prototype='.$requirement, '➕ 🔐 '._('Create Credential type'), 'success btn-sm btn-block text-wrap mb-1', ['title' => _('New Credential Type')]));
                $runtemplate->addStatusMessage(sprintf(_('Please, define The Credential type using %s'), $requirement));
            }
        } else {
            $state = 'danger';
            $runtemplate->addStatusMessage(sprintf(_('Install "%s" extension'), '<strong>'.$requirement.'</strong>'));
            $adders->addItem(new \Ease\Html\SpanTag(_('Provider not found'), ['class' => 'text-muted']));
        }

        $panelTitle = new \Ease\Html\SpanTag();

        if ($protoLogo) {
            $panelTitle->addItem(new \Ease\Html\ImgTag($protoLogo, $requirement, ['height' => '24px', 'class' => 'mr-1 align-middle']));
        }

        $panelTitle->addItem(new \Ease\Html\StrongTag($requirement));

        return new \Ease\TWB4\Panel($panelTitle, $state, $widget, $adders);
    }
}
