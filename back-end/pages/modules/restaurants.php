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
    $multiSail=json_encode($guestData->multiSail);
    $listData=json_encode($guestData->list);

    $ld=json_decode($listData);    
    foreach($ld->modules as $mod){
      if($mod->name=="interview"){        
        if(!$mod->active){
          header("Location: /dashboard");
          die();
        }
      }
    }
    // $irData=json_encode($guestData->list->irData);
    $selected=array();
    $irData=$guestData->ship->irData;
    foreach($irData as $key=>$value){
      $selected[]=$value->title;
    }
    $irData=json_encode($irData);
    
    $redir=$guestData->ship->moduleRedirect;
    $redir=json_decode($redir ?? "{}");
    if(!isset($redir->interview)){
      header("Location: /dashboard");
      die();
    }
    
    
    
    $ship=json_encode($guestData->ship);
  

    // $guestData=json_encode($guestData);
    $listId=$guestData->list->listId;
    $userId=$Core->userId;
    
    
    $locked=false;
    $angle="";
    if($ir=$Core->query("SELECT * FROM interview_requests WHERE listId=$listId AND userId=$userId")->fetch_object()){
      if($ir->refId>0){
        $locked=true;
        $selected=json_decode($ir->irSelected);
        $angle=legacy_utf8($ir->irAngle);
        // $angle=str_replace('"','\"',$angle);
        // $angle=str_replace("'","\'",$angle);
        // $angle='"'.$angle.'"';
        
        // echo $angle;die();
      }
    }
    $angle=json_encode($angle);
    $cutoff=$guestData->ship->irCutoffDate;
    $cutoff=strtotime($cutoff);

    $isCutoff=false;
    if(time()>$cutoff){
      $isCutoff=true;
    }
    $isCutoff=json_encode($isCutoff);
    $selected=json_encode($selected);
    $locked=json_encode($locked);
    $html=<<<HTML
    <div id='app' v-cloak class='p-5 short-container'>
      <b-button variant='primary' class='my-3' @click='backToDash()'><b-icon icon='arrow-left-circle-fill' class='mr-2'></b-icon> Back to Home</b-button>
      <div class='w-100 mt-4'>
        <div class='mx-auto content-container'>
          <h2>Dining Selections</h2>
          <b-alert variant='warning' show class='my-3' v-if="isCutoff">
            Restaurant choices are now closed.  If you need to make changes, please use our <a class='blue-link' href='$root/modules/requests' target='_self'>Request Changes</a> form
          </b-alert>
          <b-alert variant='warning' v-if='locked' show class='my-2'>
            You have already submitted a request. If you would like to change your request, please use the <a href='$root/modules/requests'>Requests & Changes</a> form.
          </b-alert>
          <template v-if='!success'>
            {$guestData->ship->irHeader}
            <p class='my-3'>
              <h4> Restaurant Rankings<i> <b>*Required*</b></i></h4>
              <p>
                For each evening, please rank your restaurant selections in order from 1 to 3 (where 1 is the most preferred), in the space provided below. 
              </p>
              <b-form-textarea :disabled='locked || isCutoff' v-model='irAngle' rows='8'></b-form-textarea>
            </p>
            <p v-if='ship.irTopicLimit>0'>
              You may choose <u><b>up to {{ship.irTopicLimit}} restaurants{{ship.irTopicLimit==1?'':'s'}}</b></u>:
            </pre>
            <p v-else>
              Please refer to the restaurant options below:        
            </p>
            <!-- <div class='my-2'
              v-for='(ir, irId) in irData'
              :key="'int-data-id-'+irId"
            >
              <b-form-checkbox 
                :value='ir.title' 
                v-model='irSelected'
                :disabled='isCutoff || locked || (ship.irTopicLimit!=0 && irSelected.length==ship.irTopicLimit && !irSelected.includes(ir.title))'
              >
                <h4 class='pt-1'>{{ir.title}}</h4>
              </b-form-checkbox>
              <span v-html='ir.text'></span>
            </div> -->
              <ul class="my-2">
                <li                                    
                  v-for='(ir, irId) in irData'
                  :key="'int-data-id-'+irId"                    
                >
                  <h4 class='pt-1'>{{ir.title}}</h4>
                  <span v-html='ir.text'></span>  
                </li>
              </ul>
                        
            <hr>
            <p class='my-2' v-if='ship.irProdSupport' v-html='ship.irProdText'></p>
            <p class='my-2' v-else v-html='ship.irNoProdText'></p>
            <b-alert class='my-3' variant='danger' show v-model='msgShow' v-html='msgData'></b-alert>
            <b-button v-if='!locked' variant='primary' @click='submitRequest' :disabled='proc || isCutoff'>
              <b-spinner small v-if='proc' class='mr-2'></b-spinner>
              Submit Request
            </b-button>
          </template>
          <b-alert v-else variant='success' show class='my-2 p-4'>
            Thank you for your submitting your request. We will review this request and be in contact with you shortly.
          </b-alert>
        </div>
      </div>
    </div>
    <script>
      new Vue({
        el:'#app',
        data:{
          multiSail: $multiSail,
          listData:$listData,
          irData:$irData,
          irAngle:$angle,
          proc:false,
          success:false,
          irSelected:$selected,
          locked:$locked,
          msgShow:false,
          msgData:'',
          ship:$ship,
          isCutoff:$isCutoff
        },
        mounted(){

        },
        watch:{

        },
        methods:{
          submitRequest(){
            this.msgShow=false;
            this.msgData="";
            var errs=[];
            if(this.irAngle.length==0){
              errs.push('Story angle(s) and interview questions is required.');
            }
            if(this.irSelected.length==0){
              errs.push('At least one topic must be selected.');
            }

            if(errs.length>0){
              var msg="Your request could not be submitted due to the following problem"+
                (errs.length==1?'':'s')+":<ul class='my-2'>";
              for(var a=0;a<errs.length;a++){
                msg+="<li>"+errs[a]+"</li>";
              }
              msg+="</ul>Please correct the above problem"+(errs.length==1?'':'s')+" and try again.";
              this.msgData=msg;
              this.msgShow=true;
              return;
            }
            this.proc=true;
            axios.post('$router',{
              action:'InterviewRequest',
              route:'dashboard',
              irAngle: this.irAngle,
              irSelected:this.irSelected,
              list:this.listData
            }).then(response=>{
              var data=response.data;
              if(data.result==1){
                this.success=true;
                this.irSelected=[];
                this.irAngle="";
              }
              this.proc=false;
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