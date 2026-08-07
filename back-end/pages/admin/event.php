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

    $url=$_GET['page'];
    $url=str_replace("cms/event","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);
    $action="";
    $eventId=0;

    if(isset($url[0])){
      $action=$url[0];
    }
    if(isset($url[1])){
      if($action!=""){
        $eventId=intval($url[1]);  
      }      
    }

    $ship=json_encode($adminData->ship);
    $event=(Object) array(
      'sailingId'=>0,
      'shipId'=>$adminData->ship->shipId,
      'sailingDateStart'=>'',
      'sailingDateEnd'=>'',
      'sailingLocation'=>'',
      'faqHtml'=>''
    );
    if($eventId>0){
      foreach($adminData->allSailings as $key=>$item){
        if($item->sailingId==$eventId){
          $event=$item;
          break;
        }
      }  
    }

    $sail=$Core->query("SELECT * FROM sailings WHERE sailingId=$eventId")->fetch_object();

    $files=array();
    $sql=<<<SQL
    SELECT * FROM files WHERE shipId={$adminData->ship->shipId}
SQL;
    $fileRes=$Core->query($sql);
    while($file=$fileRes->fetch_object()){
      $file->fileId=intval($file->fileId);      
      $files[$file->fileId]=$file;
    }


    $files=json_encode($files);
    $event=json_encode($event);
    $sql=<<<SQL
    SELECT * FROM ships WHERE shipId={$adminData->ship->shipId};
SQL;      
    $ship=$Core->query($sql)->fetch_object();
    $ship->shipId=intval($ship->shipId);      
    $ship->faqEnabled=intval($ship->faqEnabled);
    $ship->faqHtml=strlen($ship->faqHtml)==0?'':legacy_utf8(base64_decode($ship->faqHtml));
    
    $ship=json_encode($ship);
    $html=<<<HTML
      <div id='app' class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3>{{(event.sailingId==0?'Create a New':'Edit')}} Sailing</h3>
        <b-tabs class='admin-tabs'>
          <b-tab title='Sailing Data'>

            <b-row class='w-100 my-3'>
              <b-col cols='2' class='left-col'>Sailing Location</b-col>
              <b-col cols='4'>
                <b-form-input v-model='event.sailingLocation'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-3'>
              <b-col cols='2' class='left-col'>Start Date</b-col>
              <b-col cols='3'>
                <b-form-datepicker v-model='event.sailingDateStart'></b-form-datepicker>
              </b-col>
            </b-row>
            <b-row class='w-100 my-3'>
              <b-col cols='2' class='left-col'>End Date</b-col>
              <b-col cols='3'>
                <b-form-datepicker v-model='event.sailingDateEnd'></b-form-datepicker>
              </b-col>
            </b-row>
            <template v-if='ship.faqEnabled'>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>FAQ PDF</b-col>
                <b-col cols='3'>
                  <b-form-select v-model='event.faqPdf'>
                    <b-form-select-option :value='0'>[No file assigned]</b-form-select-option>
                    <b-form-select-option
                      v-for='(fileIcon,fiId) in files'
                      :key="'ship-header-bg-id-'+fiId"
                      :value='fileIcon.fileId'
                      v-if="fileIcon.fileType=='pdf'"
                    >
                      {{fileIcon.fileTitle}}
                    </b-form-select-option>
                  </b-form-select>
                </b-col>
              </b-row>
            
              <b-row class='w-100 my-3'>
                <b-col cols='2' class='left-col'>FAQ HTML</b-col>
                <b-col cols='10'>
                  <b-row class='mb-2'>
                    <b-col cols='3'>
                      <b-form-select v-model='variable' @change="insertVariable('ship','faqHtml')">
                        <b-form-select-option value=''>Ship Variables</b-form-select-option>
                        <b-form-select-option
                          v-for='(variable,vId) in variables.ship'
                          :key="'variable-ship-'+vId"
                          :value='variable.v'
                        >
                          {{variable.label}}
                        </b-form-select-option>
                      </b-form-select>
                    </b-col>
                    <b-col cols='3'>
                      <b-form-select v-model='variable' @change="insertVariable('sailing','faqHtml')">
                        <b-form-select-option value=''>Sailing Variables</b-form-select-option>
                        <b-form-select-option
                          v-for='(variable,vId) in variables.sailing'
                          :key="'variable-ship-'+vId"
                          :value='variable.v'
                        >
                          {{variable.label}}
                        </b-form-select-option>
                      </b-form-select>
                    </b-col>
                    <b-col cols='3'>
                      <b-form-select v-model='variable' @change="insertVariable('guest','faqHtml')">
                        <b-form-select-option value=''>Guest Variables</b-form-select-option>
                        <b-form-select-option
                          v-for='(variable,vId) in variables.guest'
                          :key="'variable-ship-'+vId"
                          :value='variable.v'
                        >
                          {{variable.label}}
                        </b-form-select-option>
                      </b-form-select>
                    </b-col>
                    <b-col cols='3'>
                      <b-form-select v-model='variable' @change="insertVariable('system','faqHtml')">
                        <b-form-select-option value=''>Other Variables</b-form-select-option>
                        <b-form-select-option
                          v-for='(variable,vId) in variables.system'
                          :key="'variable-ship-'+vId"
                          :value='variable.v'
                        >
                          {{variable.label}}
                        </b-form-select-option>
                        <b-form-select-option
                          disabled                                     
                          value=''
                          v-if='mailVarsCount>0' 
                        >
                          --- Custom Email Images ---
                        </b-form-select-option>                                  
                        <b-form-select-option
                          v-for='(ef,efId) in files'
                          v-if="ef.fileType=='email'"
                          :key="'variable-h-file-'+efId"
                          :value="'%emailFile_'+ef.fileId+'%'"
                        >
                          {{ef.fileTitle}} (Full URL)
                        </b-form-select-option>                                  
                      </b-form-select>
                    </b-col>
                  </b-row>
                  <b-form-textarea id='faqHtml' rows='8' max-rows='15' v-model='event.faqHtml'></b-form-textarea>
                  <b-button class='mt-2' variant='primary' :disabled='event.faqHtml.length>0' @click='importFaq'>Import Ship Default FAQ HTML</b-button>
                </b-col>
              </b-row>
            </template>
          </b-tab>

        </b-tabs>
        <b-row class='w-100 my-3'>
          <b-col cols='12'>
            <b-alert :variant='msgVariant' show v-if='msgText.length>0' class='mb-3' v-html='msgText'></b-alert>
            <b-alert variant='danger' show v-if='deleteConfirm' class='mb-3'>
              <div class='mb-3'>
                <b>WARNING:</b>
                  You are about to delete a sailing.  This is a permanent, irreversible action that will have a dramatic effect on the data inside this toolbox, 
                  including:
                  <ul class='my-2'>
                    <li>All lists associated with this sailing will also be removed</li>
                    <li>All immersion sessions, agendas, requests, etc. associated with any list under this sailing will be removed</li>
                    <li>Guest accounts will <b>not</b> be removed, but if a guest is only invited to this sailing, they will lose access to the toolbox</li>
                  </ul>
                  Are you <b><u><i>absolutely certain</i></u></b> that you want to continue with this action?
                  <b-row class='w-100 my-2 p-2' v-if='!deleteSafe'>
                    <b-col cols='2' class='left-col'>Your Password:</b-col>
                    <b-col cols='4'>
                      <b-form-input type='password' v-model='password'></b-form-input>
                    </b-col>
                    <b-col cols='2'>
                      <b-button class='micro-button mt-1' variant='danger' @click='confirmPassword'>Confirm Password</b-button>
                    </b-col>
                    <b-col cols='4'>
                      <b-alert v-if='passwordFailed' variant='warning' show>Incorrect password!</b-alert>
                    </b-col>
                  </b-row>
                  <b-alert variant='light' class='my-2' show v-else>
                      <b-icon icon='check-circle-fill' scale='2' class='mr-2' variant='primary'></b-icon> Password confirmed! You may delete this sailing by clicking
                    the "Confirm Delete Sailing" button below:
                  </b-alert>
                  <div class='my-3'>
                    <b-button variant='success' size='sm' @click='deleteConfirm=false'>Do not delete this sailing</b-button>
                    <b-button variant='danger' size='sm' @click='deleteEvent' v-if='deleteSafe'>
                      <b-icon icon='exclamation-triangle-fill' class='mr-2'></b-icon> Confirm Delete Sailing
                    </b-button>
                  </div>
              </div>              
            </b-alert>
            <b-button size='sm' variant='primary' :disabled='updating' @click='updateEvent()'>
              <b-spinner small v-if='updating' class='mr-2'></b-spinner>
              {{(event.sailingId==0?'Create':'Update')}} Sailing
            </b-button>
            <b-button size='sm' variant='danger' v-if='event.sailingId>0' :disabled='deleting' @click='deleteConfirm=true'>
              <b-spinner small class='mr-3' v-if='deleting'></b-spinner>
              Delete Sailing
            </b-button>
          </b-col>
        </b-row>
      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            ship: $ship,
            files:$files,
            event: $event,
            updating:false,
            msgText:'',
            msgVariant:'',
            deleteConfirm:false,
            deleteSafe:false,
            deleting:false,
            deleted:false,
            password:'',
            irDataSelected:-1,
            passwordFailed:false,
            overwrite:{
              irHeader:false,
              irCutoffDate:false,
              irProdSupport:false,
              irProdText:false,
              irNoProdText:false,
              irData:false,
              photographyHeader:false,
              contentCreationHeader:false
            },
            varSelected:'',
            variable:'',
            varField:'',
            variables:{
              ship:[
                {v:'%shipName%',label:'Ship Name'},
                {v:'%shipNameTag%',label:'Ship Name (Twitter tag)'},
                {v:'%irCutoffLong%',label:'Int. Req. Cutoff Date Long (August 23, 2022)'},
                {v:'%irCutoffShort%',label:'Int. Req. Cutoff Date Short (Aug. 23, 2022)'},
                {v:'%irCutoffWw%',label:'Int. Req. Cutoff Date Day Long (Tuesday)'},
                {v:'%irCutoffW%',label:'Int. Req. Cutoff Date Day Abbr. (Tue)'},
                {v:'%irCutoffMm%',label:'Int. Req. Cutoff Date Mon (Aug)'},
                {v:'%irCutoffMmm%',label:'Int. Req. Cutoff Date Month (August)'},
                {v:'%irCutoffm%',label:'Int. Req. Cutoff Date M (1-12)'},
                {v:'%irCutoffM%',label:'Int. Req. Cutoff Date 0M (01-12)'},
                {v:'%irCutoffd%',label:'Int. Req. Cutoff Date Date D (1-31)'},
                {v:'%irCutoffD%',label:'Int. Req. Cutoff Date Date 0D (01-31)'},
                {v:'%irCutoffYY%',label:'Int. Req. Cutoff Date Year YY'},
                {v:'%irCutoffYYYY%',label:'Int. Req. Cutoff Date Year YYYY'}
              ],
              system:[
                {v:'%root%',label:'Toolbox Base URL'},
                {v:'%unsubLink[unsubscribe here]%',label:'Unsubscribe Link'}
              ],
              sailing:[
                {v:'%sailingLocation%',label:'Sailing location'},
                {v:'%days%',label:'# of days in sailing (4)'},
                {v:'%daysww%',label:'# of days in sailing lowercase (four)'},
                {v:'%daysWw%',label:'# of days in sailing upper first (Four)'},
                {v:'%daysWW%',label:'# of days in sailing caps (FOUR)'},
                {v:'%startMmm%',label:'Sailing Start Month Long (August)'},
                {v:'%startMm%',label:'Sailing Start Month Short (Aug)'},
                {v:'%endMmm%',label:'Sailing End Month Long (August)'},
                {v:'%endMm%',label:'Sailing End Month Short (Aug)'},
                {v:'%startM%',label:'Sailing Start Month w/leading zero (01-12)'},
                {v:'%startm%',label:'Sailing Start Month (1-12)'},
                {v:'%endM%',label:'Sailing End Month w/leading zero (01-12)'},
                {v:'%endm%',label:'Sailing End Month (1-12)'},
                {v:'%startD%',label:'Sailing Start Date w/leading zero (01-31)'},
                {v:'%startd%',label:'Sailing Start Date (1-31)'},
                {v:'%endD%',label:'Sailing End Date w/leading zero (01-31)'},
                {v:'%endd%',label:'Sailing End Date (1-31)'},
                {v:'%startYYYY%',label:'Sailing Start Year 4 Digits'},
                {v:'%startYY%',label:'Sailing Start Year 2 Digits'},
                {v:'%endYYYY%',label:'Sailing End Year 4 Digits'},
                {v:'%endYY%',label:'Sailing End Year 2 Digits'},
                {v:'%startW%',label:'Sailing Start Day Long (Friday)'},
                {v:'%startw%',label:'Sailing Start Day Short (Fri)'},
                {v:'%endW%',label:'Sailing End Day Long (Friday)'},
                {v:'%endw%',label:'Sailing End Day Short (Fri)'},
                {v:'%startDateShort%',label:'Sailing Start Full Short (Aug. 23)'},
                {v:'%startDateLong%',label:'Sailing Start Full Long (August 23)'},
                {v:'%startDateMD%',label:'Sailing Start M/D (8/23)'},
                {v:'%endDateShort%',label:'Sailing End Full Short (Aug. 23)'},
                {v:'%endDateLong%',label:'Sailing End Full Long (August 23)'},
                {v:'%endDateMD%',label:'Sailing End M/D (8/23)'},
              ],
              guest:[
                {v:'%firstName%',label:'Guest First Name'},
                {v:'%lastName%',label:'Guest Last Name'},
                {v:'%middleName%',label:'Guest Middle Name'},
                {v:'%middleInit%',label:'Guest Middle Initial'},
                {v:'%emailAddress%',label:'Guest Email Primary'},
                {v:'%emailAlt%',label:'Guest Email Alt'},
                {v:'%bookingNumber[text]%',label:'Booking #'},
                {v:'%stateroom%',label:'Stateroom'}
              ]
            },
          },
          methods:{
            insertVariable(cat,editorId){
              var v=this.variable;
              this.variable="";
              var e=document.getElementById(editorId);
              var start=e.selectionStart;
              var end=e.selectionEnd;                            
              e.setRangeText(v,start,end,'select');
              e.focus();
            },
            importFaq(){
              this.event.faqHtml=this.ship.faqHtml;
              this.event.faqPdf=this.ship.faqPdf;
            },
            selectAlliR(){
              this.overwrite.irHeader=true;
              this.overwrite.irCutoffDate=true;
              this.overwrite.irProdSupport=true;
              this.overwrite.irProdText=true;
              this.overwrite.irNoProdText=true;
              this.overwrite.irData=true;
            },
            confirmPassword(){
              // this.deleteSafe=true;
              axios.post('$router',{
                action:'VerifyPassword',
                route:'users',
                password:btoa(this.password)
              }).then(response=>{
                var data=response.data;
                this.passwordFailed=data.result==1?false:true;
                this.deleteSafe=data.result==1?true:false;
              })
            },            
            deleteEvent(){
              this.deleteSafe=false;
              this.deleteConfirm=false;
              this.deleting=true;
              axios.post('$router',{                
                action:'DeleteEvent',
                route:'event',
                eventId:this.event.sailingId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.event.sailingLocation="";
                  this.event.sailingDateStart="";
                  this.event.sailingDateEnd="";
                  this.\$bvModal.msgBoxOk(
                    'The event has been successfully deleted! You will now be returned to the CMS.'
                  ,                  
                  {
                    title:'Event Delete',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }).then(btn=>{
                    window.open('$root/cms','_self');
                  });                   
                }
                this.deleting=false;
              })
            },
            updateEvent(){
              this.msgText='';
              this.msgVariant='';
              var errs=[];
              var event=this.event;

              if(event.sailingLocation.length==0){
                errs.push('Sailing location required');
              }
              if(event.sailingDateStart.length==0){
                errs.push('Start date is required');
              }
              if(event.sailingDateEnd.length==0){
                errs.push('End date is required');
              }
              if(event.sailingDateStart.length>0 && event.sailingDateEnd.length>0){
                var dateStart=new Date(event.sailingDateStart);
                var dateEnd=new Date(event.sailingDateEnd);
                if(dateStart>=dateEnd){
                  errs.push('Start date cannot be later than or equal to the end date');
                }
              }

              if(errs.length>0){
                this.msgVariant='warning';
                this.msgText='This event could not be '+(event.sailingId==0?'created':'updated')+
                  ' due to the following error'+(errs.length==1?'':'s')+":<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  this.msgText+='<li>'+errs[a]+'</li>';
                }
                this.msgText+='</ul>Please correct the error'+(errs.length==1?'':'s')+' listed above, and try again.';
                return;
              }
              this.updating=true;
              axios.post('$router',{
                action:'UpdateEvent',
                route:'event',
                event:this.event,
                overwrite:this.overwrite
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.msgVariant='success';
                  this.msgText='Event has been successfully '+
                    (this.event.sailingId==0?'created':'updated')+
                    '!';
                  this.event.sailingId=data.sailingId;
                }
                this.updating=false;
              });

            },
            newIrTopic(){                          
              this.list.irData.push({
                title:'New Topic',
                text:''
              });
              this.irDataSelected=this.list.irData.length-1;
            },
            deleteIrTopic(){
              this.list.irData.splice(this.irDataSelected,1);
            }

          },
          mounted(){

          },
          watch:{

          },
          computed:{
            mailVarsCount(){
              var ct=0;
              for(var a=0;a<this.files.length;a++){
                if(this.files[a].fileType=='email'){
                  ct++;
                }
              }
              return ct;
            },
          }
        });
      </script>
HTML;

    return $html;
  }