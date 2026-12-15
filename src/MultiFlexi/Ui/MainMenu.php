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
 * Description of MainMenu.
 *
 * @author vitex
 *
 * @no-named-arguments
 */
class MainMenu extends \Ease\Html\DivTag
{
    /**
     * Vytvoří hlavní menu.
     */
    public function __construct()
    {
        parent::__construct(null, ['id' => 'MainMenu']);
    }

    /**
     * Insert menu.
     */
    public function afterAdd(): void
    {
        $nav = $this->addItem(new BootstrapMenu('main-menu', null, ['class' => 'navbar navbar-expand-lg navbar-light bg-light']));

        if (\Ease\Shared::user()->isLogged()) { // Authenticated user
            $oPage = WebPage::singleton();

            // Add Home link
            $nav->addMenuItem(new \Ease\Html\ATag('home.php', new \Ease\TWB4\Widgets\FaIcon('home').' '._('Home')));

            $customers = $this->getMenuList(new \MultiFlexi\Customer(), null, WebPage::singleton()->customer);
            $companies = $this->getMenuList(new \MultiFlexi\Company(), 'logo');
            $apps = $this->getMenuList(new \MultiFlexi\Application(), 'image');
            $this->credentialsMenuEnabled($nav);

            if (empty($companies)) {
                \MultiFlexi\User::singleton()->addStatusMessage(_('No company registered yet. Please register one.'), 'warning');
            }

            if (empty($servers) && empty($customers) && empty($companies)) { // All empty yet
                //                $this->customersMenuDisabled($nav);
                $this->companiesMenuDisabled($nav);
            } else {
                if (empty($customers) && empty($companies)) {
                    //                    $this->customersMenuEnabled($nav, $customers);
                    $this->companiesMenuDisabled($nav);
                    \MultiFlexi\User::singleton()->addStatusMessage(_('No customer registered yet. Please register one.'), 'warning');
                } else {
                    if (\count($customers) && empty($companies)) {
                        \MultiFlexi\User::singleton()->addStatusMessage(_('No company registered yet. Please register one.'), 'warning');
                        $this->customersMenuEnabled($nav, $customers);
                        $nav->addMenuItem(new \Ease\TWB4\LinkButton('companysetup.php', '<i class="fas fa-industry" aria-hidden="true"></i>&nbsp;'._('Companies'), 'warning'), 'right');
                    } else { // We Got All
                        //                        $this->customersMenuEnabled($nav, $customers);
                        $this->companiesMenuEnabled($nav, $companies);
                    }
                }
            }

            if (empty($apps)) {
                \MultiFlexi\User::singleton()->addStatusMessage(_('No application registered yet. Please register one.'), 'warning');
                $nav->addMenuItem(new \Ease\TWB4\LinkButton('app.php', '<img src=images/apps.svg alt=""> '._('Applications'), 'warning'), 'right');
            } else {
                $this->appsMenuEnabled($nav, $apps);
            }

            $this->eventsMenuEnabled($nav);
            $this->adminMenuEnabled($nav);
            // $nav->addMenuItem(new \Ease\Html\ATag('logs.php', '<img height=30 src=images/log.svg> ' . _('Logs')), 'right');

            $nav->addDropDownMenu('<img src=images/log.svg alt=""> '._('Logs'), [
                'logs.php' => '<i class="fas fa-book" aria-hidden="true"></i>&nbsp;'._('System'),
                'jobs.php' => '<i class="fas fa-flag" aria-hidden="true"></i>&nbsp;'._('Jobs'),
                'task-dashboard.php' => '<i class="fas fa-clipboard-list" aria-hidden="true"></i>&nbsp;'._('Tasks'),
                'queue.php' => '<i class="fas fa-hourglass-half" aria-hidden="true"></i>&nbsp;'._('Job queue'),
                'dashboard.php' => '<i class="fas fa-tachometer-alt" aria-hidden="true"></i>&nbsp;'._('Dashboard'),
            ]);

            $this->integrationsMenuEnabled($nav);

            // Privacy menu with dropdown
            $privacyMenu = [
                'consent-preferences.php' => new \Ease\TWB4\Widgets\FaIcon('user-shield').' '._('Privacy Preferences'),
                'data-export-page.php' => new \Ease\TWB4\Widgets\FaIcon('download').' '._('Export My Data'),
                '' => '',
                'privacy-policy.php' => new \Ease\TWB4\Widgets\FaIcon('shield-alt').' '._('Privacy Policy'),
                'cookie-policy.php' => new \Ease\TWB4\Widgets\FaIcon('cookie-bite').' '._('Cookie Policy'),
            ];
            $nav->addDropDownMenu(new \Ease\TWB4\Widgets\FaIcon('user-shield').' '._('Privacy'), $privacyMenu);

            $nav->addMenuItem(new \Ease\Html\ATag('logout.php', '<img src=images/application-exit.svg alt=""> '._('Sign Off')), 'right');

            if (\MultiFlexi\Runner::isServiceActive('multiflexi-scheduler.service') === false) {
                WebPage::singleton()->addStatusMessage(_('My Scheduler systemd service is not running. Consider `systemctl start multiflexi-scheduler`'), 'warning');
            }

            if (\MultiFlexi\Runner::isServiceActive('multiflexi-executor.service') === false) {
                WebPage::singleton()->addStatusMessage(_('My Task Launcher systemd service is not running. Consider `systemctl start multiflexi-executor`'), 'warning');
            }

            // Add search form outside collapsible menu to keep it always visible
            $nav->addItem($this->searchFrom());
        }

        // Add language selector for all users (logged in or not) - placed last to appear on far right
        $nav->addMenuItem(new \Ease\TWB4\Widgets\LangSelect('locale'), 'right');
    }

