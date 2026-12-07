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

use Ease\Html\ATag;
use Ease\Html\DivTag;
use Ease\Html\InputHiddenTag;
use Ease\Html\InputTextTag;
use Ease\Html\SpanTag;
use Ease\TWB4\Badge;
use Ease\TWB4\FormGroup;
use Ease\TWB4\LinkButton;
use Ease\TWB4\Row;
use Ease\TWB4\SubmitButton;
use MultiFlexi\ConfigField;
use MultiFlexi\Credential;
use MultiFlexi\CredentialType;
use MultiFlexi\Job;
use MultiFlexi\RunTplCreds;

/**
 * Description of CredentialForm.
 *
 * @author Vitex <info@vitexsoftware.cz>
 *
 * @no-named-arguments
 */
class CredentialForm extends SecureForm
{
    public Credential $kredenc;

    public function __construct(Credential $kredenc)
    {
        $this->kredenc = $kredenc;
        $formContents = [];
        $formTypeId = (int) $kredenc->getDataValue('credential_type_id');

        $credentialTypeSelect = null; // Ensure variable is always defined

        if ($kredenc->getDataValue('company_id')) {
            $credentialTypeSelect = new CredentialTypeSelect('credential_type_id', (int) $kredenc->getDataValue('company_id'), $kredenc->getCredentialType() ? $kredenc->getCredentialType()->getMyKey() : 0);
            $credentialTypeSelect->finalize();

            if ($credentialTypeSelect->getItemsCount()) {
                $formContents[] = new FormGroup(_('Credential Type'), $credentialTypeSelect);

                if ($kredenc->getCredentialType()) {
                    $formContents[] = new LinkButton('credentialtype.php?id='.$kredenc->getCredentialType()->getMyKey(), sprintf(_('🔐 edit credential type %s'), $kredenc->getCredentialType()->getDataValue('name')), 'secondary btn-sm', ['title' => _('Edit Credential Type')]);
                }
            } else {
                // Use a disabled input to show the message instead of SpanTag
                $formContents[] = new FormGroup(_('Credential Type'), new InputTextTag('credential_type_id', _('No credential types for company defined yet'), ['readonly' => 'readonly', 'disabled' => 'disabled']));
            }

            if ($kredenc->getCredentialType()) {
                $formContents[] = new LinkButton('credentialtype.php?company_id='.$kredenc->getDataValue('company_id').'&class='.$kredenc->getCredentialType()->getDataValue('class'), '️➕ 🔐 new credential type', 'success btn-sm', ['title' => _('New Credential Type')]);
            }
        } else {
            $formContents[] = new FormGroup(_('Choose company first'), new InputHiddenTag('credential_type_id', '0'));
        }

        $companySelect = new CompanySelect('company_id', (int) $kredenc->getDataValue('company_id'));
        $formContents[] = new FormGroup(_('Company'), $companySelect);

        // Only use $credentialTypeSelect if it is an object
        if ($credentialTypeSelect instanceof CredentialTypeSelect) {
            $credentialNameHint = $companySelect->getDataValue($kredenc->getDataValue('company_id')).' / '.$credentialTypeSelect->getDataValue($credentialTypeSelect->defaultValue);
        } else {
            $credentialNameHint = $companySelect->getDataValue($kredenc->getDataValue('company_id'));
        }

        $formContents[] = new FormGroup(_('Credential Name'), new InputTextTag('name', $kredenc->getRecordName() ?? $credentialNameHint), $credentialNameHint);

        if ($kredenc->getDataValue('credential_type_id')) {
            $fieldsSource = new CredentialType($kredenc->getDataValue('credential_type_id'));

            foreach ($fieldsSource->getFields() as $field) {
                $formContents[] = self::confiField($kredenc, $field);
            }

            $credtypeHelper = $fieldsSource->getPrototype();

            if ($credtypeHelper) {
                $baseClass = \Ease\Functions::baseClassName($credtypeHelper);
                $uiHelperClassName = 'MultiFlexi\\Ui\\CredentialType\\'.$baseClass;

                if (class_exists($uiHelperClassName)) {
                    $formContents[] = (string) (new $uiHelperClassName($kredenc));
                }
            }
        }

        $formContents[] = new InputHiddenTag('id', (string) ($kredenc->getMyKey() ?? ''));

        $submitRow = new Row();
        $submitRow->addColumn(6, new SubmitButton('🍏 '._('Apply'), 'primary btn-lg btn-block', ['title' => _('Apply changes'), 'id' => 'credentialapplybutton']));

        if (null !== $kredenc->getMyKey()) {
            $rtplcr = new RunTplCreds();
            $runtlUsing = $rtplcr->getRuntemplatesForCredential($kredenc->getMyKey())->select(['runtemplate.name', 'company_id', 'app_id'])->leftJoin('runtemplate ON runtemplate.id = runtplcreds.runtemplate_id')->fetchAll();

            if ($runtlUsing) {
                $usedByRuntemplates = new DivTag(_('Used by').'('.\count($runtlUsing).')');

                $jobber = new Job();

                $runtemplatesDiv = new DivTag();

                foreach ($runtlUsing as $runtemplateData) {
                    $linkProperties['title'] = $runtemplateData['name'];
                    $lastJobInfo = $jobber->listingQuery()->select(['id', 'exitcode'], true)->where(['runtemplate_id' => $runtemplateData['runtemplate_id']])->order('id DESC')->limit(1)->fetchAll();

                    if ($lastJobInfo) {
                        $companyAppStatus = new ATag('job.php?id='.$lastJobInfo[0]['id'], new ExitCode($lastJobInfo[0]['exitcode'], ['style' => 'font-size: 1.0em; font-family: monospace;']), ['class' => 'btn btn-inverse btn-sm']);
                    } else {
                        $companyAppStatus = new Badge('disabled', '🪤', ['style' => 'font-size: 1.0em; font-family: monospace;']);
                    }

                    $runtemplatesDiv->addItem(new DivTag([new ATag('runtemplate.php?id='.$runtemplateData['runtemplate_id'], '⚗ ️#'.$runtemplateData['runtemplate_id'].'&nbsp;'.$runtemplateData['name'], ['class' => 'btn-sm', 'title' => $runtemplateData['name']]), $companyAppStatus], ['class' => 'btn-group', 'role' => 'group']));
                }

                $usedByRuntemplates->addItem($runtemplatesDiv);

                $submitRow->addColumn(4, $usedByRuntemplates);
            } else {
                $submitRow->addColumn(4, _('Unused by any runtemplate'));
            }
        } else {
            $submitRow->addColumn(4, _('Unsaved yet'));
        }

        if (null === $kredenc->getMyKey()) {
            $submitRow->addColumn(2, new SubmitButton('⚰️ '._('Remove').' !', 'disabled btn-lg btn-block', ['disabled' => 'true']));
        } else {
            if (WebPage::getRequestValue('remove') === 'true') {
                $submitRow->addColumn(2, new LinkButton('credential.php?delete='.$kredenc->getMyKey(), '⚰️ '._('Remove').' !', 'danger btn-lg btn-block'));
            } else {
                $submitRow->addColumn(2, new LinkButton('credential.php?id='.$kredenc->getMyKey().'&remove=true', '⚰️ '._('Remove').' ?', 'warning btn-lg btn-block'));
            }
        }

        $formContents[] = $submitRow;

        parent::__construct(['action' => 'credential.php', 'method' => 'POST'], $formContents);
    }

