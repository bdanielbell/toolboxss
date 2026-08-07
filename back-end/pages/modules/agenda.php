<?php
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
  function ModuleContent($Core, $urlParts=array()){
    $root=$Core->root;
    $router=$Core->router;

    $shipContext=$Core->shipContext;

    $shipData=$Core->shipData;
    // $shipId=-1;
    // foreach($shipData as $id=>$ship){
    //   if($ship->shipId==$shipContext){
    //     $shipId=$id;
    //     break;
    //   }
    // }
    $shipId=$Core->shipIdJson;
    
    $list=$Core->currentList;
    // echo $list->jsonSailingId;die();

    $guestData=$Core->guestData;

    $listData=json_encode($guestData->list);
    $ld=json_decode($listData);    
    foreach($ld->modules as $mod){
      if($mod->name=="agenda"){        
        if(!$mod->active){
          header("Location: /dashboard");
          die();
        }
      }
    }

    $shipId=$guestData->ship->shipId;
    $shipContext=$guestData->shipContext;
    $list=$guestData->list;
    // $list->jsonSailingId=json_encode($list->sailingId);
      
    $agenda=$Core->GetUserAgenda($Core->userId, $list->sailingId, $shipId, true);
    $agenda=json_encode($agenda);
    $listData=json_encode($list);
    $ship=$guestData->ship;
    $ship=json_encode($ship);
    

    $multiSail=json_encode($guestData->multiSail);

    $listId=$guestData->list->listId;
    $userId=$guestData->listUser->userId;

    $html=<<<HTML
    <div id='app' v-cloak class='p-3 p-lg-5 short-container'>
      <b-button variant='primary' class='my-3' @click='backToDash()'><b-icon icon='arrow-left-circle-fill' class='mr-2'></b-icon>Back to Home</b-button>
      <div class='my-5' v-if='ship.rsvp.rsvpStatus<5'>
        Your invitation has not been approved yet.
        <div class='w-100 text-center mt-3' v-if='multiSail'>
          <a class='change-link' @click='changeShip'>Manage another sailing</a>
        </div>
      </div>
      <template v-else>
        <template v-if='agenda.length==0'>
          <b-alert variant='warning' class='m-5 p-3 text-center' show>
            Your agenda has not been established yet.  Check back soon!
            <div class='w-100 text-center mt-3' v-if='multiSail'>
              <a class='change-link' @click='changeShip'>Manage another sailing</a>
            </div>
          </b-alert>
        </template>
        <template v-else>
        <!-- <div class='w-100 text-left my-3 agenda-item' v-if='multiSail'> -->
          <!-- <div class='my-2'><a class='change-link' @click='changeShip'>Manage another sailing</a></div> -->
        <!-- </div> -->
        <h2 class='text-left'>Agenda for {$Core->firstName} {$Core->lastName}</h2>
          <b-row 
            class='w-100 mb-4'
            v-for='(agendaItem,aId) in agenda'
            :key="'agenda-list-id-'+aId"
          >            
            <b-col cols='12'>
              <hr>
              <h4>{{aId}}</h4>
              <b-row 
                class='w-100'
                v-for='(a, itemId) in agendaItem'
                :key="'agenda-item-id-'+itemId"
              >
                <b-col cols='12' lg='2' class='text-left text-lg-right'>
                  <template v-if='a.timeStartF==a.timeEndF'>
                    {{a.timeStartF}}
                  </template>
                  <template v-else>
                    {{a.timeStartF}} - {{a.timeEndF}}
                  </template>
                  <p v-if="a.itemType=='Immersion'">
                    <i>Immersion Session</i>
                  </p>
                </b-col>
                <b-col cols='12' lg='10'>
                  <template v-if="a.itemType=='Immersion'">
                    <b v-html='a.agendaTitle'></b><br>
                    <template v-if='a.locationName && a.locationName.length>0'>
                      <i>Location</i>: {{a.locationName}}<br>
                    </template> 
                    <div v-if='a.immersionDescription && a.immersionDescription.length>0'>
                      {{a.immersionDescription}}
                    </div>
                    <div v-if='a.lineDetails && a.lineDetails.length>0' v-html='a.lineDetails'></div>
                  </template>
                  <template v-else> <!-- v-if="a.itemType=='Agenda'"> -->
                    <b v-html='a.agendaTitle'></b><br>
                    <template v-if='a.locationName && a.locationName.length>0 && a.locationId>0'>
                      <i>Location</i>: {{a.locationName}}<br>
                    </template>                     
                    <div v-if='a.agendaDetails.length>0'>{{a.agendaDetails}}</div>
                    
                  </template>
                  <hr v-if='(itemId+1)!=agendaItem.length'>
                </b-col>
              </b-row>
            </b-col>
          </b-row>
          <div 
            v-if='ship.agendaNotes && ship.agendaNotes.length>0' 
            v-html='ship.agendaNotes' 
            class='my-4 mx-auto p-4 w-100 border rounded'
          ></div>
          <div class='w-100 text-center text-lg-right'>
            <b-button variant='primary' @click='printAgenda'>Printer Friendly Version</b-button>
          </div>
          
        </template>
      </template>

    </div>
    <script>
      new Vue({
        el:'#app',
        data:{
          listId:$listId,
          userId:$userId,
          agenda:$agenda,
          shipContext:$shipId,
          multiSail:$multiSail,
          ship:$ship,
          listData:$listData
        },
        mounted(){

        },
        watch:{

        },
        methods:{
          printAgenda(){
            axios.post('$router',{
              action:'PrintAgendas',
              route:'pdf',
              listId:this.listId,
              userId:this.userId
            }).then(response=>{
              var data=response.data;
              if(data.result==1){
                var file=data.file;
                window.open('$root/get-temp-file.php?fileId='+file, '_self');
              }
            });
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