    /**
     * @param string $nav
     * @param array  $apps
     */
    public function appsMenuEnabled($nav, $apps): void
    {
        $appsMenu = [
            'app.php' => '<i class="fas fa-puzzle-piece" aria-hidden="true"></i>&nbsp;'._('Register Application'),
        ];

        if (!empty($apps)) {
            $appsMenu['apps.php'] = '<i class="fas fa-list" aria-hidden="true"></i>&nbsp;'._('Application list');
        }

        $appsMenu['activation-wizard.php'] = '<i class="fas fa-magic" aria-hidden="true"></i>&nbsp;'._('Activation Wizard');
        $appsMenu['runtemplates.php'] = '<i class="fas fa-flask" aria-hidden="true"></i>&nbsp;'._('RunTemplates');

        $nav->addDropDownMenu(
            '<img src=images/apps.svg alt=""> '._('Applications'),
            $appsMenu,
        );
    }

    /**
     * Events menu.
     *
     * @param \Ease\Html\NavTag $nav
     */
    public function eventsMenuEnabled($nav): void
    {
        $eventsMenu = [
            'eventsource.php' => '<i class="fas fa-broadcast-tower" aria-hidden="true"></i>&nbsp;'._('New Event Source'),
            'eventsources.php' => '<i class="fas fa-broadcast-tower" aria-hidden="true"></i>&nbsp;'._('Event Sources'),
            'eventrule.php' => '<i class="fas fa-ruler" aria-hidden="true"></i>&nbsp;'._('New Event Rule'),
            'eventrules.php' => '<i class="fas fa-ruler" aria-hidden="true"></i>&nbsp;'._('Event Rules'),
            'flows.php' => '<i class="fas fa-project-diagram" aria-hidden="true"></i>&nbsp;'._('Flows'),
        ];
        $nav->addDropDownMenu('<i class="fas fa-bolt" aria-hidden="true"></i>&nbsp;'._('Events'), $eventsMenu);
    }

    /**
     * Integrations menu.
     *
     * Shows links to external services that are installed and configured.
     * The dropdown is rendered only when at least one integration is available.
     *
     * @param \Ease\Html\NavTag $nav
     */
    public function integrationsMenuEnabled($nav): void
    {
        $integrationsMenu = [];

        // Node-RED — shown only when enabled and a URL is configured
        if (\Ease\Shared::cfg('NODERED_ENABLED', false) && \Ease\Shared::cfg('NODERED_URL')) {
            $integrationsMenu[\Ease\Shared::cfg('NODERED_URL')] = new \Ease\TWB4\Widgets\FaIcon('project-diagram').'&nbsp;'._('Node-RED');
        }

        // Zabbix — shown when the Zabbix frontend URL is configured
        // (ZABBIX_SERVER is the trapper/proxy host, not the web frontend, so a dedicated URL is required)
        if (\Ease\Shared::cfg('ZABBIX_URL')) {
            $integrationsMenu[\Ease\Shared::cfg('ZABBIX_URL')] = new \Ease\TWB4\Widgets\FaIcon('chart-line').'&nbsp;'._('Zabbix');
        }

        // OpenTelemetry — shown when enabled and an observability dashboard URL is configured
        // (OTEL_EXPORTER_OTLP_ENDPOINT is an ingest endpoint, not a browsable UI)
        if (\Ease\Shared::cfg('OTEL_ENABLED', false) && \Ease\Shared::cfg('OTEL_DASHBOARD_URL')) {
            $integrationsMenu[\Ease\Shared::cfg('OTEL_DASHBOARD_URL')] = new \Ease\TWB4\Widgets\FaIcon('heartbeat').'&nbsp;'._('OpenTelemetry');
        }

        if (!empty($integrationsMenu)) {
            $nav->addDropDownMenu(new \Ease\TWB4\Widgets\FaIcon('puzzle-piece').'&nbsp;'._('Integrations'), $integrationsMenu);
        }
    }

