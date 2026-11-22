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

namespace core\PHPLibrary\Page\Admin;

use \core\PHPLibrary\InterfacePage as InterfacePage;
use \core\PHPLibrary\SystemCore as CMSCore;
use \core\PHPLibrary\SystemCore\Locale as CMSLocale;
use \core\PHPLibrary\CoreInterface as CoreInterface;
use \core\PHPLibrary\User as User;
use \core\PHPLibrary\UserGroup as UserGroup;
use \core\PHPLibrary\EntryCategory as EntryCategory;
use \core\PHPLibrary\Entries as Entries;
use \core\PHPLibrary\Theme\Collector as ThemeCollector;
use \core\PHPLibrary\Page as Page;
use \core\PHPLibrary\TraitPage as TraitPage;
use \core\PHPLibrary\Pagination as Pagination;
use \DOMDocument as DOMDocument;
use \DOMImplementation as DOMImplementation;

/**
 * Страница со списком записей
 */
class PageEntries implements InterfacePage
{
  use TraitPage;

  const LANG_PAGE_NAVIGATION_LABLE_TEMPLATE = 'PAGE_CONTENT_NAVIGATION_%s_LABEL';

  /**
   * Допустимые правила сортировки
   */
  private const ALLOWED_SORT_RULES = [
    'by_createdtimestamp_increase',
    'by_createdtimestamp_decrease',
    'by_updatedtimestamp_increase',
    'by_updatedtimestamp_decrease',
    'by_alphabet_increase',
    'by_alphabet_decrease',
  ];

  public CoreInterface $CMSCore;
  public Page $page;
  public string $assembled = '';
  public array $navigationSubsections = [
    'index' => [
      'name' => 'index',
      'iconName' => 'index',
      'link' => '/',
      'permanent' => true,
      'isActive' => false,
      'permission' => null,
    ],
    'entries' => [
      'name' => 'entries',
      'iconName' => 'entries',
      'link' => '/entries',
      'permanent' => false,
      'isActive' => true,
      'permission' => 'hasPermissionEditorEntriesEdit',
    ],
    'pages' => [
      'name' => 'pages',
      'iconName' => 'pages',
      'link' => '/pages',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionEditorPagesStaticEdit',
    ],
    'compositePages' => [
      'name' => 'compositePages',
      'iconName' => 'compositePages',
      'link' => '/compositePages',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionEditorCompositePagesEdit',
    ],
    'categories' => [
      'name' => 'categories',
      'iconName' => 'entriesCategories',
      'link' => '/entriesCategories',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionEditorEntriesCategoriesEdit',
    ],
    'comments' => [
      'name' => 'comments',
      'iconName' => 'entriesComments',
      'link' => '/entriesComments',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionModerEntriesCommentsManagement',
    ],
    'samples' => [
      'name' => 'samples',
      'iconName' => 'entriesSamples',
      'link' => '/entriesSamples',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionEditorEntriesEdit',
    ],
    'forms' => [
      'name' => 'forms',
      'iconName' => 'forms',
      'link' => '/forms',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionAdminFormsManagement',
    ],
    'blocks' => [
      'name' => 'blocks',
      'iconName' => 'contentBlocks',
      'link' => '/contentBlocks',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionEditorContentBlocksEdit',
    ]
  ];

  /**
   * __construct
   * 
   * @param CoreInterface $CMSCore
   * @param Page $page
   */
  public function __construct(CoreInterface $CMSCore, Page $page)
  {
    $this->CMSCore = $CMSCore;
    $this->page = $page;
  }

  /**
   * Получить группу текущего авторизованного пользователя админки
   * 
   * @return ?UserGroup
   */
  private function getCurrentUserGroup() : ?UserGroup
  {
    /** @var User|null $user */
    $user = $this->CMSCore->client->getUser(2);
    if ($user === null) {
      return null;
    }

    $user->initData(['metadata']);

    /** @var UserGroup|null $userGroup */
    $userGroup = $user->getGroup();
    if ($userGroup === null) {
      return null;
    }

    $userGroup->initData(['permissions']);

    return $userGroup;
  }

