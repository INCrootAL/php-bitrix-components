<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Main\Error;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Loader;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\SectionTable;
use Bitrix\Main\Type\DateTime;

class ProcurementListAjax extends Controller
{
    private const CACHE_TTL = 86400;
    private const DEFAULT_NEWS_COUNT = 5;
    
    private array $arParams = [];
    private ?int $iblockNewsId = null;
    private ?int $iblockMethodId = null;
    private bool $editMode = false;

    public function configureActions(): array
    {
        return [
            'loadMoreNews' => [
                'prefilters' => [
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                    new ActionFilter\Csrf(),
                ],
            ],
            'deleteElement' => [
                'prefilters' => [
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                    new ActionFilter\Csrf(),
                ],
            ],
            'filterNews' => [
                'prefilters' => [
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                    new ActionFilter\Csrf(),
                ],
            ]
        ];
    }

    public function loadMoreNewsAction(int $page = 1, array $filters = []): AjaxJson
    {
        try {
            $this->initializeRequest();
            $newsData = $this->loadNewsData($page, $filters);
            
            return AjaxJson::createSuccess($newsData);
        } catch (Exception $e) {
            return $this->createErrorResponse('Ошибка загрузки новостей: ' . $e->getMessage());
        }
    }

    public function deleteElementAction(int $elementId): AjaxJson
    {
        try {
            $this->validateDeletePermissions();
            $this->includeRequiredModules();
            
            $result = $this->deleteElement($elementId);
            
            if ($result) {
                return AjaxJson::createSuccess([
                    'status' => 'success',
                    'message' => 'Элемент успешно удалён',
                    'elementId' => $elementId,
                ]);
            }
            
            return $this->createErrorResponse('Ошибка при удалении элемента');
        } catch (Exception $e) {
            return $this->createErrorResponse($e->getMessage());
        }
    }

    private function initializeRequest(): void
    {
        $this->arParams = $this->getUnsignedParameters() ?: [];
        $this->validateRequiredParams();
        $this->includeRequiredModules();
        $this->setIblockIds();
        $this->setEditMode();
    }

    private function validateRequiredParams(): void
    {
        $requiredParams = [
            'CODE_IBLOCK_NEWS' => 'Не передан обязательный параметр CODE_IBLOCK_NEWS',
            'CODE_IBLOCK_METHOD' => 'Не передан обязательный параметр CODE_IBLOCK_METHOD'
        ];

        foreach ($requiredParams as $param => $errorMessage) {
            if (empty($this->arParams[$param])) {
                throw new Exception($errorMessage);
            }
        }
    }

    private function includeRequiredModules(): void
    {
        if (!Loader::includeModule('iblock')) {
            throw new Exception('Не установлен модуль iblock');
        }
    }

    private function setIblockIds(): void
    {
        $this->iblockNewsId = $this->getIBlockId($this->arParams['CODE_IBLOCK_NEWS']);
        $this->iblockMethodId = $this->getIBlockId($this->arParams['CODE_IBLOCK_METHOD']);

        if (!$this->iblockNewsId || !$this->iblockMethodId) {
            throw new Exception('Инфоблоки не найдены');
        }
    }

    private function setEditMode(): void
    {
        global $APPLICATION;
        $this->editMode = (bool)$APPLICATION->GetShowIncludeAreas();
    }

    private function loadNewsData(int $page, array $filters): array
    {
        $itemsPerPage = $this->calculateItemsPerPage($filters);
        $offset = ($page - 1) * $itemsPerPage;
        
        $newsItems = $this->getNewsItems($itemsPerPage, $offset, $filters);
        $totalCount = $this->getNewsCount($filters);

        return [
            'items' => $newsItems,
            'hasMore' => ($page * $itemsPerPage) < $totalCount,
            'total' => $totalCount
        ];
    }

    private function calculateItemsPerPage(array $filters): int
    {
        $baseCount = $this->arParams['NEWS_COUNT'] ?? self::DEFAULT_NEWS_COUNT;
        return $baseCount;
    }

    private function getNewsCount(array $filters = []): int
    {
        $filter = $this->buildBaseFilter();
        $filter = $this->applyFilters($filter, $filters);

        try {
            return ElementTable::getCount($filter);
        } catch (Exception $e) {
            error_log('Count error: ' . $e->getMessage());
            return 0;
        }
    }

