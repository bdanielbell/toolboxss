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

  function AdminSection($Core){


    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    $allSailings=$adminData->allSailings;
    $firstKey=-1;
    $itemId=0;
    $action='';
    $url=$_GET['page'];
    $url=str_replace("cms/agenda-items","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);
    
    $locations=array(
      array(
        'locationId'=>0,
        'locationName'=>'No location specified'
      )
    );
    $shipId=$adminData->ship->shipId;
    $locations=array();
    $sql=<<<SQL
      SELECT * FROM locations WHERE shipId=$shipId
SQL;
    $locRes=$Core->query($sql);    
    while($loc=$locRes->fetch_object()){
      $loc->locationId=intval($loc->locationId);
      $loc->locationName=base64_decode($loc->locationName ?? "");
      $locations[]=$loc;
    }
    usort($locations,function($a,$b){
      return $a->locationName<=>$b->locationName;
    });
    
    if(isset($url[0])){
      $action=$url[0];
    }
    if(isset($url[1])){
      $sailId=intval($url[1]);
    }
    $guests=array();
    $lists=$adminData->lists;
    $irCountOther=array();
    foreach($lists as $key=>$item){
      if(!in_array($sailId, $item->sailingId)){
        foreach($item->listUsers as $luKey=>$luItem){
         $irCountOther[]=$luItem->userId;
        }

        unset($lists[$key]);        
        continue;
      }
      foreach($item->listUsers as $lu){

        $lu->user->firstName=legacy_utf8($lu->user->firstName);
        $lu->user->lastName=legacy_utf8($lu->user->lastName);
        $lu->user->lastName=legacy_utf8($lu->user->lastName);
        $lu->stateroom=legacy_utf8($lu->stateroom);
        $lu->departureAirport=legacy_utf8($lu->departureAirport);
        $lu->arrivalAirport=legacy_utf8($lu->arrivalAirport);
        $lu->addInfo=legacy_utf8($lu->addInfo);
        $lu->arrivalTime=legacy_utf8($lu->arrivalTime);
        $lu->flightNumber=legacy_utf8($lu->flightNumber);
        $lu->departureTime=legacy_utf8($lu->departureTime);
        
        if(isset($lu->rsvp)){
          if(isset($lu->rsvp->rsvpData)){
            if(isset($lu->rsvp->rsvpData->departureAirport)){
              $lu->rsvp->rsvpData->departureAirport=legacy_utf8($lu->rsvp->rsvpData->departureAirport);
            }
            if(isset($lu->rsvp->rsvpData->departureAirport)){
              $lu->rsvp->rsvpData->arrivalAirport=legacy_utf8($lu->rsvp->rsvpData->arrivalAirport);
            }
            if(isset($lu->rsvp->rsvpData->addInfo)){
              $lu->rsvp->rsvpData->addInfo=legacy_utf8($lu->rsvp->rsvpData->addInfo);
            }
            if(isset($lu->rsvp->rsvpData->arrivalTime)){
              $lu->rsvp->rsvpData->arrivalTime=legacy_utf8($lu->rsvp->rsvpData->arrivalTime);
            }
            if(isset($lu->rsvp->rsvpData->flightNumber)){
              $lu->rsvp->rsvpData->flightNumber=legacy_utf8($lu->rsvp->rsvpData->flightNumber);
            }
            if(isset($lu->rsvp->rsvpData->departureTime)){
              $lu->rsvp->rsvpData->departureTime=legacy_utf8($lu->rsvp->rsvpData->departureTime);
            }
          }
        }

        $guests[]=$lu;
        // if($Core->userId==1){
        //   $test=json_encode($guests);
        //   if(strlen($test)!=0){
        //     echo $test;
        //     echo "<br>";
        //   }
        // }
      }
    }
        // if($Core->userId==1){
        //   $test=json_encode($guests);
        //   echo "TEST: $test";
        //   die();
        // }

    $sailing=(Object) array();
    foreach($allSailings as $key=>$item){
      if($item->sailingId==$sailId){
        $sailing=$item;
        break;
      }
    }

    $walkIns=array();
    $immersions=(Object) array();
    $otherCountData=array();

    switch($action){
      case 'all':
        require('agenda-item-pages/all.php');
        break;
      case 'immersion':
        require('agenda-item-pages/immersions.php');
        break;
      case 'interviews':
        require('agenda-item-pages/interviews.php');
        break;
      case 'photography':
        require('agenda-item-pages/photography.php');
        break;
      case 'checkins':
        require('agenda-item-pages/checkins.php');
        break;
    }

    
    // if($Core->userId==1){
    //   $Core->pre_dump($guests);
    //   die();
    // }

    if($Core->userId==1){
      // foreach($guests as $key=>$item){
      //   if($item->userId!=1){
      //     unset($guests[$key]);
      //   }
      // }
      // die();
    }
    // if($Core->userId==1){
      
    //     // $Core->pre_dump($guests);
    //     echo strlen(json_encode($guests));
    //     echo "<br>";
    //   die();
    // }
    
    $otherCountData=json_encode($otherCountData);
    $immersions=json_encode($immersions);
  
    $locations=json_encode($locations);
    $lists=json_encode($lists);
    $guests=json_encode($guests);
    $ship=json_encode($adminData->ship);
    $allShips=json_encode($adminData->allShips);
    $sailing=json_encode($sailing);
    $acl=json_encode($Core->acl);
    $walkIns=json_encode($walkIns);
    // if($Core->userId==1){
    //   echo "Guests: $guests";die();
    // }
    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        $pageData
      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            otherCountData:$otherCountData,
            firstKey:$firstKey,
            acl:$acl,
            showHighlight:{$Core->highLight}==1?true:false,
            immersions:$immersions,
            locations:$locations,
            walkIns:$walkIns,
            immFilter:[],
            intFilter:[],
            intPerPage:[],
            intCurrentPage:[],
            guests:$guests,
            ship: $ship,
            sailing:$sailing,
            allShips:$allShips,
            lists:$lists,
            action:'$action',
            sailId:$sailId,
            updating:false,
            msgText:'',
            msgVariant:'',
            perPage:25,
            currentPage:1,
            immPerPage:[],
            immCurrentPage:[],
            guestFilter:'',
            unPerPage:25,
            unCurrentPage:1,
            unFilter:'',
            pPerPage:25,
            pCurrentPage:1,
            pFilter:'',
            showUnsched:true,
            fields:[
              'guestName',
              'email',
              'actions'
            ],
            immFields:[
              'guestName',
              'email',
              'requestStatus',
              'actions'
            ],
            unFields:[
              'guestName',
              'email',
              'actions'
            ],
            interviewFields:[
              'guestName',
              'email',
              'list',            
              'angle',
              'actions'
            ],
            photoFields:[
              'guestName',
              'email',
              'list',
              'requestDetails',
              'actions'
            ],
            checkinFields:[
              {
                key:'lastName',
                label:'Last Name',
                sortable:true
              },
              {
                key:'firstName',
                label:'First Name',
                sortable:true
              },
              'emailAddress',
              'list'
            ],
            walkinFields:[
              {
                key:'lastName',
                label:'Last Name',
                sortable:true
              },
              
              {
                key:'firstName',
                label:'First Name',
                sortable:true
              },
              
              'emailAddress',
              'action'
            ]
          },
          methods:{
            approveAllSingleImm(imm, immId){        
              axios.post('$router',{
                action:'ApproveAllSingleImm',
                route:'agenda',
                immersionId: this.immersions.immId,
                imm:imm
              }).then(response=>{
                var data=response.data
                if(data.result==1){
                  var appCt=0
                  this.immersionTable[immId].forEach(guest=>{
                    if(!guest.singleApprove.includes(imm)){
                      var guestId=parseInt(guest.guestIndex)
                      this.guests[guestId].ir.singleApprove.push(imm)
                      appCt++
                    }
                  })
                  this.immersions.immersionData[immId].approved+=appCt 
                  this.immersions.immersionData[immId].pending-=appCt
                }
              })
            },
            singleApproveRemove(item, row, immId){
              
              axios.post('$router',{
                action:'AgendaSingleApproveRemove',
                route:'agenda',
                item:item.id,
                row:row.reqId
              })
              
              var guestId=parseInt(row.guestIndex)
              var sa=this.guests[guestId].ir.singleApprove
              var id=sa.findIndex(x=>x==item.id)
              this.guests[guestId].ir.singleApprove.splice(id,1)
              row.showRequest=true
            },
            singleApprove(item, row, immId){

              axios.post('$router',{
                action:'AgendaSingleApprove',
                route:'agenda',
                item:item.id,
                row:row.reqId
              })
              var guestId=parseInt(row.guestIndex)
              var sa=this.guests[guestId].ir.singleApprove              
              this.guests[guestId].ir.singleApprove.push(item.id)
              row.showRequest=true
            },
            downloadAgenda(row){
              axios.post('$router',{
                action:'PrintAgendas',
                route:'pdf',
                listId:row.item.listId,
                userId:row.item.userId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  var file=data.file;
                  window.open('$root/get-temp-file.php?fileId='+file, '_self');
                }
              });
            },
            downloadScheduled(id){
              if(this.action=='immersion'){
                var imm=this.immersions.immersionData[id];
                var immId=this.immersions.immId;
                var list=[];
                for(var a=0;a<this.guests.length;a++){
                  var guest=this.guests[a];        
                  if(guest.ir.reqData){
                    if((guest.ir.reqData.includes(imm.id) && guest.ir.reqStatus==2) || guest.ir.singleApprove.includes(imm.id)){
                      guest.checkedIn=0;
                      if(guest.ir.checkedIn.includes(imm.id)){
                        guest.checkedIn=1;
                      }
                      list.push(guest);
                    }
                  }       
                }
                // console.log(list);return;
                axios.post('$router',{
                  action:'DownloadRequests',
                  route:'ship',
                  list:list,
                  imm:imm,
                  titlePrefix:'SCHEDULED',
                  shipId:this.ship.shipId,
                }).then(response=>{
                  var data=response.data;
                  if(data.result==1){
                    window.open('$root/get-temp-file.php?fileId='+data.fileId, '_self');
                  }
                })
              }
            },
            downloadRequests(id){
              if(this.action=='immersion'){
                var imm=this.immersions.immersionData[id];
                var immId=this.immersions.immId;
                var list=[];
                for(var a=0;a<this.guests.length;a++){
                  var guest=this.guests[a];        
                  if(guest.ir.reqData){
                    if(guest.ir.reqData.includes(imm.id) && guest.ir.reqStatus==1){
                      list.push(guest);
                    }
                  }       
                }
                axios.post('$router',{
                  action:'DownloadRequests',
                  route:'ship',
                  list:list,
                  imm:imm,
                  titlePrefix:'REQUESTS',
                  shipId:this.ship.shipId,
                }).then(response=>{
                  var data=response.data;
                  if(data.result==1){
                    window.open('$root/get-temp-file.php?fileId='+data.fileId, '_self');
                  }
                })
              }
            },

            downloadInt(intId, isSched){
              if(this.action=='interviews'){
                var intList=this.interviewList[intId];
                var list=[];
                for(var a=0;a<intList.length;a++){
                  var booked=intList[a].booked;
                  if((isSched && booked)||(!isSched && !booked)){
                    list.push({
                      user:{
                        firstName:intList[a].firstName,
                        lastName:intList[a].lastName,
                        emailAddress:intList[a].email,
                      },
                      userId:intList[a].userId
                    });
                  }
                }       
              
                axios.post('$router',{
                  action:'DownloadIntRequests',
                  route:'ship',
                  list:list,
                  title:this.ship.irData[intId].title,
                  titlePrefix:isSched?'SCHEDULED INTERVIEWS':'SUBMITTED REQUESTS',
                  shipId:this.ship.shipId,
                }).then(response=>{
                  var data=response.data;
                  if(data.result==1){
                    window.open('$root/get-temp-file.php?fileId='+data.fileId, '_self');
                  }
                })
              }
            },
            locationById(id){
              var locations=this.locations;
              for(var a=0;a<locations.length;a++){
                if(locations[a].locationId==id){
                  return locations[a].locationName;
                }
              }
              return "No location specified";
            },
            openLink(link){
              window.open(link,'_blank');
            },
            updateBooking(item){
              axios.post('$router',{
                action:'UpdateBooking',
                route:'guests',
                listUser:item
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.\$bvModal.msgBoxOk(
                  'Booking information updated!'
                  ,                  
                  {
                    title:'Guest Booking',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                }
              })
            },
            immersionLock(id, locked){
              
              // this.immersions.immersionData[id].locked=(locked?1:0);
              
              axios.post('$router',{
                action:'ImmersionLock',
                route:'ship',
                itemId:id,
                locked:locked,
                immId:this.immersions.immId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.immersions.immersionData[id].locked=(locked?1:0);
                  this.\$bvModal.msgBoxOk(
                  'This immersion is now '+ (locked?'locked':'unlocked')+'.'
                  ,                  
                  {
                    title:'Immersion Manager',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                }
              })
            },
            createRequest(row, isBooked){

              row.item.processing=true;
              var setStatus=isBooked?2:1;
              axios.post('$router',{
                action:'CreateImmRequest',
                route:'guests',
                reqData:row.item.reqData,
                reqStatus:setStatus,
                userId:row.item.userId,
                immId:row.item.immId,
                listId:row.item.listId,
                shipId:row.item.shipId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  var guest=this.guests[row.item.guestIndex];
                  guest.ir=data.ir;
                  row.item.processing=false;
                  row.item.showRequest=false;
                }
              })
            },
            updateRequest(index, immId){
              var imm=this.immersionTable[immId][index];
              var guest=this.guests[imm.guestIndex];

              axios.post('$router',{
                action:'UpdateImmReq',
                route:'guests',
                reqId:imm.reqId,
                reqStatus:imm.reqStatus,
                reqData:imm.reqData
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  guest.ir.reqStatus=imm.reqStatus;
                  guest.ir.reqData=imm.reqData;
                  guest.ir.stored=imm.reqData;
                  this.\$bvModal.msgBoxOk(
                  'Immersions for '+imm.guestName+' successfully updated!'
                  ,                  
                  {
                    title:'Immersion Manager',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                }
              })
            },
            rejectRequest(guestId,intId,refId,request){           
              axios.post('$router',{
                route:'agenda',
                action:'RejectInterviewRequest',
                refId:refId,
                request:request
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.guests[guestId].interviewRequest[intId].rejected=data.rejected;
                }
              });
            },
            unRejectRequest(guestId,intId,refId,request){           
              axios.post('$router',{
                route:'agenda',
                action:'UnrejectInterviewRequest',
                refId:refId,
                request:request
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.guests[guestId].interviewRequest[intId].rejected=data.rejected;
                }
              });
            },
            photoReject(rowIndex, guestId,photoIndex,refId,reject){
              axios.post('$router',{
                route:'agenda',
                action:'PhotoRejectToggle',
                refId:refId,
                reject:reject?1:0
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.photoList[rowIndex].showRejectToggle=false;                  
                  this.guests[guestId].photography[photoIndex].rejected=reject?1:0;
                }
              });
            },
            bookInterview(row){
     
              
              var guest={};//=this.guests[row.item.guestId];
              var guests=this.guests;
              Object.keys(guests).forEach(function(a){
                if(a==row.item.guestIndex){
                  guest=guests[a];
                  return;
                }
              });
              
              // var row=this.interviewList[row.index][row.item.guestId];
              var bookLocation=row.item.bookLocation;
              var bookNotes=row.item.bookNotes;
              var bookDate=row.item.bookDate;
              var bookTime=row.item.bookTime;
              var bookTimeEnd=row.item.bookTimeEnd;
              var bookTitle=row.item.bookTitle;

              var errs=[];

              if(bookTime>=bookTimeEnd){
                errs.push('Starting time cannot be greater than or equal to ending time.');
              }

              if(errs.length>0){
                var msg='Interview could not be booked due to the following reason'+
                (errs.length==1?'':'s')+":<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  msg+='<li>'+errs[a]+'</li>';
                }
                msg+='</ul>Please correct the error'+(errs.length==1?'':'s')+' list aboved and try again.';
                row.item.bookErr=msg;
                return;
              }

              row.isBooking=true;
              axios.post('$router',{
                route:'agenda',
                action:'BookInterview',
                shipContext:this.ship.shipId,
                sailId:this.sailId,
                userId:guest.userId,
                agendaType:5,
                agendaTitle:bookTitle,
                bookDate:bookDate,
                timeStart:bookTime,
                timeEnd:bookTimeEnd,
                location:bookLocation,
                details:bookNotes,
                refId:row.item.refId,
                request:row.item.request
              }).then(response=>{
                var data=response.data;
                if(data.result==1){                  
                  guest.agenda=data.agenda;
                  guest.interviewRequest[row.item.intIndex].booked=data.booked;
                  row.item.showBooking=false;                  
                }
                row.item.isBooking=false;
              });
            },
            bookPhoto(row){              
              var bookLocation=row.item.bookLocation;
              var bookNotes=row.item.bookNotes;
              var bookDate=row.item.bookDate;
              var bookTime=row.item.bookTime;
              var bookTimeEnd=row.item.bookTimeEnd;
              var bookTitle=row.item.bookTitle;
              var errs=[];

              if(bookTime>=bookTimeEnd){
                errs.push('Starting time cannot be greater than or equal to ending time.');
              }

              if(errs.length>0){
                var msg='Photography session could not be booked due to the following reason'+
                (errs.length==1?'':'s')+":<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  msg+='<li>'+errs[a]+'</li>';
                }
                msg+='</ul>Please correct the error'+(errs.length==1?'':'s')+' list aboved and try again.';
                row.item.bookErr=msg;
                return;
              }

              axios.post('$router',{
                route:'agenda',
                action:'BookPhotography',
                shipContext:this.ship.shipId,
                sailId:this.sailId,
                userId:row.item.userId,
                agendaTitle:bookTitle,
                bookDate:bookDate,
                timeStart:bookTime,
                timeEnd:bookTimeEnd,
                location:bookLocation,
                details:bookNotes,
                refId:row.item.photo.refId              
              }).then(response=>{
                var data=response.data;
                if(data.result==1){                  
                  this.guests[row.item.guestIndex].photography[row.item.photoIndex].booked=1;
                  this.guests[row.item.guestIndex].agenda=data.agenda;
                  row.item.showBooking=false;

                }
              })
            },

            getAgenda(row){
              row.item.agendaProc=true;
              axios.post('$router',{
                action:'GetFullAgenda',
                route:'guests',
                userId:row.item.userId,
                shipId:this.ship.shipId,
                listId:row.item.listId,
                sailId:this.sailId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  row.item.agenda=data.agenda;
                }
                row.item.agendaProc=false;
                row.item.showAgenda=true;
              })
            },
            printAgenda(row){
              axios.post('$router',{
                action:'PrintAgendas',
                route:'pdf',
                listId:row.item.listId,
                userId:row.item.userId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  var file=data.file;
                  window.open('$root/get-temp-file.php?fileId='+file, '_self');
                }
              });
            },   
            // downloadAllAgendas(){
            //   axios.post('$router',{
            //     action:'PrintAgendas',
            //     route:'pdf',
            //     sailId:this.sailId                
            //   }).then(response=>{
            //     var data=response.data;
            //     if(data.result==1){
            //       var file=data.file;
            //       window.open('$root/get-temp-file.php?fileId='+file, '_self');
            //     }
            //   });
            // },   
          },
          mounted(){
            if(this.action=='immersion'){            
              for(var a=0;a<this.immersions.immersionData.length;a++){
                this.immPerPage.push(25);
                this.immCurrentPage.push(1);              
              }
            }
            if(this.action=='interviews'){            
              for(var a=0;a<this.ship.irData.length;a++){
                this.intPerPage.push(25);
                this.intCurrentPage.push(1);              
              }
            }
          },
          watch:{
            showHighlight(){
              axios.post('$router',{
                action:'ChangeUserHighlight',
                route:'users',
                highlight:this.showHighlight?1:0
              });
            }
          },
          computed:{
            immStats(){
              stats=[];
              if(this.action!='immersion'){
                return stats;
              }
              var guests=this.guests;
              var imms=this.immersions;
              
              for(var a=0;a<guests.length;a++){
                var guest=guests[a];
                //console.log(guest.ir);
                if(guest.ir.length>0){
                  //console.log(guest);
                }
              }
              return stats;
            },
            checkList(){
              var data=[];
              for(var a=0;a<this.guests.length;a++){
                var guest=this.guests[a];
                data.push(
                  {
                    lastName: guest.user.lastName,
                    firstName: guest.user.firstName,
                    emailAddress: guest.user.emailAddress,
                    listName:guest.listName,
                    listId:guest.listId,
                    userId:guest.userId
                  }
                );
              }

              return data;
            },
            walkList(){
              var data=[];
              for(var a=0;a<this.walkIns.length;a++){
                var walk=this.walkIns[a];
                data.push(
                  {
                    firstName:walk.firstName,
                    lastName:walk.lastName,
                    emailAddress:walk.emailAddress,
                    refId:walk.refId
                  }
                )
              }
              return data;
            },
            photoList(){
              if(this.action=='photography'){
                var guests=this.guests;
                var data=[];
                for(var a=0;a<guests.length;a++){
                  var guest=guests[a];
                  for(var b=0;b<guest.photography.length;b++){
                    var photo=guest.photography[b];
                    data.push({                    
                      guestIndex:a,
                      photoIndex:b,
                      guestName:guest.user.lastName+', '+guest.user.firstName,
                      firstName:guest.user.firstName,
                      email:guest.user.emailAddress,
                      listId:guest.listId,
                      userId:guest.userId,
                      listName:guest.listName,
                      photo:photo,
                      showReadMore:false,
                      showAgenda:false,
                      showRejectToggle:false,
                      showBooking:false,
                      bookTitle:'Photography Session',
                      bookLocation:0,
                      bookDate:this.sailing.sailingDateStart,
                      bookTime:'08:00:00',
                      bookTimeEnd:'09:00:00',
                      bookNotes:'',
                      isBooking:false,
                      bookErr:'' 
                    });
                  }
                }
                return data;
              }
            },
            interviewList(){              
              if(this.action=='interviews'){
                var data=[];
                for(var a=0;a<this.ship.irData.length;a++){
                  var irData=this.ship.irData[a];
                  var item=[];                 
                  // for(var b=0;b<this.guests.length;b++){
                  var guests=this.guests;
                  var sailing=this.sailing;
                  Object.keys(this.guests).forEach(function(b){
                    var guest=guests[b];
                    
                    for(var c=0;c<guest.interviewRequest.length;c++){
                      var isBooked=false;
                      var isRejected=false;
                      var intReq=guest.interviewRequest[c];
                      //console.log(guest);
                      if(intReq.booked.includes(irData.title)){
                        isBooked=true;
                      }
                      if(intReq.rejected.includes(irData.title)){
                        isRejected=true;
                      }                    
       
                      if(intReq.irSelected.includes(irData.title)){
                        //console.log(irData.title);
                        item.push({
                          guestIndex:parseInt(b),  
                          intIndex:c,   
                          agenda:guest.agenda,                     
                          guestName:guest.user.lastName+', '+guest.user.firstName,
                          firstName:guest.user.firstName,
                          lastName:guest.user.lastName,
                          email:guest.user.emailAddress, 
                          userId:guest.userId,
                          listId:guest.listId,
                          booked:isBooked,
                          rejected:isRejected,
                          listName:guest.listName,
                          angle:intReq.irAngle,
                          showMore:false,
                          showReject:false,
                          showUnReject:false,
                          showBooking:false,
                          showAgenda:false,
                          request:irData.title,
                          refId:intReq.refId,
                          bookTitle:'Interview: '+irData.title,
                          bookLocation:0,
                          bookDate:sailing.sailingDateStart,
                          bookTime:'08:00:00',
                          bookTimeEnd:'09:00:00',
                          bookNotes:'',
                          isBooking:false,
                          bookErr:''       
                        });
                      }
                    }
                  });
                  data.push(item);
                }
                return data;
              }
            },
            unInvited(){
              if(this.action=='immersion'){
                var immData=[];
                // for(var a=0;a<this.immersions.immersionData.length;a++){                
                  // var thisImm=this.immersions.immersionData[a];
                  var guestData=[];
                  for(var b=0; b<this.guests.length;b++){
                    var guest=this.guests[b];
                    if(!guest.ir.reqData || guest.ir.reqData.length==0){
                      imm={
                        guestIndex:b,
                        guestName:guest.user.lastName+', '+guest.user.firstName,
                        email:guest.user.emailAddress,
                        firstName:guest.user.firstName,
                        reqData:[],
                        userId:guest.userId,
                        reqStatus:2,
                        showAgenda:false,
                        showRequest:false,
                        agenda:[],
                        agendaProc:false,
                        setPending:false,
                        listId:guest.listId,
                        shipId:this.ship.shipId,
                        immId:this.immersions.immId,
                        processing:false
                      }
                      immData.push(imm);
                    }
                  }
                  // immData.push(guestData);
                // }
                return immData;
              }
            },
            immersionTable(){
              if(this.action=='immersion'){
                var immData={};
    
                var immersionData=this.immersions.immersionData;
                var allGuests=this.guests;
                // for(var a=0;a<this.immersions.immersionData.length;a++){  
                var oCtData=this.otherCountData;              
                
                Object.keys(immersionData).forEach(function(a){
                  var thisImm=immersionData[a];
                  var guestData=[];
                  var thisId=thisImm.id;
                  immersionData[a].pending=oCtData && oCtData[thisId] && oCtData[thisId].pending ?oCtData[thisId].pending: 0;
                  immersionData[a].approved=oCtData && oCtData[thisId] && oCtData[thisId].approved ?oCtData[thisId].approved: 0;
                  immersionData[a].denied=oCtData && oCtData[thisId] && oCtData[thisId].denied ?oCtData[thisId].denied: 0;
                  immersionData[a].checkedIn=oCtData && oCtData[thisId] && oCtData[thisId].checkedIn ?oCtData[thisId].checkedIn: 0;
                  Object.keys(allGuests).forEach(function(b){
                    var guest=allGuests[b];
                    if(guest.ir.reqData && guest.ir.reqData.includes(thisImm.id)){
                      // console.log(guest.user.lastName+', '+guest.user.firstName);
                      checkedIn=false;
                      var rv='';

                      switch(guest.ir.reqStatus){
                        case 1://Pending
                          rv='warning';
                          immersionData[a].pending++;
                          if(guest.ir.singleApprove.includes(thisId)){
                            rv="success";
                            immersionData[a].pending--;
                            immersionData[a].approved++;
                          }                          
                          break;
                        case 2://Approved
                          immersionData[a].approved++;
                          rv='success';
                          break;
                        case 3://Denied
                          rv='danger';
                          break;
                      }

   

                      if(guest.ir.checkedIn.includes(thisId)){
                        checkedIn=true;
                        immersionData[a].checkedIn++;
                      }

                      imm={
                        guestIndex:b,
                        guestName:guest.user.lastName+', '+guest.user.firstName,
                        firstName:guest.user.firstName,
                        email:guest.user.emailAddress,
                        userId:guest.userId,
                        checkedIn:checkedIn,
                        reqStatus:guest.ir.reqStatus,
                        reqData:guest.ir.reqData,
                        stored:guest.ir.stored,
                        reqId:guest.ir.reqId,
                        showRequest:false,
                        agendaProc:false,
                        showAgenda:false,
                        processing:false,
                        listId:guest.listId,
                        singleApprove:guest.ir.singleApprove,
                        _rowVariant:rv
                      }
                      guestData.push(imm);
                    }
                  });

                  immersionData[a].titleHeader="<div style='line-height: .8em; width: 100%;'>"+immersionData[a].title+
                    "<span style='color: #ccc;'> (<b style='font-size: .8em; color: "+(immersionData[a].pending==0?'#ccc':'#fff01a')+";'>Pending: "+
                    immersionData[a].pending+"</b><b> / </b> <b style='font-size: .8em; color: "+
                    (immersionData[a].approved==0?'#ccc':'#90f08d')+";'>Approved: "+immersionData[a].approved+"</b>)</span>"+
                    "<br><span style='color: #ccc; font-size: .7em;'>"+
                    immersionData[a].fTime
                    "</span></div>"

                  if(guestData.length>0){
                  immData[a]=guestData;
                  }
                });
                //console.log(immData);
                return immData;
              }
            },           
            agendaTable(){
              if(this.action=='all'){
                var agendas=[];
                var guests=this.guests;
                for(var a=0;a<guests.length;a++){
                  var guest=guests[a];
                  var addItem=true;
                  var guestName=guest.user.lastName+', '+guest.user.firstName;
                  var dates=[];
                  if(addItem){
                    agendas.push({
                      agenda:[],
                      guestName:guestName,
                      reservationNo:guest.reservationNo,
                      stateroom:guest.stateroom,
                      userId:guest.userId,
                      listId:guest.listId,
                      email:guest.user.emailAddress,
                      emailAlt:guest.user.emailAlt,
                      showAgenda:false,
                      agendaDates:dates,
                      showBooking:false,
                      guestIndex:a
                    });
                  }
                }
                return agendas;
              }
              return null;
            }
          }
        });
      </script>

HTML;

    return $html;
  }