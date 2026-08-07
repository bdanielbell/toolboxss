<?php 
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');
  function CheckForAdmin($Core){
    $email=$_POST['emailAddress'];
    $result=0;
    if($acl=json_decode($Core->Prepared("SELECT acl FROM users WHERE emailAddress=?",'s',array($email))->fetch_object()->acl)){
      if($acl->userLevel!='USR'){
        $result=1;
      }
    }
    return array(
      'result'=>$result
    );
  }

  function MediaLogin($Core){
    $email=$_POST['email'];
    $email=strtolower($email);
    $checkinName=$Core->GetSetting('checkinAcctName');
    $immName=$Core->GetSetting('immersionAcctName');
    
    if($checkinName==$email){
      $cpw=$_POST['cpw'];
      $checkinPassword=$Core->GetSetting('checkinAcctPassword');
      // if(password_verify($cpw, $checkinHash)){
      if($cpw==$checkinPassword){
        $_SESSION['checkinMode']=1;
        return array(
          'result'=>1
        );
      }else{
        return array(
          'result'=>0,
          'msg'=>'Invalid username/password'
        );
      }
    }
    if($immName==$email){
      $cpw=$_POST['cpw'];
      $immPassword=$Core->GetSetting('immersionPassword');
      // if(password_verify($cpw, $checkinHash)){
      if($cpw==$immPassword){
        $_SESSION['immCheckinMode']=1;
        return array(
          'result'=>1
        );
      }else{
        return array(
          'result'=>0,
          'msg'=>'Invalid username/password'
        );
      }
    }

    $sql=<<<SQL
      SELECT * FROM users WHERE emailAddress=? OR emailAlt=?
SQL;
    $user=$Core->Prepared($sql, 'ss', array($email, $email))->fetch_object();
    $acl=json_decode($user->acl);
    $validCt=0;
    $rsvpCt=0;
    $noAccess=0;
    if($user){      
      if($rsvpRes=$Core->query("SELECT rsvpStatus, listId, shipId FROM rsvp WHERE userId={$user->userId}")){                
        $canAccess=false;
        $needsRsvp=false;
        $lists=array();        
        while($rsvp=$rsvpRes->fetch_object()){
          $listId=$rsvp->listId;
          $hiddenClause=" AND hidden=0";
          
          if($acl->userLevel=="ADM"){
            $hiddenClause="";
          }
          if($ship=$Core->query("SELECT shipId, noAccess FROM ships WHERE shipId={$rsvp->shipId}$hiddenClause")->fetch_object()){
            $list=$Core->query("SELECT * FROM lists WHERE listId=$listId")->fetch_object();
            if($ship->noAccess==1){
              $noAccess++;
            }
            switch($rsvp->rsvpStatus){ 
              case 1:
                if($list->allowRsvp==1){
                  $validCt++;
                }
                break;
              case 2:
              case 3:
                $rsvpCt++;
                break;
              case 5:
                if($list->allowToolbox==1){                  
                  $validCt++;
                }else{
                  $rsvpCt++;
                }
                break;
            }
          }
        }
      }

        
      // RSVP Statuses for submitted/declined
      if($validCt==0 && $rsvpCt>0){
        return array(
          'result'=>0,
          'msg'=>'We have received your RSVP submission. A Royal Caribbean representative will be in touch. Thank you!'
        );
      }elseif($validCt==0 && $acl->userLevel!='ADM' ){
        return array(
          'result'=>0,
          'msg'=>'There is no user account associated with that email address.'
        );        
      }
      if($user->userActive==0){
        return array(
          'result'=>0,
          'msg'=>"That email address is not allowed to access the toolbox at this time."
        );
      }
      // if($validCt==0 ){
      //   return array(
      //     'result'=>0,
      //     'msg'=>"The Toolbox is no longer available for this sailing."
      //   );
      // }
      $Core->InitUser($user);
      $_SESSION['userId']=$user->userId;
      $_SESSION['mediaSignedIn']=1;
      $_SESSION['signedIn']=0;
      $_SESSION['userContext']=1;
      $_SESSION['shipContext']=0;
      if(isset($_POST['shipId'])){
        $_SESSION['shipContext']=$_POST['shipId']; 
      }
      return array(
        'result'=>1,
        'msg'=>"Test"
      );
    }

    return array(
      'result'=>0,
      'msg'=>"There is no valid account associated with that email address."
    );
  }

  function RevealLogin($Core){
    $pw=base64_decode($_POST['password']);
    $result=0;
    $locked=false;
    $lockTime=0;
    if(isset($_SESSION['revealLocked'])){
      if($_SESSION['revealLocked']){
        $cTime=time();
        $rTime=$_SESSION['revealLockTime'];
        if($cTime>$rTime){
          unset($_SESSION['revealLocked']);
          unset($_SESSION['revealLockTinme']);
          $_SESSION['revealFailCount']=0;
        }else{
          return array(
            'result'=>0,
            'locked'=>true,
            'lockTime'=>ceil($rTime-$cTime)
          );
        }
      }
    }
    if($pw== REVEAL_PASSWORD){
      $_SESSION['revealLoggedIn']=true;
      $_SESSION['reveralFailCount']=0;
      $result=1;
    }else{
      if(!isset($_SESSION['revealFailCount'])){
        $_SESSION['revealFailCount']=0;
      }
      $_SESSION['revealFailCount']++;
      if($_SESSION['revealFailCount']>5){
        $_SESSION['revealLocked']=true;
        $_SESSION['revealLockTime']=strtotime("+60 seconds");
        $lockTime=60;
        $locked=true;
      }
    }
    return array(
      'result'=>$result,
      'locked'=>$locked,
      'lockTime'=>$lockTime
    );
  }

  function IsLoggedIn($Core){
    $result=0;
    if(isset($_SESSION)){
      if($Core->signedIn){
        $result=1;
      }
    }
    
    return array(
      'result'=>$result
    );
  }

  function GetLoginStatus($Core){
    //This is not currently being used, but may be needed in the future.
    
    $loginAttempts=0;
    if(isset($_SESSION['failedLoginAttempts'])){
      $loginAttempts=intval($_SESSION['failedLoginAttempts']);
    }

    
    $currentTime=time();
    $passwordLockTime=$currentTime;

    if(isset($_SESSION['passwordLockTime'])){
      $passwordLockTime=intval($_SESSION['passwordLockTime']);
    }

    $diff=$passwordLockTime-$currentTime;
    if($diff<0){
      $diff=0;
    }

    $loginLocked=false;
    if($diff>0){
      $loginLocked=true;
    }

    return array(
      'result'=>1,
      'attempts'=>$loginAttempts,
      'lockTime'=>$diff,
      'loginLocked'=>$loginLocked
    );
  }

  function UserLogout($Core){
    // This will log the user out.
    $Core->signedIn=false;
    $Core->userId=null;
    
    if(session_status()==PHP_SESSION_NONE){
      session_start();
    }
    $_SESSION=array();
    if (ini_get("session.use_cookies")) {
      $params = session_get_cookie_params();
      setcookie(session_name(), '', time() - 42000,
          $params["path"], $params["domain"],
          $params["secure"], $params["httponly"]
      );
    }

    session_destroy();
    // session_reset();
    
    return array(
      'result'=>1
    );
  }

  function UserLogin($Core){

    // Check to see if there are too many faile attempts.  If so, they're going to hit a 30 second speed bump to prevent
    // abuse, brute force, etc.
    if(isset($_SESSION['passwordLockTime'])){
      $lockTime=$_SESSION['passwordLockTime'];
      if($lockTime>time()){
        $diff=$lockTime-time();
        return array(
          'result'=>CORE_LOGIN_FAIL_LOCKED,
          'timeRemaining'=>$diff
        );
      }
      unset($_SESSION['passwordLockTime']);
    }

    // See if there are already any failed attempts
    $attempts=0;
    if(isset($_SESSION['failedLoginAttempts'])){
      $attempts=$_SESSION['failedLoginAttempts'];
    }
    
    // Validate password
    $userName=$_POST['emailAddress'];
    $password=base64_decode($_POST['password']);

    $sql="SELECT * FROM users WHERE emailAddress=? OR emailAlt=?";
    $userRes=$Core->Prepared($sql,'ss',array($userName, $userName));
    $loginFail=false;
    
    if($userRes->num_rows==0){
      $loginFail=true;
    }
    
    if(!$loginFail){
      $user=$userRes->fetch_assoc();
      $pwHash=$user['hashedPw'];
      if(password_verify($password, $pwHash)){
        if($user['userActive']!=1){
          // User account disabled
          return array(
            'result'=>CORE_LOGIN_FAIL_ACCT_DISABLED
          );
        }

        // User successfully logged in!
        $Core->userId=$user['userId'];
        $Core->signedIn=true;
        $acl=$user['acl'];
        $acl=json_decode($acl,true);
        $Core->acl=$acl;
        $_SESSION['signedIn']=1;
        $_SESSION['mediaSignedIn']=1;
        $_SESSION['userId']=$Core->userId;
        if($Core->acl!='USR'){
          $_SESSION['admMode']=true;
        }
        
        $Core->LoadSessionUser($user);
        unset($_SESSION['failedLoginAttempts']);
        return array(
          'result'=>CORE_LOGIN_SUCCESS,
          'acl'=>$Core->acl
        );
      }
      $loginFail=true;
    }

    if($loginFail){
      $attempts++;
      if($attempts==3){
        $_SESSION['failedLoginAttempts']=0;
        $_SESSION['passwordLockTime']=strtotime('+30 Seconds', time());
        return array(
          'result'=>CORE_LOGIN_FAIL_LOCKED,
          'timeRemaining'=>30
        );
      }else{
        $_SESSION['failedLoginAttempts']=$attempts;
      }
      return array(
        'result'=>CORE_LOGIN_FAIL_INVALID_USER_PW,
        'attempts'=>$attempts
      );
    }
  }

  