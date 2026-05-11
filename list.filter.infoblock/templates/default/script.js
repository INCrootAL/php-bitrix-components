BX.namespace('ProcurementComponent');

'use strict';

class ProcurementComponent {
    constructor(config) {
        this.initialItems = config.initialItems;
        this.signedParams = config.signedParams;
        this.componentName = config.componentName;
        this.containerId = config.containerId;
        this.buttonId = config.buttonId;
        this.newsCount = config.newsCount || 5;
        
        this.app = null;
        this.vueInstance = null;
        this.currentFilters = {};
        this.filterState = {
            methods: [],
            conditions: [],
            dateRange: null
        };
        this.init();
    }
    
    init() {
        this.createVueApp();
        this.bindEvents();
        this.initFilterHandlers();
        this.initMobileFilter();
        this.applyUrlFilters();
    }
    
    createVueApp() {
        const self = this;
        
        this.app = BX.Vue3.createApp({
            data() {
                return {
                    items: [],
                    page: 2,
                    loading: false,
                    hasMoreItems: true,
                    currentFilters: {},
                    isFilterActive: false,
                    initialItemsLoaded: false,
                }
            },
            mounted() {
                if (!this.initialItemsLoaded) {
                    this.items = [...self.initialItems];
                    this.initialItemsLoaded = true;
                }
            },
            methods: {
                loadNews(isFilterChange = false, resetContainer = false) {
                    if (this.loading) return;
                    
                    this.loading = true;
                    this.updateButtonText();
                    
                    if (isFilterChange || resetContainer) {
                        this.page = 1;
                        this.isFilterActive = Object.keys(this.currentFilters).length > 0;
                        if (resetContainer) {
                            this.items = [];
                        }
                    }
                    
                    const requestData = {
                        page: this.page,
                        filters: this.currentFilters
                    };
                    
                    BX.ajax.runComponentAction(
                        self.componentName, 
                        'loadMoreNews', 
                        {
                            mode: 'ajax',
                            signedParameters: self.signedParams,
                            data: requestData
                        }
                    ).then((response) => {
                        if (response.data.items && response.data.items.length > 0) {
                            if (this.page === 1) {
                                this.items = response.data.items;
                            } else {
                                this.items = [...this.items, ...response.data.items];
                            }
                            this.page++;
                            this.hasMoreItems = response.data.hasMore;
                        } else {
                            this.hasMoreItems = false;
                            if (this.page === 1) {
                                this.items = [];
                            }
                        }
                        this.loading = false;
                        this.updateButtonText();
                    
                        self.updateUrlWithFilters();
                    }).catch((error) => {
                        console.error('Ошибка загрузки закупок:', error);
                        this.loading = false;
                        this.updateButtonText();
                    });
                },
                
                updateButtonText() {
                    const button = document.getElementById(self.buttonId);
                    if (button) {
                        if (this.loading) {
                            button.textContent = 'Загрузка...';
                            button.disabled = true;
                        } else {
                            button.textContent = 'Показать еще';
                            button.disabled = false;
                        }
                        button.style.display = this.hasMoreItems ? 'block' : 'none';
                    }
                },
                
                applyFilter(filters, fromUrl = false) {
                    this.currentFilters = { ...filters };
                    document.getElementById('initial-procurement').style.display = 'none';

                    this.loading = true;
                    this.updateButtonText();
                    
                    const requestData = {
                        page: 1,
                        filters: this.currentFilters
                    };
                    
                    BX.ajax.runComponentAction(
                        self.componentName, 
                        'loadMoreNews', 
                        {
                            mode: 'ajax',
                            signedParameters: self.signedParams,
                            data: requestData
                        }
                    ).then((response) => {
                        this.loading = false;
                        
                        if (response.data.items && response.data.items.length > 0) {
                            this.items = response.data.items;
                            this.page = 2;
                            this.hasMoreItems = response.data.hasMore;
                            self.showNoResultsMessage(false);
                        } else {
                            this.items = [];
                            this.hasMoreItems = false;
                            self.showNoResultsMessage(true);
                        }
                        this.updateButtonText();
                        if (!fromUrl) {
                            self.updateUrlWithFilters();
                        }
                    }).catch((error) => {
                        console.error('Ошибка загрузки закупок:', error);
                        this.loading = false;
                        this.updateButtonText();
                        self.showNoResultsMessage(false);
                    });
                },
                
                resetFilters(fromUrl = false) {
                    this.page = 1;
                    this.currentFilters = {};
                    this.isFilterActive = false;
                    document.getElementById('initial-procurement').style.display = 'grid';
                    self.showNoResultsMessage(false);
                    this.items = [];
                    this.hasMoreItems = true;
                    this.updateButtonText();
                    
                    if (!fromUrl) {
                        self.resetFilterUI();
                        self.clearUrlFilters();
                    }
                },
                
                stripTags(text) {
                    if (!text) return '';

                    const allowedTags = '<pre></pre><b></b><em></em><u></u><ul></ul><li></li><ol></ol>';
                    const tags = allowedTags.split(',').filter(tag => tag.trim());
                    const allowedPattern = tags.map(tag => {
                        const cleanTag = tag.replace(/[<>]/g, '');
                        return `<\/?${cleanTag}[^>]*>`;
                    }).join('|');
                    
                    return text.replace(
                        new RegExp(`<(?!\\/?(${allowedPattern})\\s*\\/?)[^>]+>`, 'gi'),
                        ''
                    );
                },
                
                openEdit(params) {
                    if (!params) return;
                    sidePanel.openWithParams(params);
                },
                
                deleteItem(id) {
                    if (!id) return;
                    sidePanel.deleteElement(id)
                },

                getFirstMethodName(item) {
                    if (!item.PROPERTY || !item.PROPERTY.METHOD || !item.PROPERTY.METHOD[0]) return '';
                    return item.PROPERTY.METHOD[0].NAME || '';
                },
                
                getFirstUrl(item) {
                    if (!item.PROPERTY || !item.PROPERTY.URL || !item.PROPERTY.URL[0]) return '#';
                    return item.PROPERTY.URL[0];
                },
                
                getFirstNameText(item) {
                    if (!item.PROPERTY || !item.PROPERTY.NAME || !item.PROPERTY.NAME[0]) return '';
                    const name = item.PROPERTY.NAME[0];
                    return this.stripTags(name.TEXT || '');
                },
                
                hasFinished(item) {
                    return item.PROPERTY && 
                        item.PROPERTY.FINISHED && 
                        Array.isArray(item.PROPERTY.FINISHED) && 
                        !item.PROPERTY.FINISHED[0];
                },
                
                getDeadlineText(item) {
                    if (!item.PROPERTY || !item.PROPERTY.DEADLINE || !item.PROPERTY.DEADLINE[0]) return '';
                    return 'Прием заявок до: ' + item.PROPERTY.DEADLINE[0];
                },
                
                getDeadlineTime(item) {
                    return item.PROPERTY?.DEADLINE_TIME || '';
                },
            },
            template: `
                <div class="procurement__item" v-for="item in items" :key="item.ID">
                    <div class="procurement-card">
                        <!-- Блок редактирования -->
                        <div class="ui-btn-container" v-if="item.EDIT_MODE">
                            <button class="ui-btn ui-btn-primary ui-btn-icon-edit"
                                @click="openEdit(item.EDIT_MODE_CREATE_NEWS)"
                                style="background: #60bae3;border-color:#60bae3">
                                <span class="ui-btn-icon"></span>
                            </button>
                            <button class="ui-btn"
                                @click="deleteItem(item.ID)"
                                style="background: #F4D2D5;border-color:#F4D2D5;color:#B72E39">
                                <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 26 26">
                                    <path fill="#B72E39" fill-rule="evenodd"
                                        d="M4,1.13450017 L4,0.134500167 L6,0.134500167 L6,1.13450017 L8.5,1.13450017 C9.32842712,1.13450017 10,1.80607304 10,2.63450017 L10,3.13450017 L0,3.13450017 L0,2.63450017 C-1.01453063e-16,1.80607304 0.671572875,1.13450017 1.5,1.13450017 L4,1.13450017 Z M1,4.13450017 L9,4.13450017 L8.28101869,12.22304 C8.23515756,12.7389776 7.80291791,13.1345002 7.28494604,13.1345002 L2.71505396,13.1345002 C2.19708209,13.1345002 1.76484244,12.7389776 1.71898131,12.22304 L1,4.13450017 Z"
                                        transform="translate(8 6)"/>
                                </svg>
                            </button>
                        </div>
                        <div class="procurement-card__block">
                            <!-- Статус - берем первый элемент массива METHOD -->
                            <p class="procurement-card__status">
                                {{ getFirstMethodName(item) }}
                            </p>
                            <!-- Заголовок - берем первый элемент массива NAME и его TEXT -->
                            <h2 class="procurement-card__heading">
                                <a :href="getFirstUrl(item)">
                                    {{ getFirstNameText(item) }}
                                </a>
                            </h2>
                            <ul class="procurement-card__list">
                                <!-- Если есть FINISHED и массив не пустой -->
                                <template v-if="hasFinished(item)">
                                    <li class="procurement-card__item">Активно</li>
                                    <li class="procurement-card__item">{{ getDeadlineText(item) }}</li>
                                    <li class="procurement-card__item" v-if="getDeadlineTime(item)">{{ getDeadlineTime(item) }}</li>
                                    <li class="procurement-card__item" v-else>Срок не указан</li>
                                </template>
                                <template v-else>
                                    <li class="procurement-card__item procurement-card__item--disabled">Завершено</li>
                                    <li class="procurement-card__item procurement-card__item--disabled">{{ getDeadlineText(item) }}</li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </div>
            `
        });
        
        this.vueInstance = this.app.mount('#' + this.containerId);
    }
    
