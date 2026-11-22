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
use \core\PHPLibrary\Database\QueryBuilder\Expression\CaseExpression as CaseExpression;

final class Entries
{
  /**
   * __construct
   *
   * @param CoreInterface $CMSCore
   * 
   * @return void
   */
  public function __construct(
    private CoreInterface $CMSCore
  ) {}

  /**
   * Построить SQL-условие: у записи есть непустой перевод (title) для указанной локали.
   *
   * @param  DatabaseQueryBuilder $queryBuilder
   * @param  string               $localeName
   * @return string
   */
  private function buildTranslationCondition(DatabaseQueryBuilder $queryBuilder, string $localeName) : string
  {
    $titleExpression = $queryBuilder->dialect->jsonExtractString('texts', $localeName . '.title');

    return sprintf(
      "(%s IS NOT NULL AND %s <> '')",
      $titleExpression,
      $titleExpression
    );
  }

  /**
   * Получить все объекты записей
   *
   * @param   array   $params
   * @param   bool    $isPublished
   * @param   string  $sortRule      — одно из правил сортировки
   * @param   string  $localeName    — локаль для проверки перевода
   * @param   bool    $onlyTranslated — показывать только переведённые записи
   * @return  array
   */
  public function getAll(
    array $params = [],
    bool $isPublished = false,
    string $sortRule = 'by_createdtimestamp_decrease',
    string $localeName = 'en_US',
    bool $onlyTranslated = false
  ) : array
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return [];
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['id']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries');
    $queryBuilder->statement->clauseFrom->assembly();

    $queryBuilder->statement->setClauseWhere();
    $hasWhere = false;