    #[\Override]
    public function finalize(): void
    {
        $data = (array) $this->kredenc->getData();

        // Never echo secrets back into the page; blank password input keeps the stored value.
        foreach ($this->kredenc->getFields()->getFields() as $field) {
            if ($field->isRedactable()) {
                unset($data[$field->getCode()]);
            }
        }

        $this->fillUp($data);
        parent::finalize();
    }

    private static function confiField(Credential $credential, ConfigField $field): Row
    {
        $credTypeId = $credential->getMyKey();
        $credTypeFieldRow = new Row();
        $credTypeFieldRow->addColumn(4, [$field->getType(), new \Ease\Html\H2Tag($field->getCode())]);

        $field->setValue($credential->getDataValue($field->getCode()));

        $inputProperties = [];

        if ($field->isManual() === false) {
            $inputProperties[] = 'disabled';
        }

        if ($field->isRedactable()) {
            $input = new \Ease\Html\InputTag($field->getCode(), '', array_merge($inputProperties, [
                'type' => 'password',
                'autocomplete' => 'new-password',
                'placeholder' => ConfigField::maskValue($field->getValue()),
            ]));
        } else {
            $input = new InputTextTag($field->getCode(), $field->getValue(), $inputProperties);
        }

        // FormGroup's 3rd argument overrides the input placeholder; for secrets
        // keep the "set / not set" mask there and show the hint as help text.
        $credTypeFieldRow->addColumn(4, $field->isRedactable()
            ? new FormGroup(
                $field->getName(),
                $input,
                ConfigField::maskValue($field->getValue()),
                $field->getHint(),
            )
            : new FormGroup(
                $field->getName(),
                $input,
                $field->getHint(),
                $field->getDefaultValue(),
            ));

        if ($field->isManual() === false) {
            $credTypeFieldRow->addColumn(4, [_('Populated by Credential type'), $field->getSource()]);
        }

        return $credTypeFieldRow;
    }

