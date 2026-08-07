<?php

  function PageContent($Core, $urlParts=array()){
    $mod=$urlParts[0];
    $root=$Core->root;
    $guestData=$Core->guestData;
    $shipContext=$guestData->shipContext;
    $ship=$guestData->ship;
    if($shipContext==0){
      header("Location: $root",true);
      return;
    }

    if($ship->rsvp->rsvpStatus==0){
      header("Location: $root/rsvp",true);
      exit;     
    }
    
    if(file_exists(CORE_DOC_ROOT."pages/modules/$mod.php")){
      $modRedir=json_decode($ship->moduleRedirect ?? "{}");
      $reject=false;
      if(isset($modRedir->$mod) && $modRedir->$mod!=""){
        $reject=true;
      }
      if(!$reject){
        require CORE_DOC_ROOT."pages/modules/$mod.php";    
        return ModuleContent($Core);
      }
    }

    return <<<HTML

    <div id='app' v-cloak class='p-5 short-container'>
      <h2>Module not found!</h2>
      The page you requested does not exist.  This could be for one or more of the following reasons:
      <ul class='my-2'>
        <li>The link you typed is mispelled or incomplete</li>
        <li>The url no longer exists or was removed</li>
        <li>You do not have access to this resource</li>
      </ul>
      Please check your link and try again, or contact us if you need further assistance.
    </div>
    <script>
      new Vue({
        el:'#app',
        data:{}

      });
    </script>
HTML;    
    
  }