    bindEvents() {
        const button = document.getElementById(this.buttonId);
        if (button) {
            button.addEventListener('click', () => {
                if (this.vueInstance && this.vueInstance.loadNews) {
                    this.vueInstance.loadNews(false, false);
                }
            });
        }
    }
    
    initFilterHandlers() {
        this.filterState = {
            methods: [],
            conditions: [],
            dateRange: null
        };
        
        document.querySelectorAll('.procurement__option:first-child .search-list__option[data-value]').forEach(el => {
            el.addEventListener('click', (e) => {
                e.preventDefault();
                const methodId = parseInt(el.dataset.value);
                const methodName = el.querySelector('.search-list__option-title').textContent.trim();
                const index = this.filterState.methods.findIndex(m => m.id === methodId);
                if (index > -1) {
                    this.filterState.methods.splice(index, 1);
                    el.classList.remove('selected');
                } else {
                    this.filterState.methods.push({ id: methodId, name: methodName });
                    el.classList.add('selected');
                }
                
                this.applyCombinedFilter();
            });
        });
        
        // Conditions filter
        document.querySelectorAll('.procurement__option:nth-child(2) .search-list__option[data-value]').forEach(el => {
            el.addEventListener('click', (e) => {
                e.preventDefault();
                const conditionId = el.dataset.value;
                const conditionName = el.querySelector('.search-list__option-title').textContent.trim();
                
                const index = this.filterState.conditions.findIndex(c => c.id === conditionId);
                if (index > -1) {
                    this.filterState.conditions.splice(index, 1);
                    el.classList.remove('selected');
                } else {
                    this.filterState.conditions.push({ id: conditionId, name: conditionName });
                    el.classList.add('selected');
                }
                
                this.applyCombinedFilter(); 
            });
        });
        
        this.initDateFilter();
        
        const clearButton = document.querySelector('.procurement__clear-options button');
        if (clearButton) {
            clearButton.addEventListener('click', () => {
                this.resetFilters();
            });
        }
    }
    