  /**
   * Проверить, есть ли у текущего пользователя право редактирования записей
   * 
   * @return bool
   */
  private function currentUserCanEditEntries() : bool
  {
    $userGroup = $this->getCurrentUserGroup();

    return $userGroup !== null
      && method_exists($userGroup, 'hasPermissionEditorEntriesEdit')
      && $userGroup->hasPermissionEditorEntriesEdit();
  }

  /**
   * Собрать страницу ошибки и подменить итоговую сборку
   * 
   * @param int $httpCode
   * 
   * @return void
   */
  private function assemblyError(int $httpCode) : void
  {
    http_response_code($httpCode);

    $pageError = new PageError($this->CMSCore, $this->page, $httpCode);
    $pageError->assembly();
    $this->assembled = $pageError->assembled;
  }

  /**
   * Отфильтровать подразделы по правам текущего пользователя и состоянию компонентов ядра
   *
   * @param UserGroup $userGroup
   *
   * @return void
   */
  private function filterSubsections(UserGroup $userGroup) : void
  {
    foreach ($this->navigationSubsections as $index => $subsection) {
      $permission = $subsection['permission'] ?? null;
      
      if ($permission !== null) {
        $allowed = method_exists($userGroup, $permission) && $userGroup->{$permission}();
        if (!$allowed) {
          unset($this->navigationSubsections[$index]);
          continue;
        }
      }

      $componentName = null;
      switch ($subsection['name']) {
        case 'entries':
        case 'categories':
        case 'comments':
        case 'samples':
          $componentName = 'entries';
          break;
        case 'pages':
          $componentName = 'pagesStatic';
          break;
        case 'compositePages':
          $componentName = 'compositePages';
          break;
      }

      if ($componentName !== null && !$this->CMSCore->isComponentEnabled($componentName)) {
        unset($this->navigationSubsections[$index]);
      }
    }
  }

  /**
   * Инициализация подразделов
   * 
   * @return void
   */
  public function initSubnavigation() : void
  {
    // Скрываем подраздел, если компонент записей отключен в ядре
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return;
    }

    /** @var UserGroup|null $userGroup */
    $userGroup = $this->getCurrentUserGroup();
    if ($userGroup === null) {
      return;
    }

    // Показываем навигацию только тем, у кого есть хоть какое-то право контент-раздела
    $hasAnyAccess = (method_exists($userGroup, 'hasAnyEditorPermission')
        && $userGroup->hasAnyEditorPermission())
      || $userGroup->hasPermissionModerEntriesCommentsManagement()
      || $userGroup->hasPermissionAdminFormsManagement();

    if (!$hasAnyAccess) {
      return;
    }

    $this->filterSubsections($userGroup);

