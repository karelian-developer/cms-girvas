<li class="list__item item">
  <div class="item__index">{MESSAGE_INDEX}</div>
  <div class="item__content content">
    <table class="content__table table">
      <tr class="table__row row">
        <th class="table__cell cell">Дата</th>
        <td class="table__cell cell">{MESSAGE_CREATED_TIMESTAMP}</td>
      </tr>
      <tr class="table__row row">
        <th class="table__cell cell">Имя</th>
        <td class="table__cell cell">{MESSAGE_CREATOR_NAME}</td>
      </tr>
      <tr class="table__row row">
        <th class="table__cell cell">E-Mail</th>
        <td class="table__cell cell"><a href="mailto:{MESSAGE_CREATOR_EMAIL}">{MESSAGE_CREATOR_EMAIL}</a></td>
      </tr>
      <tr class="table__row row">
        <th class="table__cell cell">Телефон</th>
        <td class="table__cell cell"><a href="tel:{MESSAGE_CREATOR_PHONE}">{MESSAGE_CREATOR_PHONE}</a></td>
      </tr>
      <tr class="table__row row">
        <th class="table__cell cell">Сообщение</th>
        <td class="table__cell cell">{MESSAGE}</td>
      </tr>
    </table>
  </div>
</li>