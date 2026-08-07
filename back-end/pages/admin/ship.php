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
    error_reporting(error_reporting() & ~E_NOTICE);
    if($Core->acl->userLevel!='ADM'){
      $errs=array(
        "The ship editing page is restricted."
      );      
      return $Core->AccessDeniedCMS($errs);
    }
    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    $acl=json_encode($Core->acl);
    $shipId=0;
    $url=$_GET['page'];
    $url=str_replace("cms/ship","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);
    $action="";
    // $shipId=0;

    $ship=array(
      'shipName'=>"",
      'shipId'=>0,
      'hidden'=>0,
      'shipData'=>array(
        'adminColor'=>'#000000',
        'adminText'=>'',
        'background'=>0,
        'dpk'=>'',
        'folder'=>'',
        'icon'=>0,
        'logo'=>0,
        'modules'=>array(
          'agenda'=>array(
            'image'=>0,
            'label'=>'Agenda',
            'enabled'=>true,
            'position'=>0,
            'buttonText'=>'Request Now',
            'new'=>false
          ),
          'content'=>array(
            'image'=>0,
            'label'=>'Content Creation',
            'enabled'=>true,
            'position'=>1,
            'buttonText'=>'View Now',
            'new'=>false
          ),
          'flight'=>array(
            'image'=>0,
            'label'=>'Flight Details',
            'enabled'=>true,
            'position'=>2,
            'buttonText'=>'View Now',
            'new'=>false
          ),
          'immersion'=>array(
            'image'=>0,
            'label'=>'Immersion Sessions',
            'enabled'=>true,
            'position'=>3,
            'buttonText'=>'View Now',
            'new'=>false
          ),
          'interview'=>array(
            'image'=>0,
            'label'=>'Interview Requests',
            'enabled'=>true,
            'position'=>4,
            'buttonText'=>'Request Now',
            'new'=>false
          ),
          'photography'=>array(
            'image'=>0,
            'label'=>'Photography Requests',
            'enabled'=>true,
            'position'=>5,
            'buttonText'=>'Request Now',
            'new'=>false
          ),
          'requests'=>array(
            'image'=>0,
            'label'=>'Requests & Changes',
            'enabled'=>true,
            'position'=>6,
            'buttonText'=>'Request Now',
            'new'=>false
          )
        ),
        'tools'=>array(
          'dpk'=>0,
          'contact'=>0,
          'help'=>0
        )
      ),
      'contentCreationHeader'=>'',
      'photographyHeader'=>'',
      'irHeader'=>'',
      'irCutoffDate'=>'',
      'irTopicLimit'=>0,
      'irProdSupport'=>0,
      'irProdText'=>'',
      'irNoProdText'=>'',
      'dashboardHeaderHtml'=>'',
      'dashboardHeaderReservation'=>'',
      'irData'=>array()
    );

    if(isset($url[0])){
      $action=$url[0];
    }
    if(isset($url[1])){
      if($action!=""){
        $shipId=intval($url[1]);  
      }      
    }
    $tabIndex=0;
    if(isset($url[2])){
      $tabIndex=intval($url[2]);
    }
    $files=array();
    if($shipId>0){  
      $sql=<<<SQL
      SELECT * FROM ships WHERE shipId=$shipId;
SQL;      
      $ship=$Core->query($sql)->fetch_object();
      $ship->shipId=intval($ship->shipId);      
      $ship->shipData=json_decode($ship->shipData);
      $ship->faqEnabled=intval($ship->faqEnabled);
      $ship->faqImage=intval($ship->faqImage);
      $ship->faqHtml=strlen($ship->faqHtml)==0?'':legacy_utf8(base64_decode($ship->faqHtml));
      $ship->contentCreationHeader=html_entity_decode(htmlspecialchars_decode($ship->contentCreationHeader));
      $ship->contentCreationHeader=html_entity_decode(htmlspecialchars_decode($ship->contentCreationHeader));
      $ship->agendaNotes=html_entity_decode(htmlspecialchars_decode($ship->agendaNotes));
      $ship->hidden=intval($ship->hidden);
      $ship->irHeader=html_entity_decode(htmlspecialchars_decode($ship->irHeader));
      $ship->irProdSupport=intval($ship->irProdSupport);
      $ship->irNoProdText=html_entity_decode(htmlspecialchars_decode($ship->irNoProdText));
      $ship->irProdText=html_entity_decode(htmlspecialchars_decode($ship->irProdText));
      $ship->irData=json_decode($ship->irData);
      $ship->photographyHeader=html_entity_decode(htmlspecialchars_decode($ship->photographyHeader));          
      $ship->dashboardHeaderHtml=html_entity_decode(htmlspecialchars_decode($ship->dashboardHeaderHtml));          
      $ship->dashboardHeaderReservation=html_entity_decode(htmlspecialchars_decode($ship->dashboardHeaderReservation));          
      $ship->irTopicLimit=intval($ship->irTopicLimit);  
      $sql=<<<SQL
      SELECT * FROM files WHERE shipId=$shipId 
SQL;
      $fileRes=$Core->query($sql);
      while($file=$fileRes->fetch_object()){
        $file->fileId=intval($file->fileId);      
        $files[$file->fileId]=$file;
      }
    }

    //Templates & Lists
    $templates=array();
    if($shipId>0){
      $tRes=$Core->query("SELECT * FROM templates WHERE shipId=$shipId ORDER BY templateName ASC");
      while($t=$tRes->fetch_object()){
        $t->templateId=intval($t->templateId);
        $t->templateType=intval($t->templateType);
        $t->shipId=intval($t->shipId);
        $t->templateDataHtml=base64_decode($t->templateDataHtml);
        // echo "<pre>".$t->templateDataHtml."</pre>";die();
        // $t->templateDataHtml=utf8_decode($t->templateDataHtml);
        if($t->templateDataText!=""){
          $t->templateDataText=base64_decode($t->templateDataText);
        }
        $templates[]=$t;
      }  
    }

    $lists=array();
    if($shipId>0){
      $sql="SELECT * FROM lists WHERE shipId=$shipId";
      $listRes=$Core->query($sql);
      while($list=$listRes->fetch_object()){
        $list->listId=intval($list->listId);
        $list->shipId=intval($list->shipId);
        $list->sailingId=json_decode($list->sailingId);
        $list->inviteType=intval($list->inviteType);
        $list->modules=json_decode($list->modules);
        if($list->notifications==""){
          $list->notifications=json_encode(array());
        }
        if($list->immExceptions==""){
          $list->immExceptions=json_encode(array());
        }
        $list->immExceptions=json_decode($list->immExceptions);
        $list->notifications=json_decode($list->notifications);                  
        $list->templateInvite=json_decode($list->templateInvite); 
        $list->templateWelcome=json_decode($list->templateWelcome); 

        $sql="SELECT * FROM listusers WHERE listId={$list->listId} AND shipId=$shipId";
        $list->listUsers=array();
        $luRes=$Core->query($sql);
        while($lu=$luRes->fetch_object()){
          $lu->listId=$list->listId;
          $lu->userId=intval($lu->userId);
          $lu->shipId=intval($lu->shipId);
          $lu->refId=intval($lu->refId);
          $lu->sailingId=json_decode($lu->sailingId);
          $lu->inviteType=intval($lu->inviteType);
          $lu->checkedIn=intval($lu->checkedIn);            
          $lu->flightStatus=1;
          if($lu->flightNumber!="" && $lu->arrivalAirport!="" && $lu->arrivalTime!="" && $lu->departureAirport !="" && $lu->departureTime!=""){
            $lu->flightStatus=2;
          }else if($lu->flightNumber=="" && $lu->arrivalAirport!=="" && $lu->arrivalTime!=="" && $lu->departureAirport=="" && $lu->departureTime==""){
            $lu->flightStatus=0;
          }
          $userData=(Object)[
            "firstName"=>"",
            "lastName"=>""
          ];
          if($userData=$Core->query("SELECT firstName, lastName, emailAddress, emailAlt, emailAlt FROM users WHERE userId={$lu->userId}")
            ->fetch_object()){
            $userData->firstName=legacy_utf8($userData->firstName) ?? "";
            $userData->lastName=legacy_utf8($userData->lastName) ?? "";            
          }
          $lu->user=$userData;
          $lu->rsvp=array();
          // if($rsvp=$Core->query("SELECT rsvpStatus, rsvpData FROM rsvp WHERE userId={$lu->userId} AND listId={$list->listId}")
          //   ->fetch_object()){
          //     $rsvp->rsvpStatus=intval($rsvp->rsvpStatus);
          //     $rsvp->rsvpData=json_decode(legacy_utf8($rsvp->rsvpData));         
          //     $lu->rsvp=$rsvp;    
          //   }

          $lu->mailings=array();
          $lu->inviteCount=0;
          $lu->welcomeCount=0;
          
          if($mailRes=$Core->query("SELECT mailType, sendTime FROM mail_log WHERE userId={$lu->userId} AND listId={$list->listId}")){
            while($mail=$mailRes->fetch_object()){
              $mail->mailType=intval($mail->mailType);
              switch($mail->mailType){
                case 1:
                  $lu->inviteCount++;
                  break;
                case 2:
                  $lu->welcomeCount++;
                  break;
              }
              $mail->sendTime=date('D M j, Y \a\t g:iA',strtotime($mail->sendTime));                
              $lu->mailings[]=$mail;
            }                                                      
          }
          
          $lu->reservationNo=legacy_utf8($lu->reservationNo);
          $lu->reservationNo2=legacy_utf8($lu->reservationNo2);
          $lu->stateroom=legacy_utf8($lu->stateroom);
          $lu->flightNumber=legacy_utf8($lu->flightNumber);
          $lu->departureAirport=legacy_utf8($lu->departureAirport);
          $lu->departureTime=legacy_utf8($lu->departureTime);
          $lu->arrivalAirport=legacy_utf8($lu->arrivalAirport);
          $lu->arrivalTime=legacy_utf8($lu->arrivalTime);
          $lu->departureTime=legacy_utf8($lu->departureTime);
          $lu->addInfo=legacy_utf8($lu->addInfo);
          $list->listUsers[]=$lu;  

          // echo "<pre>";
          // var_dump($lu);
          // echo "</pre><br>JSON: ";
          // echo $lu->userId;
          // echo "JSON: ";
          // echo json_encode($lu);
          // // echo "<br>-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-<br><br>";
          // if($lu->userId==787){
          //   echo "<pre>";
          //   var_dump($lu);
          //   echo "</pre><br>JSON: ";
          //   die();
          // }
        }  
        if(sizeof($list->listUsers)>0){  
          try{
            usort($list->listUsers, function($a,$b){
              return $a->user->firstName <=> $b->user->firstName;
            }); 
          }catch(Exception $e){

          } 
        }

        $lists[]=$list;
      }
    }
    if(isset($_GET['bdb'])){
      echo "<pre>";
      var_dump($lists);
      echo "</pre>";
      die();
    }


    $lists=json_encode($lists);
    // if($lists==""){
    //   $lists="[]";
    // }
    $templates=json_encode($templates);    

    //Immersions

    $sql=<<<SQL
      SELECT * FROM immersions WHERE shipId=$shipId
SQL;
    $immersions=array(
      'header'=>'',
      'selectionType'=>0,
      'immId'=>0,
      'immersionData'=>array()
    );

    if($imm=$Core->query($sql)->fetch_object()){
      $imm->immId=intval($imm->immId);
      unset($imm->shipId);
      $imm->selectionType=intval($imm->selectionType);
      $imm->immersionData=json_decode(utf8_decode($imm->immersionData));
      foreach($imm->immersionData as $index=>$item){
  
        $capacity=0;
        if($item->capacity){
          $capacity=intval($item->capacity);
        }
        $imm->immersionData[$index]->capacity=$capacity;

        if(isset($imm->immersionData[$index]->locked)){
          $imm->immersionData[$index]->locked=intval($item->locked);
        }else{
          $imm->immersionData[$index]->locked=0;
        }
        $imm->immersionData[$index]->editStartDate=date('Y-m-d', strtotime($imm->immersionData[$index]->timeStart));
        $imm->immersionData[$index]->editStartTime=date('G:i', strtotime($imm->immersionData[$index]->timeStart));
        $imm->immersionData[$index]->editEndDate=date('Y-m-d', strtotime($imm->immersionData[$index]->timeEnd));
        $imm->immersionData[$index]->editEndTime=date('G:i', strtotime($imm->immersionData[$index]->timeEnd));
        $imm->immersionData[$index]->titleNoHtml=strip_tags($item->title);
        // $imm->immersionData[$index]->uTimeStart=strtotime($imm->immersionData[$index]->timeStart);
        // $imm->immersionData[$index]->fTime=date('n/j',strtotime($imm->immersionData[$index]->timeStart)).
        //   " from ".date('g:ia', strtotime($imm->immersionData[$index]->timeStart)).
        //   " to ".date('g:ia', strtotime($imm->immersionData[$index]->timeEnd));
      }
      $imm->header=htmlspecialchars_decode($imm->header);
      $immersions=$imm;  
      // usort($immersions->immersionData, function($a,$b){
      //   $a->uTimeStart <=> $b->uTimeStart;
      // });
    }



    // Locations
    $locations=array();
    $sql=<<<SQL
      SELECT * FROM locations WHERE shipId=$shipId
SQL;
    $locRes=$Core->query($sql);    
    while($loc=$locRes->fetch_object()){
      $loc->locationId=intval($loc->locationId);
      $loc->locationName=base64_decode($loc->locationName);
      $locations[]=$loc;
    }
    usort($locations,function($a,$b){
      return $a->locationName<=>$b->locationName;
    });

    //Images
    $sql=<<<SQL
      SELECT * FROM files WHERE shipId=$shipId OR shipId=0 ORDER BY fileTitle ASC
SQL;

    $files=array();
    $fileRes=$Core->query($sql);
    while($file=$fileRes->fetch_object()){
      $file->fileId=intval($file->fileId);
      $files[]=$file;
    }


    $locations=json_encode($locations);
    $files=json_encode($files);
    $ship=json_encode($ship);
    $ships=json_encode($adminData->allShips);
    $immersions=json_encode($immersions);

    
    $immLock=array(
      'locked'=>false,
      'by'=>"",
      'expires'=>"",
      'myLock'=>false
    );

    if($lockRes=$Core->query("SELECT * FROM sessionlocks WHERE lockedItem='IMMERSION-$shipId'")->fetch_object()){
      $immLock=array(
        'locked'=>true,
        'by'=>$lockRes->lockedByName,
        'expires'=>date('D M. j, Y \a\t g:ia',$lockRes->lockExpires),
        'myLock'=>$lockRes->lockedById==$Core->userId?true:false
      );
    }

    $immLock=json_encode($immLock);
    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>        
        <b-row class='w-100'>
          <b-col cols='9'>
            <h3 v-if="action=='edit'">Editing {{ship.shipName}}</h3>
            <h3 v-else>Create a New Ship</h3>
          </b-col>
        </b-row>
        <b-tabs v-model='tabIndex' class='admin-tabs'>
          <b-tab title='Ship Information'>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Ship Name</b-col>
              <b-col cols='4'>
                <b-form-input v-model='ship.shipName'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Hidden</b-col>
              <b-col cols='4'>
                <b-form-checkbox v-model='ship.hidden' :value='1' :unchecked-value='0'> Hide ship from non-Super Admins</b-form-checkbox>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Folder Designation</b-col>
              <b-col cols='1'>
                <b-form-input @keyup='checkFolder' @change='checkFolder' v-model='ship.shipData.folder'></b-form-input>
              </b-col>
              <b-col cols='9'>
                <b-alert variant='warning' show>
                  <b>Extremely Important:</b> This folder MUST contain exactly two (2) lowercase letters only, no more, no less. It is also important that the folder designation be unique to the system,
                  e.g., not be in use by another ship.  Folder designations must be changed with great caution, and as infrequently as possible.  Changing this folder could have a serious impact on the 
                  images used by this system, especially with emails.  It is highly recommended that you discuss this with a software developer before changing this!
                </b-alert>
                <b-alert :variant="folderValid?'success':'danger'" v-if='folderChecked' show>
                  <b-icon class='mr-2' scale='1.5' :icon="folderValid?'folder-check':'folder-x'" :variant="folderValid?'success':'danger'"></b-icon>
                  <template v-if='folderValid'>
                    This folder designation is valid and may be used!
                  </template>
                  <template v-else>
                    This folder designation is already in use, and is not valid! Please select a different folder designation!
                  </template>
                </b-alert>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>CMS Header Color</b-col>              
              <b-col cols='2'>
                <b-form-input data-jscolor="" v-model='ship.shipData.adminColor'></b-form-input>
              </b-col>
            </b-row>    
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>DPK URL</b-col>              
              <b-col cols='6'>
                <b-form-input v-model='ship.shipData.dpk'></b-form-input>
              </b-col>
            </b-row> 
            <b-row class='w-100 my-2' v-if='shipId==0'>
              <b-col cols='2'></b-col>
              <b-col cols='10'>
                <b-alert v-if='ship.shipId==0' variant='info' show>
                  Once the ship is created, you will be able to fully edit all of its settings.
                </b-alert>
              </b-col>
            </b-row>  
            <template v-else>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>Header Background</b-col>
                <b-col cols='3'>                  
                  <b-form-select v-model='ship.shipData.background'>
                    <b-form-select-option :value='0'>[No image assigned]</b-form-select-option>
                    <b-form-select-option
                      v-for='(fileHeader,fhId) in files'
                      :key="'ship-header-bg-id-'+fhId"
                      :value='fileHeader.fileId'
                      v-if="fileHeader.fileType=='headers'"
                    >
                      {{fileHeader.fileTitle}}
                    </b-form-select-option>
                  </b-form-select>
                </b-col>            
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>Header Logo</b-col>
                <b-col cols='3'>                  
                  <b-form-select v-model='ship.shipData.logo'>
                    <b-form-select-option :value='0'>[No image assigned]</b-form-select-option>
                    <b-form-select-option
                      v-for='(fileLogo,flId) in files'
                      :key="'ship-logo-bg-id-'+flId"
                      :value='fileLogo.fileId'
                      v-if="fileLogo.fileType=='logos'"
                    >
                      {{fileLogo.fileTitle}}
                    </b-form-select-option>
                  </b-form-select>
                </b-col>            
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>Ship Icon</b-col>
                <b-col cols='3'>                  
                  <b-form-select v-model='ship.shipData.icon'>
                    <b-form-select-option :value='0'>[No image assigned]</b-form-select-option>
                    <b-form-select-option
                      v-for='(fileIcon,fiId) in files'
                      :key="'ship-header-bg-id-'+fiId"
                      :value='fileIcon.fileId'
                      v-if="fileIcon.fileType=='icons'"
                    >
                      {{fileIcon.fileTitle}}
                    </b-form-select-option>
                  </b-form-select>
                </b-col>            
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>FAQ Enabled</b-col>
                <b-col cols='10'>
                  <b-form-checkbox v-model='ship.faqEnabled' :value='1' :unchecked-value='0'></b-form-checkbox>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>FAQ Icon</b-col>
                <b-col cols='3'>
                  <b-form-select v-model='ship.faqImage'>
                    <b-form-select-option :value='0'>[No image assigned]</b-form-select-option>
                    <b-form-select-option
                      v-for='(fileIcon,fiId) in files'
                      :key="'ship-header-bg-id-'+fiId"
                      :value='fileIcon.fileId'
                      v-if="fileIcon.fileType=='dashboard'"
                    >
                      {{fileIcon.fileTitle}}
                    </b-form-select-option>
                  </b-form-select>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>Default FAQ PDF</b-col>
                <b-col cols='3'>
                  <b-form-select v-model='ship.faqPdf'>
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
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>Default FAQ HTML</b-col>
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
                  <b-form-textarea id='faqHtml' rows='6' max-rows='15' v-model='ship.faqHtml'></b-form-textarea>
                </b-col>
              </b-row>
            </template>
          </b-tab>          
          <b-tab title='Modules' v-if='ship.shipId>0'>
            <b-alert variant='info' show class='my-2'>
              This will specify the default values for all lists generated for this ship.
            </b-alert>
            <b-row class='w-100 mt-3 mb-4'>
              <b-col cols='2'>Module Title</b-col>
              <b-col cols='2'>Dashboard Icon</b-col>
              <b-col cols='2'>Default Flags</b-col>              
              <b-col cols='3'>Button Text Default</b-col>
            </b-row>
            <b-row class='w-100 my-2' v-for='(mod,modId) in ship.shipData.modules' :key="'mod-row-id-'+modId">
              <b-col cols='2'>
                <b-form-input v-model='mod.label'></b-form-input>
              </b-col>
              <b-col cols='2'>
                <b-form-select v-model='mod.image'>
                  <b-form-select-option :value='0'>[No image assigned]</b-form-select-option>
                  <b-form-select-option
                    v-for='(f,fId) in files'
                    :key="'mod-row-file-id-'+fId"
                    v-if="f.fileType=='dashboard'"
                    :value='f.fileId'
                  >
                    {{f.fileTitle}}
                  </b-form-select-option>
                </b-form-select>
              </b-col>
              <b-col cols='2'>
                <b-form-checkbox inline v-model='mod.enabled' :value='true' :unchecked-value='false'>Active</b-form-checkbox>
                <b-form-checkbox inline v-model='mod.new' :value='true' :unchecked-value='false'>New Flag</b-form-checkbox>
              </b-col>
              <b-col cols='3'>
                <b-form-input v-model='mod.buttonText'></b-form-input>
              </b-col>
            </b-row>
          </b-tab>
          <b-tab title='Tools' v-if='ship.shipId>0'>
            <b-alert variant='info' show class='my-2'>
              Specify the dashboard icon images for tools here. 
            </b-alert>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Contact</b-col>
              <b-col cols='4'>
                <b-form-select v-model='ship.shipData.tools.contact'>
                  <b-form-select-option :value='0'>[No image assigned]</b-form-select-option>
                  <b-form-select-option
                    v-for='(f,fId) in files'
                    :key="'contact-tool-file-row-id-'+fId"
                    v-if="f.fileType=='dashboard'"
                    :value='f.fileId'
                  >
                    {{f.fileTitle}}
                  </b-form-select-option>
                </b-form-select>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>DPK</b-col>
              <b-col cols='4'>
                <b-form-select v-model='ship.shipData.tools.dpk'>
                  <b-form-select-option :value='0'>[No image assigned]</b-form-select-option>
                  <b-form-select-option
                    v-for='(f,fId) in files'
                    :key="'dpk-tool-file-row-id-'+fId"
                    v-if="f.fileType=='dashboard'"
                    :value='f.fileId'
                  >
                    {{f.fileTitle}}
                  </b-form-select-option>
                </b-form-select>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Help</b-col>
              <b-col cols='4'>
                <b-form-select v-model='ship.shipData.tools.help'>
                  <b-form-select-option :value='0'>[No image assigned]</b-form-select-option>
                  <b-form-select-option
                    v-for='(f,fId) in files'
                    :key="'help-tool-file-row-id-'+fId"
                    v-if="f.fileType=='dashboard'"
                    :value='f.fileId'
                  >
                    {{f.fileTitle}}
                  </b-form-select-option>
                </b-form-select>
              </b-col>
            </b-row>
          </b-tab>
          <div v-if='shipId>0'>



          <!-- IMMERSIONS -->
            <b-tab title='Immersions'>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>Intro Copy (HTML)</b-col>
                <b-col cols='10'>
                  <b-row class='w-100 my-2'>
                    <b-col cols='12'>
                      <b-row class='mb-2'>
                        <b-col cols='3'>
                          <b-form-select v-model='variable' @change="insertVariable('ship','immHeader')">
                            <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('sailing','immHeader')">
                            <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('guest','immHeader')">
                            <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('system','immHeader')">
                            <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                              :key="'variable-file-'+efId"
                              :value="'%emailFile_'+ef.fileId+'%'"
                            >
                              {{ef.fileTitle}} (Full URL)
                            </b-form-select-option>
                          </b-form-select>
                        </b-col>
                      </b-row>
                    </b-col>
                  </b-row>
                  <b-form-textarea id='immHeader' rows='8' max-rows='12' v-model='immersions.header'></b-form-textarea>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>Selection Allowance</b-col>
                <b-col cols='10'>
                  <b-form-spinbutton class='mr-3' size='sm' min='0' :max='immersions.immersionData.length' inline v-model='immersions.selectionType'></b-form-spinbutton> This will allow guests 
                  to select {{(immersions.selectionType==0?'unlimited':(immersions.selectionType==1?'':'up to ')+immersions.selectionType)}} immersion{{(immersions.selectionType==1?'':'s')}}.
                </b-col>
              </b-row>
              <b-row class='w-100'>
                <b-col cols='2'></b-col>
                <b-col cols='10'>
                  <b-button variant='primary' size='sm' @click='updateHeaderAllowance'>Update Intro & Allowance</b-button>
                </b-col>
              </b-row>
              <h4 class='mt-5'>Immersion Data</h4>

              <b-alert v-if='!immLock.locked' variant='secondary' class='my-2' show>
                <b>Notice:</b> Due to the sorting-by-date nature of the data structure, 
                all immersions are updated together. Should someone else have this page open and is editing immersions at the same time as you, data 
                could be lost.  As a safeguard, immersions can only be edited by one person at a time.  By clicking the button below, you will lock 
                immersion editing to your account, and no other admin will be able to edit immersions while you're working. 
                <div class='mt-2'>
                  <b-button size='sm' variant='warning' @click='lockImmersions'>Edit Immersions</b-button>
                </div>
              </b-alert>
              <b-alert v-if='immLock.locked && !immLock.myLock' variant='warning' class='my-2' show>
                Immersions are currently being edited by {{immLock.by}}.  You will not be able to alter this data until they are finished working. This 
                lock will expire automatically at {{immLock.expires}}, unless they either remove it first, or request more time.
              </b-alert>
              <b-alert v-if='immLock.locked && !immLock.myLock' variant='danger' class='my-2' show>
                If you absolutely need to, you can override this lock and force the existing lock to be removed.  This should only be used 
                in emergencies, and if you are in communication with the current edit lock owner. If you forcibly remove this lock, and they are 
                still working, data could be permanently destroyed.  Please make sure you know what you're doing.<br>
                <br>
                <b-button variant='danger' @click='confirmForce=true'>Kill Edit Lock</b-button>
              </b-alert>
              <b-alert v-if='immLock.locked && immLock.myLock' variant='success' class='my-2' show>
                You are currently editing immersions.  While you are working, nobody else will be able to edit immersions.  As a courtesy, please 
                make sure you remove this lock when you are finished editing. <b>NOTICE:</b> If you leave this page (or even open another CMS page in a new tab),
                this lock will be removed.  Also, this lock will be removed automatically on {{immLock.expires}}, unless you close it earlier or request 
                more time.<br>
                <br><i>Tip: If you need more time, click "Extend Editing Time" below.  This will reset the expiration of this lock to one hour from right now.</i>
                <div class='mt-2'>
                  <b-button size='sm' variant='success' @click='unlockImmersions'>I'm Done Working</b-button>
                  <b-button size='sm' variant='warning' @click='lockImmersions'>Extend Editing Time</b-button>
                </div>
              </b-alert>

              <b-modal title='Confirm Override' v-model='confirmForce'>

                Are you sure?

                <template #modal-footer='{ok,cancel}'>
                  <b-button variant='primary' @click='cancel();'>No</b-button>
                  <b-button variant='warning' @click='ok(); forceUnlockImmersions()'>Yes</b-button>
                </template>
              </b-modal>


              <!-- IMMERSIONS EDITOR NEW -->
              <b-row class='w-100 my-2' v-if='immLock.myLock && immLock.locked'>
                <b-col cols='3'>
                  <div class='border rounded p-2 w-100 droplist-container'>
                    <div
                      v-for='(imm,immId) in orderedImmersions'
                      :key="'immersion-list-id-'+immId"
                      :class="'p-2 droplist-item'+(selectedImmersion==immId?' droplist-item-selected':'')"
                      @click='selectedImmersion=immId'
                    >
                      <template v-if='imm.titleNoHtml.length==0'>
                        <i>No title set yet</i>
                      </template>
                      <template v-else>
                        <b>{{imm.titleNoHtml}}</b>
                        <div v-if='imm.location>0' class='pl-1'>
                          <b-icon icon='compass' class='mr-1'></b-icon><small>{{locationById(imm.location)}}</small>
                        </div>
                        <div class='pl-1'>
                          <b-icon icon='calendar2-week' class='mr-1'></b-icon><small>{{imm.fTime}}</small>
                        </div>
                      </template>
                    </div>
                  </div>
                  <b-button class='my-2' size='sm' variant='primary' :disabled='selectedImmersion>-1' @click='createImmersion'>New Immersion</b-button>

                </b-col>


                <b-col cols='9'>
                  <div class='p-3 w-100 border rounded' v-if='selectedImmersion>-1'>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Immersion Title</b-col>
                      <b-col cols='10'>
                        <b-form-input v-model='currentImmersion.title'></b-form-input><br>
                        Immersion ID: {{currentImmersion.id}}
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Details HTML</b-col>
                      <b-col cols='10'>
                        <b-alert variant='info' class='my-2' show>
                          This is the text that will displayed on the Dashboard Module for Immersions.  It will appear next to the checkbox. HTML is supported.
                          This field is required.  This text will NOT appear on the guest's agenda (on-screen or printed versions).  
                        </b-alert>
                        <b-row class='w-100 my-2'>
                          <b-col cols='12'>
                            <b-row class='mb-2'>
                              <b-col cols='3'>
                                <b-form-select v-model='variable' @change="insertVariable('ship','immDetailRow')">
                                  <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                                <b-form-select v-model='variable' @change="insertVariable('sailing','immDetailRow')">
                                  <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                                <b-form-select v-model='variable' @change="insertVariable('guest','immDetailRow')">
                                  <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                                <b-form-select v-model='variable' @change="insertVariable('system','immDetailRow')">
                                  <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                                    :key="'variable-file-'+efId"
                                    :value="'%emailFile_'+ef.fileId+'%'"
                                  >
                                    {{ef.fileTitle}} (Full URL)
                                  </b-form-select-option>
                                </b-form-select>
                              </b-col>
                            </b-row>
                          </b-col>
                        </b-row>
                        <b-form-textarea id='immDetailRow' rows='5' max-rows='15' v-model='currentImmersion.details'></b-form-textarea>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Agenda Line Details</b-col>
                      <b-col cols='10'>
                        <b-alert variant='info' class='my-2' show>
                          This field (if used) will print as an "additional details" line on the guest's agenda (on-screen and in print). It will not display 
                          on the Dashboard Module for Immersion Sessions. This field supports LIMITED HTML (&lt;b&gt;, &lt;i&gt;, and &lt;u&gt; only!)
                        </b-alert>
                        <b-form-textarea rows='2' max-rows='15' v-model='currentImmersion.lineDetails'></b-form-textarea>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Capacity</b-col>
                      <b-col cols='10'>
                        <b-form-spinbutton size='sm' min='0' max='200' v-model='currentImmersion.capacity' class='mr-3' inline></b-form-spinbutton>
                        {{(currentImmersion.capacity==0?'Unlimited':currentImmersion.capacity)}} guest{{(currentImmersion.capacity==1?'':'s')}}
                        will be allowed to attend this immersion
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Lock Status</b-col>
                      <b-col cols='10'>
                        <b-form-checkbox v-model='currentImmersion.locked' :value='1' :unchecked-value='0'>
                        <template v-if='currentImmersion.locked==1'>
                          Guest will not be able to sign up for this immersion.  Admins can still manually add them.
                        </template>
                        <template v-else>
                          Guests will be able to sign up for this immersion (capacity depending)
                        </template></b-form-checkbox>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Location</b-col>
                      <b-col cols='4'>
                        <b-form-select :disabled='editLoc!=0' v-model='currentImmersion.location'>
                          <b-form-select-option :value='0'>No location assigned</b-form-select-option>
                          <b-form-select-option
                            v-for='(loc,locId) in locations'
                            :key="'location-item-id-'+locId"
                            :value='loc.locationId'
                          >
                            {{loc.locationName}}
                          </b-form-select-option>
                        </b-form-select>
                      </b-col>
                      <b-col cols='6'>
                        <div class='pt-1' v-if='editLoc==0'>
                          <b-button variant='primary' class='micro-button' @click='editLoc=1'>Create New Location</b-button>
                          <b-button variant='primary' class='micro-button' v-if='currentImmersion.location>0' @click='editLoc=2; newLocation=locationById(currentImmersion.location)'>Edit Location</b-button>
                          <b-button variant='danger' class='micro-button' v-if='currentImmersion.location>0' @click='deleteLocation'>Delete Location</b-button>
                        </div>
                        <template v-else>
                          <b-row class='p-0 m-0 w-100'>
                            <b-col cols='8'>
                              <b-form-input v-if='currentImmersion.location>0 && editLoc==2' v-model='newLocation'></b-form-input>
                              <b-form-input v-model='newLocation' v-else></b-form-input>
                            </b-col>
                            <b-col cols='4' class='pt-1'>
                              <b-button class='micro-button' variant='primary' @click='editLocation(currentImmersion.location, editLoc)'>{{editLoc==1?'Create':'Update'}}</b-button>
                              <b-button class='micro-button' variant='secondary' @click='editLoc=0'>Cancel</b-button>
                            </b-col>
                          </b-row>
                        </template>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Start Date</b-col>
                      <b-col cols='4'>
                        <b-form-datepicker @context='reflectDateTime' v-model='currentImmersion.editStartDate'></b-form-datepicker>
                      </b-col>
                      <b-col cols='4'>
                        <b-form-timepicker @context='reflectDateTime' minutes-step='5' v-model='currentImmersion.editStartTime'></b-form-timepicker>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>End Date</b-col>
                      <b-col cols='4'>
                        <b-form-datepicker v-model='currentImmersion.editEndDate'></b-form-datepicker>
                      </b-col>
                      <b-col cols='4'>
                        <b-form-timepicker minutes-step='5' v-model='currentImmersion.editEndTime'></b-form-timepicker>
                      </b-col>                
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2'></b-col>
                      <b-col cols='10'>
                        <b-alert variant='secondary' v-if='ship.shipData.modules.immersion.enabled' show class='my-2'>
                          Notice: You cannot delete immersions while the immersions module is activated on the ship level.  To delete immersions, disable the 
                          module first.  Even then, if there is a sailing and people have requested or booked any immersions, deleting any immersions can 
                          have catastrophic consequences.  Please use with caution.
                        </b-alert>
                        <b-alert :variant='immVariant' v-if='immText.length>0' show class='my-2' v-html='immText'></b-alert>
                        <b-alert variant='danger' v-if='immDeleteWarn' show class='my-2'>
                          <b style='color: #ff0000;'>WARNING!!</b> If this immersion has already been requested or booked, deleting it <u>WILL</u> break 
                          the system and cause untold horrors.  Please make sure you are <b style='color: #ff0000;'>ABSOLUTELY CERTAIN</b> you know what you're 
                          doing before continuing!
                        </b-alert>
                        <b-button size='sm' variant='primary' @click='updateImmersion' :disabled='updatingImm'>
                          <b-spinner small v-if='updatingImm' class='mr-2'></b-spinner>
                          Update This Immersion
                        </b-button>
                        <b-button size='sm' variant='secondary' @click='cancelImmersion'>Close</b-button>
                        <b-button size='sm' :disabled='ship.shipData.modules.immersion.enabled' :variant="immDeleteWarn?'success':'danger'" class='ml-5' v-if='currentImmersion.id>-1' @click='immDeleteWarn=!immDeleteWarn'>                          
                          {{(immDeleteWarn?'Do Not Delete':'Delete Immersion')}}
                        </b-button>
                        <b-button size='sm' variant='warning' class='ml-2' v-if='immDeleteWarn' @click='deleteImmersion'>
                          <b-icon icon='exclamation-triangle-fill' class='mr-1'></b-icon>
                          Delete Anyway
                          <b-icon icon='exclamation-triangle-fill' class='ml-1'></b-icon>
                        </b-button>
                      </b-col>
                    </b-row>
                  </div>
                </b-col>
              </b-row>
              <!-- END IMMERSION EDITOR NEW -->


              <!-- IMMERSIONS EDITOR OLD -->
              <!-- <b-row class='w-100 my-2'>
                <b-col cols='3'>
                  <div class='border rounded p-2 w-100 droplist-container'>
                    <div
                      v-for='(imm,immId) in orderedImmersions'
                      :key="'immersion-list-id-'+immId"
                      :class="'p-2 droplist-item'+(selectedImmersion==immId?' droplist-item-selected':'')"
                      @click='selectedImmersion=immId'
                    >
                      <template v-if='imm.titleNoHtml.length==0'>
                        <i>No title set yet</i>
                      </template>
                      <template v-else>
                        <b>{{imm.titleNoHtml}}</b>
                        <div v-if='imm.location>0' class='pl-1'>
                          <b-icon icon='compass' class='mr-1'></b-icon><small>{{locationById(imm.location)}}</small>
                        </div>
                        <div class='pl-1'>
                          <b-icon icon='calendar2-week' class='mr-1'></b-icon><small>{{imm.fTime}}</small>
                        </div>
                      </template>
                    </div>
                  </div>
                  <b-button class='my-2' size='sm' variant='primary' :disabled='selectedImmersion>-1' @click='createImmersion'>New Immersion</b-button>
                </b-col>
                <b-col cols='9'>
                  <div class='p-3 w-100 border rounded' v-if='selectedImmersion>-1'>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Immersion Title</b-col>
                      <b-col cols='10'>
                        <b-form-input v-model='currentImmersion.title'></b-form-input>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Details HTML</b-col>
                      <b-col cols='10'>
                        <b-alert variant='info' class='my-2' show>
                          This is the text that will displayed on the Dashboard Module for Immersions.  It will appear next to the checkbox. HTML is supported.
                          This field is required.  This text will NOT appear on the guest's agenda (on-screen or printed versions).  
                        </b-alert>
                        <b-row class='w-100 my-2'>
                          <b-col cols='12'>
                            <b-row class='mb-2'>
                              <b-col cols='3'>
                                <b-form-select v-model='variable' @change="insertVariable('ship','immDetailRow')">
                                  <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                                <b-form-select v-model='variable' @change="insertVariable('sailing','immDetailRow')">
                                  <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                                <b-form-select v-model='variable' @change="insertVariable('guest','immDetailRow')">
                                  <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                                <b-form-select v-model='variable' @change="insertVariable('system','immDetailRow')">
                                  <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                                    :key="'variable-file-'+efId"
                                    :value="'%emailFile_'+ef.fileId+'%'"
                                  >
                                    {{ef.fileTitle}} (Full URL)
                                  </b-form-select-option>
                                </b-form-select>
                              </b-col>
                            </b-row>
                          </b-col>
                        </b-row>
                        <b-form-textarea id='immDetailRow' rows='5' max-rows='15' v-model='currentImmersion.details'></b-form-textarea>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Agenda Line Details</b-col>
                      <b-col cols='10'>
                        <b-alert variant='info' class='my-2' show>
                          This field (if used) will print as an "additional details" line on the guest's agenda (on-screen and in print). It will not display 
                          on the Dashboard Module for Immersion Sessions. This field supports LIMITED HTML (&lt;b&gt;, &lt;i&gt;, and &lt;u&gt; only!)
                        </b-alert>
                        <b-form-textarea rows='2' max-rows='15' v-model='currentImmersion.lineDetails'></b-form-textarea>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Capacity</b-col>
                      <b-col cols='10'>
                        <b-form-spinbutton size='sm' min='0' max='200' v-model='currentImmersion.capacity' class='mr-3' inline></b-form-spinbutton>
                        {{(currentImmersion.capacity==0?'Unlimited':currentImmersion.capacity)}} guest{{(currentImmersion.capacity==1?'':'s')}}
                        will be allowed to attend this immersion
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Lock Status</b-col>
                      <b-col cols='10'>
                        <b-form-checkbox v-model='currentImmersion.locked' :value='1' :unchecked-value='0'>
                        <template v-if='currentImmersion.locked==1'>
                          Guest will not be able to sign up for this immersion.  Admins can still manually add them.
                        </template>
                        <template v-else>
                          Guests will be able to sign up for this immersion (capacity depending)
                        </template></b-form-checkbox>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Location</b-col>
                      <b-col cols='4'>
                        <b-form-select :disabled='editLoc!=0' v-model='currentImmersion.location'>
                          <b-form-select-option :value='0'>No location assigned</b-form-select-option>
                          <b-form-select-option
                            v-for='(loc,locId) in locations'
                            :key="'location-item-id-'+locId"
                            :value='loc.locationId'
                          >
                            {{loc.locationName}}
                          </b-form-select-option>
                        </b-form-select>
                      </b-col>
                      <b-col cols='6'>
                        <div class='pt-1' v-if='editLoc==0'>
                          <b-button variant='primary' class='micro-button' @click='editLoc=1'>Create New Location</b-button>
                          <b-button variant='primary' class='micro-button' v-if='currentImmersion.location>0' @click='editLoc=2; newLocation=locationById(currentImmersion.location)'>Edit Location</b-button>
                          <b-button variant='danger' class='micro-button' v-if='currentImmersion.location>0' @click='deleteLocation'>Delete Location</b-button>
                        </div>
                        <template v-else>
                          <b-row class='p-0 m-0 w-100'>
                            <b-col cols='8'>
                              <b-form-input v-if='currentImmersion.location>0 && editLoc==2' v-model='newLocation'></b-form-input>
                              <b-form-input v-model='newLocation' v-else></b-form-input>
                            </b-col>
                            <b-col cols='4' class='pt-1'>
                              <b-button class='micro-button' variant='primary' @click='editLocation(currentImmersion.location, editLoc)'>{{editLoc==1?'Create':'Update'}}</b-button>
                              <b-button class='micro-button' variant='secondary' @click='editLoc=0'>Cancel</b-button>
                            </b-col>
                          </b-row>
                        </template>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Start Date</b-col>
                      <b-col cols='4'>
                        <b-form-datepicker @context='reflectDateTime' v-model='currentImmersion.editStartDate'></b-form-datepicker>
                      </b-col>
                      <b-col cols='4'>
                        <b-form-timepicker @context='reflectDateTime' minutes-step='5' v-model='currentImmersion.editStartTime'></b-form-timepicker>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>End Date</b-col>
                      <b-col cols='4'>
                        <b-form-datepicker v-model='currentImmersion.editEndDate'></b-form-datepicker>
                      </b-col>
                      <b-col cols='4'>
                        <b-form-timepicker minutes-step='5' v-model='currentImmersion.editEndTime'></b-form-timepicker>
                      </b-col>                
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Item Order</b-col>
                      <b-col cols='2'>
                        <b-button 
                          size='sm'
                          :variant="currentImmersion.order==0?'secondary':'primary'"
                          :disabled='currentImmersion.order==0?true:false'
                          @click='moveUp()'
                        >
                          <b-icon icon='arrow-up'></b-icon>
                        </b-button>
                        <b-button 
                          size='sm'
                          :variant="currentImmersion.order==(immersions.immersionData.length-1)?'secondary':'primary'"
                          :disabled='currentImmersion.order==(immersions.immersionData.length-1)?true:false'
                          @click='moveDown()'
                        >
                          <b-icon icon='arrow-down'></b-icon>
                        </b-button>
                        <div class='mt-2'>
                          <template v-if='currentImmersion.order==0'>
                            This immersion will appear first
                          </template>
                          <template v-else-if='currentImmersion.order==immersions.immersionData.length-1'>
                            This immersion will appear last 
                          </template>
                          <template v-else>
                            This immersion will appear in position #{{currentImmersion.order+1}}
                          </template>
                        </div>
                      </b-col>
                      <b-col cols='8'>
                        <b-alert variant='info' show>
                          This will determine the order in which the immersions will be displayed to the guest on 
                          the immersion module (where they select which immersions they are interested in).  On the 
                          final agenda, this order specification has no relevance, as the agenda is organized by date and time.
                        </b-alert>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2'></b-col>
                      <b-col cols='10'>
                        <b-alert :variant='immVariant' v-if='immText.length>0' show class='my-2' v-html='immText'></b-alert>
                        <b-button size='sm' variant='primary' @click='updateImmersion' :disabled='updatingImm'>
                          <b-spinner small v-if='updatingImm' class='mr-2'></b-spinner>
                          Update All Immersions
                        </b-button>
                        <b-button size='sm' variant='secondary' @click='cancelImmersion'>Close</b-button>
                        <b-button size='sm' variant='danger' class='ml-5' v-if='currentImmersion.id>-1' @click='immDeleteWarn=true'>Delete Immersion</b-button>
                        <b-button size='sm' variant='warning' class='ml-2' v-if='immDeleteWarn' @click='deleteImmersion'>Confirm Delete</b-button>
                      </b-col>
                    </b-row>
                  </div>
                </b-col>
              </b-row>  -->
              <!-- END IMMERSIONS OLD -->



            </b-tab>

         


            <b-tab title='Interview Requests'>
              <b-row class='w-100 my-2'>            
                <b-col cols='2' class='text-right pt-2'>
                  Copy Header                
                </b-col>
                <b-col cols='10'>
                  <b-row class='w-100 my-2'>
                    <b-col cols='12'>
                      <b-row class='mb-2'>
                        <b-col cols='3'>
                          <b-form-select v-model='variable' @change="insertVariable('ship','irHeader')">
                            <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('sailing','irHeader')">
                            <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('guest','irHeader')">
                            <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('system','irHeader')">
                            <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                              :key="'variable-file-'+efId"
                              :value="'%emailFile_'+ef.fileId+'%'"
                            >
                              {{ef.fileTitle}} (Full URL)
                            </b-form-select-option>
                          </b-form-select>
                        </b-col>
                      </b-row>
                    </b-col>
                  </b-row>
                  <b-form-textarea id='irHeader' v-model='ship.irHeader' rows='6' max-rows='10'></b-form-textarea>                
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='text-right pt-2'>Cutoff Date</b-col>
                <b-col cols='3'>
                  <b-form-datepicker id="example-datepicker" v-model="ship.irCutoffDate" class="mb-2"></b-form-datepicker>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='text-right pt-2'>Production Support</b-col>
                <b-col cols='10'>
                  <b-form-checkbox v-model='ship.irProdSupport' :value='1' :unchecked-value='0'>Enable Production Support</b-form-checkbox>
                  <div class='my-3'>
                    <h5>Text for Production Support</h5>
                    <b-row class='w-100 my-2'>
                    <b-col cols='12'>
                      <b-row class='mb-2'>
                        <b-col cols='3'>
                          <b-form-select v-model='variable' @change="insertVariable('ship','prodSupport')">
                            <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('sailing','prodSupport')">
                            <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('guest','prodSupport')">
                            <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('system','prodSupport')">
                            <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                              :key="'variable-file-'+efId"
                              :value="'%emailFile_'+ef.fileId+'%'"
                            >
                              {{ef.fileTitle}} (Full URL)
                            </b-form-select-option>
                          </b-form-select>
                        </b-col>
                      </b-row>
                    </b-col>
                  </b-row>
                    <b-form-textarea id='prodSupport' rows='8' v-model='ship.irProdText' max-rows='12'></b-form-textarea>
                  </div>
                  <div class='my-3'>
                    <h5>Text for No Production Support</h5>
                    <b-row class='w-100 my-2'>
                    <b-col cols='12'>
                      <b-row class='mb-2'>
                        <b-col cols='3'>
                          <b-form-select v-model='variable' @change="insertVariable('ship','noProdSupport')">
                            <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('sailing','noProdSupport')">
                            <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('guest','noProdSupport')">
                            <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('system','noProdSupport')">
                            <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                              :key="'variable-file-'+efId"
                              :value="'%emailFile_'+ef.fileId+'%'"
                            >
                              {{ef.fileTitle}} (Full URL)
                            </b-form-select-option>
                          </b-form-select>
                        </b-col>
                      </b-row>
                    </b-col>
                  </b-row>
                    <b-form-textarea id='noProdSupport' rows='8' v-model='ship.irNoProdText' max-rows='12'></b-form-textarea>
                  </div>
                </b-col>
              </b-row>
              <b-row class='my-2 w-100'>
                <b-col cols='2' class='text-right pt-2'>Topic Selection Limit</b-col>
                <b-col cols='10'>
                  <b-form-spinbutton v-model='ship.irTopicLimit' :min='0' :max='ship.irData.length' inline class='mr-2'></b-form-spinbutton> 
                  <template v-if='ship.irTopicLimit==0'>Guests will be able to select an unlimited amount of topics.</template>
                  <template v-else>Guests will be able to choose up to {{ship.irTopicLimit}} topic{{(ship.irTopicLimit==1?'':'s')}}.</template>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='text-right pt-2'>Topics</b-col>
                <b-col cols='10'>
                  <b-alert variant='danger' show class='my-2'>
                    <b>WARNING</b>: Do <u>NOT</u> modify this data after it has been opened to guests!
                  </b-alert>
                  <b-row class='w-100'>
                    <b-col cols='4'>
                      <b-form-select :select-size='10' v-model='irDataSelected'>
                        <b-form-select-option
                          v-for='(irTopic,irTopicId) in ship.irData'
                          :key="'ir-topic-item-id-'+irTopicId"
                          :value='irTopicId'
                        >
                          {{irTopic.title}}
                        </b-form-select-option>
                      </b-form-select>
                      <b-button variant='primary' class='micro-button mt-2' @click='newIrTopic'>Add Topic</b-button>
                      <b-button variant='primary' class='micro-button mt-2' @click='deleteIrTopic' :disabled='irDataSelected==-1'>Delete Topic</b-button>
                    </b-col>
                    <b-col cols='8' v-if='irDataSelected>-1'>
                      Topic Title 
                      <b-form-input class='mb-2' v-model='ship.irData[irDataSelected].title'></b-form-input>
                      Topic Text 
                      <b-row class='w-100 my-2'>
                        <b-col cols='12'>
                          <b-row class='mb-2'>
                            <b-col cols='3'>
                              <b-form-select v-model='variable' @change="insertVariable('ship','irTextRow')">
                                <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                              <b-form-select v-model='variable' @change="insertVariable('sailing','irTextRow')">
                                <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                              <b-form-select v-model='variable' @change="insertVariable('guest','irTextRow')">
                                <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                              <b-form-select v-model='variable' @change="insertVariable('system','irTextRow')">
                                <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                                  :key="'variable-file-'+efId"
                                  :value="'%emailFile_'+ef.fileId+'%'"
                                >
                                  {{ef.fileTitle}} (Full URL)
                                </b-form-select-option>
                              </b-form-select>
                            </b-col>
                          </b-row>
                        </b-col>
                      </b-row>  
                      <b-form-textarea id='irTextRow' rows='6' max-rows='10' v-model='ship.irData[irDataSelected].text'></b-form-textarea>
                    </b-col>                  
                  </b-row>
                </b-col>
              </b-row>
            </b-tab>
            <b-tab title='Other Copy Text'>           
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='text-right pt-2'>
                  Dashboard Header HTML
                </b-col>
                <b-col cols='10'>
                <b-row class='w-100 my-2'>
                    <b-col cols='12'>
                      <b-row class='mb-2'>
                        <b-col cols='3'>
                          <b-form-select v-model='variable' @change="insertVariable('ship','dashboardHeaderHtml')">
                            <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('sailing','dashboardHeaderHtml')">
                            <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('guest','dashboardHeaderHtml')">
                            <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('system','dashboardHeaderHtml')">
                            <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                              :key="'variable-file-'+efId"
                              :value="'%emailFile_'+ef.fileId+'%'"
                            >
                              {{ef.fileTitle}} (Full URL)
                            </b-form-select-option>
                          </b-form-select>
                        </b-col>
                      </b-row>
                    </b-col>
                  </b-row>
                  <b-form-textarea id='dashboardHeaderHtml' rows='8' max-rows='10' v-model='ship.dashboardHeaderHtml'></b-form-textarea>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='text-right pt-2'>
                  Dashboard Header Reservation Section<br>
                  <i>(Shown only if reservation (booking) number contains a value)</i>
                </b-col>
                <b-col cols='10'>
                <b-row class='w-100 my-2'>
                    <b-col cols='12'>
                      <b-row class='mb-2'>
                        <b-col cols='3'>
                          <b-form-select v-model='variable' @change="insertVariable('ship','dashboardHeaderReservation')">
                            <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('sailing','dashboardHeaderReservation')">
                            <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('guest','dashboardHeaderReservation')">
                            <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('system','dashboardHeaderReservation')">
                            <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                              :key="'variable-file-'+efId"
                              :value="'%emailFile_'+ef.fileId+'%'"
                            >
                              {{ef.fileTitle}} (Full URL)
                            </b-form-select-option>
                          </b-form-select>
                        </b-col>
                      </b-row>
                    </b-col>
                  </b-row>
                  <b-form-textarea id='dashboardHeaderReservation' rows='8' max-rows='10' v-model='ship.dashboardHeaderReservation'></b-form-textarea>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='text-right pt-2'>
                  Agenda Notes
                </b-col>
                <b-col cols='10'>
                <b-row class='w-100 my-2'>
                    <b-col cols='12'>
                      <b-row class='mb-2'>
                        <b-col cols='3'>
                          <b-form-select v-model='variable' @change="insertVariable('ship','agendaNotes')">
                            <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('sailing','agendaNotes')">
                            <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('guest','agendaNotes')">
                            <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('system','agendaNotes')">
                            <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                              :key="'variable-file-'+efId"
                              :value="'%emailFile_'+ef.fileId+'%'"
                            >
                              {{ef.fileTitle}} (Full URL)
                            </b-form-select-option>
                          </b-form-select>
                        </b-col>
                      </b-row>
                    </b-col>
                  </b-row>
                  <b-form-textarea id='agendaNotes' rows='8' max-rows='10' v-model='ship.agendaNotes'></b-form-textarea>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='text-right pt-2'>
                  Agenda Notes<br>
                  <i>(PDF Version)</i>
                </b-col>
                <b-col cols='10'>
                  <b-alert variant='warning' class='mb-2' show>
                    This field does NOT support HTML or variables. Text will be automatically centered.  Line breaks are recognized. Try not to
                    exceed 3 lines (space is limited!)
                  </b-alert>
                
                  <b-form-textarea id='agendaNotesPdf' rows='8' max-rows='10' v-model='ship.agendaNotesPdf'></b-form-textarea>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='text-right pt-2'>
                  Photography Request Header
                </b-col>
                <b-col cols='10'>
                <b-row class='w-100 my-2'>
                    <b-col cols='12'>
                      <b-row class='mb-2'>
                        <b-col cols='3'>
                          <b-form-select v-model='variable' @change="insertVariable('ship','photographyHeader')">
                            <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('sailing','photographyHeader')">
                            <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('guest','photographyHeader')">
                            <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('system','photographyHeader')">
                            <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                              :key="'variable-file-'+efId"
                              :value="'%emailFile_'+ef.fileId+'%'"
                            >
                              {{ef.fileTitle}} (Full URL)
                            </b-form-select-option>
                          </b-form-select>
                        </b-col>
                      </b-row>
                    </b-col>
                  </b-row>
                  <b-form-textarea id='photographyHeader' rows='8' max-rows='10' v-model='ship.photographyHeader'></b-form-textarea>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='text-right pt-2'>
                  Content Creation Header
                </b-col>
                <b-col cols='10'>  
                  <b-row class='w-100 my-2'>
                    <b-col cols='12'>
                      <b-row class='mb-2'>
                        <b-col cols='3'>
                          <b-form-select v-model='variable' @change="insertVariable('ship','ccHeader')">
                            <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('sailing','ccHeader')">
                            <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('guest','ccHeader')">
                            <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                          <b-form-select v-model='variable' @change="insertVariable('system','ccHeader')">
                            <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                              :key="'variable-file-'+efId"
                              :value="'%emailFile_'+ef.fileId+'%'"
                            >
                              {{ef.fileTitle}} (Full URL)
                            </b-form-select-option>
                          </b-form-select>
                        </b-col>
                      </b-row>
                    </b-col>
                  </b-row>              
                  <b-form-textarea id='ccHeader' rows='8' max-rows='10' v-model='ship.contentCreationHeader'></b-form-textarea>
                </b-col>
              </b-row>                       
            </b-tab>
            <b-tab title='Mail Templates'>
              <b-tabs class='admin-tabs'>
                <b-tab title='Template Design'>
                  <b-row class='w-100 my-2'>
                    <b-col cols='2'>
                      <b-form-select v-model='currentTemplate' :select-size='10'>
                        <b-form-select-option
                          v-for='(t,templateId) in templates'
                          :key="'template-list-id-'+templateId"
                          :value='templateId'
                        >
                          {{t.templateName}}
                        </b-form-select-option>
                      </b-form-select>
                      <b-button 
                        class='mt-2 micro-button' 
                        variant='primary'
                        @click="newTemplate"
                      >
                        New Template
                      </b-button>
                    </b-col>
                    <b-col cols='10' v-if='currentTemplate>-1'>
                      <div class='border rounded w-100 p-3'>
                        <b-row class='w-100 my-2'>
                          <b-col cols='2' class='left-col'>Template Name</b-col>
                          <b-col cols='4'>
                            <b-form-input v-model='template.templateName'></b-form-input>
                          </b-col>
                        </b-row>
                        <b-row class='w-100 my-2'>
                          <b-col cols='2' class='left-col'>Template Type</b-col>
                          <b-col cols='3'>
                            <b-form-select v-model='template.templateType'>
                              <b-form-select-option :value='0' disabled>Select Type...</b-form-select-option>
                              <b-form-select-option :value='1'>Header</b-form-select-option>
                              <b-form-select-option :value='2'>Body</b-form-select-option>
                              <b-form-select-option :value='3'>Footer</b-form-select-option>
                              <b-form-select-option :value='4'>Single Universal</b-form-select-option>
                            </b-form-select>
                          </b-col>
                        </b-row>
                        <b-row class='w-100 my-2'>
                          <b-col cols='2' class='left-col'>Plain Text</b-col>
                          <b-col cols='10'>
                          <b-row class='mb-2'>
                              <b-col cols='3'>
                                <b-form-select v-model='variable' @change="insertVariable('ship','textEditor')">
                                  <b-form-select-option disabled value=''>Ship Variables</b-form-select-option>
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
                                <b-form-select v-model='variable' @change="insertVariable('sailing','textEditor')">
                                  <b-form-select-option disabled value=''>Sailing Variables</b-form-select-option>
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
                                <b-form-select v-model='variable' @change="insertVariable('guest','textEditor')">
                                  <b-form-select-option disabled value=''>Guest Variables</b-form-select-option>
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
                                <b-form-select v-model='variable' @change="insertVariable('system','textEditor')">
                                  <b-form-select-option disabled value=''>Other Variables</b-form-select-option>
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
                                    :key="'variable-file-'+efId"
                                    :value="'%emailFile_'+ef.fileId+'%'"
                                  >
                                    {{ef.fileTitle}} (Full URL)
                                  </b-form-select-option>
                                </b-form-select>
                              </b-col>
                            </b-row>
                            <b-form-textarea id='textEditor' class='text-template' rows='15' v-model='template.templateDataText'></b-form-textarea>
                          </b-col>
                        </b-row>
                        <b-row class='w-100 my-2'>
                          <b-col cols='2' class='left-col'>HTML</b-col>
                          <b-col cols='10'>
                            <b-row class='mb-2'>
                              <b-col cols='3'>
                                <b-form-select v-model='variable' @change="insertVariable('ship','htmlEditor')">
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
                                <b-form-select v-model='variable' @change="insertVariable('sailing','htmlEditor')">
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
                                <b-form-select v-model='variable' @change="insertVariable('guest','htmlEditor')">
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
                                <b-form-select v-model='variable' @change="insertVariable('system','htmlEditor')">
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
                            <b-form-textarea id='htmlEditor' class='html-template' rows='15' v-model='template.templateDataHtml'></b-form-textarea>
                          </b-col>
                        </b-row>
                        <b-row class='my-2 w-100'>
                          <b-col cols='2'></b-col>
                          <b-col cols='10'>
                            <b-alert :variant='tErrVariant' class='my-2' show v-if='tErrText.length>0' v-html='tErrText'></b-alert>
                            </b-col>
                        </b-row>
                        <b-row class='my-2 w-100'>
                          <b-col cols='2'></b-col>
                          <b-col cols='10'>
                            <b-button variant='primary' @click='saveTemplate'>Save Template</b-button>
                            <b-button variant='danger' v-if='template.templateId' @click="deleteTemplate">Delete Template</b-button>                    
                          </b-col>
                        </b-row>
                      </div>
                    </b-col>
                  </b-row>
                </b-tab>
                <b-tab title='Testing'>
                  <div class='border rounded w-100 p-3'>

                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Select Single/Header</b-col>
                      <b-col cols='5'>
                        <b-form-select v-model='testHeader'>
                          <b-form-select-option :value='0'>Select Template</b-form-select-option>
                          <b-form-select-option
                            v-for='(t,tId) in templates'
                            :key="'test-header-id-'+tId"
                            :value='t.templateId'
                            v-if='t.templateType==1||t.templateType==4'
                          >
                            {{t.templateName}}
                          </b-form-select-option>
                        </b-form-select>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2' v-if='testTemplateType==1'>
                      <b-col cols='2' class='left-col'>Body</b-col>
                      <b-col cols='5'>
                        <b-form-select v-model='testBody'>
                          <b-form-select-option :value='0'>Select Body</b-form-select-option>
                          <b-form-select-option
                            v-for='(t,tId) in templates'
                            :key="'test-body-id-'+tId"
                            :value='t.templateId'
                            v-if='t.templateType==2'
                          >
                            {{t.templateName}}
                          </b-form-select-option>
                        </b-form-select>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2' v-if='testTemplateType==1'>
                      <b-col cols='2' class='left-col'>Footer</b-col>
                      <b-col cols='5'>
                        <b-form-select v-model='testFooter'>
                          <b-form-select-option :value='0'>Select Footer</b-form-select-option>
                          <b-form-select-option
                            v-for='(t,tId) in templates'
                            :key="'test-footer-id-'+tId"
                            :value='t.templateId'
                            v-if='t.templateType==3'
                          >
                            {{t.templateName}}
                          </b-form-select-option>
                        </b-form-select>
                      </b-col>
                    </b-row>

                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Simulate List</b-col>
                      <b-col cols='5'>
                        <b-form-select v-model='testList'>
                          <b-form-select-option :value='-1' disabled>Select List</b-form-select-option>
                          <b-form-select-option
                            v-for='(list,listId) in lists'
                            :key="'list-header-id-'+listId"
                            :value='listId'
                          >
                            {{list.listName}}
                          </b-form-select-option>
                        </b-form-select>
                      </b-col>
                    </b-row>

                    <b-row class='w-100 my-2' v-if='testList>-1'>
                      <b-col cols='2' class='left-col'>Simulate User</b-col>
                      <b-col cols='5'>
                        <b-alert variant='warning' show class='mb-2'>
                          This is JUST for simulation! The test email will <b>NOT</b> be sent to this user, it will 
                          simply use the data from this list/user to replace variables in the email template, allowing
                          you to see what the actual email will look like.
                        </b-alert>
                        <b-form-select v-model='testUser'>
                          <b-form-select-option :value='0' disabled>Select User</b-form-select-option>
                          <b-form-select-option
                            v-for='(user,uId) in lists[testList].listUsers'
                            :key="'list-user-id-'+uId"
                            :value='user.userId'
                          >
                            {{user.user.firstName}} {{user.user.lastName}}
                          </b-form-select-option>
                        </b-form-select>
                      </b-col>
                    </b-row>

                    
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Subject Test Template</b-col>
                      <b-col cols='5'>
                        <b-alert variant='info' class='my-2' show>In order to fully test this template, please associate it with a mailing type.  This will pull the subject line from the specified list and use it for testing.  
                          If there is no subject specified, the phrase "Template Test" will be used instead.
                        </b-alert>
                        <b-form-radio  v-model='testType' :value='0' name='testType'> Invite</b-form-radio>
                        <b-form-radio  v-model='testType' :value='1' name='testType'> Welcome Letter</b-form-radio>
                        <b-form-radio  v-model='testType' :value='2' name='testType'> Access Granted</b-form-radio>
                        <b-form-radio  v-model='testType' :value='3' name='testType'> Use "Template Test" plain text instead</b-form-radio>
                      </b-col>                      
                    </b-row>

                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'>Receiving Address</b-col>
                      <b-col cols='5'>
                        <b-form-input v-model='testEmail'></b-form-input>
                        <small><i>This is the email address that will actually receive the mail.</i></small>
                      </b-col>                      
                    </b-row>

                    <b-row class='w-100 my-2' v-if='testMsg.length>0'>
                      <b-col cols='2' class='left-col'></b-col>
                      <b-col cols='5'>
                        <b-alert show :variant='testVariant' v-if='testMsg.length>0' v-html='testMsg'></b-alert>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='2' class='left-col'></b-col>
                      <b-col cols='5'>
                        <b-button variant='primary' :disabled='sendingTest' size='sm' @click='sendTestMail(false)'>
                          <b-spinner v-if='sendingTest' small class='mr-2'></b-spinner>
                          Send Test Email
                        </b-button>
                        <b-button class="ml-2" variant='primary' size='sm' @click='sendTestMail(true)'>
                          <b-spinner v-if='sendingTest' small class='mr-2'></b-spinner>
                          Generate HTML
                        </b-button>
                      </b-col>
                    </b-row> 
                    <b-row class='w-100 my-2' v-if='returnHtml.length>0'>
                      <b-col cols='2' class='left-col'></b-col>
                      <b-col cols='10'>
                        <b-textarea readonly rows='20' v-model='returnHtml'></b-textarea>
                      </b-col>
                    </b-row>
                  </div>           
                </b-tab>              
              </b-tabs>
            </b-tab>          
            <b-tab title='Ship Files'>
              <b-row class='w-100 my-2'>
                <b-col cols='3'>
                  <b-form-select v-model='fileSelected' :select-size='30'>
                    <b-form-select-option
                      v-for='(f,fId) in files'
                      :key="'file-list-id-'+fId"
                      :value='fId'
                    >
                      {{f.fileTitle}} [{{f.fileId}}] ({{fileTypeTitle[f.fileType]}}) {{f.fileId==0?'*UNSAVED*':''}}
                    </b-form-select-option>
                  </b-form-select>
                  <b-button class='mt-2' variant='primary' size='sm' @click='newFile()'>Add File</b-button>
                </b-col>
                <b-col cols='9'>   
                  <b-alert variant='success' v-if='fileSaveSuccess' dismissible show>
                    File successfully saved!
                  </b-alert>         
                  <div v-if='fileSelected>-1' class='border rounded w-100 p-3'>
                    <b-row class='w-100 my-2'>
                      <b-col cols='3' class='left-col'>File Type</b-col>
                      <b-col cols='7'>
                        <b-form-select @change='checkTypeChange' v-model='files[fileSelected].fileType'>
                          <b-form-select-option value=''>Select a file type...</b-form-select-option>
                          <b-form-select-option value='dashboard'>Dashboard Module Icon</b-form-select-option>
                          <b-form-select-option value='headers'>Header Image</b-form-select-option>
                          <b-form-select-option value='icons'>Ship Icon</b-form-select-option>
                          <b-form-select-option value='logos'>Header Logo</b-form-select-option>
                          <b-form-select-option value='email'>Email Image</b-form-select-option>
                          <b-form-select-option value='system'>System Image</b-form-select-option>
                          <b-form-select-option value='pdf'>FAQ PDF</b-form-select-option>
                        </b-form-select>
                        <b-alert variant='warning' class='my-2' v-if='fileTypeCheckError.length>0' v-html='fileTypeCheckError' show>                      
                        </b-alert>
                        <b-alert show variant='info' class='my-2' v-if='files[fileSelected].fileType.length>0'>
                          <template v-if="files[fileSelected].fileType=='pdf'">
                            PDFs only
                          </template>
                          <template v-if="files[fileSelected].fileType=='dashboard'">
                            These are images used on the dashboard page to represent module icons, such as Agenda, Content
                            Creation, Immersions, and so on. This may be either a PNG or a JPG, and must be 
                            300px by 300px.
                          </template>
                          <template v-if="files[fileSelected].fileType=='headers'">
                            Header images appear at the top of every page for the dashboard and every module 
                            for the selected ship. For best results, these images should be JPG files, and must 
                            be 1700px wide by 610px tall.
                          </template>
                          <template v-if="files[fileSelected].fileType=='icons'">
                            Ship icons are images used to represent the ship on the front end welcome page (when 
                            a guest has multiple sailings and needs to choose a ship's dashboard) as well as in 
                            the CMS for selecting ship context. These images should be JPGs, and must be 
                            450px by 450px.
                          </template>
                          <template v-if="files[fileSelected].fileType=='logos'">
                            Header logos are overlayed on the header image, and usually displays the ship's name,
                            home port, and sailing date.  These images must be PNGs with a transparent background,
                            and must be 800px wide by 302px tall.
                          </template>
                          <template v-if="files[fileSelected].fileType=='email'">
                            These are images used for email templates. They may be either PNG or JPG images of 
                            any size, but the usual header image size is 768px wide by 879px tall.
                          </template>
                          <template v-if="files[fileSelected].fileType=='system'">
                            System images are not ship-specific like the other image types. These are used for non-ship related items, such as 
                            the default header that is displayed on the toolbox before a ship is selected.  These images are NOT available for use 
                            as dashboard icons, ship-specific headers, header logos, etc. Also, when ships are removed from the toolbox, these images 
                            will not be deleted.
                          </template>
                        </b-alert>
                      </b-col>
                    </b-row>

                    <b-row class='w-100 my-2' v-if='files[fileSelected].fileType.length>0'>
                      <b-col cols='3' class='left-col'>File Upload</b-col>
                      <b-col cols='9'>
                        <div v-if='files[fileSelected].fileId>0' class='border rounded my-2 p-2'> 
                          Current file: <b>{{files[fileSelected].filePathName}}</b>
                          <div v-if="files[fileSelected].fileType!='pdf'" :class="'my-2 ' + (previewDark?'dark-preview':'')">
                            
                            <b-img :src="'$root/'+files[fileSelected].fileFullPath" style="max-height: 300px; max-width: 100%;"></b-img>
                          </div>
                          <div v-else>
                            <i>Previews not available for PDFs</i>
                          </div>
                          <b-form-checkbox v-if="files[fileSelected].fileType!='pdf'"  v-model='previewDark' :value='true' :unchecked-value='false'> Darken Background</b-form-checkbox><br>

                          To replace this file, upload a new one. Otherwise, leave the file upload field below blank to keep this image.
                        </div>
                        
                        <b-form-file
                          v-model='fileUpload'
                          :accept="files[fileSelected].fileType=='pdf'?'.pdf':'.jpg, .png'"
                          :placeholder="'Drop file here or click to select... '+(files[fileSelected].fileType=='pdf'?'(*.pdf)':'(*.png, *.jpg)')"
                          drop-placeholder="Drop file here!"
                          :disabled='uploading'
                        ></b-form-file>
                        <b-spinner small class='my-2' v-if='uploading'></b-spinner>
                        <b-alert variant='danger' show v-if='fileError' class='my-2'>
                          A file with this file name already exists for this file type.  If you continue, it will be overwritten.  Are you 
                          sure you want to override <b>{{files[fileSelected].fileType}}/{{fileConflict}}</b>? This will be a permanent,
                          irreversible action. <a href="#" @click='previewConflict=true'>Preview Existing Image</a> 
                          <b-button class='micro-button ml-3' variant='danger' @click='fileError=false;'>Overwrite Existing Image</b-button>
                        </b-alert>
                        <b-alert variant='success' show v-if='fileSuccess' class='my-2'>
                          <b-icon variant='success' icon='folder-check' scale='1.5' class='mr-3'></b-icon> File selected does not conflict with any 
                          existing files of this type! You may continue and use this image.
                        </b-alert>
                        <b-modal v-model='previewConflict' title='Preview Existing Image' size='lg' ok-only>
                          <div>
                            <b-img style='max-width: 100% !important;' :src="'$root'+fileConflictPath"></b-img>
                            <b-row class='my-2 w-100 '>
                              <b-col cols='3' class='left-col'>Path:</b-col>
                              <b-col cols='9'>
                                <b-form-input disabled :value="'$root'+fileConflictPath"></b-form-input>
                              </b-col>
                            </b-row>
                          </div>                      
                        </b-modal>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2' v-if='files[fileSelected].fileType.length>0'>
                      <b-col cols='3' class='left-col'>File Title</b-col>
                      <b-col cols='9'>
                        <b-form-input @focus="\$event.target.select()" class='mb-2' v-model='files[fileSelected].fileTitle'></b-form-input>
                        <small><i>This is just a reference name. It should be a meaningful title to help you find it later. It
                          must be a unique name, regardless of file type. You cannot use the default name "New File".
                        </i></small>
                        <b-alert variant='danger' v-if='fileTitleError' class='my-2' show>
                          This file title already exists!  You will need to select a unique title for this file.
                        </b-alert>
                      </b-col>
                    </b-row>

                    <b-row class='w-100 my-2' v-if='files[fileSelected].fileType.length>0'>
                      <b-col cols='3'></b-col>
                      <b-col cols='9'>
                        <b-button variant='primary' :disabled='!filePass || fileSaving' size='sm' class='my-2' @click='saveFile'>
                          <b-spinner small class='mr-2' v-if='fileSaving'></b-spinner>
                          <template v-if='files[fileSelected].fileId==0'>Create File</template>
                          <template v-else>Update File</template>
                        </b-button>
                        <b-button variant='secondary' size='sm' @click='fileCancel'>Cancel</b-button>
                        <b-button variant='danger' v-if='files[fileSelected].fileId>0' size='sm' @click='fileDeleteConfirm=true'>Delete File</b-button>
                        <b-alert variant='danger' show v-model='fileDeleteConfirm' class='my-2'>
                          Deleting files is a risky business! Are you absolutely SURE you want to delete this file? If it is 
                          being referenced anywhere, it will result in broken image links. This action is not reversible!!
                          <div class='mt-2'>
                            <b-button class='micro-button' variant='danger' @click='deleteFile'>Yes, I am Sure: DELETE FILE</b-button>
                            <b-button class='micro-button' variant='primary' @click='fileDeleteConfirm=false'>No, Keep File</b-button>
                          </div>
                        </b-alert>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2' v-else>
                      <b-col cols='2'></b-col>
                      <b-col cols='10'>
                      <b-button variant='secondary' size='sm' @click='fileCancel'>Cancel</b-button>
                      </b-col>
                    
                    </b-row>
                  </div>
                  <b-alert :variant='fileVariant' show v-if='fileMsg.length>0' class='my-2' v-html='fileMsg'></b-alert>
                </b-col>
              </b-row>
            </b-tab>
            <b-tab title='Locations'>
              <b-row class='w-100'>
                <b-col cols='3'>
                  <b-form-select :disabled='leSelectedLoc>-1' v-model='leSelectedLoc' :select-size='20'>
                    <b-form-select-option
                      v-for='(l,lId) in locations'
                      :key="'location-tab-id-'+lId"
                      :value='lId'
                    >
                      {{l.locationName}}
                    </b-form-select-option>                    
                  </b-form-select>
                  <b-button :disabled='leSelectedLoc>-1' class='mt-2' variant='primary' size='sm' @click='leAddNewLoc'>New Location</b-button>                  
                </b-col>
                <b-col cols='9'>
                  <div class='border p-2' v-if='leSelectedLoc>-1'>
                    <b-row class='w-100'>
                      <b-col cols='2' class='left-col'>Location Name</b-col>
                      <b-col cols='6'>
                        <b-form-input v-model='locations[leSelectedLoc].locationName'></b-form-input>
                      </b-col>
                    </b-row>  
                    <b-row class='w-100 my-2'>
                      <b-col cols='2'></b-col>
                      <b-col cols='10'>
                        <b-alert show v-if='leMsg.length>0' v-html='leMsg' class='my-2' :variant='leVariant'></b-alert>
                        <b-row class='w-100'>
                          <b-col cols='8'>
                            <b-button :disabled='leProcessing' variant='success' size='sm' @click='leUpdate'>
                              <b-spinner small v-if='leProcessing' class='mr-2'></b-spinner>
                              <span v-if='locations[leSelectedLoc].locationId==0'>Create</span>
                              <span v-else>Update</span> Location
                            </b-button>
                            <b-button variant='secondary' size='sm' @click='leClear'>Cancel</b-button>
                          </b-col>
                          <b-col cols='4' class='text-right'>
                            <b-button variant='danger' size='sm' @click='leDelete' v-if='locations[leSelectedLoc].locationId>0'>Delete</b-button>
                          </b-col>
                        </b-row>
                      </b-col>
                    </b-row>                    
                  </div>
                </b-col>
              </b-row>
            </b-tab>
          </div>
        </b-tabs>
        <b-alert :variant='msgVariant' v-if='msgText.length>0' show class='my-2' v-html='msgText'></b-alert>
        <b-button :disabled='updating' class='my-3' @click='updateShip' variant='primary'>
          <b-spinner small v-if='updating' class='mr-2'></b-spinner>
          <template v-if='ship.shipId==0'>Create</template>
          <template v-else>Update</template>
          Ship
        </b-button>
        <b-button v-if="ship.shipId>0" variant='danger' @click='deleteConfirm=true'>
          Delete Ship
        </b-button>
        <b-alert variant='danger' v-if='deleteConfirm' show class='my-2 pt-4'>        
          <b-icon scale='2' icon='exclamation-diamond-fill' variant='danger' class='mr-2'></b-icon>
          <b style='font-size: 1.5em;'>DANGER!</b>
          <hr>
          If you continue, this ship will be <b>permanently and irreversibly</b> deleted.  This may have several unintended 
          consequences for other data in the toolbox.  In addition to the ship being deleted, the following actions will also 
          occur:
          <ul class='my-2'>
            <li>All events for this ship will be deleted</li>
            <li>All lists assigned to this ship's sailings will be deleted</li>
            <li>All immersions, agendas, etc. for all lists for this ship will be deleted</li>
            <li>All RSVP data for all guests sailing on this ship will be deleted</li>
            <li>All email templates created for this ship will be deleted</li>
            <li>All files for this ship will be permanently removed</li>            
          </ul>
          Are you <b><u><i>ABSOLUTELY CERTAIN</i></u></b> that you want to proceed? If so, please enter your password below to 
          reveal the final confirmation button. You will NOT receive another warning or confirmation after you click that 
          button!  *PROCEED WITH CAUTION!* 
          <!-- <b-form-checkbox v-model='deleteSafe' :value='true' :unchecked-value='false'> Check this box to reveal the "Confirm Delete" button.</b-form-checkbox> -->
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
            <b-icon icon='check-circle-fill' scale='2' class='mr-2' variant='primary'></b-icon> Password confirmed! You may delete this ship by clicking
            the "Confirm Delete Ship" button below:
          </b-alert>
          <div class='my-3'>
            <b-button variant='success' @click='deleteConfirm=false'>Do not delete this ship</b-button>
            <b-button variant='danger' @click='deleteShip' v-if='deleteSafe'>
              <b-icon icon='exclamation-triangle-fill' class='mr-2'></b-icon> Confirm Delete Ship
            </b-button>
          </div>
        </b-alert>
      </div>


      
      <script src="$root/include/colors.js"></script>
      <script>
        jscolor.presets.default = {
          required:false,
          format:'hex'
        };

        new Vue({
          el:'#app',
          data:{
            varSelected:'',
            fileTypeTitle:{
              dashboard:'Dashboard Module Icon',
              headers:'Header Image',
              icons:'Ship Icon',
              logos:'Header Logo',
              email:'Email Image',
              system:'*Global System File',
              pdf:'PDF'
            },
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
                {v:'%prName%',label:'Contact Name (Primary) '},
                {v:'%prEmail%',label:'Contact Email (Primary)'},
                {v:'%prPhone%',label:'Contact Phone (Primary)'},
                {v:'%prNameSecondary%',label:'Contact Name (Secondary) '},
                {v:'%prEmailSecondary%',label:'Contact Email (Secondary)'},
                {v:'%prPhoneSecondary%',label:'Contact Phone (Secondary)'},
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
            returnHtml:'',
            action:'$action',
            shipId:$shipId,
            tabIndex:$tabIndex,
            ships:$ships,
            ship:$ship,
            updating:false,
            msgText:'',
            msgVariant:'',
            folderChecked:false,
            folderValid:false,
            files:$files,
            updating:false,
            deleteConfirm:false,
            deleteSafe:false,
            deleting:false,
            password:'',
            testType:0,
            passwordFailed:false,
            immersions:$immersions,
            selectedImmersion:-1,
            locations:$locations,
            newLocation:'',
            editLoc:0,
            immText:'',
            immVariant:'',
            updatingImm:false,   
            lastTime:'',
            immDeleteWarn:false,
            currentImmersion:{},
            irDataSelected:-1,
            templates:$templates,
            currentTemplate:-1,
            currentTest:-1,
            testHeader:0,
            testBody:0,
            testFooter:0,
            testMsg:'',
            testVariant:'',
            testList:-1,
            testUser:0,
            inviteConfirm:false,
            sendingTest:false,
            tErrText:'',
            tErrVariant:'',
            listTitles:[],
            testEmail:'{$Core->emailAddress}',
            lists:$lists,
            fileUpload:[],
            fileSelected:-1,
            files:$files,
            uploading:false,
            fileVariant:'',
            fileMsg:'',
            fileError:false,
            fileConflict:'',
            fileConflictPath:'',
            fileSuccess:false,
            fileTitleError:false,
            fileSaving:false,
            fileSaveSuccess:false,
            fileTypeCheckError:'',
            fileDeleteConfirm:false,
            previewConflict:false,
            fileTmpName:'',
            fileTmpFile:'',
            acl:$acl,
            leAddNew:false,
            leTempLoc:{
              locationId:0,
              locationName:''
            },
            oldLoc:'',
            leProcessing:false,
            leMsg:'',
            leVariant:'',
            leSelectedLoc:-1,
            previewDark:false,
            immNewCurrent:{},
            immNewSelected:-1,
            immNewEditing:false,
            immLock:$immLock,
            confirmForce:false
          },
          beforeMount() {
            // this.handler =  function (e) {
            //   // Cancel the event
            //   e.preventDefault(); 
            //   // Chrome requires returnValue to be set
            //   this.leaveWarning=true;
            //   e.returnValue = '';
            // }.bind(this);
            // window.addEventListener('beforeunload',this.handler);

    
          },
          methods:{

            lockImmersions(){

              axios.post('$router',{
                action:'LockImmersions',
                route:'acp',
                shipId:this.shipId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.immLock={
                    by:data.lockedBy,
                    expires:data.lockExpires,
                    locked:true,
                    myLock:true
                  };
                  if(data.extended){
                    this.\$bvModal.msgBoxOk(
                      'Immersions will remain locked until '+data.lockExpires
                    ,                  
                    {
                      title:'Immersion Editor',
                      headerClass: 'p-2 border-bottom-0',
                      footerClass: 'p-2 border-top-0',
                      buttonSize:'sm'
                    });  
                  }
                }else{
                  this.immLock={
                    by:data.lockedBy,
                    expires:data.lockExpires,
                    locked:true,
                    myLock:false
                  };
                  this.\$bvModal.msgBoxOk(
                    'Oops! Sorry, but we cannot lock immersions for editing for you. '+
                    'Since you loaded this page, immersions have been locked by '+data.lockedBy +
                    ' and this lock will expire automatically (if not removed by the owner) on ' +
                    data.lockExpires
                  ,                  
                  {
                    title:'Immersion Editor',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });   
                }
              });
            },
            unlockImmersions(){
              if(this.immLock.myLock){
                axios.post('$router',{
                  action:'UnlockImmersions',
                  route:'acp',
                  shipId:this.shipId                  
                }).then(response=>{
                  var data=response.data;
                  if(data.result==1){
                    this.immLock={
                      by:'',
                      expires:'',
                      locked:false,
                      myLock:false
                    }
                  }
                })
              }
            },
            forceUnlockImmersions(){

                axios.post('$router',{
                  action:'UnlockImmersions',
                  route:'acp',
                  shipId:this.shipId,
                  forced:1
                }).then(response=>{
                  var data=response.data;
                  if(data.result==1){
                    this.immLock={
                      by:'',
                      expires:'',
                      locked:false,
                      myLock:false
                    }
                  }
                })
            },
            immNewSetData(){

            },
            immNewUpdate(){

            },
            immNewDelete(){
              
            },
            leDelete(){
              this.\$bvModal.msgBoxConfirm(
                'Are you absolute sure you want to delete this location? If it is in use, this will cause errors. This cannot be undone!',
                {
                  title:'Location Manager',
                  okVariant:'warning',
                  okTitle:'Yes',
                  cancelVariant:'secondary',
                  cancelTitle:'No',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                }
              ).then(value=>{
                if(value){
                  axios.post('$router',{
                    action:'DeleteLocation',
                    route:'ship',
                    shipId:this.shipId,
                    locationId:this.locations[this.leSelectedLoc].locationId
                  }).then(response=>{
                    var data=response.data;
                    if(data.result==1){
                      this.leSelectedLoc=-1;
                      this.locations=data.locations;
                      this.\$bvModal.msgBoxOk(
                        'Location successfully deleted!'
                      ,                  
                      {
                        title:'Location Editor',
                        headerClass: 'p-2 border-bottom-0',
                        footerClass: 'p-2 border-top-0',
                        buttonSize:'sm'
                      });             
                    }
                    this.leProcessing=false;
                  });
                }
              });
            },
            leUpdate(){
              var loc=this.locations[this.leSelectedLoc];
              var err='';
              this.leMsg="";

              if(loc.locationName.length==0){
                err='Location name cannot be blank.';
              }else if(loc.locationName.toLowerCase()=='new location'){
                err='You cannot use the default name of "New Location"'
              }else{
                for(var a=0;a<this.locations.length;a++){
                  if(a!=this.leSelectedLoc){
                    if(this.locations[a].locationName.toLowerCase()==loc.locationName.toLowerCase()){
                      err='Location name cannot be a duplicate of an existing location!';
                    }
                  }
                }
              }

              if(err.length>0){
                this.leMsg="Location could not be "+(loc.locationId==0?'created':'updated')+
                  " due to the following error: <ul class='my-2'><li>"+err+"</li></ul>";
                this.leVariant='danger';
                return;
              }

              this.leProcessing=true;
              var isNew=false;
              if(loc.locationId==0){
                isNew=true;
              }
              axios.post('$router',{
                action:'UpdateLocation',
                route:'ship',
                locationId:loc.locationId,
                locationName:loc.locationName,
                shipId:this.shipId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.leSelectedLoc=-1;
                  this.locations=data.locations;
                  this.\$bvModal.msgBoxOk(
                    'Location successfully '+(isNew?'created':'updated')+'!'
                  ,                  
                  {
                    title:'Location Editor',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });             
                }
                this.leProcessing=false;
              });

              },
              getLocs(){
              axios.post('$router',{
                action:'GetLocations',
                route:'ship',
                shipId:this.shipId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.locations=data.locations;
                }
              })
              },
              leClear(){
              var refresh=true;
              if(this.locations[this.leSelectedLoc].locationId==0){
                this.locations.splice(this.leSelectedLoc,1);
                refresh=false;
              }
              this.leSelectedLoc=-1;
              if(refresh){
                this.getLocs();
              }
              },
              leAddNewLoc(){
              this.locations.push({
                locationId:0,
                locationName:'New Location'
              });
              this.leSelectedLoc=this.locations.length-1;
              },
            deleteTemplate(){
              this.\$bvModal.msgBoxConfirm(
                'Are you absolute sure you want to delete this template? This cannot be undone!',
                {
                  title:'Ship Template Manager',
                  okVariant:'warning',
                  okTitle:'Yes',
                  cancelVariant:'secondary',
                  cancelTitle:'No',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                }
              ).then(value=>{
                if(value){
                  var template=this.templates[this.currentTemplate];
                  axios.post('$router',{
                    action:'DeleteTemplate',
                    route:'acp',
                    templateId:template.templateId,
                    shipId:this.shipId
                  }).then(response=>{
                    var data=response.data;
                    if(data.result==1){
                      var loc=this.currentTemplate;
                      this.currentTemplate=-1;
                      this.templates.splice(loc,1);
                      this.\$bvModal.msgBoxOk(
                      'Template was successfully deleted!'
                      ,                  
                      {
                        title:'Ship Template Manager',
                        headerClass: 'p-2 border-bottom-0',
                        footerClass: 'p-2 border-top-0',
                        buttonSize:'sm'
                      });
                    }
                  })
                }
              });                                      
            },
            filterAcl(cat,item){
              return testAcl(this.acl, cat, item);
            },
            deleteFile(){
              var file=this.files[this.fileSelected];
              axios.post('$router',{
                action:'DeleteFile',
                route:'files',
                fileId:file.fileId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.fileDeleteConfirm=false;
                  var index=this.fileSelected;
                  this.fileSelected=-1;
                  this.files.splice(index, 1);
                  
                }
              })
            },
            saveFile(){
              var file=this.files[this.fileSelected];

              axios.post('$router',{
                action:'FileSave',
                route:'files',
                fileType:file.fileType,
                shipId:this.ship.shipId,
                shipFolder:this.ship.shipData.folder,
                fileId:file.fileId,
                fileTitle:file.fileTitle,
                filePathName:file.filePathName,
                fileFullPath:file.fileFullPath,
                shipId:file.shipId,
                fileTmpFile:this.fileTmpFile,
                fileTmpName:this.fileTmpName
              }).then(response=>{
                var data=response.data;                  
                if(data.result==1){
                  this.fileUpload=[];
                  this.files[this.fileSelected].fileId=data.fileId;
                  this.files[this.fileSelected].fileFullPath="";
                  this.files[this.fileSelected].fileFullPath=data.fileFullpath;
                  this.files[this.fileSelected].filePathName=data.filePathName;
                  this.fileTmpName="";
                  this.fileTmpFile="";
                  this.fileVariant='';
                  this.fileMsg='';
                  this.fileSaveSuccess=true;
                  this.fileConflictPath='';
                  this.fileConflict='';
                  this.previewConflict=false;
                  this.fileSuccess=false;
                  
                  setTimeout(function(){
                    this.fileSaveSuccess=false;
                  }.bind(this),3000);
                }else{

                }
                this.fileSaving=false;
              })   
            },
            checkTypeChange(){
            
              var file=this.files[this.fileSelected];
              if(file.fileId==0){
                return;
              }
              this.fileTypeCheckError="";
              axios.post('$router',{
                action:'CheckTypeChange',
                route:'files',
                fileId:file.fileId,
                newType:file.fileType,
                shipFolder:this.ship.shipData.folder
              }).then(response=>{
                var data=response.data;
                if(data.result!=1){
                  this.fileTypeCheckError=data.msg;
                }
              })
            },
            checkFile(){
              if(this.fileSaveSuccess){
                return;
              }
              if(this.fileSelected==-1){
                return;
              }
              var file=this.files[this.fileSelected];
              if(file.fileId>0 && this.fileUpload && this.fileUpload.length==0){
                this.checkTypeChange();
                return;
              }
              if(this.fileUpload!=null){
                if(this.fileUpload.length==0){                
                  return;
                }
                this.uploading=true;
                this.uploadError="";     
                this.fileError=false; 
                this.fileConflict="";
                this.fileConflictPath="";     
                this.fileSuccess=false;     
                
                var formData=new FormData();
                var fileUpload=this.fileUpload;

                if(fileUpload!=null){
                  if(fileUpload.name){               
                    formData.append('file[]',fileUpload);
                  }
                }

                formData.append('action','FileCheck');
                formData.append('route','files');
                formData.append('fileType',file.fileType);
                formData.append('shipId',this.ship.shipId);
                formData.append('shipFolder',this.ship.shipData.folder);
                
                axios.post('$router',formData,{
                  headers: { 'content-type': 'application/x-www-form-urlencoded' }
                }).then(response=>{
                  var data=response.data;                  
                  this.fileTmpName=data.tmpName;
                  this.fileTmpFile=data.tmpFile;
                  if(data.result==1){
                    this.fileSuccess=true;
                  }else{
                    this.fileError=true;
                    this.fileConflict=data.conflict;
                    this.fileConflictPath=data.path;                
                  }
                  this.uploading=false;
                })              
              }
            },
            newFile(){
              for(var a=0;a<this.files.length;a++){
                if(this.files[a].fileTitle.toLowerCase()=='new file'){
                  return;
                }
              }
              this.files.push({
                fileTitle:'New File',
                fileType:'',
                filePathName:'',
                fileFullPath:'',
                shipId:this.ship.shipId,
                fileId:0
              });
              this.fileSelected=this.files.length-1;
            },

            fileCancel(){
              var fs=this.fileSelected;
              var file=this.files[fs];
              this.fileSelected=-1;
              if(file.fileId==0){
                this.files.splice(fs,1);
              }
            },

            newIrTopic(){                          
              this.ship.irData.push({
                title:'New Topic',
                text:''
              });
              this.irDataSelected=this.ship.irData.length-1;
            },
            deleteIrTopic(){
              var i=this.irDataSelected;
              this.irDataSelected=-1;
              this.ship.irData.splice(i,1);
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

            deleteShip(){
              // this.deleteConfirm=false;
              // this.deleteSafe=false;
              // this.deleting=true;
              axios.post('$router',{
                route:'ship',
                action:'DeleteShip',
                shipId:this.ship.shipId,
                folder:this.ship.shipData.folder
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.\$bvModal.msgBoxOk(
                    'This ship has been successfully deleted! You will now be returned to the CMS.'
                  ,                  
                  {
                    title:'Ship Delete',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }).then(btn=>{
                    window.open('$root/cms','_self');
                  });  
                }
              })
            },

            updateShip(){
              this.msgVariant="";
              this.msgText="";
              var errs=[];
              var ship=this.ship;
              var colorReg=/#[0-9A-Za-z]{6}/g;
              if(ship.shipName.length==0){
                errs.push('Ship name required');
              }
              if(ship.shipData.folder.length!=2){
                errs.push('Ship folder must be exactly 2 lowercase letters only');
              }else if(!this.folderValid && this.folderChecked){
                errs.push('The folder you specified is already in use. Please select a different folder designation')
              }
              if(!colorReg.test(ship.shipData.adminColor)){
                errs.push('CMS Header Color is required.');
              }

              if(errs.length>0){
                var msg="Ship could not be "+(ship.shipId==0?'created':'updated')+" due to the following error"+
                (errs.length==1?'':'s')+":<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  msg+="<li>"+errs[a]+"</li>";
                }
                msg+="</ul>Please correct the error"+(errs.length==1?'':'s')+" listed above, and try again.";
                this.msgVariant='danger';
                this.msgText=msg;
                return;
              }
              // this.updating=true;
              axios.post('$router',{
                action:'SaveShip',
                route:'ship',
                ship:ship
              }).then(response=>{
                var data=response.data;
                if(data.result==1){                  
                  this.msgVariant='success';
                  this.msgText="Ship was successfully "+
                    (ship.shipId==0?'created':'updated')+"!";
                  
                  if(ship.shipId==0){
                    window.open('$root/cms/ship/edit/'+data.shipId,'_self');
                  }
                  this.ship.shipId=data.shipId;
                  
                  this.action='edit';
                  setTimeout(function(){
                    this.msgText="";
                  }.bind(this),3000);
                }
                // window.open('$root/cms/ship/edit/'+data.shipId,'_self');
              });
            },
            checkFolder(){
              var folder=this.ship.shipData.folder;
              
              this.ship.shipData.folder=folder.toLowerCase().substring(0,2).replace(/[^a-z]/g,'');
              this.folderValid=false;
              this.folderChecked=false;
              if(folder.length==2){
                axios.post('$router',{
                  action:'CheckFolder',
                  route:'ship',
                  folder:folder
                }).then(response=>{
                  var data=response.data;
                  this.folderChecked=true;
                  if(data.result==1){
                    this.folderValid=true;
                  }else{
                    if(data.match==this.ship.shipId && this.shipId>0){
                      this.folderChecked=false;
                    }
                  }
                })
              }
            },
            locationById(id){
              for(var a=0;a<this.locations.length;a++){
                if(this.locations[a].locationId==id){
                  return this.locations[a].locationName;
                }
              }
            },
            deleteLocation(){
              this.\$bvModal.msgBoxConfirm(
              'Are you sure you want to delete this location? '+
              'WARNING: If this location is in use, it will result in errors!',
                {
                  title:'Confirm Location Delete',
                  okVariant:'warning',
                  okTitle:'Yes',
                  cancelVariant:'secondary',
                  cancelTitle:'No',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                }
              ).then(value=>{
                if(value){
                  axios.post('$router',{
                    action:'DeleteLocation',
                    route:'agenda',
                    locId:this.currentImmersion.location
                  }).then(response=>{
                    var data=response.data;
                    if(data.result==1){
                      var oldId=this.currentImmersion.location;
                      this.currentImmersion.location=0;
                      for(var a=0;a<this.locations.length;a++){
                        if(this.locations[a].locationId==oldId){
                          this.locations.splice(a,1);
                          break;
                        }
                      }                      
                    }
                  });                  
                }
              });
            },
            editLocation(locId, editLoc){
              // var newLoc=locId==0?this.newLocation:this.locations[locId];
              var newLoc=this.newLocation;
              if(newLoc.length==0){
                this.\$bvModal.msgBoxOk(
                  'Location cannot be blank!'
                ,                  
                {
                  title:'Location Editor',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                });
                return;
              }
              axios.post('$router',{
                action:'EditLocation',
                route:'agenda',
                locId:locId,
                editLoc:editLoc,
                shipId:this.shipId,
                newLoc:newLoc,
                isShip:1
              }).then(response=>{
                var data=response.data;
                var msg=data.msg;
                if(data.result==1){
                  //Update location array
                  var locationId=parseInt(data.locId);
                  if(editLoc==1){
                    //Create
                    this.locations.push({
                      locationId:parseInt(locationId),
                      locationName:newLoc
                    });
                    this.locations.sort((a,b)=>{
                      var a=a.locationName.toLowerCase();
                      var b=b.locationName.toLowerCase();
                      if(a>b){
                        return 1;
                      }
                      if(b>a){
                        return -1;
                      }
                      return 0;
                    });
                    this.currentImmersion.location=locationId;
                  }
                  for(var a=0;a<this.locations.length;a++){
                    if(this.locations[a].locationId==locationId){
                      this.locations[a].locationName=newLoc;
                      this.currentImmersion.location=locationId;
                      break;
                    }
                  }
                  this.editLoc=0;
                  this.newLocation="";
                }
                this.\$bvModal.msgBoxOk(
                data.msg,
                {
                  title:'Location Editor',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                });
              })
            },
            // moveUp(){
            //   var oldIndex=this.currentImmersion.order;
            //   var newIndex=oldIndex-1;
            //   var imm=this.immersions.immersionData;
            //   for(var a=0;a<imm.length;a++){
            //     if(imm[a].order==newIndex){
            //       imm[a].order=oldIndex;
            //       this.immersions.immersionData[a].order=oldIndex;
            //       this.currentImmersion.order=newIndex;
            //       break;
            //     }              
            //   }
            //   this.selectedImmersion=newIndex;
            // },
            // moveDown(){
            //   var oldIndex=this.currentImmersion.order;
            //   var newIndex=oldIndex+1;
            //   var imm=this.immersions.immersionData;
            //   for(var a=0;a<imm.length;a++){
            //     if(imm[a].order==newIndex){
            //       imm[a].order=oldIndex;
            //       this.immersions.immersionData[a].order=oldIndex;
            //       this.currentImmersion.order=newIndex;
            //       break;
            //     }              
            //   }
            //   this.selectedImmersion=newIndex;
            // },
            locationById(id){
              for(var a=0;a<this.locations.length;a++){
                if(this.locations[a].locationId==id){
                  return this.locations[a].locationName;
                }
              }
            },    
            createImmersion(){

              this.immersions.immersionData.push({
                id:-1,
                details:'',
                capacity:0,
                editEndDate:'',
                editEndTime:'',
                editStartDate:'',
                editStartTime:'',
                location:0,
                title:'',
                titleNoHtml:'',                
                fTime:''
              });              
              this.selectedImmersion=this.immersions.immersionData.length-1;
            },
            updateImmersion(){
              this.immText="";
              var errs=[];
              var imm=this.currentImmersion;
              var startDate;
              var endDate;
              if(imm.title.length==0){
                errs.push('Title is required');
              }
              if(imm.details.length==0){
                errs.push('Details are required');
              }
              startDate=new Date(imm.editStartDate+' '+imm.editStartTime);
              endDate=new Date(imm.editEndDate+' '+imm.editEndTime);
              if(startDate=="Invalid Date"){
                errs.push('Start date/time not valid');
              }              
              if(!endDate=="Invalid Date"){
                errs.push('Start date/time not valid');
              }
              if(startDate>=endDate){
                errs.push('Start date/time must be earlier than end date/time');
              }
              if(errs.length>0){
                this.immText="Immersion cannot be "+
                  (imm.id==-1?'created':'updated')+ "due to the following "+
                  "error"+(errs.length==1?'':'s')+":<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  this.immText+="<li>"+errs[a]+"</li>";
                }
                this.immText+="</ul>Please correct the error"+
                  (errs.length==1?'':'s')+" and try again!";
                this.immVariant='warning';
                return;
              }
              
              if(this.currentImmersion.id==-1){
                var newId=0;
                var imm=this.immersions.immersionData;
                for(var a=0;a<imm.length;a++){
                  if(imm[a].id>newId){
                    newId=imm[a].id;
                  }
                }
                newId++;
                this.currentImmersion.id=newId;
              }

              this.currentImmersion.timeStart=this.currentImmersion.editStartDate+' '+this.currentImmersion.editStartTime;
              this.currentImmersion.timeEnd=this.currentImmersion.editEndDate+' '+this.currentImmersion.editEndTime;
              this.updatingImm=true;
              this.immersions.immersionData[this.selectedImmersion]=this.currentImmersion;
              this.immersions.immersionData[this.selectedImmersion].titleNoHtml=this.currentImmersion.title.replace(/(<([^>]+)>)/gi, ""); 
              axios.post('$router',{
                action:'UpdateImmersion',
                route:'ship',
                shipId:this.ship.shipId,
                immersion:this.immersions.immersionData,
                immId:this.immersions.immId,
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.\$bvModal.msgBoxOk(
                    'Immersion data successfully saved.'
                  ,                  
                  {
                    title:'Immersions',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });                   
                  this.cancelImmersion();
                }else{
                  this.immLock={
                    by:data.lockedBy,
                    expires:data.lockExpires,
                    locked:true,
                    myLock:false
                  };
                  this.\$bvModal.msgBoxOk(
                    'Immersion could not be saved for the following reason: '+data.msg
                  ,                  
                  {
                    title:'Immersions',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }); 
                }
                this.updatingImm=false;
              })
            },
            deleteImmersion(){
              var immIndex=this.selectedImmersion;
              this.immersions.immersionData.splice(immIndex,1);
              this.selectedImmersion=-1;
              axios.post('$router',{
                action:'UpdateImmersion',
                route:'ship',
                shipId:this.ship.shipId,
                immersion:this.immersions.immersionData,
                immId:this.immersions.immId,
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.\$bvModal.msgBoxOk(
                    'Immersion successfully deleted.'
                  ,                  
                  {
                    title:'Immersions',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }); 
                }
                this.updatingImm=false;
              })
            },
            cancelImmersion(){
              if(this.currentImmersion.id==-1){
                this.immersions.immersionData.splice(this.selectedImmersion,1);
              }
              this.immDeleteWarn=false;
              this.selectedImmersion=-1;
              this.currentImmersion={};
            },
            updateHeaderAllowance(){
              axios.post('$router',{
                action:'UpdateHeaderAllowance',
                route:'ship',
                shipId:this.ship.shipId,
                immHeader:this.immersions.header,
                selectionType:this.immersions.selectionType
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.\$bvModal.msgBoxOk(
                    'Header and selection allowance successfully updated'
                  ,                  
                  {
                    title:'Immersions',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }); 
                }
              })
            },
            reflectDateTime(){
              if(this.selectedImmersion>-1){
                var ci=Object.assign({},this.currentImmersion);  
                if(ci.editStartTime.length>0 && this.lastTime!=ci.editStartTime && ci.timeEnd==""){
                  var st=ci.editStartTime.split(':');
                  var h=st[0];
                  if(h==23){
                    h=0;
                  }else{
                    h++;
                  }
                  var newTime=h.toString()+':'+st[1].toString()+':00';
                  this.currentImmersion.editEndTime="";
                  this.currentImmersion.editEndTime=newTime;
                  this.lastTime=ci.editStartTime;                  
                }          
                if(ci.editStartDate.length>0){
                  this.currentImmersion.editEndDate=null;
                  this.currentImmersion.editEndDate=ci.editStartDate;
                }  
              }
            },

            sendTestMail(htmlOnly){
              this.testMsg='';              
              var errs=[];

              if(this.testHeader==0){
                errs.push('Header template required');
              }
              if(this.testTemplateType==1){
                if(this.testBody==0){
                  errs.push('For sectional templates, a body template is required');
                }
                if(this.testFooter==0){
                  errs.push('For sectional templates, a footer is required');
                }
              }
              if(this.testList==-1){
                errs.push('Simulation list is required');
              }
              if(this.testUser==0){
                errs.push('A test user is required');
              }
              if(!isEmail(this.testEmail)){
                errs.push('The receiving address does not appear to be a valid email address');
              }


              if(errs.length>0){
                var msg='Template could not be tested due to the following error'+(errs.length==1?'':'s')+
                  ":<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  msg+='<li>'+errs[a]+'</li>';
                }
                msg+='</ul>Please correct the error'+(errs.length==1?'':'s')+
                ' above and try again.';

                this.testVariant='warning';
                this.testMsg=msg;
                return;
              }
              this.sendingTest=true;
              axios.post('$router',{
                action:'TemplateTestEmail',
                route:'acp',
                htmlOnly:htmlOnly,
                testEmail:this.testEmail,
                templateHeader:this.testHeader,
                templateBody:this.testBody,
                templateFooter:this.testFooter,
                testList:this.lists[this.testList].listId,
                testType:this.testType,
                testUser:this.testUser
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.testVariant='success';
                  if(htmlOnly){
                    this.testMsg="HTML successfully generated!";
                    this.returnHtml=data.returnHtml;
                  }else{
                    this.testMsg="Test email was successfully sent!";
                  }                  
                  
                }
                this.sendingTest=false;
              });
            },
            saveTemplate(){
              this.tErrText="";
              var errs=[];
              var temp=this.template;
              if(temp.templateName.length==0){
                errs.push('Template name required');
              }
              if(temp.templateName.toLowerCase()=='new template'){
                errs.push('You cannot use the default template name of "New Template"');
              }
              for(var a=0;a<this.templates.length;a++){
                var t=this.templates[a];
                if(temp.templateName.toLowerCase()==t.templateName.toLowerCase() && temp.templateId!=t.templateId){
                  errs.push('Template name must be unique');
                }
              }
              if(temp.templateType==0){
                errs.push('Template type is required');
              }
              if(temp.templateDataText.length==0){
                errs.push('Template text is required');
              }
              if(temp.templateDataHtml.length==0){
                errs.push('Template HTML is required');
              }

              if(errs.length>0){
                var msg='Template could not be '+(temp.templateId==0?'created':'updated')+
                  ' due to the following error'+(errs.length==1?'':'s')+
                  ":<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  msg+='<li>'+errs[a]+'</li>';
                }
                msg+='</ul>Please correct the error'+(errs.length==1?'':'s')+
                ' above and try again.';

                this.tErrVariant='warning';
                this.tErrText=msg;
                return;
              }

              axios.post('$router',{
                action:'SaveTemplate',
                route:'acp',
                template:this.template, 
                shipId:this.shipId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.template.templateId=data.templateId;
                  this.currentTemplate=-1;              
                }
              })
            },
            newTemplate(){
              this.templates.push({
                shipId:this.shipId,
                templateType:0,
                templateId:0,
                templateName:'New Template',
                templateDataHtml:'',
                templateDataText:''
              });
              this.currentTemplate=this.templates.length-1;
            },  
            insertVariable(cat,editorId){
              var v=this.variable;
              this.variable="";
              var e=document.getElementById(editorId);
              var start=e.selectionStart;
              var end=e.selectionEnd;                            
              e.setRangeText(v,start,end,'select');
              e.focus();
            }
          },
          mounted(){
           
          },
          watch:{
            selectedImmersion(){
              if(this.selectedImmersion>-1){
                this.currentImmersion=Object.assign({},this.immersions.immersionData[this.selectedImmersion]);
              }
            },
            fileUpload(){
              this.checkFile();
            }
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
            testTemplateType(){
              for(var a=0;a<this.templates.length;a++){
                if(this.templates[a].templateId==this.testHeader){
                  return this.templates[a].templateType;
                }
              }
              return 0;
            },
            test(){
              return this.templates[this.currentTest];
            },
            template(){
              return this.templates[this.currentTemplate];
            },
            orderedImmersions(){
              var imm=this.immersions.immersionData;
              imm.fTime="";
              var selectedId=-1;
              if(this.selectedImmersion>-1){
                selectedId=imm[this.selectedImmersion].id;
              }

              for(var a=0;a<imm.length;a++){                
                var sTime=new Date(imm[a].timeStart);
                var eTime=new Date(imm[a].timeEnd);
                var timeStamp;
                timeStamp=sTime.getTime()/1000;
                imm[a].uTimeStart=timeStamp;
                // console.log(timeStamp);
                var month=sTime.getMonth();
                month++;
                var fTime=month.toString()+'/'+sTime.getDate().toString();

                var hour=sTime.getHours();
                var apm='am';
                if(hour>=12){
                  apm='pm';                                    
                  hour-=12;
                }
                if(hour==0){
                  hour=12;
                }
                fTime+=' from '+hour.toString()+':';
                var minutes=sTime.getMinutes();
                if(minutes<10){
                  fTime+='0';
                }
                fTime+=minutes.toString()+apm;
                fTime+=' to ';

                hour=eTime.getHours();
                apm='am';
                if(hour>=12){
                  apm='pm';                                    
                  hour-=12;
                }
                if(hour==0){
                  hour=12;
                }
                fTime+=hour.toString()+':';
                minutes=eTime.getMinutes();
                if(minutes<10){
                  fTime+='0';
                }
                fTime+=minutes.toString()+apm;
                imm[a].fTime=fTime;
              }
              imm.sort((a,b)=>{
                return a.uTimeStart-b.uTimeStart;
              });
              if(selectedId>-1){
                for(var a=0;a<imm.length;a++){
                  if(imm[a].id==selectedId){
                    this.selectedImmersion=a;
                  }
                }
              }
              return imm;
            },
            locationName(){
              for(var a=0;a<this.locations.length;a++){
                if(this.locations[a].locationId==parseInt(this.currentImmersion.location)){
                  return this.locations[a].locationName;
                }
              }
            },
            filePass(){
              if(this.fileSelected==-1){
                return false;
              }
              var file=this.files[this.fileSelected];
              this.fileTitleError=false;
              for(var a=0;a<this.files.length;a++){
                if(a!=this.fileSelected){
                  if(this.files[a].fileTitle.toLowerCase()==file.fileTitle.toLowerCase()){
                    this.fileTitleError=true;
                    break;
                  }
                }
              }
              if(this.fileError){
                return false;
              }   
        
              if((this.fileUpload!=null && this.fileUpload.length==0) && file.fileId==0){
                return false;
              }          
              if(file.fileType.length==0){
                return false;
              }
              if(file.fileTitle.length==0){
                return false;
              }
              if(this.fileTitleError){
                return false;
              }
              if(file.fileTitle.toLowerCase()=='new file'){
                return false;
              }
              return true;
            }
          }
        });
      </script>
HTML;

    return $html;
  }