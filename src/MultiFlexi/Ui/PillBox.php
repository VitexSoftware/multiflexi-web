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
 * Description of GroupChooser.
 *
 * @author Vítězslav Dvořák <info@vitexsoftware.cz>
 *
 * @no-named-arguments
 */
class PillBox extends \Ease\Html\InputTextTag
{
    /**
     * PillBox for a "multiset" config field with localized option labels.
     *
     * @param array<string, mixed> $properties
     */
    public static function forField(\MultiFlexi\ConfigField $field, string $name, $value, array $properties = []): self
    {
        $lang = (string) setlocale(\LC_MESSAGES, '0');
        $available = [];

        foreach (array_keys($field->getOptions()) as $optionValue) {
            $optionValue = (string) $optionValue;
            $available[] = [
                'id' => $optionValue,
                'name' => $field->getOptionLabel($optionValue, $lang),
                'description' => $field->getOptionDescription($optionValue, $lang),
            ];
        }

        WebPage::singleton()->includeJavaScript('js/selectize.min.js');
        WebPage::singleton()->includeCss('css/selectize.css');
        WebPage::singleton()->includeCss('css/selectize.bootstrap4.css');

        return new self($name, $available, \MultiFlexi\ConfigField::splitValues($value), $properties);
    }

    public function __construct(
        $name,
        $valuesAvailble,
        $valuesShown,
        $properties = [],
    ) {
        parent::__construct(
            $name,
            \is_array($valuesShown) ? implode(',', $valuesShown) : $valuesShown,
            $properties,
        );
        $this->setTagID($name.'pillBox');

        $this->addJavaScript(<<<'EOD'

$(document).ready(function() {
    setTimeout(function() {
        if (typeof $.fn.selectize !== 'undefined') {
            $('#
EOD.$this->getTagID().<<<'EOD'
').selectize({
                plugins: ['remove_button'],
                copyClassesToDropdown: false,
                valueField: 'id',
                maxOptions: 10000,
                labelField: 'name',
                searchField: 'name',
                persist: true,
                render: { option: function(item, escape) { return '<div>' + escape(item.name) + (item.description ? ' <small class="text-muted">' + escape(item.description) + '</small>' : '') + '</div>'; } },
                create: false,
                delimiter: ',',
                options:
EOD.json_encode($valuesAvailble).<<<'EOD'
,
                items:
EOD.json_encode(\is_array($valuesShown) ? $valuesShown : explode(',', (string) $valuesShown)).<<<'EOD'

            });
        } else {
            console.error('Selectize not available for
EOD.$this->getTagID().<<<'EOD'
');
        }
    }, 100);
});

EOD);
    }
}