    private function getNewsItems(int $limit, int $offset, array $filters = []): array
    {
        $filter = $this->buildBaseFilter();
        $filter = $this->applyFilters($filter, $filters);

        $elements = ElementTable::getList([
            'filter' => $filter,
            'select' => $this->getNewsSelectFields(),
            'order' => ['DATE_CREATE' => 'DESC'],
            'limit' => $limit,
            'offset' => $offset,
        ]);

        return $this->processNewsElements($elements);
    }

    private function buildBaseFilter(): array
    {
        $filter = [
            '=IBLOCK_ID' => $this->iblockNewsId,
            '=ACTIVE' => 'Y',
        ];

        $this->applyExceptionSectionFilter($filter);

        return $filter;
    }

    private function applyExceptionSectionFilter(array &$filter): void
    {
        if (empty($this->arParams['CODE_EXCEPTIONS_SECTION'])) {
            return;
        }
        
        $section = $this->getSectionByCode($this->arParams['CODE_EXCEPTIONS_SECTION']);
        if (!$section) {
            return;
        }

        $sectionIds = array_column($section, 'ID');
        $exceptionMode = $this->arParams['CODE_EXCEPTIONS_SECTION_EMPTY'] ?? 'N';

        if ($exceptionMode === 'N') {
            $filter[] = $this->createSectionFilterWithSections($sectionIds);
        } elseif ($exceptionMode === 'Y') {
            $filter[] = $this->createSectionFilterWithEmpty($sectionIds);
        }
    }

    private function createSectionFilterWithSections(array $sectionIds): array
    {
        return [
            'LOGIC' => 'OR',
            '=IBLOCK_SECTION_ID' => true,
            [
                'LOGIC' => 'AND',
                '!=IBLOCK_SECTION_ID' => $sectionIds,
            ]
        ];
    }

    private function createSectionFilterWithEmpty(array $sectionIds): array
    {
        return [
            'LOGIC' => 'OR',
            '=IBLOCK_SECTION_ID' => false,
            [
                'LOGIC' => 'AND',
                '!=IBLOCK_SECTION_ID' => $sectionIds,
            ]
        ];
    }

    private function applyFilters(array $filter, array $filters): array 
    {
        if (!empty($filters['methods']) && is_array($filters['methods'])) {
            $filter = $this->applyMethodsFilter($filter, $filters['methods']);
        }

        if (!empty($filters['conditions']) && is_array($filters['conditions'])) {
            $filter = $this->applyConditionsFilter($filter, $filters['conditions']);
        }

        if (!empty($filters['dateRange']) && is_array($filters['dateRange'])) {
            $filter = $this->applyDateRangeFilter($filter, $filters['dateRange']);
        }

        return $filter;
    }

    private function applyMethodsFilter(array $filter, array $methodIds): array
    {
        $methodIds = array_filter(array_map('intval', $methodIds));
        if (empty($methodIds)) {
            return $filter;
        }

        $newsWithMethods = $this->findNewsByMethods($methodIds);
        if (empty($newsWithMethods)) {
            return ['=ID' => 0];
        }

        $filter['=ID'] = $newsWithMethods;
        return $filter;
    }

    private function applyConditionsFilter(array $filter, array $conditions): array
    {
        $conditionValues = $this->parseConditionValues($conditions);
        if (empty($conditionValues)) {
            return $filter;
        }

        $newsWithConditions = $this->findNewsByConditions($conditionValues);
        if (empty($newsWithConditions)) {
            return ['=ID' => 0];
        }

        if (isset($filter['=ID'])) {
            $existingIds = is_array($filter['=ID']) ? $filter['=ID'] : [$filter['=ID']];
            $filter['=ID'] = array_intersect($existingIds, $newsWithConditions);
        } else {
            $filter['=ID'] = $newsWithConditions;
        }

        return empty($filter['=ID']) ? ['=ID' => 0] : $filter;
    }

    private function applyDateRangeFilter(array $filter, array $dateRange): array
    {
        try {
            $dateFrom = new DateTime($dateRange['from'] . ' 00:00:00', 'd.m.Y H:i:s');
            $dateTo = new DateTime($dateRange['to'] . ' 23:59:59', 'd.m.Y H:i:s');
            
            $filter['>=DATE_CREATE'] = $dateFrom;
            $filter['<=DATE_CREATE'] = $dateTo;
        } catch (Exception $e) {
            error_log('Date parsing error: ' . $e->getMessage());
        }

        return $filter;
    }

