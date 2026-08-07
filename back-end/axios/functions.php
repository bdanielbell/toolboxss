<?php 
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');
  function NormalizeText($text){
    $pattern=array(
      "‘",
      "’",
      "“",
      "”"
    );
    $replace=array(
      "'",
      "'",
      '"',
      '"'
    );
    $text=str_replace($pattern,$replace,$text);
    $text=strip_tags($text, '<p><b><u><i><strong>');
    $text=preg_replace("/[^a-zA-Z0-9 ~!@#\-\_\$\%\^\&\*\(\)\_\+\{\}\[\]\:\"\;\'\<\>\?\,\.\/']/",'',$text);
    return $text;
  }

  function NormalizeTextArray($textArr){
    foreach($textArr as $index=>$item){
      $textArr[$index]=NormalizeText($item);
    }
    return $textArr;
  }