    /**
     * Availability check box: a separate CSRF-protected POST form (outbound probes
     * must never run merely because the edit form was rendered).
     */
    public static function availabilityCheck(Credential $kredenc): ?DivTag
    {
        $typeId = (int) $kredenc->getDataValue('credential_type_id');

        if (null === $kredenc->getMyKey() || !$typeId) {
            return null;
        }

        $credtypeHelper = (new CredentialType($typeId))->getPrototype();

        if (!$credtypeHelper || !method_exists($credtypeHelper, 'checkAvailability')) {
            return null;
        }

        // A credential type UI helper (e.g. the RaiffeisenBank certificate
        // panel) renders the stored result itself.
        $hasUiHelper = class_exists('MultiFlexi\\Ui\\CredentialType\\'.\Ease\Functions::baseClassName($credtypeHelper));
        $cache = class_exists('\\MultiFlexi\\CredentialAvailabilityCache') ? new \MultiFlexi\CredentialAvailabilityCache() : null;
        $credentialId = (int) $kredenc->getMyKey();

        $box = new DivTag(null, ['class' => 'mt-3']);
        $box->addItem(new SecureForm(['action' => 'credential.php', 'method' => 'POST'], [
            new InputHiddenTag('id', (string) $kredenc->getMyKey()),
            new InputHiddenTag('checkavailability', '1'),
            new SubmitButton('🩺 '._('Check availability'), 'secondary btn-sm', ['title' => _('Contact the service and verify the credential')]),
        ]));

        if (WebPage::singleton()->isPosted() && null !== WebPage::getRequestValue('checkavailability')) {
            // Prototypes keep values either in internal or in provided fields
            // (e.g. FioBank vs. Realpad/AbraFlexi); fill both.
            $rawValues = $kredenc->getFields()->getRawEnvArray();

            if (method_exists($credtypeHelper, 'fieldsInternal')) {
                $credtypeHelper->fieldsInternal()->arrayToValues($rawValues);
            }

            if (method_exists($credtypeHelper, 'fieldsProvided')) {
                $credtypeHelper->fieldsProvided()->arrayToValues($rawValues);
            }

            try {
                $result = $credtypeHelper->checkAvailability();

                // An explicit check refreshes the shared cache the executor
                // gate and the requirement badges read (spoje#20887).
                if ($result->state !== \MultiFlexi\CredentialState::Unknown && $result->ttl > 0) {
                    (new \MultiFlexi\CredentialAvailabilityCache())->store((int) $kredenc->getMyKey(), $result);
                }

                // Unknown from here usually means the web server (www-data) may
                // not read the credential's secret (e.g. a certificate owned by
                // the multiflexi user): let the background check redo it.
                if ($result->state === \MultiFlexi\CredentialState::Unknown && $cache !== null && method_exists($cache, 'invalidate')) {
                    $cache->invalidate($credentialId);
                    $box->addItem(new DivTag(_('The web server cannot verify this credential itself; the background credential check will re-check it shortly.'), ['class' => 'alert alert-info mt-2']));
                }

                $box->addItem(self::availabilityPanel($result));
            } catch (\Throwable $exc) {
                error_log(sprintf('Credential availability check failed (id=%d): %s', (int) $kredenc->getMyKey(), $exc->getMessage()));
                $box->addItem(new DivTag('🔴 '._('Availability check failed'), ['class' => 'alert alert-danger mt-2']));
            }
        } elseif ($hasUiHelper === false && $cache !== null && method_exists($cache, 'last')) {
            $last = $cache->last($credentialId);

            if ($last !== null) {
                $box->addItem(self::availabilityPanel($last));
                $box->addItem(new \Ease\Html\SmallTag(sprintf(_('Last checked %s'), date('Y-m-d H:i:s', $last->checkedAt)), ['class' => 'text-muted']));
            }
        }

        return $box;
    }

    private static function availabilityPanel(\MultiFlexi\CredentialCheckResult $result): DivTag
    {
        $styleMap = [
            \MultiFlexi\CredentialState::Available->value => 'success',
            \MultiFlexi\CredentialState::Degraded->value => 'warning',
            \MultiFlexi\CredentialState::Unavailable->value => 'danger',
            \MultiFlexi\CredentialState::Misconfigured->value => 'danger',
            \MultiFlexi\CredentialState::Unknown->value => 'info',
        ];
        $iconMap = [
            \MultiFlexi\CredentialState::Available->value => '✅',
            \MultiFlexi\CredentialState::Degraded->value => '⚠️',
            \MultiFlexi\CredentialState::Unavailable->value => '🔴',
            \MultiFlexi\CredentialState::Misconfigured->value => '🚫',
            \MultiFlexi\CredentialState::Unknown->value => 'ℹ️',
        ];
        $style = $styleMap[$result->state->value] ?? 'info';
        $icon = $iconMap[$result->state->value] ?? 'ℹ️';
        $msg = $result->message ?: _('Credential available');

        $alert = new DivTag(
            $icon.' '.$msg,
            ['class' => 'alert alert-'.$style.' mt-2'],
        );

        if ($result->details) {
            $dl = new \Ease\Html\DlTag(null, ['class' => 'row mt-1']);

            foreach ($result->details as $k => $v) {
                if (str_starts_with((string) $k, 'cert_')) {
                    continue; // certificate metadata, rendered by the credential type panel
                }

                $dl->addItem(new \Ease\Html\DtTag((string) $k, ['class' => 'col-sm-4']));
                $dl->addItem(new \Ease\Html\DdTag((string) $v, ['class' => 'col-sm-8']));
            }

            return new DivTag([$alert, $dl]);
        }

        return $alert;
    }
}
