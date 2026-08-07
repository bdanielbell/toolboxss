<?php

  function ModuleContent($Core, $urlParts=array()){
    $root=$Core->root;
    $router=$Core->router;
    $guestData=$Core->guestData;

    $i=$guestData->immersionData;
    // $data=$Core->TextSafe($i->immersionData,true);
    $immersions=(Object) array();
    $reqData=(Object) array();

    $listData=json_encode($guestData->list);
    $ld=json_decode($listData);    
    foreach($ld->modules as $mod){
      if($mod->name=="immersion"){        
        if(!$mod->active){
          header("Location: /dashboard");
          die();
        }
      }
    }

    if(!is_null($i)){
      $data=$i->immersionData;

      $i->data=array();
      $i->selectionType=intval($i->selectionType);  
      $i->reqStatus=intval($i->reqStatus);
      $i->header=html_entity_decode($i->header);
      $reqData=json_encode(array());
      if($i->reqData!=""){
        $reqData=json_decode($i->reqData,true);
        $reqData=json_encode($reqData);
        unset($i->reqData);
      }    
      $i->immId=intval($i->immId);
    

      $sql=<<<SQL
        SELECT * FROM immersion_requests
        WHERE immId={$i->immId}
        AND reqStatus=2
        AND shipId={$guestData->ship->shipId}        
SQL;
      $irAll=$Core->query($sql);
      $capData=array();
      while($ir=$irAll->fetch_object()){
        // $capData=json_decode($ir->reqData);
        $cap=json_decode($ir->reqData,true);
        foreach($cap as $capId){
          if(!isset($capData[$capId])){
            $capData[$capId]=0;
          }
          $capData[$capId]++;
        }
      }
    
      foreach($data as $item){
        $item->locationName="";
        if($item->location>0){
          if($locRes=$Core->query("SELECT locationName FROM locations WHERE locationId={$item->location}")->fetch_object()){
            $item->locationName=base64_decode($locRes->locationName);
          }
        }
        $item->timeStartF=date('g:iA',strtotime($item->timeStart));
        $item->timeEndF=date('g:iA',strtotime($item->timeEnd));
        
        $item->flatDate=date('l F j',strtotime($item->timeStart));
        $item->unixDate=strtotime($item->timeStart);
        $item->capLimit=false;
        if(isset($item->capacity) && intval($item->capacity)>0){
          $item->capLimit=false;
          if(isset($capData) && sizeof($capData)>0){            
            $cap=intval($item->capacity);
            if(isset($capData[$item->id]) && $capData[$item->id]>=$cap){
              $item->capLimit=true;
            }else{
              $item->capLimit=false;
            }
          }
        }            
        $i->data[]=$item;  
      }
      // usort($i->data, function($a,$b){return $a->order <=> $b->order;});
      unset($i->immersionData);
      $immersions=$i;
      
    }else{
      $reqData=json_encode((Object) array());
    }
    $multiSail=$Core->sailings==1?"false":"true";

    if(isset($_GET['bdb'])){
      // $Core->pre_dump($immersions->data);
      // die();
    }

    // usort($immersions->data, function($a,$b){
    //   return $a->unixDate <=> $b->unixDate;
    // });
    $newImm=[];
    $sailing=$guestData->list->sailing[0];
    foreach($immersions->data as $key=>$item){      
      $immersions->data[$key]->title=trim($item->title);
      $item->title=trim($item->title);
      if($item->editStartDate>=$sailing->sailingDateStart && $item->editEndDate<$sailing->sailingDateEnd){
        $newImm[]=$item;
      }
    }
    $immersions->data=$newImm;
    
    
    usort($immersions->data, function($a,$b){
      $aComp=$a->unixDate;
      $bComp=$b->unixDate;
      if ($aComp == $bComp) {
        return 0;
      }
      return ($aComp < $bComp) ? -1 : 1;
    });

    $newImm=[];
    $skip=[];
    $text="";
    for($a=0;$a<count($immersions->data);$a++){
      $immA=$immersions->data[$a];
      $titleA=$immA->title;    
      if(in_array($a, $skip)){
        continue;
      }  
      $newImm[]=$immA;
      $text.= "Adding $a $titleA<br>";
      $group=[];
      for($b=0;$b<count($immersions->data);$b++){        
        if($a!=$b){
          $immB=$immersions->data[$b];
          $titleB=$immB->title;
          if($titleB==$titleA){
            $group[]=$immB;      
            $text.="Grouping $b $titleB<br>";
            $skip[]=$b;
          }          
        }
      }
      if(count($group)>0){
        usort($group, function($a,$b){
          $aComp=$a->unixDate;
          $bComp=$b->unixDate;
          if ($aComp == $bComp) {
            return 0;
          }
          return ($aComp < $bComp) ? -1 : 1;
        });        
        foreach($group as $item){
          $newImm[]=$item;
        }
      }
    }

    // if(isset($_GET['bdb'])){
      $immersions->data=[];
      foreach($newImm as $item){
        $immersions->data[]=$item;
      }      
    // }

    if(isset($_GET['bdb'])){
      // echo $text;die();
    }

    $immersions=json_encode($immersions);
    $list=json_encode($guestData->list);
    //$immersions=$Core->TextSafe($immersions,true);

    $guestData=json_encode($guestData);

    

    $html=<<<HTML
    <div id='app' v-cloak class='p-5 short-container'>
      <b-button variant='primary' class='my-3' @click='backToDash()'><b-icon icon='arrow-left-circle-fill' class='mr-2'></b-icon> Back to Home</b-button>

      <div class='w-100 mt-4'>
        <div class='mx-auto content-container'>          
          <h2>{{ (guestData.ship.shipData.immersionAlt ? guestData.ship.shipData.immersionAlt : "Immersion Sessions") }}</h2>
          <div class='mb-3' v-if='immersions.header' v-html='immersions.header'></div>
          <!--<template v-if='immersions.reqStatus==0'>
             <template v-if='immersions.selectionType==0'>
              You may choose as many or as few immersion sessions as you wish:
            </template>
            <template v-else-if='immersions.selectionType>0'>
              You 
              may select up to {{immersions.selectionType}} immersion session{{immersions.selectionType==1?'':'s'}} from the selection below:
            </template> 
          </template>-->
          <template v-if='guestData.ship.shipData.immLock'>
            <b-alert variant='warning' show class='my-3'>
            {{ (guestData.ship.shipData.immersionAlt ? guestData.ship.shipData.immersionAlt : "Immersion Sessions") }} are now closed.  If you need to make changes, please use our <a class='blue-link' href='$root/modules/requests' target='_self'>Request Changes</a> form
            </b-alert>
          </template>
          <template v-else>
            <template v-if='immersions.reqStatus>0'>
              <b-alert variant='warning' show class='my-3'>
                Your request has already been submitted.  If you need to make changes, please use our <a class='blue-link' href='$root/modules/requests' target='_self'>Request Changes</a> form
              </b-alert>
            </template>
          </template>
        </div>
        <template v-if='validImmersions.length==0'>
          <div class='my-3 p-3 mx-auto border rounded content-container'>
            Sorry, there are no items yet!
          </div>
        </template>
        <template v-else>
          <div
            class='my-3 p-3 mx-auto border rounded content-container'
            v-for='(i,iId) in validImmersions'
            :key="'imm-list-id-'+iId"            
          >                    
            <b-form-checkbox 
              :disabled='guestData.ship.shipData.immLock || i.titleLocked || (selectionData.length==immersions.selectionType && immersions.selectionType!=0 && !selectionData.includes(iId))||immersions.reqStatus>0||i.locked==1' 
              v-model='selectionData' 
              :value='i.id'
              @change="updateChecks(i.id)"
            >
              <b style='margin-bottom: 4px !important; font-size: 1.2em; color: #1c1d52;' v-html='i.title'></b><br>
              <b-alert variant='info' show v-if='i.locked==1 || i.capLimit && !i.titleLocked' class='my-2'>
                We apologize for the inconvenience, but this is full.
              </b-alert>
              <b-alert variant='info' show v-if='i.titleLocked' class='my-2'>
                You have already selected an event in this group.
              </b-alert>
              Date: <b>{{i.flatDate}}</b><br>
              Time: 
                <span v-if="i.timeStartF=='12:00AM' && i.timeEndF=='12:05AM'">
                  <i>TBD</i><br>
                </span>
                <span v-else>
                  <b>{{i.timeStartF}} to {{i.timeEndF}}</b><br>
                </span>
              <template v-if='i.locationName && i.locationName.length>0'>
                Location: <b>{{i.locationName}}</b>
              </template>
              <template v-else>
                Location: <i>TBD</i>
              </template>
              <hr v-if='i.details.length>0'>
              <p v-html='i.details'></p>
            </b-form-checkbox>          
          </div>
          <p class='my-2 w-75 mx-auto'>
          {{ (guestData.ship.shipData.immersionAlt ? guestData.ship.shipData.immersionAlt : "Immersion Sessions") }} are subject to change.
          </p>
          <div class='w-75 mx-auto'>
            <b-alert :variant='msgVariant' class='my-2' show v-model='msgShow' dismissible>{{msgData}}</b-alert>
            <b-button variant='primary' :disabled='guestData.ship.shipData.immLock || immersions.reqStatus>0 || this.proc' @click='submitRequest' class='my-2'>
              <b-spinner small class='mr-2' v-if='this.proc'></b-spinner>
              {{immersions.reqStatus==0?'Submit your request':'Your request has already been submitted'}}            
            </b-button>
          </div>
        
        </template>
      </div>
    </div>
    <script>
      new Vue({
        el:'#app',
        data:{
          guestData:$guestData,
          list:$list,
          multiSail: $multiSail,
          immersions: $immersions,
          selectionData:$reqData,
          msgData:'',
          msgShow:false,
          msgVariant:'',
          proc:false
        },
        mounted(){
          // this.selectionData=JSON.parse(this.selectionData);
          console.log(this.immersions)
          this.immersions.data.forEach(item=>{
            item.titleLocked=false
          })
        },
        watch:{
          selectionData(){
            this.immersions.data.forEach(item=>{  
              item.titleLocked=false            
            })
            this.selectionData.forEach(id=>{
              var index=this.immersions.data.findIndex(x=>x.id==id)                        
              var title=this.immersions.data[index].title.trim()
              
              var checked=this.selectionData.includes(id)?true:false    
              this.immersions.data.forEach(item=>{  
                if(item.title.trim()==title && item.id!=id){                  
                  item.titleLocked=true
                }
              })
            })
          }
        },
        methods:{
          updateChecks(id){            

          },
          submitRequest(){
            this.msgData="";
            this.msgShow=false;
            if(this.selectionData.length==0){
              this.msgData="Please select at least one immersion session.  If you do not wish to attend any media immersions, there is no need to complete this form.";
              this.msgVariant='danger';
              this.msgShow=true;
              return;
            }
            this.proc=true;
            axios.post('$router',{
              action:'ImmersionRequest',
              route:'dashboard',
              immId:this.immersions.immId,
              reqData:this.selectionData,
              list:this.list
            }).then(response=>{
              var data=response.data;
              if(data.result==1){
                this.immersions.reqStatus=1;
                this.msgVariant='success';
                this.msgData="Your request has successfully been submitted.";
                this.msgShow=true;
              }
              this.proc=false;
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
          validImmersions(){
            var vImms=[];
            for(var a=0;a<this.immersions.data.length;a++){              
              var thisImm=this.immersions.data[a];                                        
              var sailing=this.list.sailing[0];
              if(thisImm.editStartDate>=sailing.sailingDateStart && thisImm.editEndDate<sailing.sailingDateEnd){
                vImms.push(thisImm);
              }              
            }
            return vImms;
          }
        }
      });
    </script>
HTML;
  return $html;

  }