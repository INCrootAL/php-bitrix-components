<?
$request = \Bitrix\Main\Context::getCurrent()->getRequest();
$params = $request->getQueryList()->toArray();

if (isset($params['date_from']) || isset($params['date_to']) || 
    isset($params['methods']) || isset($params['conditions'])) { 
    $arResult['HIDE_NEWS'] = true;
} else {
    $arResult['HIDE_NEWS'] = false;
}
