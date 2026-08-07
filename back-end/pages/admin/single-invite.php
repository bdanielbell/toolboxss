<?php 

  function AdminSection($Core){
    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    
    $listId=0;
    $userId=0;
    $list=array();
    $user=array();
    if(isset($_GET['userId'])){
      $userId=intval($_GET['userId']);
    }
    if(isset($_GET['listId'])){
      $listId=intval($_GET['listId']);
      foreach($adminData->lists as $item){
        if($item->listId==$listId){
          $list=$item;
          foreach($list->listUsers as $lu){
            if($lu->userId==$userId){
              $user=$lu;
            }
          }
          break;
        }
      }
    }

    $list=json_encode($list);
    $user=json_encode($user);

    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3>Single Invite</h3>
        <b-alert variant='danger' show v-if='list.length==0 || user.length==0'>
          List/User data missing! If you followed a link to this page, please disregard. This page is not meant to be linked!
          Otherwise, please report this to site management for error investigation!
        </b-alert>

      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            list:$list,
            user:$user,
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