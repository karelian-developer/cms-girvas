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

namespace core\PHPLibrary;

use \core\PHPLibrary\Database\QueryBuilder as DatabaseQueryBuilder;
use \core\PHPLibrary\Factories\LocaleFactory as CMSLocaleFactory;
use \core\PHPLibrary\SystemCore\Configurator as CMSConfigurator;
use \core\PHPLibrary\SystemCore\ConfiguratorInterface as CMSConfiguratorInterface;
use \core\PHPLibrary\SystemCore\Header as CMSHeader;
use \core\PHPLibrary\SystemCore\Header\HTTPReferrerPolicy as CMSHeaderHTTPReferrerPolicy;
use \core\PHPLibrary\SystemCore\Header\EnumHTTPReferrerPolicy as CMSHeaderEnumHTTPReferrerPolicy;
use \core\PHPLibrary\SystemCore\EnumHeader as CMSEnumHeader;
use \core\PHPLibrary\SystemCore\Locale as CMSLocale;
use \core\PHPLibrary\SystemCore\Database\Connector as CMSDatabaseConnector;
use \core\PHPLibrary\SystemCore\File\Connector as CMSFileConnector;
use \core\PHPLibrary\SystemCore\Report as CMSReport;
use \core\PHPLibrary\Theme as Theme;
use \core\PHPLibrary\Theme\Collector as ThemeCollector;
use \core\PHPLibrary\Client as Client;
use \DOMDocument as DOMDocument;
  
/**
 * Class SystemCore
 * 
 * Класс системного ядра является главным классом в CMS «ГИРВАС», поскольку он управляет
 * подключением всех необходимых файлов для работы системы, а также проводит иницилизацию
 * необходимых объектов, таких как: шаблон системы, локализация системы, парсер адресной строки,
 * сборщик шаблона, клиент и так далее.
 * 
 * @package core\PHPLibrary
 * 
 * @property-read string CMS_CORE_PATH Полный путь до ядра CMS
 * @property-read string CMS_CORE_PHP_LIBRARY_PATH Полный путь до PHP-библиотеки CMS
 * @property-read string CMS_CORE_JS_LIBRARY_PATH Полный путь до JavaScript-библиотеки CMS
 * @property-read string CMS_CORE_TS_LIBRARY_PATH Полный путь до TypeScript-библиотеки CMS
 * @property      array $configuration Массив с конфигурациями CMS
 * @property      URLParser $urlp Объект класса URLParser 
 */
final class SystemCore implements CoreInterface
{
  public const CMS_CORE_PATH = 'core';
  public const CMS_CORE_PHP_LIBRARY_PATH = 'core/PHPLibrary';
  public const CMS_CORE_JS_LIBRARY_PATH = 'core/JSLibrary';
  public const CMS_CORE_TS_LIBRARY_PATH = 'core/TSLibrary';
  public const CMS_MODULES_PATH = 'modules';
  public const CMS_TITLE = 'CMS «GIRVAS»';
  public const CMS_VERSION = '0.4.2';
  public const CMS_STAGE_DEVELOPING = 'segezha';
  public const CMS_DEVELOPER_TITLE = 'Карельский разработчик';
  public const CMS_DEVELOPER_SITE_LINK = 'https://xn----7sbbafuqffehcie7cvgcl5a9h7d.xn--p1ai';
  public const CMS_PRODUCT_SITE_LINK = 'https://cms-girvas.ru';
  public const CMS_REESTR_DIGITAL_GOV_LINK = 'https://reestr.digital.gov.ru/reestr/2840045/?sphrase_id=5944628';
  public string $CSPScriptsHash, $CSPStylesHash;

  /** 
   * @var CMSConfiguratorInterface Конфигуратор системы
   */
  public ?CMSConfiguratorInterface $configurator = null;
  /** 
   * @var CMSDatabaseConnector Класс системы подключения к БД 
   */
  public ?CMSDatabaseConnector $databaseConnector = null;
  /** 
   * @var LocaleInterface Класс локализации ядра 
   */
  public ?LocaleInterface $locale = null;
  /**
   * @var URLParser Класс парсера адресной строки 
   */
  public ?URLParser $urlp = null;
  /** 
   * @var Client Класс клиента
   */
  public ?Client $client = null;
  /** 
   * @var Theme Класс шаблона системы 
   */
  public ?Theme $theme = null;
  /**
   * @var array Массив с отложенными стилями
   */
  public array $deferredStyles = [];
  /**
   * @var array Массив с отложенными стилями
   */
  public array $deferredScripts = [];

  private CMSLocaleFactory $CMSLocaleFactory;

  /**
   *  @var array Массив активированных модулей
   * */
  public array $modules = [];
  /**
   * @var array Массив элементов пути до инициализированной страницы
   */
  public array $pageDirArray = [];
  /**
   * @var array Объект текущей страницы
   */
  public mixed $page = null;
  /**
   * @var bool Является ли текущий запуск CLI
   */
  public bool $isCLI = false;

  public array $metaOpenGraphAllowed = [];

  /** @var CMSConfiguratorInterface Конфигуратор компонентов системы */
  public ?CMSConfiguratorInterface $componentsConfigurator = null;

  /** @var bool|null Мемоизация наличия файла конфигурации компонентов */
  private ?bool $componentsConfigExists = null;

  /** @var array<string,array<int,string>> Зависимости компонентов */
  private array $componentsDependencies = [
    'entryComments' => ['entries'],
    'feeds'         => ['entries'],
    'search'        => ['entries'],
  ];

  /** @var array<string,array<int,string>> Маршруты компонентов (первый сегмент пути) */
  private array $componentsRoutes = [
    'entries'       => ['entry', 'entries', 'category', 'categories', 'archive', 'search'],
    'entryComments' => ['comments'],
    'feeds'         => ['feed'],
  ];
  
  /**
   * __construct
   *
   * @return void
   */
  public function __construct()
  {
    // Инициализация ядра системы
    $this->init();
  }

  /**
   * Получить наименование системы
   * 
   * @return string
   */
  public function getCMSTitle() : string
  {
    return self::CMS_TITLE;
  }

  /**
   * Получить текущую версию системы
   * 
   * @return string
   */
  public function getCMSVersion() : string
  {
    return self::CMS_VERSION;
  }

  /**
   * Получить наименование стадии разработки
   * 
   * @return string
   */
  public function getCMSStageDeveloping() : string
  {
    return self::CMS_STAGE_DEVELOPING;
  }

  /**
   * Получить объект локализации ядра
   * 
   * Стандартный набор:
   * base - базовая локализация (веб-сайт)
   * admin - административная локализация (АП)
   * 
   * @param string $localeType
   * 
   * @return LocaleInterface
   */
  public function getCMSLocale(string $localeType = 'base') : LocaleInterface
  {
    $CMSConfigurator = $this->configurator;

    $localeName = match ($localeType) {
      'base' => $CMSConfigurator->getDatabaseEntryValue('base_locale') ?? CMSLocale::DEFAULT_LOCALE_NAME,
      'admin' => $CMSConfigurator->getDatabaseEntryValue('base_admin_locale') ?? CMSLocale::DEFAULT_LOCALE_NAME,
      default => $CMSConfigurator->getDatabaseEntryValue($localeType . '_locale') ?? CMSLocale::DEFAULT_LOCALE_NAME,
    };

    $CMSLocale = new CMSLocale($this, $localeName);
    $CMSLocale->setTypeName($localeType);
    $CMSLocale->initPathes();

    return $CMSLocale;
  }

