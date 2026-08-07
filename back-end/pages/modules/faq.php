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
    $shipContext=$guestData->shipContext;

    $shipData=$guestData->ship;
    $shipId=-$guestData->ship->shipId;

    
    if($shipData->faqHtml!=""){
      $shipData->faqHtml=legacy_utf8(base64_decode($shipData->faqHtml));
    }
    $faqHtml=$shipData->faqHtml;
    $faqPdf=$shipData->faqPdf;

    foreach($guestData->sailings as $key=>$sail){
      if($sail->sailingId == $guestData->list->sailingId[0]){
        $guestData->list->sailing=$sail;
        break;
      }      
    }
    
    if($guestData->list->sailing->faqPdf>0){
      $faqPdf=$guestData->list->sailing->faqPdf;
      $faqPdf=$Core->query("SELECT filePathName FROM files WHERE fileId=$faqPdf")->fetch_object()->filePathName;
    }
    if($guestData->list->sailing->faqHtml!=""){
      $faqHtml=$guestData->list->sailing->faqHtml;
    }
    $faqHtml=$Core->GuestDataVariables($faqHtml);
    $guestData=json_encode($guestData);
  
    if($shipData->faqEnabled!=1){
      return <<<HTML
      <div id='app' v-cloak class='w-100 p-5 error-body'>
       
        
        <div class='w-100 text-center mt-3'>
          <h1>Access Denied</h1>
        </div>
        <div class='w-50 mx-auto mb-auto mt-4'>
          You do not have permission to access this page. You are receiving this message for one or more of the following reasons:
          <ul>
            <li>You are not logged in to your account</li>
            <li>Your user account does not have permission to access this page</li>
            <li>You clicked/typed the wrong link</li>
          </ul>          
        </div>
        <div class='w-50 mx-auto my-2 text-center'>
        <b-button variant='primary' class='my-3 ml-5 ml-lg-0' @click='backToDash()'><b-icon icon='arrow-left-circle-fill' class='mr-2'></b-icon> Back to Home</b-button>
        </div>
      </div>
      <script>
        new Vue({
          el:'#app',
          data:{

          },
          methods:{
            backToDash(){
              window.open('$root/dashboard','_self');
            }
          }
        });
      </script>
HTML;
    }

    $html=<<<HTML
      <div id='app' v-cloak class='p-1 p-lg-5 short-container'>
        <b-button variant='primary' class='my-3 ml-5 ml-lg-0' @click='backToDash()'><b-icon icon='arrow-left-circle-fill' class='mr-2'></b-icon> Back to Home</b-button>
        
        <div class='w-100 mt-4'>
          <div class='mx-auto w-75'>
            {$faqHtml}
            <hr>
            <b-button class='text-white' target='_blank' style='text-decoration: none !important;' variant='primary' href='$root/images/ships/{$shipData->shipData->folder}/pdf/$faqPdf'>
              <b-icon icon='cloud-arrow-down'></b-icon> Download PDF
            </b-button>
          </div>
        </div>
      </div>
      <script>
        new Vue({
          el:'#app',
          data:{
            guestData: $guestData
          },
          mounted(){

          },
          watch:{

          },
          methods:{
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