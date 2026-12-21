<?php

declare(strict_types=1);

namespace GeorgRinger\RecordTypeSelection\Xclass;

use GeorgRinger\RecordTypeSelection\Backend\RecordGroup;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Clipboard\Clipboard;
use TYPO3\CMS\Backend\Controller\RecordListController;
use TYPO3\CMS\Backend\RecordList\DatabaseRecordList;
use TYPO3\CMS\Backend\Template\Components\ButtonBar;
use TYPO3\CMS\Backend\Template\Components\ComponentFactory;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class XclassedRecordListController extends RecordListController
{
    private const LLL = 'LLL:EXT:record_type_selection/Resources/Private/Language/locallang.xlf:';

    protected function getDocHeaderButtons(ModuleTemplate $view, Clipboard $clipboard, ServerRequestInterface $request, DatabaseRecordList $dbList): void
    {
        parent::getDocHeaderButtons($view, $clipboard, $request, $dbList);

        if (!$this->pageContext->isAccessible()) {
            return;
        }

        $tablesOnPage = $this->getTablesOnPage($dbList);
        if (count($tablesOnPage) < 2) {
            return;
        }

        $recordGroups = GeneralUtility::makeInstance(RecordGroup::class)->generate($tablesOnPage);

        $componentFactory = GeneralUtility::makeInstance(ComponentFactory::class);

        $dropdownButton = $componentFactory->createDropDownButton()
            ->setLabel($this->getLanguageService()->sL(self::LLL . 'tables'))
            ->setShowLabelText(true)
            ->setShowActiveLabelText(true);

        $dropdownButton->addItem(
            $componentFactory->createDropDownRadio()
                ->setLabel($this->getLanguageService()->sL(self::LLL . 'tables.all'))
                ->setHref((string)$this->uriBuilder->buildUriFromRoute('records', ['id' => $this->pageContext->pageId]))
                ->setActive($this->table === '')
        );

        foreach ($recordGroups as $control) {
            $dropdownButton->addItem($componentFactory->createDropDownDivider());
            $dropdownButton->addItem(
                $componentFactory->createDropDownHeader()->setLabel($control['title'])
            );

            foreach ($control['items'] ?? [] as $itemTable => $item) {
                $buttonToAdd = $componentFactory->createDropDownRadio()
                    ->setLabel($item['label'])
                    ->setIcon($item['icon'])
                    ->setHref((string)$this->uriBuilder->buildUriFromRoute('records', [
                        'id' => $this->pageContext->pageId,
                        'table' => $itemTable,
                    ]))
                    ->setActive($itemTable === $this->table);
                if ($buttonToAdd->isValid()) {
                    $dropdownButton->addItem($buttonToAdd);
                }
            }
        }

        $view->addButtonToButtonBar($dropdownButton, ButtonBar::BUTTON_POSITION_RIGHT, 0);
    }

    /**
     * Tables with records on the page, in the order of the list module. Works on the given instance instead of an
     * XCLASS of DatabaseRecordList, as other extensions (e.g. ai_suite) replace that class with a DI decorator.
     *
     * @return list<string>
     */
    private function getTablesOnPage(DatabaseRecordList $dbList): array
    {
        $singleTable = $dbList->table;
        // The dropdown lists all tables, also in the single table view
        $dbList->table = '';
        try {
            $tables = (fn(): array => $this->getTablesToRender())->call($dbList);
        } finally {
            $dbList->table = $singleTable;
        }

        return array_values(array_filter(
            $tables,
            static fn(string $table): bool => (int)$dbList->getQueryBuilder($table, ['*'], false, 0, 1)
                ->count('*')
                ->resetOrderBy()
                ->executeQuery()
                ->fetchOne() > 0
        ));
    }
}
