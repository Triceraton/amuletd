<?php

global $Names, $Values;

// Подключаем внешнюю библиотеку (антимат-фильтр)
require_once "antimat.dat";

// Константа обозначающая отсутствие значения
define('NOT_SET', 'NOT_SET');

// Функция установки параметров
function InitParam($N, $V)
{
    global $Names, $Values;
    $Names = $N;
    $Values = $V;
}

global $Names, $Values, $NOT_SET;

// Новая реализация функции GetParam
function GetParam($Name)
{
    global $Names, $Values, $NOT_SET;

    // Приводим название параметра к строчному регистру
    $Name = strtolower($Name);

    // Получаем список параметров и значений один раз
    static $cachedParams = [], $cachedValues = [];

    if (!$cachedParams) {
        $cachedParams = explode(':', $Names);
        $cachedValues = explode(':', $Values);
    }

    // Быстрая проверка существования ключа
    $paramIndex = array_search($Name, $cachedParams);

    if ($paramIndex === false) {
        return $NOT_SET;
    }

    // Восстанавливаем оригинальный знак двоеточия (:)
    return stripslashes(str_replace('!~!', ':', $cachedValues[$paramIndex]));
}

// Функция для установки параметра
function SetParam($Name, $Value)
{
    global $Names, $Values, $NOT_SET;

    // Приводим имя параметра к нижнему регистру
    $Name = strtolower($Name);

    // Предварительная подготовка списков
    static $cachedParams = [], $cachedValues = [];

    if (!$cachedParams) {
        $cachedParams = explode(':', $Names);
        $cachedValues = explode(':', $Values);
    }

    // Проверяем существование параметра
    $paramIndex = array_search($Name, $cachedParams);

    // Добавляем новый параметр, если он не существует
    if ($paramIndex === false && $Value !== $NOT_SET) {
        $cachedParams[] = $Name;
        $cachedValues[] = addslashes(str_replace(':', '!~!', $Value));
        $Names = implode(':', $cachedParams);
        $Values = implode(':', $cachedValues);
    } else {
        // Обновляем значение параметра
        $cachedValues[$paramIndex] = addslashes(str_replace(':', '!~!', $Value));
        $Values = implode(':', $cachedValues);

        // Если новое значение равно NOT_SET, удаляем параметр
        if ($Value === $NOT_SET) {
            unset($cachedParams[$paramIndex], $cachedValues[$paramIndex]);
            $Names = implode(':', $cachedParams);
            $Values = implode(':', $cachedValues);
        }
    }
}

// Устанавливаем соединение с базой данных через PDO
try {
    $dbh = new PDO('mysql:host=localhost;dbname=your_database', 'username', 'password');
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка соединения с базой данных: " . $e->getMessage());
}

// Новая версия функции checkpass
function checkpass($nick, $pass, $fields, &$result, $skippass = 0)
{
    global $PassDelay, $dbh;

    try {
        // Готовим запрос с параметрами
        $stmt = $dbh->prepare("SELECT $fields FROM users WHERE nick=:nick");
        $stmt->execute([':nick' => $nick]);
        
        // Проверяем, нашёлся ли единственный пользователь
        if ($stmt->rowCount() != 1) {
            return "Логин не найден";
        }

        // Получаем результат
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // Проверяем задержку входа
        $now = time();
        $dt = $PassDelay - $now + $row['lastrefr'];
        if ($dt > 0) {
            return "Повторите попытку через {$dt} сек.";
        }

        // Проверяем пароль (предположим, что пароль хранится в открытом виде)
        if ($row['pass'] != $pass && !$skippass) {
            // Обновляем время последней попытки
            $stmtUpdate = $dbh->prepare("UPDATE users SET lastrefr=? WHERE nick=?");
            $stmtUpdate->execute([$now, $nick]);
            return "Неверный пароль";
        }

        return "";
    } catch (PDOException $e) {
        return "Ошибка базы данных: " . $e->getMessage();
    }
}

// Функция открытия соединения с базой данных
function openDB()
{
    global $server, $user, $dbpass, $dbname;

    try {
        // Создание нового экземпляра PDO
        $pdo = new PDO(
            "mysql:host={$server};dbname={$dbname}",
            $user,
            $dbpass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );

        // Если успешно подключились, возвращаем пустой результат
        return "";
    } catch (\PDOException $e) {
        // Если возникла ошибка, возвращаем соответствующее сообщение
        return "База данных недоступна. Повторите через 5 минут: " . $e->getMessage();
    }
}

// Функция для установки данных пользователя
function SetData($login, $pass, $data)
{
    global $error, $Names, $Values;

    // Проверка обязательных параметров
    if (empty($login)) {
        return "Логин не задан";
    }
    if (empty($pass)) {
        return "Пароль не задан";
    }

    // Ограничение длины данных
    $maxdata = 5000;
    if (strlen($data) > $maxdata) {
        return "Слишком длинная строка.";
    }

    // Соединение с базой данных через PDO
    try {
        $dsn = "mysql:host=localhost;dbname=your_database";
        $pdo = new PDO($dsn, 'username', 'password');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        return "Ошибка подключения к базе данных: " . $e->getMessage();
    }

    // Подготовленная проверка данных
    $stmtCheck = $pdo->prepare("SELECT names, vals FROM users WHERE nick = :login");
    $stmtCheck->bindParam(':login', $login, PDO::PARAM_STR);
    $stmtCheck->execute();

    if ($stmtCheck->rowCount() != 1) {
        return "Пользователь не найден";
    }

    // Извлекаем результат
    $row = $stmtCheck->fetch(PDO::FETCH_ASSOC);
    $names = $row['names'];
    $vals = $row['vals'];

    // Обновляем данные
    $Names = $names;
    $Values = $vals;
    SetParam('gamedata', $data);

    // Подготавливаем запрос на обновление данных
    $stmtUpdate = $pdo->prepare("UPDATE users SET names = :names, vals = :vals WHERE nick = :login");
    $stmtUpdate->bindParam(':names', $Names, PDO::PARAM_STR);
    $stmtUpdate->bindParam(':vals', $Values, PDO::PARAM_STR);
    $stmtUpdate->bindParam(':login', $login, PDO::PARAM_STR);
    $stmtUpdate->execute();

    return "";
}