    /**
     * Credential menu.
     *
     * @param \Ease\Html\NavTag $nav
     */
    public function credentialsMenuEnabled($nav): void
    {
        $credentialsMenu = ['credential.php' => '<i class="fas fa-key" aria-hidden="true"></i>&nbsp;'._('Register new Credential')];
        $credentialsMenu['credentials.php'] = '<i class="fas fa-lock" aria-hidden="true"></i>&nbsp;'._('Credentials Listing');
        $credentialsMenu['credentialtype.php'] = '<i class="fas fa-key" aria-hidden="true"></i>&nbsp;'._('Register new Credential Type');
        $credentialsMenu['credentialtypes.php'] = '<i class="fas fa-lock" aria-hidden="true"></i>&nbsp;'._('Credential types listing');
        $credentialsMenu['credentialprototype.php'] = '<i class="fas fa-clipboard-list" aria-hidden="true"></i>&nbsp;'._('New Credential Prototype');
        $credentialsMenu['credentialprototypes.php'] = '<i class="fas fa-clipboard-list" aria-hidden="true"></i>&nbsp;'._('Credential Prototypes');
        $credentialsMenu['credential-wizard.php'] = '<i class="fas fa-magic" aria-hidden="true"></i>&nbsp;'._('Credential Wizard');
        $nav->addDropDownMenu('<img src=images/vault.svg alt=""> '._('Credentials'), $credentialsMenu);
    }

    /**
     * Company Menu.
     *
     * @param \Ease\Html\NavTag $nav
     * @param array             $companies
     */
    public function companiesMenuEnabled($nav, $companies): void
    {
        $nav->addDropDownMenu(
            '<img src=images/company.svg alt=""> '._('Companies'),
            array_merge(['companysetup.php' => _('New Company')], ['' => ''], ['companies.php' => _('Listing')], $companies),
        );
    }

    /**
     * @param \Ease\Html\NavTag $nav
     */
    public function companiesMenuDisabled($nav): void
    {
        $nav->addMenuItem(new \Ease\TWB4\LinkButton('companysetup.php', '<img src=images/company.svg alt=""> '._('Companies'), 'warning', ['class' => 'nav-link']));
    }

    /**
     * @param \Ease\Html\NavTag $nav
     * @param array             $customers
     */
    public function customersMenuEnabled($nav, $customers): void
    {
        $customersMenu = ['customer.php' => _('New Customer')];
        $nav->addDropDownMenu(
            '<img src=images/customer.svg alt=""> '._('Customers'),
            array_merge($customersMenu, ['' => ''], $customers),
        );
    }

    /**
     * @param \Ease\Html\NavTag $nav
     */
    public function customersMenuDisabled($nav): void
    {
        $nav->addMenuItem(new \Ease\Html\ATag('#', '<img src=images/customer.svg alt=""> '._('Customers'), ['class' => 'nav-link disabled']));
    }

    /**
     * @param \Ease\Html\NavTag $nav
     */
    public function adminMenuEnabled($nav): void
    {
        $nav->addDropDownMenu(
            '<img src=images/system-users.svg alt=""> '._('Admin'),
            array_merge([
                'createaccount.php' => '<i class="fas fa-user-shield" aria-hidden="true"></i>&nbsp;'._('New Admin'),
                'createuser.php' => '<i class="fas fa-user" aria-hidden="true"></i>&nbsp;'._('New User Account'),
                'envmods.php' => '<i class="fas fa-cloud-sun" aria-hidden="true"></i>&nbsp;'._('Environment Modules'),
                'actionmodules.php' => '<i class="fas fa-robot" aria-hidden="true"></i>&nbsp;'._('Actions'),
                'executors.php' => '<i class="fas fa-rocket" aria-hidden="true"></i>&nbsp;'._('Executors'),
                'credtypes.php' => '<i class="fas fa-key" aria-hidden="true"></i>&nbsp;'._('Credential Type helpers'),
                'data-retention-admin.php' => '<i class="fas fa-folder-open" aria-hidden="true"></i>&nbsp;'._('Data Retention Management'),
                'admin-deletion-requests.php' => '<i class="fas fa-trash" aria-hidden="true"></i>&nbsp;'._('Deletion Requests'),
                '' => '',
                'users.php' => new \Ease\TWB4\Widgets\FaIcon('list').'&nbsp;'._('Users'),
            ], $this->getMenuList(\Ease\Shared::user())),
        );
    }

