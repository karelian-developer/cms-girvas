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
use \core\PHPLibrary\SystemCore as SystemCore;
use \core\PHPLibrary\User as User;
use \core\PHPLibrary\UserGroup as UserGroup;
use \core\PHPLibrary\Entry as Entry;
use \core\PHPLibrary\Template\Collector as ThemeCollector;
use \core\PHPLibrary\Page as Page;
use \core\PHPLibrary\TraitPage as TraitPage;
use \DOMDocument as DOMDocument;

class PageEntry implements InterfacePage
{
  use TraitPage;

  const LANG_PAGE_NAVIGATION_LABLE_TEMPLATE = 'PAGE_ENTRY_NAVIGATION_%s_LABEL';

  public SystemCore $CMSCore;
  public Page $page;
  public string $assembled = '';
  public array $navigationSubsections = [
    'back' => [
      'name' => 'back',
      'iconName' => 'back',
      'link' => '/entries',
      'permanent' => true,
      'isActive' => false,
      'permission' => 'hasPermissionEditorEntriesEdit',
    ],
  ];

  public function __construct(SystemCore $CMSCore, Page $page)
  {
    $this->CMSCore = $CMSCore;
    $this->page = $page;
  }

  /**
   * Получить группу текущего авторизованного пользователя админки
   * 
   * @return UserGroup|null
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

    // Если нет прав на редактирование записей — подразделы не собираем
    if (!$this->currentUserCanEditEntries()) {
      return;
    }

    $themeSource =& $this->CMSCore->theme->core->source;
    $this->initAdminPanelSubnavigation($this->CMSCore, $themeSource);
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

    $this->CMSCore->theme->addStyle(['href' => 'styles/page/entry.css', 'rel' => 'stylesheet']);
    $this->CMSCore->theme->addStyle(['href' => 'styles/nadvoTE.css', 'rel' => 'stylesheet']);
    
    $localeData = $this->CMSCore->locale->getData();
    $localeName = $this->CMSCore->locale->getName();

    $entry = null;
    if ($this->CMSCore->urlp->getPath(2) !== null) {
      $entryID = is_numeric($this->CMSCore->urlp->getPath(2))
        ? (int) $this->CMSCore->urlp->getPath(2)
        : 0;
        
      $entry = Entry::existsByID($this->CMSCore, $entryID)
        ? new Entry($this->CMSCore, $entryID)
        : null;
      
      if ($entry !== null) {
        $entry->initData(['id', 'texts', 'name', 'metadata']);
      } else {
        $this->assemblyError(404);
        return;
      }
    }

    /** ===================
     *  Дополнительные поля
     *  ===================
     */

    /** @var array Типы полей */
    $fieldsTypes = $this->CMSCore->configurator->existsDatabaseEntryValue('entries_additional_field_type')
      ? json_decode($this->CMSCore->configurator->getDatabaseEntryValue('entries_additional_field_type'), true)
      : [];
    /** @var array Категории полей */
    $fieldsCategoriesIDs = $this->CMSCore->configurator->existsDatabaseEntryValue('entries_additional_field_category_id')
      ? json_decode($this->CMSCore->configurator->getDatabaseEntryValue('entries_additional_field_category_id'), true)
      : [];
    /** @var array Заголовки полей */
    $fieldsTitles = $this->CMSCore->configurator->existsDatabaseEntryValue('entries_additional_field_title')
      ? json_decode($this->CMSCore->configurator->getDatabaseEntryValue('entries_additional_field_title'), true)
      : [];
    /** @var array Описания полей */
    $fieldsDescriptions = $this->CMSCore->configurator->existsDatabaseEntryValue('entries_additional_field_description')
      ? json_decode($this->CMSCore->configurator->getDatabaseEntryValue('entries_additional_field_description'), true)
      : [];
    /** @var array Имена полей */
    $fieldsNames = $this->CMSCore->configurator->existsDatabaseEntryValue('entries_additional_field_name')
      ? json_decode($this->CMSCore->configurator->getDatabaseEntryValue('entries_additional_field_name'), true)
      : [];

