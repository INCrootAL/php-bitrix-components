<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\SectionTable;
use Bitrix\Iblock\PropertyTable;

class UniversalIblockData extends CBitrixComponent
{
    private array $iblockIds = [];
    private array $config = [];
    private bool $isEditMode = false;
    private string $templateName = '';

    // Константы по умолчанию
    private const DEFAULT_CACHE_TTL = 3600;
    private const DEFAULT_ELEMENTS_COUNT = 10;
    private const DATE_FORMAT = 'd F Y';

    /**
     * Основной метод выполнения компонента
     */
    public function executeComponent(): void
    {
        try {
            $this->initializeComponent();
            $this->processComponent();
            $this->includeComponentTemplate();
        } catch (Exception $e) {
            $this->handleError($e->getMessage());
        }
    }

    /**
     * Инициализация компонента
     */
    private function initializeComponent(): void
    {
        $this->includeModules();
        $this->validateAndPrepareParams();
        $this->setIblockIds();
        //$this->templateName = $this->getTemplateName();
        $this->setEditMode();
        $this->prepareConfig();
    }

    /**
     * Основная логика компонента
     */
    private function processComponent(): void
    {
        $this->prepareEditModeData();
        $this->prepareElementsData();
        $this->prepareJsonData();
    }

    /**
     * Подготовка конфигурации
     */
    private function prepareConfig(): void
    {
        $this->config = [
            'cache' => [
                'ttl' => $this->arParams['CACHE_TTL'] ?? self::DEFAULT_CACHE_TTL,
                'use_sql_cache' => $this->arParams['USE_SQL_CACHE'] ?? true,
            ],
            'pagination' => [
                'count' => $this->arParams['ELEMENTS_COUNT'] ?? self::DEFAULT_ELEMENTS_COUNT,
                'page' => $this->arParams['PAGE'] ?? 1,
            ],
            'sections' => [
                'include' => $this->prepareSectionFilter('SECTION_', true),
                'exclude' => $this->prepareSectionFilter('EXCLUDE_SECTION_', false),
                'without_section' => $this->arParams['WITHOUT_SECTION'] ?? false,
            ],
            'properties' => [
                'select' => $this->preparePropertiesSelect(),
                'bindings' => $this->preparePropertiesBindings(),
            ],
            'formatting' => [
                'date_format' => $this->arParams['DATE_FORMAT'] ?? self::DATE_FORMAT,
                'resolve_images' => $this->arParams['RESOLVE_IMAGES'] ?? true,
                'resolve_files' => $this->arParams['RESOLVE_FILES'] ?? true,
            ]
        ];
    }

    /**
     * Подготовка данных элементов
     */
    private function prepareElementsData(): void
    {
        $mainIblockId = $this->getMainIblockId();
        
        if (!$mainIblockId) {
            $this->arResult['ITEMS'] = [];
            return;
        }

        $elements = $this->getElements($mainIblockId);
        $this->arResult['ITEMS'] = $this->processElements($elements);
        $this->arResult['PAGINATION'] = $this->getPaginationData();
    }

    /**
     * Получение элементов инфоблока
     */
    private function getElements(int $iblockId): array
    {
        $filter = $this->buildFilter($iblockId);
        $select = $this->buildSelect();
        $navParams = $this->buildNavParams();

        $elements = ElementTable::getList([
            'filter' => $filter,
            'select' => $select,
            'order' => $this->getOrder(),
            'limit' => $navParams['limit'],
            'offset' => $navParams['offset'],
            'cache' => $this->config['cache']['use_sql_cache'] ? 
                ['ttl' => $this->config['cache']['ttl']] : false,
        ])->fetchAll();


        return $elements ?: [];
    }

    /**
     * Построение фильтра
     */
    private function buildFilter(int $iblockId): array
    {
        $filter = [
            '=IBLOCK_ID' => $iblockId,
            '=ACTIVE' => 'Y',
        ];

        // Фильтр по активным датам
        if ($this->arParams['USE_ACTIVE_DATES'] ?? true) {
            $now = new DateTime();
            $filter[] = [
                'LOGIC' => 'OR',
                ['=ACTIVE_FROM' => false],
                ['<=ACTIVE_FROM' => $now],
            ];
            $filter[] = [
                'LOGIC' => 'OR',
                ['=ACTIVE_TO' => false],
                ['>=ACTIVE_TO' => $now],
            ];
        }

        // Фильтр по разделам
        $sectionFilter = $this->buildSectionFilter();
        if (!empty($sectionFilter)) {
            $filter = array_merge($filter, $sectionFilter);
        }

        // Дополнительный фильтр
        if (!empty($this->arParams['ADDITIONAL_FILTER'])) {
            $filter = array_merge($filter, $this->arParams['ADDITIONAL_FILTER']);
        }

        return $filter;
    }

