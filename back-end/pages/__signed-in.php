<?php

  function PageContent($Core, $errors=array()){
    
    if(sizeof($errors)==0){
      $errors=array(
        "The URL is not spelled correctly",
        "The link is no longer active and has been removed by the webmaster",
        "Something else."
      );
    }
    $root=$Core->root;
    $errors=json_encode($errors);

    $html=<<<HTML
      <div id='app' v-cloak class='short-container'>

      <div class='py-5 text-left'>
          <div class='text-center'>
            <h1>You are already signed in!</h1>
              The page you are trying to reach is available only to visitors that are not signed in.
          </div>
        </div>
      </div>
      <script>
        new Vue({
          el:'#app',
          data:{


          },
          methods:{

          }
        });
      </script>
HTML;
    return $html;
  }