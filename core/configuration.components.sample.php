<?php
/**
 * CMS «ГИРВАС»
 *
 * Включена в Реестр российского программного обеспечения Минцифры РФ
 * Реестровый номер: №25012 от 27.11.2024
 *
 * @link        https://gitflic.ru/project/garbalo/cms-girvas Репозиторий продукта
 * @link        https://cms-girvas.ru Сайт продукта
 *
 * @copyright   Copyright (c) 2021 - 2027, ИП Шестаков А.Р., «Карельский разработчик» (https://карельский-разработчик.рф/)
 * Все права защищены.
 *
 * @license     https://gitflic.ru/project/garbalo/cms-girvas/LICENSE.md
 * @author      Андрей Шестаков <andrey.shestakov@karelian-developer.ru>
 *
 * @support     support@karelian-developer.ru
 */

/**
 * Конфигурация компонентов системы.
 *
 * true  — компонент подключён;
 * false — компонент отключён: обращения к его таблицам БД не выполняются,
 *         соответствующие маршруты и обработчики недоступны (HTTP 404).
 *
 * ВНИМАНИЕ: при наличии данного файла отсутствующий ключ трактуется как «отключён».
 * При отсутствии файла сохраняётся режим обратной совместимости — включено всё.
 */
$configuration = [
  'entries'        => true,  // Записи
  'entryComments'  => true,  // Комментарии к записям (зависит от entries)
  'staticPages'    => true,  // Статические страницы
  'feeds'          => true,  // Фиды (зависит от entries)
  'search'         => true,  // Поиск по записям (зависит от entries)
  'users'          => true,  // Пользователи
  'media'          => true,  // Медиафайлы
  'analytics'      => true,  // Аналитика
];