    $themeSource =& $this->CMSCore->theme->core->source;
    $this->initAdminPanelSubnavigation($this->CMSCore, $themeSource);
  }

  /**
   * Сборка списка локализаций для записи
   * 
   * @param array $localesData
   * 
   * @return string
   */
  private function assemblyLocalesItems(array $localesData) : string
  {
    $document = new DOMDocument('1.0', 'UTF-8');

    foreach ($localesData as $localeData) {
      $itemElement = $document->createElement('li', $localeData['title']);
      $itemElement->setAttribute('class', 'grid-table__locale');

      if (!empty($localeData['iconURL'])) {
        $iconElement = $document->createElement('img');
        $iconElement->setAttribute('class', 'grid-table__locale-icon');
        $iconElement->setAttribute('src', $localeData['iconURL']);
        $itemElement->prepend($iconElement);
      }

      $document->appendChild($itemElement);
    }

    return $document->saveHTML();
  }

  /**
   * Сборка query string для пагинации
   */
  private function buildQueryString(string $searchValue, string $sortRule) : string
  {
    $basePath = '/admin/entries';

    $parts = [];
    if ($searchValue !== '') {
      $parts[] = 'value=' . urlencode($searchValue);
    }
    $parts[] = 'sort=' . urlencode($sortRule);

    return $basePath . '?' . implode('&', $parts);
  }

  /**
   * Сборка
   * 
   * @return void
   */
  public function assembly() : void
  {
    // Проверка активности компонента записей в ядре CMS
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      $this->assemblyError(403);
      return;
    }

    // Защита от прямого захода по URL без прав
    if (!$this->currentUserCanEditEntries()) {
      $this->assemblyError(403);
      return;
    }

    // Добавление таблицы стилей для страницы
    $this->CMSCore->theme->addStyle(['href' => 'styles/page/entries.css', 'rel' => 'stylesheet']);
    
    $localeData = $this->CMSCore->locale->getData();
    $localeName = $this->CMSCore->locale->getName();

    $paginationItemCurrent = $this->CMSCore->urlp->getParam('pageNumber') !== null ? (int) $this->CMSCore->urlp->getParam('pageNumber') : 0;
    $paginationItemsOnPage = 12;

    // Поиск
    $searchValue = $this->CMSCore->urlp->getParam('value');
    $searchValue = $searchValue !== null ? trim(urldecode($searchValue)) : '';

    // Сортировка
    $sortRule = $this->CMSCore->urlp->getParam('sort') ?? 'by_createdtimestamp_decrease';
    if (!in_array($sortRule, self::ALLOWED_SORT_RULES, true)) {
      $sortRule = 'by_createdtimestamp_decrease';
    }

    $entriesTableItemsAssembled = [];

    $entries = new Entries($this->CMSCore);

    // Локаль для поиска: используем языковую локаль текущего интерфейса (ru_RU, en_US).
    // Админская локаль ('admin') не подходит — в JSON-текстах записей ключ именно языковой.
    $entriesSearchLocaleName = $this->CMSCore->locale->getName();
    // Локаль для отображения заголовков в таблице — оставляем admin-локаль как было.
    $entriesLocale = $this->CMSCore->getCMSLocale('admin');
    $entriesLocaleName = $entriesLocale->getName();

    if ($searchValue !== '') {
      // Поиск: используется уже готовый метод search() + getCountBySearch()
      $entriesObjects = $entries->search(
        $searchValue,
        $entriesSearchLocaleName,
        ['limit' => [$paginationItemsOnPage, $paginationItemCurrent * $paginationItemsOnPage]]
      );
      $entriesTotal = $entries->getCountBySearch($searchValue, $entriesSearchLocaleName);
    } else {
      // Обычный список с сортировкой
      $entriesObjects = $entries->getAll(
        ['limit' => [$paginationItemsOnPage, $paginationItemCurrent * $paginationItemsOnPage]],
        false,
        $sortRule
      );
      $entriesTotal = $entries->getCountTotal();
    }

    $pagination = new Pagination(
      $this->CMSCore,
      $entriesTotal,
      $paginationItemsOnPage,
      $paginationItemCurrent,
      $this->buildQueryString($searchValue, $sortRule),
      false
    );
    $pagination->assembly();

    unset($entries);

    foreach ($entriesObjects as $index => $object) {
      $object->initData(['id', 'texts', 'name', 'createdUnixTimestamp', 'updatedUnixTimestamp', 'metadata', 'categoryID', 'authorID']);

      $entryCategoryID = $object->getCategoryID();
      $entryCategory = new EntryCategory($this->CMSCore, $entryCategoryID);
      $entryCategory->initData(['texts']);

      $createdDateTimestamp = $object->getCreatedUnixTimestamp();
      $publishedDateTimestamp = $object->getPublishedUnixTimestamp();
      $updatedDateTimestamp = $object->getUpdatedUnixTimestamp();

      $entryTitle = $object->getTitle($entriesLocaleName);
      $entryDescription = $object->getDescription($entriesLocaleName);

      $entryTitle = strip_tags($entryTitle);
      $entryDescription = strip_tags($entryDescription);

      $entryAuthor = $object->getAuthor();
      if ($entryAuthor !== null) {
        $entryAuthor->initData(['login']);
      }

      $completedLocalesData = $object->getCompletedLocalesData($this->CMSCore);
      $completedLocales = $this->assemblyLocalesItems($completedLocalesData);
      $entrySEOStatus = !empty($object->getCompletedSEOTexts())
        ? '<span style="color: green;">Оптимизировано</span>'
        : '<span style="color: red;">Не оптимизировано</span>';

      $entryAuthorLogin = $entryAuthor !== null ? $entryAuthor->getLogin() : 'User deleted';

      $templatesAssembled = [];
      $templateContent = ThemeCollector::getTemplateFileContent(
        $this->CMSCore->theme,
        'templates/page/entries/tableItem.tpl'
      );

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_INDEX')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'ENTRY_INDEX', $index);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_ID')) {
        $value = $object !== null ? $object->getID() : 0;
        ThemeCollector::addTemplateVariable($templatesAssembled, 'ENTRY_ID', $value);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_NAME')) {
        $value = $object !== null ? $object->getName() : '';
        ThemeCollector::addTemplateVariable($templatesAssembled, 'ENTRY_NAME', $value);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_TITLE')) {
        $value = $object !== null ? $object->getTitle($localeName) : '';
        ThemeCollector::addTemplateVariable(
          $templatesAssembled,
          'ENTRY_TITLE',
          str_replace(
            ThemeCollector::DECODED_ENTITIES,
            ThemeCollector::SAFE_SYMBOLS,
            htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
          )
        );
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_DESCRIPTION')) {
        $value = $object !== null ? $object->getDescription($localeName) : '';
        ThemeCollector::addTemplateVariable(
          $templatesAssembled,
          'ENTRY_DESCRIPTION',
          str_replace(
            ThemeCollector::DECODED_ENTITIES,
            ThemeCollector::SAFE_SYMBOLS,
            htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
          )
        );
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_CATEGORY_TITLE')) {
        $value = $entryCategory !== null ? $entryCategory->getTitle($localeName) : '';
        ThemeCollector::addTemplateVariable(
          $templatesAssembled,
          'ENTRY_CATEGORY_TITLE',
          str_replace(
            ThemeCollector::DECODED_ENTITIES,
            ThemeCollector::SAFE_SYMBOLS,
            htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
          )
        );
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_PUBLISHED_STATUS')) {
        $value = $object->isPublished() ? 'published' : 'not-published';
        ThemeCollector::addTemplateVariable($templatesAssembled, 'ENTRY_PUBLISHED_STATUS', $value);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_URL')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'ENTRY_URL', $object->getURL());
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_AUTHOR_LOGIN')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'ENTRY_AUTHOR_LOGIN', $entryAuthorLogin);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_LOCALES_LIST')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'ENTRY_LOCALES_LIST', $completedLocales);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_SEO_STATUS')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'ENTRY_SEO_STATUS', $entrySEOStatus);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_CREATED_DATE_TIMESTAMP')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'ENTRY_CREATED_DATE_TIMESTAMP', date('d.m.Y H:i:s', $createdDateTimestamp));
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_PUBLISHED_DATE_TIMESTAMP')) {
        $value = $publishedDateTimestamp > 0 ? date('d.m.Y H:i:s', $publishedDateTimestamp) : '-';
        ThemeCollector::addTemplateVariable($templatesAssembled, 'ENTRY_PUBLISHED_DATE_TIMESTAMP', $value);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_UPDATED_DATE_TIMESTAMP')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'ENTRY_UPDATED_DATE_TIMESTAMP', date('d.m.Y H:i:s', $updatedDateTimestamp));
      }

      $entriesTableItemsAssembled[] = ThemeCollector::assemblyFileContent(
        $this->CMSCore->theme,
        'templates/page/entries/tableItem.tpl',
        $templatesAssembled
      );
    }

    /** @var string $site_page Содержимое шаблона страницы */
    $this->assembled = ThemeCollector::assemblyFileContent(
      $this->CMSCore->theme, 'templates/page/entries.tpl',
      [
        'PAGE_ENTRIES_PAGINATION' => $pagination->assembled,
        'ADMIN_PANEL_PAGE_NAME' => 'entries',
        'ADMIN_PANEL_ENTRIES_TABLE' => ThemeCollector::assemblyFileContent(
          $this->CMSCore->theme, 'templates/page/entries/table.tpl',
          [
            'ADMIN_PANEL_ENTRIES_TABLE_ITEMS' => implode($entriesTableItemsAssembled)
          ]
        ),
        'ENTRIES_SEARCH_VALUE' => htmlspecialchars($searchValue, ENT_QUOTES, 'UTF-8'),
        'ENTRIES_SORT_VALUE'   => htmlspecialchars($sortRule, ENT_QUOTES, 'UTF-8'),
      ]
    );
  }
}