    /**
     * Přidá do stránky javascript pro skrývání oblasti stavových zpráv.
     */
    public function finalize(): void
    {
        //        if (\Ease\Shared::user()->isLogged()) { //Authenticated user
        //            $this->addItem(new Breadcrumb());
        //        }
        if (!empty(\Ease\Shared::logger()->getMessages())) {
            WebPage::singleton()->addCss(<<<'EOD'

#smdrag { height: 8px;
          background-image:  url( images/slidehandle.png );
          background-color: var(--surface-2);
          background-repeat: no-repeat;
          background-position: top center;
          cursor: ns-resize;
}
#smdrag:hover { background-color: var(--brand-soft); }


EOD);
            $this->addItem(WebPage::singleton()->getStatusMessagesBlock(['id' => 'status-messages', 'title' => _('Click to hide messages')]));
            $this->addItem(new \Ease\Html\DivTag(null, ['id' => 'smdrag', 'style' => 'margin-bottom: 5px']));
            \Ease\Shared::logger()->cleanMessages();
            WebPage::singleton()->addCss('.dropdown-menu { overflow-y: auto } ');
            WebPage::singleton()->addJavaScript(
                "$('.dropdown-menu').css('max-height',$(window).height()-100);",
                null,
                true,
            );
            WebPage::singleton()->includeJavaScript('js/slideupmessages.js');
        }

        parent::finalize();
    }

    public function searchFrom()
    {
        $search = \Ease\WebPage::getRequestValue('search');
        $what = \Ease\WebPage::getRequestValue('what');

        if (empty($search) && (empty($what) || $what === 'RunTemplate' || $what === 'Job')) {
            $search = '#';
        }

        $searchForm = new SecureForm(['class' => 'form-inline my-2 my-lg-0', 'action' => 'search.php', 'style' => 'flex-wrap: nowrap;']);
        $searchForm->addItem(new \Ease\Html\InputTextTag('search', $search, ['aria-label' => _('Search'), 'class' => 'form-control mr-1', 'type' => 'search', 'placeholder' => _('Search'), 'title' => _('#number to jump on record'), 'style' => 'width: 100px;']));
        $searchForm->addItem(new SearchSelect('what', [], $search));
        $searchForm->addItem(new \Ease\Html\ButtonTag(_('Search'), ['class' => 'btn btn-outline-success ml-1', 'type' => 'submit', 'title' => _('Search in selected area'), 'id' => 'mainmenusearchbutton']));

        return $searchForm;
    }

    /**
     * Data source.
     *
     * @param \Ease\Engine       $source
     * @param string             $icon   Icon column
     * @param \MultiFlexi\Engine $nest   Object place
     *
     * @return string
     */
    protected function getMenuList($source, $icon = null, $nest = null)
    {
        $keycolumn = $source->getkeyColumn();
        $namecolumn = $source->getNameColumn();
        $columns = [$source->getkeyColumn(), $namecolumn];

        if ($icon) {
            $columns[] = $icon;
        }

        $lister = $source->getColumnsFromSQL($columns, '', $namecolumn, $keycolumn);
        $itemList = [];

        if ($lister) {
            foreach ($lister as $uID => $uInfo) {
                if (null !== $nest && ($nest->getMyKey() === $uID)) {
                    $uInfo[$namecolumn] .= ' ✓';
                }

                if (empty($icon)) {
                    $logo = '';
                } else {
                    $logo = new \Ease\Html\ImgTag(empty($uInfo[$icon]) ? 'images/company.svg' : $uInfo[$icon], (string) $uInfo[$namecolumn], ['height' => 20]).'&nbsp;';
                }

                $itemList[$source->keyword.'.php?'.$keycolumn.'='.$uInfo[$keycolumn]] = $logo._(\array_key_exists($namecolumn, $uInfo) ? (string) ($uInfo[$namecolumn]).' ' : 'n/a');
            }
        }

        return $itemList;
    }
}