    if ($onlyTranslated) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $this->buildTranslationCondition($queryBuilder, $localeName),
        $hasWhere ? 'AND' : ''
      );
      $hasWhere = true;
    }

    if ($isPublished) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $queryBuilder->dialect->jsonExtractBoolean('metadata', 'isPublished'),
        $hasWhere ? 'AND' : ''
      );
      $hasWhere = true;
    }

    if ($hasWhere) {
      $queryBuilder->statement->clauseWhere->assembly();
    }

    // Сортировка
    $sortMap = [
      'by_createdtimestamp_increase' => ['column' => 'createdUnixTimestamp', 'direction' => 'ASC'],
      'by_createdtimestamp_decrease' => ['column' => 'createdUnixTimestamp', 'direction' => 'DESC'],
      'by_updatedtimestamp_increase' => ['column' => 'updatedUnixTimestamp', 'direction' => 'ASC'],
      'by_updatedtimestamp_decrease' => ['column' => 'updatedUnixTimestamp', 'direction' => 'DESC'],
      'by_alphabet_increase'         => ['column' => 'name',                 'direction' => 'ASC'],
      'by_alphabet_decrease'         => ['column' => 'name',                 'direction' => 'DESC'],
    ];
    $sortConfig = $sortMap[$sortRule] ?? $sortMap['by_createdtimestamp_decrease'];

    $queryBuilder->statement->setClauseOrderBy();
    $queryBuilder->statement->clauseOrderBy->setColumn($sortConfig['column']);
    $queryBuilder->statement->clauseOrderBy->setSortType($sortConfig['direction']);

    if (array_key_exists('limit', $params)) {
      if (is_array($params['limit'])) {
        $limit = (is_integer($params['limit'][0])) ? $params['limit'][0] : 0;
        $offset = (is_integer($params['limit'][1])) ? $params['limit'][1] : 0;
        $queryBuilder->statement->setClauseLimit($limit, $offset);
      }
    }
    $queryBuilder->statement->assembly();

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
    $databaseQuery->execute();

    $entries = [];
    $results = $databaseQuery->fetchAll(\PDO::FETCH_ASSOC);
    if ($results) {
      foreach ($results as $data) {
        $entries[] = new Entry($this->CMSCore, $data['id']);
      }
    }

    return $entries;
  }

  /**
   * Получить объекты записей для нескольких категорий
   *
   * @param array  $categoriesIDs   Массив ID категорий
   * @param array  $params          Параметры (limit, offset)
   * @param bool   $isPublished     Только опубликованные
   * @param string $localeName      Локаль для проверки перевода
   * @param bool   $onlyTranslated  Показывать только переведённые записи
   * @return array Массив объектов Entry
   */
  public function getByCategoriesIDs(
    array $categoriesIDs,
    array $params = [],
    bool $isPublished = false,
    string $localeName = 'en_US',
    bool $onlyTranslated = false
  ) : array
  {
    if (empty($categoriesIDs)) {
      return [];
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['id']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $hasWhere = false;

    // Формируем IN-условие для массива ID
    $placeholders = [];
    foreach ($categoriesIDs as $index => $categoryID) {
      $placeholders[] = ':categoryID' . $index;
    }

    $inCondition = $queryBuilder->dialect->buildInCondition('categoryID', $placeholders);

    $queryBuilder->statement->clauseWhere->addCondition($inCondition);
    $hasWhere = true;

    if ($onlyTranslated) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $this->buildTranslationCondition($queryBuilder, $localeName),
        'AND'
      );
    }

    if ($isPublished) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $queryBuilder->dialect->jsonExtractBoolean('metadata', 'isPublished'),
        'AND'
      );
    }

    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->setClauseOrderBy();
    $queryBuilder->statement->clauseOrderBy->setColumn('createdUnixTimestamp');
    $queryBuilder->statement->clauseOrderBy->setSortType('DESC');

    if (array_key_exists('limit', $params)) {
      if (is_array($params['limit'])) {
        $limit = is_integer($params['limit'][0]) ? $params['limit'][0] : 0;
        $offset = is_integer($params['limit'][1]) ? $params['limit'][1] : 0;
        $queryBuilder->statement->setClauseLimit($limit, $offset);
      }
    }

    $queryBuilder->statement->assembly();

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

    foreach ($categoriesIDs as $index => $categoryID) {
      $databaseQuery->bindParam(':categoryID' . $index, $categoriesIDs[$index], \PDO::PARAM_INT);
    }

    $databaseQuery->execute();

    $entries = [];
    $results = $databaseQuery->fetchAll(\PDO::FETCH_ASSOC);
    if ($results) {
      foreach ($results as $data) {
        $entries[] = new Entry($this->CMSCore, $data['id']);
      }
    }

    return $entries;
  }

  /**
   * Получить количество записей для нескольких категорий
   *
   * @param array  $categoriesIDs
   * @param bool   $isPublished
   * @param string $localeName
   * @param bool   $onlyTranslated
   * @return int Количество записей
   */
  public function getCountByCategoriesIDs(
    array $categoriesIDs,
    bool $isPublished = false,
    string $localeName = 'en_US',
    bool $onlyTranslated = false
  ) : int
  {
    if (empty($categoriesIDs)) {
      return 0;
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['count(*) AS count']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $hasWhere = false;

    $placeholders = [];
    foreach ($categoriesIDs as $index => $categoryID) {
      $placeholders[] = ':categoryID' . $index;
    }

    $inCondition = $queryBuilder->dialect->buildInCondition('categoryID', $placeholders);

    $queryBuilder->statement->clauseWhere->addCondition($inCondition);
    $hasWhere = true;

    if ($onlyTranslated) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $this->buildTranslationCondition($queryBuilder, $localeName),
        'AND'
      );
    }

    if ($isPublished) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $queryBuilder->dialect->jsonExtractBoolean('metadata', 'isPublished'),
        'AND'
      );
    }

    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->assembly();

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

    foreach ($categoriesIDs as $index => $categoryID) {
      $databaseQuery->bindParam(':categoryID' . $index, $categoriesIDs[$index], \PDO::PARAM_INT);
    }

    $databaseQuery->execute();

    $result = $databaseQuery->fetch(\PDO::FETCH_ASSOC);
    return $result ? (int) $result['count'] : 0;
  }

  /**
   * Поиск записей по строке запроса с учётом локализации
   *
   * @param string $searchQuery
   * @param string $localeName
   * @param array  $params
   * @param bool   $isPublished
   * @param bool   $onlyTranslated
   * @return array Массив объектов Entry, отсортированных по релевантности
   */
  public function search(
    string $searchQuery,
    string $localeName = 'en_US',
    array $params = [],
    bool $isPublished = false,
    bool $onlyTranslated = false
  ) : array
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return [];
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    // Разбиваем запрос на слова, убираем знаки препинания
    $words = preg_split('/[\s,.;!?()\[\]{}<>]+/', trim($searchQuery), -1, PREG_SPLIT_NO_EMPTY);

    // Если слов нет — возвращаем пустой массив
    if (empty($words)) {
      return [];
    }

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();

    // Вес для различных полей при поиске
    $weights = [
      'title' => 10,
      'SEOTitle' => 8,
      'description' => 5,
      'SEODescription' => 5,
      'content' => 3
    ];

    // Создаём CASE-выражения для каждого слова и каждого поля
    $allCaseExpressions = [];

    foreach ($words as $wordIndex => $word) {
      $paramName = 'word' . $wordIndex;

      foreach ($weights as $field => $weight) {
        $allCaseExpressions[] = $queryBuilder->createCase()
          ->whenJsonLike('texts', $localeName, $field, $paramName, $weight)
          ->else(0);
      }

      $allCaseExpressions[] = $queryBuilder->createCase()
        ->whenJsonArrayContains('texts', $localeName, 'keywords', $paramName, 6)
        ->else(0);
    }

    $relevanceExpression = CaseExpression::sum($allCaseExpressions, 'relevance');
    $queryBuilder->statement->addSelections(['*', $relevanceExpression]);

    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries');
    $queryBuilder->statement->clauseFrom->assembly();

    // Формируем WHERE-условия: каждое слово должно быть найдено хотя бы в одном поле
    $wordConditions = [];

    foreach ($words as $wordIndex => $word) {
      $paramName = 'word' . $wordIndex;
      $fieldConditions = [];

      foreach (array_keys($weights) as $field) {
        $fieldConditions[] = $queryBuilder->dialect->jsonLike('texts', $localeName, $field, $paramName);
      }

      $fieldConditions[] = $queryBuilder->dialect->jsonArrayContainsLike('texts', $localeName, 'keywords', $paramName);

      $wordConditions[] = '(' . implode(' OR ', $fieldConditions) . ')';
    }

    // Все слова должны быть найдены (AND)
    $whereString = '(' . implode(' AND ', $wordConditions) . ')';

    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition($whereString);

    if ($onlyTranslated) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $this->buildTranslationCondition($queryBuilder, $localeName),
        'AND'
      );
    }

    if ($isPublished) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $queryBuilder->dialect->jsonExtractBoolean('metadata', 'isPublished'),
        'AND'
      );
    }

    $queryBuilder->statement->clauseWhere->assembly();

    $queryBuilder->statement->setClauseOrderBy();
    $queryBuilder->statement->clauseOrderBy->setColumn('relevance');
    $queryBuilder->statement->clauseOrderBy->setSortType('DESC');
    $queryBuilder->statement->clauseOrderBy->assembly();

    if (array_key_exists('limit', $params)) {
      if (is_array($params['limit'])) {
        $limit = is_integer($params['limit'][0]) ? $params['limit'][0] : 0;
        $offset = is_integer($params['limit'][1]) ? $params['limit'][1] : 0;
        $queryBuilder->statement->setClauseLimit($limit, $offset);
      }
    }

    $queryBuilder->statement->assembly();

    // Модифицируем ORDER BY для поддержки второй колонки (id)
    $dialect = $queryBuilder->dialect;
    $queryBuilder->statement->assembled = str_replace(
      sprintf('ORDER BY %s DESC', $dialect->quoteIdentifier('relevance')),
      sprintf('ORDER BY %s DESC, %s', $dialect->quoteIdentifier('relevance'), $dialect->quoteIdentifier('id')),
      $queryBuilder->statement->assembled
    );

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

    // Биндим параметры для каждого слова
    foreach ($words as $wordIndex => $word) {
      $paramName = ':word' . $wordIndex;
      $databaseQuery->bindParam($paramName, $words[$wordIndex], \PDO::PARAM_STR);
    }

    $databaseQuery->execute();

    $entries = [];
    $results = $databaseQuery->fetchAll(\PDO::FETCH_ASSOC);
    if ($results) {
      foreach ($results as $data) {
        $entries[] = new Entry($this->CMSCore, $data['id']);
      }
    }

    return $entries;
  }

  /**
   * Получить записи за определённый период
   *
   * @param int    $startTimestamp
   * @param int    $endTimestamp
   * @param string $localeName
   * @param array  $params        (limit, offset, categoryID)
   * @param bool   $isPublished
   * @param bool   $onlyTranslated
   * @return array Массив объектов Entry
   */
  public function getByDateRange(
    int $startTimestamp,
    int $endTimestamp,
    string $localeName = 'en_US',
    array $params = [],
    bool $isPublished = false,
    bool $onlyTranslated = false
  ) : array
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return [];
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['id']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries');
    $queryBuilder->statement->clauseFrom->assembly();

    // WHERE: фильтр по дате
    $queryBuilder->statement->setClauseWhere();

    $dialect = $queryBuilder->dialect;
    $tsColumn = $dialect->quoteIdentifier('createdUnixTimestamp');

    $dateCondition = sprintf(
      '%s >= %d AND %s <= %d',
      $tsColumn,
      $startTimestamp,
      $tsColumn,
      $endTimestamp
    );

    $queryBuilder->statement->clauseWhere->addCondition($dateCondition);

    // Дополнительный фильтр по категории
    if (isset($params['categoryID']) && $params['categoryID'] > 0) {
      $queryBuilder->statement->clauseWhere->addCondition(
        sprintf(
          '%s = :categoryID',
          $queryBuilder->dialect->quoteIdentifier('categoryID')
        ),
        'AND'
      );
    }

    // Фильтр по переводу
    if ($onlyTranslated) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $this->buildTranslationCondition($queryBuilder, $localeName),
        'AND'
      );
    }

    // Фильтр по опубликованности
    if ($isPublished) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $queryBuilder->dialect->jsonExtractBoolean('metadata', 'isPublished'),
        'AND'
      );
    }

    $queryBuilder->statement->clauseWhere->assembly();

    // ORDER BY
    $queryBuilder->statement->setClauseOrderBy();
    $queryBuilder->statement->clauseOrderBy->setColumn('createdUnixTimestamp');
    $queryBuilder->statement->clauseOrderBy->setSortType('DESC');
    $queryBuilder->statement->clauseOrderBy->assembly();

    // LIMIT и OFFSET
    if (array_key_exists('limit', $params)) {
      if (is_array($params['limit'])) {
        $limit = is_integer($params['limit'][0]) ? $params['limit'][0] : 0;
        $offset = is_integer($params['limit'][1]) ? $params['limit'][1] : 0;
        $queryBuilder->statement->setClauseLimit($limit, $offset);
      }
    }

    $queryBuilder->statement->assembly();

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

    if (isset($params['categoryID']) && $params['categoryID'] > 0) {
      $databaseQuery->bindParam(':categoryID', $params['categoryID'], \PDO::PARAM_INT);
    }

    $databaseQuery->execute();

    $entries = [];
    $results = $databaseQuery->fetchAll(\PDO::FETCH_ASSOC);
    if ($results) {
      foreach ($results as $data) {
        $entries[] = new Entry($this->CMSCore, $data['id']);
      }
    }

    return $entries;
  }

  /**
   * Получить количество записей за определённый период
   *
   * @param int    $startTimestamp
   * @param int    $endTimestamp
   * @param array  $params        (categoryID)
   * @param bool   $isPublished
   * @param string $localeName
   * @param bool   $onlyTranslated
   * @return int Количество записей
   */
  public function getCountByDateRange(
    int $startTimestamp,
    int $endTimestamp,
    array $params = [],
    bool $isPublished = false,
    string $localeName = 'en_US',
    bool $onlyTranslated = false
  ) : int
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return 0;
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['count(*) AS count']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries');
    $queryBuilder->statement->clauseFrom->assembly();

    $queryBuilder->statement->setClauseWhere();

    $tsColumn = $queryBuilder->dialect->quoteIdentifier('createdUnixTimestamp');

    $dateCondition = sprintf(
      '%s >= %d AND %s <= %d',
      $tsColumn,
      $startTimestamp,
      $tsColumn,
      $endTimestamp
    );

    $queryBuilder->statement->clauseWhere->addCondition($dateCondition);

    if (isset($params['categoryID']) && $params['categoryID'] > 0) {
      $queryBuilder->statement->clauseWhere->addCondition(
        sprintf(
          '%s = :categoryID',
          $queryBuilder->dialect->quoteIdentifier('categoryID')
        ),
        'AND'
      );
    }

    if ($onlyTranslated) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $this->buildTranslationCondition($queryBuilder, $localeName),
        'AND'
      );
    }

    if ($isPublished) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $queryBuilder->dialect->jsonExtractBoolean('metadata', 'isPublished'),
        'AND'
      );
    }

    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->assembly();

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

    if (isset($params['categoryID']) && $params['categoryID'] > 0) {
      $databaseQuery->bindParam(':categoryID', $params['categoryID'], \PDO::PARAM_INT);
    }

    $databaseQuery->execute();

    $result = $databaseQuery->fetch(\PDO::FETCH_ASSOC);
    return $result ? (int) $result['count'] : 0;
  }

  /**
   * Получить список доступных годов с записями
   *
   * @param bool   $isPublished
   * @param string $localeName
   * @param bool   $onlyTranslated
   * @return array Массив годов
   */
  public function getAvailableYears(
    bool $isPublished = false,
    string $localeName = 'en_US',
    bool $onlyTranslated = false
  ) : array
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return [];
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();

    $yearExpression = $queryBuilder->dialect->extractYearFromUnixTimestamp('createdUnixTimestamp') . ' AS year';

    $queryBuilder->statement->addSelections(['DISTINCT ' . $yearExpression, 'COUNT(*) AS count']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries');
    $queryBuilder->statement->clauseFrom->assembly();

    $queryBuilder->statement->setClauseWhere();
    $hasWhere = false;

    if ($onlyTranslated) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $this->buildTranslationCondition($queryBuilder, $localeName),
        $hasWhere ? 'AND' : ''
      );
      $hasWhere = true;
    }

    if ($isPublished) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $queryBuilder->dialect->jsonExtractBoolean('metadata', 'isPublished'),
        $hasWhere ? 'AND' : ''
      );
      $hasWhere = true;
    }

    if ($hasWhere) {
      $queryBuilder->statement->clauseWhere->assembly();
    }

    $queryBuilder->statement->setClauseOrderBy();
    $queryBuilder->statement->clauseOrderBy->setColumn('year');
    $queryBuilder->statement->clauseOrderBy->setSortType('DESC');
    $queryBuilder->statement->clauseOrderBy->assembly();
    $queryBuilder->statement->assembly();

    // GROUP BY
    $queryBuilder->statement->assembled = str_replace(
      'ORDER BY',
      'GROUP BY year ORDER BY',
      $queryBuilder->statement->assembled
    );

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
    $databaseQuery->execute();

    return $databaseQuery->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Получить список месяцев с записями за указанный год
   *
   * @param int    $year
   * @param bool   $isPublished
   * @param string $localeName
   * @param bool   $onlyTranslated
   * @return array Массив месяцев
   */
  public function getAvailableMonths(
    int $year,
    bool $isPublished = false,
    string $localeName = 'en_US',
    bool $onlyTranslated = false
  ) : array
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return [];
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $startTimestamp = mktime(0, 0, 0, 1, 1, $year);
    $endTimestamp = mktime(23, 59, 59, 12, 31, $year);

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();

    $monthExpression = $queryBuilder->dialect->extractMonthFromUnixTimestamp('createdUnixTimestamp') . ' AS month';

    $queryBuilder->statement->addSelections(['DISTINCT ' . $monthExpression, 'COUNT(*) AS count']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries');
    $queryBuilder->statement->clauseFrom->assembly();

    $queryBuilder->statement->setClauseWhere();

    $tsColumn = $queryBuilder->dialect->quoteIdentifier('createdUnixTimestamp');

    $dateCondition = sprintf(
      '%s >= %d AND %s <= %d',
      $tsColumn,
      $startTimestamp,
      $tsColumn,
      $endTimestamp
    );

    $queryBuilder->statement->clauseWhere->addCondition($dateCondition);

    if ($onlyTranslated) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $this->buildTranslationCondition($queryBuilder, $localeName),
        'AND'
      );
    }

    if ($isPublished) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $queryBuilder->dialect->jsonExtractBoolean('metadata', 'isPublished'),
        'AND'
      );
    }

    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->setClauseOrderBy();
    $queryBuilder->statement->clauseOrderBy->setColumn('month');
    $queryBuilder->statement->clauseOrderBy->setSortType('ASC');
    $queryBuilder->statement->clauseOrderBy->assembly();
    $queryBuilder->statement->assembly();

    // GROUP BY
    $queryBuilder->statement->assembled = str_replace(
      'ORDER BY',
      'GROUP BY month ORDER BY',
      $queryBuilder->statement->assembled
    );

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
    $databaseQuery->execute();

    return $databaseQuery->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Получить объекты записей для определенной категории
   *
   * @param int    $id
   * @param array  $params
   * @param bool   $isPublished
   * @param string $localeName
   * @param bool   $onlyTranslated
   * @return array
   */
  public function getByCategoryID(
    int $id,
    array $params = [],
    $isPublished = false,
    string $localeName = 'en_US',
    bool $onlyTranslated = false
  ) : array
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return [];
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['id']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf(
        '%s = :categoryID',
        $queryBuilder->dialect->quoteIdentifier('categoryID')
      )
    );

    if ($onlyTranslated) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $this->buildTranslationCondition($queryBuilder, $localeName),
        'AND'
      );
    }

    if ($isPublished) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $queryBuilder->dialect->jsonExtractBoolean('metadata', 'isPublished'),
        'AND'
      );
    }

    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->setClauseOrderBy();
    $queryBuilder->statement->clauseOrderBy->setColumn('createdUnixTimestamp');
    $queryBuilder->statement->clauseOrderBy->setSortType('DESC');

    if (array_key_exists('limit', $params)) {
      if (is_array($params['limit'])) {
        $limit = is_integer($params['limit'][0]) ? $params['limit'][0] : 0;
        $offset = is_integer($params['limit'][1]) ? $params['limit'][1] : 0;
        $queryBuilder->statement->setClauseLimit($limit, $offset);
      }
    }
    $queryBuilder->statement->assembly();

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
    $databaseQuery->bindParam(':categoryID', $id, \PDO::PARAM_INT);
    $databaseQuery->execute();

    $entries = [];
    $results = $databaseQuery->fetchAll(\PDO::FETCH_ASSOC);
    if ($results) {
      foreach ($results as $data) {
        $entries[] = new Entry($this->CMSCore, $data['id']);
      }
    }

    return $entries;
  }

  /**
   * Получить количество записей по поисковому запросу
   *
   * @param string $searchQuery
   * @param string $localeName
   * @param bool   $isPublished
   * @param bool   $onlyTranslated
   * @return int Количество найденных записей
   */
  public function getCountBySearch(
    string $searchQuery,
    string $localeName = 'en_US',
    bool $isPublished = false,
    bool $onlyTranslated = false
  ) : int
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return 0;
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();

    $queryBuilder->statement->addSelections(['count(*) AS count']);

    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries');
    $queryBuilder->statement->clauseFrom->assembly();

    $weights = ['title', 'SEOTitle', 'description', 'SEODescription', 'content'];

    $whereConditions = [];

    foreach ($weights as $field) {
      $whereConditions[] = $queryBuilder->dialect->jsonLike('texts', $localeName, $field, 'searchQuery');
    }

    $whereConditions[] = $queryBuilder->dialect->jsonArrayContainsLike('texts', $localeName, 'keywords', 'searchQuery');

    $whereString = '(' . implode(' OR ', $whereConditions) . ')';

    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition($whereString);

    if ($onlyTranslated) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $this->buildTranslationCondition($queryBuilder, $localeName),
        'AND'
      );
    }

    if ($isPublished) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $queryBuilder->dialect->jsonExtractBoolean('metadata', 'isPublished'),
        'AND'
      );
    }

    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->assembly();

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
    $databaseQuery->bindParam(':searchQuery', $searchQuery, \PDO::PARAM_STR);
    $databaseQuery->execute();

    $result = $databaseQuery->fetch(\PDO::FETCH_ASSOC);
    return $result ? (int) $result['count'] : 0;
  }

  /**
   * Получить количество записей для определенной категории
   *
   * @param int    $id
   * @param bool   $isPublished
   * @param string $localeName
   * @param bool   $onlyTranslated
   * @return int
   */
  public function getCountByCategoryID(
    int $id,
    $isPublished = false,
    string $localeName = 'en_US',
    bool $onlyTranslated = false
  ) : int
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return 0;
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['count(*) AS count']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf(
        '%s = :categoryID',
        $queryBuilder->dialect->quoteIdentifier('categoryID')
      )
    );

    if ($onlyTranslated) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $this->buildTranslationCondition($queryBuilder, $localeName),
        'AND'
      );
    }

    if ($isPublished) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $queryBuilder->dialect->jsonExtractBoolean('metadata', 'isPublished'),
        'AND'
      );
    }

    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->assembly();

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
    $databaseQuery->bindParam(':categoryID', $id, \PDO::PARAM_INT);
    $databaseQuery->execute();

    $result = $databaseQuery->fetch(\PDO::FETCH_ASSOC);
    return ($result) ? $result['count'] : 0;
  }

  /**
   * Получить общее количество записей
   *
   * @param bool   $isPublished
   * @param string $localeName
   * @param bool   $onlyTranslated
   * @return int
   */
  public function getCountTotal(
    $isPublished = false,
    string $localeName = 'en_US',
    bool $onlyTranslated = false
  ) : int
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return 0;
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['count(*) AS count']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries');
    $queryBuilder->statement->clauseFrom->assembly();

    $queryBuilder->statement->setClauseWhere();
    $hasWhere = false;

    if ($onlyTranslated) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $this->buildTranslationCondition($queryBuilder, $localeName),
        $hasWhere ? 'AND' : ''
      );
      $hasWhere = true;
    }

    if ($isPublished) {
      $queryBuilder->statement->clauseWhere->addCondition(
        $queryBuilder->dialect->jsonExtractBoolean('metadata', 'isPublished'),
        $hasWhere ? 'AND' : ''
      );
      $hasWhere = true;
    }

    if ($hasWhere) {
      $queryBuilder->statement->clauseWhere->assembly();
    }

    $queryBuilder->statement->assembly();

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
    $databaseQuery->execute();

    $result = $databaseQuery->fetch(\PDO::FETCH_ASSOC);
    return $result ? $result['count'] : 0;
  }
}