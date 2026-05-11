<?
use Bitrix\Main\Loader,
Bitrix\Main\Page\Asset,
Bitrix\Main\Context,
Bitrix\Main\Type\Collection;


class ScheduleShare extends \CBitrixComponent {

    private function getChartData()
    {
        return [
            'labels' => $this->arParams['LABELS'],
            'data' => $this->arParams['DATA'],
            'backgroundColor' => $this->arParams['COLOR'],
        ];
    }

    public function executeComponent()
    {
        if (!Loader::includeModule('iblock')) {
            ShowError('Модуль "Инфоблоки" не загружен');
            return;
        }

        if(is_array($this->arParams['LABELS']) && is_array($this->arParams['DATA']) && is_array($this->arParams['COLOR'])) {
            $this->getChartData();
            $this->arResult['DATA'] = $this->getChartData();
        } else {
            ShowError('Labels должен быть массивом');
            return;
        }

        $libJS = __DIR__;

        $this->arResult["LIB_JS"] =  explode('/home/bitrix/www', $libJS)[1]     . "/.default/chart.min.js";
        
        $this->includeComponentTemplate();
    }
}

?>