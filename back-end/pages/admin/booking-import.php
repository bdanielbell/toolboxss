<?php 

  function AdminSection($Core){
    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    

    $listId=0;
    $url=$_GET['page'];
    $url=str_replace("cms/booking-import","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);
    $action="";
    $listId=0;

    if(isset($url[0])){
      $listId=$url[0];
    }

    $list=array();
    if($listId>0){
      foreach($adminData->lists as $l){      
        if($l->listId==$listId){
          $list=$l;
          break;
        }
      }
    }

    $ship=json_encode($adminData->ship);
    $allShips=json_encode($adminData->allShips);
    $sailings=json_encode($adminData->allSailings);
    $list=json_encode($list);
    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3>Booking Import</h3>

      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            ship: $ship,
            sailings:$sailings,
            allShips:$allShips,
            listId:$listId,
            list:$list,
            updating:false,
            msgText:'',
            msgVariant:'',
          },
          methods:{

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