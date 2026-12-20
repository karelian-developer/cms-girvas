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

namespace core\PHPLibrary\Page;

use \core\PHPLibrary\Entities\Types\Content as EntityTypeContent;
use \core\PHPLibrary\InterfacePage as InterfacePage;
use \core\PHPLibrary\SystemCore as CMSCore;
use \core\PHPLibrary\CoreInterface as CoreInterface;
use \core\PHPLibrary\Page as Page;
use \core\PHPLibrary\CompositePage as CompositePageEntity;
use \core\PHPLibrary\User as User;
use \core\PHPLibrary\Theme\Collector as ThemeCollector;

class PageCompositePage implements InterfacePage
{
  public string $assembled = '';
  private ?EntityTypeContent $targetObject = null;
  public array $metaOpenGraphAllowed = [];

  /**
   * __construct
   *
   * @param  CoreInterface $CMSCore
   * @param  InterfacePage $page
   */
  public function __construct(
    public CoreInterface $CMSCore,
    public InterfacePage $page
  ) {
    $this->initTargetObject();

    if ($this->targetObject !== null) {
      $this->targetObject->initData(
        [
          'id',
          'authorID',
          'texts',
          'name',
          'createdUnixTimestamp',
          'updatedUnixTimestamp',
          'metadata'
        ]
      );
      
      // Инициализация OpenGraph (по аналогии с entry)
      $this->initMetaOpenGraph();
    }
  }

  /**
   * Инициализация данных OpenGraph
   */
  private function initMetaOpenGraph() : void
  {
    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSLocale = $this->CMSCore->locale;
    $CMSLocaleName = $CMSLocale->getName();

    $title = strip_tags($this->targetObject->getTitle($CMSLocaleName));
    $SEOTitle = strip_tags($this->targetObject->getSEOTitle($CMSLocaleName));
    $SEOTitle = $SEOTitle !== '' ? $SEOTitle : $title;

    $SEODescription = strip_tags($this->targetObject->getSEODescription($CMSLocaleName));
    $SEODescription = str_replace('"', '&quot;', $SEODescription);

    $this->metaOpenGraphAllowed['title'] = $SEOTitle;
    $this->metaOpenGraphAllowed['description'] = $SEODescription;
    $this->metaOpenGraphAllowed['type'] = 'website';
    $this->metaOpenGraphAllowed['url'] = rtrim($this->CMSCore->getCMSLink(), '/') . $this->targetObject->getURL();
    $this->metaOpenGraphAllowed['site_name'] = $CMSConfigurator->getSiteTitle();
  }

  /**
   * Добавление обязательных CSS-файлов
   */
  private function addRequiredStyles() : void
  {
    foreach (['page.css', 'page/compositePage.css'] as $stylePath) {
      $this->CMSCore->theme->addStyle(
        [
          'href' => 'styles/' . $stylePath,
          'rel' => 'stylesheet'
        ]
      );
    }
  }

  /**
   * Проверка возможности отображения для пользователя
   */
  public function isVisible(bool $isPublished, ?User $user) : bool
  {
    $publishedUnixTimestamp = $this->targetObject->getPublishedUnixTimestamp();

    if ($isPublished && $publishedUnixTimestamp < time()) {
      return true;
    }

    if ($user !== null) {
      $userGroup = $user->getGroup();

      if ($userGroup !== null) {
        return $user->isSuperAdmin()
          || $userGroup->isSuperGroup()
          || $userGroup->hasPermissionEditorCompositePagesEdit();
      }
    }
    
    return false;
  }

  /**
   * Инициализировать целевой объект страницы
   */
  private function initTargetObject() : void
  {
    $pageName = $this->CMSCore->urlp->getPath(1);

    // Если это главная страница (путь пустой) — ищем isHomePage
    if ($pageName === null || $pageName === '') {
      $homePage = \core\PHPLibrary\CompositePages::getHomePage($this->CMSCore);
      if ($homePage !== null) {
        $this->targetObject = $homePage;
      }
      return;
    }

    $pageName = urldecode($pageName);

    if (CompositePageEntity::existsByName($this->CMSCore, $pageName)) {
      $this->targetObject = CompositePageEntity::getByName($this->CMSCore, $pageName);
    }
  }

