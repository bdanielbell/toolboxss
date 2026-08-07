<?php

  function ModuleContent($Core, $urlParts=array()){
    $root=$Core->root;
    $router=$Core->router;
    $guestData=$Core->guestData;

    $listData=json_encode($guestData->list);
    $ld=json_decode($listData);    
    foreach($ld->modules as $mod){
      if($mod->name=="requests"){        
        if(!$mod->active){
          header("Location: /dashboard");
          die();
        }
      }
    }
    
    $list=$guestData->list;
    $list=json_encode($list);
    $shipName=$guestData->ship->shipName;
    $ship=json_encode($guestData->ship);

    $html=<<<HTML
    <div id='app' v-cloak class='p-5 short-container'>
      <b-button variant='primary' class='my-3' @click='backToDash()'><b-icon icon='arrow-left-circle-fill' class='mr-2'></b-icon> Back to Home</b-button>
      <div class='w-100 mt-4'>
        <div class='mx-auto content-container'>
          <h2>Special Requests and Changes</h2>
          <template v-if='!reqSent'>
            <p>
              Please let us know if you have new requests or changes to details you have shared with us here in the <i v-if="!ship.shipData.noItalics">$shipName</i><span v-else>$shipName</span> Toolbox.             
            </p>
            <b-row class='w-100 my-4'>
              <b-col cols='12' lg='3'>
                <h5>Type of Request</h5>
              </b-col>
              <b-col cols='12' lg='9'>
                <b-form-select v-model='reqSubject'>
                  <b-form-select-option value=''>Please choose one...</b-form-select-option>
                  <b-form-select-option v-if="modEnabled('content')" value='Content Creation Support'>Content Creation Support</b-form-select-option>
                  <b-form-select-option value='Dining'>Dining</b-form-select-option>
                  <b-form-select-option v-if="modEnabled('photography')" value='Photography Requests'>Photography Requests</b-form-select-option>
                  <b-form-select-option v-if="modEnabled('interview')" value='Interview Requests'>Interview Requests</b-form-select-option>
                  <b-form-select-option v-if="modEnabled('immersion')" value='Immersion Session'>Immersion Requests</b-form-select-option>
                  <b-form-select-option value='Other'>Other</b-form-select-option>
                </b-form-select>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='12' lg='3'>
                <h5 class='mb-0'>Request Details</h5>
                <i class='undernote'>(e.g., allergies, mobility needs, content creation support requests, etc.)</i>
              </b-col>
              <b-col cols='12' lg='9'>
                <b-form-textarea rows='8' v-model='reqBody'></b-form-textarea>
              </b-col>
            </b-row>
          </template>
          <b-alert v-model='msgShow' dismissible class='my-2' :variant='msgVariant' v-html='msgData'></b-alert>
          <b-button variant='primary' :disabled='proc' v-if='!reqSent' @click='submitRequest'>
            <b-spinner small v-if='proc' class='mr-2'></b-spinner>
            Submit Request
          </b-button>
        </div>
      </div>
    </div>
    <script>
      new Vue({
        el:'#app',
        data:{
          reqSubject:'Toolbox Change',
          reqBody:'',
          proc:false,
          msgShow:false,
          msgVariant:'',
          msgData:'',
          reqSent:false,
          list:$list,
          ship:$ship
        },
        mounted(){

        },
        watch:{

        },
        methods:{
          modEnabled(mod){
            var mods=this.list.modules;
            for(var a=0;a<mods.length;a++){
              if(mods[a].name==mod){
                return mods[a].active;              
              }
            }
          },
          submitRequest(){
            this.msgShow=false;
            this.msgData='';
            var errs=[];
            if(this.reqSubject.length==0){
              errs.push("Select a request type.");
            }
            if(this.reqBody.length==0){
              errs.push("Provide details about your request");
            }
            if(errs.length>0){
              var msgData="Your request could not be submitted due to the following reason"+
              (errs.length>1?"s":"")+"<ul class='mt-2'>";
              for(var a=0;a<errs.length;a++){
                msgData+="<li>"+errs[a]+"</li>";
              }
              msgData+="</ul>Please correct the above error"+(errs.length==1?"":"s")+" and try again.";
              this.msgData=msgData;
              this.msgVariant="danger";
              this.msgShow=true;
              return;
            }
            this.proc=true;
            axios.post('$router',{
              action:'RequestChange',
              route:'dashboard',
              reqSubject:this.reqSubject,
              reqBody:this.reqBody,
              list:this.list
            }).then(response=>{
              var data=response.data;
              if(data.result==1){
                this.msgData="Your request has successfully been submitted!";
                this.msgVariant="success";
                this.msgShow=true;
                this.reqSent=true;
              }
              this.proc=false;
            })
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