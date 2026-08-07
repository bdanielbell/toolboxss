<?php

  function ModuleContent($Core, $urlParts=array()){
    $root=$Core->root;
    $router=$Core->router;
    $root=$Core->root;
    $router=$Core->router;
    $shipContext=$Core->shipContext;

    $shipData=$Core->shipData;
    $shipId=-1;
    foreach($shipData as $id=>$ship){
      if($ship->shipId==$shipContext){
        $shipId=$id;
        break;
      }
    }

    $sql=<<<SQL
      SELECT l.*, lu.*, s.*, r.rsvpStatus AS rsvpStatus
      FROM listusers AS lu
      LEFT JOIN lists AS l
      ON lu.listId=l.listId
      LEFT JOIN sailings AS s 
      ON s.sailingId=lu.sailingId 
      LEFT JOIN rsvp AS r 
      ON s.sailingId=r.sailingId
      WHERE lu.userId={$Core->userId}
      AND lu.shipId=$shipContext
      LIMIT 1
SQL;

    
    $listData=array();
    $list=$Core->query($sql)->fetch_object();
    $showNotApproved='false';
    $rsvp=false;
    $rsvpContext=-1;
    $list->inviteType=intval($list->inviteType);
    $list->listId=intval($list->listId);
    $list->sailingId=intval($list->sailingId);
    $list->shipId=intval($list->shipId);
    $list->userId=intval($list->userId);
    unset($list->irData);
    $list->rsvpStatus=intval($list->rsvpStatus);
    $list->sailingDateStartF=date('D M j, Y', strtotime($list->sailingDateStart));
    $list->sailingDateEndF=date('D M j, Y', strtotime($list->sailingDateEnd));
    $Core->listData=$list;
    $listData=json_encode($list);
    $shipData=json_encode($shipData);
    $multiSail='false';
    $sql="SELECT * FROM listusers WHERE userId={$Core->userId} AND shipId != $shipId";
    $msRes=$Core->query($sql);
    if($msRes->num_rows>0){
      $multiSail='true';
    }
    
    $html=<<<HTML
    <div id='app' v-cloak class='p-5 short-container'>
      <b-button variant='primary' class='my-3' @click='backToDash()'><b-icon icon='arrow-left-circle-fill' class='mr-2'></b-icon> Back to Home</b-button>
      <div class='w-100 mt-4'>
        <div class='mx-auto w-75'>
          <h2>Page Title</h2>
        </div>
      </div>
    </div>
    <script>
      new Vue({
        el:'#app',
        data:{
          multiSail: $multiSail,
        },
        mounted(){

        },
        watch:{

        },
        methods:{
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