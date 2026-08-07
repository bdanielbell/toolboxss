<?php 

  function FooterHTML($Core){
    $copyYear=date('Y');
    $root=$Core->root;
    return <<<HTML

      <div id='app-footer' v-cloak class='footer text-center'>
       
        <!-- Copyright  -->
        <div class='footer-copyright'>
          &copy; $copyYear Silversea Cruises LTD.
        </div>


      </div>

      <script>
        new Vue({
          el:'#app-footer',
          data:{
          }
        })
      </script>

HTML;
  }