<?php
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 1);
date_default_timezone_set('America/New_York');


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

  class Core extends DatabaseClass{

    //Public Members
    public $host;
    public $root;
    public $hostType;
    public $ipAddress;
    public $signedIn=false;
    public $mediaSignedIn=false;
    public $userId;
    public $firstName;
    public $lastName;
    public $passwordHash;
    public $acl;
    public $emailAddress;
    public $insertId;
    public $pReturnedRows;
    public $router;
    public $headerImage;
    public $pageTitle;
    public $styleVersion;
    public $userContext=false;
    public $lessVars=array();
    public $admMode=false;
    public $admArea=false;
    public $last_result = null;
    public $highLight=0;

    public $shipContext=0;
    public $admShipContext=0;
    public $shipData=array();
    public $currentShip;
    public $admCurrentShip=array();
    public $shipIdJson=-1;
    public $admShipIdJson=-1;

    public $sailingContext=-1;
    public $admSailingContext=-1;
    public $admCurrentSailing=array();
    public $sailingData=array();
    public $currentList;
    public $immersionData;
    public $sailingIdJson=-1;
    public $admSailingIdJson=-1;
    public $passwordMode=false;
    
    public $listContext=0;
    public $listIdJson=-1; 
    public $listData=array();

    public $multiSail=false;
    public $sailings=0;

    public $adminData;
    public $guestData;

    //Private Members
    private $sqlHost;
    private $sqlDb;
    private $sqlUser;
    private $sqlPassword;

    public function __construct(){      
      
      // Determine environment
      $this->host=$_SERVER['HTTP_HOST'];
      switch($this->host){
        case CORE_HOST_LIVE:
          $this->hostType=CORE_HOST_TYPE_LIVE;
          $this->sqlHost=CORE_SQL_LIVE_HOST;
          $this->sqlDb=CORE_SQL_LIVE_DB;
          $this->sqlUser=CORE_SQL_LIVE_USER;
          $this->sqlPassword=CORE_SQL_LIVE_PASSWORD;
          break;

        case CORE_HOST_STAGING:
          $this->hostType=CORE_HOST_TYPE_STAGING;
          $this->sqlHost=CORE_SQL_STAGING_HOST;
          $this->sqlDb=CORE_SQL_STAGING_DB;
          $this->sqlUser=CORE_SQL_STAGING_USER;
          $this->sqlPassword=CORE_SQL_STAGING_PASSWORD;
          break;
          
        case CORE_HOST_LOCAL:
          $this->hostType=CORE_HOST_TYPE_LOCAL;
          $this->sqlHost=CORE_SQL_LOCAL_HOST;
          $this->sqlDb=CORE_SQL_LOCAL_DB;
          $this->sqlUser=CORE_SQL_LOCAL_USER;
          $this->sqlPassword=CORE_SQL_LOCAL_PASSWORD;
          break;
          
        default:
          die('Host could not be determined. Please contact support.');
          break;
      }

      //Get the less variables 
      $vars=array();
      $varData=file_get_contents(CORE_DOC_ROOT.'style-builder/vars.less');
      $varLine=preg_split('/\R/', $varData);
      // var_dump($varLine);
      // die();
      foreach($varLine as $line){
        if(substr($line,0,1)=='@'){
          $line=explode(":",$line);
          $line[1]=str_replace(';','',$line[1]);
          $vars[$line[0]]=trim($line[1]);
        }
      }       
      $this->lessVars=$vars;

      // URL housekeeping
      $serverHost=$_SERVER['HTTP_HOST'];
      $params=explode(".",$serverHost);
      $prefix="http";
      $reload=false;
      if(!empty($_SERVER['HTTPS'])){
        $prefix="https";
      }else{
        if(CORE_SSL_ENFORCE_LIVE && $this->hostType==CORE_HOST_TYPE_LIVE){    
          $prefix="https";
          $reload=true;
        }  
      }
      
      if(strtolower($params[0])=='www'){

        header('HTTP/1.1 301 Moved Permanently',true);
        $reload=true;    
      } 
      if($reload){
        header('Location: '.$prefix.'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'],true);
        exit();
      }
    
      $this->root=$prefix."://".$this->host;
      $this->router=$this->root.'/router.php';

      // Connect to the database server
      $this->connect($this->sqlHost, $this->sqlUser, $this->sqlPassword, $this->sqlDb);
      $this->set_charset('utf8mb4', 'utf8mb4_unicode_ci');
      
      if(isset($_SESSION['signedIn'])){
        $this->signedIn=$_SESSION['signedIn']=='1'?true:false;
      }

      if(isset($_SESSION['mediaSignedIn'])){
        $this->mediaSignedIn=$_SESSION['mediaSignedIn']=='1'?true:false;
      }
      if(isset($_SESSION['admMode'])&&$_SESSION['admMode']){
        $this->admMode=true;
      }

      if(isset($_SESSION['userId'])){
        $this->userId=$_SESSION['userId'];
        $sql="SELECT * FROM users WHERE userId=?";
        $userRes=$this->Prepared($sql,'s',array($this->userId));
        $user=$userRes->fetch_assoc();
        $this->LoadSessionUser($user);
      }      

      // Get the user's IP address 
      $IP=new RemoteAddress();
      $this->ipAddress=$IP->getIpAddress();
      unset($IP);

      // Get the style verison
      $this->styleVersion=$this->GetSetting("styleVersion");
      //Write the sitemap
      $this->WriteSiteMap();

      $timeNow=time();
      $this->query("DELETE FROM sessionlocks WHERE lockExpires<='$timeNow'");

    }

    public function RemoveDiacritics($string){
      $transliterator = \Transliterator::createFromRules(
        ':: Any-Latin; :: Latin-ASCII; :: NFD; :: [:Nonspacing Mark:] Remove; :: NFC;',
        \Transliterator::FORWARD
      );
      return $transliterator->transliterate($string);
    }

    public function AddAlert($category, $refId, $listId, $shipId){
      $ts=date('Y-m-d H:i:00',time());
      $sql=<<<SQL
        INSERT INTO alerts 
          (refId, listId, shipId, userId, category, timeSubmitted)
        VALUES
          (?, ?, ?, {$this->userId}, ?, ?)
SQL;
      $filter='iiiss';
      $params=array(
        $refId,
        $listId,
        $shipId,
        $category,
        $ts
      );
      $this->Prepared($sql,$filter,$params);

      return;
    }

    public function ModLog($userId, $listId, $shipId=0, $category="", $extData=""){
      date_default_timezone_set('America/New_York');
      if($userId==0 || $listId==0){
        return;
      }
      $listId=intval($listId);
      $userId=intval($userId);
      $ts=date('Y-m-d H:i:s', time());

      $sql="UPDATE listusers SET lastModified='$ts' WHERE userId=$userId AND listId=$listId";
      $this->query($sql);
      
      $modBy=intval($this->userId);

      if($category!="" && $shipId>0){
        $sql="INSERT INTO modlog (userId, listId, shipId, category, extData, modBy, ts) VALUES ($userId, $listId, $shipId, ?, ?, ?, ?)";
        $params=array(
          $category,
          $extData,
          $modBy,
          $ts
        );
        $this->Prepared($sql,'ssss',$params);
      }


      return;
    }

    public function AccessDeniedCMS($errs=array()){
      if(!is_array($errs)){
        $errs=array();
      }
      $errs=json_encode($errs);
      return <<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$this->root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <div class='w-100 text-center mt-3'>
          <h1>Access Denied</h1>
        </div>
        <div class='w-50 mx-auto mb-auto mt-4 text-center'>
          You do not have permission to access this page. If you feel this is in error,
          please contact your immediate supervisor.
        </div>
        <b-alert variant='warning' show v-if='errs.length>0' class='mt-4 w-50 mx-auto'>
          The page returned the following error{{(errs.length==1?'':'s')}}:
          <ul class='my-2'>
            <li
              v-for='(err,errId) in errs'
              :key="'err-'+errId"              
            >
              {{err}}
            </li>
          </ul>
        </b-alert>
      </div>
      <script>
        new Vue({
          el:'#app',
          data:{
            errs:$errs
          },
          methods:{

          }
        });
      </script>
HTML;
    }

    public function GetUserAgenda($userId, $sailingId, $shipContext, $noConflict=false){

      $sql=<<<SQL
        SELECT * FROM listusers WHERE userId=$userId AND shipId=$shipContext
SQL;
      $listId=$this->query("SELECT * FROM listusers WHERE userId=$userId AND shipId=$shipContext")->fetch_object()->listId;
      $locations=array(
        0=>'No location specified'
      );
      $locRes=$this->query("SELECT * FROM locations WHERE shipId=$shipContext");
      while($loc=$locRes->fetch_object()){
        $locations[intval($loc->locationId)]=base64_decode($loc->locationName);
      }


      $sailingCond="";
      if(is_array($sailingId)){
        foreach($sailingId as $id){
          $sailingCond.="sailingId=$id OR ";
        }
        $sailingCond=substr($sailingCond,0,-4);
      }else{
        $sailingCond="sailingId=$sailingId";
      }

      $dateData=[];
      if($sailingCond!=''){
        $sailingCond=" OR $sailingCond";        
      

      // if($this->userId==1){
        $sailingCon2=trim($sailingCond," OR ");
        $dateData=[];        
        $sDataRes=$this->query("SELECT * FROM sailings WHERE $sailingCon2");        
        while($sF=$sDataRes->fetch_object()){
          $dateData[]=(Object)[
            "start"=>strtotime($sF->sailingDateStart),
            "end"=>strtotime($sF->sailingDateEnd)
          ];
        }   
      }     
      // }

      $sql=<<<SQL
      SELECT * FROM 
        (SELECT *
          FROM agenda_items
          WHERE shipContext = $shipContext
            AND (shipId = $shipContext OR userId = $userId$sailingCond
            OR listId = $listId)
          ORDER BY timeStart
        ) `ai*`
SQL;

      // if($userId==905){
      //   echo $sql;die();
      // }
      // echo $sql;die();
      $aRes=$this->query($sql);
      $dateGroup=array();
      
      while($a=$aRes->fetch_object()){
        $data=(Object) array();
        $data->timeStart=$a->timeStart;
        $data->agendaTitle=legacy_utf8($a->agendaTitle);
        $data->agendaId=intval($a->agendaId);
        $data->agendaType=intval($a->agendaType);
        $data->locationId=intval($a->locationId);
        $data->locationName="";
        if(isset($locations[$a->locationId])){
        
          $data->locationName=$locations[$a->locationId];
        }
        $data->dateShortF=strtotime(date('Y-n-j',strtotime($a->timeStart)));
        $data->timeStartF=date('g:i a',strtotime($a->timeStart));
        $data->timeEndF=date('g:i a',strtotime($a->timeEnd));
        $data->agendaDetails=legacy_utf8($a->agendaDetails);
        $data->diningDefault=intval($a->diningDefault);
        $data->conflict=false;
        $data->itemType="Guest-level Item";
        if($a->shipId!=0){
          $data->itemType="Ship wide Item";
        }
        if($a->sailingId!=0){
          $data->itemType="Sailing wide Item";
        }
        if($a->listId!=0){
          $data->itemType="List wide Item";
        }
        $data->timeU=strtotime($data->timeStart);
        
        $data->refId=$a->agendaId;   
        $addAg=true;
        if($this->userId==1){
          // $addAg=false;
          // foreach($dateData as $item){
          //   if($data->timeU >= $item->start && $data->timeU < $item->end){
          //     $addAg=true;
          //     break;
          //   }
          // }
        }
        if($addAg){
          $dateGroup[$data->dateShortF][]=$data;        
        }
      }
      $sql=<<<SQL
        SELECT * FROM immersion_requests AS ir 
        LEFT JOIN immersions AS imm 
        ON ir.immId=imm.immId 
        WHERE ir.userId=$userId 
        AND ir.shipId=$shipContext 
        AND (ir.reqStatus=2 OR 
        (ir.singleApprove!='' AND ir.singleApprove!='[]'))
SQL;
      $immRes=$this->query($sql);

      while($imm=$immRes->fetch_object()){
        $immData=json_decode($imm->immersionData);    
        
        $sa=[];
        if($imm->singleApprove!="" && $imm->singleApprove!="[]"){
          $sa=json_decode($imm->singleApprove);
        }     

        if($imm->reqStatus==2 || sizeof($sa)>0){
          $reqData=json_decode($imm->reqData);   
          
          foreach($immData as $key=>$item){                   
            if(in_array($item->id, $reqData) || in_array($item->id, $sa)){
              $data=(Object) array();
              // $data->timeStart=$item->timeStart.":00";
              
              $data->lineDetails="";
              if(isset($item->lineDetails)){
                $data->lineDetails=$item->lineDetails;
              }
              $data->agendaTitle=$item->title;   
              $data->agendaDetails=$item->details;       
              $data->dateShortF=strtotime(date('Y-n-j',strtotime($item->timeStart)));
              $data->agendaType=6;                    
              $data->locationId=intval($item->location);

              $data->locationName=$locations[$item->location];
              $data->timeStartF=date('g:i a',strtotime($item->timeStart));
              $data->timeEndF=date('g:i a',strtotime($item->timeEnd));
              $data->timeU=strtotime($item->editStartDate." ".$item->editStartTime);       
              if(!$data->timeU==strtotime($item->timeStart)){
                $item->timeStart.=":00";
                $data->timeU=strtotime($item->timeStart);
              }
              $data->conflict=false;
              $data->itemType='Immersion';              
              $dateGroup[$data->dateShortF][]=$data;
            }              
          }          
        }
      }

      foreach($dateGroup as $key=>$item){
        $specialDining=false;
        foreach($item as $id=>$val){
          if($val->agendaType==2 && $val->diningDefault==0){
            $specialDining=true;
          }
        }
        if($specialDining){
          foreach($item as $id=>$val){
            if($val->agendaType==2 && $val->diningDefault==1){
              unset($dateGroup[$key][$id]);
            }
          }
        }        
      }


      ksort($dateGroup);  

      foreach($dateGroup as $key=>$item){
        usort($item, function($a,$b){
          return $a->timeU <=> $b->timeU;
        });

        $conflict=[];
        foreach($item as $id=>$val){
          $ts=$val->timeStartF;
          $te=$val->timeEndF;              
          if(sizeof($conflict)>0){
            foreach($conflict as $con){
              $cs=$con['start'];
              $ce=$con['end'];
              if(($ts>=$cs && $ts<$ce)&&($te>$cs && $te<=$ce)){
                $item[$id]->conflict=true;
              }
            }
          }
          $conflict[]=array(
            'start'=>$ts,
            'end'=>$te
          );
        }
        
        $dateGroup[$key]=$item;
      }

      if($noConflict){
        foreach($dateGroup as $key=>$item){
          foreach($item as $id=>$val){
            if($val->conflict){
              if($val->agendaType<2){
                // unset($dateGroup[$key][$id]);
              }
            }
          }
        }
      }

      $dateGroupK=array();
      foreach($dateGroup as $key=>$item){
        $newKey=date('l, F j',$key);
        $dateGroupK[$newKey]=$item;

        // usort($item, function($a,$b){
        //   if($a->timeU==$b->timeU){
        //     return 0;
        //   }
        //   return ($a->timeU<$b->timeU) ? -1:1;
        // });

      }

      

      return $dateGroupK;
    }

    public function NumberToWord($num = ''){
      $num=(string) ((int) $num);
      if ((int) ($num) && ctype_digit($num)) {
        $words  = array();

        $num    = str_replace(array(',', ' '), '', trim($num));

        $list1  = array(
            '', 'one', 'two', 'three', 'four', 'five', 'six', 'seven',
            'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen',
            'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'
        );

        $list2  = array(
            '', 'ten', 'twenty', 'thirty', 'forty', 'fifty', 'sixty',
            'seventy', 'eighty', 'ninety', 'hundred'
        );

        $list3  = array(
            '', 'thousand', 'million', 'billion', 'trillion',
            'quadrillion', 'quintillion', 'sextillion', 'septillion',
            'octillion', 'nonillion', 'decillion', 'undecillion',
            'duodecillion', 'tredecillion', 'quattuordecillion',
            'quindecillion', 'sexdecillion', 'septendecillion',
            'octodecillion', 'novemdecillion', 'vigintillion'
        );

        $num_length = strlen($num);
        $levels = (int) (($num_length + 2) / 3);
        $max_length = $levels * 3;
        $num    = substr('00' . $num, -$max_length);
        $num_levels = str_split($num, 3);

        foreach ($num_levels as $num_part) {
            $levels--;
            $hundreds   = (int) ($num_part / 100);
            $hundreds   = ($hundreds ? ' ' . $list1[$hundreds] . ' Hundred' . ($hundreds == 1 ? '' : 's') . ' ' : '');
            $tens       = (int) ($num_part % 100);
            $singles    = '';

            if ($tens < 20) {
                $tens = ($tens ? ' ' . $list1[$tens] . ' ' : '');
            } else {
                $tens = (int) ($tens / 10);
                $tens = ' ' . $list2[$tens] . ' ';
                $singles = (int) ($num_part % 10);
                $singles = ' ' . $list1[$singles] . ' ';
            }
            $words[] = $hundreds . $tens . $singles . (($levels && (int) ($num_part)) ? ' ' . $list3[$levels] . ' ' : '');
        }
        $commas = count($words);
        if ($commas > 1) {
            $commas = $commas - 1;
        }

        $words  = implode(', ', $words);

        $words  = trim(str_replace(' ,', ',', ucwords($words)), ', ');
        if ($commas) {
            $words  = str_replace(',', ' and', $words);
        }
        return $words;
      } else if (!((int) $num)) {
        return 'Zero';
      }
      return '';
    }

    public function MailVariables($data, $list){
      $s=0;
      $e=0;
      foreach($list->sailing as $sailing){
        if($s==0){
          $s=strtotime($sailing->sailingDateStart);
          $e=strtotime($sailing->sailingDateEnd);
        }
        if(strtotime($sailing->sailingDateStart)<$s){
          $s=strtotime($sailing->sailingDateStart);
        }
        if(strtotime($sailing->sailingDateEnd)>$e){
          $e=strtotime($sailing->sailingDateEnd);
        }
      }
      $startDate=$s;
      $endDate=$e;
      $s=date_create(date('Y-m-d h:m:00',$s));
      $e=date_create(date('Y-m-d h:m:00',$e));

      $ship=$this->query("SELECT * FROM ships WHERE shipId={$list->shipId}")->fetch_object();

      $diff=date_diff($s,$e);
      $days=$diff->format("%a");

      $sn=$ship->shipName;
      $sn=explode(" ",$sn);
      $tag="";
      foreach($sn as $s){
        $tag.=ucfirst($s);
      }

      $prName="TBA";
      $prEmail="TBA";
      $prName2="TBA";
      $prEmail2="TBA";
      $prPhone="";
      $prPhone2="";

      if($list->notifications!=""){
        $notifications=json_decode($list->notifications);
        foreach($notifications as $item){
          if($item->primary){
            $prName=$item->name;
            $prEmail=$item->email;
            if(isset($item->phone)){
              $prPhone=$item->phone;
            }
          }
          if($item->secondary){
            $prName2=$item->name;
            $prEmail2=$item->email;
            if(isset($item->phone)){
              $prPhone2=$item->phone;
            }
          }
        }
      }
      $vars=array(
        '%firstName%',
        '%lastName%',
        '%middleName%',
        '%middleInit%',
        '%emailAddress%',
        '%emailAlt%',
        '%stateroom%',
        '%startMmm%',
        '%startMm%',
        '%startM%',
        '%startm%',
        '%startD%',
        '%startd%',
        '%startYYYY%',
        '%startYY%',
        '%startW%',
        '%startw%',
        '%endMmm%',
        '%endMm%',
        '%endM%',
        '%endm%',
        '%endD%',
        '%endd%',
        '%endYYYY%',
        '%endYY%',
        '%endW%',
        '%endw%',
        '%sailingLocation%',
        '%root%',
        '%days%',
        '%shipName%',
        '%startDateShort%',
        '%startDateLong%',
        '%startDateMD%',
        '%endDateShort%',
        '%endDateLong%',
        '%endDateMD%',
        '%irCutoffLong%',
        '%irCutoffShort%',
        '%irCutoffWw%',
        '%irCutoffW%',
        '%irCutoffMm%',
        '%irCutoffMmm%',
        '%irCutoffm%',
        '%irCutoffM%',
        '%irCutoffd%',
        '%irCutoffD%',
        '%irCutoffYY%',
        '%irCutoffYYYY%',
        '%shipNameTag%',
        '%daysww%',
        '%daysWw%',
        '%daysWW%',
        '%prName%',
        '%prEmail%',        
        '%prPhone%',        
        '%prNameSecondary%',
        '%prEmailSecondary%',        
        '%prPhoneSecondary%',        
        '%textBreak%',
      );

      if(isset($list->user->firstName)){
        $list->user->firstName=ucfirst($list->user->firstName);
      }
      if(isset($list->user->lastName)){
        $list->user->lastName=ucfirst($list->user->lastName);
      }

      $reps=array(
        $list->user->firstName,
        $list->user->lastName,
        $list->user->middleName,
        substr($list->user->middleName,0,1),
        $list->user->emailAddress,
        $list->user->emailAlt,
        $list->listUser->stateroom,
        date('F',$startDate),
        date('M',$startDate),
        date('m',$startDate),
        date('n',$startDate),
        date('d',$startDate),
        date('j',$startDate),
        date('Y',$startDate),
        date('y',$startDate),
        date('l',$startDate),
        date('D',$startDate),
        date('F',$endDate),
        date('M',$endDate),
        date('m',$endDate),
        date('n',$endDate),
        date('d',$endDate),
        date('j',$endDate),
        date('Y',$endDate),
        date('y',$endDate),
        date('l',$endDate),
        date('D',$endDate),
        $list->sailing[0]->sailingLocation,
        $this->root,
        $days,
        $ship->shipName,
        date('M. j',$startDate),
        date('F j',$startDate),
        date('n/j',$startDate),
        date('M. j',$endDate),
        date('F j',$endDate),
        date('n/j',$endDate),
        date('F j, Y',strtotime($ship->irCutoffDate)),  
        date('M j, Y',strtotime($ship->irCutoffDate)),  
        date('l',strtotime($ship->irCutoffDate)),  
        date('D',strtotime($ship->irCutoffDate)),  
        date('M',strtotime($ship->irCutoffDate)),  
        date('F',strtotime($ship->irCutoffDate)),  
        date('n',strtotime($ship->irCutoffDate)),  
        date('m',strtotime($ship->irCutoffDate)),  
        date('j',strtotime($ship->irCutoffDate)),  
        date('d',strtotime($ship->irCutoffDate)),  
        date('y',strtotime($ship->irCutoffDate)),  
        date('Y',strtotime($ship->irCutoffDate)),  
        '#'.$tag,
        strtolower($this->NumberToWord($days)),
        ucfirst($this->NumberToWord($days)),
        strtoupper($this->NumberToWord($days)),
        $prName,
        $prEmail,
        $prPhone,
        $prName2,
        $prEmail2,
        $prPhone2,
        '\n'
      );
      $data=str_replace($vars,$reps,$data);

      //Email images: %emailfile_48%
      $hasVars=true;
      while($hasVars){
        $pos=strpos($data, '%emailFile_');        
        if($pos===false){
          $hasVars=false;
          break;
        }        
        $endPos=strpos($data,'%',$pos+1);
        $var=substr($data,$pos,$endPos-$pos+1);
        $fileId=str_replace('%emailFile_','',$var);
        $fileId=str_replace('%','',$fileId);
        $fileId=intval($fileId); 
        if($file=$this->query("SELECT fileFullPath FROM files WHERE fileId=$fileId")->fetch_object()){
          $file=$this->root."/".$file->fileFullPath;
        }else{
          $file=$this->root.'/images/assets/image-not-available.jpg';
        }
        $data=str_replace($var,$file,$data);
      }

      //Unsub link with custom text
      //<a href="[unsubscribe]">unsubscribe here</a>
      //%unsubLink[unsubscribe here]%

      $hasVars=true;
      while($hasVars){
        $pos=strpos($data, '%unsubLink[');        
        if($pos===false){
          $hasVars=false;
          break;
        }        
        $endPos=strpos($data,'%',$pos+1);
        $var=substr($data,$pos,$endPos-$pos+1);
        $linkText=str_replace('%unsubLink[','',$var);
        $linkText=str_replace(']%','',$linkText);
        $linkText="<a href='[unsubscribe]' style='text-decoration: none;'>$linkText</a>";
        $data=str_replace($var,$linkText,$data);
      }

      //Booking numbers
      $hasVars=true;
      while($hasVars){
        $pos=strpos($data, '%bookingNumber[');        
        if($pos===false){
          $hasVars=false;
          break;
        }        
        
        $endPos=strpos($data,'%',$pos+1);
        $var=substr($data,$pos,$endPos-$pos+1);
        $bookText=str_replace('%bookingNumber[','',$var);
        $bookText=str_replace(']%','',$bookText);
        $finalText=$list->listUser->reservationNo;
        $boldOpen="";
        $boldClose="";
        if(strpos($bookText, '|+b|')!==false){
          $boldOpen="<b>";
          $boldClose="</b>";
          $bookText=str_replace('|+b|','',$bookText);
          $finalText=$boldOpen.$finalText.$boldClose;
        }
        if($list->listUser->reservationNo2!=""){
          if(strpos($bookText,'|$|')!==false){
            $res2=$boldOpen.$list->listUser->reservationNo2.$boldClose;
            $finalText.=str_replace('|$|',$res2,$bookText);
          }else{
            $finalText.=$bookText." ".$list->listUser->reservationNo2;
          }
        }
        $data=str_replace($var,$finalText,$data);
      }
      return $data;
    }

    ///////// ADMIN DATA
    public function LoadAdminData(){
      $adminData =new clsAdmin;
      $sql=<<<SQL
        SELECT * FROM ships ORDER BY shipId ASC
  SQL;
      $shipRes=$this->query($sql);      

      while($ship=$shipRes->fetch_object()){
        $ship->shipId=intval($ship->shipId);
        $ship->hidden=intval($ship->hidden);
        $ship->shipData=json_decode($ship->shipData);      
        $ship->faqEnabled=intval($ship->faqEnabled);
        $ship=$this->ShipImages($ship);
        $ship->contentCreationHeader=html_entity_decode(htmlspecialchars_decode($ship->contentCreationHeader));
        $ship->contentCreationHeader=html_entity_decode(htmlspecialchars_decode($ship->contentCreationHeader));
        $ship->agendaNotes=html_entity_decode(htmlspecialchars_decode($ship->agendaNotes));
        $ship->irHeader=html_entity_decode(htmlspecialchars_decode($ship->irHeader));
        $ship->irProdSupport=intval($ship->irProdSupport);
        $ship->irNoProdText=html_entity_decode(htmlspecialchars_decode($ship->irNoProdText));
        $ship->irProdText=html_entity_decode(htmlspecialchars_decode($ship->irProdText));
        $ship->irData=json_decode($ship->irData);
        $ship->photographyHeader=html_entity_decode(htmlspecialchars_decode($ship->photographyHeader));
        $ship->dashboardHeaderHtml=html_entity_decode(htmlspecialchars_decode($ship->dashboardHeaderHtml));
        $ship->dashboardHeaderReservation=html_entity_decode(htmlspecialchars_decode($ship->dashboardHeaderReservation));
        $ship->faqHtml=legacy_utf8(base64_decode($ship->faqHtml));
        
        $addShip=true;
        if(isset($this->acl->userLevel)){
          if($this->acl->userLevel!='ADM'){          
            if($ship->hidden==1){
              $addShip=false;
            }
          }
          if($this->acl->userLevel=='EXE'){          
            if(!isset($this->acl->ships) || !in_array($ship->shipId, $this->acl->ships)){
              $addShip=false;
            }
          }     
          if($this->acl->userLevel=='LST'){
            // var_dump($this->acl->listAssignments);
            // die();
            // 917
            foreach($this->acl->listAssignments as $thisList){
              $sql=<<<SQL
                SELECT shipId FROM lists WHERE listId=$thisList
SQL;
              $this->acl->ships[]=$this->query($sql)->fetch_object()->shipId;              
            }
            if(!isset($this->acl->ships) || !in_array($ship->shipId, $this->acl->ships)){
              $addShip=false;
            }

          }     
        }
        
        if($addShip){
          $adminData->allShips[]=$ship;
        }
        
      }

      $shipContext=0;
      $sailingContext=0;
      if(isset($_SESSION['admShipContext'])){
        $shipContext=$_SESSION['admShipContext'];
      }

      if(sizeof($adminData->allShips)==1){
        $shipContext=$adminData->allShips[0]->shipId;
      }

      if(isset($_SESSION['admSailingContext'])){
        $sailingContext=$_SESSION['admSailingContext'];
      }

      if($shipContext>0){
        $adminData->shipContext=$shipContext;
        foreach($adminData->allShips as $ship){
          if($ship->shipId==$shipContext){
            $adminData->ship=$ship;
            break;
          }
        }
      }

      if($shipContext>0){
        $sql=<<<SQL
          SELECT * FROM sailings WHERE shipId=$shipContext 
          ORDER BY sailingDateStart ASC
SQL;
 
        $sailRes=$this->query($sql);
        while($sail=$sailRes->fetch_object()){
          $sail->sailingId=intval($sail->sailingId);
          $sail->shipId=intval($sail->shipId);
          $sail->sailingDateStartFD=date('D. M. j, Y', strtotime($sail->sailingDateStart));
          $sail->sailingDateEndFD=date('D. M. j, Y', strtotime($sail->sailingDateEnd));
          $sail->sailingDateStartF=date('M. j, Y', strtotime($sail->sailingDateStart));
          $sail->sailingDateEndF=date('M. j, Y', strtotime($sail->sailingDateEnd));
          $sail->sailingDateStartS=date('n/j/Y',strtotime($sail->sailingDateStart));
          $sail->sailingDateEndS=date('n/j/Y',strtotime($sail->sailingDateEnd));
          $sail->faqHtml=legacy_utf8(base64_decode($sail->faqHtml));
          $sail->faqPdf=intval($sail->faqPdf);
          $adminData->allSailings[]=$sail;          
          if($sail->sailingId==$sailingContext){
            $adminData->sailing=$sail;
            $adminData->sailingContext=$sailingContext;
          }
        }

        $sql=<<<SQL
          SELECT * FROM lists WHERE shipId=$shipContext ORDER BY listName ASC
SQL;
        $listRes=$this->query($sql);
        // error_reporting(E_ALL);
        error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED & ~E_NOTICE & ~E_WARNING);
        while($list=$listRes->fetch_object()){
          $list->listId=intval($list->listId);
          $list->shipId=intval($list->shipId);
          $list->sailingId=json_decode($list->sailingId);
          $list->inviteType=intval($list->inviteType);
          $list->modules=json_decode($list->modules);
          $list->allowGuests=intval($list->allowGuests);
          $list->allowReassign=intval($list->allowReassign);
          $list->allowRsvp=intval($list->allowRsvp);
          $list->allowToolbox=intval($list->allowToolbox);
          $list->allowFlightPrefs=intval($list->allowFlightPrefs);
          $list->welcomeLetters=intval($list->welcomeLetters);        
          $list->testList=intval($list->testList); 

          $list->subjectInvite=legacy_utf8(strlen($list->subjectInvite)==0?"":base64_decode($list->subjectInvite));
          $list->subjectWelcome=legacy_utf8(strlen($list->subjectWelcome)==0?"":base64_decode($list->subjectWelcome));
          $list->subjectAccess=legacy_utf8(strlen($list->subjectAccess)==0?"":base64_decode($list->subjectAccess));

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
          $list->templateAccess=json_decode($list->templateAccess); 

          $sql="SELECT * FROM listusers WHERE listId={$list->listId} AND shipId=$shipContext";
          $list->listUsers=array();
          $luRes=$this->query($sql);



          
          while($lu=$luRes->fetch_object()){
            $lu->listId=$list->listId;
            $lu->userId=intval($lu->userId);
            $lu->shipId=intval($lu->shipId);
            $lu->refId=intval($lu->refId);
            $lu->sailingId=json_decode($lu->sailingId);
            $lu->inviteType=intval($lu->inviteType);
            $lu->checkedIn=intval($lu->checkedIn);     
            $lu->linkedGuest=(Object) array();    
            $lu->stateroom=str_replace("'","\'",$lu->stateroom);  
            $lu->stateroom=legacy_utf8($lu->stateroom);
            $lu->departureAirport=legacy_utf8($lu->departureAirport);
            $lu->arrivalAirport=legacy_utf8($lu->arrivalAirport);
            $lu->addInfo=legacy_utf8($lu->addInfo);
            $lu->arrivalTime=legacy_utf8($lu->arrivalTime);
            $lu->flightNumber=legacy_utf8($lu->flightNumber);
            $lu->departureTime=legacy_utf8($lu->departureTime);


            //Linked guest
            $sql="SELECT * FROM guest_links WHERE primaryId={$lu->userId} OR secondaryId={$lu->userId} AND shipContext={$lu->shipId}";
            $linkRes=$this->query($sql);
            if($link=$linkRes->fetch_object()){
              $linkId=$lu->userId==$link->primaryId?$link->secondaryId:$link->primaryId;
              if($linkData=$this->query("SELECT firstName, lastName, emailAddress, userId FROM users WHERE userId=$linkId")->fetch_object()){
                $lu->linkedGuest=(Object) array(
                  "firstName"=>legacy_utf8($linkData->firstName),
                  "lastName"=>legacy_utf8($linkData->lastName),
                  "emailAddress"=>$linkData->emailAddress,
                  "userId"=>intval($linkData->userId)
                );

              }
            }



            try{
            $userData=$this->query("SELECT firstName, middleName, lastName, emailAddress, emailAlt, emailAlt FROM users WHERE userId={$lu->userId}")
              ->fetch_object();
              if(isset($userData->firstName)){
                $userData->firstName=legacy_utf8($userData->firstName);
              }
              if(isset($userData->lastName)){
                $userData->lastName=legacy_utf8($userData->lastName);
              }
              if(isset($userData->middleName)){
                $userData->middleName=legacy_utf8($userData->middleName);
              }
            }
            catch(Exception $e){

            }
            $lu->user=$userData;
            $lu->flightStatus=0;
            $lu->rsvp=array();

            $hasRsvp=false;
            if($rsvp=$this->query("SELECT rsvpStatus, rsvpData FROM rsvp WHERE userId={$lu->userId} AND listId={$list->listId}")->fetch_object()){
              $hasRsvp=true;

              $rsvp->rsvpStatus=intval($rsvp->rsvpStatus);
              // $rsvp->rsvpData=(Object) json_decode($rsvp->rsvpData);             

              $rsvp->rsvpData=json_decode($rsvp->rsvpData, true);

              foreach($rsvp->rsvpData as $field=>$value){
                if(!is_array($value)){                                       
                // if(isset($_GET['bdb']) && !is_array($value)){                                       
                                           
                  $value=legacy_utf8($value);
                  $value=str_replace("'","\'",$value);
                  $value=str_replace('"','\"',$value);
                  $value=str_replace("\n","",$value);
                  $value=str_replace("\r","",$value);                   
                  $rsvp->rsvpData[$field]=$value;               
                }

              }

              // foreach($rsvp->rsvpData as $field=>$value){
              //   if(isset($_GET['bdb']) && !is_array($value) && $value!=""){                                       
              //     echo "FIELD: $field VALUE: $value<br>";
              //   }                 
              // }
              $rsvp->rsvpData=(Object) $rsvp->rsvpData;
              // $rsvp->rsvpData=json_decode(json_encode($rsvp->rsvpData));
              $rsvp->rsvpData->firstName=isset($rsvp->rsvpData->firstName)?$rsvp->rsvpData->firstName:"";
              if(isset($rsvp->rsvpData->inboundFlight)){              
                if($rsvp->rsvpData->inboundFlight=="Yes"){
                  $lu->flightStatus=1;
                }
              }
              if(isset($rsvp->rsvpData->outboundFlight)){              
                if($rsvp->rsvpData->outboundFlight=="Yes"){
                  $lu->flightStatus=1;
                }
              } 
              
              $rsvp->prefName="";
              if(isset($rsvp->rsvpData->prefName)){
                $rsvp->prefName=$rsvp->rsvpData->prefName;
              }

              $lu->rsvp=$rsvp;    
            }
              if($lu->flightNumber!=""){
                $lu->flightStatus=2;
              }

              // if(isset($_GET['bdb'])){
              //   $test=json_encode($lu); 
              //   if($test==""){
              //     echo "FAILED AT LU User ID: {$lu->userId}<br>----<pre>";
              //     // var_dump($lu);
              //     echo"</pre>-----<br>";
              //   } else{
              //     echo "PASS!<br>";
              //   }            
              // }

            $lu->mailings=array();
            $lu->inviteCount=0;
            $lu->welcomeCount=0;
            if($mailRes=$this->query("SELECT mailType, sendTime FROM mail_log WHERE userId={$lu->userId} AND listId={$list->listId}")){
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
            $list->listUsers[]=$lu;

          }

          $adminData->lists[]=$list;
        }
      }

      $activeShips=array();
      if(isset($this->acl->userLevel)  && $this->acl->userLevel=="LST"){
        $listRes=$this->query("SELECT * FROM lists");
        $cLists=array();
        while($l=$listRes->fetch_object()){
          $cLists[]=array(
            'listId'=>intval($l->listId),
            'shipId'=>intval($l->shipId)
          );
        }
        $cLists=json_decode(json_encode($cLists));
        foreach($cLists as $list){
          if(in_array($list->listId,$this->acl->listAssignments)){
            
            $activeShips[]=$list->shipId;
          }
        }
        $activeShips=array_unique($activeShips);
      
        foreach($adminData->allShips as $key=>$item){
          if(!in_array($item->shipId, $activeShips)){
            unset($adminData->allShips[$key]);
          }
        }
        if(sizeof($adminData->allShips)==1){
          $ship=$adminData->allShips[0];
          $adminData->shipContext=$ship->shipId;
          $adminData->ship=$ship;
          $_SESSION['admShipContext']=$ship->shipId;
        }
      }

      
      $this->adminData=$adminData;
    }

    private function ShipImages($ship){
      $sql=<<<SQL
      SELECT * FROM files WHERE shipId={$ship->shipId} AND fileType<>'email'
SQL;
      $fileRes=$this->query($sql);

      while($file=$fileRes->fetch_object()){
        $file->fileId=intval($file->fileId);      
        switch($file->fileType){
          case "pdf":
            if($file->fileId==$ship->faqPdf){
              $ship->faqPdf=$file->filePathName;              
            }
          
            break;
          case "dashboard":
            foreach($ship->shipData->modules as $key=>$mod){               
              if($mod->image==$file->fileId){                  
                $mod->image=$file->filePathName;
                $ship->shipData->modules->$key=$mod;
              }              
            }
            foreach($ship->shipData->tools as $key=>$tool){               
              if($tool==$file->fileId){                  
                $tool=$file->filePathName;
                $ship->shipData->tools->$key=$file->filePathName;
              }              
            }
            if($ship->faqImage==$file->fileId){
              $fileName=$file->filePathName;
              // $fileName=pathinfo($fileName, PATHINFO_FILENAME);
              $ship->faqImage=$fileName;
            }
            break;
          case "logos":
            if($file->fileId==$ship->shipData->logo){
              $ship->shipData->logo=$file->filePathName;
            }
            break;
          case "icons":
            if($file->fileId==$ship->shipData->icon){
              $ship->shipData->icon=$file->filePathName;
            }
            break;
          case "headers":
            if($file->fileId==$ship->shipData->background){
              $ship->shipData->background=$file->filePathName;
            }
            break;
        }
      }   
      
      return $ship;
    }

    ///////// GUEST DATA
    public function LoadGuestData(){
      $guestData=new clsGuest;

      //Load all ships
      $shipContext=0;    
      if(isset($_SESSION['shipContext'])){
        $shipContext=$_SESSION['shipContext']; 
      }  
    
      $sql=<<<SQL
        SELECT * FROM ships ORDER BY shipId ASC
  SQL;
  
      $shipRes=$this->query($sql);
      while($ship=$shipRes->fetch_object()){
        $ship->shipId=intval($ship->shipId);
        $ship->shipData=json_decode($ship->shipData);      
        $ship=$this->ShipImages($ship);
        $ship->hidden=intval($ship->hidden);
        $guestData->allShips[]=$ship;  
      }
      
 

      if($this->userId>0){
        
        $sql=<<<SQL
          SELECT listId, shipId, rsvpStatus, rsvpData FROM rsvp WHERE userId={$this->userId}
SQL;

        $rRes=$this->query($sql);
        while($r=$rRes->fetch_object()){
          $r->listId=intval($r->listId);
          $r->shipId=intval($r->shipId);
          
          $r->rsvpStatus=intval($r->rsvpStatus);
          $r->rsvpData=json_decode($r->rsvpData);
          foreach($r->rsvpData as $field=>$item){      
            if($item && strlen($item)>0){
              $r->rsvpData->$field=html_entity_decode($item);
            }
          }
          foreach($guestData->allShips as $key=>$ship){
            if($r->shipId==$ship->shipId){              
              if($ship->hidden==0){
                $guestData->rsvp[]=$r; 
                
              }
            }
          }
           
        }
        

        $sql=<<<SQL
          SELECT * FROM listusers WHERE userId={$this->userId}
SQL;        
        
        $luRes=$this->query($sql);
        $validShips=array();
        while($lu=$luRes->fetch_object()){
          $validShips[]=intval($lu->shipId);
        }  
        $validShips=array_unique($validShips);     
      }

      if($shipContext>0){

        $guestData->shipContext=$shipContext;
        foreach($guestData->allShips as $ship){
          if($ship->shipId==$shipContext){
            $ship->contentCreationHeader=html_entity_decode(htmlspecialchars_decode($ship->contentCreationHeader ?? "") ?? "");
            $ship->contentCreationHeader=html_entity_decode(htmlspecialchars_decode($ship->contentCreationHeader ?? "") ?? "");
            $ship->irHeader=html_entity_decode(htmlspecialchars_decode($ship->irHeader ?? "") ?? "");
            $ship->irProdSupport=intval($ship->irProdSupport);
            $ship->irNoProdText=html_entity_decode(htmlspecialchars_decode($ship->irNoProdText ?? "") ?? "");
            $ship->irProdText=html_entity_decode(htmlspecialchars_decode($ship->irProdText ?? "") ?? "");
            $ship->agendaNotes=html_entity_decode(htmlspecialchars_decode($ship->agendaNotes ?? "") ?? "");
            $ship->irData=json_decode($ship->irData);
            $ship->photographyHeader=html_entity_decode(htmlspecialchars_decode($ship->photographyHeader ?? "") ?? "");                
            $ship->dashboardHeaderHtml=html_entity_decode(htmlspecialchars_decode($ship->dashboardHeaderHtml ?? "") ?? "");                
            $ship->dashboardHeaderReservation=html_entity_decode(htmlspecialchars_decode($ship->dashboardHeaderReservation ?? "") ?? "");                
            $guestData->ship=$ship;
            break;
          }
        }
        
        $sql=<<<SQL
          SELECT * FROM listusers WHERE userId={$this->userId} AND shipId=$shipContext;          
SQL;

       if($listUser=$this->query($sql)->fetch_object()){
        $listUser->refId=intval($listUser->refId);
        $listUser->listId=intval($listUser->listId);
        $listUser->userId=intval($listUser->userId);
        $listUser->shipId=intval($listUser->shipId);
        $listUser->sailingId=json_decode($listUser->sailingId);
        
        $listUser->departureAirport=legacy_utf8($listUser->departureAirport);
        $listUser->arrivalAirport=legacy_utf8($listUser->arrivalAirport);
        $listUser->addInfo=legacy_utf8($listUser->addInfo);
        $listUser->flightNumber=legacy_utf8($listUser->flightNumber);
        
        // sort($sailingId);
        // $sailingId=json_encode($sailingId);
        // $listUser->sailingId=json_decode($sailingId);       

        //Now sort the sailings by date...
        usort($guestData->sailings, function($a,$b){
          return $a->sailingDateStart <=> $b->sailingDateStart;
        });

        $sql=<<<SQL
          SELECT * FROM lists WHERE listId={$listUser->listId}
SQL;

        $list=$this->query($sql)->fetch_object();
        $list->listId=intval($list->listId);
        $list->shipId=intval($list->shipId);
        $list->sailingId=json_decode($list->sailingId);
        $list->inviteType=intval($list->inviteType);
        $list->modules=json_decode($list->modules);
        $list->notifications=json_decode($list->notifications);
        $list->allowReassign=json_decode($list->allowReassign);
        $list->immExceptions=json_decode($list->immExceptions);
        $list->allowGuests=intval($list->allowGuests);
        $list->allowToolbox=intval($list->allowToolbox);
        $list->allowFlightPrefs=intval($list->allowFlightPrefs);
        $shipMods=array();
        foreach((Array) $guestData->ship->shipData->modules as $mod){
          $shipMods[]=$mod;
        }

        foreach($list->modules as $mid=>$mod){                  
          foreach($shipMods as $smid=>$smod){
            if($smid==$mod->name){
              if(!$smod->enabled){
                $list->modules[$mid]->active=false;
              }             
            }
          }

        }

        $guestData->list=$list;

        $listUser->inviteType=intval($listUser->inviteType);       
        $guestData->listUser=$listUser;
        foreach($list->sailingId AS $sailingId){
          $sql=<<<SQL
            SELECT * FROM sailings WHERE sailingId=$sailingId
SQL;      
          $sail=$this->query($sql)->fetch_object();
          $sail->sailingId=intval($sail->sailingId);
          $sail->shipId=intval($sail->shipId);
          $sail->sailingDateStartFD=date('D. M. j, Y', strtotime($sail->sailingDateStart));
          $sail->sailingDateEndFD=date('D. M. j, Y', strtotime($sail->sailingDateEnd));
          $sail->sailingDateStartF=date('M. j, Y', strtotime($sail->sailingDateStart));
          $sail->sailingDateEndF=date('M. j, Y', strtotime($sail->sailingDateEnd));
          $sail->sailingDateStartS=date('n/j/Y',strtotime($sail->sailingDateStart));
          $sail->sailingDateEndS=date('n/j/Y',strtotime($sail->sailingDateEnd));     
          $sail->faqHtml=legacy_utf8(html_entity_decode(htmlspecialchars_decode(base64_decode($sail->faqHtml))));
          $sail->faqPdf=intval($sail->faqPdf);  
          $guestData->sailings[]=$sail;
        }

        // foreach($guestData->sailings as $key=>$item){
        //   $sId=$item->shipId;
        //   foreach($guestData->allShips as $ind=>$ship){
        //     if($ship->shipId==$sId){
        //       $guestData->allShips[$ind]->sailing=$item;
        //     }
        //   }
        // }
        
        // $jsonSailingId=json_encode($guestData->list->sailingId);
        $cond="";
        foreach($guestData->list->sailingId as $sId){
          $cond.="i.sailingId=$sId OR ";
        }
        $cond=substr($cond,0,-4);
        $sql=<<<SQL
          SELECT * FROM immersions
          WHERE shipId={$guestData->shipContext}           
SQL;
        
        if($imm=$this->query($sql)->fetch_object()){
          $imm->immId=intval($imm->immId);
          $imm->reqStatus=0;
          $imm->reqData="[]";
          if($ir=$this->query("SELECT * FROM immersion_requests WHERE immId={$imm->immId} AND userId={$this->userId}")->fetch_object()){
            $imm->reqStatus=$ir->reqStatus;
            $imm->reqData=$ir->reqData;
          }
          
          $imm->selectionType=intval($imm->selectionType);
          $imm->shipId=intval($imm->shipId);   
          // $imm->immersionData=$this->TextSafe($imm->immersionData, true);

          $imm->immersionData=json_decode($imm->immersionData);
          foreach($imm->immersionData as $eId=>$eItem){
            if(in_array($eItem->id,$list->immExceptions)){
              unset($imm->immersionData[$eId]);
            }
          }
          $guestData->immersionData=$imm;  
        }
//         $sql=<<<SQL
//           SELECT i.*, ir.reqStatus, ir.reqData, ir.userId AS irUserId FROM immersions AS i 
//           LEFT JOIN immersion_requests AS ir 
//           ON i.immId=ir.immId  
//           WHERE i.shipId={$guestData->shipContext}           
// SQL;
// AND ($cond)
// AND (i.listId={$guestData->list->listId} OR i.listId=0)


        // $imm=$this->query($sql)->fetch_object();
        // // echo $this->userId;die();
        // if(isset($imm)){
        //   $imm->immId=intval($imm->immId);
        //   $imm->selectionType=intval($imm->selectionType);
        //   $imm->shipId=intval($imm->shipId);   
        //   // $imm->immersionData=$this->TextSafe($imm->immersionData, true);

        //   $imm->immersionData=json_decode($imm->immersionData);
        //   foreach($imm->immersionData as $eId=>$eItem){
        //     if(in_array($eItem->id,$list->immExceptions)){
        //       unset($imm->immersionData[$eId]);
        //     }
        //   }
        //   $guestData->immersionData=$imm;  
        // }
        // $guestData->immersionData->immersionData=json_decode($guestData->immersionData->immersionData);
       }
      // $guestData=$this->GuestDataVariables($guestData);
       
      
      }

      if(isset($guestData->rsvp)){
        foreach($guestData->rsvp as $key=>$r){
          $shipId=$r->shipId;
          
          if($r->rsvpStatus==0){          
            foreach($guestData->allShips as $index=>$ship){
              if($ship->shipId==$shipId){
                array_splice($guestData->allShips, $index, 1);
              }
            }
            array_splice($guestData->rsvp,$key,1);
          }else{
            foreach($guestData->allShips as $index=>$ship){
              if($ship->shipId==$shipId){
                $guestData->allShips[$index]->rsvp=$r;
              }
            }
          }
        }
      }



      $guestData->multiSail=false;
      // var_dump($guestData->rsvp);
      // die();
      if(sizeof($guestData->rsvp)>1){
        $guestData->multiSail=true;
      }
      
      $this->guestData= (Object) $guestData;   
      if(!isset($guestData->ship)){
        $this->guestData->ship=(Object) null;
      } 
      if(isset($this->guestData->listUser)&&$this->guestData->shipContext>0){
        $this->guestData->ship->contentCreationHeader=$this->GuestDataVariables($this->guestData->ship->contentCreationHeader);
        $this->guestData->ship->agendaNotes=$this->GuestDataVariables($this->guestData->ship->agendaNotes);
        $this->guestData->ship->irHeader=$this->GuestDataVariables($this->guestData->ship->irHeader);
        foreach($this->guestData->ship->irData as $key=>$data){
          $this->guestData->ship->irData[$key]->text=$this->GuestDataVariables($data->text);
        }
        $this->guestData->ship->irProdText=$this->GuestDataVariables($this->guestData->ship->irProdText);
        $this->guestData->ship->irNoProdText=$this->GuestDataVariables($this->guestData->ship->irNoProdText);
        $this->guestData->ship->photographyHeader=$this->GuestDataVariables($this->guestData->ship->photographyHeader);
        $this->guestData->ship->dashboardHeaderHtml=$this->GuestDataVariables($this->guestData->ship->dashboardHeaderHtml);
        $this->guestData->ship->dashboardHeaderReservation=$this->GuestDataVariables($this->guestData->ship->dashboardHeaderReservation);
        if(isset($this->guestData->immersionData)){
          $this->guestData->immersionData->header=$this->GuestDataVariables($this->guestData->immersionData->header);
          
          foreach($this->guestData->immersionData->immersionData as $key=>$data){
            // $this->guestData->immersionData->immersionData[$key]->details=$this->GuestDataVariables($data->details);
          }
        }
      }
    }

    public function pre_dump($item){
      echo "<pre>";
      var_dump($item);
      echo "</pre>";
    }
    
    public function GuestDataVariables($data){
      $s=0;
      $e=0;
      $list=$this->guestData->list;
      if(isset($this->guestData->listUser)){
        $list->listUser=$this->guestData->listUser;
        $list->sailing=array();
        foreach($this->guestData->sailings as $key=>$sail){
          if($sail->sailingId==$this->guestData->list->sailingId[0]){
            $this->guestData->list->sailing[0]=$sail;
            $sailing=$sail;
          }
        }
        // $sailing=$this->guestData->listUser->sailingId;
        // $this->pre_dump($this->guestData->list->sailingId);
        foreach($this->guestData->sailings as $sx){
          if(in_array($sx->sailingId, $this->guestData->list->sailingId)){
            // $list->sailing[]=$sx;
          
          }
        }
        foreach($list->sailing as $sailing){
          if($s==0){
            $s=strtotime($sailing->sailingDateStart);
            $e=strtotime($sailing->sailingDateEnd);
          }
          if(strtotime($sailing->sailingDateStart)<$s){
            $s=strtotime($sailing->sailingDateStart);
          }
          if(strtotime($sailing->sailingDateEnd)>$e){
            $e=strtotime($sailing->sailingDateEnd);
          }
        }
        $userId=intval($this->guestData->listUser->userId);
        $list->user=$this->query("SELECT firstName, middleName, lastName, emailAddress, emailAlt FROM users WHERE userId=$userId")->fetch_object();
        $list->user->firstName=legacy_utf8($list->user->firstName);
        $list->user->middleName=legacy_utf8($list->user->middleName);
        $list->user->lastName=legacy_utf8($list->user->lastName);
        $startDate=$s;
        $endDate=$e;
        $s=date_create(date('Y-m-d h:m:00',$s));
        $e=date_create(date('Y-m-d h:m:00',$e));
        $ship=$this->guestData->ship;
        // $ship=$this->query("SELECT * FROM ships WHERE shipId={$list->shipId}")->fetch_object();

        $diff=date_diff($s,$e);
        $days=$diff->format("%a");
        $sn=$ship->shipName;
        $sn=explode(" ",$sn);
        $tag="";
        foreach($sn as $s){
          $tag.=ucfirst($s);
        }
        $vars=array(
          '%firstName%',
          '%lastName%',
          '%middleName%',
          '%middleInit%',
          '%emailAddress%',
          '%emailAlt%',          
          '%stateroom%',
          '%startMmm%',
          '%startMm%',
          '%startM%',
          '%startm%',
          '%startD%',
          '%startd%',
          '%startYYYY%',
          '%startYY%',
          '%startW%',
          '%startw%',
          '%endMmm%',
          '%endMm%',
          '%endM%',
          '%endm%',
          '%endD%',
          '%endd%',
          '%endYYYY%',
          '%endYY%',
          '%endW%',
          '%endw%',
          '%sailingLocation%',
          '%root%',
          '%days%',
          '%shipName%',
          '%startDateShort%',
          '%startDateLong%',
          '%startDateMD%',
          '%endDateShort%',
          '%endDateLong%',
          '%endDateMD%',
          '%irCutoffLong%',
          '%irCutoffShort%',
          '%irCutoffWw%',
          '%irCutoffW%',
          '%irCutoffMm%',
          '%irCutoffMmm%',
          '%irCutoffm%',
          '%irCutoffM%',
          '%irCutoffd%',
          '%irCutoffD%',
          '%irCutoffYY%',
          '%irCutoffYYYY%',
          '%shipNameTag%',
          '%daysww%',
          '%daysWw%',
          '%daysWW%'
        );

        $reps=array(
          $list->user->firstName,
          $list->user->lastName,
          $list->user->middleName,
          substr($list->user->middleName,0,1),
          $list->user->emailAddress,
          $list->user->emailAlt,
          $list->listUser->stateroom,
          date('F',$startDate),
          date('M',$startDate),
          date('m',$startDate),
          date('n',$startDate),
          date('d',$startDate),
          date('j',$startDate),
          date('Y',$startDate),
          date('y',$startDate),
          date('l',$startDate),
          date('D',$startDate),
          date('F',$endDate),
          date('M',$endDate),
          date('m',$endDate),
          date('n',$endDate),
          date('d',$endDate),
          date('j',$endDate),
          date('Y',$endDate),
          date('y',$endDate),
          date('l',$endDate),
          date('D',$endDate),
          $list->sailing[0]->sailingLocation,
          $this->root,
          $days,
          $ship->shipName,
          date('M. j',$startDate),
          date('F j',$startDate),
          date('n/j',$startDate),
          date('M. j',$endDate),
          date('F j',$endDate),
          date('n/j',$endDate),
          date('F j, Y',strtotime($ship->irCutoffDate ?? 0)),  
          date('M j, Y',strtotime($ship->irCutoffDate ?? 0)),  
          date('l',strtotime($ship->irCutoffDate ?? 0)),  
          date('D',strtotime($ship->irCutoffDate ?? 0)),  
          date('M',strtotime($ship->irCutoffDate ?? 0)),  
          date('F',strtotime($ship->irCutoffDate ?? 0)),  
          date('n',strtotime($ship->irCutoffDate ?? 0)),  
          date('m',strtotime($ship->irCutoffDate ?? 0)),  
          date('j',strtotime($ship->irCutoffDate ?? 0)),  
          date('d',strtotime($ship->irCutoffDate ?? 0)),  
          date('y',strtotime($ship->irCutoffDate ?? 0)),  
          date('Y',strtotime($ship->irCutoffDate ?? 0)),  
          '#'.$tag,
          strtolower($this->NumberToWord($days)),
          ucfirst($this->NumberToWord($days)),
          strtoupper($this->NumberToWord($days))
        );
        $data=str_replace($vars,$reps,$data ?? "");

        //Email images: %emailfile_48%
        $hasVars=true;
        while($hasVars){
          $pos=strpos($data, '%emailFile_');        
          if($pos===false){
            $hasVars=false;
            break;
          }        
          $endPos=strpos($data,'%',$pos+1);
          $var=substr($data,$pos,$endPos-$pos+1);
          $fileId=str_replace('%emailFile_','',$var);
          $fileId=str_replace('%','',$fileId);
          $fileId=intval($fileId); 
          if($file=$this->query("SELECT fileFullPath FROM files WHERE fileId=$fileId")->fetch_object()){
            $file=$this->root."/".$file->fileFullPath;
          }else{
            $file=$this->root.'/images/assets/image-not-available.jpg';
          }
          $data=str_replace($var,$file,$data);
        }

        //Unsub link with custom text
        //<a href="[unsubscribe]">unsubscribe here</a>
        //%unsubLink[unsubscribe here]%

        $hasVars=true;
        while($hasVars){
          $pos=strpos($data, '%unsubLink[');        
          if($pos===false){
            $hasVars=false;
            break;
          }        
          $endPos=strpos($data,'%',$pos+1);
          $var=substr($data,$pos,$endPos-$pos+1);
          $linkText=str_replace('%unsubLink[','',$var);
          $linkText=str_replace(']%','',$linkText);
          $linkText="<a href='[unsubscribe]'>$linkText</a>";
          $data=str_replace($var,$linkText,$data);
        }

        //Booking numbers
        $hasVars=true;
        while($hasVars){
          $pos=strpos($data, '%bookingNumber[');        
          if($pos===false){
            $hasVars=false;
            break;
          }        
          
          $endPos=strpos($data,'%',$pos+1);
          $var=substr($data,$pos,$endPos-$pos+1);
          $bookText=str_replace('%bookingNumber[','',$var);
          $bookText=str_replace(']%','',$bookText);
          $finalText="<b>".$list->listUser->reservationNo."</b>";
          if($list->listUser->reservationNo2!=""){
            $finalText.=$bookText." <b>".$list->listUser->reservationNo2."</b>";
          }
          $data=str_replace($var,$finalText,$data);
        }
        return $data;
      }
      return null;
    }

    public function TextSafe($text, $excludeQuotes=false){

      $text=str_replace(chr(226), "[[SQ]]",$text);
      $text=str_replace(chr(145), "[[SQ]]",$text);
      $text=str_replace(chr(146), "[[SQ]]",$text);
      $text=str_replace(chr(180), "[[SQ]]",$text);

      $text=str_replace(chr(147), '[[DQ]]',$text);
      $text=str_replace(chr(148), '[[DQ]]',$text);

      $text=str_replace(["\r","\n"],"",$text);
      $text=preg_replace("/\r|/\n", "", $text);
      
      $text=trim($text);
      
      if(!$excludeQuotes){
        $text=preg_replace("/[^A-Za-z0-9 \'\:\=<>\{\}\[\]\/\.,\+\-]/i","",$text);
      }else{
        $text=preg_replace("/[^A-Za-z0-9 \"\'\:\=<>\{\}\[\]\/\.,\+\_\-]/i","",$text);           
      }
      $text=str_replace("[[SQ]]","&apos;",$text);
      $text=str_replace("[[DQ]]","&quot;",$text);
      return $text;
    }
    
    public function InitUser($userData){
      $this->signedIn=true;
      $this->userId=$userData->userId;
      $this->firstName=$userData->firstName;
      $this->lastName=$userData->lastName;
      $this->acl=$userData->acl;
      $this->emailAddress=$userData->emailAddress;
      $this->emailAlt=$userData->emailAlt;
    }

    public function ReplaceLessVariables($style){
      //Get the less variables 

      foreach($this->lessVars as $var=>$val){
        $style=str_replace($var, $val, $style);
      }
      return $style;        
    }

    public function WriteStyles($styles, $customStyles){
  
      $style="";
      $publicFile=CORE_DOC_ROOT."site-root/styles/style.less";
      $tempFile=CORE_DOC_ROOT."site-root/styles/temp.txt";

      $cs=fopen($publicFile,'r');
      $currentSheet=fread($cs, filesize($publicFile));
      fclose($cs);
      
      $vars=$this->lessVars;

      //Get the styles
      foreach($styles as $item){
        $style.="\n\n/***** [[ $item.less ]] *****/\n\n";
        $style.=file_get_contents(CORE_DOC_ROOT."style-builder/$item.less");
      }

      //We only use the import command to make it work in dev, remove them for the site
      $style=str_replace("@import 'vars.less';", "", $style);
      
      //Replace the vars
      foreach($vars as $var=>$val){
        $style=str_replace($var, $val, $style);
      }
      

      if(isset($this->guestData->ship)){
        $guestData=$this->guestData;
      
        $checkinMode=false;
        if(isset($_SESSION['checkinMode'])&&$_SESSION['checkinMode']==1){
          $checkinMode=true;
          $currentDate=date('Y-m-d',time());
          $currentDate=date('Y-m-d',strtotime('December 7, 2022'));
        
          if($sailing=$this
            ->query("SELECT * FROM sailings WHERE '$currentDate' BETWEEN sailingDateStart AND sailingDateEnd")
            ->fetch_object()
          ){
            $shipId=$sailing->shipId;
            $guestData->shipContext=$shipId;
            foreach($guestData->allShips as $item){
              if($item->shipId==$shipId){
                $guestData->ship=$item;
                break;
              }
            }
          }
        }

        //Replace any variables
      }
      $style=str_replace("[__SITE_ROOT__]", $this->root, $style);
      // $style=str_replace("[__HEADER_IMAGE__]", $headerImage, $style);

      if($style!=$currentSheet){
        $pf=fopen($publicFile, 'w');
        fwrite($pf, $style);
        fclose($pf);
      }

      foreach($customStyles as $item){
        $source=CORE_DOC_ROOT."style-builder/$item.less";
        $target=CORE_DOC_ROOT."site-root/styles/$item.less";
        if(file_exists($target)){
          unlink($target);
        }
        $tf=fopen($target, 'w');
        $sf=fopen($source, 'r');
        $styleData=fread($sf,filesize($source));
        $styleData=str_replace("@import 'vars.less';","",$styleData);
        fwrite($tf,$styleData,filesize($source));
        fclose($tf);
        fclose($sf);
      }
    }


    public function WriteSiteMap(){
      $sql="SELECT * FROM pages WHERE noSitemap=0";
      $pageRes=$this->query($sql);
      $root=$this->root;
      $siteMap=<<<TEXT
<?xml version='1.0' encoding='UTF-8'?>
  <urlset 
    xmlns="https://www.sitemaps.org/schemas/sitemap/0.9" 
    xmlns:xsi="https://www.w3.org/2001/XMLSchema-instance" 
    xsi:schemaLocation="https://www.sitemaps.org/schemas/sitemap/0.9 https://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd">    
TEXT;
      while($page=$pageRes->fetch_object()){
        $url=$page->pageUrl;
        $lastMod=$page->lastMod;
        $lastMod=date('c',strtotime($lastMod));
        $siteMap.=<<<TEXT
    <url>
      <loc>$root$url</loc>
      <lastmod>$lastMod</lastmod>
    </url>

TEXT;
      }
      $siteMap.="</urlset>";
      $xml=fopen(CORE_DOC_ROOT.'site-root/sitemap.xml', 'w');
      fwrite($xml, $siteMap);
      fclose($xml);
    }

    public function GetSetting($settingName){
      $sql="SELECT * FROM settings WHERE settingName=?";
      $setRes=$this->Prepared($sql,'s',array($settingName));
      $setting=$setRes->fetch_assoc();
      return $setting['settingValue'];
    }

    public function LoadSessionUser($userRow){
      // This will load up the Core with relevant user info    
      $this->firstName=$userRow['firstName'];
      $this->lastName=$userRow['lastName'];
      $this->emailAddress=$userRow['emailAddress'];      
      $this->passwordHash=$userRow['hashedPw'];
      $this->acl=json_decode($userRow['acl']); 
  
      $this->highLight=$userRow['highlight'];
      if(isset($_SESSION['passwordMode'])){
        if($_SESSION['passwordMode']==1){
          $this->passwordMode=true;
        }
      }
      
    }

    public function CheckPermissions($objectAcl=array()){

      // This function will evaluate an object's permissions against the current user's permissions.

      /*
        User Levels:
        ============
        USR: Normal user
        MGR: Admin
        ADX: Executive Admin
        ADM: Super Admin

        Returns an array containing results:
        result = true (success) | false (failure)
        errors = array containing additional information for display if result returns false.  It 
        will never return a value if the result is true.

        Super Admins always have permissions to everything, no matter what.
      */

      if(isset($this->acl->userLevel) && $this->acl->userLevel=='ADM'){
        return array(
          'result'=>true,
          'errors'=>array()
        );
      }
  

      /*
        Sign-in check:  If the resource does not require the user to be signed in, it will
        check if it requires the users to be signed out.  If required, and the user is signed in, 
        this will return FALSE.  If it's not strictly required -OR- the user is not signed in, it will 
        return TRUE.

        If the resource does not require a user to be signed in, there is no point checking further 
        permissions, the check will terminate at this point.
      */
     
      $signedIn=false;
      $mediaSignedIn=false;
      $signedOut=false;

      if(isset($objectAcl['signedIn'])){
        $signedIn=$objectAcl['signedIn'];
      }

      if(isset($objectAcl['mediaSignedIn'])){
        $mediaSignedIn=$objectAcl['mediaSignedIn'];
      }

      if(isset($objectAcl['signedOut'])){
        $signedOut=$objectAcl['signedOut'];
      }

      // If the object requires user to be signed out
      if($signedOut && ($this->signedIn || $this->mediaSignedIn)){
        return array(
          'result'=>false,
          'errs'=>array(
            'This resource is only available to non-logged in users.'
          )
        );
      }

      // If the object does not require being signed in at all, it passes.
      if(!$signedIn && !$mediaSignedIn){
        return array(
          'result'=>true,
          'errs'=>array()
        );
      }

      // If the object requires admin be signed in
      if($signedIn && !$this->signedIn){
        return array(
          'result'=>false,
          'errs'=>array(
            'You must be signed in with elevated privileges to access this resource.'
          )
        );
      }

      // If the object requires media sign in
      if($mediaSignedIn && (!$this->mediaSignedIn && !$this->signedIn)){
        return array(
          'result'=>false,
          'errs'=>array(
            'You must be signed in to access this resource.'
          )
        );
      }
 
      /*
        Object-specific permissions: Even if a user has access by virtue of their user level, 
        a resource can still be denied through object permissions.  
      */

      $hasNoPerms=false;
      if(isset($objectAcl['permissions'])){
        // The object has a permission set specified.
        if(isset($this->acl['permissions'])){
          // The user has permissions specified.
          foreach($objectAcl['permissions'] as $perm=>$value){
            if(isset($this->acl['permissions'][$perm]) && !$this->acl['permissions'][$perm]){
              // The permission is specified, but it's false
              $hasNoPerms=true;
            }else{
              // The permission is not specified.
              $hasNoPerms=true;
            }
          }
        }else{
          // No permissions specified for this user.
          $hasNoPerms=true;
        }
        if($hasNoPerms){
          return array(
            'result'=>false,
            'errors'=>array(
                'You do not have the necessary object-level permissions to access this resource.'
              )
            );
        }
      }

      /*
        The user has passed all required checks.  If we've made it this far, the user may access 
        the resource.
      */
      return array(
        'result'=>true,
        'errors'=>array()
      );
    
    }

    public function Prepared($sql,$typeDefs=false,$params){
      $mysqli=new mysqli($this->sqlHost, $this->sqlUser, $this->sqlPassword, $this->sqlDb);
      
      if($mysqli->connect_error){
        exit('Error connecting to DB');
      }
      mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
      $mysqli->set_charset("utf8mb4");

      $stmt=$mysqli->prepare($sql);         
      if($typeDefs){
        $stmt->bind_param($typeDefs, ...$params); 
      }
      $stmt->execute();
      $this->insertId=$stmt->insert_id;
      $this->pReturnedRows=$stmt->affected_rows;
      $result=$stmt->get_result();
      return $result;
    } 

    public function GenerateToken($table='', $field='', $tokenSize=16){
      $token=$this->RandomChars($tokenSize);
      if($table==""){          
        return $token;
      }
      
      $tokenChecked=false;
      while(!$tokenChecked){
        $sql="SELECT $field FROM $table WHERE $field='$token'";
        $tRes=$this->query($sql);
        if($tRes->num_rows==0){
          $tokenChecked=true;
        }else{
          $token=$this->RandomChars($tokenSize);
        }
      }
      return $token;
    }

    public function GenerateFilename($table='', $field='', $tokenSize=32, $noVowels=true){
      $token=$this->RandomChars($tokenSize, $noVowels);
      if($table==""){          
        return $token;
      }
      
      $tokenChecked=false;
      while(!$tokenChecked){
        $sql="SELECT $field FROM $table WHERE $field='$token'";
        $tRes=$this->query($sql);
        if($tRes->num_rows==0){
          $tokenChecked=true;
        }else{
          $token=$this->RandomChars($tokenSize, $noVowels);
        }
      }
      return $token;
    }

    private function RandomChars($tokenSize=16, $noVowels=false){

      $characters='23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ';
      if($noVowels){
        $characters='23456789bcdfghjkmnpqrstvwxzBCDFGHJKMNPQRSTVWXZ';
      }
      $token='';
      for ($i=0;$i<$tokenSize;$i++) {
          $index = rand(0, strlen($characters) - 1);
          $token .= $characters[$index];
      }    
      return $token;
    }
  }

  class clsAdmin{
    public $allShips=array();
    public $allSailings=array();
    public $lists=array();
    public $ship=array();
    public $sailing=array();  
    public $shipContext=0;
    public $sailingContext=0;
  }

  class clsGuest{
    public $allShips=array();
    public $allSailings=array();
    public $ship=array();
    public $sailings=array();
    public $sailing=array();
    public $list=array();
    public $listUser=array();
    public $rsvp=array();
    public $shipContext=0;    
    public $multiSail=false;
    public $immersionData;
  }