    private function parseConditionValues(array $conditions): array
    {
        $values = [];
        foreach ($conditions as $condition) {
            if ($condition == 'active') {
                $values[] = false;
            } elseif ($condition == 'finished') {
                $values[] = true;
            }
        }
        return $values;
    }

    private function findNewsByMethods(array $methodIds): array
    {
        $newsIds = [];

        foreach ($methodIds as $methodId) {
            $propertyFilter = [
                'IBLOCK_ID' => $this->iblockNewsId,
                'PROPERTY_METHOD' => $methodId
            ];

            $res = \CIBlockElement::GetList([], $propertyFilter, false, false, ['ID']);

            while ($element = $res->Fetch()) {
                $newsIds[] = (int)$element['ID'];
            }
        }

        return array_unique($newsIds);
    }

    private function findNewsByConditions(array $conditionValues): array
    {
        $newsIds = [];
        $activeValueId = 341;

        foreach ($conditionValues as $conditionValue) {
            $propertyFilter = ['IBLOCK_ID' => $this->iblockNewsId];

            if ($conditionValue == true) {
                $propertyFilter['=PROPERTY_FINISHED'] = $activeValueId;
            } else {
                $propertyFilter['!=PROPERTY_FINISHED'] = $activeValueId;
            }

            $res = \CIBlockElement::GetList([], $propertyFilter, false, false, ['ID']);

            while ($element = $res->Fetch()) {
                $newsIds[] = (int)$element['ID'];
            }
        }

        return array_unique($newsIds);
    }

    private function getNewsSelectFields(): array
    {
        return [
            'ID', 'NAME', 'CODE', 'PREVIEW_TEXT', 'PREVIEW_PICTURE',
            'DETAIL_TEXT', 'DETAIL_PICTURE', 'DATE_CREATE', 'IBLOCK_SECTION_ID'
        ];
    }

    private function processNewsElements($elements): array
    {
        $items = [];
        
        while ($element = $elements->fetch()) {
            $items[] = $this->processNewsElement($element);
        }

        return $items;
    }

    private function processNewsElement(array $element): array
    {
        $element['PROPERTY'] = $this->getElementProperties($this->iblockNewsId, $element['ID']);
        $element['SECTION_NAME'] = $this->getSectionName($element['IBLOCK_SECTION_ID']);
        $element['PREVIEW_PICTURE'] = $this->getPictureSrc($element['PREVIEW_PICTURE']);
        $element['DETAIL_PICTURE'] = $this->getPictureSrc($element['DETAIL_PICTURE']);
        $element['LINK_DETAILS'] = $this->getDetailLink($element);

        if ($this->editMode) {
            $element['EDIT_MODE_CREATE_NEWS'] = $this->getElementEditParams($element['ID']);
            $element['EDIT_MODE'] = $this->editMode;
        }

        $this->enrichElementProperties($element);

        return $element;
    }

    private function enrichElementProperties(array &$element): void
    {
        if (!empty($element['PROPERTY']['METHOD'])) {
            $element['PROPERTY']['METHOD'] = $this->getIblockElements(
                [
                    'IBLOCK_ID' => $this->iblockMethodId,
                    'ID' => $element['PROPERTY']['METHOD']
                ],
                ['ID', 'NAME', 'CODE', 'PREVIEW_PICTURE', 'DETAIL_PICTURE']
            );
        }

        if (!empty($element['PROPERTY']['DEADLINE'])) {
            $element['PROPERTY']['DEADLINE_TIME'] = $this->formatDate($element['PROPERTY']['DEADLINE']);
        }
    }

    private function getDetailLink(array $element): string
    {
        if (empty($element['ID']) || empty($element['CODE'])) {
            return '';
        }

        return $this->arParams['LINK_NEWS_DETAILS'] 
            ? $this->arParams['LINK_NEWS_DETAILS'] . $element['CODE']
            : '/news/' . $element['CODE'];
    }

    private function validateDeletePermissions(): void
    {
        global $USER;

        if (!$USER->IsAuthorized()) {
            throw new Exception('Доступ запрещён');
        }

        if (!$USER->IsAdmin()) {
            throw new Exception('Недостаточно прав для удаления');
        }
    }