    initMobileFilter() {
        const mobileFilterBtn = document.querySelector('.procurement__options-mobile-btn');
        const modal = document.querySelector('.procurement__filter-modal');
        const closeBtn = document.querySelector('.filter-modal__header-close');
        const backBtn = document.querySelector('.filter-modal__header-back');
        const applyBtn = document.querySelector('.filter-modal__footer-apply');
        const resetBtn = document.querySelector('.filter-modal__footer-reset');
        
        if (mobileFilterBtn && modal) {
            mobileFilterBtn.addEventListener('click', () => {
                modal.classList.add('active');
            });
            
            if (closeBtn) {
                closeBtn.addEventListener('click', () => {
                    modal.classList.remove('active');
                });
            }
            
            if (backBtn) {
                backBtn.addEventListener('click', () => {
                    const filters = modal.querySelectorAll('.filter-modal__filters');
                    filters.forEach(filter => filter.classList.remove('active'));
                    modal.querySelector('.filter-modal__options').classList.add('active');
                });
            }
            
            const filterOptions = modal.querySelectorAll('.filter-modal__option');
            filterOptions.forEach(option => {
                option.addEventListener('click', () => {
                    const filterType = option.dataset.filtertype;
                    modal.querySelector('.filter-modal__options').classList.remove('active');
                    modal.querySelector(`.filter-modal__filters--${filterType}`).classList.add('active');
                });
            });
            
            if (applyBtn) {
                applyBtn.addEventListener('click', () => {
                    this.applyCombinedFilter();
                    modal.classList.remove('active');
                });
            }
            
            if (resetBtn) {
                resetBtn.addEventListener('click', () => {
                    this.resetFilters();
                    modal.classList.remove('active');
                });
            }
            
            this.initMobileFilterHandlers();
        }
    }
    
