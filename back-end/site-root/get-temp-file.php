<?php

  require('../config/config.php');

  $filePath=$_GET['fileId'];
  $filePath=CORE_DOC_ROOT."temp/$filePath";
  
  $mm_type="application/octet-stream"; // modify accordingly to the file type of $path, but in most cases no need to do so

  header("Pragma: public");
  header("Expires: 0");
  header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
  header("Cache-Control: public");
  header("Content-Description: File Transfer");
  header("Content-Type: " . $mm_type);
  header("Content-Length: " .(string)(filesize($filePath)) );
  header('Content-Disposition: attachment; filename="'.basename($filePath).'"');
  header("Content-Transfer-Encoding: binary\n");

  readfile($filePath); // outputs the content of the file
  unlink($filePath);
  exit();