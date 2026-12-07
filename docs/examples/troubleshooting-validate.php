<?php

use Silarhi\Cfonb\CfonbFormat;

function isCfonb120(string $content): bool
{
    // Since 6.7, the format of the first record code, null when the content is empty or of neither format
    return CfonbFormat::Cfonb120 === CfonbFormat::tryFromContent($content);
}

var_dump(isCfonb120(file_get_contents('statements.txt')));
var_dump(isCfonb120(file_get_contents('transfers.txt')));
var_dump(isCfonb120(str_replace("\n", '', file_get_contents('statements.txt'))));
