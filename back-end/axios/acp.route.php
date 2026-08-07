<?php 
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');
  header('Content-Type: text/html; charset=utf-8');
  require CORE_DOC_ROOT."assets/mailfunctions/mail.php";

  function UnlockImmersions($Core){
    $shipId=intval($_POST['shipId']);
    $lockedItem="IMMERSION-".$shipId;
    $forced=false;
    if(isset($_POST['forced'])){
      $forced=intval($_POST['forced'])==1?true:false;
    }
    if($lockRes=$Core->query("SELECT * FROM sessionlocks WHERE lockedItem='$lockedItem'")->fetch_object()){
      if($lockRes->lockedById!=$Core->userId && !$forced){
        return array(
          'result'=>0,
          'lockedBy'=>$lockRes->lockedByName,
          'lockExpires'=>date('D M. j, Y \a\t g:ia',$lockRes->lockExpires)
        );
      }

      $Core->query("DELETE FROM sessionlocks WHERE lockId={$lockRes->lockId}");
      return array(
        'result'=>1
      );
    }        

    return array(
      'result'=>0,
      'msg'=>'No immersion locks found!'
    );
  }

  function LockImmersions($Core){
    $shipId=intval($_POST['shipId']);
    $lockedItem="IMMERSION-".$shipId;
    $myName=$Core->firstName." ".$Core->lastName;

    if($lockRes=$Core->query("SELECT * FROM sessionlocks WHERE lockedItem='$lockedItem'")->fetch_object()){
      
      if($lockRes->lockedById==$Core->userId){
        //Extending an hour
        $expTime=strtotime("+1 hour", time());
        $lockId=$lockRes->lockId;
        $Core->query("UPDATE sessionlocks SET lockExpires='$expTime' WHERE lockId=$lockId");
        return array(
          'result'=>1,
          'lockedBy'=>$myName,
          'lockExpires'=>date('D M. j, Y \a\t g:ia',$expTime),
          'extended'=>true
        );
      }
      return array(
        'result'=>0,
        'lockedBy'=>$lockRes->lockedByName,
        'lockExpires'=>date('D M. j, Y \a\t g:ia',$lockRes->lockExpires)
      );
    }
    
    $myId=$Core->userId;
    
    $expTime=strtotime("+1 hour",time());
    $sql=<<<SQL
      INSERT INTO sessionlocks (lockedItem, lockedById, lockedByName, lockExpires) 
      VALUES('$lockedItem',$Core->userId,'$myName','$expTime')
SQL;
    $Core->query($sql);
    return array(
      'result'=>1,
      'by'=>$myName,
      'lockExpires'=>date('D M. j, Y \a\t g:ia',$expTime),
      'extended'=>false
    );
    
  }

  function GuestSearchFull($Core){
    $term=$_POST['term'];
    $shipId=intval($_POST['shipId']);
    $term=strtolower($term);   
    $termLike="%$term%";
    $sql="SELECT firstName, lastName, emailAddress, userId FROM users WHERE firstName LIKE ? OR lastName LIKE ? OR emailAddress LIKE ?";
    $result=1;
    $data=array();
    if($searchRes=$Core->Prepared($sql,'sss',array($termLike,$termLike,$termLike))){            
      while($s=$searchRes->fetch_object()){
        $userId=$s->userId;

        if($pos=stripos((String) $s->lastName, (String) $term)!==false){                    
          $s->lastName="<span class='highlight-search'>{$s->lastName}</span>";
        }
        if($pos=stripos((String) $s->firstName, (String) $term)!==false){                    
          $s->firstName="<span class='highlight-search'>{$s->firstName}</span>";
        }
        if($pos=stripos((String) $s->emailAddress, (String) $term)!==false){                    
          $s->emailAddress="<span class='highlight-search'>{$s->emailAddress}</span>";
        }
        if($lu=$Core->query("SELECT listId FROM listusers WHERE userId=$userId AND shipId=$shipId")->fetch_object()){
          
          $s->listId=intval($lu->listId);
          $s->listName=$Core->query("SELECT listName FROM lists WHERE listId={$lu->listId}")->fetch_object()->listName;

          $data[]=$s;
        }
      }
    }
    return array(
      'result'=>$result,
      'searchRes'=>$data
    );
  }

  function LoadListGuests($Core){


    $post=json_decode(json_encode($_POST));
    $Core->LoadAdminData();
    $adminData=$Core->adminData;
    $lists=$adminData->lists;

    if(!$Core->signedIn || !isset($_SESSION)){
      return array('result'=>-999);
    }

    $targetList=(Object) array();

    foreach($lists as $listKey=>$listItem){
      if($listItem->listId==$post->listId){                
        foreach($listItem->listUsers as $luKey=>$lu){
          $lu->immersions=array(
            'reqData'=>array(),
            'reqStatus'=>0
          );    
          $lu->interview=array();
          if($ir=$Core->query("SELECT reqData, reqStatus FROM immersion_requests WHERE shipId={$listItem->shipId} AND userId={$lu->userId}")->fetch_object()){
            $ir->reqData=json_decode($ir->reqData);
            $ir->reqStatus=intval($ir->reqStatus);
            $lu->immersions=$ir;          
          }
          $lu->hasPhotog=0;
          if($phr=$Core->query("SELECT COUNT(refId) AS hasRequest FROM photography WHERE listId={$listItem->listId} AND userId={$lu->userId}")->fetch_object()->hasRequest){
            if(intval($phr)>0){
              $lu->hasPhotog=1;
            }
          }
          $sql="SELECT agendaType FROM agenda_items WHERE shipContext={$listItem->shipId} AND userId={$lu->userId}";
          $agRes=$Core->query($sql);
          $lu->agendaPhoto=0;
          $lu->agendaMedia=0;
          $lu->agendaInterview=0;
    
          $lu->ccRequest=$Core->query("SELECT * FROM content_creation WHERE userId={$lu->userId} AND listId={$listItem->listId}")->fetch_object()?true:false;
          $lu->intRequest=$Core->query("SELECT * FROM interview_requests WHERE userId={$lu->userId} AND listId={$listItem->listId}")->fetch_object()?true:false;        
          
          while($ag=$agRes->fetch_object()){
            switch(intval($ag->agendaType)){
              case 3: //Media
                $lu->agendaMedia++;
                break;
              case 4: //Photo
                $lu->agendaPhoto++;
                break;
              case 5: //Int
                $lu->agendaInterview++;
                break;
            }
          }

          if(isset($lu->user->lastName)){
            $lu->nameFormat=$lu->user->lastName.", ".$lu->user->firstName;
          }else{
            $lu->nameFormat=$lu->user->firstName;
          }

          
        }
        usort($listItem->listUsers, function($a,$b){
          if ($a->nameFormat == $b->nameFormat) {
            return 0;
          }
          return ($a->nameFormat < $b->nameFormat) ? -1 : 1;
        });
        $targetList=$listItem->listUsers;
        $_SESSION['currentListDrop']=$listItem->listId;
        break;
  
      }
    }    
    
    // if($Core->userId==1){
    //   $targetList=array();
    // }

    return array(
      'result'=>1,
      'listUsers'=>$targetList
    );
  }

  function ClearListFilter($Core){
    unset($_SESSION['lastList']);
  }
  
  function AddImmWalkIn($Core){
    $data=json_decode(json_encode($_POST));
    $data->emailAddress=strtolower(trim($data->emailAddress));
    $shipId=intval($data->shipId);
    $msg="";
    $result=1;
    $refId=0;
    $msg="Walk-in successfully added.";

    if($walkIn=$Core->Prepared("SELECT * FROM walkins_imm WHERE shipId=$shipId AND emailAddress=?",'s',array($data->emailAddress))->fetch_object()){
      if(intval($walkIn->refId>0)){
        $result=0;
        $msg="Walk-in already exists!";
      }
    }

    if($result==1){
      $sql="INSERT INTO walkins_imm (shipId, firstName, lastName, emailAddress) VALUES ($shipId, ?, ?, ?)";
      $Core->Prepared($sql,'sss',array($data->firstName, $data->lastName, $data->emailAddress));
      $refId=$Core->insertId;
    }
    
    return array(
      'result'=>$result,
      'msg'=>$msg,
      'refId'=>$refId
    );

  }
  
  function AddWalkIn($Core){
    $data=json_decode(json_encode($_POST));
    $data->emailAddress=strtolower(trim($data->emailAddress));
    $shipId=intval($data->shipId);
    $msg="";
    $result=1;
    $refId=0;
    $msg="Walk-in successfully added.";

    if($walkIn=$Core->Prepared("SELECT * FROM walkins WHERE shipId=$shipId AND emailAddress=?",'s',array($data->emailAddress))->fetch_object()){
      if(intval($walkIn->refId>0)){
        $result=0;
        $msg="Walk-in already exists!";
      }
    }

    if($result==1){
      $sql="INSERT INTO walkins (shipId, firstName, lastName, emailAddress) VALUES ($shipId, ?, ?, ?)";
      $Core->Prepared($sql,'sss',array($data->firstName, $data->lastName, $data->emailAddress));
      $refId=$Core->insertId;
    }
    
    return array(
      'result'=>$result,
      'msg'=>$msg,
      'refId'=>$refId
    );

  }

  function SetLastList($Core){
    $listId=intval($_POST['listId']);
    $_SESSION['lastList']=$listId;
    $_SESSION['currentListDrop']=$listId;
    $_SESSION['acpLastTab']=2;
    if(isset($_POST['returnData'])){
      if(intval($_POST['returnData'])==1){
        return array(
          'result'=>1
        );
      }
    }
    return;
  }

  function SetLastTab($Core){
    $tab=intval($_POST['tab']);
    $_SESSION['acpLastTab']=$tab;
    return;
  }

  function DeleteTemplate($Core){
    $templateId=intval($_POST['templateId']);
    $shipId=intval($_POST['shipId']);

    $sql="DELETE FROM templates WHERE templateId=$templateId AND shipId=$shipId";
    $Core->query($sql);
    return array(
      'result'=>1
    );
  }

  function DeleteAdminUser($Core){
    if($Core->acl->userLevel!='ADM'){
      return array(
        'result'=>0,
        'msg'=>'Permission denied.'
      );
    }

    $userId=intval($_POST['userId']);
    $Core->query("DELETE FROM users WHERE userId=$userId");

    return array(
      'result'=>1,
      'msg'=>'Administrative user has been successfully deleted.'
    );
  }

  function UpdateAdminUser($Core){

    $userId=intval($_POST['userId']);
    $userActive=intval($_POST['userActive']);
    $firstName=$_POST['firstName'];
    $lastName=$_POST['lastName'];
    $emailAddress=$_POST['emailAddress'];
    $acl=json_encode($_POST['acl']);
    $password="";
    if(isset($_POST['password'])&& $_POST['password']!=""){
      $password=base64_decode($_POST['password']);
      $password=password_hash($password,PASSWORD_DEFAULT);
    }
    
    $filter="ssss";
    $params=array(
      $firstName,
      $lastName,
      $emailAddress,
      $acl
    );
    if($password!=""){
      $params[]=$password;
      $filter.='s';
    }
      
    if($userId==0){

      if($user=$Core->Prepared("SELECT * FROM users WHERE emailAddress=?",'s',array($emailAddress))->fetch_object()){
        $acl=json_decode($acl);
        $userId=$user->userId;
        if($acl->userLevel!="USR"){
          //Upgrade
          $sql=<<<SQL
            UPDATE users SET
              firstName=?,
              lastName=?,
              emailAddress=?,
              acl=?,
              userActive=$userActive,
              hashedPw=?
            WHERE userId=$userId          
SQL;
        }else{
          return array(
            'result'=>0,
            'msg'=>'User account could not be upgraded.'
          );
        }
      }else{
        //Create
        $sql=<<<SQL
        INSERT INTO users 
          (firstName, lastName, emailAddress, acl, userActive, hashedPw)
        VALUES
          (?,?,?,?,$userActive,?)
SQL;
      }

    }else{
      $f="";
      if($password!=""){
        $f=",hashedPw=?";
      }
      $sql=<<<SQL
        UPDATE users SET
          firstName=?,
          lastName=?,
          emailAddress=?,
          acl=?,
          userActive=$userActive$f
        WHERE userId=$userId          
SQL;
    }
    $Core->Prepared($sql,$filter,$params);
    if($userId==0){
      $userId=$Core->insertId;
    }

    return array(
      'result'=>1,
      'userId'=>$userId
    );
  }

  function CheckEmail($Core){
    $userId=intval($_POST['userId']);
    $email=$_POST['email'];

    $sql="SELECT * FROM users WHERE emailAddress=?";
    if($userId>0){
      $sql.=" AND userId !=$userId";      
    }
    $result=1;
    if($user=$Core->Prepared($sql,'s',array($email))->fetch_object()){
      $acl=json_decode($user->acl);
      $result=0;
      if($acl->userLevel=='USR'){
        $result=2;
      }      
    }

    return array(
      'result'=>$result
    );
  }

  function UpdateCheckin($Core){
    $errs=array();
    $password=$_POST['password'];
    $name=$_POST['checkinAcctName'];

    if($password==""){
      if(strlen($password)<4){
        $errs[]="Password must be at least 4 characters long";
      }
    }
    if($name==""){
      $errs[]="User name cannot be blank";
    }else{
      $name=strtolower($name);
      if($Core->Prepared("SELECT COUNT(userId) AS usersFound FROM users WHERE LOWER(emailAddress)=?",'s',array($name))->fetch_object()->usersFound){
        $errs[]="That email address is already in use! Please pick a different name";
      }
    }

    if(sizeof($errs)>0){
      $lines="";
      foreach($errs as $err){
        $lines.="<li>$err</li>";
      }
      $msg="Check-In account could not be updated due to the following error".(sizeof($errs)==1?'':'s').
        ":<ul class='my-2'>$lines</ul>Please correct the error".(sizeof($errs)==1?'':'s')." above, and try again.";
      return array(
        'result'=>0,
        'msg'=>$msg
      );
    }

    $sql=<<<SQL
      UPDATE settings SET 
        settingValue=?
      WHERE settingName='checkinAcctName'
SQL;
    $Core->Prepared($sql,'s',array($name));

    $sql=<<<SQL
      UPDATE settings SET 
        settingValue=?
      WHERE settingName='checkinAcctPassword'
SQL;    
    $Core->Prepared($sql,'s',array($password));

    return array(
      'result'=>1
    );
  }


  function UpdateImmCheckin($Core){
    $errs=array();
    $password=$_POST['immPassword'];
    $name=$_POST['immAcctName'];

    if($password==""){
      if(strlen($password)<4){
        $errs[]="Password must be at least 4 characters long";
      }
    }
    if($name==""){
      $errs[]="User name cannot be blank";
    }else{
      $name=strtolower($name);
      if($Core->Prepared("SELECT COUNT(userId) AS usersFound FROM users WHERE LOWER(emailAddress)=?",'s',array($name))->fetch_object()->usersFound){
        $errs[]="That email address is already in use! Please pick a different name";
      }
    }

    if(sizeof($errs)>0){
      $lines="";
      foreach($errs as $err){
        $lines.="<li>$err</li>";
      }
      $msg="Immersion account could not be updated due to the following error".(sizeof($errs)==1?'':'s').
        ":<ul class='my-2'>$lines</ul>Please correct the error".(sizeof($errs)==1?'':'s')." above, and try again.";
      return array(
        'result'=>0,
        'msg'=>$msg
      );
    }

    $sql=<<<SQL
      UPDATE settings SET 
        settingValue=?
      WHERE settingName='immersionAcctName'
SQL;
    $Core->Prepared($sql,'s',array($name));

    $sql=<<<SQL
      UPDATE settings SET 
        settingValue=?
      WHERE settingName='immersionPassword'
SQL;    
    $Core->Prepared($sql,'s',array($password));

    return array(
      'result'=>1
    );
  }

  function SingleGuestInvite($Core){
    $listId=intval($_POST['listId']);
    $userId=intval($_POST['userId']);
    $templateIds=$_POST['templateIds'];
    $shipId=intval($_POST['shipId']);
    $cond="";
    if(sizeof($templateIds)>0){
      foreach($templateIds as $t){
        $cond.="templateId=".intval($t)." OR ";
      } 
      $cond=substr($cond,0,-4);
      $sql=<<<SQL
      SELECT templateType, templateDataHtml, templateDataText FROM templates WHERE $cond
SQL;

      $tRes=$Core->query($sql);
      while($t=$tRes->fetch_object()){
        $t->templateType=intval($t->templateType);
        $templates[]=$t;
      }

      $hHeader="";
      $hFooter="";
      $tHeader="";
      $tFooter="";
      foreach($templates as $t){
        $tHtml=base64_decode($t->templateDataHtml);
        $tText=base64_decode($t->templateDataText);
        switch($t->templateType){
          case 1:
            $hHeader=$tHtml;
            $tHeader=$tText;
            break;
          case 3:
            $hFooter=$tHtml;
            $tFooter=$tText;
            break;
          case 2:
          case 4:
            $html=$tHtml;
            $text=$tText;
            break;
        }
      }
      if(sizeof($templates)==3){
        $html=$hHeader.$html.$hFooter;
        $text=$tHeader.$text.$tFooter;
      }
    }

    $list=$Core->query("SELECT * FROM lists WHERE listId=$listId")->fetch_object();
    $list->allowRsvp=intval($list->allowRsvp);
    $list->subjectInvite=base64_decode($list->subjectInvite);
    if($list->allowRsvp==1){
      $list->user=$Core->Prepared("SELECT * FROM users WHERE userId=?",'i',array($userId))
        ->fetch_object();
      $list->listUser=$Core->Prepared("SELECT * FROM listusers WHERE userId=? AND listId=$listId",'i',array($userId))
        ->fetch_object();
      $list->sailingId=json_decode($list->sailingId);
      $list->sailing=array();
      foreach($list->sailingId as $sId){
        $list->sailing[]=$Core->query("SELECT * FROM sailings WHERE sailingId=$sId")
          ->fetch_object();
      }
      $html=$Core->MailVariables($html,$list);
      $text=$Core->MailVariables($text,$list);
      $subject=$Core->MailVariables($list->subjectInvite,$list);
      $emails=array($list->user->emailAddress);
      if($Core->userId==1){
        //echo $text;die();
      }
      sendEmail($subject,$text,$html,$emails);

      //Add to log, update RSVP status
      $sql=<<<SQL
        INSERT INTO mail_log
        (userId,listId,mailType,shipId, toName, toAddress, messageText) VALUES(
          $userId,$listId,1,$shipId,
          "{$list->user->lastName}, {$list->user->firstName}",
          "{$list->user->emailAddress}",
          "$text"
        )
SQL;
      $Core->query($sql);
    } 
    $sql=<<<SQL
      UPDATE rsvp
      SET rsvpStatus=1
      WHERE listId=$listId
      AND userId=$userId
      AND rsvpStatus=0
SQL;
    $Core->query($sql);

    return array(
      'result'=>1
    );
  }

  function MultiGuestInvite($Core){
    $listId=intval($_POST['listId']);    
    $userIds=$_POST['userIds'];
    $shipId=intval($_POST['shipId']);
    foreach($userIds as $id=>$val){
      $userIds[$id]=intval($val);
    }
    $templateIds=$_POST['templateIds'];
    $cond="";
    if(sizeof($templateIds)>0){
      foreach($templateIds as $t){
        $cond.="templateId=".intval($t)." OR ";
      } 
      $cond=substr($cond,0,-4);
      $sql=<<<SQL
      SELECT templateType, templateDataHtml, templateDataText FROM templates WHERE $cond
SQL;

      $tRes=$Core->query($sql);
      while($t=$tRes->fetch_object()){
        $t->templateType=intval($t->templateType);
        $templates[]=$t;
      }

      $hHeader="";
      $hFooter="";
      $tHeader="";
      $tFooter="";
      foreach($templates as $t){
        $tHtml=base64_decode($t->templateDataHtml);
        $tText=base64_decode($t->templateDataText);
        switch($t->templateType){
          case 1:
            $hHeader=$tHtml;
            $tHeader=$tText;
            break;
          case 3:
            $hFooter=$tHtml;
            $tFooter=$tText;
            break;
          case 2:
          case 4:
            $html=$tHtml;
            $text=$tText;
            break;
        }
      }
      if(sizeof($templates)==3){
        $html=$hHeader.$html.$hFooter;
        $text=$tHeader.$text.$tFooter;
      }
    }
    $list=$Core->query("SELECT * FROM lists WHERE listId=$listId")->fetch_object();
    $list->sailingId=json_decode($list->sailingId);
    $list->allowRsvp=intval($list->allowRsvp);
    $list->subjectInvite=base64_decode($list->subjectInvite);
    foreach($userIds as $userId){
      if($list->allowRsvp==1){
        $userId=intval($userId);
        $list->user=$Core->query("SELECT * FROM users WHERE userId=$userId")->fetch_object();
        $list->listUser=$Core->query("SELECT * FROM listusers WHERE userId=$userId AND listId=$listId")->fetch_object();
        
        $list->sailing=array();
        foreach($list->sailingId as $sId){
          $list->sailing[]=$Core->query("SELECT * FROM sailings WHERE sailingId=$sId")
            ->fetch_object();
        }
        $sendHtml=$Core->MailVariables($html,$list);
        $sendText=$Core->MailVariables($text,$list);
        $subject=$Core->MailVariables($list->subjectInvite,$list);
        $emails=array($list->user->emailAddress);
        sendEmail($subject,$sendText,$sendHtml,$emails);
      
        //Add to log, update RSVP status
        $sql=<<<SQL
          INSERT INTO mail_log
          (userId,listId,mailType,shipId, toName, toAddress, messageText) VALUES(
            $userId,
            $listId,
            1,
            $shipId,
            "{$list->user->lastName}, {$list->user->firstName}",
            "{$list->user->emailAddress}",
            ?
          );
SQL;            
        $Core->Prepared($sql,'s',[$sendHtml]);
      }
      $sql=<<<SQL
        UPDATE rsvp
        SET rsvpStatus=1
        WHERE listId=$listId
        AND userId=$userId
        AND rsvpStatus=0
SQL;
      $Core->query($sql); 
    }
    return array(
      'result'=>1
    );
  }

  function TemplateTestEmail($Core){

    $templateHeader=$_POST['templateHeader'];
    $testList=intval($_POST['testList']);
    $testUser=$_POST['testUser'];
    $testType=intval($_POST['testType']);
    $htmlOnly=false;

    if(isset($_POST['htmlOnly']) && intval($_POST['htmlOnly'])==1){
      $htmlOnly=true;
    }

    $list=$Core->query("SELECT * FROM lists WHERE listId=$testList")
      ->fetch_object();

    $subject="";
    $baseDecode=true;
    switch($testType){
      case 0: //Invite       
        $subject=$list->subjectInvite;        
        break;
      case 1: //Welcome
        $subject=$list->subjectWelcome;        
        break;
      case 2: //Access granted
        $subject=$list->subjectAccess;        
        break;
      case 3: //Default
        $subject="Template Test";
        $baseDecode=false;
        break;
      case 4: //Flight Details
        $shipId=intval($list->shipId);
        $baseDecode=false;
        $subject=$Core->
          query("SELECT fdSubject FROM ships WHERE shipId=$shipId")->
          fetch_object()->
          fdSubject;   
        break;     
          
    }

    if($subject==""){
      $subject="Template Test";
      $baseDecode=false;
    }
    if($baseDecode){
      $subject=base64_decode($subject);
    }

    $list->user=$Core->Prepared("SELECT * FROM users WHERE userId=?",'i',array($testUser))
      ->fetch_object();
    $list->listUser=$Core->Prepared("SELECT * FROM listusers WHERE userId=? AND shipId=$list->shipId",'i',array($testUser))
      ->fetch_object();

    $list->sailingId=json_decode($list->sailingId);
    $list->sailing=array();

    foreach($list->sailingId as $sId){
      $list->sailing[]=$Core->query("SELECT * FROM sailings WHERE sailingId=$sId")
        ->fetch_object();
    }
    $html="";
    $text="";
    $baseTemplate=$Core->Prepared("SELECT * FROM templates WHERE templateId=?",'i',array($templateHeader))
      ->fetch_object();
    
    if($baseTemplate->templateDataHtml!=""){
      $html=trim(base64_decode($baseTemplate->templateDataHtml));
    }
    if($baseTemplate->templateDataText!=""){
      $text=trim(base64_decode($baseTemplate->templateDataText));
    }
    
    if(intval($baseTemplate->templateType)==1){
      $templateBody=$_POST['templateBody'];
      $templateFooter=$_POST['templateFooter'];
      $htmlPart="";
      $textPart="";
      $htmlPart=$Core->Prepared("SELECT * FROM templates WHERE templateId=?",'i',array($templateBody))
        ->fetch_object()->templateDataHtml;
      if($htmlPart!=""){
        $html.=trim(base64_decode($htmlPart));
      }
      $htmlPart=$Core->Prepared("SELECT * FROM templates WHERE templateId=?",'i',array($templateFooter))
        ->fetch_object()->templateDataHtml;
      if($htmlPart!=""){
        $html.=trim(base64_decode($htmlPart));
      }
  
      $textPart=$Core->Prepared("SELECT * FROM templates WHERE templateId=?",'i',array($templateBody))
        ->fetch_object()->templateDataText;
      if($textPart!=""){
        $text.=trim(base64_decode($textPart));
      }
  
      $textPart=$Core->Prepared("SELECT * FROM templates WHERE templateId=?",'i',array($templateFooter))
        ->fetch_object()->templateDataText;
      if($textPart!=""){
        $text.=trim(base64_decode($textPart));
      }
    }

    $email=array(
      $_POST['testEmail']
    );

    $html=$Core->MailVariables($html,$list);
    $text=$Core->MailVariables($text,$list);
    $subject=$Core->MailVariables($subject,$list);

    $returnHtml="";
    if($htmlOnly){
      $returnHtml=$html;
    }else{
      sendEmail($subject,$text,$html,$email);
    }
    
    return array(
      'result'=>1,
      'returnHtml'=>$returnHtml
    );

  }


  function SaveTemplate($Core){
    $template=$_POST['template'];
    $shipId=intval($_POST['shipId']);
  //  echo $template['templateDataHtml'];die();
    
    // $template['templateDataHtml']=utf8_decode($template['templateDataHtml']);
    $filter='isiss';
    $templateId=0;
    $params=array(
      $shipId,
      $template['templateName'],
      $template['templateType'],
      base64_encode($template['templateDataHtml']),
      base64_encode($template['templateDataText'])
    );
    $templateId=0;
    if(isset($template['templateId'])){
      $templateId=intval($template['templateId']);
    }
    if($templateId>0){
      $templateId=$template['templateId'];
      $sql=<<<SQL
        UPDATE templates SET 
          shipId=?, 
          templateName=?, 
          templateType=?, 
          templateDataHtml=?, 
          templateDataText=?
        WHERE templateId=?
SQL;
      $filter.='i';
      $params[]=$templateId;
    }else{
      $sql=<<<SQL
        INSERT INTO templates 
          (shipId, templateName, templateType, templateDataHtml, templateDataText)
        VALUES
          (?,?,?,?,?)
SQL;
    }
    $res=$Core->Prepared($sql,$filter,$params);


    if($templateId==0){
      $templateId=$Core->insertId;
    }

    return array(
      'result'=>1,
      'templateId'=>$templateId
    );
  }


  function UpdateList($Core){
    $list=$_POST['list'];
    
    $listId=intval($list['listId']);
    unset($list['listId']);

    $params=array();
    $filter="";
    $sql="UPDATE lists SET ";
    foreach($list as $key=>$item){
      if(is_numeric($item)){
        $filter.='i';
      }else{
        $filter.='s';
      }
      $params[]=$item;
      $sql.="$key=?, ";
    }
    $sql=substr($sql,0,-2);
    $sql.=" WHERE listId=$listId";
    $Core->Prepared($sql,$filter,$params);
    
    // $list=$Core->query("SELECT * FROM lists WHERE listId=$listId")->fetch_object();
    // $list->listId=intval($list->listId);
    // $list->shipId=intval($list->shipId);
    return array(
      'result'=>1,
      // 'list'=>$list      
    );
  }


  function UsersByList($Core){
    $listId=intval($_POST['listId']);
    $sql=<<<SQL
      SELECT * FROM users AS u
      LEFT JOIN listusers AS lu 
      ON u.userId=lu.userId
      WHERE lu.listId=$listId AND lu.userId=u.userId
      ORDER BY u.lastName ASC
SQL;
    $uRes=$Core->query($sql);
    $users=array();
    while($u=$uRes->fetch_object()){
      $u->userId=intval($u->userId);
      $u->listId=intval($u->listId);
      $users[]=$u;
    }
    return array(
      'result'=>1,
      'users'=>$users
    );
  }

  function TestInvite($Core){
    $email=$Core->emailAddress;
    $list=$_POST['list'];
    $emailList=array($email);
    $html=$list['templateHeaderHtml'].$list['templateBodyHtml'].$list['templateFooterHtml'];
    $text=$list['templateHeaderText'].$list['templateBodyText'].$list['templateFooterText'];

    sendEmail(
      'Invitation Test',
      $text,
      $html,
      $emailList,
      null,
      true,
      false,
      null
    );

    return array(
      'result'=>1
    );
  }

  function ClearShipContext($Core){
    $_SESSION['admShipContext']=-1;
    $_SESSION['admSailingContext']=-1;
    return array(
      'result'=>1
    );
  }
  
  function ClearSailingContext($Core){
    $_SESSION['admSailingContext']=-1;
    return array(
      'result'=>1
    );
  }


  function SetSailingContext($Core){
    $sailing=$_POST['sailing'];
    $_SESSION['admSailingContext']=$sailing;
    return array(
      'result'=>1
    );
  }
  
  function SetShipContext($Core){
    $ship=$_POST['ship'];
    $ship=intval($ship);

    if($ship==-1){
      // $ship=0;
    }

    $_SESSION['admShipContext']=$ship;
    $_SESSION['shipContext']=-1;
    $_SESSION['sailingContext']=-1;
    $_SESSION['admSailingContext']=-1;
    $Core->admShipContext=$ship;
    
    return array(
      'result'=>1
    );
  }
  


  function FetchSubscriptions($Core){
    $perms=array(
      'signedIn'=>true,
      'userLevel'=>array('MGR')
    );
    $results=$Core->CheckPermissions($perms);
    if(!$results['result']){
      die(ErrorMessage());
    }
    $exported=intval($_POST['exported']);

    $cond=" WHERE exported=$exported";
    if($exported==2){
      $cond="";
    }

    $sql="SELECT * FROM subscriptions$cond";
    $subRes=$Core->query($sql);
    $subs=array();
    while($sub=$subRes->fetch_assoc()){
      $subs[]=$sub;
    }
    return array(
      'result'=>1,
      'subscriptions'=>$subs
    );
  }

  function RegionToFull($regionCode){
    switch($regionCode){
      case 'ap':
        $regionFull='Asia Pacific';
        break;
      case 'az':
        $regionFull='Australia and New Zealand';
        break;
      case 'br':
        $regionFull='Brazil';
        break;
      case 'ea':
        $regionFull='Europe, Middle East and Africa';
        break;
      case 'e2':
        $regionFull='France, Germany, Austria, Switzerland, Italy, Spain';
        break;
      case 'lc':
        $regionFull='Latin America and Caribbean';
        break;
      case 'mx':
        $regionFull='Mexico';
        break;
      case 'no':
        $regionFull='Nordics';
        break;
      case 'us':
        $regionFull='North America';
        break;
      case 'uk':
        $regionFull='United Kingdom and Ireland';
        break;
      case 'ot':
        $regionFull='Other';
        break;
    }
    return $regionFull;
  }

