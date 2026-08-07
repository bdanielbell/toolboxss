<?php

  function PageContent($Core, $urlParts=array()){
    $root=$Core->root;
    $router=$Core->router;

    $html=<<<HTML
      <div id='app' v-cloak class='p-5 short-container'>

      </div>
      <script>
        new Vue({
          el:'#app',
          data:{
            
          },
          mounted(){

          },
          watch:{

          },
          methods:{

          },
          computed:{

          }
        });
      </script>
HTML;
    return $html;
  }