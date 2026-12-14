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
use \core\PHPLibrary\Entities\Types\Content as EntityTypeContent;
use \core\PHPLibrary\Factories\Content as FactoryContent;
use \core\PHPLibrary\SystemCore\Locale as CMSLocale;
use \core\PHPLibrary\SystemCore as CMSCore;
use \PDOException as PDOException;

#[\AllowDynamicProperties]
class CompositePage implements EntityTypeContent
{
  private int $authorID;
  private string $name;
  private bool $isDataFullyInitialized = false;
  private array $initializedColumns = [];

  /**
   * __construct
   *
   * @param CoreInterface $CMSCore
   * @param int $id
   *
   * @return void
   */
  public function __construct(
    private CoreInterface $CMSCore,
    private int $id
  ) {}

  /**
   * Инициализация данных из БД
   *
   * @param array $columns
   * @return void
   */
  public function initData(array $columns = ['*']) : void
  {
    if ($this->isDataFullyInitialized) {
      return;
    }

    if ($columns !== ['*'] && empty(array_diff($columns, $this->initializedColumns))) {
      return;
    }

    $columnsToLoad = $this->isDataFullyInitialized
      ? array_diff($columns, $this->initializedColumns)
      : $columns;

    $columnsData = $this->getDatabaseColumnsData($columnsToLoad);

    if ($columnsData !== null) {
      foreach ($columnsData as $name => $data) {
        $this->{$name} = $data;
      }

      if ($columns === ['*']) {
        $this->isDataFullyInitialized = true;
      } else {
        $this->initializedColumns = array_merge($this->initializedColumns, $columns);
      }
    }
  }

  /**
   * Получить идентификатор сборной страницы
   *
   * @return int
   */
  public function getID() : int
  {
    return $this->id;
  }

  /**
   * Получить ID автора
   *
   * @return int
   */
  public function getAuthorID() : int
  {
    return $this->authorID ?? 0;
  }

  /**
   * Получить временную отметку создания в UNIX-формате
   *
   * @return int
   */
  public function getCreatedUnixTimestamp() : int
  {
    return $this->createdUnixTimestamp ?? 0;
  }

  /**
   * Получить временную отметку обновления в UNIX-формате
   *
   * @return int
   */
  public function getUpdatedUnixTimestamp() : int
  {
    return $this->updatedUnixTimestamp ?? 0;
  }

  /**
   * Получить имя (slug) сборной страницы
   *
   * @return string
   */
  public function getName() : string
  {
    return $this->name ?? '';
  }

  /**
   * Получить URL до сборной страницы
   *
   * @return string
   */
  public function getURL() : string
  {
    $metadata = [];
    if (property_exists($this, 'metadata')) {
      $metadata = json_decode($this->metadata, true) ?: [];
    }

    // 1. Если страница назначена стартовой — она открывается по корню
    if (!empty($metadata['isHomePage'])) {
      return '/';
    }

    // 2. Если префикс отключён — открывается по /{name}
    if (isset($metadata['urlPrefixEnabled']) && !$metadata['urlPrefixEnabled']) {
      return '/' . $this->getName();
    }

    // 3. По умолчанию — с префиксом /composite/
    return '/composite/' . $this->getName();
  }

  /**
   * Получить объект автора
   *
   * @param array $data
   * @return ?User
   */
  public function getAuthor(array $data = ['*']) : ?User
  {
    $authorID = $this->getAuthorID();

    if (User::existsByID($this->CMSCore, $authorID)) {
      $user = new User($this->CMSCore, $authorID);
      $user->initData($data);

      return $user;
    }

    return null;
  }

  /**
   * Получить тексты
   *
   * @return array
   */
  public function getTexts() : array
  {
    if (property_exists($this, 'texts')) {
      return json_decode($this->texts, true);
    }

    return [];
  }

  /**
   * Получить заполненные тексты
   *
   * @return array
   */
  public function getCompletedTexts() : array
  {
    if (property_exists($this, 'texts')) {
      $texts = json_decode($this->texts, true);

      return array_filter($texts, function ($locale) {
        if (!is_array($locale) || empty($locale)) {
          return false;
        }

        foreach ($locale as $key => $value) {
          if (empty($value) && in_array($key, ['title'])) {
            return false;
          }
        }

        return true;
      });
    }

    return [];
  }

