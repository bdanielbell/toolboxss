<?php 

  function MenuData($Core){
    $root=$Core->root;
    $router=$Core->router;

    $mediaSignedIn=$Core->mediaSignedIn?'true':'false';
    $signedIn=($Core->signedIn&&$Core->acl&&$Core->acl->userLevel!='USR')?'true':'false';

    $email="";
    if($signedIn){
      $contacts=$Core->guestData->list->notifications;
      if(is_array($contacts)){
        foreach($contacts as $contact){
          if($contact->primary){
            $email=$contact->email;
          }
        }
      }      
    }    

    $checkIn=false;
    if(isset($_SESSION['checkinMode']) && $_SESSION['checkinMode']==1){
      $checkIn=true;
    }
    $checkIn=json_encode($checkIn);
    return <<<JS
      menu:[
        {
          title:'Press Center',
          menuAction:function(){
            window.open('https://royalcaribbeangrouppresscenter.com/silversea','_blank');
          }
        },
        {
          title:'Contact Us',
          menuAction:function(){
            if('{$email}'.length>0){
              window.open('mailto:{$email}','_self');
            }else{
              window.open('https://royalcaribbeangrouppresscenter.com/silversea/contact','_blank');
            }
          }
        },
        {
          title:'Tech Support',
          menuAction:function(){
            window.open('mailto:rci@optionagroup.com','_blank');
          }
        },
        {
          title:'CMS',
          visible: $signedIn,
          menuAction:function(){
            window.open('$root/cms','_self');
          }
        },
        {
          title:'Sign Out',
          visible: ($signedIn || $mediaSignedIn || $checkIn),
          menuAction:function(){
            axios.post('$router',{
              route:'login',
              action:'UserLogout'
            }).then(response=>{
              var data=response.data;
              if(data.result==1){
                window.location.href='$root';
              }
            })
          }
        }
      ]
JS;
  }