    $additionalFieldsElements = [];
    foreach ($fieldsTypes as $index => $type) {
      $fieldNameExploded = explode('_', $fieldsNames[$index]);

      foreach ($fieldNameExploded as $stringIndex => $string) {
        if ($stringIndex > 0) {
          $fieldNameExploded[$stringIndex] = ucfirst($string);
        }
      }

      $fieldNameTransformed = implode($fieldNameExploded);

      if ($type === 'textarea') {
        if ($entry !== null) {
          $fieldValue = $entry->getAdditionalFieldData($fieldNameTransformed);
          $fieldValue = $fieldValue !== null ? $fieldValue : '';
        }

        /** @var DOMDocument */
        $document = new DOMDocument('1.0', 'UTF-8');

        $elementValue = isset($fieldValue) ? $fieldValue : '';
        $element = $document->createElement('textarea', $elementValue);
        $element->setAttribute('name', 'entry_additional_field_' . $fieldsNames[$index]);
        $element->setAttribute('data-category-id', $fieldsCategoriesIDs[$index]);

        $document->appendChild($element);

        $documentString = $document->saveHTML($element);

        $additionalFieldsElements[] = ThemeCollector::assemblyFileContent(
          $this->CMSCore->theme, 'templates/page/entry/form/field.tpl',
          [
            'FIELD_DESCRIPTION' => $fieldsDescriptions[$localeName][$index],
            'FIELD_TITLE' => $fieldsTitles[$localeName][$index],
            'FIELD_INPUT' => $documentString
          ]
        );
      } else {
        if ($entry !== null) {
          $fieldValue = $entry->getAdditionalFieldData($fieldNameTransformed);
          $fieldValue = $fieldValue !== null ? $fieldValue : '';
        }

        /** @var DOMDocument */
        $document = new DOMDocument('1.0', 'UTF-8');

        $elementValue = (isset($fieldValue)) ? $fieldValue : '';
        $element = $document->createElement('input');
        $element->setAttribute('name', 'entry_additional_field_' . $fieldsNames[$index]);
        $element->setAttribute('type', $fieldsTypes[$index]);
        $element->setAttribute('data-category-id', $fieldsCategoriesIDs[$index]);
        $element->setAttribute('value', $elementValue);

        $document->appendChild($element);

        $documentString = $document->saveHTML($element);

        $additionalFieldsElements[] = ThemeCollector::assemblyFileContent(
          $this->CMSCore->theme, 'templates/page/entry/form/field.tpl',
          [
            'FIELD_DESCRIPTION' => $fieldsDescriptions[$localeName][$index],
            'FIELD_TITLE' => $fieldsTitles[$localeName][$index],
            'FIELD_INPUT' => $documentString
          ]
        );
      }
    }

    $templatesAssembled = [];
    $templatesEditorAssembled = [];
    $templateContent = ThemeCollector::getTemplateFileContent(
      $this->CMSCore->theme,
      'templates/page/entry.tpl'
    );
    $templateEditorContent = ThemeCollector::getTemplateFileContent(
      $this->CMSCore->theme,
      'templates/page/entry/editor.tpl'
    );

    if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_ID')) {
      $value = $entry !== null ? $entry->getID() : 0;

      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'ENTRY_ID',
        $value
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_TITLE')) {
      $value = $entry !== null ? $entry->getTitle($localeName) : '';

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

    if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_SEO_TITLE')) {
      $value = $entry !== null ? $entry->getSEOTitle($localeName) : '';

      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'ENTRY_SEO_TITLE',
        str_replace(
          ThemeCollector::DECODED_ENTITIES,
          ThemeCollector::SAFE_SYMBOLS,
          htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
        )
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_DESCRIPTION')) {
      $value = $entry !== null ? $entry->getDescription($localeName) : '';
      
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

    if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_SEO_DESCRIPTION')) {
      $value = $entry !== null ? $entry->getSEODescription($localeName) : '';

      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'ENTRY_SEO_DESCRIPTION',
        str_replace(
          ThemeCollector::DECODED_ENTITIES,
          ThemeCollector::SAFE_SYMBOLS,
          htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
        )
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateEditorContent, 'ENTRY_CONTENT')) {
      $value = $entry !== null ? $entry->getContent($localeName) : '';

      ThemeCollector::addTemplateVariable(
        $templatesEditorAssembled,
        'ENTRY_CONTENT',
        str_replace(
          ThemeCollector::DECODED_ENTITIES,
          ThemeCollector::SAFE_SYMBOLS,
          htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
        )
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_KEYWORDS')) {
      $value = $entry !== null ? $entry->getKeywords($localeName) : [];
      
      $valueArray = array_map(function($item) {
        return str_replace(
          ThemeCollector::DECODED_ENTITIES,
          ThemeCollector::SAFE_SYMBOLS,
          htmlspecialchars($item, ENT_QUOTES, 'UTF-8')
        );
      }, $value);
      
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'ENTRY_KEYWORDS',
        $entry !== null ? implode(', ', $valueArray) : ''
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_NAME')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'ENTRY_NAME',
        $entry !== null ? $entry->getName() : ''
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_ADDITIONAL_FIELDS')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'ENTRY_ADDITIONAL_FIELDS',
        implode($additionalFieldsElements)
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_FORM_METHOD')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'ENTRY_FORM_METHOD',
        $entry !== null ? 'PATCH' : 'PUT'
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'ENTRY_PUBLISHED_TIMESTAMP')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'ENTRY_PUBLISHED_TIMESTAMP',
        $entry !== null
          ? date('Y-m-d\TH:i', $entry->getPublishedUnixTimestamp())
          : date('Y-m-d\TH:i', time())
      );
    }

    $templatesAssembled['ADMIN_PANEL_PAGE_NAME'] = 'entry';
    $templatesAssembled['ENTRY_EDITOR'] = ThemeCollector::assemblyFileContent(
      $this->CMSCore->theme,
      'templates/page/entry/editor.tpl',
      $templatesEditorAssembled
    );

    /** @var string $site_page Содержимое шаблона страницы */
    $this->assembled = ThemeCollector::assemblyFileContent(
      $this->CMSCore->theme,
      'templates/page/entry.tpl',
      $templatesAssembled
    );
  }
}