    initMobileFilterHandlers() {
        const modal = document.querySelector('.procurement__filter-modal');
        
        // Mobile methods filter
        modal.querySelectorAll('.filter-modal__filters--types .search-list__option[data-value]').forEach(el => {
            el.addEventListener('click', (e) => {
                e.preventDefault();
                const methodId = parseInt(el.dataset.value);
                const methodName = el.querySelector('.search-list__option-title').textContent.trim();
                
                const index = this.filterState.methods.findIndex(m => m.id === methodId);
                if (index > -1) {
                    this.filterState.methods.splice(index, 1);
                    el.classList.remove('selected');
                } else {
                    this.filterState.methods.push({ id: methodId, name: methodName });
                    el.classList.add('selected');
                }
            });
        });

        // Mobile conditions filter
        modal.querySelectorAll('.filter-modal__filters--condition .search-list__option[data-value]').forEach(el => {
            el.addEventListener('click', (e) => {
                e.preventDefault();
                const conditionId = el.dataset.value;
                const conditionName = el.querySelector('.search-list__option-title').textContent.trim();
                
                const index = this.filterState.conditions.findIndex(c => c.id === conditionId);
                if (index > -1) {
                    this.filterState.conditions.splice(index, 1);
                    el.classList.remove('selected');
                } else {
                    this.filterState.conditions.push({ id: conditionId, name: conditionName });
                    el.classList.add('selected');
                }
            });
        });
        
        this.initMobileDateFilter();
    }
    
    initDateFilter() {
        const calendarContainer = document.querySelector('.calendar');
        if (!calendarContainer) return;
        
        const calendarSelect = calendarContainer.querySelector('.calendar__select');
        if (calendarSelect) {
            calendarSelect.addEventListener('click', () => {
                setTimeout(() => {
                    this.initAirDatepickerHandlers();
                }, 300);
            });
        }
    }

    initAirDatepickerHandlers() {
        const airDatepickerContainer = document.querySelector('.air-datepicker--range-container');
        if (!airDatepickerContainer) {
            return;
        }
        
        const applyButton = airDatepickerContainer.querySelector('button');
        const dateInputs = airDatepickerContainer.querySelectorAll('input');
        
        if (applyButton && dateInputs.length === 2) {
            applyButton.replaceWith(applyButton.cloneNode(true));
            const newApplyButton = airDatepickerContainer.querySelector('button');
            
            newApplyButton.addEventListener('click', () => {
                const from = dateInputs[0].value;
                const to = dateInputs[1].value;
                
                if (from && to) {
                    this.filterState.dateRange = { from, to };
                    this.applyCombinedFilter();
                    this.updateUrlWithFilters();
                }
            });
            
            dateInputs.forEach(input => {
                input.addEventListener('change', () => {
                    const from = dateInputs[0].value;
                    const to = dateInputs[1].value;
                    if (from && to) {
                        this.filterState.dateRange = { from, to };
                        this.applyCombinedFilter();
                        this.updateUrlWithFilters();
                    }
                });
            });
        }
    }
    
    initMobileDateFilter() {
        const mobileCalendarInput = document.querySelector('.filter-modal__filters--periods .calendar__picker');
        if (mobileCalendarInput && window.flatpickr) {
            flatpickr(mobileCalendarInput, {
                mode: "range",
                dateFormat: "Y-m-d",
                onChange: (selectedDates) => {
                    if (selectedDates.length === 2) {
                        this.filterState.dateRange = {
                            from: selectedDates[0].toISOString().split('T')[0],
                            to: selectedDates[1].toISOString().split('T')[0]
                        };
                    } else if (selectedDates.length === 0) {
                        this.filterState.dateRange = null;
                    }
                }
            });
        }
    }
    
    applyCombinedFilter() {
        const filters = {};
        
        if (this.filterState.methods.length > 0) {
            filters.methods = this.filterState.methods.map(m => m.id);
        }
        
        if (this.filterState.conditions.length > 0) {
            filters.conditions = this.filterState.conditions.map(c => c.id);
        }
        
        if (this.filterState.dateRange) {
            filters.dateRange = this.filterState.dateRange;
        }
        
        this.showNoResultsMessage(false);

        if (this.vueInstance) {
            this.vueInstance.applyFilter(filters);
        }
    }

