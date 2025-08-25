CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY COMMENT 'Уникальный идентификатор пользователя',
  `nick` VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Имя пользователя',
  `password_hash` CHAR(60) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Безопасный хэш пароля',
  `email` VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'E-mail пользователя',
  `last_refreshed_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Дата последнего обновления',
  `registered_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Дата регистрации',
  `message_limit` SMALLINT DEFAULT 0 COMMENT 'Ограничение количества сообщений',
  `display_name` VARCHAR(50) COLLATE utf8mb4_unicode_ci DEFAULT ':gamedata' COMMENT 'Отображаемое имя пользователя',
  `additional_data` TEXT COLLATE utf8mb4_unicode_ci COMMENT 'Дополнительно сохраняемые данные',
  UNIQUE KEY `unique_nick` (`nick`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;