    /**
     * Построение фильтра по разделам
     */
    private function buildSectionFilter(): array
    {
        $filter = [];
        $sectionsConfig = $this->config['sections'];

        if ($sectionsConfig['without_section']) {
            $filter['=IBLOCK_SECTION_ID'] = false;
        } elseif (!empty($sectionsConfig['include'])) {
            $filter['=IBLOCK_SECTION_ID'] = $sectionsConfig['include'];
        }

        if (!empty($sectionsConfig['exclude'])) {
            $filter['!=IBLOCK_SECTION_ID'] = $sectionsConfig['exclude'];
        }

        return $filter;
    }

    /**
     * Построение выборки полей
     */
    private function buildSelect(): array
    {
        $defaultSelect = [
            'ID', 'NAME', 'CODE', 'PREVIEW_TEXT', 'PREVIEW_PICTURE',
            'DETAIL_TEXT', 'DETAIL_PICTURE', 'DATE_CREATE',
            'IBLOCK_SECTION_ID', 'ACTIVE', 'SORT'
        ];

        $customSelect = $this->arParams['SELECT_FIELDS'] ?? [];
        
        return array_unique(array_merge($defaultSelect, $customSelect));
    }

    /**
     * Обработка элементов
     */
    private function processElements(array $elements): array
    {
        $processed = [];

        foreach ($elements as $element) {
            $processed[] = $this->processElement($element);
        }

        return $processed;
    }

    /**
     * Обработка одного элемента
     */
    private function processElement(array $element): array
    {
        $iblockId = $element['IBLOCK_ID'] ?? $this->getMainIblockId();

        // Базовые поля
        $element['FORMATTED_DATE'] = $this->formatDate($element['DATE_ACTIVE_FROM'] ?? $element['DATE_CREATE']);
        $element['PREVIEW_PICTURE_SRC'] = $this->getPictureSrc($element['PREVIEW_PICTURE']);
        $element['DETAIL_PICTURE_SRC'] = $this->getPictureSrc($element['DETAIL_PICTURE']);
        $element['DETAIL_PAGE_URL'] = $this->getDetailUrl($element);

        // Свойства
        $element['PROPERTIES'] = $this->getElementProperties($iblockId, $element['ID']);

        // Связки свойств
        $this->processPropertyBindings($element);

        // Данные для админки
        if ($this->isEditMode) {
            $element['ADMIN_EDIT_LINK'] = $this->getElementEditLink($element['ID']);
            $element['ADMIN_EDIT_PARAMS'] = $this->getElementEditParams($element['ID'], null, null);
        }

        return $element;
    }

    /**
     * Получение свойств элемента
     */
    private function getElementProperties(int $iblockId, int $elementId): array
    {
        $properties = [];
        $selectProps = $this->config['properties']['select'];

        $filter = ["ACTIVE" => "Y"];
        if (!empty($selectProps)) {
            $filter['CODE'] = $selectProps;
        }

        $propsRes = CIBlockElement::GetProperty($iblockId, $elementId, ["sort" => "asc"], $filter);

        while ($property = $propsRes->Fetch()) {
            $propertyCode = $property['CODE'];
            $propertyValue = $property['VALUE'];

            // Обработка специальных типов свойств
            if ($property['PROPERTY_TYPE'] === 'F' && $this->config['formatting']['resolve_files']) {
                $propertyValue = $this->processFileProperty($propertyValue);
            }

            // Обработка дат
            if ($property['PROPERTY_TYPE'] === 'S' && $this->isDateValue($propertyValue)) {
                $propertyValue = $this->formatDate($propertyValue);
            }

            $properties[$propertyCode][] = $propertyValue;
        }

        return $properties;
    }

    /**
     * Обработка связок свойств
     */
    private function processPropertyBindings(array &$element): void
    {
        $bindings = $this->config['properties']['bindings'];

        foreach ($bindings as $propertyCode => $bindingConfig) {
            if (!empty($element['PROPERTIES'][$propertyCode])) {
                $linkedElements = $this->getLinkedElements(
                    $element['PROPERTIES'][$propertyCode],
                    $bindingConfig
                );
                $element['PROPERTIES'][$propertyCode . '_LINKED'] = $linkedElements;
            }
        }
    }