    showNoResultsMessage(show = true) {
        const noResultsMessage = document.getElementById('no-results-message');
        const vueContainer = document.getElementById(this.containerId);
        const loadMoreBtn = document.getElementById(this.buttonId);
        
        if (noResultsMessage) {
            if (show) {
                noResultsMessage.style.display = 'grid';
                if (vueContainer) vueContainer.style.display = 'none';
                if (loadMoreBtn) loadMoreBtn.style.display = 'none';
            } else {
                noResultsMessage.style.display = 'none';
                if (vueContainer) vueContainer.style.display = 'grid';
                if (loadMoreBtn) loadMoreBtn.style.display = 'block';
            }
        }
    }
    
    resetFilterUI() {
        this.filterState = {
            methods: [],
            conditions: [],
            dateRange: null
        };
        
        this.updateFilterDots({});
        
        const filledElements = document.querySelectorAll('.dropdown__filled, .calendar__filled');
        filledElements.forEach(el => {
            el.classList.remove('dropdown--filled', 'calendar--filled');
        });
        
        document.querySelectorAll('.dropdown, .calendar').forEach(container => {
            container.classList.remove('dropdown--filled', 'calendar--active', 'calendar--filled');
        });
        
        document.querySelectorAll('.search-list__option.selected, .search-list__option--selected').forEach(el => {
            el.classList.remove('selected', 'search-list__option--selected');
        });
        
        const airDatepickerInputs = document.querySelectorAll('.air-datepicker--range-container input');
        airDatepickerInputs.forEach(input => {
            input.value = '';
        });

        const airDatepickerContainer = document.querySelector('.procurement__option .air-datepicker--range-container');
        if (airDatepickerContainer) {
            const inputs = airDatepickerContainer.querySelectorAll('input');
            inputs.forEach(input => input.value = '');
        }

        const airDatepickerBody = document.querySelector('.procurement__option .air-datepicker-body');
        if(airDatepickerBody) {
            airDatepickerBody.querySelectorAll('.-selected-, .-range-from-, .-range-to-, .-in-range-').forEach(el => {
                el.classList.remove('-selected-', '-range-from-', '-range-to-', '-in-range-');
            });
        }
        
        const mobileCalendarInput = document.querySelector('.filter-modal__filters--periods .calendar__picker');
        if (mobileCalendarInput && window.flatpickr) {
            const flatpickrInstance = mobileCalendarInput._flatpickr;
            if (flatpickrInstance) {
                flatpickrInstance.clear();
            }
        }
    }

    updateUrlWithFilters() {
        const urlParams = new URLSearchParams();
        
        if (this.filterState.methods.length > 0) {
            this.filterState.methods.forEach(method => {
                urlParams.append('methods[]', method.id);
            });
        }
        
        if (this.filterState.conditions.length > 0) {
            this.filterState.conditions.forEach(condition => {
                urlParams.append('conditions[]', condition.id);
            });
        }
        
        if (this.filterState.dateRange) {
            urlParams.set('date_from', this.filterState.dateRange.from);
            urlParams.set('date_to', this.filterState.dateRange.to);
        }
        
        const newUrl = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
        window.history.replaceState({}, '', newUrl);
    }
    
    clearUrlFilters() {
        window.history.replaceState({}, '', window.location.pathname);
    }

    updateMobileFilterDots(filters = {}) {
        // Фильтр по типам закупки (methods)
        if (filters.methods && filters.methods.length > 0) {
            filters.methods.forEach(methodId => {
                const methodElement = document.querySelector(`.filter-modal__filters--types .search-list__option[data-value="${methodId}"]`);
                if (methodElement) {
                    methodElement.classList.add('search-list__option--selected');
                }
            });
        } else {
            document.querySelectorAll('.filter-modal__filters--types .search-list__option.search-list__option--selected').forEach(el => {
                el.classList.remove('search-list__option--selected');
            });
        }
        
        // Фильтр по состоянию закупки (conditions)
        if (filters.conditions && filters.conditions.length > 0) {
            filters.conditions.forEach(conditionId => {
                const conditionElement = document.querySelector(`.filter-modal__filters--condition .search-list__option[data-value="${conditionId}"]`);
                if (conditionElement) {
                    conditionElement.classList.add('search-list__option--selected');
                }
            });
        } else {
            document.querySelectorAll('.filter-modal__filters--condition .search-list__option.search-list__option--selected').forEach(el => {
                el.classList.remove('search-list__option--selected');
            });
        }

        // Фильтр по периодам (dateRange) - для календаря может потребоваться дополнительная логика
        const periodFilter = document.querySelector('.filter-modal__filters--periods');
        if (periodFilter) {
            if (filters.dateRange) {
                // Здесь можно добавить логику для отображения выбранного периода в мобильном фильтре
                periodFilter.classList.add('calendar--filled');
            } else {
                periodFilter.classList.remove('calendar--filled');
            }
        }
    }

