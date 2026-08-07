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

  function ModuleContent($Core, $urlParts=array()){
    $root=$Core->root;
    $router=$Core->router;
    $root=$Core->root;
    $router=$Core->router;
    $guestData=$Core->guestData;

    $ship=json_encode($guestData->ship);

    $listData=$guestData->list;
    $listData=json_encode($guestData->list);
    $ld=json_decode($listData);    
    foreach($ld->modules as $mod){
      if($mod->name=="photography"){        
        if(!$mod->active){
          header("Location: /dashboard");
          die();
        }
      }
    }
	$listData=json_encode($ld);

    $locked=false;
    $details="";
    $listId=$guestData->list->listId;
    $userId=$Core->userId;

    if($pr=$Core->query("SELECT * FROM photography WHERE listId=$listId AND userId=$userId")->fetch_object()){
      if($pr->refId>0){
        $locked=true;
        $details=legacy_utf8($pr->details);
        $details=json_encode($details);
        $details=trim($details,'"');
      }
    }
    // $details=addslashes($details);
    $locked=json_encode($locked);
    $html=<<<HTML
    <div id='app' v-cloak class='p-5 short-container'>

      <b-button variant='primary' class='my-3' @click='backToDash()'><b-icon icon='arrow-left-circle-fill' class='mr-2'></b-icon> Back to Home</b-button>
      <div class='w-100 mt-4'>
        <div class='mx-auto content-container'>
          <h2>Photography Requests</h2>          
          <b-alert variant='warning' v-if='locked' show class='my-2'>
            You have already submitted a request. If you would like to change your request, please use the <a href='$root/modules/requests'>Requests & Changes</a> form.
          </b-alert>
          <template v-if='!success'>
            <div class='my-2' v-html='listData.photographyHeader'></div>
            <div v-html="ship.photographyHeader"></div>
            <b-form-textarea :disabled='locked' v-model='details' rows='8' class='my-2'></b-form-textarea>
            <b-alert class='my-2' :variant='msgVariant' show v-if='msgShow' v-html='msgData'></b-alert>
            <b-button v-if='!locked' variant='primary' @click='sendRequest'>Submit Request</b-button>
          </template>
          <template v-else>
            <b-alert variant='success' show v-if='success' class='my-2 p-4'>
              Thank you for your submitting your request. We will review this request and be in contact with you shortly.
            </b-alert>
          </template>
        </div>
      </div>
    </div>
    <script>
      new Vue({
        el:'#app',
        data:{
          listData: $listData,
          details:'$details',
          proc:false,
          ship: $ship,
          success:false,
          locked:$locked,
          msgData:'',
          msgVariant:'',
          msgShow:false
        },
        mounted(){

        },
        watch:{

        },
        methods:{
          sendRequest(){
            this.msgData="";
            this.msgVariant="";
            this.msgShow=false;
            if(this.details.length==0){
              this.msgData="Please provide details of your request and try again.";
              this.msgVariant='danger';
              this.msgShow=true;
              return;
            }
            axios.post('$router',{
              action:'PhotographyRequest',
              route:'dashboard',
              details:this.details,
              list:this.listData
            }).then(response=>{
              var data=response.data;
              if(data.result==1){
                this.success=true;
              }
            })
          },
          changeShip(){
              axios.post('$router',{
                action:'ChangeShip',
                route:'users'
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  window.open('$root','_self');
                }
              })
            },
            backToDash(){
              window.open('$root/dashboard','_self');
            }
        },
        computed:{

        }
      });
    </script>
HTML;
  return $html;

  }