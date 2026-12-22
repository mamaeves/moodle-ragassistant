# local_ragassistant — RAG-плагин Moodle 4.5 на LM Studio

Поиск по документам и страницам сайта с генерацией ответа локальной моделью через LM Studio.
Векторы хранятся прямо в MySQL (JSON-поле embedding), поиск — косинусная близость в PHP + гибрид с MySQL FULLTEXT.

## Состав

- `db/install.php` — таблицы `{local_rag_chunks}` (чанки + эмбеддинги + FULLTEXT) и `{local_rag_pages}` (хэши для инкрементальной индексации).
- `classes/embedder.php` — `/v1/embeddings` и `/v1/chat/completions` к LM Studio.
- `classes/chunker.php` — разбиение на чанки с перекрытием.
- `classes/crawler.php` — обход sitemap.xml (в т.ч. sitemap index), извлечение текста страницы.
- `classes/indexer.php` — индексация сайта и контента Moodle (описания курсов, mod_page, mod_label), инкрементально по md5.
- `classes/retriever.php` — гибридный поиск: вектор + FULLTEXT (RRF-фьюжн) + опциональный слой FAQ по вашей таблице.
- `classes/external/rag_query.php` — веб-сервис `local_ragassistant_query` для AJAX/REST.
- `settings.php` — настройки: URL LM Studio, модели, top-k, порог, размер чанков, sitemap, таблица FAQ.
- `cli/index.php` — индексатор из консоли.

## Установка

1. Скопируйте папку `ragassistant` в `{moodle}/local/ragassistant`.
2. Зайдите в Moodle под админом — плагин установится сам (Сайт → Управление сайтом → Уведомления).
3. В LM Studio загрузите embedding-модель (например `qwen3-embedding-0.6b`) и chat-модель, запустите сервер (порт 1234).
3a. Если в LM Studio включён API-ключ (Authentication в настройках сервера), укажите его в настройках плагина в поле «API-ключ (Bearer-токен)» — плагин добавит его во все запросы заголовком `Authorization: Bearer <ключ>`.
4. Настройки плагина: Сайт → Плагины → Локальные → RAG-ассистент:
   - LM Studio API URL: `http://127.0.0.1:1234/v1`
   - Embedding model: `qwen3-embedding-0.6b` (после смены модели — переиндексация `--full`)
   - Chat model: id вашей модели из LM Studio
   - Sitemap URL: `https://ваш-сайт.ru/sitemap.xml`
5. Первичная индексация:

   ```
   php local/ragassistant/cli/index.php --all
   ```

6. Обновление по крону (каждые 15 минут, инкрементально, быстро):

   ```
   */15 * * * * php /путь/к/moodle/local/ragassistant/cli/index.php --site
   ```

7. Создайте токен веб-сервиса: Сайт → Сервер → Веб-сервисы → Управление токенами
   (пользователь должен иметьcapability `local/ragassistant:use`; по умолчанию — все пользователи и гость).

## Вызов из JS (на любой странице Moodle)

```js
fetch(M.cfg.wwwroot + '/webservice/rest/server.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
  body: new URLSearchParams({
    wstoken: 'ВАШ_ТОКЕН',
    wsfunction: 'local_ragassistant_query',
    moodlewsrestformat: 'json',
    question: 'Как записаться на приём?'
  })
}).then(r => r.json()).then(d => {
  if (d.exception) { console.error(d.message); return; }
  console.log(d.answer);     // текст ответа
  console.log(d.sources);    // [{title, url}, ...]
});
```

## Вызов из вашего PHP-бэкенда

```
POST http://moodle.example.ru/webservice/rest/server.php
  wstoken=...&wsfunction=local_ragassistant_query&moodlewsrestformat=json&question=...
```

## Таблица FAQ

Если у вас уже есть таблица с парами вопрос-ответ (например, для бота на 200 вопросов), укажите её в
настройках (без префикса Moodle). Точные совпадения вопроса будут отдаваться как готовые ответы
без генерации — экономия GPU и мгновенный ответ на типовые вопросы.

## Ограничения

- До ~20-30 тысяч чанков перебор векторов в PHP занимает десятки миллисекунд. При большем объёме — переходите на Qdrant/pgvector или MySQL 9 VECTOR.
- Смена embedding-модели меняет размерность векторов: после смены всегда запускайте `--full`.
- FULLTEXT в MySQL по умолчанию не индексирует слова короче 3 символов и использует стоп-слова; векторный поиск это компенсирует.