  /**
   * Получить домен из конфигурации
   * 
   * @return string
   */
  public function getCMSDomain() : string
  {
    $CMSConfigurator = $this->configurator;
    return $CMSConfigurator->get('domain') ?? 'errorhost';
  }

  /**
   * Получить внешнюю ссылку на систему
   * 
   * @return string
   */
  public function getCMSLink() : string
  {
    $CMSConfigurator = $this->configurator;

    if ($CMSConfigurator->get('domain') !== null) {
      $CMSConfigDomain = $CMSConfigurator->get('domain');

      return $CMSConfigurator->get('SSLIsEnabled')
        ? 'https://' . $CMSConfigDomain . '/'
        : 'http://' . $CMSConfigDomain . '/';
    }

    return 'errorhost';
  }

  /**
   * Установить шаблон для системы
   * 
   * @param ThemeInterface $theme
   * 
   * @return void
   */
  public function setTheme(ThemeInterface $theme) : void
  {
    $this->theme = $theme;
  }

  /**
   * Получить текущий шаблон
   * 
   * @return ThemeInterface
   */
  public function getTheme() : ThemeInterface
  {
    return $this->theme;
  }

  /**
   * Получить инициализированную страницу
   * 
   * @return InterfacePage
   */
  public function getInitedPage() : InterfacePage
  {
    return $this->pageDirArray[array_key_last($this->pageDirArray)];
  }

  /**
   * Получить копирайт в виде строки
   * 
   * @return string
   */
  public function getCopyrightString() : string
  {
    $document = new DOMDocument();

    $copyrightContainerElement = $document->createElement('div');
    $copyrightContainerElement->setAttribute('class', 'footer__copyright copyright');

    $copyrightLabelSymbolNodeElement = $document->createTextNode('©');
    $copyrightLabelSpaceNodeElement1 = $document->createTextNode(' ');
    $copyrightLabelSpaceNodeElement2 = $document->createTextNode(' ');
    $copyrightLabelSpaceNodeElement3 = $document->createTextNode(' ');
    $copyrightLabelSpaceNodeElement4 = $document->createTextNode(' ');

    $copyrightLabelSiteLinkElement = $document->createElement('a', $this->getCMSDomain());
    $copyrightLabelSiteLinkElement->setAttribute('href', $this->getCMSLink());
    $copyrightLabelSiteLinkElement->setAttribute('title', $this->configurator->getSiteTitle() . '.');
    $copyrightLabelSiteLinkDotElement = $document->createTextNode('.');

    $copyrightDateElement = $document->createElement('span', date('Y', time()) . '.');
    $copyrightAllRightsElement = $document->createElement('span', 'All rights reserved.');
    $copyrightCMSLinkElement = $document->createElement('a', 'CMS «GIRVAS»');
    $copyrightCMSLinkElement->setAttribute('href', self::CMS_PRODUCT_SITE_LINK);
    $copyrightCMSLinkElement->setAttribute('target', '_blank');
    $copyrightLabelPoweredByElement = $document->createTextNode('Powered by ');

    $copyrightContainerElement->appendChild($copyrightLabelSymbolNodeElement);
    $copyrightContainerElement->appendChild($copyrightLabelSpaceNodeElement1);
    $copyrightContainerElement->appendChild($copyrightLabelSiteLinkElement);
    $copyrightContainerElement->appendChild($copyrightLabelSiteLinkDotElement);
    $copyrightContainerElement->appendChild($copyrightLabelSpaceNodeElement2);
    $copyrightContainerElement->appendChild($copyrightDateElement);
    $copyrightContainerElement->appendChild($copyrightLabelSpaceNodeElement3);
    $copyrightContainerElement->appendChild($copyrightAllRightsElement);
    $copyrightContainerElement->appendChild($copyrightLabelSpaceNodeElement4);
    $copyrightContainerElement->appendChild($copyrightLabelPoweredByElement);
    $copyrightContainerElement->appendChild($copyrightCMSLinkElement);
    $document->appendChild($copyrightContainerElement);

    return $document->saveHTML();
  }

  /**
   * Инициализация страницы
   * 
   * @param string $dir
   * 
   * @return bool
   */
  public function initPage(string $dir) : bool
  {
    $CMSTheme = $this->theme;

    $dir = $dir === '' ? 'index' : $dir;
    $dir = rtrim($dir, '/');
    
    $this->pageDirArray = explode('/', $dir);

    $pageDirLastIndex = count($this->pageDirArray) - 1;
    $pageDirFirstElement = $this->pageDirArray[0];

    /** @var string|null Наименование компонента, обслуживающего маршрут */
    $routeComponentName = $this->getComponentByRoute((string) $pageDirFirstElement);

    if ($routeComponentName !== null && !$this->isComponentEnabled($routeComponentName)) {
      $class = '\\core\\PHPLibrary\\Page\\PageError';
      $this->page = new $class($this, new Page($this), 404);
      $this->pageDirArray = ['error' => &$this->page];

      return false;
    }

    $this->pageDirArray[$pageDirLastIndex] = explode('?', $this->pageDirArray[$pageDirLastIndex]);
    $this->pageDirArray[$pageDirLastIndex] = $this->pageDirArray[$pageDirLastIndex][0];
    
    if ($pageDirFirstElement === $CMSTheme->getCategory()) {
      $this->pageDirArray[0] = ucfirst($pageDirFirstElement);
      $this->pageDirArray[] = 'index';
    }
    
    $currentDirFinalArray = [];
    for ($indexA = 0; $indexA < count($this->pageDirArray); $indexA++) {
      $currentDirArray = [];
      for ($indexB = 0; $indexB < $indexA + 1; $indexB++) {
        $currentDirArray[] = $this->pageDirArray[$indexB];
      }

      $currentDir = implode('/', $currentDirArray);
      $classPath = CMS_ROOT_DIRECTORY . '/core/PHPLibrary/Page/' . $currentDir . '.class.php';
      
      if (file_exists($classPath)) {
        $currentDirLastKey = array_key_last($currentDirArray);
        $currentDirArray[$currentDirLastKey] = 'Page' . ucfirst($currentDirArray[$currentDirLastKey]);
        $currentDir = implode('/', $currentDirArray);
        $currentDir = str_replace('/', '\\', $currentDir);
        
        $class = '\\core\\PHPLibrary\\Page\\' . $currentDir;
        $this->page = $this->page ?? new $class($this, new Page($this));

        if ($currentDirArray[0] === $CMSTheme->getCategory()) unset($currentDirArray[0]);
        $currentDirArray[$currentDirLastKey] =& $this->page;
        $currentDirFinalArray = $currentDirArray;
        break;
      }
    }

    if ($pageDirFirstElement === 'index') {
      $homePage = \core\PHPLibrary\CompositePages::getHomePage($this);
      
      if ($homePage !== null) {
        require_once CMS_ROOT_DIRECTORY . '/core/PHPLibrary/Page/composite.class.php';
        
        $this->page = new \core\PHPLibrary\Page\PageComposite($this, new Page($this));
        $this->pageDirArray = ['composite' => &$this->page];
        return true;
      }
    }
    // ============================================================

    if (empty($currentDirFinalArray)) {
      $currentDirFinalArray['oh_shit'] = 'karelia_forever';
    }

    $currentDirFinalLastKey = array_key_last($currentDirFinalArray);

    if (is_string($currentDirFinalArray[$currentDirFinalLastKey])) {
      $CMSTheme->addStyle(['href' => 'styles/page.css', 'rel' => 'stylesheet']);
      
      $class = sprintf('\\core\\PHPLibrary\\Page\\PageError', $currentDir);
      $this->page = $this->page ?? new $class($this, new Page($this), 404);
      $currentDirFinalArray[$currentDirFinalLastKey] =& $this->page;
    }

    $this->pageDirArray = $currentDirFinalArray;

    return true;
  }
  