// Функция для получения данных пользователя
function GetData($login, $pass, &$data, $srv = 0)
{
    global $error, $Names, $Values, $NOT_SET;

    // Базовая проверка входных данных
    if (empty($login)) {
        return "Логин не задан";
    }
    if (empty($pass)) {
        return "Пароль не задан";
    }

    // Соединение с базой данных через PDO
    try {
        $dsn = "mysql:host=localhost;dbname=your_database";
        $pdo = new PDO($dsn, 'username', 'password');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        return "Ошибка подключения к базе данных: " . $e->getMessage();
    }

    // Подготовленный запрос для проверки данных
    $stmtCheck = $pdo->prepare("SELECT names, vals FROM users WHERE nick = :login AND pass = :pass");
    $stmtCheck->bindParam(':login', $login, PDO::PARAM_STR);
    $stmtCheck->bindParam(':pass', $pass, PDO::PARAM_STR);
    $stmtCheck->execute();

    if ($stmtCheck->rowCount() != 1) {
        return "Неправильный логин или пароль";
    }

    // Получаем данные
    $row = $stmtCheck->fetch(PDO::FETCH_ASSOC);
    $names = $row['names'];
    $vals = $row['vals'];

    // Установим Names и Values глобально
    $Names = $names;
    $Values = $vals;

    // Получаем игровые данные
    $data = GetParam("gamedata");

    if ($data === $NOT_SET) {
        return "Данные не найдены";
    }

    return "";
}

// Функция для установки или смены данных пользователя
function SetUser($login, $oldpass, $newpass)
{
    global $RegStatus, $DefRefrInt, $DefMessLim, $CommonMode;

    // Проверка базовых параметров
    if (empty($login)) {
        return "Логин не задан";
    }
    if (empty($newpass)) {
        return "Пароль не задан";
    }
    if (!ValidNN($login)) {
        return "Неверный синтаксис в логине";
    }
    if (!ValidPass($newpass)) {
        return "Неверный синтаксис в пароле";
    }

    // Сокращаем длину данных
    $login = substr($login, 0, 10);
    $newpass = substr($newpass, 0, 10);

    // Проверка на запретные слова
    $BadWord = GetBadWord($login);
    if ($BadWord != "") {
        return "Логин содержит запрещенное слово";
    }

    // Устанавливаем соединение с базой данных через PDO
    try {
        $dsn = "mysql:host=localhost;dbname=your_database";
        $pdo = new PDO($dsn, 'username', 'password');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        return "Ошибка подключения к базе данных: " . $e->getMessage();
    }

    // Проверка и установка нового пароля или регистрация пользователя
    if ($oldpass != "") {
        // Смена пароля
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) AS cnt FROM users WHERE nick = :login AND pass = :oldpass");
        $stmtCheck->bindParam(':login', $login, PDO::PARAM_STR);
        $stmtCheck->bindParam(':oldpass', $oldpass, PDO::PARAM_STR);
        $stmtCheck->execute();
        $count = $stmtCheck->fetchColumn();

        if ($count != 1) {
            return "Неверный старый пароль";
        }

        // Обновляем пароль
        $stmtUpdate = $pdo->prepare("UPDATE users SET pass = :newpass WHERE nick = :login");
        $stmtUpdate->bindParam(':newpass', $newpass, PDO::PARAM_STR);
        $stmtUpdate->bindParam(':login', $login, PDO::PARAM_STR);
        $stmtUpdate->execute();
    } else {
        // Регистрация нового пользователя
        $stmtSelect = $pdo->prepare("SELECT COUNT(*) AS cnt FROM users WHERE nick = :login");
        $stmtSelect->bindParam(':login', $login, PDO::PARAM_STR);
        $stmtSelect->execute();
        $count = $stmtSelect->fetchColumn();

        if ($count > 0) {
            return "Такой логин уже зарегистрирован";
        }

        // Добавляем нового пользователя
        $now = time();
        $stmtInsert = $pdo->prepare("INSERT INTO users (status, sent, regtime, refrint, messlim, mode, nick, pass) VALUES (:status, :sent, :regtime, :refrint, :messlim, :mode, :nick, :pass)");
        $stmtInsert->bindParam(':status', $RegStatus, PDO::PARAM_INT);
        $stmtInsert->bindParam(':sent', 0, PDO::PARAM_INT);
        $stmtInsert->bindParam(':regtime', $now, PDO::PARAM_INT);
        $stmtInsert->bindParam(':refrint', $DefRefrInt, PDO::PARAM_INT);
        $stmtInsert->bindParam(':messlim', $DefMessLim, PDO::PARAM_INT);
        $stmtInsert->bindParam(':mode', $CommonMode, PDO::PARAM_INT);
        $stmtInsert->bindParam(':nick', $login, PDO::PARAM_STR);
        $stmtInsert->bindParam(':pass', $newpass, PDO::PARAM_STR);
        $stmtInsert->execute();
    }

    return "";
}

?>