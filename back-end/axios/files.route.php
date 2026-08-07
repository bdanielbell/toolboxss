<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');
  function DeleteFile($Core){
    $fileId=$_POST['fileId'];

    $sql=<<<SQL
      DELETE FROM files WHERE fileId=?
SQL;
    $Core->Prepared($sql,'i',array($fileId));
    return array(
      'result'=>1
    );
  }
  
  function FileSave($Core){
    $fileType=$_POST['fileType'];
    $folder=$_POST['shipFolder'];
    $fileId=$_POST['fileId'];
    $fileTitle=$_POST['fileTitle'];
    $shipId=intval($_POST['shipId']);
    if($fileType=="system"){
      $shipId=0;
    }

    $path="";
    $changeFile=false;
    $fileName="";
    $fileFullPath="";
    if(isset($_POST['fileTmpFile']) && $_POST['fileTmpFile']!=""){
      $changeFile=true;
      //Clean the filename...
      $tmpFile=$_POST['fileTmpFile'];
      $fileName=$_POST['fileTmpName'];       
      $path=CORE_DOC_ROOT."site-root/images/ships/$folder/$fileType/$fileName";
      $fileFullPath="images/ships/$folder/$fileType/$fileName";
      if($fileType=='system'){
        $path=CORE_DOC_ROOT."site-root/images/assets/$fileName";
        $fileFullPath="images/assets/$fileName";
      }
      
      $tmpPath=CORE_DOC_ROOT."temp/$tmpFile";
      copy($tmpPath, $path);
      unlink($tmpPath);

    }

    if($fileId==0){
      //Create file
      $sql=<<<SQL
        INSERT INTO files (fileTitle, fileType, filePathName, fileFullPath, shipId) 
        VALUES (?,?,?,?,?)
SQL;
      $filter='ssssi';
      $params=array($fileTitle,$fileType,$fileName,$fileFullPath,$shipId);
      $Core->Prepared($sql,$filter,$params);
      $fileId=$Core->insertId;
    }else{
      //We need to get the current entry to determine how to move the old file, and other
      //such things.

      $sql=<<<SQL
        SELECT * FROM files WHERE fileId=?
SQL;
      $fDb=$Core->Prepared($sql,'i',array($fileId))->fetch_object();
      if(!$changeFile){
        $fileName=$_POST['filePathName'];
        $fileFullPath="images/ships/$folder/$fileType/$fileName";
        if($fileType=="system"){
          $fileFullPath="images/assets/$fileName";
        }
      }            
      $oldFileFullPath=$fDb->fileFullPath;
      //If the old & new paths match exactly, they're just replacing the
      //existing file and there isn't much to do here.
      if($oldFileFullPath!=$fileFullPath){
        //It's different, so delete the old file.        
        $oldPath=CORE_DOC_ROOT."site-root/".$oldFileFullPath;
        $newPath=CORE_DOC_ROOT."site-root/".$fileFullPath;
        if(!$changeFile){
          copy($oldPath, $newPath);
        }
        unlink($oldPath);      
      }else{
        if(!$changeFile){
          $fileName=$fDb->filePathName;
          $fileFullPath=$fDb->fileFullPath;  
        }
      }
      
      //Update file
      $sql=<<<SQL
        UPDATE files SET
        fileTitle=?,
        fileType=?,
        filePathName=?,
        fileFullPath=?,
        shipId=?
        WHERE fileId=?
SQL;
      $filter='ssssii';
      $params=array(
        $fileTitle,
        $fileType,
        $fileName,
        $fileFullPath,
        $shipId,
        $fileId
      );
      $Core->Prepared($sql,$filter,$params);
    }

    return array(
      'result'=>1,
      'fileId'=>$fileId,
      'fileFullpath'=>addslashes($fileFullPath),
      'filePathName'=>$fileName
    );

  }

  function CheckTypeChange($Core){
    $fileId=$_POST['fileId'];
    $newType=$_POST['newType'];
    $folder=$_POST['shipFolder'];
    $sql=<<<SQL
      SELECT * FROM files WHERE fileId=?
SQL;
    $file=$Core->Prepared($sql,'i',array($fileId))->fetch_object();

    $fileName=$file->filePathName;
    $fileType=$file->fileType;
    $result=1;
    $msg="";
    $oldPath=CORE_DOC_ROOT."site-root/images/ships/$folder/$fileType/$fileName";
    $newPath=CORE_DOC_ROOT."site-root/images/ships/$folder/$newType/$fileName";
    if($fileType=='system'){
      $oldPath=CORE_DOC_ROOT."site-root/images/assets/$fileName";
    }
    if($newType=='system'){
      $newPath=CORE_DOC_ROOT."site-root/images/assets/$fileName";
    }
    if(file_exists($oldPath)){
      //It's a valid file
      if(file_exists($newPath)){
        $result=0;
        $msg="A file with that name already exists in the folder for this type. If you continue, the existing image in
        the destination folder (<b>/$newType/$fileName</b>) will be overwritten.";
        if($fileType==$newType){
          $result==1;
          $msg="";
        }
      }
    }else{
      $result=0;
      $msg="Source file not found. Contact development team.";
    }

    return array(
      'result'=>$result,
      'msg'=>$msg
    );
  }

  function FileCheck($Core){
    //Run this every time a file is checked, just to keep the 
    //temp directory somewhat clean...
    CleanTemp($Core);
    $file=$_FILES['file'];
    $fileName=$file['name'][0];
    $fileTmpName=$file['tmp_name'][0];
    $fileType=$_POST['fileType'];
    $folder=$_POST['shipFolder'];

    //Clean the filename...
    $fileName=strtolower($fileName);
    $fileName=preg_replace('/[^a-z0-9.-_]/','-',$fileName);
    $fileName=preg_replace('/\-\-+/','-',$fileName);
    $path=CORE_DOC_ROOT."site-root/images/ships/$folder/$fileType/$fileName";
    $tmpFile=str_replace('\\','/',$fileTmpName);
    $tmpFile=explode("/",$tmpFile);
    $tmpFile=$tmpFile[sizeof($tmpFile)-1];
    copy($fileTmpName, CORE_DOC_ROOT."temp/$tmpFile");
    
    $result=1;
    $conflict="";
    if(file_exists($path)){
      $result=0;
      $conflict=$fileName;
    }
    return array(
      'result'=>$result,
      'conflict'=>$conflict,
      'path'=>"/images/ships/$folder/$fileType/$fileName",
      'tmpFile'=>$tmpFile,
      'tmpName'=>$fileName
    );
  }

  function CleanTemp($Core){
    $tempDir=CORE_DOC_ROOT."temp";
    $t=scandir($tempDir);
    $files=array();
    $ct=time();
    foreach($t as $index=>$f){      
      if($f!="." && $f!=".."){
        $ts=filemtime($tempDir.'/'.$f);

        if((time()-$ts)>=86400){          
          $files[]=$f;          
        }
      }
    }
    foreach($files as $f){
      unlink($tempDir."/".$f);
    }
    return;
  }