<?php 

if (!function_exists('legacy_utf8')) {
  function legacy_utf8($value) {
    if ($value === null) {
      return '';
    }

    if (!is_string($value)) {
      return $value;
    }

    if (mb_check_encoding($value, 'UTF-8')) {
      return $value;
    }

    return mb_convert_encoding($value, 'UTF-8', 'ISO-8859-1');
  }
}

  function AdminSection($Core){
    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    
    $itemId=0;
    $action='';
    $url=$_GET['page'];
    $url=str_replace("cms/reassigns","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);

    $listId=0;
    if(isset($url[0])){
      $listId=intval($url[0]);
    }
    $ship=json_encode($adminData->ship);
    $allShips=json_encode($adminData->allShips);
    $sailings=json_encode($adminData->allSailings);
    $list=array();
    $reassigns=array();
    foreach($adminData->lists as $l){
      if($l->listId==$listId){
        $list=$l;
        $rRes=$Core->query("SELECT * FROM reassigns WHERE listId=$listId ORDER BY lastName ASC");
        while($r=$rRes->fetch_object()){
          $guestId=$r->userId;
          $r->refId=intval($r->refId);
          $r->firstName=legacy_utf8($r->firstName);
          $r->lastName=legacy_utf8($r->lastName);
          $r->media=legacy_utf8($r->media);
          $r->position=legacy_utf8($r->position);
          $r->officePhone=legacy_utf8($r->officePhone);
          $r->insta=legacy_utf8($r->insta);
          $r->twitter=legacy_utf8($r->twitter);
          $r->otherSocial=legacy_utf8($r->otherSocial);        
          $r->notes=legacy_utf8($r->notes);
          $r->adding=false;
          $r->rejecting=false;
          $r->processing=false;
          $r->msg="";
          $user=$Core->query("SELECT lastName, firstName, userId FROM users WHERE userId=$guestId")->fetch_object();
          $user->firstName=legacy_utf8($user->firstName);
          $user->lastName=legacy_utf8($user->lastName);

          $r->referrer=$user;
          $r->rejectOnly=false;
          $reassigns[]=$r;
        }
        break;
      }
    }

    $reassigns=json_encode($reassigns);
    $list=json_encode($list);
    $html=<<<HTML
      <div id='app' class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3>Guest Reassignments</h3>
        For list: <b>{{list.listName}}</b><br>
        <b-alert variant='warning' v-if='list.length==0' show>
          No valid list selected!
        </b-alert>

        <div class='mt-5' v-else>
          <b-alert show variant='info' v-if='reassigns.length==0'>
            There are no re-assignments for this list!
          </b-alert>
          <div
            v-else
            v-for='(r,rId) in reassigns'
            :key="'reassign-row-'+rId"
          >

            <b>{{r.lastName}}, {{r.firstName}}</b><br>
            Reassigned from {{r.referrer.lastName}}, {{r.referrer.firstName}}
            <b-row class='w-100 mt-3'>
              <b-col cols='2' class='text-right'>Email Address</b-col>
              <b-col cols='10'>{{r.emailAddress}}</b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='text-right'>Media</b-col>
              <b-col cols='10'>{{r.media}}</b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='text-right'>Position</b-col>
              <b-col cols='10'>{{r.position}}</b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='text-right'>Work Phone</b-col>
              <b-col cols='10'>{{r.officePhone}}</b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='text-right'>Instagram</b-col>
              <b-col cols='10'>{{r.insta}}</b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='text-right'>Twitter</b-col>
              <b-col cols='10'>{{r.twitter}}</b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='text-right'>Other Social</b-col>
              <b-col cols='10'>{{r.otherSocial}}</b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='text-right'>Notes</b-col>
              <b-col cols='10'>{{r.notes}}</b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2'></b-col>
              <b-col cols='10'>
                <b-button size='sm' :disabled='r.processing || r.rejectOnly' variant='success' @click='procReassign(rId, true)'>
                  <b-spinner small v-if='r.adding' class='mr-2'></b-spinner>
                  Add to List
                </b-button>
                <b-button size='sm' :disabled='r.processing' variant='danger' @click='procReassign(rId, false)'>
                  <b-spinner small v-if='r.rejecting' class='mr-2'></b-spinner>
                  Reject
                </b-button>
              </b-col>
            </b-row>
            <b-alert variant='warning' show v-if='r.msg.length>0'>
              {{r.msg}}
            </b-alert>
            <hr v-if='(rId+1) < reassigns.length'>

          </div>          
        </div>

      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            ship: $ship,
            sailings:$sailings,
            allShips:$allShips,
            action:'$action',
            list:$list,
            listId:$listId,
            reassigns:$reassigns,
            updating:false,
            msgText:'',          
            msgVariant:'',
          },
          methods:{
            procReassign(rId, approve){
              var r=this.reassigns[rId];
              r.processing=true;
              if(approve){
                r.adding=true;
              }else{
                r.rejecting=true;
              }
              axios.post('$router',{
                route:'guests',
                action:'ProcReassign',
                listId:this.listId,
                approve:approve?1:0,     
                shipId:this.ship.shipId,           
                sailingId:this.list.sailingId,
                inviteType:this.list.inviteType,
                reassign: r
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  var msg=r.firstName+' '+r.lastName
                  var variant='success';
                  if(approve){
                    msg+=' has been added to this list.';
                  }else{
                    variant='danger';
                    msg+=' has been rejected.';
                  }
                  this.\$bvToast.toast(`\${msg}`,{
                    title:approve?'Added':'Rejected',
                    autoHideDelay: 3000,
                    appendToast: true,
                    variant:variant
                  });
                  this.reassigns.splice(rId,1);
                }else{
                  r.msg=data.msg;
                  r.processing=false;
                  r.adding=false;
                  r.rejectOnly=true;
                }
              
              })
            }
          },
          mounted(){

          },
          watch:{
            
          },
          computed:{

          }
        });
      </script>
HTML;

    return $html;
  }