<?php

  function MailContent_TemplateFunction(){
    $text=<<<STRING

STRING;
    $html=<<<HTML

HTML;
    return array(
      'text'=>$text,
      'html'=>$html
    );
  }