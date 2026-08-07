<?php

  function ModuleContent($Core, $urlParts=array()){
    $root=$Core->root;
    $router=$Core->router;
    $root=$Core->root;
    $router=$Core->router;
    $guestData=$Core->guestData;
    $shipContext=$guestData->shipContext;

    $listData=json_encode($guestData->list);
    $ld=json_decode($listData);    
    foreach($ld->modules as $mod){
      if($mod->name=="flight"){        
        if(!$mod->active){
          header("Location: /dashboard");
          die();
        }
      }
    }

    $shipData=$guestData->ship;
    $shipId=-$guestData->ship->shipId;
    $list=$guestData->list;
//     $jsonSailingId=json_encode($list->sailingId);
//     $sql=<<<SQL
//       SELECT * FROM rsvp WHERE userId={$Core->userId} AND 
//         JSON_CONTAINS('{$jsonSailingId}', CAST(sailingId AS CHAR))
// SQL;
//     $rsvp=$Core->query($sql)->fetch_object();
//     $flightData=array();
//     if($rsvp){
//       $flightData=json_decode($rsvp->rsvpData);
//     }
    $flightData=$guestData->ship->rsvp->rsvpData;
    $flightData=json_encode($flightData);
    $listData=json_encode($list);
    $listUser=json_encode($guestData->listUser);
    $multiSail=json_encode($guestData->multiSail);
    $guestData=json_encode($guestData);
    $html=<<<HTML
      <div id='app' v-cloak class='p-1 p-lg-5 short-container'>
        <b-button variant='primary' class='my-3 ml-5 ml-lg-0' @click='backToDash()'><b-icon icon='arrow-left-circle-fill' class='mr-2'></b-icon> Back to Home</b-button>
   
        <div class='w-100 mt-4'>
          <div class='mx-auto w-75' v-if="flightInfo.findIndex(x=>x.title=='Flight Confirmation Number')>-1">
            <h2>Flight Details</h2>
            <p>
              Your flights have been booked, and the confirmation details are below. Note that all flights are listed in local time. Additionally, roundtrip 
              transportation will be provided between the ship and the airport.
            </p>
                               
            <p>Please reach out to your Royal Caribbean PR contact if you have any questions.</p>            

            <div class='mt-3'>
              <b-row 
                class='w-100 my-2'
                v-for='(fd,fdId) in flightInfo'
                :key="'flight-data-item-id-'+fdId"
              >
                <b-col cols='12' lg='4' class='text-left text-lg-right'><b>{{fd.title}}</b></b-col>
                <b-col cols='12' lg='8'>
                  {{fd.value}}
                </b-col>
              </b-row>
            </div>
            <!-- <b-alert variant='warning' v-if='flightInfo.length==0' show>

              You have not requested any flight assistance.  If you would like to request flight assistance, please use our <a href='$root/modules/requests'>Requests & Changes</a> form.
            </b-alert> -->

          </div>
          <div class='mx-auto w-75'  v-else>
            <h2>Flight Details</h2>
            <p>
              Royal Caribbean will handle flight arrangements for the assigned journalist or influencer - Additional guests are responsible for their individual travel 
              arrangements. The Royal Caribbean travel department will do its best to accommodate requests, but please note arrangements will primarily be based on 
              flight availability.
              Roundtrip transportation will be provided between between the airport and the ship. More details are available in the event FAQs.
            </p>
            <p>Please reach out to your PR contact with questions.</p>            
          
            <div class='mt-3'>
              <b-row 
                class='w-100 my-2'
                v-for='(fd,fdId) in flightInfo'
                :key="'flight-data-item-id-'+fdId"
              >
                <b-col cols='12' lg='4' class='text-left text-lg-right'><b>{{fd.title}}</b></b-col>
                <b-col cols='12' lg='8'>
                  {{fd.value}}
                </b-col>
              </b-row>
            </div>
          </div>
        </div>
      </div>
      <script>
        new Vue({
          el:'#app',
          data:{
            guestData:$guestData,
            multiSail: $multiSail,
            listData: $listData,
            listUser: $listUser,
            flightData:$flightData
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
            flightInfo(){              
              var info=[];                 
              if(this.listUser.flightNumber && this.listUser.flightNumber.length>0){
                var list=this.listUser;       
                Object.keys(list).forEach(function(key,val){
                  if(!list[key]){
                    list[key]="";
                  }
                });
                list.flightNumber.length>0?info.push({title:'Flight Confirmation Number',value:list.flightNumber}):null;
                list.departureAirport.length>0?info.push({title:'Departure Airport',value:list.departureAirport}):null;
                list.departureTime.length>0?info.push({title:'Departure Time',value:list.departureTime}):null;
                list.arrivalAirport.length>0?info.push({title:'Final Destination Airport',value:list.arrivalAirport}):null;
                list.arrivalTime.length>0?info.push({title:'Final Destination Time',value:list.arrivalTime}):null;
                list.addInfo.length>0?info.push({title:'Additional Information',value:list.addInfo}):null;
              }else{                
                var flight=this.flightData;
                Object.keys(flight).forEach(function(key,val){
                  if(!flight[key]){
                    flight[key]="";
                  }
                });
                flight.outboundAirport && flight.outboundAirport.length>0?info.push({title:'Departure airport (from)',value: flight.outboundAirport}):null;
                flight.inboundAirport && flight.inboundAirport.length>0?info.push({title:'Arrival airport (to)',value: flight.inboundAirport}):null;
                flight.loyaltyNumber && flight.loyaltyNumber.length>0?info.push({title:'Loyalty number',value: flight.loyaltyNumber}):null;
                flight.seatPreference && flight.seatPreference.length>0?info.push({title:'Seat Preference',value: flight.seatPreference}):null;
                flight.other && flight.other.length>0?info.push({title:'Other (e.g. special date request)',value: flight.other}):null;

              }
              return info;
            }
          }
        });
      </script>
HTML;
    return $html;
  }