<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
CJSCore::Init(["fx", "ui.vue3"]);
?>
<div class="procurement">
    <div class="procurement__container">
        <div class="procurement__options">
            <div class="procurement__option">
                <div class="dropdown">
                    <div class="dropdown__select">
                        <div class="dropdown__filled"></div>
                        <span class="dropdown__placeholder">Тип закупки</span>
                        <svg class="dropdown__toggler" width="12" height="8">
                            <use href="<?= $this->GetFolder() ?>/img/svg-sprite/svg-sprite.svg#arrow-down"></use>
                        </svg>
                    </div>
                    <div class="dropdown__overlay">
                        <div class="search-list">
                            <div class="search-list__list">
                                <? foreach ($arResult['FILTER']['METHODS'] as $method): ?>
                                    <div class="search-list__option" data-value="<?= $method['ID'] ?>">
                                        <div class="search-list__option-text">
                                            <div class="search-list__option-title"><?= htmlspecialchars($method['NAME']) ?>
                                            </div>
                                        </div>
                                        <div class="search-list__option-remove">
                                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                                xmlns="http://www.w3.org/2000/svg">
                                                <path
                                                    d="M3.75 3.75L10 10M16.25 16.25L10 10M10 10L16.25 3.75M10 10L3.75 16.25"
                                                    stroke="#161333" stroke-width="1.5" />
                                            </svg>
                                        </div>
                                    </div>
                                <? endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="procurement__option">
                <div class="dropdown">
                    <div class="dropdown__select">
                        <div class="dropdown__filled"></div>
                        <span class="dropdown__placeholder">Состояние закупки</span>
                        <svg class="dropdown__toggler" width="12" height="8">
                            <use href="<?= $this->GetFolder() ?>/img/svg-sprite/svg-sprite.svg#arrow-down"></use>
                        </svg>
                    </div>
                    <div class="dropdown__overlay">
                        <div class="search-list">
                            <div class="search-list__list">
                                <? foreach ($arResult['FILTER']['CONDITIONS'] as $condition): ?>
                                    <div class="search-list__option" data-value="<?= $condition['ID'] ?>">
                                        <div class="search-list__option-text">
                                            <div class="search-list__option-title">
                                                <?= htmlspecialchars($condition['NAME']) ?></div>
                                        </div>
                                        <div class="search-list__option-remove">
                                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                                xmlns="http://www.w3.org/2000/svg">
                                                <path
                                                    d="M3.75 3.75L10 10M16.25 16.25L10 10M10 10L16.25 3.75M10 10L3.75 16.25"
                                                    stroke="#161333" stroke-width="1.5" />
                                            </svg>
                                        </div>
                                    </div>
                                <? endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="procurement__option">
                <div class="calendar">
                    <div class="calendar__select">
                        <div class="calendar__filled"></div>
                        <span class="calendar__placeholder">Период публикации</span>
                        <svg class="calendar__toggler" width="12" height="8">
                            <use href="<?= $this->GetFolder() ?>/img/svg-sprite/svg-sprite.svg#arrow-down"></use>
                        </svg>
                    </div>
                    <div class="calendar__overlay">
                        <div class="calendar__picker" type="text" data-type="range"></div>
                    </div>
                </div>
            </div>
            <div class="procurement__clear-options">
                <button>
                    <span>Очистить</span>
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3.75 3.75L10 10M16.25 16.25L10 10M10 10L16.25 3.75M10 10L3.75 16.25" stroke="#161333"
                            stroke-width="1.5" />
                    </svg>

                </button>
            </div>
        </div>

        <? if ($arResult['EDIT_MODE']): ?>
            <div class="ui-btn-container">
                <button class="ui-btn ui-btn-primary ui-btn-icon-add"
                    onclick="sidePanel.openWithParams(<?= CUtil::PhpToJSObject($arResult['EDIT_MODE_ADD_SECTION_NEWS'] ?? []) ?>);"
                    style="background: #60bae3;border-color:#60bae3">
                    <span class="ui-btn-icon"></span>
                    <span class="ui-btn-text"
                        style="letter-spacing: 0.3px;line-height: 22px;font-weight: 520;font-size: 12px;"><?= GetMessage("ADMIN_BUTTON_ADD_SECTION"); ?></span>
                </button>

                <button class="ui-btn ui-btn-primary ui-btn-icon-add"
                    onclick="sidePanel.openWithParams(<?= CUtil::PhpToJSObject($arResult['EDIT_MODE_ADD_ELEMENT_NEWS'] ?? []) ?>);"
                    style="background: #60bae3;border-color:#60bae3">
                    <span class="ui-btn-icon"></span>
                    <span class="ui-btn-text"
                        style="letter-spacing: 0.3px;line-height: 22px;font-weight: 520;font-size: 12px;"><?= GetMessage("ADMIN_BUTTON_ADD"); ?></span>
                </button>
            </div>
        <? endif; ?>

        <div class="procurement__options-mobile">
            <button class="procurement__options-mobile-btn">Фильтры</button>
        </div>

        <div class="procurement__content">
            <div class="procurement__list" id="initial-procurement" <?=$arResult['HIDE_NEWS'] ? 'style="display:none;"' : "" ?>>
                <? foreach ($arResult['ITEMS_NEWS'] as $key => $item): ?>
                    <div class="procurement__item">
                        <div class="procurement-card">
                            <? if ($arResult['EDIT_MODE']): ?>
                                <div class="ui-btn-container">
                                    <button class="ui-btn ui-btn-primary ui-btn-icon-edit"
                                        onclick="sidePanel.openWithParams(<?= CUtil::PhpToJSObject($item['EDIT_MODE_CREATE_NEWS'] ?? []) ?>);"
                                        style="background: #60bae3;border-color:#60bae3">
                                        <span class="ui-btn-icon"></span>
                                    </button>
                                    <button class="ui-btn" style="background: #F4D2D5;border-color:#F4D2D5;color:#B72E39"
                                        onclick="sidePanel.deleteElement(<?= $item['ID'] ?? 0 ?>)">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 26 26">
                                            <path fill="#B72E39" fill-rule="evenodd"
                                                d="M4,1.13450017 L4,0.134500167 L6,0.134500167 L6,1.13450017 L8.5,1.13450017 C9.32842712,1.13450017 10,1.80607304 10,2.63450017 L10,3.13450017 L0,3.13450017 L0,2.63450017 C-1.01453063e-16,1.80607304 0.671572875,1.13450017 1.5,1.13450017 L4,1.13450017 Z M1,4.13450017 L9,4.13450017 L8.28101869,12.22304 C8.23515756,12.7389776 7.80291791,13.1345002 7.28494604,13.1345002 L2.71505396,13.1345002 C2.19708209,13.1345002 1.76484244,12.7389776 1.71898131,12.22304 L1,4.13450017 Z"
                                                transform="translate(8 6)" />
                                        </svg>
                                    </button>
                                </div>
                            <? endif; ?>
                            <div class="procurement-card__block">
                                <p class="procurement-card__status">
                                    <?= $item['PROPERTY']['METHOD'][0] ? array_shift($item['PROPERTY']['METHOD'])['NAME'] : '' ?>
                                </p>
                                <h2 class="procurement-card__heading">
                                    <a
                                        href="<?= $item['PROPERTY']['URL'] && !empty($item['PROPERTY']['URL']) ? array_shift($item['PROPERTY']['URL']) : '#' ?>">
                                        <?= $item['PROPERTY']['NAME'] && !empty($item['PROPERTY']['NAME']) ? array_shift($item['PROPERTY']['NAME'])['TEXT'] : '' ?>
                                    </a>
                                </h2>
                                <ul class="procurement-card__list">
                                    <? if ($item['PROPERTY']['FINISHED'] && !empty($item['PROPERTY']['FINISHED'])): ?>
                                        <li class="procurement-card__item">Активно</li>
                                        <li class="procurement-card__item">
                                            <?= $item['PROPERTY']['DEADLINE'] && !empty($item['PROPERTY']['DEADLINE']) ? "Прием заявок до: " . $item['PROPERTY']['DEADLINE'][0] : "" ?>
                                        </li>
                                        <? if ($item['PROPERTY']['DEADLINE'] && !empty($item['PROPERTY']['DEADLINE'])): ?>
                                            <li class="procurement-card__item"><?= $item['PROPERTY']['DEADLINE_TIME'] ?></li>
                                        <? else: ?>
                                            <li class="procurement-card__item">Срок не указан</li>
                                        <? endif; ?>
                                    <? else: ?>
                                        <li class="procurement-card__item procurement-card__item--disabled">Завершено</li>
                                        <li class="procurement-card__item procurement-card__item--disabled">
                                            <?= $item['PROPERTY']['DEADLINE'] && !empty($item['PROPERTY']['DEADLINE']) ? "Прием заявок до: " . $item['PROPERTY']['DEADLINE'][0] : "" ?>
                                        </li>
                                    <? endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                <? endforeach; ?>
            </div>
            <div class="procurement__list" id="vue-procurement-container"></div>
            <div class="procurement__no-results" id="no-results-message" style="display: none;">
                <div class="procurement__no-results-content">
                    <p>По выбранным параметрам ничего не найдено.</p>
                    <p>Попробуйте изменить настройки фильтрации.</p>
                </div>
            </div>
            <button class="procurement__button" id="load-more-btn" type="button">
                Показать еще
            </button>
        </div>

        <div class="procurement__filter-modal filter-modal">
            <div class="filter-modal__header">
                <div class="filter-modal__header-back">
                    <svg class="dropdown-search__toggler" width="14" height="10">
                        <use href="<?= $this->GetFolder() ?>/img/svg-sprite/svg-sprite.svg#arrow-down"></use>
                    </svg>
                </div>
                <div class="filter-modal__header-title">Фильтры</div>
                <div class="filter-modal__header-close">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M0.75 0.75L7 7M13.25 13.25L7 7M7 7L13.25 0.75M7 7L0.75 13.25" stroke="#161333"
                            stroke-width="1.5" />
                    </svg>

                </div>
            </div>
            <div class="filter-modal__body">
                <div class="filter-modal__options">
                    <div class="filter-modal__option" data-filtertype="types">
                        <span class="filter-modal__option-label">Тип закупки</span>
                        <span class="filter-modal__option-icon">
                            <svg class="dropdown-search__toggler" width="12" height="8">
                                <use href="<?= $this->GetFolder() ?>/img/svg-sprite/svg-sprite.svg#arrow-down"></use>
                            </svg>
                        </span>
                    </div>
                    <div class="filter-modal__option" data-filtertype="condition">
                        <span class="filter-modal__option-label">Состояние закупки</span>
                        <span class="filter-modal__option-icon">
                            <svg class="dropdown-search__toggler" width="12" height="8">
                                <use href="<?= $this->GetFolder() ?>/img/svg-sprite/svg-sprite.svg#arrow-down"></use>
                            </svg>
                        </span>
                    </div>
                    <div class="filter-modal__option" data-filtertype="periods">
                        <span class="filter-modal__option-label">Период публикации</span>
                        <span class="filter-modal__option-icon">
                            <svg class="dropdown-search__toggler" width="12" height="8">
                                <use href="<?= $this->GetFolder() ?>/img/svg-sprite/svg-sprite.svg#arrow-down"></use>
                            </svg>
                        </span>
                    </div>
                </div>

                <div class="filter-modal__filters filter-modal__filters--types">
                    <div class="search-list">
                        <div class="search-list__list">
                            <? foreach ($arResult['FILTER']['METHODS'] as $method): ?>
                                <div class="search-list__option" data-value="<?= $method['ID'] ?>">
                                    <div class="search-list__option-text">
                                        <div class="search-list__option-title"><?= htmlspecialchars($method['NAME']) ?>
                                        </div>
                                    </div>
                                    <div class="search-list__option-remove">
                                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                            xmlns="http://www.w3.org/2000/svg">
                                            <path d="M3.75 3.75L10 10M16.25 16.25L10 10M10 10L16.25 3.75M10 10L3.75 16.25"
                                                stroke="#161333" stroke-width="1.5" />
                                        </svg>
                                    </div>
                                </div>
                            <? endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="filter-modal__filters filter-modal__filters--condition">
                    <div class="search-list">
                        <div class="search-list__list">
                            <? foreach ($arResult['FILTER']['CONDITIONS'] as $condition): ?>
                                <div class="search-list__option" data-value="<?= $condition['ID'] ?>">
                                    <div class="search-list__option-text">
                                        <div class="search-list__option-title"><?= htmlspecialchars($condition['NAME']) ?>
                                        </div>
                                    </div>
                                    <div class="search-list__option-remove">
                                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                            xmlns="http://www.w3.org/2000/svg">
                                            <path d="M3.75 3.75L10 10M16.25 16.25L10 10M10 10L16.25 3.75M10 10L3.75 16.25"
                                                stroke="#161333" stroke-width="1.5" />
                                        </svg>
                                    </div>
                                </div>
                            <? endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="filter-modal__filters filter-modal__filters--periods">
                    <div class="calendar__picker calendar__picker--inline" type="text" data-type="range"></div>
                </div>
            </div>
            <div class="filter-modal__footer">
                <button class="filter-modal__footer-apply">Применить</button>
                <button class="filter-modal__footer-reset">Сбросить</button>
            </div>
        </div>
    </div>
</div>

<script>
    (window.BX || top.BX).message(<?= \Bitrix\Main\Web\Json::encode($arResult['JS_MESSAGES']) ?>);
    BX.ready(function () {
        const procurementComponent = new ProcurementComponent({
            initialItems: <?= \Bitrix\Main\Web\Json::encode([]) ?>,
            signedParams: '<?= $this->getComponent()->getSignedParameters() ?>',
            componentName: '<?= $this->getComponent()->getName() ?>',
            containerId: 'vue-procurement-container',
            buttonId: 'load-more-btn',
            newsCount: <?= (int) ($arParams['NEWS_COUNT'] ?? 5) ?>
        });
        
        document.querySelector('.procurement__clear-options button').addEventListener('click', () => {
            procurementComponent.resetFilters();
        });
        document.querySelector('.filter-modal__footer-reset').addEventListener('click', () => {
            procurementComponent.resetFilters();
        });
    });
</script>