  /**
   * Получить целевой объект страницы
   */
  public function getTargetObject() : ?EntityTypeContent
  {
    return $this->targetObject;
  }

  /**
   * Сборка HTML всех блоков
   */
  private function assemblyBlocks(string $localeName) : string
  {
    $assembled = [];
    
    foreach ($this->targetObject->getBlocks() as $block) {
      if (!$block->isPublished()) continue;
      
      $block->initData(['*']);
      
      $tplName = $block->getTPL();
      $tplPath = 'templates/page/compositePage/blocks/' . $tplName;
      
      $tplAbsolutePath = CMS_ROOT_DIRECTORY . '/' . $this->CMSCore->theme->getURL() . '/' . $tplPath;
      
      // Fallback на дефолтный по типу
      if (!file_exists($tplAbsolutePath)) {
        $typeCamelCase = ucfirst(strtolower($block->getType()));
        $tplPath = 'templates/page/compositePage/blocks/block' . $typeCamelCase . 'Default.tpl';
        $tplAbsolutePath = CMS_ROOT_DIRECTORY . '/' . $this->CMSCore->theme->getURL() . '/' . $tplPath;
      }
      
      if (!file_exists($tplAbsolutePath)) {
        continue;
      }
      
      $tplContent = ThemeCollector::getTemplateFileContent($this->CMSCore->theme, $tplPath);
      $tplVars = [];
      
      if (ThemeCollector::existsTemplateVariable($tplContent, 'BLOCK_ID')) {
        ThemeCollector::addTemplateVariable($tplVars, 'BLOCK_ID', $block->getID());
      }
      if (ThemeCollector::existsTemplateVariable($tplContent, 'BLOCK_TITLE')) {
        ThemeCollector::addTemplateVariable(
          $tplVars, 
          'BLOCK_TITLE', 
          str_replace(
            ThemeCollector::DECODED_ENTITIES,
            ThemeCollector::SAFE_SYMBOLS,
            htmlspecialchars($block->getTitle($localeName), ENT_QUOTES, 'UTF-8')
          )
        );
      }
      if (ThemeCollector::existsTemplateVariable($tplContent, 'BLOCK_CONTENT')) {
        ThemeCollector::addTemplateVariable($tplVars, 'BLOCK_CONTENT', $block->getContent($localeName));
      }
      if (ThemeCollector::existsTemplateVariable($tplContent, 'BLOCK_IMAGE_URL')) {
        ThemeCollector::addTemplateVariable($tplVars, 'BLOCK_IMAGE_URL', $block->getMetadataValue('imageURL') ?? '');
      }
      
      $assembled[] = ThemeCollector::assemblyFileContent($this->CMSCore->theme, $tplPath, $tplVars);
    }
    
    return implode("\n", $assembled);
  }

