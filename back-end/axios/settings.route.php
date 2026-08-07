<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');
  require CORE_DOC_ROOT."assets/mailfunctions/mail.php";
  require CORE_DOC_ROOT."assets/mailfunctions/responses/membership.php";
  error_reporting(E_ERROR | E_PARSE);

  function DeleteMembershipNotification($Core){
    $perms=array(
      'signedIn'=>true,
      'userLevel'=>array('MGR'),
      'permissions'=>array(
        'editMembershipNotifications'=>true
      )
    );
    $results=$Core->CheckPermissions($perms);
    if(!$results['result']){
      return array(
        'result'=>0,
        'msg'=>'Access Denied'
      );
    }
    $recordId=$_POST['recordId'];
    $sql="DELETE FROM membership_notifications WHERE recordId=?";
    $Core->Prepared($sql,'i',array($recordId));
    return array(
      'result'=>1
    );
  }

  function UpdateNotificationList($Core){
        
    $perms=array(
      'signedIn'=>true,
      'userLevel'=>array('MGR'),
      'permissions'=>array(
        'editMembershipNotifications'=>true
      )
    );
    $results=$Core->CheckPermissions($perms);
    if(!$results['result']){
      return array(
        'result'=>0,
        'msg'=>'Access Denied'
      );
    }

    $editData=$_POST['editData'];
    $tempData=$_POST['tempData'];
    $createMode=$_POST['createMode'];
    if($createMode==0){
      $sql="UPDATE membership_notifications SET emailAddress=?, regions=?, approveLink=? WHERE emailAddress=?";      
      $Core->Prepared($sql,'ssis',array(
        $tempData['emailAddress'],
        json_encode($tempData['regions']),
        $tempData['approveLink'],
        $editData
      ));
    }else{
      $sql="INSERT INTO membership_notifications (emailAddress, regions, approveLink) VALUES (?, ?, ?)";      
      $Core->Prepared($sql,'ssi',array(
        $tempData['emailAddress'],
        json_encode($tempData['regions']),
        $tempData['approveLink'],
      ));
    }

   
    // $list=$_POST['emailList'];

    // foreach($list as $index=>$item){
    //   if(!isset($item['regions'])){
    //     $list[$index]['regions']=array();
    //   }
    //   if($item['regions']==""){
    //     $list[$index]['regions']=array();
    //   }
    // }

    // $list=json_encode($list);
    // $sql="UPDATE settings SET settingValue=? WHERE settingName='membershipNotifications'";
    // $Core->Prepared($sql,'s',array($list));
    return array(
      'result'=>1
    );

  }

  function FetchMembershipNotifications($Core){
    // $perms=array(
    //   'signedIn'=>true,
    //   'userLevel'=>array('MGR'),
    //   'permissions'=>array(
    //     'editMembershipNotifications'=>true
    //   )
    // );
    // $results=$Core->CheckPermissions($perms);
    // if(!$results['result']){
    //   return array(
    //     'result'=>0,
    //     'msg'=>'Access Denied'
    //   );
    // }
    $perms=array(
      'signedIn'=>true,
      'userLevel'=>array('MGR')
    );
    $results=$Core->CheckPermissions($perms);
    if(!$results['result']){
      die(ErrorMessage());
    }
   
    $sql="SELECT * FROM settings WHERE settingName='membershipNotifications'";
    $listRes=$Core->query($sql);
    $list=$listRes->fetch_assoc();
    $list=$list['settingValue'];
    $list=json_decode($list,true);
    foreach($list as $index=>$item){
      if($item==""){
        $list[$index]=array();
      }
    }

    $sql="SELECT * FROM membership_notifications";
    $listRes=$Core->query($sql);
    $list=array();
    while($l=$listRes->fetch_object()){
      $list[]=array(
        'recordId'=>intval($l->recordId),
        'emailAddress'=>$l->emailAddress,
        'regions'=>json_decode($l->regions),
        'approveLink'=>intval($l->approveLink)
      );
    }

    return array(
      'result'=>1,
      'emailList'=>$list
    );

  }