    private function deleteElement(int $elementId): bool
    {
        $elementId = (int)$elementId;
        if ($elementId <= 0) {
            throw new Exception('Некорректный ID элемента');
        }

        return \CIBlockElement::Delete($elementId);
    }

    private function getIBlockId(string $code): ?int
    {
        $iBlock = IblockTable::getRow([
            'filter' => ['=CODE' => $code],
            'select' => ['ID'],
            'cache' => ['ttl' => self::CACHE_TTL],
        ]);

        return $iBlock['ID'] ?? null;
    }

    private function getIblockElements(array $filter, array $select, int $limit = 10): array
    {
        $elements = ElementTable::getList([
            'filter' => $filter,
            'select' => $select,
            'order' => ['DATE_CREATE' => 'DESC'],
            'limit' => $limit,
        ]);

        $items = [];
        while ($element = $elements->fetch()) {
            $element['PROPERTY'] = $this->getElementProperties($filter['IBLOCK_ID'], $element['ID']);
            $element['PREVIEW_PICTURE'] = $this->getPictureSrc($element['PREVIEW_PICTURE']);
            $items[] = $element;
        }

        return $items;
    }

    private function getElementEditParams(int $id): array
    {
        return [
            'baseUrl' => '/bitrix/admin/iblock_element_edit.php',
            'IBLOCK_ID' => $this->iblockNewsId,
            'type' => 'materials',
            'lang' => 'ru',
            'ID' => $id,
            'find_section_section' => 0,
            'WF' => 'Y',
        ];
    }

    private function getElementProperties(int $iblockId, int $elementId): array
    {
        $propsRes = CIBlockElement::GetProperty(
            $iblockId,
            $elementId,
            ["sort" => "asc"],
            ["ACTIVE" => "Y"]
        );

        $properties = [];
        while ($prop = $propsRes->Fetch()) {
            $properties[$prop['CODE']][] = $prop['VALUE'];
        }

        if (isset($properties['FILES']) && !empty($properties['FILES'])) {
            $properties['FILES_COUNT']['COUNT'] = count($properties['FILES']);
        }

        return $properties;
    }

    private function getSectionByCode(array $code): ?array
    {
        return $this->getSection(['CODE' => $code, '=IBLOCK_ID' => $this->iblockNewsId], ['ID']);
    }

    private function getSection(array $filter, array $select = ['ID', 'NAME']): ?array
    {
        $result = SectionTable::getList([
            'filter' => $filter,
            'select' => $select,
            'cache' => ['ttl' => self::CACHE_TTL],
        ])->fetchAll();

        return $result ?: null;
    }

    private function getSectionName(?int $sectionId): string
    {
        if (!$sectionId) {
            return '';
        }

        $section = $this->getSection(['=ID' => $sectionId, '=IBLOCK_ID' => $this->iblockNewsId]);
        return $section ? array_shift($section)['NAME'] ?? '' : '';
    }

    private function getPictureSrc(?int $pictureId): string
    {
        if (!$pictureId) {
            return '';
        }

        $file = CFile::GetFileArray($pictureId);
        return $file['SRC'] ?? '';
    }

    private function formatDate(array $deadline): string
    {
        $deadline = $deadline[0];
        $deadlineTimestamp = strtotime($deadline);
        $currentTimestamp = time();
        
        $timeLeft = $deadlineTimestamp - $currentTimestamp;
        
        if ($timeLeft > 0) {
            return $this->formatTimeLeft($timeLeft);
        }

        return "Время истекло";
    }

    private function formatTimeLeft(int $timeLeft): string
    {
        $days = floor($timeLeft / (60 * 60 * 24));
        $hours = floor(($timeLeft % (60 * 60 * 24)) / (60 * 60));
        $minutes = floor(($timeLeft % (60 * 60)) / 60);
        
        $timeLeftString = "Осталось ";
        if ($days > 0) {
            $timeLeftString .= $days . "&nbsp;д ";
        }
        if ($hours > 0) {
            $timeLeftString .= $hours . "&nbsp;ч ";
        }
        if ($minutes > 0) {
            $timeLeftString .= $minutes . "&nbsp;мин";
        }

        return trim($timeLeftString);
    }

    private function createErrorResponse(string $message): AjaxJson
    {
        return AjaxJson::createError(new ErrorCollection([new Error($message)]));
    }
}