  /**
   * Инициализация ядра системы и всех необходимых ее компонентов
   *
   * @return void
   */
  private function init()
  {
    // Определение CLI-режима
    $this->isCLI = (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg');

    // Принудительное подключение класса файлового подключателя
    require_once CMS_ROOT_DIRECTORY . '/' . self::CMS_CORE_PHP_LIBRARY_PATH . '/SystemCore/File/connector.interface.php';
    require_once CMS_ROOT_DIRECTORY . '/' . self::CMS_CORE_PHP_LIBRARY_PATH . '/SystemCore/File/connector.class.php';

    /** @var string Равномерно выбранные случайные байты */
    $bytes = random_bytes(16);

    /** @var string Случайная хэш-строка для идентификации ранее встроенных скриптов */
    $this->CSPScriptsHash = bin2hex($bytes);

    /** @var string Равномерно выбранные случайные байты */
    $bytes = random_bytes(16);

    /** @var string Случайная хэш-строка для идентификации ранее встроенных стилей (CSS) */
    $this->CSPStylesHash = bin2hex($bytes);

    /** @var CMSFileConnector Объект подключателя файлов */
    $CMSFileConnector = new CMSFileConnector($this);
    $CMSFileConnector = $this->autoloadComponents(
      $CMSFileConnector,
      self::CMS_CORE_PHP_LIBRARY_PATH,
      ['enum', 'interface', 'trait', 'class'],
      'base'
    );

    /** @var null Переменная для будущего объекта шаблона */
    $theme = null;

    // Инициализация URL-парсера
    $this->initURLParser();
    $CMSURLP = $this->urlp;

    /*
     * Если настройка системы не была произведена и пользователь не находится на странице
     * инсталлятора, то его необходимо перенаправить на страницу инсталлятора.
     */
    if (
      !self::CMSIsInstall()
      && $CMSURLP->getPath(0) !== 'install'
      && $CMSURLP->getPath(0) !== 'handler'
    ) {
      CMSHeader::add(CMSEnumHeader::HTTP_LOCATION, '/install');
      exit();
    }

    if ($this->isLocationInstallerActive() && self::CMSIsInstall()) {
      die('This system is already installed!');
    }

    /** @var CMSConfigurator Объект конфигуратора системного ядра */
    $this->configurator = new CMSConfigurator($this);
    $CMSConfigurator = $this->configurator;

    /** @var CMSConfigurator Конфигуратор коллекции «components» */
    $this->componentsConfigurator = new CMSConfigurator($this, 'components');

    if ($this->isLocationHandlerActive() || $this->isLocationFeedActive()) {
      /** @var string|null Наименование компонента, обслуживающего маршрут */
      $routeComponentName = $this->getComponentByRoute((string) $CMSURLP->getPath(0) === 'handler'
        ? (string) $CMSURLP->getPath(1)
        : (string) $CMSURLP->getPath(0));

      if ($routeComponentName !== null && !$this->isComponentEnabled($routeComponentName)) {
        self::abnormalTerminationOfWork(0, 404, true);
      }
    }

    if (!isset($_COOKIE['_grv_csrf']) && PHP_SAPI !== 'cli') {
      $CSRFToken = self::generateCSRFToken();

      setcookie('_grv_csrf', $CSRFToken, [
        'expires' => 0,
        'path' => '/',
        'domain' => $CMSConfigurator->get('domainCookies'),
        'secure' => $CMSConfigurator->get('SSLIsEnabled') ? true : false,
        'httponly' => false,
        'samesite' => 'Strict'
      ]);

      $_COOKIE['_grv_csrf'] = $CSRFToken;
    }

    if (PHP_SAPI !== 'cli' && $CMSConfigurator !== null) {
      $restToken = self::generateCoreRESTToken(
        (string) $CMSConfigurator->get('APISecret'),
        (string) ($_COOKIE['_grv_csrf'] ?? '')
      );

      if (($_COOKIE['_grv_rest'] ?? '') !== $restToken) {
        setcookie('_grv_rest', $restToken, [
          'expires' => 0,
          'path' => '/',
          'domain' => $CMSConfigurator->get('domainCookies'),
          'secure' => (bool) $CMSConfigurator->get('SSLIsEnabled'),
          'httponly' => true,
          'samesite' => 'Strict'
        ]);

        $_COOKIE['_grv_rest'] = $restToken;
      }
    }

    // Подключение к базе данных
    if ($CMSURLP->getPath(0) !== 'install' && $CMSURLP->getPath(1) !== 'install' && $CMSURLP->getParam('installation-mode') !== 'true') {
      /** @var CMSDatabaseConnector Объект подключения к базе данных */
      $this->databaseConnector = new CMSDatabaseConnector($this, $CMSConfigurator);

      /** @var Client Объект клиента */
      $this->client = new Client($this);

      $serverHTTPHost = $_SERVER['HTTP_HOST'] ?? '';
      $serverRequestURI = $_SERVER['REQUEST_URI'] ?? '';

      // Ядро перенаправляет клиент на HTTPS-протокол, в случае, если в CMS включена принудительная
      // переадресация на этот порт.
      if (!self::isHTTPS() && $CMSConfigurator->get('SSLPermRedirect') && !$this->isCLI) {
        /* 
        * Ядро перенаправляет клиент на поддомен WWW в случае, если данная опция включена
        * в настройках CMS.
        */
        if (
          $CMSConfigurator->getPermanentRedirectToWWWStatus()
          && !preg_match('/^www\./', $serverHTTPHost)
        ) {
          /** @var string Адрес для переадресации по HTTPS-протоколу (поддомен www) */
          $HTTPSRedirect = 'https://www.' . $serverHTTPHost . $serverRequestURI;
        } else {
          /** @var string Адрес для переадресации по HTTPS-протоколу */
          $HTTPSRedirect = 'https://' . $serverHTTPHost . $serverRequestURI;
        }

        // Сообщаем браузеру, что это принудительная переадресация
        CMSHeader::add(CMSEnumHeader::HTTP_RESPONSE_CODE, 301);
        CMSHeader::add(CMSEnumHeader::HTTP_LOCATION, $HTTPSRedirect);
        exit();
      }
      
      /* 
      * Ядро перенаправляет клиент на поддомен WWW в случае, если данная опция включена
      * в настройках CMS.
      */
      if (
        $CMSConfigurator->getPermanentRedirectToWWWStatus()
        && !preg_match('/^www\./', $serverHTTPHost)
        && !$this->isCLI
      ) {
        /** @var string Адрес для переадресации по HTTP-протоколу (поддомен www) */
        $HTTPRedirect = 'http://www.' . $serverHTTPHost . $serverRequestURI;
        
        // Сообщаем браузеру, что это принудительная переадресация
        CMSHeader::add(CMSEnumHeader::HTTP_RESPONSE_CODE, 301);
        CMSHeader::add(CMSEnumHeader::HTTP_LOCATION, $HTTPRedirect);
        exit();
      }

      // Указываем серверу, что будем использовать временную зону для расчета времени, указанную в настройках CMS. 
      date_default_timezone_set($CMSConfigurator->getSiteTimezone());

      // Сообщаем браузеру, что для сайта деятсвуют особые правила безопасности
      CMSHeader::add(CMSEnumHeader::HTTP_CONTENT_SECURITY_POLICY, $CMSConfigurator->getSecurityCSP());
      header('Referrer-Policy: strict-origin-when-cross-origin');
      header('X-Content-Type-Options: nosniff');
      header('Permissions-Policy: browsing-topics=()');
      header('X-Frame-Options: SAMEORIGIN');
      
      if ($CMSConfigurator->get('SSLIsEnabled')) {
        $HSTSVars = [];

        if ($CMSConfigurator->exists('SSLHSTSMaxAge')) {
          $CMSConfigSSLHSTSMaxAge = $CMSConfigurator->get('SSLHSTSMaxAge');

          if (is_integer($CMSConfigSSLHSTSMaxAge)) {
            $HSTSVars[] = 'max-age=' . $CMSConfigSSLHSTSMaxAge;
          }
        }

        if ($CMSConfigurator->exists('SSLHSTSIncludeSubdomains')) {
          $CMSConfigSSLHSTSIncludeSubdomains = $CMSConfigurator->get('SSLHSTSIncludeSubdomains');

          if (is_bool($CMSConfigSSLHSTSIncludeSubdomains)) {
            if ($CMSConfigSSLHSTSIncludeSubdomains === true) {
              $HSTSVars[] = 'includeSubDomains';
            }
          }
        }

        if ($CMSConfigurator->exists('SSLHSTSPreload')) {
          $CMSConfigSSLHSTSPreload = $CMSConfigurator->get('SSLHSTSPreload');

          if (is_bool($CMSConfigSSLHSTSPreload) && $CMSConfigSSLHSTSPreload === true) {
            $HSTSVars[] = 'preload';
          }
        }

        header('Strict-Transport-Security: ' . implode('; ', $HSTSVars));
      }
    }

    if ($CMSURLP->getPath(0) === 'install' && $CMSURLP->getPath(1) !== 'install') {
      $installLocaleName = $CMSURLP->getParam('locale') ?? 'en_US';
    }

    /** @var array Массив установленных модулей в системе */
    $modulesInstalled = Modules::getInstalledModulesArray();
    if (!empty($modulesInstalled)) {
      foreach ($modulesInstalled as $index => $directoryName) {
        /** @var string Абсолютный путь до директории с модулями */
        $modulesDirectoryPath = Modules::getAbsoluteModulesPath();
        /** @var string Абсолютный путь до директории с модулем */
        $moduleDirectoryPath = $modulesDirectoryPath . '/' . $directoryName;
        /** @var Module Объект модуля */
        $module = new Module($this, $directoryName);

        if ($module->isEnabled()) {
          $modulesCoreDirectoryPath = self::CMS_MODULES_PATH . '/' . $directoryName . '/core';
          
          if (file_exists($modulesCoreDirectoryPath)) {
            $CMSFileConnector = new CMSFileConnector($this);
            $CMSFileConnector = $this->autoloadComponents(
              $CMSFileConnector,
              $modulesCoreDirectoryPath,
              ['enum', 'interface', 'trait', 'class'],
              'module_' . $directoryName
            );
          }
          
          Module::connectCore($this, $directoryName);
        }

        unset($module);
      }
    }

    /** @var array Массив установленных модулей в системе */
    $modulesInstalled = Modules::getInstalledModulesArray();
    if (!empty($this->modules)) {
      foreach ($this->modules as $name => $moduleCore) {
        $module = new Module($this, $name);

        if ($module->isInstalled() && $module->isEnabled()) {
          $moduleCore->preparation();
        }

        unset($module);
      }
    }

    // ============================================================
    // Инициализация локализации системного ядра
    // ============================================================

    // Проверка активности локаций обработчика и фида
    if (!$this->isLocationHandlerActive() && !$this->isLocationFeedActive()) {
      // Проверка активности локации инсталлятора
      if (!$this->isLocationInstallerActive()) {
        /** @var string Наименование шаблона сайта */
        $themeBaseName = $CMSConfigurator->existsDatabaseEntryValue('base_theme')
          ? $CMSConfigurator->getDatabaseEntryValue('base_theme')
          : 'default';
        /** @var string Наименование шаблона административной панели */
        $themeAdminName = $CMSConfigurator->existsDatabaseEntryValue('admin_template')
          ? $CMSConfigurator->getDatabaseEntryValue('admin_template')
          : 'default';
      }
      
      /** @var string Имя локализации, определенное куки "locale" */
      $CMSLocaleCookie = $_COOKIE['locale'] ?? null;
      /** @var string Имя локализации, определенное параметром адресной строки параметром "locale" */
      $CMSLocaleURLParam = $CMSURLP->getParam('locale') ?? null;

      // Проверка активности локации инсталлятора и статуса установки системы
      if ($this->isLocationInstallerActive() && !self::CMSIsInstall()) {
        /** @var string Наименование локализации */
        $CMSLocaleName = $installLocaleName;
        /** @var string Наименование категории шаблона системного ядра */
        $CMSCoreThemeCategoryName = 'install';
      } else {
        // Определяем приоритетную локализацию системного ядра
        /** @var string Наименование локализации */
        $checkedLocaleName = $CMSLocaleURLParam ?? $CMSLocaleCookie;
        // Если приоритетная локализация выбрана...
        if ($checkedLocaleName !== null) {
          // Проверяем наличие локализации в системе
          if (CMSLocale::exists($this, $checkedLocaleName)) {
            /** @var string Наименование локализации */
            $CMSLocaleName = $checkedLocaleName;
          }
        }

        /** @var string Наименование локализации сайта */
        $CMSBaseLocaleName = $CMSConfigurator->existsDatabaseEntryValue('base_locale') ? $CMSConfigurator->getDatabaseEntryValue('base_locale') : 'en_US';
        /** @var string Наименование локализации административной панели */
        $CMSAdminLocaleName = $CMSConfigurator->existsDatabaseEntryValue('base_admin_locale') ? $CMSConfigurator->getDatabaseEntryValue('base_admin_locale') : 'en_US';

        // Проверка активности административной панели
        if ($this->isLocationAdministrativePanelActive()) {
          /** @var string Наименование категории шаблона системного ядра */
          $CMSCoreThemeCategoryName = 'admin';
          /** @var string Наименование шаблона системного ядра */
          $CMSCoreThemeName = $themeAdminName;
          /** @var string Наименование локализации */
          $CMSLocaleName = $CMSLocaleName ?? $CMSAdminLocaleName;
        } else {
          /** @var string Наименование категории шаблона системного ядра */
          $CMSCoreThemeCategoryName = 'base';
          /** @var string Наименование шаблона системного ядра */
          $CMSCoreThemeName = $themeBaseName;
          /** @var string Наименование локализации */
          $CMSLocaleName = $CMSLocaleName ?? $CMSBaseLocaleName;
        }
      }

      // Если по какой-то причине имена категории шаблона и самого шаблона не определены,
      // то необходимо установить типовые значения.
      /** @var string Наименование категории шаблона системного ядра */
      $CMSCoreThemeCategoryName = $CMSCoreThemeCategoryName ?? 'base';
      /** @var string Наименование шаблона системного ядра */
      $CMSCoreThemeName = $CMSCoreThemeName ?? 'default';

      /** @var CMSLocale Объект локализации системного ядра */
      $this->locale = new CMSLocale($this, $CMSLocaleName);
      $this->locale->setTypeName($CMSCoreThemeCategoryName);
      $this->locale->initPathes();
      
      if (!$this->isCLI && $CMSURLP->getPath(0) !== 'sql-execute-forced') {
        // Устанавливаем объект шаблона для системного ядра
        $this->setTheme(new Theme($this, $CMSCoreThemeName, $CMSCoreThemeCategoryName));

        /** @var ThemeInterface Объект шаблона системного ядра */
        $theme = $this->getTheme();
        // Инициализация шаблона системного ядра
        $theme->init();
      }
    } else {
      if ($CMSURLP->getPath(1) === 'install') {
        $localeName = $CMSURLP->getParam('locale') ?? 'en_US';
        $this->locale = new CMSLocale($this, $localeName);
        $this->locale->setTypeName('handler');
        $this->locale->initPathes();
      } else {
        if ($CMSURLP->getParam('localeMessage') === null) {
          $localeName = $CMSURLP->getParam('locale') ?? null;

          if ($localeName === null) {
            $localeName = $CMSConfigurator->existsDatabaseEntryValue('base_locale')
              ? $CMSConfigurator->getDatabaseEntryValue('base_locale')
              : 'en_US';
          }
        } else {
          $localeName = $CMSURLP->getParam('localeMessage');
        }
      }

      $this->locale = new CMSLocale($this, $localeName);
      $this->locale->setTypeName('handler');
      $this->locale->initPathes();
    }
    
    if ($theme !== null) {
      $theme->core->assembled = $theme->getCoreAssembled();
    }

    $modulesInstalled = Modules::getInstalledModulesArray();
    if (!empty($this->modules)) {
      foreach ($this->modules as $name => $moduleCore) {
        $module = new Module($this, $name);
        
        if ($module->isInstalled() && $module->isEnabled() && $theme !== null) {
          $theme->core->assembled = ThemeCollector::assemblyLocale(
            $theme->core->assembled,
            $module->locale
          );
        }

        unset($module);
      }
    }

    if ($theme !== null) {
      $document = new DOMDocument();
      @$document->loadHTML($theme->core->assembled);

      $this->initSEOMetaTags($document);
      $this->initOpenGraphMetaTags($document);
      $this->initYandexMetrika($document);

      $scriptElements = $document->getElementsByTagName('script');
      foreach ($scriptElements as $scriptElement) {
        $scriptElement->setAttribute('nonce', $this->CSPScriptsHash);
      }

      $styleElements = $document->getElementsByTagName('style');
      foreach ($styleElements as $styleElement) {
        $styleElement->setAttribute('nonce', $this->CSPStylesHash);
      }

      $theme->core->source = $document;

      if ($CMSURLP->getPath(0) === 'admin') {
        if (method_exists($theme->core, 'initMainNavigation')) {
          $theme->core->initMainNavigation();
        }

        $CMSPage = $this->page;

        if ($CMSPage !== null) {
          if (method_exists($CMSPage, 'initSubnavigation')) {
            $CMSPage->initSubnavigation();
          }
        }
      }
    }

    if (!empty($this->modules)) {
      foreach ($this->modules as $name => $moduleCore) {
        $module = new Module($this, $name);
        
        if ($module->isInstalled() && $module->isEnabled()) {
          $moduleCore->init();
        }

        unset($module);
      }
    }

    if ($theme !== null) {
      $theme->core->assembled = $document->saveHTML();
    }
  }
  
  /**
   * Получить путь до корня ситемы
   *
   * @return string
   */
  public function getCMSPath() : string
  {
    return $_SERVER['DOCUMENT_ROOT'];
  }
  
  /**
   * Получить массив имен загруженных шаблонов
   *
   * @param string $category
   * 
   * @return array
   */
  public function getArrayUploadedThemesNames(string $category = 'base') : array
  {
    $path = $this->getCMSPath() . '/themes/' . $category;
    return array_diff(scandir($path), ['..', '.']);
  }
  
  /**
   * Получить массив имен загруженных модулей
   *
   * @return array
   */
  public function getArrayUploadedModulesNames() : array
  {
    $path = $this->getCMSPath() . '/modules';
    return array_diff(scandir($path), ['..', '.']);
  }
  
  /**
   * Получить массив имен локализаций
   *
   * @return array
   */
  public function getArrayLocalesNames() : array
  {
    $path = $this->getCMSPath() . '/locales';
    return array_diff(scandir($path), ['..', '.']);
  }
  
  /**
   * Получить внешнюю ссылку до сайта
   *
   * @return string
   */
  public function getSiteURL() : string
  {
    $CMSConfigurator = $this->configurator;
    $CMSConfigSSLIsEnabled = $CMSConfigurator->get('SSLIsEnabled');
    $CMSConfigDomainProtocol = $CMSConfigSSLIsEnabled ? 'https://' : 'http://';

    return $CMSConfigDomainProtocol . $CMSConfigurator->get('domain');
  }

  /**
   * Проверка активности инсталлятора (по локации клиента)
   * 
   * @return bool
   */
  public function isInstallerModeActive() : bool
  {
    return $this->urlp->getParam('mode') === 'install';
  }

  /**
   * Проверка активности инсталлятора (по локации клиента)
   * 
   * @return bool
   */
  public function isLocationInstallerActive() : bool
  {
    return $this->urlp->getPath(0) === 'install';
  }

  /**
   * Проверка активности административной панели (по локации клиента)
   * 
   * @return bool
   */
  public function isLocationAdministrativePanelActive() : bool
  {
    return $this->urlp->getPath(0) === 'admin';
  }

  /**
   * Проверка активности обработчика (по локации клиента)
   * 
   * @return bool
   */
  public function isLocationHandlerActive() : bool
  {
    return $this->urlp->getPath(0) === 'handler';
  }

  /**
   * Проверка активности фида (по локации клиента)
   * 
   * @return bool
   */
  public function isLocationFeedActive() : bool
  {
    return $this->urlp->getPath(0) === 'feed';
  }
  
  /**
   * Инициализация URL-парсера
   *
   * @return void
   */
  private function initURLParser() : void
  {
    if (!class_exists(URLParser::class)) {
      require_once CMS_ROOT_DIRECTORY . '/' . self::CMS_CORE_PHP_LIBRARY_PATH . '/urlParser.class.php';
    }

    $this->urlp = new URLParser();
  }

  /**
   * Рекурсивно удалить файлы
   * 
   * @param string $path
   * 
   * @return bool
   */
  public static function recursiveFilesRemove(string $path) : bool
  {
    $filesArrayOnPath = array_diff(scandir($path), ['..', '.']);

    if (count($filesArrayOnPath) > 0) {
      foreach ($filesArrayOnPath as $file) {
        $fullPath = $path . '/' . $file;

        if (is_dir($fullPath)) {
          self::recursiveFilesRemove($fullPath);
        } else {
          unlink($fullPath);
        }
      }
    }

    return rmdir($path);
  }
  
  /**
   * Парсинг HTTP-запроса (multipart/form-data)
   *
   * @param  string $inputString
   * @param  string $contentType
   * 
   * @return array
   */
  public static function parseRawHTTPRequest(string $inputString, string $contentType) : array
  {
    if (!preg_match('/boundary=(.*)$/', $contentType, $matches)) {
      return []; // не multipart — парсить нечего
    }

    $boundary = trim($matches[1], " \t\"'");
    if ($boundary === '') return [];

    $arrayBlocks = preg_split("/-+$boundary/", $inputString);
    if ($arrayBlocks === false) return [];
    array_pop($arrayBlocks);

    $dataArray = [];

    foreach ($arrayBlocks as $index => $block) {
      if (empty($block)) continue;

      // parse uploaded files
      if (strpos($block, 'application/octet-stream') !== false) {
        preg_match('/name=\"([^\"]*)\".*stream[\n|\r]+(.*)?$/s', $block, $matches);
      } else {
        preg_match('/name=\"([^\"]*)\"[\n|\r]+(.*)?\r$/s', $block, $matches);
      }

      if (isset($matches[2])) {
        $fieldName = $matches[1];
        $fieldValue = $matches[2];

        if (preg_match('/^(.*)\[\]$/', $fieldName, $nameMatches)) {
          $dataArray[$nameMatches[1]][] = $fieldValue;
        } elseif (preg_match('/^(.*)\[([0-9]+)\]$/', $fieldName, $nameMatches)) {
          $dataArray[$nameMatches[1]][$nameMatches[2]] = $fieldValue;
        } else {
          $dataArray[$fieldName] = $fieldValue;
        }
      }
    }

    return $dataArray;
  }

  /**
   * Получение куки REST API ядра
   *
   * @return string
   */
  public static function getCoreRESTCookie() : string
  {
    $value = $_COOKIE['_grv_rest'] ?? '';
    return is_string($value) ? $value : '';
  }

  /**
   * Проверка существования куки REST API ядра
   *
   * @return bool
   */
  public static function coreRESTCookieExists() : bool
  {
    return isset($_COOKIE['_grv_rest']) && $_COOKIE['_grv_rest'] !== '';
  }

  /**
   * Генерация REST-токена
   * 
   * @return string
   */
  public static function generateCoreRESTToken(string $secret, string $CSRFToken, int $dayOffset = 0) : string
  {
    $day = date('Y-m-d', strtotime('-' . $dayOffset . ' day'));
    $key = $secret !== '' ? $secret : hash('sha256', __FILE__);
    return hash_hmac('sha256', 'grv-rest|' . $day . '|' . $CSRFToken, $key);
  }

  /**
   * Проверка валидации куки REST API ядра
   *
   * @param  int $value
   * @param  string $ip
   * 
   * @return bool
   */
  public static function coreRESTCookieIsValid(string $value, string $ip = '') : bool
  {
    $secret = defined('API_SECRET') ? (string) API_SECRET : '';
    $CSRFToken = (string) ($_COOKIE['_grv_csrf'] ?? '');
    if ($value === '' || $CSRFToken === '') return false;

    foreach ([0, 1] as $dayOffset) {
      if (hash_equals(self::generateCoreRESTToken($secret, $CSRFToken, $dayOffset), $value)) return true;
    }

    return false;
  }

  /**
   * Генерация CSRF-токена
   * 
   * @return string
   */
  public static function generateCSRFToken() : string
  {
    return bin2hex(random_bytes(32));
  }

  /**
   * Аварийное завершение работы ядра
   * 
   * ВНИМАНИЕ! Вызов данного метода оборвет выполнение
   * последующего кода и выведет сообщение об ошибке.
   *
   * @param  int $reasonID
   * @param  int $statusCode
   * @param  bool $isJSON
   * 
   * @return void
   */
  public static function abnormalTerminationOfWork(int $reasonID, int $statusCode, bool $isJSON = false) : void
  {
    if ($reasonID === 1) {
      $message = 'An attempted hacker attack has been detected.';
    }

    $message = $message ?? 'The system core has terminated abnormally for an unknown reason.';

    $outputData = isset($outputData) ? $outputData : [];
    $outputData = is_array($outputData) ? $outputData : [];

    http_response_code($statusCode);

    if ($isJSON) {
      die(json_encode([
        'message' => $message,
        'statusCode' => $statusCode,
        'outputData' => $outputData
      ]));
    }

    die($message);
  }

  /**
   * Проверить статус установки системы
   * 
   * @return bool
   */
  public static function CMSIsInstall() : bool
  {
    /** @var string Абсолютный путь до файла-пустышки "INSTALLED" */
    $path = CMS_ROOT_DIRECTORY . '/INSTALLED';
    return file_exists($path);
  }

  /**
   * Автоподключение компонентов системы
   *
   * @return void
   */
  public function autoloadComponents(CMSFileConnector $CMSFileConnector, string $filesPath, array $filesTypes = [], string $salt = '') : void
  {
    $CMSFileConnector->setStartDirectory($filesPath);
    $CMSFileConnector->setCurrentDirectory($filesPath);

    // Версия CMS в соли: после апдейта CMS кеш автоматически пересоберётся
    $salt = $salt . '_' . self::CMS_VERSION;

    foreach ($filesTypes as $type) {
      $fileNamePattern = '/^([a-zA-Z_0-9]+)\.' . $type . '\.php$/';
      $cacheFile = CMS_ROOT_DIRECTORY . '/cache/' . md5($fileNamePattern . $salt) . '.cache';

      $files = $this->readComponentsCache($cacheFile, $filesPath, $fileNamePattern);

      if ($files === null) {
        $result = $this->collectComponentFiles($filesPath, $fileNamePattern);
        $files = $result['files'];

        if ($result['complete']) {
          $this->writeComponentsCache($cacheFile, $files, $filesPath, $fileNamePattern);
        } else {
          error_log(sprintf(
            '[GIRVAS] Component scan incomplete: path=%s, pattern=%s, salt=%s, files=%d',
            $filesPath, $fileNamePattern, $salt, count($files)
          ));
        }
      }

      foreach ($this->sortComponentFiles($files) as $file) {
        $CMSFileConnector->connectFile(strtr(CMS_ROOT_DIRECTORY . '/' . $file, ['\\' => '']));
      }
    }
  }

  /**
   * Прочитать список файлов компонентов из кеша
   *
   * @param string $cacheFile Путь к файлу кеша
   * @param string $directory Каталог (относительно корня CMS)
   * @param string $fileNamePattern Регулярное выражение имени файла
   *
   * @return array<int,string>|null Список; null, если кеша нет, он устарел или повреждён
   */
  private function readComponentsCache(string $cacheFile, string $directory, string $fileNamePattern) : ?array
  {
    if (!is_file($cacheFile)) return null;

    $raw = @file_get_contents($cacheFile);
    if ($raw === false || $raw === '') return null;

    $cachedData = json_decode($raw, true);
    if (!is_array($cachedData)
      || !isset($cachedData['expires'], $cachedData['files'], $cachedData['structureHash'])
      || !is_array($cachedData['files'])
      || $cachedData['files'] === []
    ) {
      return null;
    }

    if (time() >= (int) $cachedData['expires']) return null;

    // Ошибка сканирования → гарантированный miss (не путать с '' из старого кеша)
    $currentHash = $this->computeStructureHash($directory, $fileNamePattern);
    if ($currentHash === null) return null;
    if (!hash_equals((string) $cachedData['structureHash'], $currentHash)) return null;

    // Файлы из кеша всё ещё существуют?
    foreach ($cachedData['files'] as $f) {
      if (!is_string($f) || !is_file(CMS_ROOT_DIRECTORY . '/' . $f)) return null;
    }

    return array_values($cachedData['files']);
  }

  /**
   * Хэш структуры каталога (имена + пути файлов, подходящих под pattern)
   *
   * @return string|null null, если при обходе была ошибка scandir
   */
  private function computeStructureHash(string $directory, string $fileNamePattern) : ?string
  {
    $hash = '';
    $directories = [$directory];

    while ($directories !== []) {
      $current = array_shift($directories);
      $names = @scandir($current);
      if ($names === false) return null;

      sort($names);
      foreach ($names as $name) {
        if ($name === '.' || $name === '..') continue;
        $path = $current . '/' . $name;

        if (preg_match($fileNamePattern, $name)) {
          $hash .= $path . '|';
        } elseif (is_dir($path)) {
          $directories[] = $path;
        }
      }
    }

    return hash('sha256', $hash);
  }

  /**
   * Собрать файлы компонентов в каталоге и его подкаталогах
   *
   * @param string $directory Каталог (относительно корня CMS)
   * @param string $fileNamePattern Регулярное выражение имени файла
   *
   * @return array{files: array<int,string>, complete: bool}
   */
  private function collectComponentFiles(string $directory, string $fileNamePattern) : array
  {
    $files = [];
    $directories = [$directory];
    $complete = true;

    while ($directories !== []) {
      $current = array_shift($directories);
      $names = @scandir($current);

      if ($names === false) {
        // Не глотаем молча: помечаем неполноту, но продолжаем обход остальных каталогов
        $complete = false;
        error_log('[GIRVAS] scandir failed: ' . $current);
        continue;
      }

      foreach ($names as $name) {
        if ($name === '.' || $name === '..') continue;

        $path = $current . '/' . $name;

        if (preg_match($fileNamePattern, $name)) {
          $files[] = $path;
        } elseif (is_dir($path)) {
          $directories[] = $path;
        }
      }
    }

    return ['files' => $files, 'complete' => $complete];
  }

  /**
   * Порядок подключения: сначала файлы ближе к корню каталога, внутри уровня — по алфавиту
   *
   * @param array<int,string> $files Пути к файлам
   *
   * @return array<int,string> Упорядоченные пути
   */
  private function sortComponentFiles(array $files) : array
  {
    usort($files, function($a, $b) {
      $depthA = substr_count($a, '/');
      $depthB = substr_count($b, '/');

      if ($depthA !== $depthB) {
        return $depthA <=> $depthB;
      }

      return strcmp($a, $b);
    });

    return $files;
  }

  /**
   * Записать список файлов компонентов в кеш (временный файл и rename())
   *
   * @param string $cacheFile Путь к файлу кеша
   * @param array<int,string> $files Список файлов
   * @param string $directory Каталог (относительно корня CMS)
   * @param string $fileNamePattern Регулярное выражение имени файла
   *
   * @return void
   */
  private function writeComponentsCache(string $cacheFile, array $files, string $directory, string $fileNamePattern) : void
  {
    $structureHash = $this->computeStructureHash($directory, $fileNamePattern);
    if ($structureHash === null) {
      // Не пишем «отравленный» кеш при ошибке сканирования
      error_log('[GIRVAS] Structure hash computation failed, cache not written: ' . $directory);
      return;
    }

    $lockFile = $cacheFile . '.lock';
    $lock = @fopen($lockFile, 'c');
    if ($lock === false) return;

    // Блокирующий LOCK_EX: ждём, пока другой процесс допишет
    if (!flock($lock, LOCK_EX)) {
      fclose($lock);
      return;
    }

    try {
      // Double-check: пока мы ждали lock, кеш мог уже записать другой процесс
      if ($this->readComponentsCache($cacheFile, $directory, $fileNamePattern) !== null) {
        return;
      }

      $temporary = $cacheFile . '.' . bin2hex(random_bytes(4)) . '.tmp';
      $data = json_encode([
        'expires' => time() + 300,
        'files' => $files,
        'structureHash' => $structureHash,
      ]);

      if ($data !== false && @file_put_contents($temporary, $data, LOCK_EX) !== false) {
        if (!@rename($temporary, $cacheFile)) {
          @unlink($temporary);
        }
      }
    } finally {
      flock($lock, LOCK_UN);
      fclose($lock);
    }
  }

  /**
   * Добавить SEO-мета-теги (верификации) в <head>
   *
   * @param DOMDocument $document
   * @return void
   */
  public function initSEOMetaTags(DOMDocument $document): void
  {
    $CMSConfigurator = $this->configurator;
    if ($CMSConfigurator === null) {
      return;
    }

    $headElement = $document->getElementsByTagName('head')->item(0);
    if ($headElement === null) {
      return;
    }

    /** @var array<string,string> Карта: значение в БД => name мета-тега */
    $verificationMap = [
      'seo_code_yandex_webmaster' => 'yandex-verification',
      'seo_code_checksite_ru'     => 'checksite-verification',
    ];

    foreach ($verificationMap as $dbEntry => $metaName) {
      if (!$CMSConfigurator->existsDatabaseEntryValue($dbEntry)) {
        continue;
      }

      $code = (string) $CMSConfigurator->getDatabaseEntryValue($dbEntry);
      if ($code === '') {
        continue;
      }

      $metaElement = $document->createElement('meta');
      $metaElement->setAttribute('name', $metaName);
      $metaElement->setAttribute('content', $code);
      $headElement->appendChild($metaElement);
    }
  }

  /**
   * Добавить OpenGraph-мета-теги в <head>
   *
   * @param DOMDocument $document
   * @return void
   */
  public function initOpenGraphMetaTags(DOMDocument $document): void
  {
    $headElement = $document->getElementsByTagName('head')->item(0);
    if ($headElement === null) {
      return;
    }

    $sources = [];

    if ($this->page !== null) {
      $pageMeta = null;
      
      if (property_exists($this->page, 'metaOpenGraphAllowed')) {
        $pageMeta = $this->page->metaOpenGraphAllowed;
      } elseif (property_exists($this, 'page') && is_object($this->page)
        && isset($this->page->metaOpenGraphAllowed)) {
          $pageMeta = $this->page->metaOpenGraphAllowed;
      }

      if (is_array($pageMeta)) {
        $sources[] = $pageMeta;
      }
    }

    $sources[] = $this->metaOpenGraphAllowed;

    /** @var array<string,true> Уже добавленные ключи (защита от дублей) */
    $added = [];

    foreach ($sources as $source) {
      foreach ($source as $metaname => $metadata) {
        if (isset($added[$metaname])) {
          continue;
        }
        $added[$metaname] = true;

        $metaElement = $document->createElement('meta');
        $metaElement->setAttribute('property', 'og:' . $metaname);
        $metaElement->setAttribute('content', (string) $metadata);
        $headElement->appendChild($metaElement);
      }
    }
  }

  /**
   * Добавить счётчик Яндекс.Метрики в <body>
   *
   * Читает номер счётчика из БД (seo_code_yandex_metrika) и вставляет
   * стандартный фрагмент кода Метрики (script + noscript-пиксель).
   *
   * ВАЖНО: должен вызываться ДО цикла простановки CSP-nonce по <script>,
   * иначе инлайн-скрипт будет заблокирован Content-Security-Policy.
   *
   * @param DOMDocument $document
   * @return void
   */
  public function initYandexMetrika(DOMDocument $document): void
  {
    $CMSConfigurator = $this->configurator;
    if ($CMSConfigurator === null) {
      return;
    }

    if (!$CMSConfigurator->existsDatabaseEntryValue('seo_code_yandex_metrika')) {
      return;
    }

    if (!isset($_COOKIE['allowCookies']) || $_COOKIE['allowCookies'] !== 'true') {
      return;
    }

    $counterID = trim((string) $CMSConfigurator->getDatabaseEntryValue('seo_code_yandex_metrika'));
    // Номер счётчика — только цифры
    if ($counterID === '' || !ctype_digit($counterID)) {
      return;
    }

    $bodyElement = $document->getElementsByTagName('body')->item(0);
    if ($bodyElement === null) {
      return;
    }

    // --- <script> с инициализацией Метрики ---
    $scriptElement = $document->createElement('script');
    $scriptElement->setAttribute('type', 'text/javascript');
    // nonce проставится позже в общем цикле по <script>
    $scriptElement->appendChild($document->createTextNode(
      '(function(m,e,t,r,i,k,a){'
      . 'm[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};'
      . 'm[i].l=1*new Date();'
      . 'for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}'
      . 'k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)'
      . '})(window, document,\'script\',\'https://mc.yandex.ru/metrika/tag.js\', \'ym\');'
      . 'ym(' . $counterID . ', \'init\', {clickmap:true, referrer: document.referrer, url: location.href, accurateTrackBounce:true, trackLinks:true});'
    ));
    $bodyElement->appendChild($scriptElement);

    // --- <noscript> с пикселем ---
    $noscriptElement = $document->createElement('noscript');

    $divElement = $document->createElement('div');

    $imgElement = $document->createElement('img');
    $imgElement->setAttribute('src', 'https://mc.yandex.ru/watch/' . $counterID);
    $imgElement->setAttribute('style', 'position:absolute; left:-9999px;');
    $imgElement->setAttribute('alt', '');

    $divElement->appendChild($imgElement);
    $noscriptElement->appendChild($divElement);
    $bodyElement->appendChild($noscriptElement);
  }

  /**
   * Проверка наличия HTTPS-соединения
   * 
   * @return bool
   */
  public static function isHTTPS() : bool
  {
    $HTTPS = $_SERVER["HTTPS"] ?? '';
    
    // Основная проверка
    if ($HTTPS === 'on' || $HTTPS === '1') {
      return true;
    }

    // Проверка для облачных окружений и прокси
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
      return $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https';
    }

    return ($_SERVER['SERVER_PORT'] ?? null) === 443;
  }

