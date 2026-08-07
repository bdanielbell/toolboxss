<?php

  function ShowReveal(){

    if(isset($_SESSION['revealLoggedIn'])){
      if($_SESSION['revealLoggedIn']){
        return false;
      }
    }
    return true;

  }

  function RevealContent($Core){
    $root=$Core->root;
    $router=$Core->router;
    $revealTime=REVEAL_TIME;
    $html=<<<HTML
    <div id='app' v-cloak class='p-3 text-center pt-5'>
      <h1 class='mt-5'>Development Area</h1>
      <!-- <p class='reveal-teaser'>
        Something amazing is going to happen here in:
      </p>
      <b-spinner v-if='timeLeft.length==0'></b-spinner>
      <span v-else class='reveal-timer'>{{timeLeft}}</span> -->
      <div class='mt-4 reveal-login p-3 mx-auto border rounded text-center'>
        If you are an authorized representative, you can log in below:
        <b-alert variant='danger' v-if='errMsg.length>0' class='my-2' show dismissible>
          {{errMsg}}
        </b-alert>
        <b-form-input class='mt-2' type='password' :disabled='skipping || lockTime>0' v-model='revealPassword' @keypress.enter='revealLogin()'></b-form-input>
        <b-button variant='primary' class='mt-2' :disabled='loggingIn || skipping || lockTime>0' @click='revealLogin(false)'>
          <b-spinner v-if='loggingIn' class='mr-2' small></b-spinner>
          Log In
        </b-button>

      </div>
    </div>
    
    <script>
      new Vue({
        el:'#app',
        data:{
          timeLeft:'',
          timer:null,
          revealPassword:'',
          loggingIn:false,
          errMsg:'',
          lockTime:0,
          skipping:false,
          lockTimer:null
        },
        mounted(){
          var countDownDate=new Date('$revealTime').getTime();
          
          this.timer = setInterval(function() {
            var now = new Date().getTime();
            var distance = countDownDate - now;
            var days = Math.floor(distance / (1000 * 60 * 60 * 24));
            var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            var seconds = Math.floor((distance % (1000 * 60)) / 1000);
            this.timeLeft = days + " Day"+(days!=1?'s ':' ') + hours + " Hour"+(hours!=1?'s ':' ') + minutes + " Minute"+(minutes!=1?'s ':' ') + seconds + " Second"+(seconds!=1?'s':'');
            if (days==-1) {
              this.timeLeft="Here we go!!";
            }
            if (distance<0) {
              this.skipping=true;
              clearInterval(this.timer);
              window.location.reload();
            }
          }.bind(this), 1000);
        },
        methods:{
          revealLogin(skip){
            this.errMsg="";
            if(this.revealPassword.length==0){
              this.errMsg="Please enter a password!";
              return;
            }
            this.loggingIn=true;

            axios({
              url:'$router',
              method:'post',
              data:{
                action:'RevealLogin',
                route:'login',
                password:btoa(this.revealPassword)
              }
            }).then(response=>{
              var data=response.data;
              if(data.result==1){
                this.skipping=true;
                window.location.reload();
              }else{
                this.errMsg="That password is not valid.";
                if(data.locked){
                  this.lockTime=data.lockTime;
                  this.errMsg="Too many failed attempts. Locked for "+data.lockTime+" second";
                  if(data.lockTime!=1){
                    this.errMsg+="s";
                  }
                  this.lockTimer=setInterval(function(){
                    this.lockTime--;
                    if(this.lockTime==0){
                      clearInterval(this.lockTimer);
                      this.errMsg="";
                    }else{
                      this.errMsg="Too many failed attempts. Locked for "+this.lockTime+" second"+(this.lockTime==1?'':'s')+'.';
                    }
                    
                  }.bind(this),1000);

                }
                this.revealPassword="";
              }
              this.loggingIn=false;
            })
          }
        }
      });
    </script>
    <style>
      .reveal-timer{
        font-size: 4em;
        color: black !important;
      }
      .reveal-login{
        width: 25% !important;
      }
      @media (max-width: 768px){
        .reveal-login{
          width: 100% !important;
        }
      }
    </style>
HTML;
    return $html;
  }
  