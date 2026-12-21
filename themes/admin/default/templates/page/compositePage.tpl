<article class="page main__page main__page_composite-page">
  <nav id="SYSTEM_AP_SUBNAVIGATION" class="page__navigation navigation"></nav>
  <div class="page__title-container">
    <h1 class="page__title">
      {LANG:PAGE_COMPOSITE_PAGE_TITLE}
    </h1>
    <div class="page__interactive-container" data-element="header-interactive"></div>
  </div>
  <div class="page__content">
    <form class="form page__form" action="/handler/compositePage" data-element="main-form" method="POST">
      <input name="compositePage_id" type="hidden" value="{COMPOSITE_PAGE_ID}">
      <input name="_method" type="hidden" value="{COMPOSITE_PAGE_FORM_METHOD}">
      <div class="grid-table page__grid-table">
        <!-- Поле: Техническое наименование сборной страницы -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_TECH_NAME_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_TECH_NAME_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <input name="compositePage_name" type="text" class="input form__input form__input_text" value="{COMPOSITE_PAGE_NAME}" placeholder="my-first-page" data-element="input-name" required>
        </div>
        <!-- Поле: Заголовок страницы -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_TITLE_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_TITLE_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <input name="compositePage_title_rus" type="text" class="input form__input form__input_text" value="{COMPOSITE_PAGE_TITLE}" placeholder="{LANG:PAGE_COMPOSITE_PAGE_INPUT_TITLE_PLACEHOLDER}" data-element="input-title" required>
        </div>
        <!-- Поле: SEO-заголовок страницы -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_SEO_TITLE_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_SEO_TITLE_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <input name="compositePage_seo_title_rus" type="text" class="input form__input form__input_text" value="{COMPOSITE_PAGE_SEO_TITLE}" placeholder="{LANG:PAGE_COMPOSITE_PAGE_INPUT_SEO_TITLE_PLACEHOLDER}" data-element="input-seo-title">
        </div>
        <!-- Поле: SEO-описание страницы -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_SEO_DESCRIPTION_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_SEO_DESCRIPTION_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <textarea name="compositePage_seo_description_rus" class="textarea form__textarea" placeholder="{LANG:PAGE_COMPOSITE_PAGE_INPUT_SEO_DESCRIPTION_PLACEHOLDER}" data-element="input-seo-description">{COMPOSITE_PAGE_SEO_DESCRIPTION}</textarea>
        </div>
        <!-- Поле: Ключевые фразы/слова страницы -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_KEYWORDS_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_KEYWORDS_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <textarea name="compositePage_keywords_rus" class="textarea form__textarea" placeholder="{LANG:PAGE_COMPOSITE_PAGE_INPUT_KEYWORDS_PLACEHOLDER}" data-element="input-keywords">{COMPOSITE_PAGE_KEYWORDS}</textarea>
        </div>
        <!-- Поле: Стартовая страница -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_IS_HOME_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_IS_HOME_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <div class="form__checkbox-container checkbox-container">
            <input class="checkbox-container__input form__input form__input_checkbox" id="compositePageIsHomeCheckbox" name="compositePage_is_home" type="checkbox" {COMPOSITE_PAGE_IS_HOME_CHECKED_VALUE}>
            <label class="checkbox-container__label form__label" for="compositePageIsHomeCheckbox"></label>
          </div>
        </div>

        <!-- Поле: Использовать префикс /composite/ -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_URL_PREFIX_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_URL_PREFIX_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <div class="form__checkbox-container checkbox-container">
            <input class="checkbox-container__input form__input form__input_checkbox" id="compositePageUrlPrefixCheckbox" name="compositePage_url_prefix" type="checkbox" {COMPOSITE_PAGE_URL_PREFIX_CHECKED_VALUE}>
            <label class="checkbox-container__label form__label" for="compositePageUrlPrefixCheckbox"></label>
          </div>
        </div>

        <!-- Поле: TPL-шаблон шапки -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_HEADER_TEMPLATE_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_HEADER_TEMPLATE_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <input name="compositePage_header_template" type="text" class="input form__input form__input_text" value="{COMPOSITE_PAGE_HEADER_TEMPLATE}" placeholder="composite/header.tpl" pattern="^(?!.*(\.\./|\./))[a-zA-Z0-9_\/\-]+[.]tpl$">
        </div>

        <!-- Поле: TPL-шаблон main -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_MAIN_TEMPLATE_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_MAIN_TEMPLATE_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <input name="compositePage_main_template" type="text" class="input form__input form__input_text" value="{COMPOSITE_PAGE_MAIN_TEMPLATE}" placeholder="composite/main.tpl" pattern="^(?!.*(\.\./|\./))[a-zA-Z0-9_\/\-]+[.]tpl$">
        </div>

        <!-- Поле: TPL-шаблон футера -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_FOOTER_TEMPLATE_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_FOOTER_TEMPLATE_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <input name="compositePage_footer_template" type="text" class="input form__input form__input_text" value="{COMPOSITE_PAGE_FOOTER_TEMPLATE}" placeholder="composite/footer.tpl" pattern="^(?!.*(\.\./|\./))[a-zA-Z0-9_\/\-]+[.]tpl$">
        </div>

                <!-- Поле: Общий CSS сборной страницы -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_CSS_TEMPLATE_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_CSS_TEMPLATE_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <input name="compositePage_css_template" type="text" class="input form__input form__input_text" value="{COMPOSITE_PAGE_CSS_TEMPLATE}" placeholder="composite/exampleLanding/style.css" pattern="^(?!.*(\.\./|\./))[a-zA-Z0-9_\/\-]+[.]css$">
        </div>

        <!-- Поле: CSS для header -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_HEADER_CSS_TEMPLATE_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_HEADER_CSS_TEMPLATE_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <input name="compositePage_header_css_template" type="text" class="input form__input form__input_text" value="{COMPOSITE_PAGE_HEADER_CSS_TEMPLATE}" placeholder="composite/exampleLanding/header.css" pattern="^(?!.*(\.\./|\./))[a-zA-Z0-9_\/\-]+[.]css$">
        </div>

        <!-- Поле: CSS для main -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_MAIN_CSS_TEMPLATE_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_MAIN_CSS_TEMPLATE_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <input name="compositePage_main_css_template" type="text" class="input form__input form__input_text" value="{COMPOSITE_PAGE_MAIN_CSS_TEMPLATE}" placeholder="composite/exampleLanding/main.css" pattern="^(?!.*(\.\./|\./))[a-zA-Z0-9_\/\-]+[.]css$">
        </div>

        <!-- Поле: CSS для footer -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_FOOTER_CSS_TEMPLATE_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_FOOTER_CSS_TEMPLATE_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <input name="compositePage_footer_css_template" type="text" class="input form__input form__input_text" value="{COMPOSITE_PAGE_FOOTER_CSS_TEMPLATE}" placeholder="composite/exampleLanding/footer.css" pattern="^(?!.*(\.\./|\./))[a-zA-Z0-9_\/\-]+[.]css$">
        </div>

        <!-- Поле: CSS для navigation -->
        <div class="cell grid-table__cell grid-table__cell_text">
          <div class="cell__title">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_NAVIGATION_CSS_TEMPLATE_LABEL}
          </div>
          <div class="cell__description">
            {LANG:PAGE_COMPOSITE_PAGE_INPUT_NAVIGATION_CSS_TEMPLATE_DESCRIPTION}
          </div>
        </div>
        <div class="cell grid-table__cell grid-table__cell_data">
          <input name="compositePage_navigation_css_template" type="text" class="input form__input form__input_text" value="{COMPOSITE_PAGE_NAVIGATION_CSS_TEMPLATE}" placeholder="composite/exampleLanding/navigation.css" pattern="^(?!.*(\.\./|\./))[a-zA-Z0-9_\/\-]+[.]css$">
        </div>

        <!-- Редактор блоков -->
        <div class="cell grid-table__cell grid-table__cell_editor" data-element="editor">
          <div class="composite-page__blocks-header">
            <h2 class="composite-page__blocks-title">
              {LANG:PAGE_COMPOSITE_PAGE_BLOCKS_TITLE}
            </h2>
            <div class="composite-page__blocks-panel" data-element="blocks-panel"></div>
          </div>
          <div class="composite-page__blocks" data-element="blocks-container">
            {COMPOSITE_PAGE_BLOCKS}
          </div>
        </div>
        <!-- Панель формы -->
        <div class="cell grid-table__cell grid-table__cell_panel" data-element="panel"></div>
      </div>
    </form>
  </div>
