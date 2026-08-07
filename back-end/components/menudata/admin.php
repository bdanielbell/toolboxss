<?php 

  function MenuData($Core){
    $root=$Core->root;
    $router=$Core->router;

    return <<<JS
      menu:[

        {
          title:'CMS Home',
          class:'cms-link',
          menuAction:function(){
            window.open('$root/cms','_self');
          }
        },
        {
          title:'Main Site',
          class:'cms-link',
          menuAction:function(){
            window.open('$root','_self');
          }
        },
        {
          title:'Logout',
          class:'cms-link',                    
          menuAction:function(){
            axios.post('$router',{
              route:'login',
              action:'UserLogout'
            }).then(response=>{
              var data=response.data;
              if(data.result==1){
                window.open('$root','_self');
              }
            })
          }
        }
      ],
JS;
  }