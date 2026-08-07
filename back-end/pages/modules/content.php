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

function clean($text)
{
    $parts = explode(' ', $text);
    foreach ($parts as $key => $value)
        $parts[$key] = preg_replace('/\s/', ' ', $value);
    return implode(' ', $parts);
}

  function ModuleContent($Core, $urlParts=array()){
    $root=$Core->root;
    $router=$Core->router;
    $root=$Core->root;
    $router=$Core->router;
    
    $guestData=$Core->guestData;
    $listData=json_encode($guestData->list);
    $ld=json_decode($listData);    
    foreach($ld->modules as $mod){
      if($mod->name=="content"){        
        if(!$mod->active){
          header("Location: /dashboard");
          die();
        }
      }
    }
    $ccOptions=json_encode(json_decode($guestData->ship->contentCreationItems));

    $shipContext=$guestData->shipContext;
    $multiSail=json_encode($guestData->multiSail);
    $list=json_encode($guestData->list);
    $ship=json_encode($guestData->ship);

    $locked=false;
    $listId=$guestData->list->listId;
    $userId=$Core->userId;
    $selected=array();
    $details="";
    if($cc=$Core->query("SELECT * FROM content_creation WHERE listId=$listId AND userId=$userId")->fetch_object()){
      if($cc->refId>0){
        $details=legacy_utf8($cc->details);
        $details = str_replace(PHP_EOL,"\\n",json_encode($details));
        $details=substr($details,1);
        $details=substr($details,0,-1);
        $details=str_replace("'","\'", $details);
        $details=str_replace('"','\"',$details);        
        $selected=json_decode($cc->items);
        $selected=json_decode($cc->items_new);
        $locked=true;
      }
    }
    $selected=json_encode($selected);
   
    $locked=json_encode($locked);
    
    $html=<<<HTML
    <div id='app' v-cloak class='p-3 p-lg-5 short-container'>
      <b-button variant='primary' class='my-3' @click='backToDash()'><b-icon icon='arrow-left-circle-fill' class='mr-2'></b-icon> Back to Home</b-button>
      <div class='w-100 mt-4'>
        <div class='mx-auto content-container'>
          <h2>COMPLIMENTARY CONTENT CREATION AND TV PRODUCTION SUPPORT</h2>
          <p v-html='ship.contentCreationHeader'></p>
          <b-alert variant='warning' v-if='locked' show class='my-2'>
            You have already submitted a request. If you would like to change your request, please use the <a href='$root/modules/requests'>Requests & Changes</a> form.
          </b-alert>
          <div class='my-2 border rounded p-3'>
            <template v-if='!success'>
              <h4>Please check the options you would like to request and include details below:</h4>
              
              <b-form-checkbox
                v-for='(o,oId) in options'
                :key="'cc-option-id-'+oId"
                v-model='selected'
                :value='o.id'
                class='my-2'
                :disabled='locked'
              >
                <!-- <span v-html="oId==options.length-1"></span> {{o=='Other'?' (please include details below)':''}} -->
                <div class="pt-1" v-html="o.label"></div>
              </b-form-checkbox>
              <b class='my-2'>Details</b>
              <b-form-textarea :disabled='locked' rows='8' v-model='details'></b-form-textarea>
              <!-- <div class='my-3' v-if='interviewEnabled'>
                <b>If you are interested in scheduling a filmed interview, fill out the <a href='$root/modules/interview'>Interview Request form here</a>.</b>
              </div> -->
              <b-alert v-if='msgShow' show v-html='msgData' class='my-2' :variant='msgVariant'></b-alert>
              <b-button v-if='!locked' :disabled='proc' variant='primary' class='my-2' @click='submitRequest'>
                <b-spinner small v-if='proc' class='mr-2'></b-spinner>
                Submit Request
              </b-button>
            </template>
            <template v-else>
              <b-alert variant='success' show class='my-2'>
                Thank you for your submitting your request. We will review this request and be in contact with you shortly.
              </b-alert>
            </template>            
          </div>


          <div class='mt-5 text-center'>
            AVAILABLE GOPRO AND AUDIO/VIDEO ACCESSORIES
            <b-row class='w-100'>
              <b-col
                cols='12'
                lg='3'
                v-for='(acc,accId) in accessories'
                :key="'acc-id-'+accId"
                class='text-center mx-auto'
              >
                <img :src="'$root/images/assets/accessories/'+acc.img+'.jpg'" style="width: 200px;"/>
                <p>{{acc.title}}</p>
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
          accessories:[
            {title:'GoPro camera', img:'gopro'},
            /*{title:'iPhone 14 Pro Max',img:'iphone-max'},*/
            {title:'GoPro chest mount',img:'chest-mount'},
            {title:'GoPro selfie stick',img:'selfie-stick'},
            {title:'GoPro head strap mount',img:'head-strap'},
            {title:'Microphone attachment for phone',img:'mic-attach'},
            {title:'Phone gimbal',img:'gimbal'},
            {title:'DJI Microphone',img:'djimic'},
            {title:'iPhone 17 Pro Max',img:'iphone-17'},
            {title:'Pocket Osmo',img:'pocketosmo'}
          ],
          locked:$locked,
          multiSail: $multiSail,
          listData:$list,
          proc:false,
          msgData:'',
          msgVariant:'',
          msgShow:false,
          details:'$details',
          success:false,
          ship:$ship,
          selected:$selected,
          options:$ccOptions
          // options:[
          //   'Reserve a camera crew to capture footage for broadcast TV and online videos (includes a camera operator, audio operator and additional equipment as needed) <br><i>Please note:  If you are interested in video editing services, you must select that service separately.</i>',
          //   'Reserve time with a professional editor to edit video for your assignment',
          //   'Reserve time with a professional audio operator for a voiceover recording',
          //   'Assistance in locating existing content',
          //   'Assistance with live shots',
          //   'Reserve a GoPro camera and accessories',
          //   'Reserve audio and video accessories for smartphones',
          //   'Other',
          // ]
        },
        mounted(){

        },
        watch:{

        },
        methods:{
          submitRequest(){
            this.msgShow=false;
            this.msgData="";
            var errs=[];
            if(this.selected.length==0){
              errs.push('Please select at least one option above.');
            }
            if(this.selected.includes('Other') && this.details.length==0){
              errs.push("If selecting 'Other' as an option, details are required.")
            }
            if(this.selected.includes('Reserve video accessories for a smartphone (please include details below)') && this.details.length==0){
              errs.push("If selecting 'Reserve video accessories for a smartphone' as an option, details are required.")
            }
            if(errs.length>0){
              var msg="Your request could not be submitted due to the following problem"+
                (errs.length==1?'':'s')+"<ul class='mt-2'>";
              for(var a=0;a<errs.length;a++){
                msg+="<li>"+errs[a]+"</li>";
              }
              msg+="</ul>Please correct the problem"+(errs.length==1?'':'s')+" above, and try again.";
              this.msgData=msg;
              this.msgVariant='danger';
              this.msgShow=true;
              return;
            }
            this.proc=true;
            axios.post('$router',{
              action:'ContentCreation',
              route:'dashboard',
              selected:this.selected,
              details:this.details,
              list:this.listData,
              options:this.options
            }).then(response=>{
              var data=response.data;
              this.proc=false;
              if(data.result==1){
                
                this.success=true;
              }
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
          interviewEnabled(){
            var mods=this.listData.modules;
            for(var a=0;a<mods.length;a++){
              var mod=mods[a];
              if(mod.name=='interview'){
                return mod.active;
              }
            }
          }
        }
      });
    </script>
HTML;
  return $html;

  }