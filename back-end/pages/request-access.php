<?php

  function PageContent($Core, $urlParts=array()){
    $root=$Core->root;
    $emailList=$Core->GetSetting('membershipNotifications');
    $emailList=json_decode($emailList,true);

    $html=<<<HTML
      <div id='app' v-cloak class='short-container page-margins mt-4 py-5'>
        <h1>Request Access</h1>
        <p>
        In order to download imagery from the All-Inclusive Photo Project you must first create an account and request access to the images. Please complete the form below, and a 
        moderator will review your application.
        </p>
        <template v-if='!requested'>
          <b-row >
            <b-col cols='12' lg='4'>
              <b-form-select v-model='recLocation'>
                <b-form-select-option value='' disabled>Select your location</b-form-select-option>
                <b-form-select-option value='ap'>Asia Pacific</b-form-select-option>
                <b-form-select-option value='az'>Australia and New Zealand</b-form-select-option>
                <b-form-select-option value='br'>Brazil</b-form-select-option>
                <b-form-select-option value='ea'>Europe, Middle East and Africa</b-form-select-option>
                <b-form-select-option value='e2'>France, Germany, Austria, Switzerland, Italy, Spain</b-form-select-option>
                <b-form-select-option value='lc'>Latin America and Caribbean</b-form-select-option>
                <b-form-select-option value='mx'>Mexico</b-form-select-option>
                <b-form-select-option value='no'>Nordics</b-form-select-option>
                <b-form-select-option value='us'>North America</b-form-select-option>
                <b-form-select-option value='uk'>United Kingdom and Ireland</b-form-select-option>
                <b-form-select-option value='ot'>Other</b-form-select-option>
              </b-form-select>
            </b-col>
          </b-row>
          <b-row>
            <b-col cols='12' lg='4' class='mt-2'>
              <b-form-input v-model='recFirst' id='recFirst' autocomplete='off' placeholder='Your first name'></b-form-input>
            </b-col>
            <b-col cols='12' lg='4' class='mt-2'>
              <b-form-input v-model='recLast' id='recLast' autocomplete='off' placeholder='Your last name'></b-form-input>
            </b-col>
            <b-col cols='12' lg='4' class='mt-2'>
              <b-form-input v-model='recEmail' id='recEmail' autocomplete='off' placeholder='Email'></b-form-input>
            </b-col>
          </b-row>
          <b-row>
            <b-col cols='12' lg='4' class='mt-2'>
              <b-form-input v-model='recPhone' id='recPhopne' autocomplete='off' placeholder='Phone number'></b-form-input>
            </b-col>
            <b-col cols='12' lg='4' class='mt-2'>
              <b-form-input v-model='recAgency' id='recAgency' autocomplete='off' placeholder='Affiliation (e.g. brand name, media outlet name)'></b-form-input>
            </b-col>
            <b-col cols='12' lg='4' class='mt-2'>
             <b-form-input v-model='recPurpose' id='recPurpose' autocomplete='off' placeholder='Title'></b-form-input>
            </b-col>
            <!-- <b-col cols='12' lg='6' class='mt-2'>
              <b-form-select v-model='recPurpose'>
                <b-form-select-option value='' disabled>Purpose for Request</b-form-select-option>
                <b-form-select-option
                  v-for="(p,pId) in purposeOptions"
                  :key="'purpose-id-'+pId"
                  :value='p'
                >
                  {{p}}
                </b-form-select-option>
              </b-form-select>
            </b-col> -->
          </b-row>
          <b-row class='my-2'>
            <b-col cols='12'>
              Please tell us how you would use the photos: press, marketing materials, etc.
              <b-form-textarea v-model='recReason' rows='2' max-rows='6'></b-form-textarea>
            </b-col>
          </b-row>
          <b-row class='mt-2'>
            <b-col cols='12' lg='6'>
              Choose an initial password
              <b-form-input class='mb-2' id='recPassword' type='password' autocomplete='off' v-model='recPassword'></b-form-input>
              Confirm your password
              <b-form-input type='password' id='recConfirm' autocomplete='off' v-model='recConfirm'></b-form-input>
              Please be sure to save this password.  Once your membership is approved, you will immediately be able to 
              log in using this password.  Your password must meet the complexity requirements specified
              <span class='desktop-only'>to the right.</span> <span class='mobile-only'>below.</span>
            </b-col>
            <b-col>
              <div class='border rounded w-100 p-3 mt-2 mt-lg-0'>
                <div>
                  <b-icon 
                    :icon="pwPolicyLength?'check-2-circle':'x-circle'"
                    :class="pwPolicyLength?'icon-success':'icon-fail'"
                  ></b-icon> At least 6 characters in length
                </div>
                <div class='mt-2'>
                  <b-icon 
                    :icon="pwPolicyUpper?'check-2-circle':'x-circle'"
                    :class="pwPolicyUpper?'icon-success':'icon-fail'"
                  ></b-icon> Contains uppercase letters
                </div>
                <div class='mt-2'>
                  <b-icon 
                    :icon="pwPolicyLower?'check-2-circle':'x-circle'"
                    :class="pwPolicyLower?'icon-success':'icon-fail'"
                  ></b-icon> Contains lowercase letters
                </div>
                <div class='mt-2'>
                  <b-icon 
                    :icon="pwPolicyNum?'check-2-circle':'x-circle'"
                    :class="pwPolicyNum?'icon-success':'icon-fail'"
                  ></b-icon> Contains numbers
                </div>
                <div class='mt-2'>
                  <b-icon 
                    :icon="pwPolicySpecial?'check-2-circle':'x-circle'"
                    :class="pwPolicySpecial?'icon-success':'icon-fail'"
                  ></b-icon> Contains special characters
                </div>
                <div class='mt-2'>
                  <b-icon 
                    :icon="(recPassword==recConfirm && pwPolicyLength)?'check-2-circle':'x-circle'"
                    :class="(recPassword==recConfirm && pwPolicyLength)?'icon-success':'icon-fail'"
                  ></b-icon> Password matches confirmation
                </div>
              </div>
            </b-col>
          </b-row>

          <b-alert class='my-3' :variant='msgVariant' v-if='msgText.length>0' show v-html='msgText'></b-alert>
          <b-alert class='my-2' variant='secondary' v-if='tcAgreed' show>
            You agreed to the <a role='button' class='agree-link' variant='secondary' @click='tc=true; proceed=false;'>terms and conditions</a>.  Remember, you <b>must</b> use the hashtag #ALLINCLUSIVE and credit the photographer when 
            using these images!
          </b-alert>
          <b-button variant='primary' class='mt-2' @click='proceed=true;requestAccess();' :disabled='requesting'>
            <b-spinner v-if='requesting' small></b-spinner>
            Request Access
          </b-button>

          <p class='mt-4'>
          Please note that following clicking "Request Access" above, you will be asked to agree to our <a role='button' class='agree-link' variant='secondary' @click='tc=true; proceed=false;'>terms and conditions</a>. Following this, we will review your request and 
          notify you by email when your account has been activated. You will not be able to log in to our system or download pictures until your request has been approved.
          </p>
        </template>
        <template v-else>
          <b-alert class='my-3' :variant='msgVariant' v-if='msgText.length>0' show v-html='msgText'></b-alert>

        </template>
        <b-modal id='terms' scrollable v-model='tc'>
          <template #modal-header="{}">
            <b>Please read all of these terms and conditions before proceeding</b>
          </template>
          <h2>Overview</h2>

          <p>The All-Inclusive Photo Project is a diversity focused, open-source image library which aims to help the travel industry represent the world of people who travel. The photographs are being made free and available to 
            all brands and media outlets, allowing the travel industry, as a whole, to come together in redressing this imbalance.</p>

          <p>Celebrity Cruises grants permission to all brands and media outlets wishing to promote diversity in travel and tourism use of All-Inclusive Photo Project content so long as the following terms are accepted. </p>

          <h2>Terms of Use</h2>

          <p>This Agreement and Terms of Use ("<b><u>Agreement</u></b>") governs your, or the employer or other entity on whose behalf you are entering into this agreement ("<b><u>you</u></b>" or "<b><u>your</u></b>"), access to, use of and activities on the All-Inclusive 
            Photo Project website, which is owned and operated by Celebrity Cruises Inc., and Royal Caribbean Cruises Ltd. (collectively "<b><u>Celebrity</u></b>") and the other websites of Celebrity and its subsidiaries (together with such 
            website, collectively, the "<b><u>Website</u></b>"). The Website is an online digital asset library tool that allows users to download content, including but not limited to all images, footage, videos, photographs, graphics, 
            editorial, music and the like (collectively, the "<b><u>Content</u></b>") for the purpose of promoting diversity in travel and tourism. </p> 

          <p><i><b>PLEASE READ THIS AGREEMENT CAREFULLY BEFORE USING OR ACCESSING THE WEBSITE.</b>  This Agreement limits Celebrity's liability and may substantively affect your rights. By accessing or using the public or private portions 
            of the Website, you accept and agree to be bound by this Agreement. If you are accessing or using the Website on behalf of your employer or another person or entity, you represent and warrant that you have full legal 
            authority to bind such employer or other person or entity.  <b>If you do not have such authority or you do not agree with this Agreement, do not access or use the Website.</b> </i></p>

          <p><b><u>1.	ACCEPTANCE AND TERMS OF USE.</u></b> </p>

          <p>This Agreement incorporates by reference other agreement provisions applicable to the use of the Website, including but not limited to the Celebrity Privacy Policy. This Agreement governs your access and use of 
            the Website and services therein (the "Services"), including but not limited to, the downloading and use of Content from the Website except to the extent stated otherwise on a specific page or agreement as provided 
            by Celebrity. By using and/or registering to use the Services, you signify your assent to the terms of this Agreement, all applicable laws and regulations (including export and re-export control laws) and agree that 
            you are responsible for compliance with any applicable local laws.  </p>

          <p>Celebrity reserves the right, in its sole discretion, to change, modify, delete, or otherwise alter portions of this Agreement and the guidelines, policies, restrictions and agreements posted on the Website 
            periodically, at any time. Any such change, modification, deletion, or alteration shall be effective immediately upon posting the same on the Website or on a Celebrity website. Please check these terms periodically 
            for changes. Your continued use of the Website or Services following the posting of such changes means you accept those changes. </p>

          <p>If Celebrity determines, in its sole discretion, that you have violated this Agreement, Celebrity may prohibit you from using or accessing the Services or the Website for any reason with and/or without notice and 
            reserves the right to pursue any other remedy. Celebrity shall have the right at any time to change or discontinue any Service or aspect of the Website, including, but not limited to, layout, accessibility, content, 
            availability, and software or equipment needed for access or use. </p>

          <p><b><u>2.	CONTENT LICENSE AND USAGE RULES.</u></b> </p>

          <p>No Content may be downloaded or otherwise copied from the Website, unless you first agree to this Agreement, as the same may be changed by Celebrity from time to time and any and all Content that is downloaded from 
            the Website is subject to and only may be downloaded and used on the terms and subject to the conditions and restrictions of this Agreement. </p>

          <p>All Content, Content information and other works, content and materials (including the organization and presentation of the foregoing) on the Website (the "<b><u>Materials</u></b>") and copyrights and other intellectual property 
            rights therein and thereto are the property of Celebrity and our licensors and are protected by copyright, trademark and other intellectual property laws. "Celebrity" is a registered trademark of Celebrity. The visual 
            appearance of the Website is protected trade dress of Celebrity under U.S. and other law.</p> 

          <p>Unless you have entered into a separate written agreement with Celebrity, such as this Agreement  and as may be expressly permitted by said agreement, any use of any of these Materials, including any modification, 
            public display or performance, derivative use, exploitation or distribution, without Celebrity's written permission is strictly prohibited. No copyright and other intellectual property notices or watermark on any 
            Materials shall be deleted or modified. </p>

          <p>The materials available on this Website are protected by the copyright, trademark, and other laws of the United States and other countries. Except for the limited purposes which Celebrity or its subsidiaries and 
            affiliates may have expressly approved in writing to you or except as provided by applicable law, these materials may not be reproduced, distributed, transmitted, displayed or modified in any form by any means.</p>  

          <p>Celebrity hereby grants you a non-exclusive, non-transferable right to use (except as expressly prohibited herein) and reproduce the Content worldwide, in perpetuity, as expressly permitted by the applicable license 
            and subject to the limitations set forth herein for the purposes of promoting diversity in travel and tourism use (the "<b><u>Purpose"</u></b>), provided that the relevant photographers are credited appropriately, and the credit 
            also includes the hashtag #ALLINCLUSIVE.</p>

          <p>Except when credited as expressly outlined herein or in a separate license agreement between you and Celebrity, Celebrity does not grant any express or implied permission to use the Website or any Content. You agree 
            not to copy, republish, frame, link to, download, transmit, modify, adapt, create derivative works based on, rent, lease, loan, sell, assign, distribute, display, perform, license, sublicense or reverse engineer 
            the Website or any Content. In addition, you agree not to use any data mining, robots or similar data and/or image gathering and extraction methods in connection with the Website or Content.</p>

          <p><b><u>3.	PRIVACY.</u></b></p> 

          <p>Celebrity is committed to respecting the privacy of the personal information of the individuals with whom we interact. Celebrity's Privacy Policy describes our privacy policies and practices and how the personal 
            information of those individuals who visit the Website and use Cookies is collected, used and disclosed. By accessing or using the Website or providing any personal information on the Website or otherwise to us, 
            you are consenting to your personal information being with and collected, processed, shared and used and our use of cookies as provided in our Privacy Policy. Please see our Privacy Policy  for further details. </p>

          <p><b><u>4.	WARRANTIES.</u></b> </p>

          <p>THE WEBSITE, OUR SERVICES AND THE MATERIALS ARE PROVIDED "AS IS" WITHOUT ANY REPRESENTATION, WARRANTY OR GUARANTY OF ANY KIND, EITHER EXPRESS OR IMPLIED, INCLUDING ANY IMPLIED WARRANTIES OF MERCHANTABILITY, FITNESS 
            FOR A PARTICULAR PURPOSE, TITLE OR NON-INFRINGEMENT, ALL OF WHICH ARE EXPRESSLY DISCLAIMED. WE DO NOT REPRESENT OR WARRANT THAT THE WEBSITE, OUR SERVICES OR ANY MATERIALS WILL MEET YOUR REQUIREMENTS OR THAT THEIR 
            USE WILL BE UNINTERRUPTED OR ERROR FREE. THE ENTIRE RISK AS TO THE QUALITY, PERFORMANCE AND USE OF THE WEBSITE, OUR SERVICES AND THE MATERIALS IS WITH YOU. Certain jurisdictions do not allow the exclusion of 
            implied warranties, so the above exclusion may not apply to you. You have specific rights under this warranty, but you may have others, which vary from jurisdiction to jurisdiction. </p>

          <p>You understand and agree to the following terms of use for all Content: </p>
          <ul>
          <li>To use the Content only for the Purpose.</li>
          <li>To use the Content in strict conformance with the applicable Content License; </li>
          <li>To not use the Content after the Content expiration date, if any.  You understand and agree that you are solely responsible for your use of Content after it expires, including but not limited to paying any fees 
            or residuals due to the talent, photographer, videographer and/or owner of the Content and its components. Celebrity is not responsible in any manner whatsoever for your use of Content after the expiration date; </li>
          <li>To not use the Content to imply that Celebrity has sponsored, endorsed or is affiliated with your company, internet site or any third party, without obtaining the prior written permission of Celebrity; </li>
          <li>To not alter or modify the Content in any way, including but not limited to, altering the proportions, colors, voiceovers, text, or animating or morphing the Content, or otherwise changing the Content's 
            appearance in anyway; and </li>
          <li>To not use the Content in any way that disparages, in Celebrity's sole discretion, Celebrity, its affiliates or respective products or services. </li>
          </ul>
          <p>Celebrity may, in its sole discretion, terminate your right to use Content at any time for any reason without notice.  Celebrity may take action against any use of the Content that does not conform to these 
            requirements or that may infringe any right held by Celebrity, and may actively seek the recovery of any costs it may incur preventing any such misuse or damages that may result from such misuse. </p>

          <p><b><u>5.	INDEMNIFICATION & LIMITATION OF LIABILITY.</u></b></p>

          <p>CELEBRITY AND OUR RESPECTIVE DIRECTORS, OFFICERS, EMPLOYEES, SHAREHOLDERS, PARTNERS AND AGENTS (INCLUDING US, COLLECTIVELY, the "<b><u>Celebrity Parties</u></b>") SHALL NOT BE LIABLE TO YOU OR ANY OTHER PERSON OR ENTITY FOR 
            ANY GENERAL, DIRECT, PUNITIVE, SPECIAL, INDIRECT, EXEMPLARY, CONSEQUENTIAL OR INCIDENTAL DAMAGES, OR LOST PROFITS OR ANY OTHER DAMAGES, COSTS OR LOSSES OR PROCEEDING ARISING UNDER THESE TERMS OF USE OR ARISING 
            OUT OF YOUR OR ANY OF YOUR REPRESENTATIVES' USE OF THE WEBSITE, OUR SERVICES OR ANY OF THE MATERIALS, EVEN IF WE HAVE BEEN ADVISED OF THE POSSIBILITY OF SUCH DAMAGES, COSTS OR LOSSES, WHETHER THE ACTION IS 
            BASED ON CONTRACT, TORT (INCLUDING NEGLIGENCE), INFRINGEMENT OF INTELLECTUAL PROPERTY RIGHTS OR OTHERWISE. THE FEES FOR OUR SERVICES REFLECT AND ARE SET IN RELIANCE UPON THIS ALLOCATION OF RISK AND THE LIMITATIONS 
            OF LIABILITY SET FORTH IN THESE TERMS OF USE. SOME JURISDICTIONS DO NOT ALLOW FOR THE LIMITATION OR EXCLUSION OF LIABILITY FOR INCIDENTAL OR CONSEQUENTIAL DAMAGES, SO THE ABOVE LIMITATION OR EXCLUSION MAY NOT 
            APPLY TO YOU. NOTWITHSTANDING ANYTHING ELSE IN THESE TERMS OF USE, THE TOTAL MAXIMUM AGGREGATE LIABILITY OF THE CELEBRITY PARTIES UNDER THESE TERMS OF USE, OR THE ACCESS OR USE OF THE SITE OR ANY OF THE MATERIALS, 
            SHALL BE LIMITED TO AN AGGREGATE OF ONE ($1) US DOLLAR, EVEN IF WE OR ANOTHER CELEBRITY PARTY HAS BEEN ADVISED OF THE POSSIBILITY OF SUCH DAMAGES. </p>

          <p>You agree to indemnify and hold each of the Celebrity Parties harmless against all claims or liability asserted against any of us arising out of or in connection with any breach by you or anyone acting on your 
            behalf of any of this Agreement, including but not limited to any and all third-party claims alleging violation of a third party's intellectual property rights arising from breach of this Agreement by you or anyone 
            acting on your behalf. </p>

          <p><b><u>6.	GENERAL.</u></b></p>
          <p>a.	This Agreement applies and is effective at all times while you maintain a membership or access the Website.</p> 
          <p>b.	The Service is not intended for users under the age of 18, and Celebrity does not knowingly collect personally identifiable information from users under the age of 18 on the Website. Such users are expressly 
            prohibited from submitting their personally identifiable information to us, and from using our forums and chat areas; any information submitted by such users will not knowingly be used, posted, or retained by us. </p>
          <p>c.	You agree not to disrupt, overwhelm, attack, modify or interfere with the Service or its associated software, hardware and/or servers in any way, and you agree not to impede or interfere with others' use of the 
            Service. You further agree not to alter or tamper with any information or materials on or associated with the Service. Other than connecting to Celebrity's servers by http requests using a Web browser, you may not 
            attempt to gain access to Celebrity's servers by any means. </p> 
          <p>d.	This Agreement shall be construed in accordance with the laws of the State of Florida without regard to its choice of law provisions. Any access to and use of the Website and the entering into this Agreement will 
            be deemed to take place in the United States.</p> 
          <p>e.	Any dispute regarding this Agreement will be resolved exclusively by a State or Federal court in Miami-Dade, Florida in the United States. Celebrity and you hereby waive any objection to venue, or to the 
            inconvenience of the forum, of any such court or right to trial by jury to resolve any such dispute. The parties hereby consent to the jurisdiction of such courts.</p>
          <b-alert show variant='warning'>
            <b-form-checkbox v-model='tcRead' :value='true' :unchecked-value='false'>I agree to these terms</b-form-checkbox>
          </b-alert>
          <template #modal-footer="{ok, cancel}">
            <b-button variant='secondary' @click='cancel()'>Cancel</b-button>
            <b-button variant='primary' v-if='proceed' :disabled='!tcRead' @click='tc=false;tcAgreed=true;requestAccess()'>Proceed</b-button>
            <b-button variant='primary' v-else :disabled='!tcRead' @click='tc=false;tcAgreed=true;'>Ok</b-button>
          </template>

        </b-modal>
      </div>
      <style>
        .agree-link{
          text-decoration: underline !important;
          
        }
      </style>
      <script>
        new Vue({
          el:'#app',
          data:{
            recPurpose:'',
            recFirst:'',
            recLast:'',
            recAgency:'',
            recEmail:'',
            recPassword:'',
            recConfirm:'',
            recLocation:'',
            recReason:'',
            recPhone:'',
            requested:false,
            requesting:false,
            msgText:'',
            msgVariant:'',
            tc:false,
            termsListener:null,
            tcAgreed:false,
            tcRead:false,
            proceed:false,
            purposeOptions:[
              'Marketing',
              'News/Media',
              'Personal',
              'Research'
            ]
          },
          mounted(){
            
          },
          watch:{

          },
          computed:{
            pwPolicyLength(){
              if(this.recPassword.length>=6){
                return true;
              }
              return false;
            },
            pwPolicyUpper(){
              var regex=/[A-Z]/g;
              if(regex.test(this.recPassword)){
                return true;
              }
              return false;
            },
            pwPolicyLower(){
              var regex=/[a-z]/g;
              if(regex.test(this.recPassword)){
                return true;
              }
              return false;
            },
            pwPolicyNum(){
              var regex=/[0-9]/g;
              if(regex.test(this.recPassword)){
                return true;
              }
              return false;
            },
            pwPolicySpecial(){
              regex=/\W|_/g;
              if(regex.test(this.recPassword)){
                regex=/\s/g;
                if(regex.test(this.recPassword)){
                  return false;
                }else{
                  return true;
                }                
              }
              return false;
            },
            pwAllowRequest(){
              if(this.pwPolicyLength && this.pwPolicyUpper && this. pwPolicyLower && this.pwPolicyNum 
                 && this.pwPolicySpecial && (this.recPassword==this.recConfirm)
                ){
                  return true;
                }
              return false;
            }
          },
          methods:{
            tcScroll(){
              console.log('scroll')
            },
            scrollTerms(){
              console.log('scroll terms')

            },
            requestAccess(){

              if(!this.tcRead && !this.tcAgreed){
                this.tc=true;
                this.notRead=true;     
                return;
              }

              this.msgText='';
              var recFirst=document.getElementById('#recFirst');
              var recLast=document.getElementById('#recLast');
              var recEmail=document.getElementById('#recEmail');
              var recAgency=document.getElementById('#recAgency');
              var recTitle=document.getElementById('#recPurpose');
              recFirst+=' ';
              recLast+=' ';
              recEmail+=' ';
              recAgency+=' ';
              recTitle+=' ';
              recFirst=recFirst.trim();
              recLast=recLast.trim();
              recEmail=recEmail.trim();
              recAgency=recAgency.trim();
              recTitle=recTitle.trim();

              var errs=[];
              if(this.recLocation.length==0){
                errs.push('Location is required.');
              }
              if(this.recFirst.length==0){
                errs.push('First name is required.');
              }
              if(this.recLast.length==0){
                errs.push('Last name is required.');
              }
              if(!isEmail(this.recEmail)){
                errs.push('Email address does not appear to be valid.');
              }
              if(this.recPhone.length<10){
                errs.push('Phone number is required');
              }
              if(this.recAgency.length==0){
                errs.push('Affiliation is required.');
              }
              if(this.recPurpose.length==0){
                errs.push('Title is required.');
              }
              if(this.recReason.length==0){
                errs.push('Explain how you would use the photos.');
              }
              if(!this.pwAllowRequest){
                errs.push('Your password does not meet minimum requirements.');
              }
              if(errs.length>0){
                var msg="Your request could not be processed for the following reason"
                  +(errs.length==1?'':'s')+"<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  msg+='<li>'+errs[a]+'</li>';
                }
                msg+='</ul>';
                this.msgVariant='danger';
                this.msgText=msg;
                return;
              }
              this.requesting=true;
              axios({
                url:'$root/router.php',
                method:'post',
                data:{
                  action:'RequestAccess',
                  route:'users',
                  recFirst:this.recFirst,
                  recLast:this.recLast,
                  recEmail:this.recEmail,
                  recAgency:this.recAgency,
                  recPurpose:this.recPurpose,
                  recPhone:this.recPhone,
                  recPassword:btoa(this.recPassword),
                  recReason:btoa(this.recReason),
                  recLocation:this.recLocation
                }
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.msgVariant='success';
                  this.requested=true;
                }else{
                  this.msgVariant='danger';
                }
                this.msgText=data.msg;
                this.requesting=false;
              })
            }
          }
        });
      </script>
HTML;
    return $html;
  }