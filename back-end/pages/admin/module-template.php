<?php 

  function AdminSection($Core){
    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    
    $itemId=0;
    $action='';
    $url=$_GET['page'];
    $url=str_replace("cms/TEMPLATE-PAGE-NAME","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);

    if(isset($url[0])){
      $action=$url[0];
    }
    if(isset($url[1])){
      $itemId=intval($url[1]);
    }
    $ship=json_encode($adminData->ship);
    $allShips=json_encode($adminData->allShips);
    $sailings=json_encode($adminData->allSailings);
    $html=<<<HTML
      <div id='app' class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3>Title</h3>

      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            ship: $ship,
            sailings:$sailings,
            allShips:$allShips,
            action:'$action',
            itemId:$itemId,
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