    /**
     * Получение связанных элементов
     */
    private function getLinkedElements(array $elementIds, array $config): array
    {
        return ElementTable::getList([
            'filter' => [
                '=IBLOCK_ID' => $config['iblock_id'],
                '=ID' => $elementIds,
                '=ACTIVE' => 'Y',
            ],
            'select' => $config['fields'] ?? ['ID', 'NAME', 'CODE', 'PREVIEW_PICTURE'],
            'cache' => ['ttl' => $this->config['cache']['ttl']],
        ])->fetchAll() ?: [];
    }

    /**
     * Подготовка данных для JSON
     */
    private function prepareJsonData(): void
    {
        if ($this->arParams['JSON_OUTPUT'] ?? false) {
            $jsonData = [
                'items' => $this->arResult['ITEMS'],
                'pagination' => $this->arResult['PAGINATION'] ?? null,
                'filters' => $this->arResult['FILTERS'] ?? null,
            ];

            $this->arResult['JSON_DATA'] = json_encode($jsonData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }
    }

    /**
     * Подготовка данных для админки
     */
    private function prepareEditModeData(): void
    {
        $this->arResult['EDIT_MODE'] = $this->isEditMode;

        if ($this->isEditMode) {
            $this->arResult['ADMIN_BUTTONS'] = [
                'edit' => GetMessage("ADMIN_BUTTON_EDIT"),
                'delete' => GetMessage("ADMIN_BUTTON_DELETE"),
                'add_element' => GetMessage("ADMIN_BUTTON_ADD_ELEMENT"),
                'add_section' => GetMessage("ADMIN_BUTTON_ADD_SECTION"),
            ];

            $this->arResult['ADMIN_LINKS'] = [
                'section_add' => $this->getSectionAddLink(),
                'element_add' => $this->getElementAddLink(),
            ];
        }
    }

    // Вспомогательные методы

    private function includeModules(): void
    {
        if (!Loader::includeModule('iblock')) {
            throw new Exception('Модуль iblock не установлен');
        }
    }

    private function validateAndPrepareParams(): void
    {
        if (empty($this->arParams['IBLOCK_CODES']) && empty($this->arParams['IBLOCK_IDS'])) {
            throw new Exception('Не указаны коды или ID инфоблоков');
        }

        $this->arParams['ELEMENTS_COUNT'] = max(1, (int)($this->arParams['ELEMENTS_COUNT'] ?? self::DEFAULT_ELEMENTS_COUNT));
        $this->arParams['CACHE_TTL'] = (int)($this->arParams['CACHE_TTL'] ?? self::DEFAULT_CACHE_TTL);
    }

    private function setIblockIds(): void
    {
        if (!empty($this->arParams['IBLOCK_CODES'])) {
            $codes = is_array($this->arParams['IBLOCK_CODES']) ? 
                $this->arParams['IBLOCK_CODES'] : 
                [$this->arParams['IBLOCK_CODES']];

            foreach ($codes as $code) {
                $id = $this->getIblockIdByCode($code);
                if ($id) {
                    $this->iblockIds[$code] = $id;
                }
            }
        }

        if (!empty($this->arParams['IBLOCK_IDS'])) {
            $ids = is_array($this->arParams['IBLOCK_IDS']) ? 
                $this->arParams['IBLOCK_IDS'] : 
                [$this->arParams['IBLOCK_IDS']];

            foreach ($ids as $id) {
                $this->iblockIds['ID_' . $id] = $id;
            }
        }
    }

    private function getMainIblockId(): ?int
    {
        return !empty($this->iblockIds) ? reset($this->iblockIds) : null;
    }

    private function getIblockIdByCode(string $code): ?int
    {
        $iblock = IblockTable::getRow([
            'filter' => ['=CODE' => $code],
            'select' => ['ID'],
            'cache' => ['ttl' => self::DEFAULT_CACHE_TTL],
        ]);

        return $iblock['ID'] ?? null;
    }

    private function prepareSectionFilter(string $prefix, bool $isInclude): array
    {
        $result = [];
        $idKey = $prefix . 'ID';
        $codeKey = $prefix . 'CODE';

        if (!empty($this->arParams[$idKey])) {
            $ids = is_array($this->arParams[$idKey]) ? 
                $this->arParams[$idKey] : 
                [$this->arParams[$idKey]];
            $result = array_merge($result, $ids);
        }

        if (!empty($this->arParams[$codeKey])) {
            $codes = is_array($this->arParams[$codeKey]) ? 
                $this->arParams[$codeKey] : 
                [$this->arParams[$codeKey]];
            
            foreach ($codes as $code) {
                $section = $this->getSectionByCode($code);
                if ($section) {
                    $result[] = $section['ID'];
                }
            }
        }

        return array_unique($result);
    }

    private function getSectionByCode(string $code): ?array
    {
        return SectionTable::getRow([
            'filter' => [
                '=IBLOCK_ID' => $this->getMainIblockId(),
                '=CODE' => $code,
            ],
            'select' => ['ID', 'NAME', 'CODE'],
            'cache' => ['ttl' => $this->config['cache']['ttl']],
        ]);
    }

    private function preparePropertiesSelect(): array
    {
        return is_array($this->arParams['PROPERTIES']) ? 
            $this->arParams['PROPERTIES'] : [];
    }

    private function preparePropertiesBindings(): array
    {
        return is_array($this->arParams['PROPERTY_BINDINGS']) ? 
            $this->arParams['PROPERTY_BINDINGS'] : [];
    }

    private function formatDate($date): string
    {
        if (!$date) return '';

        try {
            if (!$date instanceof DateTime) {
                $date = new DateTime($date);
            }
            return FormatDate($this->config['formatting']['date_format'], $date->getTimestamp());
        } catch (Exception $e) {
            return '';
        }
    }

    private function getPictureSrc(?int $pictureId): string
    {
        if (!$pictureId || !$this->config['formatting']['resolve_images']) {
            return '';
        }

        $file = CFile::GetFileArray($pictureId);
        return $file['SRC'] ?? '';
    }

    private function processFileProperty($fileId): array
    {
        $file = CFile::GetFileArray($fileId);
        if (!$file) return [];

        return [
            'src' => $file['SRC'],
            'size' => CFile::FormatSize($file['FILE_SIZE']),
            'name' => $file['ORIGINAL_NAME'],
            'type' => pathinfo($file['ORIGINAL_NAME'], PATHINFO_EXTENSION),
        ];
    }

    private function isDateValue($value): bool
    {
        if (!$value || !is_string($value)) return false;
        
        try {
            new DateTime($value);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    private function getDetailUrl(array $element): string
    {
        if (!empty($this->arParams['DETAIL_URL'])) {
            return str_replace(
                ['#ELEMENT_CODE#', '#ELEMENT_ID#', '#IBLOCK_ID#'],
                [$element['CODE'], $element['ID'], $element['IBLOCK_ID']],
                $this->arParams['DETAIL_URL']
            );
        }

        return '';
    }

    private function getElementEditLink(int $elementId): string
    {
        return "/bitrix/admin/iblock_element_edit.php?IBLOCK_ID=" . 
               $this->getMainIblockId() . "&type=" . $this->arParams['TYPE_IBLOCK']  ?? 'type' . "&lang=ru&ID=" . $elementId;
    }

    private function getElementEditParams(int $elementId, ?string $typeBlock, ?int $iblockId): array
    {
        return [
            'baseUrl' => '/bitrix/admin/iblock_element_edit.php',
            'IBLOCK_ID' => $iblockId ?? $this->getMainIblockId(),
            'type' => $typeBlock ?? $this->arParams['TYPE_IBLOCK'] ?? 'type',
            'lang' => 'ru',
            'ID' => $elementId,
            'find_section_section' => 0,
            'IBLOCK_SECTION_ID' => 0,
        ];
    }

    private function getSectionAddLink(): string
    {
        return "/bitrix/admin/iblock_section_edit.php?IBLOCK_ID=" . 
               $this->getMainIblockId() . "&type=content&lang=ru";
    }

    private function getElementAddLink(): string
    {
        return "/bitrix/admin/iblock_element_edit.php?IBLOCK_ID=" . 
               $this->getMainIblockId() . "&type=content&lang=ru";
    }

    private function buildNavParams(): array
    {
        $count = $this->config['pagination']['count'];
        $page = $this->config['pagination']['page'];

        return [
            'limit' => $count,
            'offset' => ($page - 1) * $count,
        ];
    }

    private function getOrder(): array
    {
        return $this->arParams['SORT_BY'] && $this->arParams['SORT_ORDER'] ?
            [$this->arParams['SORT_BY'] => $this->arParams['SORT_ORDER']] :
            ['SORT' => 'ASC', 'ID' => 'DESC'];
    }

    private function getPaginationData(): array
    {
        $count = $this->config['pagination']['count'];
        $page = $this->config['pagination']['page'];

        return [
            'current_page' => $page,
            'per_page' => $count,
            'has_more' => count($this->arResult['ITEMS']) === $count,
        ];
    }

    private function setEditMode(): void
    {
        global $APPLICATION;
        $this->isEditMode = (bool)$APPLICATION->GetShowIncludeAreas();
    }

    private function handleError(string $message): void
    {
        if (defined('BX_DEBUG') && BX_DEBUG) {
            ShowError($message);
        } else {
            AddMessage2Log($message, 'UniversalIblockData');
        }
    }

    /**
     * Параметры для подписи
     */
    protected function listKeysSignedParameters(): array
    {
        return [
            'IBLOCK_CODES',
            'IBLOCK_IDS',
            'SECTION_ID',
            'SECTION_CODE',
            'EXCLUDE_SECTION_ID',
            'EXCLUDE_SECTION_CODE',
            'ELEMENTS_COUNT',
            'CACHE_TTL',
            'USE_SQL_CACHE',
            'WITHOUT_SECTION',
            'PROPERTIES',
            'PROPERTY_BINDINGS',
            'SELECT_FIELDS',
            'SORT_BY',
            'SORT_ORDER',
            'DETAIL_URL',
            'JSON_OUTPUT',
        ];
    }

    public function formattedDateString(?string $date): string
    {
        $dateParts = explode('.', $date);
        if (count($dateParts) === 3) {
            $months = [
                '01' => 'января', '02' => 'февраля', '03' => 'марта', '04' => 'апреля',
                '05' => 'мая', '06' => 'июня', '07' => 'июля', '08' => 'августа',
                '09' => 'сентября', '10' => 'октября', '11' => 'ноября', '12' => 'декабря'
            ];

            $linkDate = $dateParts[0] . ' ' . $months[$dateParts[1]] . ' ' . $dateParts[2];

            return $linkDate;
        }

        return $date ?? '';
    }

    public function getSizeFiles(?string $link): string
    {
        if(!$link) {
            return "";
        }

        $fullPath = $_SERVER['DOCUMENT_ROOT'] . $link;

        if (file_exists($fullPath)) {
            $size = filesize($fullPath);
            $units = ['Б', 'КБ', 'МБ', 'ГБ'];
            $unitIndex = 0;
            while ($size >= 1024 && $unitIndex < count($units) - 1) {
                $size /= 1024;
                $unitIndex++;
            }
            return number_format($size, $unitIndex > 0 ? 2 : 0, ',', ' ') . '&nbsp;' . $units[$unitIndex];
        }

        return '';
    }

    public function getLinkName(?string $link): string
    {   
        if($link) {
            $fullPath = $_SERVER['DOCUMENT_ROOT'] . $link;
            $fileName = basename($fullPath);

            return $fileName;
        }

        return "file.pdf";
    }

    public function getFileType(string $filePath): string 
    {
        $extension = pathinfo($filePath, PATHINFO_EXTENSION);
        $extension = strtolower($extension);
        
        $types = [
            'pdf' => 'pdf',
            'doc' => 'doc',
            'docx' => 'docx', 
            'xls' => 'xls',
            'xlsx' => 'xlsx',
            'ppt' => 'ppt',
            'pptx' => 'pptx',
            'zip' => 'zip',
            'rar' => 'rar',
            'jpg' => 'jpg',
            'jpeg' => 'jpeg',
            'png' => 'png',
            'gif' => 'gif',
            'txt' => 'txt',
            'rtf' => 'rtf'
        ];
        
        return $types[$extension] ?? $extension;
    }

    public function getElentsIblock(int $elementId, string $codeIblock, ?string $typeBlock)
    {
        $iblockId = $this->getIblockIdByCode($codeIblock);

        $elements = ElementTable::getList([
            'filter' => ['=ID' => $elementId],
            'select' => ['*'],
            'limit' => 1,
        ])->fetch();

        $property = $this->getElementProperties($iblockId, $elements['ID']);

        if (isset($property['FULL_TEXT']) && !empty($property['FULL_TEXT'])) {
            usort($property['FULL_TEXT'], function($a, $b) {
                $dateA = isset($a['DATE']) ? strtotime($a['DATE']) : 0;
                $dateB = isset($b['DATE']) ? strtotime($b['DATE']) : 0;
                return $dateB - $dateA;
            });
        }

        if ($this->isEditMode) {
            $elements['ADMIN_EDIT_PARAMS'] = $this->getElementEditParams($elements['ID'], $typeBlock, $iblockId);
        }

        $elements['PROPERTYS'] = $property ?? [];

        return $elements;
    }
}