</article>
<aside class="main__page-aside page-aside">
  <div class="page-aside__block block">
    <h2 class="page-aside__block-title">
      {LANG:PAGE_COMPOSITE_PAGE_SIDEBAR_BLOCK_SCHEDULER_TITLE}
    </h2>
    <div class="page-aside__block-content block-content">
      <div class="block__input-container input-container">
        {LANG:MD:PAGE_COMPOSITE_PAGE_SIDEBAR_BLOCK_SCHEDULER_TIP}
        <input class="block__input input input_date" type="datetime-local" name="compositePage_published_timestamp" value="{COMPOSITE_PAGE_PUBLISHED_TIMESTAMP}" data-element="published-date-input">
      </div>
    </div>
  </div>
  <div class="page-aside__block">
    <h2 class="page-aside__block-title">
      {LANG:PAGE_COMPOSITE_PAGE_SIDEBAR_BLOCK_ABOUT_TITLE}
    </h2>
    <div class="page-aside__block-content block-content">
      <div class="note-block note-block_blue">
        <p class="block-content__phar">{LANG:PAGE_COMPOSITE_PAGE_SIDEBAR_BLOCK_ABOUT_DESCRIPTION_1}</p>
        <p class="block-content__phar">{LANG:PAGE_COMPOSITE_PAGE_SIDEBAR_BLOCK_ABOUT_DESCRIPTION_2}</p>
      </div>
    </div>
  </div>
</aside>