  /**
   * Добавить стиль в массив отложенных стилей
   *
   * @param  array $data
   * 
   * @return void
   */
  public function addDeferredStyle(array $data) : void
  {
    $this->deferredStyles[] = $data;
  }

  /**
   * Добавить скрипт в массив отложенных скриптов
   *
   * @param  array $data
   * 
   * @return void
   */
  public function addDeferredScript(array $data) : void
  {
    $this->deferredScripts[] = $data;
  }

  /**
   * Проверить активность компонента системы
   *
   * @param string $name Наименование компонента
   *
   * @return bool
   */
  public function isComponentEnabled(string $name) : bool
  {
    $CMSComponentsConfigurator = $this->componentsConfigurator;

    // Файл конфигурации отсутствует — режим обратной совместимости
    if ($CMSComponentsConfigurator === null || !$this->componentsConfigurationExists()) {
      return true;
    }

    // Явное значение true; отсутствующий или некорректный ключ — «отключён»
    if ($CMSComponentsConfigurator->get($name) !== true) {
      return false;
    }

    // Компонент не может быть активен при отключённой зависимости
    foreach ($this->componentsDependencies[$name] ?? [] as $dependencyName) {
      if (!$this->isComponentEnabled($dependencyName)) {
        return false;
      }
    }

    return true;
  }

  /**
   * Проверить наличие файла конфигурации компонентов
   *
   * @return bool
   */
  private function componentsConfigurationExists() : bool
  {
    return $this->componentsConfigExists ??= file_exists(
      CMS_ROOT_DIRECTORY . '/core/configuration.components.php'
    );
  }

  /**
   * Получить наименование компонента по первому сегменту пути
   *
   * @param string $pathElement
   *
   * @return string|null
   */
  public function getComponentByRoute(string $pathElement) : ?string
  {
    foreach ($this->componentsRoutes as $componentName => $pathElements) {
      if (in_array($pathElement, $pathElements, true)) {
        return $componentName;
      }
    }

    return null;
  }
}