  /**
   * Получить данные по заполненным локализациям
   *
   * @param CoreInterface $CMSCore
   * @return array
   */
  public function getCompletedLocalesData(CoreInterface $CMSCore) : array
  {
    if (property_exists($this, 'texts')) {
      $texts = $this->getCompletedTexts();
      $locales = [];

      foreach ($texts as $localeName => $data) {
        $CMSLocale = new CMSLocale($CMSCore, $localeName);
        $CMSLocale->initPathes();
        $locales[$localeName] = [
          'title' => $CMSLocale->getTitle(),
          'iconURL' => $CMSLocale->getIconURL(),
          'name' => $localeName
        ];
      }

      return $locales;
    }

    return [];
  }

  /**
   * Получить заголовок
   *
   * @param string $localeName
   * @return string
   */
  public function getTitle(string $localeName = 'en_US') : string
  {
    if (property_exists($this, 'texts')) {
      $texts = json_decode($this->texts, true);

      if (isset($texts[$localeName]['title'])) {
        return $texts[$localeName]['title'];
      }
    }

    return '';
  }

  /**
   * Получить SEO-заголовок
   *
   * @param string $localeName
   * @return string
   */
  public function getSEOTitle(string $localeName = 'en_US') : string
  {
    if (property_exists($this, 'texts')) {
      $texts = json_decode($this->texts, true);

      if (isset($texts[$localeName]['SEOTitle'])) {
        return $texts[$localeName]['SEOTitle'];
      }
    }

    return '';
  }

  /**
   * Получить SEO-описание
   *
   * @param string $localeName
   * @return string
   */
  public function getSEODescription(string $localeName = 'en_US') : string
  {
    if (property_exists($this, 'texts')) {
      $texts = json_decode($this->texts, true);

      if (isset($texts[$localeName]['SEODescription'])) {
        return $texts[$localeName]['SEODescription'];
      }
    }

    return '';
  }

  /**
   * Получить ключевые слова
   *
   * @param string $localeName
   * @return array
   */
  public function getKeywords(string $localeName = 'en_US') : array
  {
    if (property_exists($this, 'texts')) {
      $texts = json_decode($this->texts, true);

      if (isset($texts[$localeName]['keywords'])) {
        return $texts[$localeName]['keywords'];
      }
    }

    return [];
  }

  /**
   * Получить статус публикации
   *
   * @return bool
   */
  public function isPublished() : bool
  {
    if (property_exists($this, 'metadata')) {
      $metadata = json_decode($this->metadata, true);

      if (isset($metadata['isPublished']) && $this->getPublishedUnixTimestamp() <= time()) {
        return (bool) $metadata['isPublished'];
      }
    }

    return false;
  }

  /**
   * Получить временную отметку публикации в UNIX-формате
   *
   * @return int
   */
  public function getPublishedUnixTimestamp() : int
  {
    if (property_exists($this, 'metadata')) {
      $metadata = json_decode($this->metadata, true);

      if (isset($metadata['publishedUnixTimestamp'])) {
        return is_numeric($metadata['publishedUnixTimestamp'])
          ? (int) $metadata['publishedUnixTimestamp']
          : 0;
      }
    }

    return 0;
  }

  /**
   * Проверить, есть ли перевод для указанной локали
   *
   * @param string $localeName
   * @return bool
   */
  public function hasTranslation(string $localeName = 'en_US') : bool
  {
    if (!property_exists($this, 'texts')) {
      return false;
    }

    $texts = json_decode($this->texts, true);

    if (!isset($texts[$localeName]) || !is_array($texts[$localeName])) {
      return false;
    }

    return !empty($texts[$localeName]['title']);
  }