  /**
   * Сборка шаблона страницы
   */
  public function assembly() : void
  {
    $this->addRequiredStyles();

    $localeData = $this->CMSCore->locale->getData();
    $localeName = $this->CMSCore->locale->getName();

    $compositePage = $this->targetObject;

    if ($compositePage !== null) {
      $pageName = $this->CMSCore->urlp->getPath(1);
      $pageName = urldecode($pageName);

      if ($this->CMSCore->urlp->getParam('locale') === $localeName) {
        $this->CMSCore->theme->addLinkCanonical('/page/' . $compositePage->getName());
      }

      $clientIsLogged = $this->CMSCore->client->isLogged(1);
      $clientUser = $clientIsLogged ? $this->CMSCore->client->getUser(1) : null;

      if ($clientUser !== null) {
        $clientUser->initData(['metadata']);
      }

      $isPublished = $compositePage->isPublished();
      
      if ($this->isVisible($isPublished, $clientUser)) {
        http_response_code(200);

        $pageTitle = strip_tags($compositePage->getTitle($localeName));
        $pageSEOTitle = strip_tags($compositePage->getSEOTitle($localeName));
        $pageSEOTitle = $pageSEOTitle !== '' ? $pageSEOTitle : $pageTitle;

        $pageSEODescription = strip_tags($compositePage->getSEODescription($localeName));
        $pageSEODescription = str_replace('"', '&quot;', $pageSEODescription);

        $pageKeywords = $compositePage->getKeywords($localeName);

        $pageKeywords = array_map(function($kw) {
          return str_replace('"', '&quot;', $kw);
        }, $pageKeywords);

        $this->CMSCore->configurator->setMetaTitle($pageSEOTitle);
        $this->CMSCore->configurator->setMetaDescription($pageSEODescription);
        $this->CMSCore->configurator->setMetaKeywords($pageKeywords);

        $this->page->breadcrumbs->add($pageTitle, '/page/' . $compositePage->getName());
        $this->page->breadcrumbs->assembly();

        $templateContent = ThemeCollector::getTemplateFileContent(
          $this->CMSCore->theme,
          'templates/page/compositePage.tpl'
        );

        $templatesAssembled = [];

        if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_ID')) {
          ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_ID', $compositePage->getID());
        }

        if (ThemeCollector::existsTemplateVariable($templateContent, 'PAGE_BREADCRUMPS')) {
          ThemeCollector::addTemplateVariable($templatesAssembled, 'PAGE_BREADCRUMPS', $this->page->breadcrumbs->assembled);
        }

        if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_TITLE')) {
          ThemeCollector::addTemplateVariable(
            $templatesAssembled,
            'COMPOSITE_PAGE_TITLE',
            str_replace(
              ThemeCollector::DECODED_ENTITIES,
              ThemeCollector::SAFE_SYMBOLS,
              htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8')
            )
          );
        }

        if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_BLOCKS')) {
          ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_BLOCKS', $this->assemblyBlocks($localeName));
        }

        // Определяем обёртку page (по умолчанию — page.tpl)
        $pageWrapperTemplate = 'templates/page.tpl';
        $mainWrapperTemplate = 'templates/main.tpl';

        $metadata = json_decode($compositePage->metadata ?? '{}', true) ?: [];

        if (!empty($metadata['pageTemplate'])) {
          $customPageTemplate = 'templates/' . ltrim($metadata['pageTemplate'], '/');
          $customPageTemplateAbsolute = CMS_ROOT_DIRECTORY . '/' . $this->CMSCore->theme->getURL() . '/' . $customPageTemplate;

          if (file_exists($customPageTemplateAbsolute)) {
            $pageWrapperTemplate = $customPageTemplate;
          }
        }

        if (!empty($metadata['mainTemplate'])) {
          $customMainTemplate = 'templates/' . ltrim($metadata['mainTemplate'], '/');
          $customMainTemplateAbsolute = CMS_ROOT_DIRECTORY . '/' . $this->CMSCore->theme->getURL() . '/' . $customMainTemplate;

          if (file_exists($customMainTemplateAbsolute)) {
            $mainWrapperTemplate = $customMainTemplate;
          }
        }

        // Собираем page-обёртку
        $pageAssembled = ThemeCollector::assemblyFileContent($this->CMSCore->theme, $pageWrapperTemplate, [
          'PAGE_NAME' => 'compositePage',
          'PAGE_CONTENT' => ThemeCollector::assemblyFileContent(
            $this->CMSCore->theme,
            'templates/page/compositePage.tpl',
            $templatesAssembled
          )
        ]);

        // Собираем main-обёртку
        $this->assembled = ThemeCollector::assemblyFileContent($this->CMSCore->theme, $mainWrapperTemplate, [
          'SITE_PAGE' => $pageAssembled
        ]);
      } else {
        http_response_code(404);

        $pageError = new PageError($this->CMSCore, $this->page, 404);
        $pageError->assembly();
        $this->assembled = $pageError->assembled;
      }
    } else {
      http_response_code(404);

      $pageError = new PageError($this->CMSCore, $this->page, 404);
      $pageError->assembly();
      $this->assembled = $pageError->assembled;
    }
  }
}