    updateFilterDots(filters = {}) {
        const methodFilter = document.querySelector('.procurement__option:first-child .dropdown');
        if (methodFilter) {
            if (filters.methods && filters.methods.length > 0) {
                methodFilter.classList.add('dropdown--filled');
                
                methodFilter.querySelectorAll('.search-list__option[data-value]').forEach(el => {
                    const elementId = parseInt(el.dataset.value);
                    if (filters.methods.includes(elementId)) {
                        el.classList.add('search-list__option--selected');
                    } else {
                        el.classList.remove('search-list__option--selected');
                    }
                });
            } else {
                methodFilter.classList.remove('dropdown--filled');
                methodFilter.querySelectorAll('.search-list__option[data-value]').forEach(el => {
                    el.classList.remove('search-list__option--selected');
                });
            }
        }
        
        const conditionFilter = document.querySelector('.procurement__option:nth-child(2) .dropdown');
        if (conditionFilter) {
            if (filters.conditions && filters.conditions.length > 0) {
                conditionFilter.classList.add('dropdown--filled');
                
                conditionFilter.querySelectorAll('.search-list__option[data-value]').forEach(el => {
                    const elementValue = el.dataset.value;
                    if (filters.conditions.includes(elementValue)) {
                        el.classList.add('search-list__option--selected');
                    } else {
                        el.classList.remove('search-list__option--selected');
                    }
                });
            } else {
                conditionFilter.classList.remove('dropdown--filled');
                conditionFilter.querySelectorAll('.search-list__option[data-value]').forEach(el => {
                    el.classList.remove('search-list__option--selected');
                });
            }
        }
        
        const dateFilter = document.querySelector('.calendar');
        if (dateFilter) {
            if (filters.dateRange) {
                dateFilter.classList.add('calendar--filled');
            } else {
                dateFilter.classList.remove('calendar--filled');
            }
        }

        this.updateMobileFilterDots(filters);
    } 

    applyUrlFilters() {
        const urlParams = new URLSearchParams(window.location.search);
        const filters = {};
        
        this.filterState = {
            methods: [],
            conditions: [],
            dateRange: null
        };

        if (urlParams.has('methods[]')) {
            const methodIds = urlParams.getAll('methods[]').map(id => parseInt(id));
            filters.methods = methodIds;
            
            methodIds.forEach(methodId => {
                const methodElement = document.querySelector(`.procurement__option:first-child .search-list__option[data-value="${methodId}"]`);
                if (methodElement) {
                    const methodName = methodElement.querySelector('.search-list__option-title').textContent.trim();
                    this.filterState.methods.push({ id: methodId, name: methodName });
                }
            });
        }

        if (urlParams.has('conditions[]')) {
            const conditionIds = urlParams.getAll('conditions[]');
            filters.conditions = conditionIds;
            conditionIds.forEach(conditionId => {
                const conditionElement = document.querySelector(`.procurement__option:nth-child(2) .search-list__option[data-value="${conditionId}"]`);
                if (conditionElement) {
                    const conditionName = conditionElement.querySelector('.search-list__option-title').textContent.trim();
                    this.filterState.conditions.push({ id: conditionId, name: conditionName });
                }
            });
        }

        if (urlParams.has('date_from') && urlParams.has('date_to')) {
            filters.dateRange = {
                from: urlParams.get('date_from'),
                to: urlParams.get('date_to')
            };
            this.filterState.dateRange = filters.dateRange;
        }

        this.updateFilterDots(filters);

        if (Object.keys(filters).length > 0) {
            document.getElementById('initial-procurement').style.display = 'none';
            if (this.vueInstance) {
                this.vueInstance.applyFilter(filters, true);
            }
        }
    }

    applyFilter(filters) {
        if (this.vueInstance) {
            this.vueInstance.applyFilter(filters);
        }
    }
    
    resetFilters() {
        if (this.vueInstance) {
            this.vueInstance.resetFilters();
        }
    }
    
    destroy() {
        if (this.app) {
            this.app.unmount();
            this.vueInstance = null;
        }
    }
}