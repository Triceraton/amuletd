<?php

header('Expires: Thu, 01 Jan 1970 00:00:01 GMT');
header('Last-Modified: '.gmdate('D, d M Y H:i:s').' GMT');
header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Content-Type: text/vnd.wap.wml; charset=UTF-8');

echo '<?xml version="1.0"?>'."\n";

declare(strict_types = 1);
setlocale(LC_CTYPE, 'ru_RU.UTF-8');

function win2unicode(string $char): string {
    if ((ord($char) >= 192 && ord($char) <= 255)) {
        return '&#x'.sprintf('%X', ord($char) + 848).';';
    }
    
    switch ($char) {
        case 'Ё': return 'Ё';
        case 'ё': return 'ё';
        default : return '';
    }
}

function translate(string $string): string {
    return preg_replace_callback('/[А-ЯЁа-яё]+/', function(array $matches) {
        return array_map('win2unicode', str_split($matches[0]));
    }, $string);
}

ob_start(function($buffer) {
    return translate($buffer);
});

?>
<!DOCTYPE wml PUBLIC "-//WAPFORUM//DTD WML 1.1//EN" "http://www.wapforum.org/DTD/wml_1.1.xml">
<wml>
<card title="Амулет Дракона" ontimer="1/g.php">
<timer value="1"/>
<p>
Если вас автоматически не перенаправляет на другую страницу, нажмите эту 
<a href="1/g.php">ссылку</a>.
</p>
</card>
</wml>
<?php ob_end_flush();