  /**
   * Получить блоки страницы, отсортированные по sortOrder
   *
   * @param array $columns
   * @return CompositePageBlock[]
   */
  public function getBlocks(array $columns = ['*']) : array
  {
    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['id']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('composite_page_blocks');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :pageID', $queryBuilder->dialect->quoteIdentifier('pageID'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->setClauseOrderBy();
    $queryBuilder->statement->clauseOrderBy->setColumn('sortOrder');
    $queryBuilder->statement->clauseOrderBy->setSortType('ASC');
    $queryBuilder->statement->assembly();

    try {
      $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $databaseQuery->bindParam(':pageID', $this->id, \PDO::PARAM_INT);
      $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    $blocks = [];
    while ($row = $databaseQuery->fetch(\PDO::FETCH_ASSOC)) {
      $block = new CompositePageBlock($this->CMSCore, (int) $row['id']);
      $block->initData($columns);
      $blocks[] = $block;
    }

    return $blocks;
  }

  /**
   * Получить данные колонок в БД
   *
   * @param array $columns
   * @return ?array
   */
  private function getDatabaseColumnsData(array $columns = ['*']) : ?array
  {
    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections($columns);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('composite_pages');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :id', $queryBuilder->dialect->quoteIdentifier('id'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->assembly();

    $pageID = $this->getID();

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
    $databaseQuery->bindParam(':id', $pageID, \PDO::PARAM_INT);
    $databaseQuery->execute();

    $result = $databaseQuery->fetch(\PDO::FETCH_ASSOC);
    return $result ? $result : null;
  }

  /**
   * Получить объект сборной страницы по её наименованию
   *
   * @param CMSCore $CMSCore
   * @param string $name
   * @return ?CompositePage
   */
  public static function getByName(CMSCore $CMSCore, string $name) : ?CompositePage
  {
    if (!$CMSCore->isComponentEnabled('compositePages')) {
      return null;
    }

    $CMSConfigurator = $CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['id']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('composite_pages');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :name', $queryBuilder->dialect->quoteIdentifier('name'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->setClauseLimit(1);
    $queryBuilder->statement->assembly();

    try {
      $databaseConnection = $CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $databaseQuery->bindParam(':name', $name, \PDO::PARAM_STR);
      $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    $result = $databaseQuery->fetch(\PDO::FETCH_ASSOC);
    return $result ? new CompositePage($CMSCore, (int) $result['id']) : null;
  }

  /**
   * Проверка наличия по наименованию
   *
   * @param CMSCore $CMSCore
   * @param string $name
   * @return bool
   */
  public static function existsByName(CMSCore $CMSCore, string $name) : bool
  {
    if (!$CMSCore->isComponentEnabled('compositePages')) {
      return false;
    }

    $CMSConfigurator = $CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['1']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('composite_pages');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :name', $queryBuilder->dialect->quoteIdentifier('name'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->setClauseLimit(1);
    $queryBuilder->statement->assembly();

    try {
      $databaseConnection = $CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $databaseQuery->bindParam(':name', $name, \PDO::PARAM_STR);
      $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    return $databaseQuery->fetchColumn() ? true : false;
  }

  /**
   * Проверка наличия по идентификационному номеру
   *
   * @param CMSCore $CMSCore
   * @param int $id
   * @return bool
   */
  public static function existsByID(CMSCore $CMSCore, int $id) : bool
  {
    if (!$CMSCore->isComponentEnabled('compositePages')) {
      return false;
    }

    $CMSConfigurator = $CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['1']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('composite_pages');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :id', $queryBuilder->dialect->quoteIdentifier('id'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->setClauseLimit(1);
    $queryBuilder->statement->assembly();

    try {
      $databaseConnection = $CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $databaseQuery->bindParam(':id', $id, \PDO::PARAM_INT);
      $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    return $databaseQuery->fetchColumn() ? true : false;
  }

  /**
   * Удаление сборной страницы (блоки удалятся каскадно)
   *
   * @return bool
   */
  public function delete() : bool
  {
    if (!$this->CMSCore->isComponentEnabled('compositePages')) {
      return false;
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementDelete();
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('composite_pages');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :id', $queryBuilder->dialect->quoteIdentifier('id'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->assembly();

    try {
      $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $databaseQuery->bindParam(':id', $this->id, \PDO::PARAM_INT);
      $execute = $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    return $execute ? true : false;
  }

  /**
   * Создание новой сборной страницы
   *
   * @param CMSCore $CMSCore
   * @param string $name
   * @param int $authorID
   * @param array $texts
   * @param array $metadata
   * @return ?CompositePage
   */
  public static function create(CMSCore $CMSCore, string $name, int $authorID, array $texts, array $metadata = []) : ?CompositePage
  {
    if (!$CMSCore->isComponentEnabled('compositePages')) {
      return null;
    }

    $CMSConfigurator = $CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementInsert();
    $queryBuilder->statement->setTable('composite_pages');
    $queryBuilder->statement->addColumn('authorID');
    $queryBuilder->statement->addColumn('name');
    $queryBuilder->statement->addColumn('texts');
    $queryBuilder->statement->addColumn('metadata');
    $queryBuilder->statement->addColumn('createdUnixTimestamp');
    $queryBuilder->statement->addColumn('updatedUnixTimestamp');
    $queryBuilder->statement->setClauseReturning();
    $queryBuilder->statement->clauseReturning->addColumn('id');
    $queryBuilder->statement->assembly();

    $createdUnixTimestamp = time();
    $updatedUnixTimestamp = $createdUnixTimestamp;

    $metadata['isPublished'] = false;
    $metadata['publishedUnixTimestamp'] = $createdUnixTimestamp;

    $texts = !empty($texts) ? json_encode($texts, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '{}';
    $metadata = !empty($metadata) ? json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '{}';

    try {
      $databaseConnection = $CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $databaseQuery->bindParam(':authorID', $authorID, \PDO::PARAM_INT);
      $databaseQuery->bindParam(':name', $name, \PDO::PARAM_STR);
      $databaseQuery->bindParam(':texts', $texts, \PDO::PARAM_STR);
      $databaseQuery->bindParam(':metadata', $metadata, \PDO::PARAM_STR);
      $databaseQuery->bindParam(':createdUnixTimestamp', $createdUnixTimestamp, \PDO::PARAM_INT);
      $databaseQuery->bindParam(':updatedUnixTimestamp', $updatedUnixTimestamp, \PDO::PARAM_INT);
      $execute = $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    $dialect = $queryBuilder->dialect;

    if (!$dialect->supportsInsertReturning()) {
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementSelect();
      $queryBuilder->statement->addSelections(['id']);
      $queryBuilder->statement->setClauseFrom();
      $queryBuilder->statement->clauseFrom->addTable('composite_pages');
      $queryBuilder->statement->clauseFrom->assembly();
      $queryBuilder->statement->setClauseWhere();
      $queryBuilder->statement->clauseWhere->addCondition(
        $dialect->getLastInsertedIDCondition('id')
      );
      $queryBuilder->statement->clauseWhere->assembly();
      $queryBuilder->statement->assembly();

      try {
        $databaseConnection = $CMSCore->databaseConnector->database->connection;
        $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
        $databaseQuery->execute();
      } catch (PDOException $exception) {
        die(json_encode([
          'message' => $exception->getMessage(),
          'statusCode' => 0,
          'outputData' => []
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
      }
    }

    if ($execute) {
      $result = $databaseQuery->fetch(\PDO::FETCH_ASSOC);

      return $result ? FactoryContent::create($CMSCore, 'compositePage', [
        'id' => (int) $result['id']
      ]) : null;
    }

    return null;
  }

  /**
   * Обновление существующей сборной страницы
   *
   * @param array $data
   * @return bool
   */
  public function update(array $data) : bool
  {
    if (!$this->CMSCore->isComponentEnabled('compositePages')) {
      return false;
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $dialect = $queryBuilder->dialect;

    $queryBuilder->setStatementUpdate();
    $queryBuilder->statement->setTable('composite_pages');
    $queryBuilder->statement->setClauseSet();

    foreach ($data as $name => $value) {
      if (!in_array($name, ['id', 'createdUnixTimestamp', 'updatedUnixTimestamp', 'texts', 'metadata'])) {
        $queryBuilder->statement->clauseSet->addColumn($name);
      }
    }

    foreach (['texts', 'metadata'] as $columnName) {
      if (empty($data[$columnName])) {
        continue;
      }

      $jsonObject = json_encode($data[$columnName], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

      $queryBuilder->statement->clauseSet->addColumn(
        $columnName,
        $dialect->jsonMergePatch($columnName, $dialect->quoteLiteral($jsonObject))
      );
    }

    $queryBuilder->statement->clauseSet->addColumn('updatedUnixTimestamp');
    $queryBuilder->statement->clauseSet->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :id', $queryBuilder->dialect->quoteIdentifier('id'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->assembly();

    $updatedUnixTimestamp = time();

    try {
      $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      foreach ($data as $name => $value) {
        if (!in_array($name, ['id', 'createdUnixTimestamp', 'updatedUnixTimestamp', 'texts', 'metadata'])) {
          $value = $data[$name];

          // Приводим к скалярному типу, если прилетел массив (на всякий случай)
          if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
          }

          error_log('update field "' . $name . '" type: ' . gettype($value) . ' value: ' . (is_scalar($value) ? $value : json_encode($value)));

          $valueType = match (gettype($value)) {
            'boolean' => \PDO::PARAM_BOOL,
            'integer' => \PDO::PARAM_INT,
            'double'  => \PDO::PARAM_STR,
            'string'  => \PDO::PARAM_STR,
            'null'    => \PDO::PARAM_NULL,
            default   => \PDO::PARAM_STR,
          };

          $databaseQuery->bindParam(':' . $name, $data[$name], $valueType);
        }
      }

      $databaseQuery->bindParam(':id', $this->id, \PDO::PARAM_INT);
      $databaseQuery->bindParam(':updatedUnixTimestamp', $updatedUnixTimestamp, \PDO::PARAM_INT);

      $execute = $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    return $execute ? true : false;
  }
}